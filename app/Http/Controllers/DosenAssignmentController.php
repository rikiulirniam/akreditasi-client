<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use App\Services\AkreditasiService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenAssignmentController extends Controller
{
    protected AkreditasiService $akreditasiService;

    protected AkademikService $akademikService;

    public function __construct(AkreditasiService $akreditasiService, AkademikService $akademikService)
    {
        $this->akreditasiService = $akreditasiService;
        $this->akademikService = $akademikService;
    }

    /**
     * Helper untuk mengekstrak array data dari response API atau default.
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
     * Tampilkan halaman Tugas Saya (Penugasan Dosen Tim Akreditasi).
     *
     * Sumber data tunggal: tabel mapping_tim_akreditasi di backend, dibaca lewat
     * GET /api/v1/dosen/my-assignments. Backend mencocokkan identitas dari klaim
     * token (id/email/nama) ke id_user mapping, termasuk id_user legacy dari seeder.
     * Tidak ada data demo atau fallback session lagi.
     */
    public function myAssignments(Request $request): View
    {
        $currentUser = session('user', []);
        $userName = $currentUser['nama'] ?? ($currentUser['name'] ?? 'Dosen');

        $rawAssignments = [];
        $assignmentSource = 'database';
        $assignmentError = null;

        try {
            $response = $this->akreditasiService->getMyAssignments();
            if ($response->successful()) {
                $data = $response->json('data');
                $rawAssignments = is_array($data) ? $data : [];
            } else {
                $assignmentSource = 'empty';
                $assignmentError = (string) ($response->json('message') ?? 'Penugasan tidak dapat diambil dari database.');
            }
        } catch (\Throwable $e) {
            $assignmentSource = 'empty';
            $assignmentError = 'Koneksi ke database penugasan gagal.';
        }

        // Satu kontrak tampilan untuk semua data: kode_butir, kalimat_otomatis,
        // narasi PIC, kelengkapan aspek, evidence auto/pic, dan can_edit.
        $assignments = array_values(array_map(
            fn (mixed $item): array => $this->normalizeAssignmentContract($item),
            $rawAssignments
        ));

        $assignments = $this->enrichRevisionDetails($assignments);

        $totalTugas = count($assignments);
        $totalPj = count(array_filter($assignments, fn ($a) => strtoupper((string) ($a['role'] ?? '')) === 'PJ'));
        $totalPic = count(array_filter($assignments, fn ($a) => strtoupper((string) ($a['role'] ?? '')) === 'PIC'));
        $totalBuktiTerisi = count(array_filter($assignments, fn ($a) => ! empty($a['has_bukti'])));

        return view('pages.dosen.my_assignments', [
            'assignments' => $assignments,
            'stats' => [
                'total' => $totalTugas,
                'pj' => $totalPj,
                'pic' => $totalPic,
                'terisi' => $totalBuktiTerisi,
                'persen' => $totalTugas > 0 ? round(($totalBuktiTerisi / $totalTugas) * 100) : 0,
            ],
            'userName' => $userName,
            'assignmentSource' => $assignmentSource,
            'assignmentError' => $assignmentError,
        ]);
    }

    /**
     * Samakan kontrak API ke satu bentuk tampilan. Field lama tetap diisi agar
     * logika aksi dan modal tidak perlu berubah.
     *
     * @return array<string, mixed>
     */
    protected function normalizeAssignmentContract(mixed $item): array
    {
        if (! is_array($item)) {
            return [];
        }

        $kalimat = $item['kalimat_otomatis'] ?? null;
        $kalimatTeks = null;
        $kalimatMeta = [];
        if (is_array($kalimat)) {
            $kalimatTeks = $kalimat['teks'] ?? $kalimat['text'] ?? null;
            $kalimatMeta = $kalimat;
        } elseif (is_string($kalimat)) {
            $kalimatTeks = $kalimat;
            $kalimatMeta = ['teks' => $kalimat];
        }

        $evidence = is_array($item['evidence'] ?? null) ? $item['evidence'] : [];
        $autoEvidence = is_array($evidence['auto'] ?? null) ? array_values($evidence['auto']) : [];
        $picEvidence = is_array($evidence['pic'] ?? null) ? array_values($evidence['pic']) : [];
        $evidenceUrls = $this->normalizeEvidenceLinks([
            ...(is_array($item['evidence_urls'] ?? null) ? $item['evidence_urls'] : []),
            ...$picEvidence,
            ...(is_array($item['pic_evidences'] ?? null) ? $item['pic_evidences'] : []),
        ]);

        $canEdit = is_array($item['can_edit'] ?? null) ? $item['can_edit'] : [];
        $code = $item['kode_butir'] ?? $item['kode_indikator'] ?? 'Indikator';

        $hasBukti = array_key_exists('has_bukti', $item)
            ? ! empty($item['has_bukti'])
            : ($evidenceUrls !== []);

        $result = $item;
        $result['kode_indikator'] = is_scalar($code) ? (string) $code : 'Indikator';
        $result['id_indikator'] = $item['id_indikator']
            ?? $item['id_indicator']
            ?? $item['id']
            ?? 1;
        $result['id_project'] = $item['id_project'] ?? $item['project_id'] ?? 1;
        $result['deskripsi'] = $item['deskripsi']
            ?? $item['nama_indikator']
            ?? $item['deskripsi_indikator']
            ?? 'Deskripsi butir indikator';
        $result['evidence_urls'] = $evidenceUrls;
        $result['evidence_url'] = $item['evidence_url'] ?? ($evidenceUrls[0] ?? null);
        $firstPic = is_array($picEvidence[0] ?? null) ? $picEvidence[0] : [];
        $result['evidence_notes'] = $item['evidence_notes']
            ?? ($firstPic['catatan'] ?? $item['narasi_pic'] ?? '');
        $result['has_bukti'] = $hasBukti;

        $result['kalimat_otomatis'] = [
            'teks' => is_scalar($kalimatTeks) ? (string) $kalimatTeks : '',
            'is_locked' => (bool) ($kalimatMeta['is_locked'] ?? true),
            'status' => $kalimatMeta['status'] ?? null,
            'generated_at' => $kalimatMeta['generated_at'] ?? null,
            // API mengirim sources sebagai array metadata; Blade butuh teks.
            'sumber' => $this->normalizeSourceLabel($kalimatMeta['sumber'] ?? null),
        ];
        $result['narasi_pic'] = $item['narasi_pic'] ?? '';
        $result['narasi_lengkap'] = $item['narasi_lengkap'] ?? null;
        $result['kelengkapan_aspek'] = is_array($item['kelengkapan_aspek'] ?? null)
            ? array_values($item['kelengkapan_aspek'])
            : (is_array($item['aspek'] ?? null) ? array_values($item['aspek']) : []);
        $result['evidence'] = [
            'auto' => $autoEvidence,
            'pic' => $picEvidence,
        ];
        $result['can_edit'] = [
            'kalimat_otomatis' => false,
            'narasi_pic' => (bool) ($canEdit['narasi_pic'] ?? true),
            'link_evidence_pic' => (bool) ($canEdit['link_evidence_pic'] ?? true),
        ];
        $result['is_simulation'] = (bool) ($item['is_simulation'] ?? $item['is_simulated'] ?? false);

        $rawStatusValidasi = $item['status_validasi']
            ?? $item['validation_status']
            ?? $item['status']
            ?? $firstPic['status_validasi']
            ?? $firstPic['status']
            ?? null;
        $statusValidasi = is_scalar($rawStatusValidasi) ? trim((string) $rawStatusValidasi) : '';

        $rawCatatanRevisi = $item['catatan_revisi']
            ?? $item['catatan_reviewer']
            ?? $item['catatan_kaprodi']
            ?? $item['alasan_revisi']
            ?? $item['revisi']
            ?? $firstPic['catatan_revisi']
            ?? '';
        $catatanRevisi = is_scalar($rawCatatanRevisi) ? trim((string) $rawCatatanRevisi) : '';

        $statusNormalized = strtolower(str_replace([' ', '-'], '_', $statusValidasi));
        $result['status_validasi'] = $statusValidasi !== '' ? $statusValidasi : null;
        $result['catatan_revisi'] = $catatanRevisi;
        $result['needs_revision'] = $catatanRevisi !== '' || str_contains($statusNormalized, 'revisi');

        return $result;
    }

    /**
     * Lengkapi status validasi dan catatan revisi dari validation-overview jika
     * endpoint my-assignments belum menyertakannya.
     *
     * @param  array<int, array<string, mixed>>  $assignments
     * @return array<int, array<string, mixed>>
     */
    protected function enrichRevisionDetails(array $assignments): array
    {
        if ($assignments === []) {
            return [];
        }

        $projectIds = [];
        foreach ($assignments as $assignment) {
            if (($assignment['catatan_revisi'] ?? '') === '' && ($assignment['status_validasi'] ?? null) === null) {
                $projId = (string) ($assignment['id_project'] ?? '');
                if ($projId !== '') {
                    $projectIds[$projId] = $projId;
                }
            }
        }

        if ($projectIds === []) {
            return $assignments;
        }

        $validationByProjectAndIndicator = [];
        foreach ($projectIds as $projectId) {
            try {
                $overviewRes = $this->akreditasiService->getValidationOverview($projectId);
                if (! $overviewRes->successful()) {
                    continue;
                }
                $items = $overviewRes->json('data.items');
                if (! is_array($items)) {
                    continue;
                }
                foreach ($items as $vItem) {
                    if (! is_array($vItem) || ! isset($vItem['id_indikator'])) {
                        continue;
                    }
                    $indId = (string) $vItem['id_indikator'];
                    $validationByProjectAndIndicator[$projectId][$indId] = [
                        'status' => is_scalar($vItem['status'] ?? null) ? trim((string) $vItem['status']) : '',
                        'catatan_revisi' => is_scalar($vItem['catatan_revisi'] ?? null) ? trim((string) $vItem['catatan_revisi']) : '',
                    ];
                }
            } catch (\Throwable) {
                continue;
            }
        }

        foreach ($assignments as &$assignment) {
            $projId = (string) ($assignment['id_project'] ?? '');
            $indId = (string) ($assignment['id_indikator'] ?? '');
            $vInfo = $validationByProjectAndIndicator[$projId][$indId] ?? null;
            if (! $vInfo) {
                continue;
            }

            if (($assignment['status_validasi'] ?? null) === null && $vInfo['status'] !== '') {
                $assignment['status_validasi'] = $vInfo['status'];
            }
            if (($assignment['catatan_revisi'] ?? '') === '' && $vInfo['catatan_revisi'] !== '') {
                $assignment['catatan_revisi'] = $vInfo['catatan_revisi'];
            }

            $statusNormalized = strtolower(str_replace([' ', '-'], '_', (string) ($assignment['status_validasi'] ?? '')));
            $assignment['needs_revision'] = ($assignment['catatan_revisi'] ?? '') !== '' || str_contains($statusNormalized, 'revisi');
        }
        unset($assignment);

        return $assignments;
    }

    /**
     * Simpan tautan Google Drive bukti dukung indikator oleh dosen PIC.
     */
    public function storeEvidence(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'indicator_id' => 'nullable',
            'project_id' => 'nullable',
            'code' => 'required|string',
            'evidence_url' => 'required|url|max:1000',
            'evidence_notes' => 'nullable|string|max:1000',
        ]);

        $projectId = (string) ($validated['project_id'] ?? '1');
        $indicatorId = (string) ($validated['indicator_id'] ?? '1');
        $code = (string) $validated['code'];
        $url = (string) $validated['evidence_url'];
        $notes = (string) ($validated['evidence_notes'] ?? '');

        try {
            $response = $this->akreditasiService->updateIndicatorEvidence($projectId, $indicatorId, [
                'link_evidence' => $url,
                'file_url' => $url,
                'nama_bukti' => "Bukti Google Drive {$code}",
                'catatan' => $notes,
            ]);

            if (! $response->successful()) {
                $fallback = $this->akreditasiService->post('/self-assessment', [
                    'id_project' => (int) $projectId,
                    'id_indikator' => (int) $indicatorId,
                    'catatan_penjelasan' => "Tautan Bukti: {$url}\nCatatan: {$notes}",
                ]);

                if (! $fallback->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Bukti gagal disimpan ke database. Coba lagi.',
                    ], 502);
                }
            }
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti gagal disimpan ke database. Coba lagi.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tautan Google Drive bukti dukung berhasil disimpan.',
            'data' => [
                'code' => $code,
                'evidence_url' => $url,
                'evidence_notes' => $notes,
            ],
        ]);
    }

    /**
     * Ambil daftar tautan bukti PIC unik dari beberapa bentuk payload API.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    protected function normalizeEvidenceLinks(array $items): array
    {
        $links = [];

        foreach ($items as $item) {
            $link = is_string($item)
                ? trim($item)
                : '';
            if ($link === '' && is_array($item)) {
                $candidate = $item['link_evidence'] ?? $item['link'] ?? $item['url'] ?? $item['file_url'] ?? null;
                $link = is_string($candidate) ? trim($candidate) : '';
            }
            if ($link === '' || strlen($link) > 2048 || in_array($link, $links, true)) {
                continue;
            }
            $links[] = $link;
        }

        return array_slice($links, 0, 20);
    }

    /**
     * Ubah sumber kalimat otomatis menjadi teks ringkas untuk ditampilkan.
     * API mengirimnya sebagai string atau array metadata sources, misalnya
     * ['penelitian' => ['available' => true], 'pkm' => ['available' => false]].
     */
    protected function normalizeSourceLabel(mixed $sumber): string
    {
        if ($sumber === null || is_bool($sumber)) {
            return '';
        }

        if (is_scalar($sumber)) {
            return trim((string) $sumber);
        }

        if (! is_array($sumber)) {
            return '';
        }

        $labels = [];
        foreach ($sumber as $key => $value) {
            if (is_int($key)) {
                $label = $this->normalizeSourceLabel($value);
            } elseif (is_array($value)) {
                $label = $value['nama'] ?? $value['label'] ?? $value['sumber'] ?? $key;
                $label = is_scalar($label) ? trim((string) $label) : (string) $key;
            } elseif (is_scalar($value)) {
                $label = trim((string) $value);
            } else {
                $label = (string) $key;
            }

            if ($label !== '' && ! in_array($label, $labels, true)) {
                $labels[] = $label;
            }
        }

        return implode(', ', array_slice($labels, 0, 10));
    }
}
