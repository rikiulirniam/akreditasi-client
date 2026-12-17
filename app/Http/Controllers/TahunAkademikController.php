<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TahunAkademikController extends Controller
{
    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 10));

        $response = $this->akademikService->getTahunAkademikList([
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
        $tahunAkademikList = [];
        if (is_array($rawData)) {
            // Check if data is nested under data key
            if (isset($rawData['data']) && is_array($rawData['data'])) {
                $tahunAkademikList = $rawData['data'];
                if (! $apiPagination) {
                    $apiPagination = [
                        'total' => $rawData['total'] ?? count($tahunAkademikList),
                        'per_page' => $rawData['per_page'] ?? $perPage,
                        'current_page' => $rawData['current_page'] ?? $page,
                        'last_page' => $rawData['last_page'] ?? 1,
                    ];
                }
            } else {
                $tahunAkademikList = $rawData;
            }
        }

        // Merge custom session items if any (for smooth local resilience)
        $customList = session('custom_tahun_akademik_list', []);
        if (is_array($customList) && ! empty($customList)) {
            $deletedIds = session('deleted_tahun_akademik_ids', []);
            $tahunAkademikList = array_values(array_filter($tahunAkademikList, fn ($item) => ! in_array($item['id'] ?? null, $deletedIds)));

            foreach ($customList as $customItem) {
                $foundIdx = null;
                foreach ($tahunAkademikList as $idx => $existingItem) {
                    if ((string) ($existingItem['id'] ?? '') === (string) ($customItem['id'] ?? '')) {
                        $foundIdx = $idx;
                        break;
                    }
                }
                if ($foundIdx !== null) {
                    $tahunAkademikList[$foundIdx] = array_merge($tahunAkademikList[$foundIdx], $customItem);
                } else {
                    array_unshift($tahunAkademikList, $customItem);
                }
            }
        }

        // Setup pagination data
        if ($apiPagination && is_array($apiPagination)) {
            $pagination = [
                'total' => (int) ($apiPagination['total'] ?? count($tahunAkademikList)),
                'per_page' => (int) ($apiPagination['per_page'] ?? $perPage),
                'current_page' => (int) ($apiPagination['current_page'] ?? $page),
                'last_page' => (int) ($apiPagination['last_page'] ?? 1),
                'from' => $apiPagination['from'] ?? (($page - 1) * $perPage + 1),
                'to' => $apiPagination['to'] ?? min($page * $perPage, (int) ($apiPagination['total'] ?? count($tahunAkademikList))),
            ];
        } else {
            $total = count($tahunAkademikList);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = max(1, min($page, $lastPage));
            $offset = ($currentPage - 1) * $perPage;
            $pagedList = array_slice($tahunAkademikList, $offset, $perPage);

            $pagination = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ];
            $tahunAkademikList = $pagedList;
        }

        return view('tahun-akademik.index', [
            'tahunAkademikList' => $tahunAkademikList,
            'pagination' => $pagination,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('tahun-akademik.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'is_active' => ['nullable', 'boolean'],
            'auto_naik_tingkat' => ['nullable', 'boolean'],
            'auto_lulus' => ['nullable', 'boolean'],
        ], [
            'tahun.required' => 'Tahun akademik wajib diisi.',
            'tahun.max' => 'Tahun akademik maksimal 20 karakter.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus berupa Ganjil atau Genap.',
        ]);

        $tahun = trim($validated['tahun']);
        $semester = $validated['semester'];
        $isActive = $request->boolean('is_active');
        $autoNaikTingkat = $request->boolean('auto_naik_tingkat');

        $payload = [
            'tahun' => $tahun,
            'semester' => $semester,
            'is_active' => $isActive,
        ];

        if ($autoNaikTingkat) {
            $payload['auto_naik_tingkat'] = true;
            $payload['auto_lulus'] = $request->has('auto_lulus') ? $request->boolean('auto_lulus') : true;
        }

        $response = $this->akademikService->createTahunAkademik($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $createdId = $body['data']['id'] ?? time();
            $custom = session('custom_tahun_akademik_list', []);
            $custom[] = array_merge($payload, ['id' => $createdId]);
            session(['custom_tahun_akademik_list' => $custom]);

            $promo = $body['data']['kenaikan_tingkat'] ?? null;
            $message = $body['message'] ?? 'Tahun akademik berhasil ditambahkan.';
            if (is_array($promo)) {
                $message = sprintf(
                    'Tahun akademik ditambahkan & kenaikan tingkat selesai: %d kelas baru, %d mahasiswa naik, %d lulus, %d MK ditawarkan.',
                    (int) ($promo['kelas_dibuat'] ?? 0),
                    (int) ($promo['mahasiswa_dipromosikan'] ?? 0),
                    (int) ($promo['mahasiswa_diluluskan'] ?? 0),
                    (int) ($promo['mata_kuliah_ditawarkan'] ?? 0)
                );
            }

            return redirect()->route('tahun-akademik.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $message,
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menambahkan tahun akademik.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $errorMessage,
        ]);
    }

    public function show(int|string $id): RedirectResponse
    {
        return redirect()->route('tahun-akademik.index');
    }

    public function edit(int|string $id): RedirectResponse
    {
        return redirect()->route('tahun-akademik.index');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'tahun.required' => 'Tahun akademik wajib diisi.',
            'tahun.max' => 'Tahun akademik maksimal 20 karakter.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus berupa Ganjil atau Genap.',
        ]);

        $tahun = trim($validated['tahun']);
        $semester = $validated['semester'];
        $isActive = $request->boolean('is_active');

        $payload = [
            'tahun' => $tahun,
            'semester' => $semester,
            'is_active' => $isActive,
        ];

        $response = $this->akademikService->updateTahunAkademik($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_tahun_akademik_list', []);
            $found = false;
            foreach ($custom as &$c) {
                if ((string) $c['id'] === (string) $id) {
                    $c['tahun'] = $tahun;
                    $c['semester'] = $semester;
                    $c['is_active'] = $isActive;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $custom[] = array_merge($payload, ['id' => $id]);
            }
            session(['custom_tahun_akademik_list' => $custom]);

            return redirect()->route('tahun-akademik.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => $body['message'] ?? 'Tahun akademik berhasil diperbarui.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal memperbarui tahun akademik.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui',
            'message' => $errorMessage,
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deleteTahunAkademik($id);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_tahun_akademik_list', []);
            $custom = array_values(array_filter($custom, fn ($item) => (string) ($item['id'] ?? '') !== (string) $id));
            session(['custom_tahun_akademik_list' => $custom]);

            $deleted = session('deleted_tahun_akademik_ids', []);
            $deleted[] = $id;
            session(['deleted_tahun_akademik_ids' => $deleted]);

            return redirect()->route('tahun-akademik.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Tahun akademik berhasil dihapus.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menghapus tahun akademik.');

        return redirect()->route('tahun-akademik.index')->with('toast', [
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

    /**
     * Simulasi (preview) kenaikan tingkat otomatis via JSON untuk modal konfirmasi.
     */
    public function previewNaikTingkat(Request $request, int|string $id): JsonResponse
    {
        $query = array_filter([
            'source_tahun_akademik_id' => $request->query('source_tahun_akademik_id'),
            'enroll_mata_kuliah' => $request->query('enroll_mata_kuliah', 1),
            'auto_lulus' => $request->query('auto_lulus', 1),
            'tanggal_kelulusan' => $request->query('tanggal_kelulusan'),
        ], fn ($v) => $v !== null && $v !== '');

        $response = $this->akademikService->previewNaikTingkat($id, $query);

        return response()->json($response->json() ?? ['success' => false, 'message' => 'Gagal memuat simulasi.'], $response->status());
    }

    /**
     * Menjalankan kenaikan tingkat & lulus otomatis untuk Tahun Akademik terpilih.
     */
    public function naikTingkat(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'source_tahun_akademik_id' => ['nullable', 'integer'],
            'activate_target' => ['nullable', 'boolean'],
            'enroll_mata_kuliah' => ['nullable', 'boolean'],
            'auto_lulus' => ['nullable', 'boolean'],
            'tanggal_kelulusan' => ['nullable', 'date'],
        ]);

        $payload = [
            'activate_target' => $request->boolean('activate_target'),
            'enroll_mata_kuliah' => $request->has('enroll_mata_kuliah') ? $request->boolean('enroll_mata_kuliah') : true,
            'auto_lulus' => $request->has('auto_lulus') ? $request->boolean('auto_lulus') : true,
        ];

        if (! empty($validated['source_tahun_akademik_id'])) {
            $payload['source_tahun_akademik_id'] = (int) $validated['source_tahun_akademik_id'];
        }
        if (! empty($validated['tanggal_kelulusan'])) {
            $payload['tanggal_kelulusan'] = $validated['tanggal_kelulusan'];
        }

        $response = $this->akademikService->naikTingkat($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $data = $body['data'] ?? [];
            $message = sprintf(
                'Kenaikan tingkat selesai: %d kelas baru dibuat, %d mahasiswa dipromosikan, %d mahasiswa tingkat akhir lulus, %d mata kuliah ditawarkan.',
                (int) ($data['kelas_dibuat'] ?? 0),
                (int) ($data['mahasiswa_dipromosikan'] ?? 0),
                (int) ($data['mahasiswa_diluluskan'] ?? 0),
                (int) ($data['mata_kuliah_ditawarkan'] ?? 0)
            );

            return redirect()->route('tahun-akademik.index')->with('toast', [
                'type' => 'success',
                'title' => 'Kenaikan Tingkat Berhasil',
                'message' => $message,
            ]);
        }

        return redirect()->route('tahun-akademik.index')->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Naik Tingkat',
            'message' => $this->extractErrorMessage($response, 'Proses kenaikan tingkat otomatis gagal dijalankan.'),
        ]);
    }

    /**
     * Flow Halaman 2: Daftar Kelas berdasarkan Tahun Akademik
     */
    public function daftarKelas(Request $request, int|string $id): View|RedirectResponse
    {
        // 1. Ambil detail Tahun Akademik
        $tahunResponse = $this->akademikService->getTahunAkademikById($id);

        if ($tahunResponse->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $tahunAkademik = $tahunResponse->json('data') ?? ['id' => $id, 'tahun' => '2025/2026'];

        // 2. Ambil daftar kelas dari API
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 10));

        $kelasResponse = $this->akademikService->getKelasList([
            'tahun_akademik_id' => $id,
            'page' => $page,
            'per_page' => $perPage,
        ]);

        $kelasList = $kelasResponse->json('data') ?? [];
        $apiPagination = $kelasResponse->json('pagination');

        $pagination = [
            'total' => (int) ($apiPagination['total'] ?? count($kelasList)),
            'per_page' => (int) ($apiPagination['per_page'] ?? $perPage),
            'current_page' => (int) ($apiPagination['current_page'] ?? $page),
            'last_page' => (int) ($apiPagination['last_page'] ?? 1),
        ];

        return view('tahun-akademik.kelas', [
            'tahunAkademik' => $tahunAkademik,
            'kelasList' => $kelasList,
            'pagination' => $pagination,
        ]);
    }

    /**
     * Flow Halaman 3: Detail Kelas (Daftar Mahasiswa & Daftar Mata Kuliah)
     */
    public function detailKelas(int|string $id, int|string $kelasId): View|RedirectResponse
    {
        // 1. Ambil detail Tahun Akademik & Kelas
        $tahunResponse = $this->akademikService->getTahunAkademikById($id);

        if ($tahunResponse->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $tahunAkademik = $tahunResponse->json('data') ?? ['id' => $id, 'tahun' => '2025/2026'];

        $kelasResponse = $this->akademikService->getKelasById($kelasId, [
            'tahun_akademik_id' => $id,
        ]);
        $kelas = $kelasResponse->json('data') ?? ['id' => $kelasId, 'nama' => 'TI 2-A'];

        // 2. Ambil Daftar Mahasiswa per Kelas (sesuai Tahun Akademik)
        $mahasiswaResponse = $this->akademikService->getMahasiswaByKelasId($kelasId, [
            'tahun_akademik_id' => $id,
        ]);
        if (! $mahasiswaResponse->successful()) {
            $mahasiswaResponse = $this->akademikService->getMahasiswaList([
                'kelas_id' => $kelasId,
                'tahun_akademik_id' => $id,
            ]);
        }
        $rawMahasiswa = $mahasiswaResponse->json('data') ?? [];
        $mahasiswaList = isset($rawMahasiswa['data']) && is_array($rawMahasiswa['data']) ? $rawMahasiswa['data'] : (is_array($rawMahasiswa) ? $rawMahasiswa : []);

        // 3. Ambil Daftar Mata Kuliah per Kelas (sesuai Tahun Akademik)
        $matakuliahResponse = $this->akademikService->getMataKuliahByKelasId($kelasId, [
            'tahun_akademik_id' => $id,
        ]);
        $rawMatakuliah = $matakuliahResponse->json('data') ?? [];
        $matakuliahList = isset($rawMatakuliah['data']) && is_array($rawMatakuliah['data']) ? $rawMatakuliah['data'] : (is_array($rawMatakuliah) ? $rawMatakuliah : []);

        return view('tahun-akademik.detail', [
            'tahunAkademik' => $tahunAkademik,
            'kelas' => $kelas,
            'mahasiswaList' => $mahasiswaList,
            'matakuliahList' => $matakuliahList,
        ]);
    }
}
