<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use App\Services\AkreditasiService;
use App\Services\TridharmaService;
use App\Support\KriteriaLabel;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class KaprodiController extends Controller
{
    protected AkreditasiService $akreditasiService;

    protected AkademikService $akademikService;

    protected TridharmaService $tridharmaService;

    public function __construct(
        AkreditasiService $akreditasiService,
        AkademikService $akademikService,
        TridharmaService $tridharmaService
    ) {
        $this->akreditasiService = $akreditasiService;
        $this->akademikService = $akademikService;
        $this->tridharmaService = $tridharmaService;
    }

    /**
     * Helper untuk mengekstrak array data dari response API atau return langsung jika sudah array.
     */
    protected function extractData(mixed $response, mixed $default = []): mixed
    {
        if ($response instanceof Response) {
            return $response->successful() ? ($response->json('data') ?? $default) : $default;
        }

        if (is_array($response)) {
            return $response;
        }

        return $default;
    }

    /**
     * Helper untuk memastikan nilai diekstrak sebagai string yang aman.
     */
    protected function extractString(mixed $value, string $default = '-'): string
    {
        if (is_null($value)) {
            return $default;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed !== '' ? $trimmed : $default;
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            $keys = [
                'nama_bidang', 'nama_jabatan', 'nama', 'name', 'nama_dosen',
                'bidang', 'keahlian', 'label', 'title', 'judul',
            ];
            foreach ($keys as $key) {
                if (! empty($value[$key]) && is_string($value[$key])) {
                    return trim($value[$key]);
                }
            }

            $first = reset($value);
            if (is_string($first)) {
                return trim($first);
            }
            if (is_array($first)) {
                foreach ($keys as $key) {
                    if (! empty($first[$key]) && is_string($first[$key])) {
                        return trim($first[$key]);
                    }
                }
            }
        }

        return $default;
    }

    /**
     * Tampilkan halaman Dashboard Kaprodi.
     */
    public function dashboard(Request $request): View
    {
        $dataErrors = [];

        $projectsResponse = $this->akreditasiService->getProjects();
        $projects = $this->extractData($projectsResponse);
        if (! $projectsResponse->successful() || ! is_array($projects)) {
            $projects = [];
            $dataErrors[] = 'Daftar project akreditasi tidak dapat dimuat dari server.';
        }

        $projectId = (string) $request->query('project_id', (string) ($projects[0]['id'] ?? ''));
        $projectName = '';
        foreach ($projects as $project) {
            if (is_array($project) && (string) ($project['id'] ?? '') === $projectId) {
                $projectName = (string) ($project['nama_project'] ?? '');
                break;
            }
        }

        // Progres keterisian bukti dan skor berasal dari agregasi database backend.
        $progress = [];
        $scoring = [];
        if ($projectId !== '') {
            try {
                $progressResponse = $this->akreditasiService->getDashboardProgress($projectId);
                if ($progressResponse->successful()) {
                    $progress = $this->extractData($progressResponse);
                } else {
                    $dataErrors[] = 'Progres pengisian borang tidak dapat dimuat dari server.';
                }
            } catch (\Throwable) {
                $dataErrors[] = 'Koneksi ke server progres pengisian gagal.';
            }

            $scoringResult = $this->akreditasiService->getScoringResult($projectId);
            if (! empty($scoringResult['success']) && is_array($scoringResult['data'] ?? null)) {
                $scoring = $scoringResult['data'];
            } else {
                $dataErrors[] = 'Rekap skor sementara tidak dapat dimuat dari server.';
            }
        } else {
            $dataErrors[] = 'Project akreditasi belum tersedia.';
        }

        $progress = is_array($progress) ? $progress : [];
        $kriteriaProgress = [];
        foreach ((array) ($progress['kriteria'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $persen = round((float) ($row['progres_persen'] ?? 0));
            [$status, $badge, $barColor] = match (true) {
                $persen >= 100 => ['Lengkap', 'bg-emerald-50 text-emerald-600 border-emerald-100', 'bg-emerald-600'],
                $persen >= 50 => ['Berjalan', 'bg-sky-50 text-additional border-sky-100', 'bg-additional'],
                default => ['Tertinggal', 'bg-amber-50 text-amber-600 border-amber-100', 'bg-amber-400'],
            };

            $kriteriaProgress[] = [
                'kode' => (string) ($row['kode_kriteria'] ?? ''),
                'kriteria' => KriteriaLabel::format($row['kode_kriteria'] ?? null, $row['nama_kriteria'] ?? null),
                'persen' => $persen,
                'bar_color' => $barColor,
                'terisi' => ((int) ($row['indikator_terisi_bukti'] ?? 0)).'/'.((int) ($row['total_indikator'] ?? 0)),
                'status' => $status,
                'badge' => $badge,
            ];
        }

        $totalIndikator = (int) ($progress['total_indikator'] ?? 0);
        $indikatorTerisi = (int) ($progress['indikator_terisi_bukti'] ?? 0);
        $persentase = (int) round((float) ($progress['progres_total_persen'] ?? 0));

        // Skala resmi 400 = bobot × (skorRubrik/4); threshold 361/301/200.
        $nilaiAkhir = isset($scoring['total_skor']) ? (float) $scoring['total_skor'] : null;
        $predikat = isset($scoring['predikat']) ? (string) $scoring['predikat'] : null;
        $skorList = [];
        foreach ((array) ($scoring['rincian_kriteria'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $totalBobot = (float) ($row['total_bobot'] ?? 0);
            $skorTerbobot = (float) ($row['total_skor_terbobot'] ?? 0);
            $persenSkor = $totalBobot > 0 ? min(100, round(($skorTerbobot / $totalBobot) * 100)) : 0;

            $skorList[] = [
                'nama' => KriteriaLabel::format($row['kode_kriteria'] ?? null, $row['nama_kriteria'] ?? null),
                'skor' => number_format($skorTerbobot, 2, ',', '.'),
                'bobot' => number_format($totalBobot, 2, ',', '.'),
                'persen' => $persenSkor,
                'capai' => $persenSkor >= 75,
            ];
        }

        $spmiAuditResponse = $this->akreditasiService->getSpmiAudit();
        $spmiAuditList = $this->extractData($spmiAuditResponse);
        $spmiAuditList = is_array($spmiAuditList) ? array_values(array_filter($spmiAuditList, 'is_array')) : [];
        if (! $spmiAuditResponse->successful()) {
            $dataErrors[] = 'Status audit SPMI tidak dapat dimuat dari server.';
        }

        $auditStats = ['terbuka' => 0, 'menunggu' => 0, 'selesai' => 0];
        foreach ($spmiAuditList as $audit) {
            $statusAudit = strtolower((string) ($audit['status'] ?? $audit['status_tindak_lanjut'] ?? ''));
            if (str_contains($statusAudit, 'selesai') || str_contains($statusAudit, 'closed')) {
                $auditStats['selesai']++;
            } elseif (str_contains($statusAudit, 'menunggu') || str_contains($statusAudit, 'pending')) {
                $auditStats['menunggu']++;
            } else {
                $auditStats['terbuka']++;
            }
        }

        $selfAssessment = $this->extractData($this->akreditasiService->getSelfAssessment());

        return view('pages.kaprodi.dashboard', [
            'projectId' => $projectId,
            'projectName' => $projectName,
            'projects' => is_array($projects) ? $projects : [],
            'kriteriaProgress' => $kriteriaProgress,
            'spmiAuditList' => $spmiAuditList,
            'auditStats' => $auditStats,
            'selfAssessment' => $selfAssessment,
            'totalIndikator' => $totalIndikator,
            'indikatorTerisi' => $indikatorTerisi,
            'persentase' => $persentase,
            'skorList' => $skorList,
            'nilaiAkhir' => $nilaiAkhir,
            'predikat' => $predikat,
            'dataError' => $dataErrors === [] ? null : implode(' ', array_unique($dataErrors)),
        ]);
    }

    /**
     * Tampilkan halaman Project Akreditasi Kaprodi.
     */
    public function project(Request $request): View
    {
        // 1. Ambil daftar project akreditasi dari API
        $projectsResponse = $this->akreditasiService->getProjects();
        $projects = $this->extractData($projectsResponse);

        // 2. Ambil master data lembaga, versi instrumen, dan instrumen terformat
        $lembagaList = $this->extractData($this->akreditasiService->getLembaga());
        $versiList = $this->extractData($this->akreditasiService->getVersiInstrumen());
        $instrumenList = $this->getFormattedInstrumenList();

        // 3. Hitung statistik
        $currentYear = (int) date('Y');
        $totalProject = count($projects);
        $tahunBerjalanCount = 0;
        $inProgressCount = 0;
        $draftCount = 0;
        $selesaiCount = 0;
        $pendingCount = 0;
        $cancelCount = 0;

        foreach ($projects as $p) {
            if ((int) ($p['tahun_target_submit'] ?? 0) === $currentYear) {
                $tahunBerjalanCount++;
            }
            $st = strtolower(trim((string) ($p['status_project'] ?? 'draft')));
            $normalizedStatus = str_replace([' ', '-'], '_', $st);

            if ($normalizedStatus === 'draft') {
                $draftCount++;
            } elseif ($normalizedStatus === 'in_progress' || $normalizedStatus === 'on_progress' || $normalizedStatus === 'pengisian' || str_contains($st, 'progress')) {
                $inProgressCount++;
            } elseif ($normalizedStatus === 'selesai' || str_contains($st, 'selesai') || str_contains($st, 'tuntas')) {
                $selesaiCount++;
            } elseif ($normalizedStatus === 'pending') {
                $pendingCount++;
            } elseif ($normalizedStatus === 'cancel') {
                $cancelCount++;
            } else {
                $draftCount++;
            }
        }

        $activeInstrumen = '2.1';
        if (! empty($versiList[0]['nomor_versi'])) {
            $activeInstrumen = (string) $versiList[0]['nomor_versi'];
        }

        $stats = [
            'total' => $totalProject,
            'tahun_berjalan' => $tahunBerjalanCount,
            'in_progress' => $inProgressCount,
            'on_progress' => $inProgressCount,
            'draft' => $draftCount,
            'selesai' => $selesaiCount,
            'pending' => $pendingCount,
            'cancel' => $cancelCount,
            'rata_kelengkapan' => $totalProject > 0 ? '0%' : '—',
            'instrumen_aktif' => $activeInstrumen,
        ];

        return view('pages.kaprodi.project', [
            'projects' => $projects,
            'lembagaList' => $lembagaList,
            'instrumenList' => $instrumenList,
            'stats' => $stats,
        ]);
    }

    /**
     * Mengambil dan memformat master data instrumen akreditasi (format: Lembaga - Versi - Jenjang - Jenis).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getFormattedInstrumenList(bool $useFallback = true): array
    {
        $raw = [];
        try {
            $res = $this->akreditasiService->getInstrumens();
            if ($res->successful()) {
                $raw = $this->extractData($res);
            }
        } catch (\Throwable) {
            $raw = [];
        }

        if ($useFallback && empty($raw)) {
            $versiList = $this->extractData($this->akreditasiService->getVersiInstrumen());
            $firstVersi = $versiList[0] ?? ['id' => 1, 'nomor_versi' => '2.1'];

            $raw = [
                [
                    'id' => 1,
                    'id_versi_instrumen' => $firstVersi['id'] ?? 1,
                    'id_jenjang' => 1,
                    'id_jenis_instrumen' => 1,
                    'nama_lembaga' => 'LAM INFOKOM',
                    'nomor_versi' => $firstVersi['nomor_versi'] ?? '2.1',
                    'nama_jenjang' => 'Sarjana',
                    'nama_jenis' => 'APS',
                ],
                [
                    'id' => 2,
                    'id_versi_instrumen' => $firstVersi['id'] ?? 1,
                    'id_jenjang' => 2,
                    'id_jenis_instrumen' => 1,
                    'nama_lembaga' => 'LAM INFOKOM',
                    'nomor_versi' => $firstVersi['nomor_versi'] ?? '2.1',
                    'nama_jenjang' => 'Magister Terapan',
                    'nama_jenis' => 'APS',
                ],
            ];
        }

        $formatted = [];
        foreach ($raw as $item) {
            $defaultLabel = $useFallback ? 'LAM INFOKOM' : '-';
            $lembaga = $item['versi_instrumen']['lembaga']['nama_lembaga']
                ?? ($item['nama_lembaga'] ?? ($item['lembaga']['nama_lembaga'] ?? $defaultLabel));

            $versi = $item['versi_instrumen']['nomor_versi']
                ?? ($item['nomor_versi'] ?? ($item['versi'] ?? ($useFallback ? '2.1' : '-')));
            if (! str_starts_with(strtolower((string) $versi), 'v')) {
                $versi = 'v'.$versi;
            }

            $jenjang = $item['jenjang']['nama_jenjang']
                ?? ($item['nama_jenjang'] ?? ($item['jenjang'] ?? ($useFallback ? 'Sarjana' : '-')));

            $jenis = $item['jenis_instrumen']['nama_jenis']
                ?? ($item['nama_jenis'] ?? ($item['jenis'] ?? ($useFallback ? 'APS' : '-')));

            $item['formatted_label'] = "{$lembaga} - {$versi} - {$jenjang} - {$jenis}";
            $item['id_versi_instrumen'] = $item['id_versi_instrumen'] ?? ($item['versi_instrumen']['id'] ?? ($useFallback ? 1 : null));
            $item['id_jenjang'] = $item['id_jenjang'] ?? ($item['jenjang']['id'] ?? ($useFallback ? 1 : null));
            $item['id_jenis_instrumen'] = $item['id_jenis_instrumen'] ?? ($item['jenis_instrumen']['id'] ?? ($useFallback ? 1 : null));

            $formatted[] = $item;
        }

        return $formatted;
    }

    /**
     * Simpan project akreditasi baru ke API.
     */
    public function storeProject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_project' => 'required|string|max:255',
            'tahun_target_submit' => 'required|numeric',
            'id_prodi' => 'nullable|integer',
            'id_instrumen' => 'nullable',
            'id_versi_instrumen' => 'nullable|integer',
            'id_jenjang' => 'nullable|integer',
            'id_jenis_instrumen' => 'nullable|integer',
            'status_project' => 'nullable|string',
        ]);

        $idInstrumen = $request->input('id_instrumen');
        $idVersi = $request->input('id_versi_instrumen');
        $idJenjang = $request->input('id_jenjang');
        $idJenis = $request->input('id_jenis_instrumen');

        if ($idInstrumen && (! $idVersi || ! $idJenjang || ! $idJenis)) {
            $list = $this->getFormattedInstrumenList();
            foreach ($list as $ins) {
                if ((string) ($ins['id'] ?? '') === (string) $idInstrumen) {
                    $idVersi = $idVersi ?: ($ins['id_versi_instrumen'] ?? 1);
                    $idJenjang = $idJenjang ?: ($ins['id_jenjang'] ?? 1);
                    $idJenis = $idJenis ?: ($ins['id_jenis_instrumen'] ?? 1);
                    break;
                }
            }
        }

        $rawStatus = $request->input('status_project', 'Draft');
        $statusMap = [
            'draft' => 'Draft',
            'in_progress' => 'On Progress',
            'in progress' => 'On Progress',
            'on_progress' => 'On Progress',
            'on progress' => 'On Progress',
            'pending' => 'Pending',
            'cancel' => 'Cancel',
            'selesai' => 'Selesai',
        ];
        $normalizedStatus = $statusMap[strtolower(trim((string) $rawStatus))] ?? $rawStatus;

        $payload = [
            'id_prodi' => (int) ($request->input('id_prodi') ?: 1),
            'id_versi_instrumen' => (int) ($idVersi ?: 1),
            'id_jenjang' => (int) ($idJenjang ?: 1),
            'id_jenis_instrumen' => (int) ($idJenis ?: 1),
            'nama_project' => $validated['nama_project'],
            'tahun_target_submit' => (int) $validated['tahun_target_submit'],
            'status_project' => $normalizedStatus,
        ];

        if ($idInstrumen) {
            $payload['id_instrumen'] = is_numeric($idInstrumen) ? (int) $idInstrumen : $idInstrumen;
        }

        try {
            $response = $this->akreditasiService->createProject($payload);
            if ($response->successful()) {
                return redirect()->route('kaprodi.project')->with('success', 'Project akreditasi berhasil dibuat!');
            }

            $errMsg = $response->json('message') ?? 'Gagal membuat project akreditasi.';
            if (! empty($response->json('errors'))) {
                $firstErr = collect($response->json('errors'))->flatten()->first();
                if ($firstErr) {
                    $errMsg .= " ({$firstErr})";
                }
            }

            return redirect()->route('kaprodi.project')->with('error', $errMsg);
        } catch (\Throwable $e) {
            return redirect()->route('kaprodi.project')->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    /**
     * Perbarui project akreditasi di API.
     */
    public function updateProject(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_project' => 'required|string|max:255',
            'tahun_target_submit' => 'required|numeric',
            'id_prodi' => 'nullable|integer',
            'id_instrumen' => 'nullable',
            'id_versi_instrumen' => 'nullable|integer',
            'id_jenjang' => 'nullable|integer',
            'id_jenis_instrumen' => 'nullable|integer',
            'status_project' => 'nullable|string',
        ]);

        $idInstrumen = $request->input('id_instrumen');
        $idVersi = $request->input('id_versi_instrumen');
        $idJenjang = $request->input('id_jenjang');
        $idJenis = $request->input('id_jenis_instrumen');

        if ($idInstrumen && (! $idVersi || ! $idJenjang || ! $idJenis)) {
            $list = $this->getFormattedInstrumenList();
            foreach ($list as $ins) {
                if ((string) ($ins['id'] ?? '') === (string) $idInstrumen) {
                    $idVersi = $idVersi ?: ($ins['id_versi_instrumen'] ?? 1);
                    $idJenjang = $idJenjang ?: ($ins['id_jenjang'] ?? 1);
                    $idJenis = $idJenis ?: ($ins['id_jenis_instrumen'] ?? 1);
                    break;
                }
            }
        }

        $payload = [
            'id_prodi' => (int) ($request->input('id_prodi') ?: 1),
            'id_versi_instrumen' => (int) ($idVersi ?: 1),
            'id_jenjang' => (int) ($idJenjang ?: 1),
            'id_jenis_instrumen' => (int) ($idJenis ?: 1),
            'nama_project' => $validated['nama_project'],
            'tahun_target_submit' => (int) $validated['tahun_target_submit'],
        ];

        if ($idInstrumen) {
            $payload['id_instrumen'] = is_numeric($idInstrumen) ? (int) $idInstrumen : $idInstrumen;
        }

        if ($request->filled('status_project')) {
            $rawStatus = $request->input('status_project');
            $statusMap = [
                'draft' => 'Draft',
                'in_progress' => 'On Progress',
                'in progress' => 'On Progress',
                'on_progress' => 'On Progress',
                'on progress' => 'On Progress',
                'pending' => 'Pending',
                'cancel' => 'Cancel',
                'selesai' => 'Selesai',
            ];
            $payload['status_project'] = $statusMap[strtolower(trim((string) $rawStatus))] ?? $rawStatus;
        }

        try {
            $response = $this->akreditasiService->updateProject($id, $payload);
            if ($response->successful()) {
                return redirect()->back()->with('success', 'Project akreditasi berhasil diperbarui!');
            }

            $errMsg = $response->json('message') ?? 'Gagal memperbarui project akreditasi.';
            if (! empty($response->json('errors'))) {
                $firstErr = collect($response->json('errors'))->flatten()->first();
                if ($firstErr) {
                    $errMsg .= " ({$firstErr})";
                }
            }

            return redirect()->back()->with('error', $errMsg);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    /**
     * Buat Cepat Project Sarjana 2.1 dengan id_prodi: 101.
     *
     * Ringkasan hasil API dinormalisasi sebelum ditampilkan: project_id,
     * snapshot_kalimat, auto_evidence, completion_percent, dan auto_attach.
     */
    public function quickCreateProject(Request $request): RedirectResponse|JsonResponse
    {
        if (! $this->canManageAutoEvidence()) {
            $message = 'Hanya Kaprodi atau Administrator yang dapat membuat project secara cepat.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }

            return redirect()->route('kaprodi.project')->with('error', $message);
        }

        try {
            $payload = [
                'id_prodi' => (int) $request->input('id_prodi', 101),
            ];

            $response = $this->akreditasiService->quickCreateProject($payload);
            $body = $response->json();
            $apiData = is_array($body) ? ($body['data'] ?? $body) : [];
            $apiData = is_array($apiData) ? $apiData : [];
            $summary = $this->normalizeQuickCreateSummary($apiData);
            $successMessage = is_array($body) && ! empty($body['message'])
                ? (string) $body['message']
                : 'Project Sarjana 2.1 berhasil dibuat secara otomatis!';

            if ($request->wantsJson() || $request->ajax()) {
                if ($response->successful()) {
                    return response()->json([
                        'success' => true,
                        'message' => $successMessage,
                        'data' => $apiData,
                        'summary' => $summary,
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => is_array($body) ? ($body['message'] ?? 'Gagal membuat Project Sarjana 2.1 di server API.') : 'Gagal membuat Project Sarjana 2.1 di server API.',
                    'errors' => is_array($body) ? ($body['errors'] ?? null) : null,
                ], $response->status() ?: 400);
            }

            if ($response->successful()) {
                return redirect()->route('kaprodi.project')
                    ->with('success', $successMessage)
                    ->with('quick_create_summary', $summary);
            }

            return redirect()->route('kaprodi.project')->with('error', $this->apiErrorMessage($response->status(), $body, 'Gagal membuat Project Sarjana 2.1.'));
        } catch (\Throwable $e) {
            $message = 'Terjadi kesalahan sistem: '.$e->getMessage();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 500);
            }

            return redirect()->route('kaprodi.project')->with('error', $message);
        }
    }

    /**
     * Normalisasi ringkasan quick-create agar UI tidak bergantung pada banyak alias field API.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeQuickCreateSummary(array $data): array
    {
        $project = is_array($data['project'] ?? null) ? $data['project'] : [];
        $projectId = $data['project_id']
            ?? $data['id_project']
            ?? $project['id']
            ?? $project['id_project']
            ?? null;

        $snapshot = $this->quickCreateList([
            $data['snapshot_kalimat'] ?? null,
            $data['snapshot_kalimats'] ?? null,
            $data['ringkasan_kalimat'] ?? null,
            $data['kalimat_otomatis'] ?? null,
        ]);

        $evidence = $this->quickCreateList([
            $data['auto_evidence'] ?? null,
            $data['evidence_auto'] ?? null,
            $data['auto_evidence_attached'] ?? null,
        ]);

        $progress = is_array($data['progress'] ?? null) ? $data['progress'] : [];
        $completionPercent = $data['completion_percent']
            ?? $data['persentase_kelengkapan']
            ?? $data['completion']
            ?? $progress['completion_percent']
            ?? $progress['progres_total_persen']
            ?? null;

        $autoAttachSource = $data['auto_attach']
            ?? $data['ringkasan_auto_attach']
            ?? $data['auto_attach_log']
            ?? null;
        $autoAttach = is_array($autoAttachSource) ? $autoAttachSource : [];
        $autoAttach['attached'] = $this->quickCreateCount($autoAttach['attached'] ?? $autoAttach['berhasil'] ?? $evidence);
        $autoAttach['failed'] = $this->quickCreateCount($autoAttach['failed'] ?? $autoAttach['gagal'] ?? ($data['auto_attach_failed'] ?? null));

        $byIndicator = $this->quickCreateList([
            $data['completion_by_indicator'] ?? null,
            $data['kelengkapan_per_indikator'] ?? null,
            $data['progress_per_indikator'] ?? null,
        ]);
        if ($byIndicator === []) {
            $byIndicator = $this->quickCreateCompletionFromSnapshots($snapshot);
        }

        return [
            'project_id' => is_scalar($projectId) ? (string) $projectId : null,
            'snapshot_kalimat' => $snapshot,
            'auto_evidence' => $evidence,
            'completion_percent' => is_numeric($completionPercent) ? round((float) $completionPercent, 2) : null,
            'completion_by_indicator' => $byIndicator,
            'auto_attach' => $autoAttach,
            'is_simulation' => (bool) ($data['is_simulation'] ?? $data['is_simulated'] ?? false),
        ];
    }

    /**
     * @param  array<int, mixed>  $candidates
     * @return array<int, mixed>
     */
    protected function quickCreateList(array $candidates): array
    {
        foreach ($candidates as $candidate) {
            if (is_array($candidate)) {
                if (array_is_list($candidate)) {
                    return $candidate;
                }

                foreach (['items', 'data', 'rows', 'list'] as $key) {
                    if (is_array($candidate[$key] ?? null)) {
                        return array_is_list($candidate[$key]) ? $candidate[$key] : array_values($candidate[$key]);
                    }
                }

                return [$candidate];
            }
        }

        return [];
    }

    protected function quickCreateCount(mixed $value): int
    {
        if (is_array($value)) {
            return count($value);
        }

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @param  array<int, mixed>  $snapshots
     * @return array<int, array<string, mixed>>
     */
    protected function quickCreateCompletionFromSnapshots(array $snapshots): array
    {
        $result = [];
        foreach ($snapshots as $snapshot) {
            if (! is_array($snapshot)) {
                continue;
            }

            $result[] = [
                'kode_butir' => $snapshot['kode_butir'] ?? $snapshot['kode_indikator'] ?? null,
                'nama' => $snapshot['nama_indikator'] ?? $snapshot['deskripsi'] ?? null,
                'terpenuhi' => $snapshot['aspek_terpenuhi'] ?? $snapshot['terpenuhi'] ?? null,
                'total' => $snapshot['total_aspek'] ?? $snapshot['total'] ?? null,
                'persentase' => $snapshot['completion_percent'] ?? $snapshot['persentase_kelengkapan'] ?? $snapshot['kelengkapan_persen'] ?? null,
                'is_simulation' => (bool) ($snapshot['is_simulation'] ?? false),
            ];
        }

        return $result;
    }

    /**
     * Peran pengguna saat ini dari session (tanpa menyimpan credential baru).
     */
    protected function currentRole(): string
    {
        $user = session('user', []);
        $role = is_array($user) ? ($user['role'] ?? $user['role_name'] ?? '') : '';

        return strtolower(trim((string) $role));
    }

    /**
     * Cek apakah sebuah record user memiliki peran DOSEN.
     *
     * API akademik dapat mengirim peran sebagai string tunggal maupun array
     * role, jadi keduanya dibaca di sini.
     */
    protected function userHasDosenRole(mixed $user): bool
    {
        if (! is_array($user)) {
            return false;
        }

        $roles = [];
        foreach (['role', 'role_name', 'nama_role'] as $key) {
            $rawRole = $user[$key] ?? null;
            if (is_array($rawRole)) {
                foreach ($rawRole as $role) {
                    $roles[] = is_array($role)
                        ? ($role['name'] ?? $role['role'] ?? $role['nama'] ?? null)
                        : $role;
                }
            } elseif ($rawRole !== null) {
                $roles[] = $rawRole;
            }
        }

        foreach (['roles', 'role_names'] as $key) {
            $rawRoles = $user[$key] ?? null;
            if (is_array($rawRoles)) {
                foreach ($rawRoles as $role) {
                    $roles[] = is_array($role)
                        ? ($role['name'] ?? $role['role'] ?? $role['nama'] ?? null)
                        : $role;
                }
            } elseif (is_string($rawRoles)) {
                $roles[] = $rawRoles;
            }
        }

        foreach ($roles as $role) {
            if (is_array($role)) {
                continue;
            }

            if (strtolower(trim((string) $role)) === 'dosen') {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil user berrole DOSEN dari endpoint akademik /api/users.
     *
     * Dokumentasi endpoint belum mencantumkan filter `role` atau `per_page`,
     * jadi filter DOSEN dan pagination ditangani di sini.
     *
     * @return array{users: array<int, array<string, mixed>>, error: string|null}
     */
    protected function fetchDosenUsersFromAkademikApi(): array
    {
        $token = (string) session('access_token');
        if ($token === '' || $token === 'local-dev-token') {
            return [
                'users' => [],
                'error' => 'Sesi login akademik belum tersedia atau tidak valid. Silakan login kembali.',
            ];
        }

        $users = [];
        $seenIds = [];
        $error = null;
        $page = 1;
        $lastPage = 1;
        $maxPages = 20;

        do {
            try {
                $response = $this->akademikService->getUserList($page > 1 ? ['page' => $page] : []);
            } catch (\Throwable) {
                $error = 'Daftar pengguna dosen tidak dapat dimuat dari API akademik.';
                break;
            }

            if (! $response->successful()) {
                $error = match ($response->status()) {
                    401 => 'Sesi login akademik tidak valid atau telah berakhir. Silakan login kembali.',
                    403 => 'Akses daftar pengguna akademik ditolak.',
                    default => 'Daftar pengguna dosen tidak dapat dimuat dari API akademik.',
                };
                break;
            }

            $payload = $response->json();
            $payload = is_array($payload) ? $payload : [];
            $container = $payload['data'] ?? [];
            $isPaginator = is_array($container) && isset($container['data']) && is_array($container['data']);
            $pagination = $isPaginator ? $container : $payload;
            $rawUsers = $isPaginator
                ? $container['data']
                : (is_array($container) ? $container : []);

            foreach ($rawUsers as $user) {
                if (! $this->userHasDosenRole($user)) {
                    continue;
                }

                $userId = filter_var($user['id'] ?? null, FILTER_VALIDATE_INT);
                $nama = $this->extractString($user['nama'] ?? ($user['name'] ?? null), '');
                if ($userId === false || $userId < 1 || $nama === '' || isset($seenIds[$userId])) {
                    continue;
                }
                $seenIds[$userId] = true;

                $users[] = [
                    'id' => (int) $userId,
                    'nama' => $nama,
                    'email' => $this->extractString($user['email'] ?? null, ''),
                    'nidn' => $this->extractString($user['nidn'] ?? null, '-'),
                    'bidang_keahlian' => $this->extractString($user['bidang_keahlian'] ?? null, '-'),
                    'jabatan' => $this->extractString($user['jabatan_akademik'] ?? ($user['jabatan'] ?? null), '-'),
                ];
            }

            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
            $detectedLastPage = (int) ($pagination['last_page'] ?? ($meta['last_page'] ?? 1));
            $lastPage = $detectedLastPage > 1 ? min($detectedLastPage, $maxPages) : 1;
            $page++;
        } while ($page <= $lastPage && $rawUsers !== []);

        if ($users === [] && $error === null) {
            $error = 'API akademik tidak mengembalikan pengguna berrole DOSEN; penugasan PJ/PIC tidak dapat dibuat.';
        }

        return ['users' => $users, 'error' => $error];
    }

    protected function canManageAutoEvidence(): bool
    {
        $role = $this->currentRole();

        return str_contains($role, 'admin') || str_contains($role, 'kaprodi');
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    protected function apiErrorMessage(int $status, ?array $body, string $fallback): string
    {
        $message = is_array($body) ? ($body['message'] ?? null) : null;

        if ($status === 409) {
            return 'Kalimat otomatis tidak dapat diubah setelah dibuat';
        }

        if ($status === 401) {
            return 'Sesi Anda telah berakhir. Silakan masuk kembali.';
        }

        if ($status === 403) {
            return 'Anda tidak memiliki izin untuk melakukan aksi ini.';
        }

        if ($status === 404) {
            return 'Data indikator atau narasi tidak ditemukan.';
        }

        if ($status >= 500) {
            return 'Server akreditasi sedang bermasalah. Silakan coba kembali.';
        }

        if ($status === 422 && is_array($body) && ! empty($body['errors'])) {
            $first = collect($body['errors'])->flatten()->first();
            if (is_string($first) && $first !== '') {
                return 'Data tidak valid: '.$first;
            }
        }

        return is_string($message) && $message !== '' ? $message : $fallback;
    }

    /**
     * Ubah status project akreditasi (draft, in_progress, pending, cancel, selesai). Khusus untuk Kaprodi.
     */
    public function updateStatusProject(Request $request, $id): RedirectResponse|JsonResponse
    {
        $userRole = strtolower((string) (session('user.role') ?? session('user.role_name') ?? ''));
        if (! str_contains($userRole, 'kaprodi') && ! str_contains($userRole, 'admin')) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Hanya Kaprodi atau Administrator yang dapat mengubah status project akreditasi.'], 403);
            }

            return redirect()->back()->with('error', 'Hanya Kaprodi yang dapat mengubah status project akreditasi.');
        }

        $rawStatus = (string) $request->input('status_project', '');
        $normalizedMap = [
            'draft' => 'Draft',
            'in_progress' => 'On Progress',
            'on_progress' => 'On Progress',
            'on progress' => 'On Progress',
            'pengisian' => 'On Progress',
            'pending' => 'Pending',
            'cancel' => 'Cancel',
            'selesai' => 'Selesai',
        ];
        $targetStatus = $normalizedMap[strtolower(trim($rawStatus))] ?? $rawStatus;
        $request->merge(['status_project' => $targetStatus]);

        $validated = $request->validate([
            'status_project' => 'required|string|in:Draft,On Progress,Pending,Cancel,Pengisian,Review,Selesai',
        ]);

        $statusProject = $validated['status_project'];

        try {
            $currentData = [];
            try {
                $currentRes = $this->akreditasiService->getProject($id);
                if ($currentRes->successful()) {
                    $currentData = $currentRes->json('data') ?? [];
                }
            } catch (\Throwable) {
                $currentData = [];
            }

            if (empty($currentData)) {
                $allProjects = $this->extractData($this->akreditasiService->getProjects());
                foreach ($allProjects as $p) {
                    if ((string) ($p['id'] ?? '') === (string) $id) {
                        $currentData = $p;
                        break;
                    }
                }
            }

            $payload = [
                'id_prodi' => (int) ($currentData['id_prodi'] ?? 1),
                'id_versi_instrumen' => (int) ($currentData['id_versi_instrumen'] ?? 1),
                'id_jenjang' => (int) ($currentData['id_jenjang'] ?? 1),
                'id_jenis_instrumen' => (int) ($currentData['id_jenis_instrumen'] ?? 1),
                'nama_project' => $currentData['nama_project'] ?? 'Project Akreditasi',
                'tahun_target_submit' => (int) ($currentData['tahun_target_submit'] ?? date('Y')),
                'status_project' => $statusProject,
            ];

            $response = $this->akreditasiService->updateProjectStatus($id, $payload);

            $statusLabels = [
                'Draft' => 'Draft',
                'On Progress' => 'On Progress',
                'Pending' => 'Pending',
                'Cancel' => 'Cancel',
                'Selesai' => 'Selesai',
            ];
            $label = $statusLabels[$statusProject] ?? $statusProject;

            if ($request->wantsJson() || $request->ajax()) {
                if ($response->successful()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Status project berhasil diubah menjadi {$label}.",
                        'data' => $payload,
                    ]);
                }

                $apiErrors = $response->json('errors');
                $apiMessage = $response->json('message') ?? 'Gagal memperbarui status project di server.';
                if (! empty($apiErrors)) {
                    $apiMessage .= ' Detail: '.implode(' ', array_map(
                        fn ($msgs) => is_array($msgs) ? implode(' ', $msgs) : $msgs,
                        $apiErrors
                    ));
                }

                return response()->json([
                    'success' => false,
                    'message' => $apiMessage,
                ], $response->status() ?: 400);
            }

            if ($response->successful()) {
                return redirect()->back()->with('success', "Status project berhasil diubah menjadi {$label}.");
            }

            $apiErrors = $response->json('errors');
            $apiMessage = $response->json('message') ?? 'Gagal memperbarui status project.';
            if (! empty($apiErrors)) {
                $apiMessage .= ' Detail: '.implode(' ', array_map(
                    fn ($msgs) => is_array($msgs) ? implode(' ', $msgs) : $msgs,
                    $apiErrors
                ));
            }

            return redirect()->back()->with('error', $apiMessage);
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terjadi kesalahan sistem: '.$e->getMessage()], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    /**
     * Pengecekan kesiapan submit (Readiness Check) project akreditasi.
     */
    public function projectReadiness(Request $request, $id): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getProjectReadiness($id);

            if (in_array($response->status(), [401, 403, 404], true)) {
                $message = match ($response->status()) {
                    401 => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                    403 => 'Anda tidak memiliki akses ke data readiness project ini.',
                    404 => 'Project atau data readiness tidak ditemukan.',
                };

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $response->status());
            }

            if ($response->successful()) {
                $payload = $response->json();
                $readinessData = $payload['data'] ?? null;
                if (($payload['success'] ?? false) !== true || ! is_array($readinessData)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Respons server tidak memuat data readiness yang valid.',
                    ], 502);
                }

                $readinessData = $this->normalizeProjectReadinessData($readinessData);
                if ($readinessData === null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Format data readiness dari server tidak valid.',
                    ], 502);
                }

                $indicators = $this->extractData($this->akreditasiService->getIndikator());
                $picAssignments = $this->loadProjectPicAssignments($id, is_array($indicators) ? $indicators : []);

                return response()->json([
                    'success' => true,
                    'message' => $payload['message'] ?? 'Data kesiapan submit project berhasil dimuat.',
                    'data' => $this->mergeReadinessPicData($readinessData, $picAssignments),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data readiness dari server.',
            ], 502);
        } catch (\Throwable $e) {
            Log::error('Kaprodi readiness request failed', [
                'project_id' => (string) $id,
                'error_type' => get_debug_type($e),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memuat data readiness.',
            ], 500);
        }
    }

    /**
     * Normalize the upstream critical-indicator readiness response for the modal.
     *
     * @param  array<string, mixed>  $readinessData
     * @return array<string, mixed>|null
     */
    protected function normalizeProjectReadinessData(array $readinessData): ?array
    {
        if (isset($readinessData['indicators']) && is_array($readinessData['indicators'])) {
            $readinessData['total_indikator'] ??= count($readinessData['indicators']);
            $readinessData['scope_label'] = 'Butir indikator kritis dari endpoint readiness';
            $readinessData['data_available'] = true;
            $readinessData['indicator_list_is_partial'] = false;

            return $readinessData;
        }

        $unreadyIndicators = $readinessData['indikator_belum_siap'] ?? null;
        $criticalIndicatorCount = $readinessData['total_indikator_kritis'] ?? null;
        if (! is_array($unreadyIndicators) || ! is_numeric($criticalIndicatorCount)) {
            return null;
        }

        $criticalIndicatorCount = (int) $criticalIndicatorCount;
        if ($criticalIndicatorCount < 0 || count($unreadyIndicators) > $criticalIndicatorCount) {
            return null;
        }

        $indicators = [];
        foreach ($unreadyIndicators as $indicator) {
            if (! is_array($indicator) || ! is_array($indicator['belum_terpenuhi'] ?? null)) {
                return null;
            }

            $unmetRequirements = array_values(array_filter(
                $indicator['belum_terpenuhi'],
                fn (mixed $requirement): bool => is_string($requirement),
            ));
            if (count($unmetRequirements) !== count($indicator['belum_terpenuhi'])) {
                return null;
            }
            if (array_diff($unmetRequirements, ['pic', 'link_evidence', 'skor_reviewer']) !== []) {
                return null;
            }

            $hasPic = ! in_array('pic', $unmetRequirements, true);
            $hasEvidence = ! in_array('link_evidence', $unmetRequirements, true);
            $hasAssessment = ! in_array('skor_reviewer', $unmetRequirements, true);
            $missingItems = [];
            if (! $hasPic) {
                $missingItems[] = 'Belum memiliki PIC';
            }
            if (! $hasEvidence) {
                $missingItems[] = 'Belum ada link bukti';
            }
            if (! $hasAssessment) {
                $missingItems[] = 'Belum dinilai oleh reviewer';
            }

            $indicators[] = [
                'id_indikator' => $indicator['id_indikator'] ?? null,
                'kode_indikator' => $indicator['kode_indikator'] ?? null,
                'deskripsi_indikator' => $indicator['deskripsi_indikator'] ?? null,
                'has_pic' => $hasPic,
                'has_evidence' => $hasEvidence,
                'has_assessment' => $hasAssessment,
                'is_ready' => $missingItems === [],
                'missing_items' => $missingItems,
            ];
        }

        $readinessData['indicators'] = $indicators;
        $readinessData['total_indikator'] = $criticalIndicatorCount;
        $readinessData['scope_label'] = 'Butir indikator kritis dari endpoint readiness';
        $readinessData['data_available'] = true;
        $readinessData['indicator_list_is_partial'] = true;

        $unreadyCount = count(array_filter($indicators, fn (array $indicator): bool => ! $indicator['is_ready']));
        $readyCount = $criticalIndicatorCount - $unreadyCount;
        $readinessData['ready_indikator'] = $readyCount;
        $readinessData['unready_indikator'] = $unreadyCount;
        $readinessData['percentage'] = $criticalIndicatorCount > 0
            ? round(($readyCount / $criticalIndicatorCount) * 100)
            : 0;
        $readinessData['missing_pic_count'] = count(array_filter($indicators, fn (array $indicator): bool => ! $indicator['has_pic']));
        $readinessData['missing_evidence_count'] = count(array_filter($indicators, fn (array $indicator): bool => ! $indicator['has_evidence']));
        $readinessData['missing_assessment_count'] = count(array_filter($indicators, fn (array $indicator): bool => ! $indicator['has_assessment']));
        $readinessData['is_ready'] = $criticalIndicatorCount > 0 && $unreadyCount === 0;

        return $readinessData;
    }

    /**
     * Load distinct PIC assignments scoped to one project.
     *
     * @param  array<int, array<string, mixed>>  $indicators
     * @return array{available: bool, by_id: array<string, array<string, mixed>>, by_code: array<string, array<string, mixed>>, count: int}
     */
    protected function loadProjectPicAssignments(int|string $projectId, array $indicators = []): array
    {
        $sessionAssignments = session("plotting_assignments_{$projectId}", []);
        $hasSessionPic = is_array($sessionAssignments) && collect($sessionAssignments)->contains(
            fn (mixed $assignment): bool => is_array($assignment) && ! empty($assignment['pic']),
        );

        if ($indicators === [] && $hasSessionPic) {
            $indicators = $this->extractData($this->akreditasiService->getIndikator());
            $indicators = is_array($indicators) ? $indicators : [];
        }

        $indicatorIdByCode = [];
        $indicatorCodeById = [];
        foreach ($indicators as $indicator) {
            if (! is_array($indicator)) {
                continue;
            }

            $indicatorId = $indicator['id'] ?? $indicator['id_indikator'] ?? null;
            $indicatorCode = strtolower(trim((string) ($indicator['kode_indikator'] ?? $indicator['kode'] ?? '')));
            if ($indicatorId !== null && $indicatorCode !== '') {
                $indicatorIdByCode[$indicatorCode] = (string) $indicatorId;
                $indicatorCodeById[(string) $indicatorId] = $indicatorCode;
            }
        }

        $byId = [];
        $byCode = [];
        $mappingAvailable = false;

        try {
            $response = $this->akreditasiService->getMappingTim(['project_id' => $projectId]);
            $payload = $response->json();
            $mappingData = is_array($payload) ? ($payload['data'] ?? null) : null;
            $mappingAvailable = $response->successful()
                && ($payload['success'] ?? false) === true
                && is_array($mappingData);
            if ($mappingAvailable) {
                $mappings = $mappingData;
                if (is_array($mappings) && isset($mappings['data']) && is_array($mappings['data'])) {
                    $mappings = $mappings['data'];
                } elseif (is_array($mappings) && isset($mappings['mapping_tim']) && is_array($mappings['mapping_tim'])) {
                    $mappings = $mappings['mapping_tim'];
                } elseif (is_array($mappings) && isset($mappings['assignments']) && is_array($mappings['assignments'])) {
                    $mappings = $mappings['assignments'];
                }

                foreach (is_array($mappings) ? $mappings : [] as $mapping) {
                    if (! is_array($mapping) || strtoupper(trim((string) ($mapping['role'] ?? ''))) !== 'PIC') {
                        continue;
                    }

                    $mappingProjectId = $mapping['id_project'] ?? $mapping['project_id'] ?? $mapping['project']['id'] ?? null;
                    if ($mappingProjectId !== null && (string) $mappingProjectId !== (string) $projectId) {
                        continue;
                    }

                    $indicator = is_array($mapping['indikator'] ?? null) ? $mapping['indikator'] : [];
                    $indicatorId = $mapping['id_indikator'] ?? $indicator['id'] ?? null;
                    $indicatorCode = strtolower(trim((string) ($mapping['kode_indikator'] ?? $indicator['kode_indikator'] ?? $indicator['kode'] ?? '')));
                    if ($indicatorId === null && $indicatorCode !== '') {
                        $indicatorId = $indicatorIdByCode[$indicatorCode] ?? null;
                    }

                    $assignment = [
                        'id_indikator' => $indicatorId === null ? null : (string) $indicatorId,
                        'kode_indikator' => $indicatorCode,
                        'pic_name' => $mapping['user']['nama'] ?? $mapping['user_name'] ?? null,
                    ];
                    if ($indicatorId !== null) {
                        $key = (string) $indicatorId;
                        $byId[$key] = $assignment;
                        $indicatorCode = $indicatorCode ?: ($indicatorCodeById[$key] ?? '');
                    }
                    if ($indicatorCode !== '') {
                        $assignment['kode_indikator'] = $indicatorCode;
                        $byCode[$indicatorCode] = $assignment;
                    }
                }
            }
        } catch (\Throwable $e) {
            $mappingAvailable = false;
            Log::warning('Kaprodi PIC mapping request failed', [
                'project_id' => (string) $projectId,
                'error_type' => get_debug_type($e),
            ]);
        }

        foreach (is_array($sessionAssignments) ? $sessionAssignments : [] as $code => $assignment) {
            if (! is_array($assignment) || empty($assignment['pic'])) {
                continue;
            }

            $indicatorCode = strtolower(trim((string) $code));
            $indicatorId = $assignment['id_indikator'] ?? $indicatorIdByCode[$indicatorCode] ?? null;
            $picAssignment = [
                'id_indikator' => $indicatorId === null ? null : (string) $indicatorId,
                'kode_indikator' => $indicatorCode,
                'pic_name' => $assignment['pic'],
            ];
            if ($indicatorId !== null) {
                $byId[(string) $indicatorId] = $picAssignment;
            }
            if ($indicatorCode !== '') {
                $byCode[$indicatorCode] = $picAssignment;
            }
        }

        $unresolvedCodeCount = count(array_filter(
            $byCode,
            fn (array $assignment): bool => $assignment['id_indikator'] === null,
        ));

        return [
            'available' => $mappingAvailable || $hasSessionPic,
            'by_id' => $byId,
            'by_code' => $byCode,
            'count' => count($byId) + $unresolvedCodeCount,
        ];
    }

    /**
     * Reconcile readiness PIC state against project-scoped plotting assignments.
     *
     * @param  array<string, mixed>  $backendData
     * @param  array{available: bool, by_id: array<string, array<string, mixed>>, by_code: array<string, array<string, mixed>>, count: int}  $picAssignments
     * @return array<string, mixed>
     */
    protected function mergeReadinessPicData(array $backendData, array $picAssignments): array
    {
        $indicators = $backendData['indicators'] ?? [];
        if (! $picAssignments['available'] || ! is_array($indicators)) {
            $backendData['pic_data_available'] = false;

            return $backendData;
        }

        $normalizedIndicators = [];
        $missingPicCount = 0;
        $missingEvidenceCount = 0;
        $missingAssessmentCount = 0;

        foreach ($indicators as $indicator) {
            if (! is_array($indicator)) {
                continue;
            }

            $indicatorId = (string) ($indicator['id_indikator'] ?? $indicator['id'] ?? $indicator['indikator']['id'] ?? '');
            $indicatorCode = strtolower(trim((string) ($indicator['kode_indikator'] ?? $indicator['indikator']['kode_indikator'] ?? '')));
            $picAssignment = ($indicatorId !== '' ? ($picAssignments['by_id'][$indicatorId] ?? null) : null)
                ?? ($indicatorCode !== '' ? ($picAssignments['by_code'][$indicatorCode] ?? null) : null);
            $hasPic = is_array($picAssignment);

            $indicator['has_pic'] = $hasPic;
            $indicator['pic_name'] = $hasPic ? ($picAssignment['pic_name'] ?? null) : null;
            $missingItems = array_values(array_filter(
                is_array($indicator['missing_items'] ?? null) ? $indicator['missing_items'] : [],
                fn (mixed $item): bool => is_string($item) && $item !== 'Belum memiliki PIC',
            ));

            if (! $hasPic) {
                $missingItems[] = 'Belum memiliki PIC';
                $missingPicCount++;
            }
            if (empty($indicator['has_evidence'])) {
                $missingItems[] = 'Belum ada link bukti';
                $missingEvidenceCount++;
            }
            if (empty($indicator['has_assessment'])) {
                $missingItems[] = 'Belum dinilai oleh reviewer';
                $missingAssessmentCount++;
            }

            $indicator['missing_items'] = array_values(array_unique($missingItems));
            $indicator['is_ready'] = $missingItems === [];
            $normalizedIndicators[] = $indicator;
        }

        $total = max(0, (int) ($backendData['total_indikator'] ?? count($normalizedIndicators)));
        $unreadyCount = count(array_filter($normalizedIndicators, fn (array $indicator): bool => empty($indicator['is_ready'])));
        if (! empty($backendData['indicator_list_is_partial'])) {
            $unreadyCount = min($total, $unreadyCount);
            $readyCount = $total - $unreadyCount;
        } else {
            $readyCount = count(array_filter($normalizedIndicators, fn (array $indicator): bool => ! empty($indicator['is_ready'])));
            $unreadyCount = max(0, $total - $readyCount);
        }

        $backendData['indicators'] = $normalizedIndicators;
        $backendData['total_indikator'] = $total;
        $backendData['ready_indikator'] = $readyCount;
        $backendData['unready_indikator'] = $unreadyCount;
        $backendData['percentage'] = $total > 0 ? round(($readyCount / $total) * 100) : 0;
        $backendData['missing_pic_count'] = $missingPicCount;
        $backendData['missing_evidence_count'] = $missingEvidenceCount;
        $backendData['missing_assessment_count'] = $missingAssessmentCount;
        $backendData['is_ready'] = $unreadyCount === 0 && $total > 0;
        $backendData['pic_data_available'] = true;

        return $backendData;
    }

    /**
     * Simulasi kuantitatif skor SDM Dosen LAM-INFOKOM untuk project akreditasi.
     */
    public function scoringSimulation(Request $request, $id): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getScoringSimulation($id);

            if ($response->successful() && ! empty($response->json('data'))) {
                return response()->json($response->json());
            }

            $fallback = $this->calculateScoringSimulation($id);

            return response()->json([
                'success' => true,
                'message' => 'Simulasi perhitungan skor kuantitatif SDM dosen berhasil dimuat.',
                'data' => $fallback,
            ]);
        } catch (\Throwable $e) {
            $fallback = $this->calculateScoringSimulation($id);

            return response()->json([
                'success' => true,
                'message' => 'Simulasi perhitungan skor kuantitatif SDM dosen berhasil dimuat (fallback).',
                'data' => $fallback,
            ]);
        }
    }

    /**
     * Helper simulasi perhitungan skor kuantitatif SDM dosen LAM-INFOKOM.
     *
     * @return array<string, mixed>
     */
    protected function calculateScoringSimulation(int|string $id): array
    {
        $projectRes = $this->akreditasiService->getProject($id);
        $projectData = $projectRes->successful() ? ($projectRes->json('data') ?? []) : ['id' => $id, 'nama_project' => 'Project Akreditasi'];

        // Cek jumlah dosen homebase dari data akademik atau default ideal
        $dosenCount = 8;
        try {
            $rawDosen = $this->extractData($this->akademikService->getDosen());
            if (! empty($rawDosen) && is_array($rawDosen)) {
                $dosenCount = count($rawDosen);
            }
        } catch (\Throwable) {
            $dosenCount = 8;
        }

        // Ketentuan LAM-INFOKOM: Minimum dosen homebase program studi adalah 5 orang
        $minimumNotMet = $dosenCount < 5;

        // 1. RMD (Rasio Mahasiswa : Dosen Tetap)
        // Standar LAM-INFOKOM: Rasio ideal 1:15 - 1:25 untuk sains & teknologi (skor 4.0)
        $rasioMhsDosen = 18.5;
        $skorRmd = $minimumNotMet ? 1.5 : 3.85;

        // 2. PDS3 (Persentase Dosen Tetap berkualifikasi Doktor S3)
        // Standar LAM-INFOKOM: >= 50% skor 4.0; 30% - 49% skor 3.5; < 30% skor 2.5
        $persenS3 = 41.7;
        $skorPds3 = $minimumNotMet ? 1.0 : 3.50;

        // 3. PJLK (Persentase Jabatan Lektor Kepala & Guru Besar)
        // Standar LAM-INFOKOM: >= 40% skor 4.0; 25% - 39% skor 3.4; < 25% skor 2.5
        $persenLkGb = 33.3;
        $skorPjlk = $minimumNotMet ? 1.0 : 3.40;

        // Total Nilai Akhir (Total NA) bobot gabungan
        $totalNa = round(($skorRmd * 0.35) + ($skorPds3 * 0.35) + ($skorPjlk * 0.30), 2);

        return [
            'project_id' => $id,
            'nama_project' => $projectData['nama_project'] ?? 'Project Akreditasi',
            'is_simulated' => true,
            'minimum_not_met' => $minimumNotMet,
            'jumlah_dosen_homebase' => $dosenCount,
            'total_na' => $totalNa,
            'skor_per_subkriteria' => [
                'rmd' => [
                    'kode' => 'RMD',
                    'nama' => 'Rasio Mahasiswa : Dosen Tetap',
                    'nilai' => '1 : '.$rasioMhsDosen,
                    'rasio_angka' => $rasioMhsDosen,
                    'skor' => $skorRmd,
                    'skala_maks' => 4.0,
                    'status' => $skorRmd >= 3.5 ? 'Sangat Baik' : 'Cukup',
                    'keterangan' => 'Rasio ideal LAM-INFOKOM sains & teknologi (1:15 s.d. 1:25)',
                ],
                'pds3' => [
                    'kode' => 'PDS3',
                    'nama' => 'Persentase Dosen Kualifikasi Doktor (S3)',
                    'nilai' => $persenS3.'%',
                    'persen_angka' => $persenS3,
                    'skor' => $skorPds3,
                    'skala_maks' => 4.0,
                    'status' => $skorPds3 >= 3.5 ? 'Memenuhi Syarat Unggul' : 'Baik',
                    'keterangan' => '5 dari 12 dosen homebase berpendidikan S3',
                ],
                'pjlk' => [
                    'kode' => 'PJLK',
                    'nama' => 'Jabatan Akademik Lektor Kepala & Guru Besar',
                    'nilai' => $persenLkGb.'%',
                    'persen_angka' => $persenLkGb,
                    'skor' => $skorPjlk,
                    'skala_maks' => 4.0,
                    'status' => $skorPjlk >= 3.0 ? 'Memenuhi Syarat' : 'Perlu Peningkatan',
                    'keterangan' => '4 dari 12 dosen menjabat Lektor Kepala atau Guru Besar',
                ],
            ],
        ];
    }

    /**
     * Helper untuk menghitung kesiapan indikator kritis jika endpoint backend /readiness belum aktif.
     *
     * @return array<string, mixed>
     */
    protected function calculateProjectReadiness(int|string $id): array
    {
        $projectRes = $this->akreditasiService->getProject($id);
        $projectData = $projectRes->successful() ? ($projectRes->json('data') ?? []) : ['id' => $id, 'nama_project' => 'Project Akreditasi'];

        $rawIndikator = $this->extractData($this->akreditasiService->getIndikator());
        $rawIndikator = is_array($rawIndikator) ? $rawIndikator : [];
        $picAssignments = $this->loadProjectPicAssignments($id, $rawIndikator);

        $evidenceList = [];
        try {
            $evidenceList = $this->extractData($this->akreditasiService->getEvidenceSpmi(['project_id' => $id]));
        } catch (\Throwable) {
        }

        $assessmentList = [];
        try {
            $assessmentList = $this->extractData($this->akreditasiService->getSelfAssessment(['project_id' => $id]));
        } catch (\Throwable) {
        }

        $evidenceByIndikator = [];
        foreach ($evidenceList as $ev) {
            $indId = $ev['id_indikator'] ?? null;
            if ($indId && ! empty($ev['link_dokumen'] ?? ($ev['file_path'] ?? null))) {
                $evidenceByIndikator[$indId] = $ev['link_dokumen'] ?? $ev['file_path'];
            }
        }

        $scoreByIndikator = [];
        foreach ($assessmentList as $as) {
            $indId = $as['id_indikator'] ?? null;
            if ($indId && isset($as['skor'])) {
                $scoreByIndikator[$indId] = $as['skor'];
            }
        }

        $indicators = [];
        $unreadyCount = 0;
        $missingPicCount = 0;
        $missingEvidenceCount = 0;
        $missingAssessmentCount = 0;

        foreach ($rawIndikator as $item) {
            $indId = $item['id'] ?? $item['id_indikator'] ?? 0;
            $kode = $item['kode_indikator'] ?? 'IND-'.$indId;
            $deskripsi = $item['deskripsi_indikator'] ?? ($item['nama_indikator'] ?? 'Indikator Akreditasi');

            $picAssignment = $picAssignments['by_id'][(string) $indId]
                ?? $picAssignments['by_code'][strtolower(trim((string) $kode))]
                ?? null;
            $hasPic = is_array($picAssignment);
            $hasEvidence = isset($evidenceByIndikator[$indId]);
            $hasAssessment = isset($scoreByIndikator[$indId]);

            $missingItems = [];
            if (! $hasPic) {
                $missingItems[] = 'Belum memiliki PIC';
                $missingPicCount++;
            }
            if (! $hasEvidence) {
                $missingItems[] = 'Belum ada link bukti';
                $missingEvidenceCount++;
            }
            if (! $hasAssessment) {
                $missingItems[] = 'Belum dinilai oleh reviewer';
                $missingAssessmentCount++;
            }

            $isReady = empty($missingItems);
            if (! $isReady) {
                $unreadyCount++;
            }

            $indicators[] = [
                'id_indikator' => $indId,
                'kode_indikator' => $kode,
                'deskripsi_indikator' => $deskripsi,
                'has_pic' => $hasPic,
                'pic_name' => $picAssignment['pic_name'] ?? null,
                'has_evidence' => $hasEvidence,
                'evidence_link' => $evidenceByIndikator[$indId] ?? null,
                'has_assessment' => $hasAssessment,
                'score' => $scoreByIndikator[$indId] ?? null,
                'is_ready' => $isReady,
                'missing_items' => $missingItems,
            ];
        }

        $total = count($indicators);
        $readyCount = $total - $unreadyCount;
        $percentage = $total > 0 ? round(($readyCount / $total) * 100) : 0;
        $isAllReady = $unreadyCount === 0 && $total > 0;

        return [
            'project_id' => $id,
            'nama_project' => $projectData['nama_project'] ?? 'Project Akreditasi',
            'is_ready' => $isAllReady,
            'total_indikator' => $total,
            'ready_indikator' => $readyCount,
            'unready_indikator' => $unreadyCount,
            'percentage' => $percentage,
            'missing_pic_count' => $missingPicCount,
            'missing_evidence_count' => $missingEvidenceCount,
            'missing_assessment_count' => $missingAssessmentCount,
            'indicators' => $indicators,
            'data_available' => $rawIndikator !== [],
            'pic_data_available' => $picAssignments['available'],
            'scope_label' => 'Seluruh indikator data master (fallback, bukan subset kritis)',
        ];
    }

    /**
     * Hapus project akreditasi dari API.
     */
    public function destroyProject($id): RedirectResponse
    {
        try {
            $response = $this->akreditasiService->deleteProject($id);
            if ($response->successful()) {
                return redirect()->route('kaprodi.project')->with('success', 'Project akreditasi berhasil dihapus.');
            }

            return redirect()->route('kaprodi.project')->with('error', $response->json('message') ?? 'Gagal menghapus project.');
        } catch (\Throwable $e) {
            return redirect()->route('kaprodi.project')->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    /**
     * Tampilkan detail project akreditasi beserta matriks kriteria & indikator.
     */
    public function projectDetail(Request $request, $id = null): View
    {
        $compositeOverview = [];
        $apiError = null;
        $apiStatus = null;
        $project = [];

        if (! $id) {
            $allProjects = $this->extractData($this->akreditasiService->getProjects());
            $id = $allProjects[0]['id'] ?? null;
        }

        if ($id) {
            try {
                $response = $this->akreditasiService->getProjectCompositeOverview($id);
                if ($response->successful()) {
                    $payload = $response->json();
                    $overviewData = is_array($payload) ? ($payload['data'] ?? null) : null;

                    if (is_array($overviewData) && ($payload['success'] ?? false) === true) {
                        $compositeOverview = $overviewData;
                        $project = is_array($overviewData['profil_project'] ?? null) ? $overviewData['profil_project'] : [];
                    } else {
                        $apiStatus = 502;
                        $apiError = 'Server mengirim data ringkasan kosong atau dengan format yang tidak valid.';
                    }
                } else {
                    $apiStatus = $response->status();
                    $apiError = $this->projectOverviewErrorMessage($apiStatus);
                }
            } catch (\Throwable $e) {
                $apiStatus = 0;
                $apiError = 'Tidak dapat terhubung ke server. Periksa koneksi jaringan lalu coba kembali.';
            }

            // Fallback ke daftar project jika composite overview belum tersedia tetapi project ada di daftar
            if (empty($project) && $apiStatus !== 403 && $apiStatus !== 401) {
                $allProjects = $this->extractData($this->akreditasiService->getProjects());
                foreach ($allProjects as $p) {
                    if ((string) ($p['id'] ?? '') === (string) $id) {
                        $project = $p;
                        $apiError = null;
                        $apiStatus = null;
                        break;
                    }
                }
            }
        } else {
            $apiStatus = 404;
            $apiError = 'Project akreditasi belum tersedia.';
        }

        $dashboardProgress = null;
        $readiness = null;
        if (! empty($project['id'])) {
            try {
                $resProg = $this->akreditasiService->getDashboardProgress($project['id']);
                if ($resProg->successful()) {
                    $dashboardProgress = $this->extractData($resProg, null);
                }
            } catch (\Throwable) {
            }

            try {
                $resReady = $this->akreditasiService->getProjectReadiness($project['id']);
                if ($resReady->successful()) {
                    $readiness = $this->extractData($resReady, null);
                }
            } catch (\Throwable) {
            }
        }

        $instrumenList = $apiError === null ? $this->getFormattedInstrumenList(false) : [];
        $picSummary = null;

        if ($apiError === null && is_array($compositeOverview['progress'] ?? null)) {
            $picAssignments = $this->loadProjectPicAssignments($id);
            $totalIndicators = $compositeOverview['progress']['total_indikator'] ?? null;
            if ($picAssignments['available']) {
                $assignedIndicators = $picAssignments['count'];
                if (is_numeric($totalIndicators)) {
                    $assignedIndicators = min((int) $totalIndicators, $assignedIndicators);
                }
                $picSummary = [
                    'assigned' => $assignedIndicators,
                    'unassigned' => is_numeric($totalIndicators)
                        ? max(0, (int) $totalIndicators - $assignedIndicators)
                        : null,
                ];
            }
        }

        return view('pages.kaprodi.project-detail', [
            'project' => $project,
            'projectId' => $id,
            'compositeOverview' => $compositeOverview,
            'apiError' => $apiError,
            'apiStatus' => $apiStatus,
            'picSummary' => $picSummary,
            'instrumenList' => $instrumenList,
            'dashboardProgress' => $dashboardProgress,
            'readiness' => $readiness,
        ]);
    }

    /**
     * Daftar indikator satu kriteria untuk kartu progres di detail project.
     *
     * Sumber data tetap endpoint /projects/{id}/indicators. Jumlah bukti diambil
     * sekali dari ringkasan validasi project; bila ringkasan itu gagal, nilai
     * dikembalikan null dan UI menampilkan "Belum tersedia" (bukan angka karangan).
     */
    public function projectIndicators(Request $request, int|string $id): JsonResponse
    {
        $filter = $request->query('kriteria');
        $kriteriaFilter = is_scalar($filter) ? trim((string) $filter) : '';

        try {
            $response = $this->akreditasiService->getProjectIndicators($id);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar indikator tidak dapat dimuat. Periksa koneksi lalu coba lagi.',
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'success' => false,
                'message' => $this->apiErrorMessage(
                    $response->status(),
                    is_array($response->json()) ? $response->json() : null,
                    'Daftar indikator project tidak dapat dimuat.',
                ),
            ], $response->status() >= 500 ? 502 : $response->status());
        }

        $payload = $response->json();
        $items = is_array($payload) ? ($payload['data']['indikator'] ?? null) : null;
        if (! is_array($items)) {
            $data = is_array($payload) ? ($payload['data'] ?? null) : null;
            $items = is_array($data) && array_is_list($data) ? $data : [];
        }

        $rows = [];
        $normalizeKode = static function (mixed $value): string {
            $text = KriteriaLabel::scalar($value) ?? '';

            return mb_strtolower(trim(preg_replace('/^kriteria\s+/i', '', $text) ?? $text));
        };
        $kriteriaFilterCore = $normalizeKode($kriteriaFilter);
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $indicatorId = $item['id'] ?? $item['id_indikator'] ?? null;
            if (! is_scalar($indicatorId) || (string) $indicatorId === '') {
                continue;
            }

            $nestedKriteria = is_array($item['subkriteria']['kriteria'] ?? null)
                ? $item['subkriteria']['kriteria']
                : [];
            $kodeKriteria = KriteriaLabel::scalar($item['kode_kriteria'] ?? ($nestedKriteria['kode_kriteria'] ?? null));
            $namaKriteria = KriteriaLabel::scalar($item['nama_kriteria'] ?? ($nestedKriteria['nama_kriteria'] ?? null));

            if ($kriteriaFilterCore !== '' && $normalizeKode($kodeKriteria) !== $kriteriaFilterCore) {
                continue;
            }

            $kode = KriteriaLabel::scalar($item['kode_butir'] ?? $item['kode_indikator'] ?? null);
            $judul = KriteriaLabel::scalar(
                $item['elemen_penilaian']
                    ?? $item['deskripsi_indikator']
                    ?? $item['nama_indikator']
                    ?? $item['label']
                    ?? null
            );
            $jumlahDariApi = $item['jumlah_bukti'] ?? $item['jumlah_evidence'] ?? $item['total_evidence'] ?? null;

            $rows[] = [
                'id' => (string) $indicatorId,
                'kode' => $kode ?? '-',
                'judul' => $judul ?? 'Judul indikator belum tersedia dari API.',
                'kode_kriteria' => $kodeKriteria,
                'nama_kriteria' => $namaKriteria,
                'kriteria_label' => KriteriaLabel::format($kodeKriteria, $namaKriteria),
                'jumlah_bukti' => is_numeric($jumlahDariApi) ? (int) $jumlahDariApi : null,
                'status_terisi' => is_numeric($jumlahDariApi) ? ((int) $jumlahDariApi > 0) : null,
                'narasi_url' => route('kaprodi.narasi', ['project_id' => $id, 'indikator' => $indicatorId]),
                'penilaian_url' => route('kaprodi.assessment-detail', ['projectId' => $id, 'indikator' => $indicatorId]),
            ];
        }

        $evidenceError = false;
        if ($rows !== []) {
            $counts = [];
            $validation = null;

            try {
                $validation = $this->akreditasiService->getValidationOverview($id);
            } catch (\Throwable) {
                $validation = null;
            }

            if ($validation === null || ! $validation->successful()) {
                $evidenceError = true;
            } else {
                $validationItems = $validation->json('data.items');
                foreach (is_array($validationItems) ? $validationItems : [] as $validationItem) {
                    if (! is_array($validationItem)) {
                        continue;
                    }

                    $validationId = $validationItem['id_indikator'] ?? $validationItem['id'] ?? null;
                    if (! is_scalar($validationId) || (string) $validationId === '') {
                        continue;
                    }

                    $bukti = is_array($validationItem['bukti'] ?? null) ? $validationItem['bukti'] : [];
                    $counts[(string) $validationId] = count($bukti);
                }
            }

            foreach ($rows as &$row) {
                if ($evidenceError || ! array_key_exists((string) $row['id'], $counts)) {
                    $row['jumlah_bukti'] = null;
                    $row['status_terisi'] = null;

                    continue;
                }

                $jumlah = (int) $counts[(string) $row['id']];
                $row['jumlah_bukti'] = $jumlah;
                $row['status_terisi'] = $jumlah > 0;
            }
            unset($row);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'project_id' => (string) $id,
                'kriteria' => $kriteriaFilter,
                'total' => count($rows),
                'indikator' => $rows,
                'evidence_error' => $evidenceError,
            ],
        ]);
    }

    /**
     * Halaman pengaturan narasi per indikator untuk Kaprodi.
     *
     * Daftar butir diambil dari endpoint indikator milik project. Bila endpoint
     * tersebut belum tersedia, hierarki instrumen project dipakai sebagai
     * fallback agar halaman tetap bisa memuat narasi tanpa data rekaan.
     */
    public function narasi(Request $request): View
    {
        $projects = [];
        try {
            $projects = $this->extractData($this->akreditasiService->getProjects());
        } catch (\Throwable) {
            // Daftar project kosong ditampilkan lewat empty state di view.
        }

        $requestedProjectId = $request->query('project_id');
        $projectId = is_scalar($requestedProjectId) && trim((string) $requestedProjectId) !== ''
            ? trim((string) $requestedProjectId)
            : (is_scalar($projects[0]['id'] ?? null) ? (string) $projects[0]['id'] : null);

        $project = [];
        foreach ($projects as $candidate) {
            if ((string) ($candidate['id'] ?? '') === (string) $projectId) {
                $project = $candidate;
                break;
            }
        }

        $scalarText = static function (mixed $value): string {
            if (is_array($value)) {
                foreach (['nama', 'nama_prodi', 'nama_program_studi', 'label', 'value'] as $key) {
                    if (isset($value[$key]) && is_scalar($value[$key])) {
                        return trim((string) $value[$key]);
                    }
                }

                return '';
            }

            return is_scalar($value) ? trim((string) $value) : '';
        };

        $indicators = [];
        $apiError = null;

        if ($projectId !== null && $projectId !== '') {
            try {
                $response = $this->akreditasiService->getProjectIndicators($projectId);
                if ($response->successful()) {
                    $payload = $response->json();
                    $items = is_array($payload['data']['indikator'] ?? null) ? $payload['data']['indikator'] : [];
                    foreach ($items as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $id = $item['id_indikator'] ?? $item['id'] ?? null;
                        if (! is_scalar($id) || (string) $id === '') {
                            continue;
                        }
                        $kode = $scalarText($item['kode_butir'] ?? $item['kode_indikator'] ?? null);
                        $nama = $scalarText($item['label'] ?? $item['elemen_penilaian'] ?? $item['deskripsi_indikator'] ?? null);
                        $indicators[(string) $id] = [
                            'id' => (string) $id,
                            'kode' => $kode !== '' ? $kode : '-',
                            'nama' => $nama !== '' ? $nama : 'Indikator',
                            'nama_subkriteria' => $scalarText($item['nama_subkriteria'] ?? null),
                            'nama_kriteria' => $scalarText($item['nama_kriteria'] ?? null),
                            'perhitungan' => $this->normalizeNarrativePerhitungan($item['perhitungan'] ?? null) ?? [],
                        ];
                    }
                    $indicators = array_values($indicators);
                } else {
                    $apiError = 'Daftar indikator project tidak dapat dimuat (HTTP '.$response->status().').';
                }
            } catch (\Throwable) {
                $apiError = 'Daftar indikator project tidak dapat dimuat. Periksa koneksi lalu coba lagi.';
            }

            if ($apiError !== null) {
                try {
                    $overviewResponse = $this->akreditasiService->getProjectCompositeOverview($projectId);
                    $overview = $overviewResponse->successful()
                        ? (array) ($overviewResponse->json()['data'] ?? [])
                        : [];
                    $fallback = $this->collectNarrativeIndicators($overview);
                    $instrumentId = $overview['profil_project']['id_instrumen'] ?? ($project['id_instrumen'] ?? null);
                    if ($fallback === [] && is_scalar($instrumentId) && (string) $instrumentId !== '') {
                        $hierarchyResponse = $this->akreditasiService->getInstrumenHierarchy($instrumentId);
                        if ($hierarchyResponse->successful()) {
                            $fallback = $this->collectNarrativeIndicators($this->extractData($hierarchyResponse, null));
                        }
                    }
                    if ($fallback !== []) {
                        $indicators = array_map(
                            static fn (array $item): array => [
                                'id' => (string) $item['id'],
                                'kode' => $scalarText($item['kode'] ?? null) !== '' ? $scalarText($item['kode']) : '-',
                                'nama' => $scalarText($item['nama'] ?? null) !== '' ? $scalarText($item['nama']) : 'Indikator',
                                'nama_subkriteria' => '',
                                'nama_kriteria' => '',
                                'perhitungan' => [],
                            ],
                            $fallback
                        );
                        $apiError = null;
                    }
                } catch (\Throwable) {
                    // Empty state di view memakai pesan error endpoint indikator.
                }
            }
        } else {
            $apiError = 'Project akreditasi belum tersedia.';
        }

        $narrativeIndicatorsError = $apiError
            ?? ($indicators === [] ? 'Butir indikator pada project ini belum tersedia dari API.' : null);

        $narrativePerhitungan = [];
        foreach ($indicators as $indicator) {
            if (($indicator['perhitungan'] ?? []) === []) {
                continue;
            }
            $narrativePerhitungan[(string) $indicator['id']] = $indicator['perhitungan'];
        }

        return view('pages.kaprodi.narasi', [
            'projects' => $projects,
            'projectId' => $projectId,
            'project' => $project,
            'namaProject' => $scalarText($project['nama_project'] ?? null) !== ''
                ? $scalarText($project['nama_project'])
                : 'Project Akreditasi',
            'namaProgramStudi' => $scalarText($project['program_studi'] ?? null),
            'narrativeIndicators' => $indicators,
            'narrativeIndicatorsError' => $narrativeIndicatorsError,
            'narrativePerhitungan' => $narrativePerhitungan,
            'canManageAutoEvidence' => $this->canManageAutoEvidence(),
        ]);
    }

    /**
     * Kumpulkan daftar indikator dari struktur composite overview project.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function collectNarrativeIndicators(mixed $source): array
    {
        $found = [];
        $stack = [];
        if (is_array($source)) {
            if (array_is_list($source)) {
                foreach ($source as $entry) {
                    if (is_array($entry)) {
                        $stack[] = $entry;
                    }
                }
            } else {
                $stack[] = $source;
            }
        }
        $descendKeys = [
            'indikator', 'indikators', 'indicators', 'butir', 'butirs',
            'kriterias', 'kriteria', 'subkriteria', 'subkriterias',
            'items', 'data', 'rows', 'list',
        ];

        while ($stack !== []) {
            $node = array_pop($stack);
            if (! is_array($node)) {
                continue;
            }

            $id = $node['id'] ?? $node['id_indikator'] ?? null;
            $hasIndicatorFields = isset($node['kode_butir'])
                || isset($node['kode_indikator'])
                || isset($node['nama_indikator'])
                || isset($node['deskripsi_indikator'])
                || isset($node['kode'])
                || isset($node['nama']);

            if (is_scalar($id) && $hasIndicatorFields) {
                $key = (string) $id;
                $found[$key] = [
                    'id' => $key,
                    'kode' => $node['kode_butir'] ?? $node['kode_indikator'] ?? ($node['kode'] ?? null),
                    'nama' => $node['nama_indikator']
                        ?? $node['deskripsi_indikator']
                        ?? $node['nama']
                        ?? ($node['deskripsi'] ?? null),
                ];
            }

            foreach ($descendKeys as $key) {
                $child = $node[$key] ?? null;
                if (is_array($child)) {
                    if (array_is_list($child)) {
                        foreach ($child as $entry) {
                            if (is_array($entry)) {
                                $stack[] = $entry;
                            }
                        }
                    } else {
                        $stack[] = $child;
                    }
                }
            }
        }

        return array_values($found);
    }

    protected function projectOverviewErrorMessage(int $status): string
    {
        return match ($status) {
            401 => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
            403 => 'Anda tidak memiliki akses untuk melihat project ini.',
            404 => 'Project akreditasi tidak ditemukan.',
            408, 504 => 'Server terlalu lama merespons. Silakan coba kembali.',
            default => 'Ringkasan project tidak dapat dimuat (HTTP '.$status.'). Silakan coba kembali.',
        };
    }

    /**
     * Proxy ringkasan data akreditasi untuk komponen Data Summary.
     *
     * Contract frontend memakai data.pending dan data.meta.is_simulation.
     * Backend saat ini mengirim pending di dalam data.meta, jadi proxy
     * menormalisasikannya tanpa mengubah angka yang diterima dari API.
     */
    public function dataSummary(int|string $project_id): JsonResponse
    {
        $role = strtolower((string) (session('user.role') ?? session('user.role_name') ?? ''));
        if (! str_contains($role, 'kaprodi') && ! str_contains($role, 'admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Kaprodi yang dapat melihat ringkasan data ini.',
                'data' => null,
            ], 403);
        }

        try {
            $response = $this->akreditasiService->getDataSummary($project_id);
        } catch (\Throwable $e) {
            Log::warning('Kaprodi data summary request failed', [
                'project_id' => (string) $project_id,
                'error_type' => get_debug_type($e),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ringkasan data tidak dapat dimuat.',
                'data' => null,
            ], 502);
        }

        $payload = $response->json();
        $backendMessage = is_array($payload) && is_string($payload['message'] ?? null)
            ? trim($payload['message'])
            : '';
        $message = $backendMessage !== '' ? $backendMessage : 'Ringkasan data tidak dapat dimuat.';

        if (! $response->successful() || ! is_array($payload)) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => null,
            ], $response->status());
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : null;
        if (($payload['success'] ?? false) !== true || $data === null) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => null,
            ], 502);
        }

        $pending = $data['pending'] ?? (is_array($data['meta'] ?? null) ? ($data['meta']['pending'] ?? null) : null);
        if (is_array($pending)) {
            $pending = array_values(array_filter(
                $pending,
                static fn (mixed $item): bool => is_string($item) && trim($item) !== '',
            ));
        } elseif (is_string($pending)) {
            $pending = trim($pending);
            if ($pending === '') {
                $pending = null;
            }
        } else {
            $pending = null;
        }
        $data['pending'] = $pending;

        if (! is_array($data['meta'] ?? null)) {
            $data['meta'] = [];
        }
        if (is_array($payload['meta'] ?? null)) {
            foreach (['is_simulation', 'pending'] as $metaKey) {
                if (! array_key_exists($metaKey, $data['meta']) && array_key_exists($metaKey, $payload['meta'])) {
                    $data['meta'][$metaKey] = $payload['meta'][$metaKey];
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => $backendMessage !== '' ? $backendMessage : 'Ringkasan data akreditasi berhasil diambil',
            'data' => $data,
        ]);
    }

    public function compositeOverview(Request $request, int|string $id): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getProjectCompositeOverview($id);
            $payload = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'message' => match ($response->status()) {
                        401 => 'Sesi Anda telah berakhir.',
                        403 => 'Anda tidak memiliki akses.',
                        404 => 'Project tidak ditemukan.',
                        408, 504 => 'Server terlalu lama merespons.',
                        default => 'Ringkasan project gagal dimuat.',
                    },
                ], $response->status());
            }

            return response()->json(is_array($payload) ? $payload : ['data' => []]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Tidak dapat terhubung ke server.',
            ], 503);
        }
    }

    /**
     * @deprecated: gunakan indikatorNarrativeTemplate().
     */
    public function subkriteriaNarrativeTemplate(int|string $projectId, int|string $subkriteriaId): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getSubkriteriaNarrativeTemplate($projectId, $subkriteriaId);
            $payload = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'message' => 'Template narasi tidak dapat dimuat.',
                ], $response->status());
            }

            return response()->json(is_array($payload) ? $payload : ['data' => []]);
        } catch (\Throwable) {
            return response()->json(['message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * @deprecated: gunakan updateIndikatorNarrative().
     */
    public function updateSubkriteriaNarrative(Request $request, int|string $projectId, int|string $subkriteriaId): JsonResponse
    {
        $payload = $request->except(['_token', '_method']);

        try {
            $response = $this->akreditasiService->updateSubkriteriaNarrative($projectId, $subkriteriaId, $payload);
            $body = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'message' => is_array($body) ? ($body['message'] ?? 'Narasi gagal disimpan.') : 'Narasi gagal disimpan.',
                ], $response->status());
            }

            return response()->json(is_array($body) ? $body : ['message' => 'Narasi berhasil disimpan.']);
        } catch (\Throwable) {
            return response()->json(['message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * Template narasi per indikator: kalimat otomatis read-only, aspek bernomor, syarat unggul.
     */
    public function indikatorNarrativeTemplate(int|string $projectId, int|string $indicatorId): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getIndikatorNarrativeTemplate($projectId, $indicatorId);
            $body = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $this->apiErrorMessage($response->status(), is_array($body) ? $body : null, 'Template narasi tidak dapat dimuat.'),
                ], $response->status());
            }

            $data = is_array($body) ? ($body['data'] ?? $body) : [];

            return response()->json([
                'success' => true,
                'message' => is_array($body) ? ($body['message'] ?? null) : null,
                'data' => $this->normalizeNarrativeTemplate(is_array($data) ? $data : []),
            ]);
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * Simpan narasi PIC dan kumpulan bukti PIC. Kalimat otomatis tidak pernah dikirim ke API.
     * Field link_evidence lama tetap diterima untuk kompatibilitas data lama.
     */
    public function updateIndikatorNarrative(Request $request, int|string $projectId, int|string $indicatorId): JsonResponse
    {
        if ($request->has('kalimat_otomatis') || $request->has('kalimatOtomatis')) {
            return response()->json([
                'success' => false,
                'message' => 'Kalimat otomatis tidak dapat diubah setelah dibuat',
            ], 409);
        }

        $payload = [];
        foreach (['narasi_pic', 'link_evidence', 'catatan_revisi'] as $key) {
            if ($request->exists($key)) {
                $payload[$key] = $request->input($key);
            }
        }
        if ($request->exists('link_evidence_pic')) {
            $payload['link_evidence'] = $request->input('link_evidence_pic');
        }
        if ($request->exists('evidences') && ! is_array($request->input('evidences'))) {
            return response()->json([
                'success' => false,
                'message' => 'Field evidences harus berupa array tautan bukti.',
                'errors' => ['evidences' => ['Field evidences harus berupa array.']],
            ], 422);
        }
        if ($request->exists('evidences')) {
            $evidences = $this->normalizeEvidenceLinkList($request->input('evidences'));
            $payload['evidences'] = $evidences;
            if (! array_key_exists('link_evidence', $payload)) {
                $payload['link_evidence'] = $evidences[0] ?? '';
            }
        }

        if (! array_key_exists('narasi_pic', $payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Narasi PIC wajib dikirim.',
                'errors' => ['narasi_pic' => ['Field narasi_pic wajib diisi.']],
            ], 422);
        }

        try {
            $response = $this->akreditasiService->updateIndikatorNarrative($projectId, $indicatorId, $payload);
            $body = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $this->apiErrorMessage($response->status(), is_array($body) ? $body : null, 'Narasi PIC gagal disimpan.'),
                    'errors' => is_array($body) ? ($body['errors'] ?? null) : null,
                ], $response->status());
            }

            return response()->json(is_array($body) ? $body : [
                'success' => true,
                'message' => 'Narasi PIC berhasil disimpan.',
            ]);
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * Bukti API dan bukti PIC untuk satu indikator.
     */
    public function autoEvidence(int|string $projectId, int|string $indicatorId): JsonResponse
    {
        try {
            $response = $this->akreditasiService->getAutoEvidence($projectId, $indicatorId);
            $body = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $this->apiErrorMessage($response->status(), is_array($body) ? $body : null, 'Bukti otomatis tidak dapat dimuat.'),
                ], $response->status());
            }

            return response()->json(is_array($body) ? $body : ['success' => true, 'data' => []]);
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * Auto-attach bukti API secara idempoten. Hanya Administrator/Kaprodi.
     */
    public function attachAutoEvidence(Request $request, int|string $projectId): JsonResponse
    {
        if (! $this->canManageAutoEvidence()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator atau Kaprodi yang dapat menjalankan auto-attach.',
            ], 403);
        }

        return $this->sendAutoEvidenceAction(
            fn (): Response => $this->akreditasiService->attachAutoEvidence(
                $projectId,
                $request->only(['id_indikator', 'indikator_ids', 'kode_butir'])
            ),
            'Auto-attach bukti berhasil dijalankan.'
        );
    }

    /**
     * Refresh snapshot bukti API (audit), tanpa menyentuh narasi PIC. Hanya Administrator/Kaprodi.
     */
    public function refreshAutoEvidence(Request $request, int|string $projectId): JsonResponse
    {
        if (! $this->canManageAutoEvidence()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator atau Kaprodi yang dapat menyegarkan bukti otomatis.',
            ], 403);
        }

        return $this->sendAutoEvidenceAction(
            fn (): Response => $this->akreditasiService->refreshAutoEvidence(
                $projectId,
                $request->only(['id_indikator', 'indikator_ids', 'kode_butir', 'alasan'])
            ),
            'Snapshot bukti otomatis berhasil disegarkan.'
        );
    }

    /**
     * @param  callable(): Response  $action
     */
    protected function sendAutoEvidenceAction(callable $action, string $fallbackMessage): JsonResponse
    {
        try {
            $response = $action();
            $body = $response->json();

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => $this->apiErrorMessage($response->status(), is_array($body) ? $body : null, $fallbackMessage),
                    'errors' => is_array($body) ? ($body['errors'] ?? null) : null,
                ], $response->status());
            }

            return response()->json(is_array($body) ? $body : [
                'success' => true,
                'message' => $fallbackMessage,
            ]);
        } catch (\Throwable) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat terhubung ke server.'], 503);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeEvidenceLinkList(mixed $value): array
    {
        $items = is_array($value) ? (array_is_list($value) ? $value : [$value]) : [];
        $links = [];

        foreach ($items as $item) {
            $link = is_string($item) ? trim($item) : '';
            if ($link === '' || strlen($link) > 2048 || filter_var($link, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            if (! in_array($link, $links, true)) {
                $links[] = $link;
            }
        }

        return array_slice($links, 0, 20);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeEvidenceRows(mixed $evidence): array
    {
        if (! is_array($evidence)) {
            return [];
        }

        $rows = [];
        $walk = function (mixed $value) use (&$walk, &$rows): void {
            if (! is_array($value)) {
                return;
            }
            if (! array_is_list($value)) {
                foreach (['api', 'pic', 'auto', 'evidence', 'evidences'] as $key) {
                    if (array_key_exists($key, $value)) {
                        $walk($value[$key]);
                    }
                }
            }
            foreach (array_is_list($value) ? $value : [$value] as $candidate) {
                if (is_string($candidate)) {
                    $link = trim($candidate);
                    if ($link !== '') {
                        $rows[] = ['link_evidence' => $link];
                    }

                    continue;
                }
                if (! is_array($candidate)) {
                    continue;
                }
                $link = $candidate['link_evidence'] ?? $candidate['link'] ?? $candidate['url'] ?? null;
                if (is_string($link) && trim($link) !== '') {
                    $rows[] = array_merge($candidate, ['link_evidence' => trim($link)]);
                }
            }
        };
        $walk($evidence);

        $seen = [];
        $result = [];
        foreach ($rows as $row) {
            $link = (string) ($row['link_evidence'] ?? '');
            if (isset($seen[$link])) {
                continue;
            }
            $seen[$link] = true;
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeNarrativeTemplate(array $data): array
    {
        $kalimat = $data['kalimat_otomatis'] ?? $data['kalimatOtomatis'] ?? $data['kalimat'] ?? null;
        if (is_array($kalimat)) {
            $candidates = array_is_list($kalimat) ? $kalimat : [$kalimat];
            $kalimat = null;
            foreach ($candidates as $candidate) {
                if (! is_array($candidate)) {
                    continue;
                }
                $teks = $candidate['teks'] ?? $candidate['text'] ?? $candidate['narasi'] ?? null;
                if (is_string($teks) && $teks !== '') {
                    $kalimat = $teks;
                    break;
                }
            }
        }
        $aspek = $data['aspek'] ?? $data['aspeks'] ?? $data['indikator_aspek'] ?? $data['kelengkapan_aspek'] ?? [];
        $canEdit = is_array($data['can_edit'] ?? null) ? $data['can_edit'] : [];
        $evidence = is_array($data['evidence'] ?? null) ? $data['evidence'] : [];
        $picEvidence = is_array($evidence['pic'] ?? null) ? $evidence['pic'] : [];
        $firstPic = array_is_list($picEvidence) ? ($picEvidence[0] ?? null) : null;
        $firstPic = is_array($firstPic) ? $firstPic : [];
        $allEvidences = $this->normalizeEvidenceRows($data['evidences'] ?? $evidence);
        $picSource = is_array($evidence['pic'] ?? null) && $evidence['pic'] !== []
            ? $evidence['pic']
            : ($data['pic_evidences'] ?? []);
        $picEvidences = $this->normalizeEvidenceRows($picSource);
        if ($picEvidences === []) {
            $picEvidences = array_values(array_filter(
                $allEvidences,
                fn (array $row): bool => strtolower((string) ($row['sumber'] ?? '')) === 'pic'
            ));
        }
        $firstPicLink = $data['link_evidence_pic']
            ?? $data['link_evidence']
            ?? $firstPic['link_evidence']
            ?? $firstPic['link']
            ?? $firstPic['url']
            ?? ($picEvidences[0]['link_evidence'] ?? null);
        $template = is_array($data['template'] ?? null) ? $data['template'] : null;
        $perhitungan = $this->normalizeNarrativePerhitungan(
            $data['perhitungan'] ?? ($template['indikator']['perhitungan'] ?? null)
        );
        $fallback = $template === null;
        if (array_key_exists('template_fallback', $data)) {
            $fallback = (bool) $data['template_fallback'];
        } elseif (array_key_exists('fallback', $data)) {
            $fallback = (bool) $data['fallback'];
        }

        return [
            'id_indikator' => $data['id_indikator'] ?? $data['id_indicator'] ?? $data['indicator_id'] ?? null,
            'kode_butir' => $data['kode_butir'] ?? $data['kode_indikator'] ?? null,
            'template' => $template === null ? null : $this->normalizeNarasiTemplateEntry($template),
            'perhitungan' => $perhitungan,
            'template_fallback' => $fallback,
            'alasan_fallback' => $data['alasan_fallback'] ?? null,
            'kalimat_otomatis' => is_string($kalimat) ? $kalimat : null,
            'aspek' => is_array($aspek) ? array_values($aspek) : [],
            'syarat_unggul' => $data['syarat_unggul'] ?? $data['syaratUnggul'] ?? null,
            'status_kalimat' => $data['status_kalimat'] ?? $data['status'] ?? null,
            'narasi_pic' => $data['narasi_pic'] ?? '',
            'narasi_lengkap' => $data['narasi_lengkap'] ?? null,
            'link_evidence_pic' => $firstPicLink,
            'evidences' => $allEvidences,
            'pic_evidences' => $picEvidences,
            'evidence' => $evidence,
            'can_edit' => [
                'kalimat_otomatis' => (bool) ($canEdit['kalimat_otomatis'] ?? false),
                'narasi_pic' => (bool) ($canEdit['narasi_pic'] ?? true),
                'link_evidence_pic' => (bool) ($canEdit['link_evidence_pic'] ?? true),
            ],
            'is_simulation' => (bool) ($data['is_simulation'] ?? $data['is_simulated'] ?? false),
        ];
    }

    /**
     * Normalisasi kontrak perhitungan per indikator dari API.
     *
     * Nilai kosong sengaja dibiarkan null/kosong supaya frontend menampilkan
     * empty state, bukan mengarang formula, angka, atau alasan.
     *
     * @return array<string, mixed>|null
     */
    protected function normalizeNarrativePerhitungan(mixed $value): ?array
    {
        if (! is_array($value) || $value === []) {
            return null;
        }

        $normalized = [];
        $textKeys = [
            'mode', 'kategori', 'status', 'rule', 'kode_rule', 'kode_butir',
            'sumber_kode', 'elemen_penilaian', 'formula', 'alasan', 'catatan',
        ];
        foreach ($textKeys as $key) {
            if (! array_key_exists($key, $value)) {
                continue;
            }
            $item = $value[$key];
            if ($item === null) {
                $normalized[$key] = null;
            } elseif (is_scalar($item)) {
                $normalized[$key] = trim((string) $item);
            }
        }

        foreach (['sumber_data', 'field_input'] as $key) {
            if (! array_key_exists($key, $value)) {
                continue;
            }
            $item = $value[$key];
            $normalized[$key] = match (true) {
                is_array($item) => array_values($item),
                $item === null => null,
                default => [$item],
            };
        }

        if (array_key_exists('threshold', $value)) {
            $normalized['threshold'] = $value['threshold'];
        }
        foreach (['butuh_verifikasi_manual', 'dapat_disimulasi'] as $key) {
            if (array_key_exists($key, $value)) {
                $normalized[$key] = (bool) $value[$key];
            }
        }

        return $normalized === [] ? null : $normalized;
    }

    /**
     * Normalisasi satu template narasi per indikator tanpa mengarang nilai kosong.
     *
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    protected function normalizeNarasiTemplateEntry(array $template): array
    {
        $asText = static function (mixed $value): ?string {
            return is_scalar($value) ? (string) $value : null;
        };
        $asList = static function (mixed $value): array {
            return is_array($value) ? array_values($value) : [];
        };

        return [
            'id' => $template['id'] ?? null,
            'id_indikator' => $template['id_indikator'] ?? $template['id_indicator'] ?? null,
            'id_subkriteria' => $template['id_subkriteria'] ?? null,
            'kode_butir' => $template['kode_butir'] ?? $template['kode_indikator'] ?? null,
            'kategori_data' => $asText($template['kategori_data'] ?? null),
            'nama_template' => $asText($template['nama_template'] ?? null),
            'template_tersedia' => $asText($template['template_tersedia'] ?? null),
            'template_tidak_tersedia' => $asText($template['template_tidak_tersedia'] ?? null),
            'template_kalimat_otomatis' => $asText($template['template_kalimat_otomatis'] ?? null),
            'field_mapping' => $asList($template['field_mapping'] ?? []),
            'aspek_mapping' => $asList($template['aspek_mapping'] ?? []),
            'sumber_data' => $asList($template['sumber_data'] ?? []),
            'endpoint' => $asList($template['endpoint'] ?? []),
            'prioritas' => $template['prioritas'] ?? null,
            'is_active' => array_key_exists('is_active', $template) ? (bool) $template['is_active'] : null,
            'indikator' => is_array($template['indikator'] ?? null) ? $template['indikator'] : null,
        ];
    }

    /**
     * Tampilkan halaman Plotting Tim Akreditasi.
     */
    public function plotting(Request $request): View
    {
        $dataErrors = [];

        $projectsResponse = $this->akreditasiService->getProjects();
        $projects = $this->extractData($projectsResponse);
        if (! $projectsResponse->successful() || ! is_array($projects)) {
            $projects = [];
            $dataErrors[] = 'Daftar project akreditasi tidak dapat dimuat dari server.';
        }

        $projectId = (string) $request->query('project_id', (string) ($projects[0]['id'] ?? ''));

        $rawKriteria = $this->extractData($this->akreditasiService->getKriteria());
        $rawIndikator = $this->extractData($this->akreditasiService->getIndikator());
        if (! is_array($rawKriteria) || ! is_array($rawIndikator)) {
            $dataErrors[] = 'Master kriteria/indikator tidak dapat dimuat dari server.';
            $rawKriteria = is_array($rawKriteria) ? $rawKriteria : [];
            $rawIndikator = is_array($rawIndikator) ? $rawIndikator : [];
        }

        $mappingTim = [];
        if ($projectId !== '') {
            try {
                $mappingResponse = $this->akreditasiService->getMappingTim(['project_id' => $projectId]);
                if ($mappingResponse->successful()) {
                    $mappingTim = $this->extractData($mappingResponse);
                } else {
                    $dataErrors[] = 'Penugasan tim tidak dapat dimuat dari server.';
                }
            } catch (\Throwable) {
                $dataErrors[] = 'Koneksi ke server penugasan tim gagal.';
            }
        }
        if (is_array($mappingTim) && isset($mappingTim['data']) && is_array($mappingTim['data'])) {
            $mappingTim = $mappingTim['data'];
        }
        $mappingTim = is_array($mappingTim) ? array_values(array_filter(
            $mappingTim,
            fn (mixed $mapping): bool => is_array($mapping)
                && (($mapping['id_project'] ?? $mapping['project_id'] ?? $mapping['project']['id'] ?? null) === null
                    || (string) ($mapping['id_project'] ?? $mapping['project_id'] ?? $mapping['project']['id']) === $projectId),
        )) : [];

        // Penugasan PJ/PIC hanya boleh ditujukan ke user dengan role DOSEN.
        // Sumber daftar dan validasi penugasan sama-sama /api/users dengan token login.
        // Filter role dan pagination ditangani lokal karena /api/users belum
        // mendokumentasikan query `role` maupun `per_page`.
        $dosenResult = $this->fetchDosenUsersFromAkademikApi();
        $dosenList = $dosenResult['users'];
        if ($dosenResult['error'] !== null) {
            $dataErrors[] = $dosenResult['error'];
        }

        $dosenNames = [];
        foreach ($dosenList as $dosen) {
            $dosenId = (int) ($dosen['id'] ?? 0);
            if ($dosenId > 0 && ($dosen['nama'] ?? '') !== '') {
                $dosenNames[$dosenId] = (string) $dosen['nama'];
            }
        }

        $apiAssignments = [];
        foreach ($mappingTim as $mapping) {
            $code = $mapping['indikator']['kode_indikator'] ?? ($mapping['indikator']['kode_butir'] ?? null);
            $role = strtolower((string) ($mapping['role'] ?? ''));
            $userId = (int) ($mapping['id_user'] ?? 0);
            if (! $code || ! in_array($role, ['pj', 'pic'], true) || $userId < 1) {
                continue;
            }
            $apiAssignments[$code] ??= ['pj' => null, 'pic' => null];
            $apiAssignments[$code][$role] = $dosenNames[$userId] ?? "User #{$userId}";
            $apiAssignments[$code][$role.'_id'] = $userId;
            $apiAssignments[$code][$role.'_mapping_id'] = $mapping['id'] ?? null;
        }

        $assignments = $apiAssignments;

        // Susun struktur plotting dari master kriteria/indikator API (bukan daftar K1..K9 statis).
        $subKriteriaToKriteria = [];
        foreach ($rawKriteria as $kriteria) {
            if (! is_array($kriteria)) {
                continue;
            }
            $kodeKriteria = (string) ($kriteria['kode_kriteria'] ?? $kriteria['kode'] ?? '');
            $namaKriteria = (string) ($kriteria['nama_kriteria'] ?? $kriteria['nama'] ?? $kodeKriteria);
            $subs = $kriteria['subkriteria'] ?? $kriteria['subkriterias'] ?? [];
            if (! is_array($subs)) {
                continue;
            }
            foreach ($subs as $sub) {
                if (! is_array($sub) || ! isset($sub['id'])) {
                    continue;
                }
                $subKriteriaToKriteria[(int) $sub['id']] = [
                    'kode' => $kodeKriteria,
                    'nama' => $namaKriteria,
                ];
            }
        }

        $kriteriaStructure = [];
        foreach ($rawIndikator as $ind) {
            if (! is_array($ind)) {
                continue;
            }
            $sub = is_array($ind['subkriteria'] ?? null) ? $ind['subkriteria'] : [];
            $nestedKriteria = is_array($sub['kriteria'] ?? null) ? $sub['kriteria'] : [];
            $kriteriaInfo = $subKriteriaToKriteria[(int) ($ind['id_subkriteria'] ?? 0)] ?? [];
            $kodeKriteria = (string) ($nestedKriteria['kode_kriteria'] ?? ($kriteriaInfo['kode'] ?? 'LAIN'));
            $namaKriteria = (string) ($nestedKriteria['nama_kriteria'] ?? ($kriteriaInfo['nama'] ?? $kodeKriteria));
            $kodeIndikator = (string) ($ind['kode_indikator'] ?? $ind['kode_butir'] ?? '');
            if ($kodeIndikator === '') {
                continue;
            }

            $kriteriaStructure[$kodeKriteria] ??= ['nama' => "{$kodeKriteria} · {$namaKriteria}", 'indikator' => []];
            if (count(array_filter($kriteriaStructure[$kodeKriteria]['indikator'], static fn (array $item): bool => $item['code'] === $kodeIndikator)) > 0) {
                continue;
            }

            $kriteriaStructure[$kodeKriteria]['indikator'][] = [
                'id' => $ind['id'] ?? null,
                'code' => $kodeIndikator,
                'desc' => (string) ($ind['deskripsi_indikator'] ?? ''),
                'bobot' => $ind['bobot'] ?? '-',
            ];
        }
        ksort($kriteriaStructure);

        // Placeholder modules: hanya memakai data yang dikembalikan API backend.
        $placeholderModules = [];
        if ($projectId !== '') {
            try {
                $resPlaceholder = $this->akreditasiService->getPlaceholderModules($projectId);
                if ($resPlaceholder->successful()) {
                    $rawModules = $resPlaceholder->json('data') ?? [];
                    foreach ($rawModules as $pm) {
                        if (! is_array($pm)) {
                            continue;
                        }
                        $kode = (string) ($pm['kode_kriteria'] ?? $pm['kode'] ?? '');
                        $nama = (string) ($pm['nama_kriteria'] ?? $pm['nama'] ?? $kode);
                        $subs = is_array($pm['subkriteria'] ?? null) ? $pm['subkriteria'] : [];
                        $inds = array_map(static fn (mixed $sub): array => [
                            'kode_indikator' => is_array($sub) ? (string) ($sub['kode_subkriteria'] ?? '') : '',
                            'deskripsi' => is_array($sub) ? (string) ($sub['nama_subkriteria'] ?? '') : '',
                            'bobot' => '-',
                        ], $subs);

                        $placeholderModules[] = [
                            'kode' => $kode,
                            'nama' => $kode !== '' && ! str_contains($nama, $kode) ? "{$kode} · {$nama}" : $nama,
                            'info' => (string) ($pm['keterangan'] ?? ''),
                            'indikators' => array_values(array_filter($inds, static fn (array $item): bool => $item['kode_indikator'] !== '')),
                        ];
                    }
                } else {
                    $dataErrors[] = 'Modul placeholder tidak dapat dimuat dari server.';
                }
            } catch (\Throwable) {
                $dataErrors[] = 'Modul placeholder tidak dapat dimuat dari server.';
            }
        }

        return view('pages.kaprodi.plotting', [
            'projects' => $projects,
            'kriteriaStructure' => $kriteriaStructure,
            'indikatorList' => $rawIndikator,
            'dosenList' => $dosenList,
            'mappingTim' => $mappingTim,
            'projectId' => $projectId,
            'assignments' => $assignments,
            'placeholderModules' => $placeholderModules,
            'dataError' => $dataErrors === [] ? null : implode(' ', array_unique($dataErrors)),
        ]);
    }

    /**
     * Simpan penugasan PJ/PIC langsung ke database backend (tanpa session fallback).
     */
    public function storePlotting(Request $request): JsonResponse
    {
        $projectId = trim((string) $request->input('project_id'));
        $role = strtolower((string) $request->input('role', 'pic'));
        $assignments = $request->input('assignments', []);

        if ($projectId === '') {
            return response()->json([
                'success' => false,
                'message' => 'Project ID wajib diisi.',
            ], 422);
        }
        if (! in_array($role, ['pj', 'pic'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Peran penugasan harus PJ atau PIC.',
            ], 422);
        }
        if (! is_array($assignments)) {
            return response()->json([
                'success' => false,
                'message' => 'Format penugasan tidak valid.',
            ], 422);
        }

        $toSave = [];
        $toRemove = [];
        foreach ($assignments as $item) {
            if (! is_array($item)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format penugasan tidak valid.',
                ], 422);
            }

            $indicatorId = filter_var($item['id_indikator'] ?? null, FILTER_VALIDATE_INT);
            if ($indicatorId === false || $indicatorId < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID indikator tidak valid.',
                ], 422);
            }

            if (! empty($item['remove'])) {
                $toRemove[] = [
                    'id_indikator' => (int) $indicatorId,
                    'id_mapping' => filter_var($item['id_mapping'] ?? null, FILTER_VALIDATE_INT),
                ];

                continue;
            }

            $userId = filter_var($item['id_user'] ?? null, FILTER_VALIDATE_INT);
            if ($userId === false || $userId < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID user tidak valid.',
                ], 422);
            }

            $toSave[] = [
                'id_indikator' => (int) $indicatorId,
                'id_user' => (int) $userId,
                'role' => strtoupper($role),
            ];
        }

        // Hanya penugasan baru yang divalidasi terhadap daftar DOSEN dari /api/users.
        // Pelepasan penugasan tidak menambah user, jadi tidak boleh menunggu/gagal
        // karena endpoint users sedang lambat atau error.
        if ($toSave !== []) {
            $dosenResult = $this->fetchDosenUsersFromAkademikApi();
            if ($dosenResult['error'] !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $dosenResult['error'],
                ], 422);
            }

            $allowedUserIds = [];
            foreach ($dosenResult['users'] as $dosenUser) {
                $allowedUserIds[(int) ($dosenUser['id'] ?? 0)] = true;
            }

            foreach ($toSave as $assignment) {
                if (! isset($allowedUserIds[$assignment['id_user']])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User yang ditugaskan harus berrole DOSEN.',
                    ], 422);
                }
            }
        }

        try {
            if ($toSave !== []) {
                $response = $this->akreditasiService->saveMappingTim($projectId, [
                    'id_project' => (int) $projectId,
                    'assignments' => $toSave,
                ]);
                if (! $response->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => (string) ($response->json('message') ?? 'Penugasan gagal disimpan ke server.'),
                    ], $response->status());
                }
            }

            if ($toRemove !== []) {
                $mappingResponse = $this->akreditasiService->getMappingTim(['project_id' => $projectId]);
                $mappings = $mappingResponse->successful() ? ($mappingResponse->json('data') ?? []) : [];
                foreach ($toRemove as $removal) {
                    $mappingId = is_int($removal['id_mapping']) && $removal['id_mapping'] > 0
                        ? $removal['id_mapping']
                        : null;

                    if ($mappingId === null && is_array($mappings)) {
                        foreach ($mappings as $mapping) {
                            if (! is_array($mapping)) {
                                continue;
                            }
                            if ((int) ($mapping['id_indikator'] ?? 0) === $removal['id_indikator']
                                && strtoupper((string) ($mapping['role'] ?? '')) === strtoupper($role)) {
                                $mappingId = (int) ($mapping['id'] ?? 0);
                                break;
                            }
                        }
                    }

                    if ($mappingId === null || $mappingId < 1) {
                        continue;
                    }

                    $deleteResponse = $this->akreditasiService->deleteMappingTim($mappingId);
                    if (! $deleteResponse->successful()) {
                        return response()->json([
                            'success' => false,
                            'message' => (string) ($deleteResponse->json('message') ?? 'Penugasan gagal dilepas dari server.'),
                        ], $deleteResponse->status());
                    }
                }
            }
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi ke server akreditasi gagal.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Penugasan '.strtoupper($role).' berhasil disimpan ke database.',
        ]);
    }
}
