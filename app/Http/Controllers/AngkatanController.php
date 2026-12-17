<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AngkatanController extends Controller
{
    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 10));

        $response = $this->akademikService->getAngkatanList([
            'page' => $page,
            'per_page' => $perPage,
        ]);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $rawData = $response->json('data') ?? [];
        $apiPagination = $response->json('pagination');

        // Extract list of items
        $angkatanList = [];
        if (is_array($rawData)) {
            if (isset($rawData['data']) && is_array($rawData['data'])) {
                $angkatanList = $rawData['data'];
                if (! $apiPagination) {
                    $apiPagination = [
                        'total' => $rawData['total'] ?? count($angkatanList),
                        'per_page' => $rawData['per_page'] ?? $perPage,
                        'current_page' => $rawData['current_page'] ?? $page,
                        'last_page' => $rawData['last_page'] ?? 1,
                    ];
                }
            } else {
                $angkatanList = $rawData;
            }
        }

        // Bersihkan cache session lama agar daftar angkatan selalu sinkron dengan database API
        if ($response->successful()) {
            session()->forget(['custom_angkatan_list', 'deleted_angkatan_ids']);
        }

        // Fetch angkatan-kelas (hanya kelas terakhir/aktif per angkatan) untuk menghitung jumlah kelas berjalan
        $akResponse = $this->akademikService->getAngkatanKelasList(['latest_only' => 1]);
        $allAk = $akResponse->json('data') ?? [];
        if (isset($allAk['data']) && is_array($allAk['data'])) {
            $allAk = $allAk['data'];
        }
        if ($akResponse->successful()) {
            session()->forget(['custom_angkatan_kelas_list', 'deleted_angkatan_kelas_ids']);
        }

        $kelasCountByAngkatan = [];
        if (is_array($allAk)) {
            foreach ($allAk as $ak) {
                $aid = (string) ($ak['angkatan_id'] ?? '');
                if ($aid !== '') {
                    $kelasCountByAngkatan[$aid] = ($kelasCountByAngkatan[$aid] ?? 0) + 1;
                }
            }
        }

        // Setup pagination data
        if ($apiPagination && is_array($apiPagination)) {
            $pagination = [
                'total' => (int) ($apiPagination['total'] ?? count($angkatanList)),
                'per_page' => (int) ($apiPagination['per_page'] ?? $perPage),
                'current_page' => (int) ($apiPagination['current_page'] ?? $page),
                'last_page' => (int) ($apiPagination['last_page'] ?? 1),
                'from' => $apiPagination['from'] ?? (($page - 1) * $perPage + 1),
                'to' => $apiPagination['to'] ?? min($page * $perPage, (int) ($apiPagination['total'] ?? count($angkatanList))),
            ];
        } else {
            $total = count($angkatanList);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = max(1, min($page, $lastPage));
            $offset = ($currentPage - 1) * $perPage;
            $pagedList = array_slice($angkatanList, $offset, $perPage);

            $pagination = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ];
            $angkatanList = $pagedList;
        }

        $kurikulumList = [];
        try {
            $kRaw = $this->akademikService->getKurikulumList()->json('data') ?? [];
            $kurikulumList = isset($kRaw['data']) && is_array($kRaw['data']) ? $kRaw['data'] : (is_array($kRaw) ? $kRaw : []);
        } catch (\Throwable) {
            $kurikulumList = [];
        }

        return view('angkatan.index', [
            'angkatanList' => $angkatanList,
            'pagination' => $pagination,
            'kelasCountByAngkatan' => $kelasCountByAngkatan,
            'kurikulumList' => $kurikulumList,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('angkatan.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'angkatan' => ['required', 'integer', 'min:1900', 'max:2100'],
            'id_kurikulum' => ['nullable', 'integer'],
        ], [
            'angkatan.required' => 'Tahun angkatan wajib diisi.',
            'angkatan.integer' => 'Tahun angkatan harus berupa angka tahun yang valid.',
            'angkatan.min' => 'Tahun angkatan minimal tahun 1900.',
            'angkatan.max' => 'Tahun angkatan maksimal tahun 2100.',
        ]);

        $tahun = (int) $validated['angkatan'];
        $idKurikulum = ! empty($validated['id_kurikulum']) ? (int) $validated['id_kurikulum'] : null;
        $payload = [
            'angkatan' => $tahun,
            'tahun' => (string) $tahun,
            'id_kurikulum' => $idKurikulum,
        ];

        $response = $this->akademikService->createAngkatan($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            session()->forget(['custom_angkatan_list', 'deleted_angkatan_ids']);

            return redirect()->route('angkatan.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Data angkatan berhasil ditambahkan.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menambahkan data angkatan.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $errorMessage,
        ]);
    }

    public function show(Request $request, int|string $id): View|RedirectResponse
    {
        // 1. Fetch Angkatan detail
        $angkatanResponse = $this->akademikService->getAngkatanById($id);
        $angkatan = $angkatanResponse->json('data');

        if (! $angkatan) {
            $custom = session('custom_angkatan_list', []);
            foreach ($custom as $c) {
                if ((string) ($c['id'] ?? '') === (string) $id) {
                    $angkatan = $c;
                    break;
                }
            }
        }

        if (! $angkatan) {
            $angkatan = [
                'id' => $id,
                'angkatan' => $id,
                'tahun' => (string) $id,
            ];
        }

        // 2. Fetch angkatan-kelas for this angkatan
        $akResponse = $this->akademikService->getAngkatanKelasList(['angkatan_id' => $id]);
        $allAk = $akResponse->json('data') ?? [];
        if (isset($allAk['data']) && is_array($allAk['data'])) {
            $allAk = $allAk['data'];
        }

        if ($akResponse->successful()) {
            session()->forget(['custom_angkatan_kelas_list', 'deleted_angkatan_kelas_ids']);
        } else {
            $customAk = session('custom_angkatan_kelas_list', []);
            $deletedAk = session('deleted_angkatan_kelas_ids', []);
            if (is_array($allAk)) {
                $allAk = array_values(array_filter($allAk, fn ($item) => ! in_array($item['id'] ?? null, $deletedAk)));
                if (is_array($customAk)) {
                    foreach ($customAk as $cak) {
                        $allAk[] = $cak;
                    }
                }
            }
        }

        $allAngkatanKelasList = [];
        if (is_array($allAk)) {
            $allAngkatanKelasList = array_values(array_filter($allAk, fn ($item) => (string) ($item['angkatan_id'] ?? '') === (string) $id));
        }

        // 3. Fetch Master Lists for Modal Dropdowns (Prodi, Kelas, Tahun Akademik)
        $prodiRaw = $this->akademikService->getProdiList()->json('data') ?? [];
        $prodiList = isset($prodiRaw['data']) ? $prodiRaw['data'] : $prodiRaw;

        $kelasRaw = $this->akademikService->getKelasList(['per_page' => 100])->json('data') ?? [];
        $kelasList = isset($kelasRaw['data']) ? $kelasRaw['data'] : $kelasRaw;

        $taRaw = $this->akademikService->getTahunAkademikList(['per_page' => 100])->json('data') ?? [];
        $tahunAkademikList = isset($taRaw['data']) ? $taRaw['data'] : $taRaw;

        $kurRaw = $this->akademikService->getKurikulumList()->json('data') ?? [];
        $kurikulumList = isset($kurRaw['data']) && is_array($kurRaw['data']) ? $kurRaw['data'] : (is_array($kurRaw) ? $kurRaw : []);

        // Populate fallback relations if item came from local session
        $prodiMap = collect($prodiList)->keyBy('id');
        $kelasMap = collect($kelasList)->keyBy('id');
        $taMap = collect($tahunAkademikList)->keyBy('id');

        foreach ($allAngkatanKelasList as &$ak) {
            if (empty($ak['kelas']) && isset($ak['kelas_id']) && isset($kelasMap[$ak['kelas_id']])) {
                $ak['kelas'] = $kelasMap[$ak['kelas_id']];
            }
            if (empty($ak['prodi']) && isset($ak['prodi_id']) && isset($prodiMap[$ak['prodi_id']])) {
                $ak['prodi'] = $prodiMap[$ak['prodi_id']];
            }
            if (empty($ak['tahun_akademik']) && empty($ak['tahunAkademik']) && isset($ak['tahun_akademik_id']) && isset($taMap[$ak['tahun_akademik_id']])) {
                $ak['tahun_akademik'] = $taMap[$ak['tahun_akademik_id']];
            }
        }
        unset($ak);

        // 4. Tentukan kelas paling terakhir/aktif untuk angkatan ini
        $activeTa = collect($tahunAkademikList)->first(fn ($ta) => ! empty($ta['is_active']));
        $activeTaId = $activeTa['id'] ?? null;

        $latestKelasList = $this->extractLatestAngkatanKelas($allAngkatanKelasList, $activeTaId);
        $latestTa = $latestKelasList[0]['tahun_akademik'] ?? $latestKelasList[0]['tahunAkademik'] ?? $activeTa;
        $latestTaLabel = $latestTa
            ? trim(($latestTa['tahun'] ?? '').' '.($latestTa['semester'] ?? ''))
            : null;

        $showAll = $request->boolean('show_all');
        $angkatanKelasList = $showAll ? $allAngkatanKelasList : $latestKelasList;

        // 5. Tentukan apakah angkatan ini boleh menambah kelas baru
        // Hanya angkatan paling baru yang belum naik tingkat (Tingkat <= 1) yang boleh tambah kelas
        $canAddKelas = $this->resolveCanAddKelas($angkatan, $latestKelasList);

        return view('angkatan.show', [
            'angkatan' => $angkatan,
            'angkatanKelasList' => $angkatanKelasList,
            'totalRiwayatCount' => count($allAngkatanKelasList),
            'latestKelasCount' => count($latestKelasList),
            'latestTaLabel' => $latestTaLabel,
            'showAll' => $showAll,
            'canAddKelas' => $canAddKelas,
            'activeTahunAkademikId' => $activeTaId,
            'prodiList' => $prodiList,
            'kelasList' => $kelasList,
            'tahunAkademikList' => $tahunAkademikList,
            'kurikulumList' => $kurikulumList,
        ]);
    }

    /**
     * Ambil daftar kelas pada Tahun Akademik aktif (jika ada), atau Tahun Akademik paling akhir untuk angkatan ini.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function extractLatestAngkatanKelas(array $items, int|string|null $activeTaId): array
    {
        if (empty($items)) {
            return [];
        }

        if ($activeTaId !== null) {
            $activeRows = array_values(array_filter(
                $items,
                fn (array $ak): bool => (string) ($ak['tahun_akademik_id'] ?? ($ak['tahun_akademik']['id'] ?? ($ak['tahunAkademik']['id'] ?? ''))) === (string) $activeTaId
            ));

            if (! empty($activeRows)) {
                return $activeRows;
            }
        }

        $sorted = $items;
        usort($sorted, function (array $a, array $b): int {
            $rankA = $this->tahunAkademikSortKey($a);
            $rankB = $this->tahunAkademikSortKey($b);

            return $rankB <=> $rankA;
        });

        $latestTaId = (string) ($sorted[0]['tahun_akademik_id'] ?? ($sorted[0]['tahun_akademik']['id'] ?? ($sorted[0]['tahunAkademik']['id'] ?? '')));

        return array_values(array_filter(
            $items,
            fn (array $ak): bool => (string) ($ak['tahun_akademik_id'] ?? ($ak['tahun_akademik']['id'] ?? ($ak['tahunAkademik']['id'] ?? ''))) === $latestTaId
        ));
    }

    /**
     * @param  array<string, mixed>  $ak
     * @return array{0: int, 1: int, 2: int}
     */
    protected function tahunAkademikSortKey(array $ak): array
    {
        $ta = $ak['tahun_akademik'] ?? $ak['tahunAkademik'] ?? [];
        $tahunStr = (string) ($ta['tahun'] ?? '');
        $startYear = 0;
        if (preg_match('/^(\d{4})/', $tahunStr, $matches)) {
            $startYear = (int) $matches[1];
        }
        $semRank = strtolower((string) ($ta['semester'] ?? '')) === 'genap' ? 2 : 1;
        $taId = (int) ($ak['tahun_akademik_id'] ?? ($ta['id'] ?? 0));

        return [$startYear, $semRank, $taId];
    }

    /**
     * Tentukan apakah angkatan diperbolehkan menambah kelas baru (hanya angkatan terbaru yang belum naik tingkat).
     *
     * @param  array<string, mixed>  $angkatan
     * @param  array<int, array<string, mixed>>  $latestKelasList
     */
    protected function resolveCanAddKelas(array $angkatan, array $latestKelasList): bool
    {
        if (array_key_exists('can_add_kelas', $angkatan) && $angkatan['can_add_kelas'] !== null) {
            if (! (bool) $angkatan['can_add_kelas']) {
                return false;
            }
        }

        $tingkatAktif = isset($angkatan['tingkat_aktif']) && $angkatan['tingkat_aktif'] !== null
            ? (int) $angkatan['tingkat_aktif']
            : null;
        if ($tingkatAktif !== null && $tingkatAktif > 1) {
            return false;
        }

        // Cek juga jika kelas terakhir sudah di tingkat >= 2 (misal TI-2A)
        foreach ($latestKelasList as $ak) {
            $semBerjalan = isset($ak['semester_berjalan']) ? (int) $ak['semester_berjalan'] : null;
            if ($semBerjalan !== null && $semBerjalan >= 3) {
                return false;
            }

            $namaKelas = (string) ($ak['kelas']['kelas'] ?? $ak['kelas']['nama_kelas'] ?? '');
            if (preg_match('/(\d+)/', $namaKelas, $m) && (int) $m[1] >= 2) {
                return false;
            }
        }

        if (array_key_exists('is_angkatan_terbaru', $angkatan) && $angkatan['is_angkatan_terbaru'] !== null) {
            return (bool) $angkatan['is_angkatan_terbaru'];
        }

        // Fallback: bandingkan tahun angkatan dengan daftar angkatan dari API
        try {
            $allAngkatanRaw = $this->akademikService->getAngkatanList(['per_page' => 100])->json('data') ?? [];
            $allAngkatan = isset($allAngkatanRaw['data']) && is_array($allAngkatanRaw['data']) ? $allAngkatanRaw['data'] : (is_array($allAngkatanRaw) ? $allAngkatanRaw : []);
            $maxYear = collect($allAngkatan)->max(fn ($item) => (int) ($item['angkatan'] ?? 0));
            if ($maxYear > 0 && (int) ($angkatan['angkatan'] ?? 0) < $maxYear) {
                return false;
            }
        } catch (\Throwable) {
            // Biarkan lolos jika lookup fallback gagal
        }

        return true;
    }

    public function edit(int|string $id): RedirectResponse
    {
        return redirect()->route('angkatan.index');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'angkatan' => ['required', 'integer', 'min:1900', 'max:2100'],
            'id_kurikulum' => ['nullable', 'integer'],
        ], [
            'angkatan.required' => 'Tahun angkatan wajib diisi.',
            'angkatan.integer' => 'Tahun angkatan harus berupa angka tahun yang valid.',
            'angkatan.min' => 'Tahun angkatan minimal tahun 1900.',
            'angkatan.max' => 'Tahun angkatan maksimal tahun 2100.',
        ]);

        $tahun = (int) $validated['angkatan'];
        $idKurikulum = ! empty($validated['id_kurikulum']) ? (int) $validated['id_kurikulum'] : null;
        $payload = [
            'angkatan' => $tahun,
            'tahun' => (string) $tahun,
            'id_kurikulum' => $idKurikulum,
        ];

        $response = $this->akademikService->updateAngkatan($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            session()->forget(['custom_angkatan_list', 'deleted_angkatan_ids']);

            return redirect()->route('angkatan.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => $body['message'] ?? 'Data angkatan berhasil diperbarui.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal memperbarui data angkatan.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui',
            'message' => $errorMessage,
        ]);
    }

    public function assignKurikulum(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'id_kurikulum' => ['nullable', 'integer'],
            'sync_angkatan_kelas' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'id_kurikulum' => ! empty($validated['id_kurikulum']) ? (int) $validated['id_kurikulum'] : null,
            'sync_angkatan_kelas' => $request->has('sync_angkatan_kelas')
                ? $request->boolean('sync_angkatan_kelas')
                : true,
        ];

        $response = $this->akademikService->assignAngkatanKurikulum($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $updatedAngkatan = $body['data']['angkatan'] ?? null;
            if (is_array($updatedAngkatan)) {
                $custom = session('custom_angkatan_list', []);
                $found = false;
                foreach ($custom as &$c) {
                    if ((string) ($c['id'] ?? '') === (string) $id) {
                        $c['id_kurikulum'] = $payload['id_kurikulum'];
                        $c['kurikulum'] = $updatedAngkatan['kurikulum'] ?? null;
                        $found = true;
                        break;
                    }
                }
                unset($c);
                if ($found) {
                    session(['custom_angkatan_list' => $custom]);
                }
            }

            return back()->with('toast', [
                'type' => 'success',
                'title' => 'Kurikulum Diperbarui',
                'message' => $body['message'] ?? 'Kurikulum angkatan berhasil diperbarui.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui Kurikulum',
            'message' => $this->extractErrorMessage($response, 'Gagal menetapkan kurikulum untuk angkatan.'),
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deleteAngkatan($id);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            session()->forget(['custom_angkatan_list', 'deleted_angkatan_ids', 'custom_angkatan_kelas_list', 'deleted_angkatan_kelas_ids']);

            return redirect()->route('angkatan.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Data angkatan dan seluruh data terkait berhasil dihapus.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menghapus data angkatan.');

        return redirect()->route('angkatan.index')->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus',
            'message' => $errorMessage,
        ]);
    }

    protected function extractErrorMessage($response, string $fallback): string
    {
        $body = $response->json();
        if (is_array($body) && ! empty($body['errors'])) {
            $firstError = collect($body['errors'])->flatten()->first();
            if ($firstError) {
                return (string) $firstError;
            }
        }

        return (string) ($body['message'] ?? $fallback);
    }
}
