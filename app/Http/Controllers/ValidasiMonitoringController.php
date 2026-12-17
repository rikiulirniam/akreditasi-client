<?php

namespace App\Http\Controllers;

use App\Services\AkreditasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidasiMonitoringController extends Controller
{
    public function __construct(
        protected AkreditasiService $akreditasiService,
    ) {}

    /**
     * Halaman validasi narasi/bukti.
     *
     * Satu sumber data: GET /api/v1/projects/{id}/validation-overview yang dibangun
     * dari tabel mapping_tim, narasi_indikator, project_indicator_evidence, dan
     * self_assessment di database backend. Tidak ada data dummy/session fallback.
     */
    public function index(Request $request): View
    {
        [$projects, $projectError] = $this->projects();

        $projectId = (string) $request->query('project_id', (string) ($projects[0]['id'] ?? ''));
        $indikators = [];
        $summary = $this->emptySummary();
        $dataError = $projectId === '' ? ($projectError ?? 'Project akreditasi belum tersedia.') : null;

        if ($projectId !== '') {
            [$indikators, $summary, $dataError] = $this->validationData($projectId);
        }

        $activeFilter = (string) $request->query('filter', 'semua');
        if (! in_array($activeFilter, ['semua', 'siap_ditinjau', 'menunggu_validasi', 'perlu_revisi', 'belum_lengkap'], true)) {
            $activeFilter = 'semua';
        }

        $filteredIndikators = $activeFilter === 'semua'
            ? $indikators
            : array_values(array_filter(
                $indikators,
                static fn (array $ind): bool => ($ind['status'] ?? '') === $activeFilter,
            ));

        return view('pages.kaprodi.validasi-monitoring', [
            'projects' => $projects,
            'projectId' => $projectId,
            'projectName' => $this->projectName($projects, $projectId),
            'indikators' => $filteredIndikators,
            'allIndikators' => $indikators,
            'summary' => $summary,
            'total' => count($indikators),
            'activeFilter' => $activeFilter,
            'dataError' => $dataError,
        ]);
    }

    /**
     * Setujui indicator atau kirim permintaan revisi ke backend.
     */
    public function updateStatus(Request $request): JsonResponse|RedirectResponse
    {
        $projectId = trim((string) $request->input('project_id'));
        $indicatorId = filter_var($request->input('id_indikator'), FILTER_VALIDATE_INT);
        $status = (string) $request->input('status');
        $catatanRevisi = trim((string) ($request->input('catatan_revisi') ?? ''));

        $errors = [];
        if ($projectId === '') {
            $errors['project_id'] = ['Project akreditasi wajib diisi.'];
        }
        if ($indicatorId === false || $indicatorId < 1) {
            $errors['id_indikator'] = ['Indikator tidak valid.'];
        }
        if (! in_array($status, ['siap_ditinjau', 'perlu_revisi'], true)) {
            $errors['status'] = ['Status validasi tidak dikenal.'];
        }
        if ($status === 'perlu_revisi' && $catatanRevisi === '') {
            $errors['catatan_revisi'] = ['Catatan revisi wajib diisi.'];
        }

        if ($errors !== []) {
            return $this->validationFailure($request, 'Data validasi tidak lengkap.', $errors);
        }

        try {
            $response = $this->akreditasiService->updateValidation($projectId, (int) $indicatorId, [
                'status' => $status,
                'catatan_revisi' => $status === 'perlu_revisi' ? $catatanRevisi : null,
            ]);

            if (! $response->successful()) {
                return $this->validationFailure(
                    $request,
                    (string) ($response->json('message') ?? 'Gagal menyimpan keputusan validasi.'),
                    [],
                    $response->status(),
                );
            }

            [$indikators, $summary] = $this->validationData($projectId);
            $message = $status === 'siap_ditinjau'
                ? 'Indikator berhasil disetujui.'
                : 'Permintaan revisi berhasil dikirim.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'allIndikators' => $indikators,
                    'indikators' => $indikators,
                    'summary' => $summary,
                    'total' => count($indikators),
                ]);
            }

            return redirect()->back()->with('success', $message);
        } catch (\Throwable) {
            return $this->validationFailure($request, 'Koneksi ke server akreditasi gagal.', [], 502);
        }
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: ?string}
     */
    private function projects(): array
    {
        try {
            $response = $this->akreditasiService->getProjects();
        } catch (\Throwable) {
            return [[], 'Tidak dapat terhubung ke server akreditasi.'];
        }

        if (! $response->successful()) {
            return [[], (string) ($response->json('message') ?? 'Daftar project tidak dapat dimuat.')];
        }

        $data = $response->json('data');
        if (! is_array($data)) {
            return [[], 'Format data project dari server tidak sesuai.'];
        }

        $projects = [];
        foreach ($data as $project) {
            if (! is_array($project) || ! isset($project['id'])) {
                continue;
            }
            $projects[] = [
                'id' => (string) $project['id'],
                'nama_project' => (string) ($project['nama_project'] ?? 'Project Akreditasi'),
                'status_project' => (string) ($project['status_project'] ?? ''),
            ];
        }

        return [$projects, null];
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, int>, 2: ?string}
     */
    private function validationData(string $projectId): array
    {
        try {
            $response = $this->akreditasiService->getValidationOverview($projectId);
        } catch (\Throwable) {
            return [[], $this->emptySummary(), 'Data validasi tidak dapat dimuat dari server akreditasi.'];
        }

        if (! $response->successful()) {
            return [[], $this->emptySummary(), (string) ($response->json('message') ?? 'Data validasi tidak dapat dimuat.')];
        }

        $data = $response->json('data');
        if (! is_array($data) || ! is_array($data['items'] ?? null)) {
            return [[], $this->emptySummary(), 'Format data validasi dari server tidak sesuai.'];
        }

        $items = [];
        foreach ($data['items'] as $item) {
            if (! is_array($item) || ! isset($item['id_indikator'])) {
                continue;
            }
            $items[] = [
                'id_indikator' => (int) $item['id_indikator'],
                'kode' => (string) ($item['kode'] ?? ''),
                'nama' => (string) ($item['nama'] ?? ''),
                'pic' => (string) ($item['pic'] ?? '-'),
                'status' => (string) ($item['status'] ?? 'belum_lengkap'),
                'narasi' => (string) ($item['narasi'] ?? ''),
                'narasi_pic' => (string) ($item['narasi_pic'] ?? ''),
                'kalimat_otomatis' => (string) ($item['kalimat_otomatis'] ?? ''),
                'bukti' => is_array($item['bukti'] ?? null) ? array_values($item['bukti']) : [],
                'catatan_revisi' => (string) ($item['catatan_revisi'] ?? ''),
            ];
        }

        $summary = $this->emptySummary();
        $rawSummary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
        foreach ($summary as $key => $value) {
            $summary[$key] = (int) ($rawSummary[$key] ?? $value);
        }

        return [$items, $summary, null];
    }

    /**
     * @return array<string, int>
     */
    private function emptySummary(): array
    {
        return [
            'siap_ditinjau' => 0,
            'menunggu_validasi' => 0,
            'perlu_revisi' => 0,
            'belum_lengkap' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $projects
     */
    private function projectName(array $projects, string $projectId): string
    {
        foreach ($projects as $project) {
            if ((string) $project['id'] === $projectId) {
                return (string) $project['nama_project'];
            }
        }

        return '';
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    private function validationFailure(Request $request, string $message, array $errors, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => $errors,
            ], $status);
        }

        return redirect()->back()->with('error', $message);
    }
}
