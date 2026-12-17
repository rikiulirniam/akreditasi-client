<?php

namespace App\Http\Controllers;

use App\Services\AkreditasiService;
use App\Services\ReviewerService;
use App\Support\KriteriaLabel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ReviewerController extends Controller
{
    /**
     * Cache indikator dan rubrik untuk satu request lifecycle.
     */
    protected ?array $cachedIndikators = null;

    protected ?string $cachedIndikatorsProjectId = null;

    protected ?array $cachedRubriks = null;

    protected ?string $indicatorApiError = null;

    public function __construct(
        protected ReviewerService $reviewerService,
        protected ?AkreditasiService $akreditasiService = null,
    ) {
        $this->akreditasiService = $akreditasiService ?? app(AkreditasiService::class);
    }

    public function dashboard(Request $request): View
    {
        [$projects, $error] = $this->projects();

        $completedProjects = array_filter($projects, fn (array $project): bool => $this->isCompleted($project));
        $inProgressProjects = array_filter($projects, fn (array $project): bool => $this->isInProgress($project));
        $averageProgress = count($projects) > 0
            ? (int) round(array_sum(array_column($projects, '_reviewer_progress')) / count($projects))
            : 0;

        return view('pages.reviewer.dashboard', [
            'user' => session('user', []),
            'isDemo' => false,
            'projects' => array_slice($projects, 0, 5),
            'projectCount' => count($projects),
            'inProgressCount' => count($inProgressProjects),
            'completedCount' => count($completedProjects),
            'averageProgress' => $averageProgress,
            'apiError' => $error,
        ]);
    }

    public function assessments(Request $request): View
    {
        [$projects, $error] = $this->projects();
        $statusFilter = (string) $request->query('status', '');
        $yearFilter = (string) $request->query('tahun', '');
        $statuses = array_values(array_unique(array_column($projects, '_reviewer_status_key')));
        $years = array_values(array_filter(array_unique(array_column($projects, '_reviewer_year'))));
        rsort($years);
        $filteredProjects = array_values(array_filter($projects, function (array $project) use ($statusFilter, $yearFilter): bool {
            return ($statusFilter === '' || $project['_reviewer_status_key'] === $statusFilter)
                && ($yearFilter === '' || $project['_reviewer_year'] === $yearFilter);
        }));

        return view('pages.reviewer.assessments', [
            'user' => session('user', []),
            'isDemo' => false,
            'projects' => $filteredProjects,
            'totalProjects' => count($projects),
            'statuses' => $statuses,
            'years' => $years,
            'statusFilter' => $statusFilter,
            'yearFilter' => $yearFilter,
            'apiError' => $error,
        ]);
    }

    public function assessmentDetail(Request $request, string $projectId): View|RedirectResponse
    {
        [$projects, $error] = $this->projects();
        $project = $this->findProject($projects, $projectId);

        if ($project === null) {
            return redirect()->route('reviewer.assessments')->with('toast', [
                'type' => 'error',
                'title' => 'Project tidak ditemukan',
                'message' => $error ?? 'Project penilaian tidak tersedia.',
            ]);
        }

        // Sumber daftar indikator adalah endpoint indikator milik project ini.
        // Mapping tim hanya dipakai sebagai fallback bila endpoint API tidak tersedia;
        // jangan membatasi daftar ke indikator yang sedang di-plotting.
        $indicators = $project['indicators'] ?? [];
        $detailError = $error;
        $apiIndicators = $this->loadIndicatorsFromApi($projectId);

        if ($apiIndicators !== [] || $this->indicatorApiError === null) {
            $indicators = $apiIndicators;
            $project['indicators'] = $indicators;
        }

        if ($this->indicatorApiError !== null) {
            $detailError = $detailError === null
                ? $this->indicatorApiError
                : $detailError.' '.$this->indicatorApiError;
        }

        if (! is_array($indicators)
            || ! array_is_list($indicators)
            || $indicators === []
            || count(array_filter($indicators, 'is_array')) !== count($indicators)) {
            return view('pages.reviewer.assessment-detail', [
                'user' => session('user', []),
                'isDemo' => false,
                'project' => $project,
                'indicators' => [],
                'indicator' => null,
                'indicatorIndex' => 0,
                'savedAssessment' => [],
                'savedAssessments' => [],
                'apiError' => $detailError,
            ]);
        }

        $indicatorId = (string) $request->query('indikator', $indicators[0]['id'] ?? '');
        $indicatorIndex = array_find_key($indicators, fn (mixed $item): bool => is_array($item) && (string) ($item['id'] ?? '') === $indicatorId);

        if (! is_int($indicatorIndex)) {
            $indicatorIndex = 0;
        }

        $indicator = $indicators[$indicatorIndex];

        // Narasi dan bukti indikator diambil dari database backend, bukan data contoh.
        $narrativeDetail = $this->loadIndicatorNarrative($projectId, (string) ($indicator['id'] ?? ''));
        if ($narrativeDetail !== null) {
            $indicator['narrative'] = $narrativeDetail['narrative'];
            $indicator['evidence'] = $narrativeDetail['evidence'];
        }

        // Muat penilaian tersimpan dari API (satu sumber data: database backend).
        $savedAssessments = $this->loadSavedAssessments($projectId, $indicators);
        $savedAssessment = $savedAssessments[(string) $indicator['id']] ?? [];

        return view('pages.reviewer.assessment-detail', [
            'user' => session('user', []),
            'isDemo' => false,
            'project' => $project,
            'indicators' => $indicators,
            'indicator' => $indicator,
            'indicatorIndex' => $indicatorIndex,
            'savedAssessment' => is_array($savedAssessment) ? $savedAssessment : [],
            'savedAssessments' => $savedAssessments,
            'apiError' => $detailError,
        ]);
    }

    public function saveAssessment(Request $request, string $projectId, string $indicatorId): RedirectResponse
    {
        [$projects, $error] = $this->projects();
        $project = $this->findProject($projects, $projectId);

        if ($project === null) {
            return redirect()->route('reviewer.assessments')->with('toast', [
                'type' => 'error',
                'title' => 'Project tidak ditemukan',
                'message' => $error ?? 'Project penilaian tidak tersedia.',
            ]);
        }

        // Validasi indikator saat menyimpan memakai sumber yang sama dengan halaman detail:
        // seluruh indikator dari endpoint project, dengan mapping tim sebagai fallback API error.
        $apiIndicators = $this->loadIndicatorsFromApi($projectId);
        $indicators = ($apiIndicators !== [] || $this->indicatorApiError === null)
            ? $apiIndicators
            : ($project['indicators'] ?? []);
        $indicatorIds = array_values(array_map(
            fn (array $indicator): string => (string) $indicator['id'],
            array_filter($indicators, fn (mixed $indicator): bool => is_array($indicator) && isset($indicator['id'])),
        ));
        $indicatorIndex = array_search($indicatorId, $indicatorIds, true);

        if ($indicatorIndex === false) {
            return redirect()->route('reviewer.assessments')->with('toast', [
                'type' => 'error',
                'title' => 'Indikator tidak ditemukan',
                'message' => $this->indicatorApiError ?? $error ?? 'Indikator penilaian tidak tersedia.',
            ]);
        }

        $validated = $request->validate([
            'evidence_action' => ['nullable', 'string', 'regex:/^\d+:(Disetujui|Perlu revisi)$/'],
        ]);

        if (isset($validated['evidence_action'])) {
            [, $status] = explode(':', $validated['evidence_action'], 2);

            return $this->saveEvidenceDecision($projectId, $indicatorId, $status);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'between:0,4'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rubrik_id' => ['nullable', 'integer'],
            'rubrik_ids' => ['nullable', 'array'],
        ]);

        // Tentukan ID rubrik jika ada
        $score = (int) $validated['score'];
        $rubrikId = $validated['rubrik_id'] ?? ($validated['rubrik_ids'][$score] ?? null);

        if (! $rubrikId && ! empty($indicators)) {
            $currentIndicator = collect($indicators)->first(fn ($item) => (string) ($item['id'] ?? '') === $indicatorId);
            $rubriks = $currentIndicator['rubriks'] ?? [];
            foreach ($rubriks as $r) {
                if ((int) ($r['skor'] ?? 0) === $score) {
                    $rubrikId = $r['id'] ?? null;
                    break;
                }
            }
        }

        $apiError = null;

        try {
            $user = $request->session()->get('user', []);
            $reviewerId = is_array($user) ? ($user['id'] ?? $user['id_user'] ?? $user['user_id'] ?? null) : null;
            $assessment = [
                'id_project' => (int) $projectId,
                'id_indikator' => (int) $indicatorId,
                'id_rubrik' => $rubrikId !== null ? (int) $rubrikId : null,
                'catatan_reviewer' => (string) ($validated['notes'] ?? ''),
            ];

            if ($reviewerId !== null) {
                $assessment['reviewer_id'] = (int) $reviewerId;
            }

            $response = $this->reviewerService->saveSelfAssessment($assessment);
            if (! $response->successful() || $response->json('success') === false) {
                $apiError = (string) ($response->json('message') ?? 'Penilaian gagal disimpan ke server akreditasi.');
                Log::warning('Reviewer save assessment API returned an unsuccessful response.', [
                    'status' => $response->status(),
                    'project_id' => $projectId,
                    'indicator_id' => $indicatorId,
                ]);
            }
        } catch (\Throwable $e) {
            $apiError = 'Koneksi ke server akreditasi gagal.';
            Log::warning('Reviewer save assessment to API: '.$e->getMessage());
        }

        $toast = $apiError === null
            ? [
                'type' => 'success',
                'title' => 'Penilaian tersimpan',
                'message' => 'Skor dan catatan indikator berhasil disimpan ke database.',
            ]
            : [
                'type' => 'error',
                'title' => 'Penilaian gagal disimpan',
                'message' => $apiError,
            ];

        $nextIndicatorId = $apiError === null ? ($indicatorIds[$indicatorIndex + 1] ?? $indicatorId) : $indicatorId;

        return redirect()->route('reviewer.assessment-detail', [
            'projectId' => $projectId,
            'indikator' => $nextIndicatorId,
        ])->with('toast', $toast)->withInput($apiError === null ? [] : $request->only('score', 'notes'));
    }

    private function saveEvidenceDecision(string $projectId, string $indicatorId, string $status): RedirectResponse
    {
        $error = null;

        try {
            $saved = $this->loadSavedAssessments($projectId, [['id' => $indicatorId]]);
            $assessmentId = $saved[$indicatorId]['id'] ?? null;

            if ($assessmentId === null) {
                $error = 'Simpan penilaian indikator terlebih dahulu untuk mencatat keputusan bukti.';
            } else {
                $response = $this->akreditasiService->updateVerifikasiBukti($assessmentId, [
                    'status_verifikasi' => $status === 'Disetujui' ? 'disetujui' : 'perlu_revisi',
                ]);

                if (! $response->successful()) {
                    $error = (string) ($response->json('message') ?? 'Status bukti gagal disimpan.');
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan verifikasi bukti: '.$e->getMessage());
            $error = 'Koneksi ke server akreditasi gagal.';
        }

        return redirect()->route('reviewer.assessment-detail', [
            'projectId' => $projectId,
            'indikator' => $indicatorId,
        ])->with('toast', [
            'type' => $error === null ? 'success' : 'error',
            'title' => $error === null ? 'Status bukti tersimpan' : 'Status bukti belum tersimpan',
            'message' => $error ?? 'Keputusan verifikasi berhasil disimpan.',
        ]);
    }

    /**
     * Menampilkan ringkasan skor akhir dan riwayat review project akreditasi.
     */
    public function showReviewSummary(Request $request, string $projectId): View
    {
        $scoring = $this->akreditasiService->getScoringResult($projectId);
        $review = $this->akreditasiService->getReviewSummary($projectId);
        $composite = $this->akreditasiService->getCompositeOverview($projectId);

        return view('pages.reviewer.review_summary', [
            'user' => session('user', []),
            'scoring' => $scoring,
            'review' => $review,
            'composite' => $composite,
            'projectId' => $projectId,
        ]);
    }

    /**
     * Menyimpan tanggapan/penjelasan program studi untuk self-assessment tertentu.
     */
    public function storePenjelasanProdi(Request $request, string $assessmentId): RedirectResponse
    {
        $validated = $request->validate([
            'tanggapan_kaprodi' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $result = $this->akreditasiService->updatePenjelasanProdi($assessmentId, [
            'tanggapan_kaprodi' => $validated['tanggapan_kaprodi'],
        ]);

        if ($result['success'] ?? false) {
            return redirect()->back()->with('toast', [
                'type' => 'success',
                'title' => 'Penjelasan Prodi tersimpan',
                'message' => (string) ($result['message'] ?? 'Penjelasan program studi berhasil disimpan.'),
            ]);
        }

        return redirect()->back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal menyimpan penjelasan',
            'message' => (string) ($result['message'] ?? 'Terjadi kesalahan saat menyimpan penjelasan program studi.'),
        ]);
    }

    /**
     * Memuat daftar indikator milik project dari endpoint /projects/{id}/indicators.
     * Rubrik tetap diambil dari master rubrik; narasi dan bukti diisi Endpoint lain.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadIndicatorsFromApi(string|int $projectId): array
    {
        $projectKey = (string) $projectId;
        if ($this->cachedIndikators !== null && $this->cachedIndikatorsProjectId === $projectKey) {
            return $this->cachedIndikators;
        }

        $this->indicatorApiError = null;

        try {
            $response = $this->reviewerService->getProjectIndicators($projectId);
        } catch (ConnectionException $e) {
            Log::warning('Gagal memuat indikator project reviewer: '.$e->getMessage());
            $this->indicatorApiError = 'Tidak dapat terhubung ke server akreditasi saat memuat daftar indikator.';

            return $this->cachedIndikators = [];
        }

        if (! $response->successful()) {
            $this->indicatorApiError = $this->apiErrorMessage($response);
            Log::warning('API indikator project reviewer mengembalikan respons gagal.', [
                'status' => $response->status(),
            ]);

            return $this->cachedIndikators = [];
        }

        $payload = $response->json();
        if (! is_array($payload) || ! array_key_exists('data', $payload) || ! is_array($payload['data'])) {
            $this->indicatorApiError = 'Format data indikator project dari server akreditasi tidak sesuai.';

            return $this->cachedIndikators = [];
        }

        $data = $payload['data'];
        $rawIndikators = is_array($data['indikator'] ?? null)
            ? $data['indikator']
            : (array_is_list($data) ? $data : []);

        if (! array_is_list($rawIndikators)) {
            $this->indicatorApiError = 'Format data indikator project dari server akreditasi tidak sesuai.';

            return $this->cachedIndikators = [];
        }

        $rawRubriks = [];
        try {
            $resRubrik = $this->reviewerService->getRubriks();
            if ($resRubrik->successful()) {
                $rawRubriks = $resRubrik->json('data') ?? [];
            } else {
                Log::warning('API rubrik reviewer mengembalikan respons gagal.', [
                    'status' => $resRubrik->status(),
                ]);
            }
        } catch (ConnectionException $e) {
            Log::warning('Gagal memuat rubrik reviewer dari API: '.$e->getMessage());
        }

        $rubriksByIndikator = [];
        foreach (is_array($rawRubriks) ? $rawRubriks : [] as $rubrik) {
            if (! is_array($rubrik)) {
                continue;
            }

            $indId = $rubrik['id_indikator'] ?? null;
            if ($indId !== null) {
                $rubriksByIndikator[(string) $indId][] = $rubrik;
            }
        }

        $indicators = [];
        foreach ($rawIndikators as $ind) {
            if (! is_array($ind) || ! isset($ind['id'])) {
                continue;
            }

            $kriteriaNama = $ind['nama_kriteria'] ?? ($ind['subkriteria']['kriteria']['nama_kriteria'] ?? null);
            $kriteriaKode = $ind['kode_kriteria'] ?? ($ind['subkriteria']['kriteria']['kode_kriteria'] ?? null);
            $criterion = KriteriaLabel::format($kriteriaKode, $kriteriaNama);

            $rubriks = $rubriksByIndikator[(string) $ind['id']] ?? [];
            usort($rubriks, fn (array $a, array $b): int => ($b['skor'] ?? 0) <=> ($a['skor'] ?? 0));

            $code = (string) ($ind['kode_butir'] ?? $ind['kode_indikator'] ?? ('IND-'.$ind['id']));
            $title = $ind['elemen_penilaian']
                ?? $ind['deskripsi_indikator']
                ?? $ind['nama_indikator']
                ?? $ind['deskripsi']
                ?? $this->indicatorTitleFromCode($code)
                ?? 'Indikator Penilaian';

            $parameter = $ind['parameter_penilaian']
                ?? $ind['elemen_penilaian']
                ?? $ind['deskripsi_indikator']
                ?? $this->indicatorParameterFromCode($code)
                ?? 'Parameter penilaian belum tersedia.';

            $indicators[] = [
                'id' => (string) $ind['id'],
                'criterion' => $criterion,
                'criterion_title' => KriteriaLabel::name($kriteriaNama) ?? $criterion,
                'code' => $code,
                'title' => $title,
                'parameter' => $parameter,
                'narrative' => '',
                'evidence' => [],
                'rubriks' => $rubriks,
                'weight' => $ind['bobot'] ?? null,
                'id_subkriteria' => $ind['id_subkriteria'] ?? null,
                'kode_subkriteria' => $ind['kode_subkriteria'] ?? null,
                'nama_subkriteria' => $ind['nama_subkriteria'] ?? null,
                'id_kriteria' => $ind['id_kriteria'] ?? null,
                'syarat_unggul' => $ind['syarat_unggul'] ?? null,
            ];
        }

        $this->cachedIndikators = $indicators;
        $this->cachedIndikatorsProjectId = $projectKey;

        return $indicators;
    }

    /**
     * Memuat narasi dan bukti indikator dari endpoint template narasi backend.
     *
     * @return array{narrative: string, evidence: array<int, array<string, mixed>>}|null
     */
    protected function loadIndicatorNarrative(string|int $projectId, string $indicatorId): ?array
    {
        if ($this->akreditasiService === null || filter_var($indicatorId, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        try {
            $response = $this->akreditasiService->getIndikatorNarrativeTemplate($projectId, (int) $indicatorId);
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat narasi indikator reviewer: '.$e->getMessage());

            return null;
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            return null;
        }

        $data = $response->json('data');
        $narrative = trim((string) ($data['narasi_lengkap'] ?? ''));

        $evidence = [];
        $payload = is_array($data['evidence'] ?? null) ? $data['evidence'] : [];
        foreach (['api', 'pic'] as $sumber) {
            foreach ((array) ($payload[$sumber] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $link = trim((string) ($item['link_evidence'] ?? ''));
                $path = $link !== '' ? (parse_url($link, PHP_URL_PATH) ?: '') : '';
                $evidence[] = [
                    'type' => $sumber === 'api' ? 'Bukti otomatis (API)' : 'Bukti PIC',
                    'name' => $path !== '' ? basename($path) : 'Dokumen bukti',
                    'date' => (string) ($item['created_at'] ?? ($item['tanggal_upload'] ?? '—')),
                    'status' => 'Pending',
                    'url' => $link,
                ];
            }
        }

        return ['narrative' => $narrative, 'evidence' => $evidence];
    }

    /**
     * Memuat penilaian tersimpan dari API database backend (tanpa session fallback).
     *
     * @param  array<int, array<string, mixed>>  $indicators
     * @return array<string, array<string, mixed>>
     */
    protected function loadSavedAssessments(string|int $projectId, array $indicators): array
    {
        $savedAssessments = [];

        try {
            $res = $this->reviewerService->getSelfAssessments(['id_project' => $projectId]);
            if ($res->successful()) {
                $apiAssessments = $res->json('data') ?? [];
                foreach ($apiAssessments as $s) {
                    if (! is_array($s)) {
                        continue;
                    }

                    $indId = (string) ($s['id_indikator'] ?? '');
                    if ($indId === '') {
                        continue;
                    }

                    $verifikasi = strtolower((string) ($s['status_verifikasi_bukti'] ?? ''));
                    $evidenceStatus = match ($verifikasi) {
                        'disetujui' => 'Disetujui',
                        'perlu_revisi' => 'Perlu revisi',
                        default => 'Pending',
                    };

                    $savedAssessments[$indId] = [
                        'id' => $s['id'] ?? $s['id_self_assessment'] ?? null,
                        'score' => isset($s['rubrik']['skor']) ? (int) $s['rubrik']['skor'] : null,
                        'bobot' => $s['bobot'] ?? $s['indikator']['bobot'] ?? null,
                        'skor_terbobot' => $s['skor_terbobot'] ?? $s['nilai_terbobot'] ?? null,
                        'notes' => $s['catatan_reviewer'] ?? '',
                        'penjelasan_prodi' => $s['tanggapan_kaprodi'] ?? $s['penjelasan_prodi'] ?? '',
                        'rubrik_id' => $s['id_rubrik'] ?? null,
                        'evidence_status' => $evidenceStatus,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat self assessment dari API: '.$e->getMessage());
        }

        return $savedAssessments;
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: ?string} */
    protected function projects(): array
    {
        try {
            $response = $this->reviewerService->getProjects();
        } catch (ConnectionException) {
            return [[], 'Tidak dapat terhubung ke server akreditasi. Silakan coba lagi nanti.'];
        }

        if (! $response->successful()) {
            return [[], $this->apiErrorMessage($response)];
        }

        $projects = $this->responseList($response->json());

        if ($projects === null) {
            return [[], 'Format data project dari server akreditasi tidak sesuai.'];
        }

        try {
            $mappingResponse = $this->reviewerService->getTeamAssignments();
        } catch (ConnectionException) {
            return [[], 'Tidak dapat memuat daftar indikator project dari server akreditasi.'];
        }

        if (! $mappingResponse->successful()) {
            return [[], $this->apiErrorMessage($mappingResponse)];
        }

        $assignments = $this->responseList($mappingResponse->json());

        if ($assignments === null) {
            return [[], 'Format data indikator project dari server akreditasi tidak sesuai.'];
        }

        $assignmentsByProject = [];
        foreach ($assignments as $assignment) {
            $projectId = $this->assignmentProjectId($assignment);

            if ($projectId === null) {
                continue;
            }

            $assignmentsByProject[(string) $projectId][] = $assignment;
        }

        $projectsNeedingReview = array_values(array_filter(
            $projects,
            fn (array $project): bool => $this->statusKey($project) === 'sedang_dinilai',
        ));

        foreach ($projectsNeedingReview as &$project) {
            $projectId = (string) ($project['id'] ?? $project['id_project'] ?? $project['project_id']);
            $project['indicators'] = $this->indicatorsFromAssignments($assignmentsByProject[$projectId] ?? []);
            $project['total_indicators'] = $project['total_indicators'] ?? count($project['indicators']);
            $project = $this->normalizeProject($project);
        }
        unset($project);

        return [$this->prepareProjects($projectsNeedingReview), null];
    }

    /**
     * @param  array<int, array<string, mixed>>  $projects
     * @return array<int, array<string, mixed>>
     */
    protected function prepareProjects(array $projects): array
    {
        $needsProdiMap = collect($projects)->contains(
            fn (array $project): bool => empty($project['program_studi'])
                && empty($project['prodi'])
                && empty($project['nama_prodi'])
                && isset($project['id_prodi']),
        );
        $prodiMap = $needsProdiMap ? $this->reviewerService->getProdiMap() : [];

        $assessmentsByProject = [];
        $needsProgressFromAssessments = collect($projects)->contains(
            fn (array $project): bool => ! isset($project['progress_percentage'])
                && ! isset($project['completed_indicators']),
        );
        if ($needsProgressFromAssessments) {
            try {
                $selfRes = $this->reviewerService->getSelfAssessments();
                if ($selfRes->successful()) {
                    $allSelf = $selfRes->json('data') ?? [];
                    if (is_array($allSelf)) {
                        foreach ($allSelf as $assessment) {
                            if (! is_array($assessment)) {
                                continue;
                            }

                            $projectId = $assessment['id_project'] ?? null;
                            if ($projectId !== null) {
                                $assessmentsByProject[(string) $projectId][] = $assessment;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal memuat self assessment untuk progres reviewer: '.$e->getMessage());
            }
        }

        return array_map(function (array $project) use ($prodiMap, $assessmentsByProject): array {
            $id = $project['id'] ?? $project['id_project'] ?? $project['project_id'] ?? null;

            if (empty($project['program_studi']) && ! empty($project['id_prodi']) && isset($prodiMap[$project['id_prodi']])) {
                $project['program_studi'] = $prodiMap[$project['id_prodi']];
            }

            if (! isset($project['progress_percentage']) && ! isset($project['completed_indicators'])) {
                $apiAssessmentIds = array_filter(array_map(
                    fn (array $assessment): ?string => isset($assessment['id_indikator'])
                        ? (string) $assessment['id_indikator']
                        : null,
                    $assessmentsByProject[(string) $id] ?? [],
                ));
                $completed = count(array_unique($apiAssessmentIds));
                if ($completed === 0) {
                    $completed = count($assessmentsByProject[(string) $id] ?? []);
                }
                $total = (int) ($project['total_indicators'] ?? 0);
                if ($total < 1) {
                    $total = count($project['indicators'] ?? []);
                }

                $project['completed_indicators'] = $completed;
                $project['total_indicators'] = $total;
                $project['_reviewer_progress'] = $total > 0 ? min(100, round(($completed / $total) * 100, 1)) : 0;

                if ($project['_reviewer_progress'] >= 100) {
                    $project['status'] = 'Selesai';
                } elseif ($completed > 0) {
                    $project['status'] = 'Sedang dinilai';
                }
            }

            $project = $this->normalizeProject($project);
            $project['_reviewer_progress'] = $project['_reviewer_progress'] ?? $this->progress($project);
            $project['_reviewer_status_key'] = $this->statusKey($project);
            $project['_reviewer_year'] = $this->year($project);

            return $project;
        }, $projects);
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function responseList(mixed $body): ?array
    {
        if (! is_array($body)) {
            return null;
        }

        $data = $body['data'] ?? $body;
        if (is_array($data) && ! array_is_list($data)) {
            $data = $data['projects'] ?? $data['mapping_tim'] ?? null;
        }

        if (! is_array($data) || ! array_is_list($data) || count(array_filter($data, 'is_array')) !== count($data)) {
            return null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $assignment
     */
    protected function assignmentProjectId(array $assignment): mixed
    {
        return $assignment['id_project']
            ?? $assignment['project_id']
            ?? $assignment['project']['id']
            ?? null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     * @return array<int, array<string, mixed>>
     */
    protected function indicatorsFromAssignments(array $assignments): array
    {
        $indicators = [];

        foreach ($assignments as $assignment) {
            $indicator = $assignment['indikator'] ?? $assignment['indicator'] ?? null;
            $hasDetail = is_array($indicator) && (! empty($indicator['nama_indikator']) || ! empty($indicator['deskripsi_indikator']));
            if (! $hasDetail) {
                $indicator = is_array($indicator) ? array_merge($indicator, ['_needs_api_detail' => true]) : ['_needs_api_detail' => true];
            }

            $indicator['id'] = $indicator['id'] ?? $assignment['id_indikator'] ?? null;
            $indicator = $this->normalizeIndicator($indicator);

            if ($indicator['id'] !== null) {
                $indicators[(string) $indicator['id']] = $indicator;
            }
        }

        return array_values($indicators);
    }

    /**
     * @param  array<string, mixed>  $project
     * @return array<string, mixed>
     */
    protected function normalizeProject(array $project): array
    {
        $program = $project['program_studi'] ?? $project['prodi'] ?? null;
        $degree = $project['jenjang'] ?? null;
        $instrument = $project['jenis_instrumen'] ?? $project['instrumen'] ?? null;
        $instrumentVersion = $project['versi_instrumen'] ?? null;
        $instrumentDetail = is_array($instrumentVersion) ? ($instrumentVersion['instrumen'] ?? null) : null;

        $project['program_studi'] = $this->nestedName($program)
            ?? $project['nama_prodi']
            ?? $project['nama_program_studi']
            ?? $this->programNameFromProject($project)
            ?? 'Program studi';
        $project['jenjang'] = $this->nestedName($degree)
            ?? (is_array($program) ? $this->nestedName($program['jenjang'] ?? null) : null)
            ?? '—';
        $project['jenis_instrumen'] = $this->nestedName($instrument)
            ?? (is_array($instrumentDetail) ? $this->nestedName($instrumentDetail) : null)
            ?? (is_array($instrumentVersion) ? $this->nestedName($instrumentVersion) : null)
            ?? 'Instrumen akreditasi';
        $project['target_submit'] = $project['tahun_target_submit']
            ?? $project['target_submit']
            ?? $project['tahun']
            ?? '—';
        $project['status'] = $this->statusLabel((string) ($project['status_project'] ?? $project['status'] ?? ''));
        $project['indicators'] = array_values(array_map(
            fn (array $indicator): array => $this->normalizeIndicator($indicator),
            array_filter($project['indicators'] ?? [], 'is_array'),
        ));

        return $project;
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function programNameFromProject(array $project): ?string
    {
        if (preg_match('/(?:D3|D4|S1|S2)\s+([A-Za-z\s]+?)(?:\s+\d{4}|$)/', (string) ($project['nama_project'] ?? ''), $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $indicator
     * @return array<string, mixed>
     */
    protected function normalizeIndicator(array $indicator): array
    {
        $subcriterion = $indicator['subkriteria'] ?? $indicator['sub_criteria'] ?? null;
        $criterion = is_array($subcriterion) ? ($subcriterion['kriteria'] ?? $subcriterion['criterion'] ?? null) : null;
        $evidence = $indicator['evidence'] ?? $indicator['bukti_pendukung'] ?? [];

        $code = (string) ($indicator['kode_indikator'] ?? $indicator['code'] ?? $indicator['kode'] ?? '');
        $titleFromCode = $this->indicatorTitleFromCode($code);
        $paramFromCode = $this->indicatorParameterFromCode($code);

        $indicator['id'] = $indicator['id'] ?? $indicator['id_indikator'] ?? null;
        $indicator['code'] = $code !== '' ? $code : 'Indikator';
        $indicator['title'] = $indicator['deskripsi_indikator']
            ?? $indicator['nama_indikator']
            ?? $indicator['title']
            ?? $indicator['nama']
            ?? $indicator['deskripsi']
            ?? ($indicator['subkriteria']['nama_subkriteria'] ?? null)
            ?? $titleFromCode
            ?? 'Indikator penilaian';

        $criterionKode = is_array($criterion) ? ($criterion['kode_kriteria'] ?? $criterion['kode'] ?? null) : null;
        $criterionNama = is_array($criterion)
            ? ($criterion['nama_kriteria'] ?? $criterion['nama'] ?? $criterion['name'] ?? null)
            : (is_scalar($criterion) ? (string) $criterion : null);
        $existingCriterionLabel = is_scalar($indicator['criterion'] ?? null) ? (string) $indicator['criterion'] : null;

        $indicator['criterion'] = KriteriaLabel::format(
            $criterionKode ?? $indicator['kode_kriteria'] ?? null,
            $criterionNama ?? $indicator['nama_kriteria'] ?? $existingCriterionLabel
        );
        $indicator['criterion_title'] = KriteriaLabel::name($criterionNama ?? $indicator['nama_kriteria'] ?? null)
            ?? $indicator['criterion'];
        $indicator['parameter'] = $indicator['parameter_penilaian']
            ?? $indicator['parameter']
            ?? $indicator['deskripsi_indikator']
            ?? $indicator['deskripsi']
            ?? $paramFromCode
            ?? 'Parameter penilaian belum tersedia.';
        $indicator['narrative'] = $indicator['narasi_prodi'] ?? $indicator['narrative'] ?? null;
        $indicator['evidence'] = is_array($evidence)
            ? array_values(array_map(function (array $item): array {
                $item['type'] = $item['jenis_bukti'] ?? $item['type'] ?? $item['tipe'] ?? 'Bukti pendukung';
                $item['name'] = $item['nama_bukti'] ?? $item['name'] ?? $item['nama'] ?? 'Dokumen bukti';
                $item['date'] = $item['tanggal'] ?? $item['date'] ?? '—';
                $item['status'] = $item['status_review'] ?? $item['status'] ?? 'Pending';

                return $item;
            }, array_filter($evidence, 'is_array')))
            : [];

        return $indicator;
    }

    /**
     * Tidak ada judul rekaan: bila API tidak mengembalikan deskripsi, empty state yang dipakai.
     */
    protected function indicatorTitleFromCode(string $code): ?string
    {
        return null;
    }

    /**
     * Tidak ada parameter rekaan: bila API tidak mengembalikan parameter, empty state yang dipakai.
     */
    protected function indicatorParameterFromCode(string $code): ?string
    {
        return null;
    }

    protected function nestedName(mixed $value): ?string
    {
        if (is_string($value) || is_numeric($value)) {
            return (string) $value;
        }

        if (! is_array($value)) {
            return null;
        }

        foreach (['nama_prodi', 'nama_jenjang', 'nama_jenis_instrumen', 'nama_jenis', 'nama_instrumen', 'nama_versi', 'nomor_versi', 'nama', 'name'] as $key) {
            if (isset($value[$key]) && (is_string($value[$key]) || is_numeric($value[$key]))) {
                return (string) $value[$key];
            }
        }

        return null;
    }

    protected function statusLabel(string $status): string
    {
        $normalized = strtolower(trim($status));

        return match ($normalized) {
            'review', 'sedang_dinilai', 'sedang dinilai', 'in_review', 'in progress', 'in_progress' => 'Sedang dinilai',
            'submit', 'submitted', 'selesai', 'complete', 'completed' => 'Selesai',
            'draft', 'menunggu', 'pending', 'waiting' => 'Menunggu',
            default => $status !== '' ? $status : 'Menunggu',
        };
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function statusKey(array $project): string
    {
        $status = strtolower(trim((string) ($project['status'] ?? $project['status_project'] ?? '')));

        if (str_contains($status, 'selesai') || str_contains($status, 'complete') || $status === 'submit' || $status === 'submitted') {
            return 'selesai';
        }

        if (str_contains($status, 'menunggu') || str_contains($status, 'pending') || str_contains($status, 'belum') || str_contains($status, 'draft')) {
            return 'menunggu';
        }

        if (str_contains($status, 'dinilai') || str_contains($status, 'progress') || str_contains($status, 'proses') || $status === 'review' || $status === 'in_review') {
            return 'sedang_dinilai';
        }

        return str_replace(' ', '_', $status);
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function year(array $project): string
    {
        $target = $project['target_submit'] ?? $project['tahun'] ?? $project['tahun_akademik'] ?? ($project['tahun_target_submit'] ?? '');

        if (is_array($target)) {
            $target = $target['tahun'] ?? $target['nama'] ?? '';
        }

        return preg_match('/20\d{2}/', (string) $target, $matches) === 1 ? $matches[0] : '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $projects
     * @return array<string, mixed>|null
     */
    protected function findProject(array $projects, string $projectId): ?array
    {
        foreach ($projects as $project) {
            $id = $project['id'] ?? $project['project_id'] ?? null;

            if ($id !== null && (string) $id === $projectId) {
                return $project;
            }
        }

        return null;
    }

    protected function apiErrorMessage(Response $response): string
    {
        return (string) ($response->json('message') ?? 'Data project gagal dimuat dari server akreditasi.');
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function isCompleted(array $project): bool
    {
        $status = strtolower((string) ($project['status'] ?? $project['status_project'] ?? ''));

        return str_contains($status, 'selesai') || str_contains($status, 'complete') || $status === 'submit' || $status === 'submitted';
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function isInProgress(array $project): bool
    {
        $status = strtolower((string) ($project['status'] ?? $project['status_project'] ?? ''));

        return str_contains($status, 'dinilai') || str_contains($status, 'progress') || $status === 'review' || $status === 'in_review';
    }

    /**
     * @param  array<string, mixed>  $project
     */
    protected function progress(array $project): float
    {
        $value = $project['_reviewer_progress'] ?? $project['progress_percentage'] ?? $project['progress'] ?? $project['persentase'] ?? null;

        if (! is_numeric($value)) {
            $completedIndicators = $project['completed_indicators'] ?? $project['indikator_selesai'] ?? null;
            $totalIndicators = $project['total_indicators'] ?? $project['total_indikator'] ?? null;

            if (is_numeric($completedIndicators) && is_numeric($totalIndicators) && (float) $totalIndicators > 0) {
                $value = ((float) $completedIndicators / (float) $totalIndicators) * 100;
            } else {
                $value = 0;
            }
        }

        return is_numeric($value) ? min(100, max(0, (float) $value)) : 0;
    }
}
