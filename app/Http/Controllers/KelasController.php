<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasController extends Controller
{
    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 10));

        $response = $this->akademikService->getKelasList([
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
        $kelasList = [];
        if (is_array($rawData)) {
            // Check if data is nested under data key
            if (isset($rawData['data']) && is_array($rawData['data'])) {
                $kelasList = $rawData['data'];
                if (! $apiPagination) {
                    $apiPagination = [
                        'total' => $rawData['total'] ?? count($kelasList),
                        'per_page' => $rawData['per_page'] ?? $perPage,
                        'current_page' => $rawData['current_page'] ?? $page,
                        'last_page' => $rawData['last_page'] ?? 1,
                    ];
                }
            } else {
                $kelasList = $rawData;
            }
        }

        // Merge custom session items if any (for smooth local resilience)
        $customKelas = session('custom_kelas_list', []);
        if (is_array($customKelas) && ! empty($customKelas)) {
            $deletedIds = session('deleted_kelas_ids', []);
            $kelasList = array_values(array_filter($kelasList, fn ($item) => ! in_array($item['id'] ?? null, $deletedIds)));

            foreach ($customKelas as $customItem) {
                $foundIdx = null;
                foreach ($kelasList as $idx => $existingItem) {
                    if ((string) ($existingItem['id'] ?? '') === (string) ($customItem['id'] ?? '')) {
                        $foundIdx = $idx;
                        break;
                    }
                }
                if ($foundIdx !== null) {
                    $kelasList[$foundIdx] = array_merge($kelasList[$foundIdx], $customItem);
                } else {
                    array_unshift($kelasList, $customItem);
                }
            }
        }

        // Setup pagination data
        if ($apiPagination && is_array($apiPagination)) {
            $pagination = [
                'total' => (int) ($apiPagination['total'] ?? count($kelasList)),
                'per_page' => (int) ($apiPagination['per_page'] ?? $perPage),
                'current_page' => (int) ($apiPagination['current_page'] ?? $page),
                'last_page' => (int) ($apiPagination['last_page'] ?? 1),
                'from' => $apiPagination['from'] ?? (($page - 1) * $perPage + 1),
                'to' => $apiPagination['to'] ?? min($page * $perPage, (int) ($apiPagination['total'] ?? count($kelasList))),
            ];
        } else {
            $total = count($kelasList);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = max(1, min($page, $lastPage));
            $offset = ($currentPage - 1) * $perPage;
            $pagedList = array_slice($kelasList, $offset, $perPage);

            $pagination = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ];
            $kelasList = $pagedList;
        }

        return view('kelas.index', [
            'kelasList' => $kelasList,
            'pagination' => $pagination,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('kelas.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['required', 'string', 'max:50'],
        ], [
            'kelas.required' => 'Nama kelas wajib diisi.',
            'kelas.string' => 'Nama kelas harus berupa teks.',
            'kelas.max' => 'Nama kelas maksimal 50 karakter.',
        ]);

        $namaKelas = trim($validated['kelas']);
        $payload = [
            'kelas' => $namaKelas,
            'nama_kelas' => $namaKelas,
        ];

        $response = $this->akademikService->createKelas($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $createdId = $body['data']['id'] ?? time();
            $custom = session('custom_kelas_list', []);
            $custom[] = [
                'id' => $createdId,
                'kelas' => $namaKelas,
                'nama_kelas' => $namaKelas,
            ];
            session(['custom_kelas_list' => $custom]);

            return redirect()->route('kelas.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Data kelas berhasil ditambahkan.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menambahkan data kelas.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $errorMessage,
        ]);
    }

    public function show(Request $request, int|string $id): View|RedirectResponse
    {
        $requestedTaId = $request->query('tahun_akademik_id');
        $taQuery = $requestedTaId ? ['tahun_akademik_id' => $requestedTaId] : [];

        $response = $this->akademikService->getKelasById($id, $taQuery);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $rawData = $response->json('data') ?? [];
        if (! $response->successful() || empty($rawData)) {
            // Check custom session items as fallback
            $custom = session('custom_kelas_list', []);
            foreach ($custom as $item) {
                if ((string) ($item['id'] ?? '') === (string) $id) {
                    $rawData = $item;
                    break;
                }
            }
        }

        if (empty($rawData)) {
            return redirect()->route('kelas.index')->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => 'Data kelas tidak ditemukan atau gagal diambil dari server.',
            ]);
        }

        $mhsResponse = $this->akademikService->getMahasiswaByKelasId($id, $taQuery);
        $mahasiswaList = $mhsResponse->successful() ? ($mhsResponse->json('data') ?? []) : [];

        $mkResponse = $this->akademikService->getMataKuliahByKelasId($id, $taQuery);
        $allMataKuliah = $mkResponse->successful() ? ($mkResponse->json('data') ?? []) : [];

        $tahunAkademikList = [];
        try {
            $taListRes = $this->akademikService->getTahunAkademikList(['per_page' => 100]);
            $taRaw = $taListRes->successful() ? ($taListRes->json('data') ?? []) : [];
            $tahunAkademikList = isset($taRaw['data']) && is_array($taRaw['data']) ? $taRaw['data'] : (is_array($taRaw) ? $taRaw : []);
        } catch (\Throwable) {
            $tahunAkademikList = [];
        }

        // Tentukan ID tahun akademik aktif / terpilih
        $activeTahunAkademikId = $requestedTaId ?: ($rawData['tahun_akademik_id'] ?? ($rawData['tahun_akademik']['id'] ?? null));

        // Filter hanya mata kuliah pada tahun akademik yang dipilih / aktif
        $activeMataKuliah = array_values(array_filter($allMataKuliah, function ($mk) use ($activeTahunAkademikId, $requestedTaId) {
            if ($requestedTaId && isset($mk['tahun_akademik_id'])) {
                return (string) $mk['tahun_akademik_id'] === (string) $requestedTaId;
            }

            $isTaActive = $mk['tahun_akademik']['is_active'] ?? ($mk['is_active'] ?? false);
            if ($isTaActive === true || $isTaActive === 1 || $isTaActive === '1') {
                return true;
            }

            if ($activeTahunAkademikId && isset($mk['tahun_akademik_id'])) {
                return (string) $mk['tahun_akademik_id'] === (string) $activeTahunAkademikId;
            }

            return false;
        }));

        // Gunakan mata kuliah sesuai TA terpilih jika ada, atau fallback saat tidak ada filter khusus
        $mataKuliahList = (! empty($activeMataKuliah) || $requestedTaId) ? $activeMataKuliah : $allMataKuliah;

        // Tentukan nama tahun akademik aktif / terpilih
        $tahunAkademikAktif = $rawData['tahun_akademik']['nama_tahun_akademik']
            ?? ($rawData['tahun_akademik']['tahun'] ?? null);

        if (! $tahunAkademikAktif && ! empty($activeMataKuliah[0]['tahun_akademik']['nama_tahun_akademik'])) {
            $tahunAkademikAktif = $activeMataKuliah[0]['tahun_akademik']['nama_tahun_akademik'];
        }

        // Apply local session modifications for deleted or updated items (keyed per mata_kuliah_angkatan_kelas_id)
        $deletedMkIds = session('deleted_kelas_mk_ids', []);
        if (! empty($deletedMkIds)) {
            $mataKuliahList = array_values(array_filter(
                $mataKuliahList,
                fn ($mk) => ! in_array((string) ($mk['mata_kuliah_angkatan_kelas_id'] ?? ($mk['id'] ?? '')), array_map('strval', $deletedMkIds))
            ));
        }

        $sessionUpdates = session('kelas_mk_updates', []);
        foreach ($mataKuliahList as &$mk) {
            $mkAkKey = (string) ($mk['mata_kuliah_angkatan_kelas_id'] ?? '');
            if ($mkAkKey !== '' && isset($sessionUpdates[$mkAkKey])) {
                $mk['dosen_id'] = $sessionUpdates[$mkAkKey]['dosen_id'];
                $mk['dosen_pengampu'] = $sessionUpdates[$mkAkKey]['dosen_pengampu'];
                $mk['dosen'] = $sessionUpdates[$mkAkKey]['dosen'];
            }
        }
        unset($mk);

        // Attach structured Bukti Pembelajaran (Evidence) to each course
        foreach ($mataKuliahList as &$mkItem) {
            $mkItem['evidence_list'] = $this->parseEvidenceList($mkItem['evidence'] ?? '');
            $mkItem['evidence_count'] = count($mkItem['evidence_list']);
        }
        unset($mkItem);

        // Fetch master list of Mata Kuliah (filter sesuai kurikulum angkatan/kelas jika tersedia)
        $effectiveKurikulumId = $rawData['id_kurikulum']
            ?? ($rawData['effective_kurikulum_id'] ?? ($rawData['angkatan']['id_kurikulum'] ?? null));
        $mkListQuery = ['per_page' => 500];
        if ($effectiveKurikulumId) {
            $mkListQuery['id_kurikulum'] = $effectiveKurikulumId;
        }
        $masterMkResponse = $this->akademikService->getMataKuliahList($mkListQuery);
        $masterMkList = $masterMkResponse->successful() ? ($masterMkResponse->json('data') ?? []) : [];
        if (isset($masterMkList['data']) && is_array($masterMkList['data'])) {
            $masterMkList = $masterMkList['data'];
        }
        if (! is_array($masterMkList)) {
            $masterMkList = [];
        }

        // Fetch master list of Dosen (Users dengan role DOSEN pada API Akademik agar cocok dengan FK users.id)
        $dosenList = [];
        try {
            $userDosenResponse = $this->akademikService->getUsersList(['role' => 'DOSEN', 'per_page' => 200]);
            $userDosenData = $userDosenResponse->successful() ? ($userDosenResponse->json('data') ?? []) : [];
            if (is_array($userDosenData)) {
                foreach ($userDosenData as $u) {
                    if (isset($u['id'])) {
                        $dosenList[] = [
                            'id' => (int) $u['id'],
                            'nama' => $u['nama'] ?? $u['name'] ?? ('Dosen #'.$u['id']),
                            'email' => $u['email'] ?? '',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        // Fetch master list of Mahasiswa yang belum terdaftar di kelas ini (untuk tab Pilih Mahasiswa Ada)
        $availableMahasiswaList = [];
        try {
            $enrolledMhsIds = collect($mahasiswaList)
                ->pluck('id')
                ->filter()
                ->map(fn ($v) => (string) $v)
                ->all();
            $mhsMasterRes = $this->akademikService->getMahasiswaList();
            $mhsMasterRaw = $mhsMasterRes->successful() ? ($mhsMasterRes->json('data') ?? []) : [];
            if (isset($mhsMasterRaw['data']) && is_array($mhsMasterRaw['data'])) {
                $mhsMasterRaw = $mhsMasterRaw['data'];
            }
            if (is_array($mhsMasterRaw)) {
                $kelasAngkatanYear = (int) ($rawData['angkatan']['angkatan'] ?? 0);
                $availableMahasiswaList = collect($mhsMasterRaw)
                    ->filter(fn ($m) => is_array($m) && ! empty($m['id']) && ! in_array((string) $m['id'], $enrolledMhsIds, true))
                    ->sortByDesc(fn ($m) => [(int) (($m['tahun_masuk'] ?? 0) === $kelasAngkatanYear), (int) ($m['tahun_masuk'] ?? 0), -((int) ($m['nim'] ?? 0))])
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
            $availableMahasiswaList = [];
        }

        return view('kelas.show', [
            'kelas' => $rawData,
            'mahasiswaList' => $mahasiswaList,
            'availableMahasiswaList' => $availableMahasiswaList,
            'mataKuliahList' => $mataKuliahList,
            'tahunAkademikAktif' => $tahunAkademikAktif,
            'activeTahunAkademikId' => $activeTahunAkademikId,
            'tahunAkademikList' => $tahunAkademikList,
            'masterMkList' => $masterMkList,
            'dosenList' => $dosenList,
        ]);
    }

    public function storeMahasiswa(Request $request, int|string $id): RedirectResponse
    {
        $mode = (string) $request->input('mode', 'single_new');
        $requestedTaId = $request->filled('tahun_akademik_id') ? (int) $request->input('tahun_akademik_id') : null;
        $angkatanKelasId = $this->resolveAngkatanKelasId($id, $request->input('angkatan_kelas_id'), $requestedTaId);

        $redirectParams = ['kela' => $id];
        if ($requestedTaId) {
            $redirectParams['tahun_akademik_id'] = $requestedTaId;
        }

        if (! $angkatanKelasId) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Menambahkan Mahasiswa',
                'message' => 'Kelas ini belum terhubung ke angkatan pada tahun akademik yang dipilih.',
            ]);
        }

        $payload = [];

        if ($mode === 'existing') {
            $validated = $request->validate([
                'mahasiswa_ids' => ['required', 'array', 'min:1'],
                'mahasiswa_ids.*' => ['integer'],
            ], [
                'mahasiswa_ids.required' => 'Pilih minimal satu mahasiswa untuk dimasukkan ke kelas.',
                'mahasiswa_ids.min' => 'Pilih minimal satu mahasiswa untuk dimasukkan ke kelas.',
            ]);
            $payload['mahasiswa_ids'] = array_map('intval', $validated['mahasiswa_ids']);
        } elseif ($mode === 'bulk_text') {
            $validated = $request->validate([
                'bulk_lines' => ['required', 'string'],
            ], [
                'bulk_lines.required' => 'Daftar mahasiswa wajib diisi (format: NIM, Nama Mahasiswa per baris).',
            ]);

            $lines = preg_split('/\r\n|\r|\n/', trim($validated['bulk_lines'])) ?: [];
            $rows = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                // Dukung pemisah tab (copy-paste Excel), titik koma, koma, atau pipa
                if (str_contains($line, "\t")) {
                    $parts = array_map('trim', explode("\t", $line));
                } elseif (str_contains($line, ';')) {
                    $parts = array_map('trim', explode(';', $line));
                } elseif (str_contains($line, '|')) {
                    $parts = array_map('trim', explode('|', $line));
                } else {
                    $parts = array_map('trim', explode(',', $line));
                }

                $nim = $parts[0] ?? '';
                $nama = $parts[1] ?? '';

                // Lewati baris header jika user ikut menyalin header (NIM, Nama Mahasiswa)
                if (strtolower($nim) === 'nim' && str_contains(strtolower($nama), 'nama')) {
                    continue;
                }

                if ($nim === '' || $nama === '') {
                    continue;
                }

                $jenisRaw = strtolower($parts[2] ?? 'baru');
                $jenis = in_array($jenisRaw, ['baru', 'transfer', 'asing'], true) ? $jenisRaw : 'baru';

                $rows[] = [
                    'nim' => $nim,
                    'nama_mahasiswa' => $nama,
                    'jenis_pendaftaran' => $jenis,
                    'asal_sekolah_pt' => ($parts[3] ?? '') !== '' ? $parts[3] : null,
                ];
            }

            if (empty($rows)) {
                return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                    'type' => 'error',
                    'title' => 'Format Data Tidak Valid',
                    'message' => 'Tidak ditemukan baris valid. Gunakan format: NIM, Nama Mahasiswa (satu mahasiswa per baris).',
                ]);
            }

            $payload['mahasiswa'] = $rows;
        } else {
            $validated = $request->validate([
                'nim' => ['required', 'string', 'max:30'],
                'nama_mahasiswa' => ['required', 'string', 'max:255'],
                'jenis_pendaftaran' => ['nullable', 'in:baru,transfer,asing'],
                'kewarganegaraan' => ['nullable', 'in:WNI,WNA'],
                'negara' => ['nullable', 'string', 'max:255'],
                'asal_sekolah_pt' => ['nullable', 'string', 'max:255'],
            ], [
                'nim.required' => 'NIM mahasiswa wajib diisi.',
                'nama_mahasiswa.required' => 'Nama mahasiswa wajib diisi.',
            ]);

            $payload = [
                'nim' => trim($validated['nim']),
                'nama_mahasiswa' => trim($validated['nama_mahasiswa']),
                'jenis_pendaftaran' => $validated['jenis_pendaftaran'] ?? 'baru',
                'kewarganegaraan' => $validated['kewarganegaraan'] ?? 'WNI',
                'negara' => ! empty($validated['negara']) ? trim($validated['negara']) : null,
                'asal_sekolah_pt' => ! empty($validated['asal_sekolah_pt']) ? trim($validated['asal_sekolah_pt']) : null,
            ];
        }

        $response = $this->akademikService->storeAngkatanKelasMahasiswa($angkatanKelasId, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'success',
                'title' => 'Mahasiswa Ditambahkan',
                'message' => $body['message'] ?? 'Mahasiswa berhasil ditambahkan ke kelas.',
            ]);
        }

        return redirect()->route('kelas.show', $redirectParams)->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan Mahasiswa',
            'message' => $this->extractErrorMessage($response, 'Gagal menambahkan mahasiswa ke kelas.'),
        ]);
    }

    public function importMahasiswa(Request $request, int|string $id): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'File Excel/CSV wajib dipilih.',
            'file.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        $requestedTaId = $request->filled('tahun_akademik_id') ? (int) $request->input('tahun_akademik_id') : null;
        $angkatanKelasId = $this->resolveAngkatanKelasId($id, $request->input('angkatan_kelas_id'), $requestedTaId);

        $redirectParams = ['kela' => $id];
        if ($requestedTaId) {
            $redirectParams['tahun_akademik_id'] = $requestedTaId;
        }

        if (! $angkatanKelasId) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Import Mahasiswa',
                'message' => 'Kelas ini belum terhubung ke angkatan pada tahun akademik yang dipilih.',
            ]);
        }

        $response = $this->akademikService->importAngkatanKelasMahasiswa($angkatanKelasId, $request->file('file'));
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'success',
                'title' => 'Import Mahasiswa Berhasil',
                'message' => $body['message'] ?? 'Mahasiswa berhasil diimpor ke kelas.',
            ]);
        }

        return redirect()->route('kelas.show', $redirectParams)->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Import Mahasiswa',
            'message' => $this->extractErrorMessage($response, 'Gagal mengimpor file mahasiswa.'),
        ]);
    }

    public function downloadMahasiswaTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-mahasiswa-kelas.csv"',
        ];

        return response()->stream(function (): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nim', 'nama_mahasiswa', 'jenis_pendaftaran', 'asal_sekolah_pt', 'kewarganegaraan', 'negara']);
            fputcsv($out, ['43326001', 'Budi Santoso', 'baru', 'SMAN 1 Semarang', 'WNI', '']);
            fputcsv($out, ['43326002', 'Siti Aminah', 'baru', 'SMKN 7 Semarang', 'WNI', '']);
            fclose($out);
        }, 200, $headers);
    }

    public function destroyMahasiswa(Request $request, int|string $id, int|string $enrollmentId): RedirectResponse
    {
        $requestedTaId = $request->filled('tahun_akademik_id') ? (int) $request->input('tahun_akademik_id') : null;
        $angkatanKelasId = $this->resolveAngkatanKelasId($id, $request->input('angkatan_kelas_id'), $requestedTaId);

        $redirectParams = ['kela' => $id];
        if ($requestedTaId) {
            $redirectParams['tahun_akademik_id'] = $requestedTaId;
        }

        if (! $angkatanKelasId) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Mengeluarkan Mahasiswa',
                'message' => 'Kelas tidak terhubung dengan angkatan kelas.',
            ]);
        }

        $response = $this->akademikService->deleteAngkatanKelasMahasiswa($angkatanKelasId, $enrollmentId);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Mahasiswa berhasil dikeluarkan dari kelas.',
            ]);
        }

        return redirect()->route('kelas.show', $redirectParams)->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Mengeluarkan Mahasiswa',
            'message' => $this->extractErrorMessage($response, 'Gagal mengeluarkan mahasiswa dari kelas.'),
        ]);
    }

    protected function resolveAngkatanKelasId(int|string $kelasId, mixed $submittedAkId, ?int &$requestedTaId): ?int
    {
        $angkatanKelasId = ! empty($submittedAkId) ? (int) $submittedAkId : null;

        if (! $angkatanKelasId) {
            $kelasResponse = $this->akademikService->getKelasById($kelasId, $requestedTaId ? ['tahun_akademik_id' => $requestedTaId] : []);
            $kelasData = $kelasResponse->json('data') ?? [];
            $requestedTaId ??= isset($kelasData['tahun_akademik_id']) ? (int) $kelasData['tahun_akademik_id'] : (isset($kelasData['tahun_akademik']['id']) ? (int) $kelasData['tahun_akademik']['id'] : null);
            $angkatanKelasId = ! empty($kelasData['angkatan_kelas_id']) ? (int) $kelasData['angkatan_kelas_id'] : null;
        }

        return $angkatanKelasId;
    }

    public function syncMataKuliah(Request $request, int|string $id): RedirectResponse
    {
        $requestedTaId = $request->filled('tahun_akademik_id') ? (int) $request->input('tahun_akademik_id') : null;
        $angkatanKelasId = $request->filled('angkatan_kelas_id') ? (int) $request->input('angkatan_kelas_id') : null;

        if (! $angkatanKelasId) {
            $kelasResponse = $this->akademikService->getKelasById($id, $requestedTaId ? ['tahun_akademik_id' => $requestedTaId] : []);
            $kelasData = $kelasResponse->json('data') ?? [];
            $requestedTaId ??= $kelasData['tahun_akademik_id'] ?? ($kelasData['tahun_akademik']['id'] ?? null);
            $angkatanKelasId = $kelasData['angkatan_kelas_id'] ?? null;
        }

        if (! $angkatanKelasId) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Menyinkronkan',
                'message' => 'Kelas ini belum terhubung ke angkatan pada tahun akademik yang dipilih.',
            ]);
        }

        $response = $this->akademikService->syncAngkatanKelasMataKuliah($angkatanKelasId);
        $body = $response->json();

        $redirectParams = ['kela' => $id];
        if ($requestedTaId) {
            $redirectParams['tahun_akademik_id'] = $requestedTaId;
        }

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                'type' => 'success',
                'title' => 'Sinkronisasi Berhasil',
                'message' => $body['message'] ?? 'Mata kuliah kelas berhasil disinkronkan dari kurikulum angkatan.',
            ]);
        }

        return redirect()->route('kelas.show', $redirectParams)->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menyinkronkan',
            'message' => $this->extractErrorMessage($response, 'Gagal menyinkronkan mata kuliah dari kurikulum.'),
        ]);
    }

    public function storeMataKuliah(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'mata_kuliah_id' => ['required', 'integer'],
            'dosen_id' => ['nullable', 'integer'],
            'tahun_akademik_id' => ['nullable', 'integer'],
            'angkatan_kelas_id' => ['nullable', 'integer'],
        ], [
            'mata_kuliah_id.required' => 'Mata kuliah wajib dipilih.',
            'mata_kuliah_id.integer' => 'Pilihan mata kuliah tidak valid.',
            'dosen_id.integer' => 'Pilihan dosen tidak valid.',
        ]);

        $requestedTaId = ! empty($validated['tahun_akademik_id']) ? (int) $validated['tahun_akademik_id'] : null;
        $angkatanKelasId = ! empty($validated['angkatan_kelas_id']) ? (int) $validated['angkatan_kelas_id'] : null;

        if (! $angkatanKelasId) {
            $kelasResponse = $this->akademikService->getKelasById($id, $requestedTaId ? ['tahun_akademik_id' => $requestedTaId] : []);
            $kelasData = $kelasResponse->json('data') ?? [];
            $requestedTaId ??= $kelasData['tahun_akademik_id'] ?? ($kelasData['tahun_akademik']['id'] ?? null);
            $angkatanKelasId = $kelasData['angkatan_kelas_id'] ?? null;
        }

        if (! $angkatanKelasId && $requestedTaId) {
            $akResponse = $this->akademikService->getAngkatanKelasList(['kelas_id' => $id, 'tahun_akademik_id' => $requestedTaId]);
            $akList = $akResponse->json('data') ?? [];
            if (is_array($akList) && ! empty($akList[0]['id'])) {
                $angkatanKelasId = (int) $akList[0]['id'];
            }
        }

        $dosenId = ! empty($validated['dosen_id']) ? (int) $validated['dosen_id'] : null;
        $mkId = (int) $validated['mata_kuliah_id'];

        $redirectParams = $request->filled('tahun_akademik_id')
            ? ['kela' => $id, 'tahun_akademik_id' => (int) $validated['tahun_akademik_id']]
            : ['kela' => $id];

        if ($angkatanKelasId) {
            $assignRes = $this->akademikService->storeAngkatanKelasMataKuliah($angkatanKelasId, [
                'mata_kuliah_id' => $mkId,
                'dosen_id' => $dosenId,
            ]);
            $body = $assignRes->json();

            if ($assignRes->successful() && ($body['success'] ?? true)) {
                return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                    'type' => 'success',
                    'title' => 'Berhasil Ditambahkan',
                    'message' => $body['message'] ?? 'Mata kuliah dan dosen pengampu berhasil ditugaskan ke kelas.',
                ]);
            }

            // Fallback kompatibilitas jika endpoint atomic belum tersedia di target API
            if ($assignRes->status() === 404 && $requestedTaId) {
                $enrollmentRes = $this->akademikService->createEnrollmentMataKuliah([
                    'tahun_akademik_id' => (int) $requestedTaId,
                    'mata_kuliah_id' => $mkId,
                    'dosen_id' => $dosenId,
                ]);
                $enrollmentId = $enrollmentRes->json('data.id');

                if ($enrollmentRes->successful() && $enrollmentId) {
                    $akLinkRes = $this->akademikService->createMataKuliahAngkatanKelas([
                        'enrollment_mata_kuliah_id' => (int) $enrollmentId,
                        'angkatan_kelas_id' => (int) $angkatanKelasId,
                        'dosen_id' => $dosenId,
                    ]);

                    if ($akLinkRes->successful()) {
                        return redirect()->route('kelas.show', $redirectParams)->with('toast', [
                            'type' => 'success',
                            'title' => 'Berhasil Ditambahkan',
                            'message' => 'Mata kuliah dan dosen pengampu berhasil ditugaskan ke kelas.',
                        ]);
                    }
                }
            }

            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Menugaskan Mata Kuliah',
                'message' => $this->extractErrorMessage($assignRes, 'Gagal menambahkan mata kuliah ke kelas.'),
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Kelas Tidak Terdaftar pada Tahun Akademik',
            'message' => 'Data angkatan kelas untuk tahun akademik terpilih tidak ditemukan.',
        ]);
    }

    public function updateMataKuliah(Request $request, int|string $id, int|string $enrollmentId): RedirectResponse
    {
        $validated = $request->validate([
            'dosen_id' => ['nullable', 'integer'],
            'tahun_akademik_id' => ['required', 'integer'],
            'mata_kuliah_id' => ['required', 'integer'],
            'mata_kuliah_angkatan_kelas_id' => ['nullable', 'integer'],
        ]);

        $dosenId = ! empty($validated['dosen_id']) ? (int) $validated['dosen_id'] : null;
        $mkAkId = ! empty($validated['mata_kuliah_angkatan_kelas_id'])
            ? (int) $validated['mata_kuliah_angkatan_kelas_id']
            : null;

        if ($mkAkId) {
            // Update HANYA dosen kelas ini agar tidak menimpa dosen kelas paralel lain
            $response = $this->akademikService->updateMataKuliahAngkatanKelasDosen($mkAkId, [
                'dosen_id' => $dosenId,
            ]);
        } else {
            $response = $this->akademikService->updateEnrollmentMataKuliah($enrollmentId, [
                'tahun_akademik_id' => (int) $validated['tahun_akademik_id'],
                'mata_kuliah_id' => (int) $validated['mata_kuliah_id'],
                'dosen_id' => $dosenId,
            ]);
        }

        $body = $response->json();

        if (! $response->successful() || ! ($body['success'] ?? true)) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Memperbarui Dosen',
                'message' => $this->extractErrorMessage($response, 'Dosen pengampu mata kuliah gagal diperbarui.'),
            ]);
        }

        if ($mkAkId) {
            $sessionUpdates = session('kelas_mk_updates', []);
            unset($sessionUpdates[(string) $mkAkId]);
            session(['kelas_mk_updates' => $sessionUpdates]);
        }

        $redirectParams = $request->filled('redirect_tahun_akademik_id')
            ? ['kela' => $id, 'tahun_akademik_id' => (int) $request->input('redirect_tahun_akademik_id')]
            : ['kela' => $id];

        return redirect()->route('kelas.show', $redirectParams)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Diperbarui',
            'message' => $body['message'] ?? 'Dosen pengampu mata kuliah untuk kelas ini berhasil diperbarui.',
        ]);
    }

    public function destroyMataKuliah(int|string $id, int|string $mkAkId): RedirectResponse
    {
        $this->akademikService->deleteMataKuliahAngkatanKelas($mkAkId);

        // Mark deleted in session
        $deleted = session('deleted_kelas_mk_ids', []);
        $deleted[] = (string) $mkAkId;
        session(['deleted_kelas_mk_ids' => $deleted]);

        $customMk = session('custom_kelas_mk_list', []);
        if (isset($customMk[$id])) {
            $customMk[$id] = array_values(array_filter(
                $customMk[$id],
                fn ($item) => (string) ($item['mata_kuliah_angkatan_kelas_id'] ?? '') !== (string) $mkAkId
            ));
            session(['custom_kelas_mk_list' => $customMk]);
        }

        return redirect()->route('kelas.show', $id)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Dihapus',
            'message' => 'Mata kuliah berhasil dihapus dari kelas.',
        ]);
    }

    public function edit(int|string $id): RedirectResponse
    {
        return redirect()->route('kelas.index');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['required', 'string', 'max:50'],
        ], [
            'kelas.required' => 'Nama kelas wajib diisi.',
            'kelas.string' => 'Nama kelas harus berupa teks.',
            'kelas.max' => 'Nama kelas maksimal 50 karakter.',
        ]);

        $namaKelas = trim($validated['kelas']);
        $payload = [
            'kelas' => $namaKelas,
            'nama_kelas' => $namaKelas,
        ];

        $response = $this->akademikService->updateKelas($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_kelas_list', []);
            $found = false;
            foreach ($custom as &$c) {
                if ((string) $c['id'] === (string) $id) {
                    $c['kelas'] = $namaKelas;
                    $c['nama_kelas'] = $namaKelas;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $custom[] = [
                    'id' => $id,
                    'kelas' => $namaKelas,
                    'nama_kelas' => $namaKelas,
                ];
            }
            session(['custom_kelas_list' => $custom]);

            return redirect()->route('kelas.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => $body['message'] ?? 'Data kelas berhasil diperbarui.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal memperbarui data kelas.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui',
            'message' => $errorMessage,
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deleteKelas($id);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_kelas_list', []);
            $custom = array_values(array_filter($custom, fn ($item) => (string) ($item['id'] ?? '') !== (string) $id));
            session(['custom_kelas_list' => $custom]);

            $deleted = session('deleted_kelas_ids', []);
            $deleted[] = $id;
            session(['deleted_kelas_ids' => $deleted]);

            return redirect()->route('kelas.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Data kelas berhasil dihapus.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menghapus data kelas.');

        return redirect()->route('kelas.index')->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus',
            'message' => $errorMessage,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseEvidenceList(mixed $rawEvidence): array
    {
        $list = [];
        if (is_array($rawEvidence)) {
            $list = $rawEvidence;
        } elseif (is_string($rawEvidence) && trim($rawEvidence) !== '') {
            $decoded = json_decode($rawEvidence, true);
            if (is_array($decoded)) {
                $list = $decoded;
            } elseif (filter_var($rawEvidence, FILTER_VALIDATE_URL)) {
                $list = [
                    [
                        'id' => 1,
                        'jenis_dokumen' => 'Lainnya',
                        'judul' => 'Tautan Dokumen Pembelajaran',
                        'url' => $rawEvidence,
                        'created_at' => now()->format('Y-m-d H:i'),
                    ],
                ];
            }
        }

        return array_values(array_filter($list, 'is_array'));
    }

    public function storeBuktiPembelajaran(Request $request, int|string $id, int|string $enrollmentId): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_dokumen' => ['required', 'string', 'in:RPS,Kontrak Kuliah,Presensi,Soal Ujian,Portofolio Tugas,Lainnya'],
            'judul' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
        ], [
            'jenis_dokumen.required' => 'Jenis dokumen bukti pembelajaran wajib dipilih.',
            'jenis_dokumen.in' => 'Pilihan jenis dokumen tidak valid.',
            'judul.required' => 'Judul / nama dokumen bukti pembelajaran wajib diisi.',
            'url.required' => 'Tautan / URL dokumen bukti pembelajaran wajib diisi.',
            'url.url' => 'Tautan harus berupa URL yang valid (misal: link Google Drive atau Cloud).',
        ]);

        $loadResult = $this->loadClassEnrollment($id, $enrollmentId);
        if ($loadResult['unauthorized']) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $loadResult['success']) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Memuat Enrollment',
                'message' => $loadResult['message'],
            ]);
        }

        $enrollment = $loadResult['enrollment'];
        if ((string) ($enrollment['mata_kuliah_id'] ?? '') === '' || ! isset($enrollment['tahun_akademik_id'])) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Data Enrollment Tidak Lengkap',
                'message' => 'Bukti tidak dapat disimpan karena data enrollment tidak memiliki mata kuliah atau tahun akademik.',
            ]);
        }

        $evidence = $this->parseEvidenceList($enrollment['evidence'] ?? null);
        $evidence[] = [
            'jenis_dokumen' => $validated['jenis_dokumen'],
            'judul' => trim($validated['judul']),
            'url' => trim($validated['url']),
        ];
        $result = $this->updateEnrollmentEvidenceList($enrollmentId, $enrollment, $evidence);

        return $this->evidenceUpdateRedirect($result, 'Bukti Pembelajaran Disimpan', 'Bukti Pembelajaran berhasil disimpan.');
    }

    public function destroyBuktiPembelajaran(Request $request, int|string $id, int|string $enrollmentId, int|string $buktiId): RedirectResponse
    {
        $loadResult = $this->loadClassEnrollment($id, $enrollmentId);
        if ($loadResult['unauthorized']) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $loadResult['success']) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Memuat Enrollment',
                'message' => $loadResult['message'],
            ]);
        }

        $enrollment = $loadResult['enrollment'];
        $evidence = $this->parseEvidenceList($enrollment['evidence'] ?? null);
        $updatedEvidence = array_values(array_filter(
            $evidence,
            fn (array $item, int $index): bool => (string) ($item['id'] ?? $index) !== (string) $buktiId,
            ARRAY_FILTER_USE_BOTH
        ));

        if (count($updatedEvidence) === count($evidence)) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Bukti Tidak Ditemukan',
                'message' => 'Dokumen bukti pembelajaran yang dipilih sudah tidak tersedia.',
            ]);
        }

        $result = $this->updateEnrollmentEvidenceList($enrollmentId, $enrollment, $updatedEvidence);

        return $this->evidenceUpdateRedirect($result, 'Bukti Pembelajaran Dihapus', 'Dokumen bukti pembelajaran berhasil dihapus.');
    }

    /**
     * @return array{success: bool, unauthorized: bool, enrollment?: array<string, mixed>, message: string}
     */
    private function loadClassEnrollment(int|string $classId, int|string $enrollmentId): array
    {
        try {
            $enrollmentResponse = $this->akademikService->getEnrollmentMataKuliahById($enrollmentId);
            if ($enrollmentResponse->status() === 401) {
                return ['success' => false, 'unauthorized' => true, 'message' => 'Sesi Anda telah kedaluwarsa.'];
            }
            if (! $enrollmentResponse->successful() || ! is_array($enrollmentResponse->json('data'))) {
                return [
                    'success' => false,
                    'unauthorized' => false,
                    'message' => $this->extractErrorMessage($enrollmentResponse, 'Data enrollment mata kuliah tidak dapat ditemukan.'),
                ];
            }

            $classResponse = $this->akademikService->getMataKuliahByKelasId($classId);
            if ($classResponse->status() === 401) {
                return ['success' => false, 'unauthorized' => true, 'message' => 'Sesi Anda telah kedaluwarsa.'];
            }
            if (! $classResponse->successful()) {
                return [
                    'success' => false,
                    'unauthorized' => false,
                    'message' => $this->extractErrorMessage($classResponse, 'Mata kuliah pada kelas ini tidak dapat dimuat.'),
                ];
            }

            $classCourses = $classResponse->json('data') ?? [];
            if (isset($classCourses['data']) && is_array($classCourses['data'])) {
                $classCourses = $classCourses['data'];
            }
            $isAssigned = is_array($classCourses) && collect($classCourses)->contains(
                fn ($course): bool => is_array($course)
                    && (string) ($course['enrollment_mata_kuliah_id'] ?? $course['enrollment_id'] ?? $course['enrollment_mata_kuliah']['id'] ?? '') === (string) $enrollmentId
            );

            if (! $isAssigned) {
                return [
                    'success' => false,
                    'unauthorized' => false,
                    'message' => 'Enrollment tersebut tidak terkait dengan kelas yang dipilih.',
                ];
            }

            return [
                'success' => true,
                'unauthorized' => false,
                'enrollment' => $enrollmentResponse->json('data'),
                'message' => '',
            ];
        } catch (ConnectionException $exception) {
            Log::warning('Tidak dapat terhubung ke API untuk memuat bukti pembelajaran.', [
                'kelas_id' => $classId,
                'enrollment_id' => $enrollmentId,
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'unauthorized' => false,
                'message' => 'Server enrollment sedang tidak dapat dihubungi. Perubahan belum disimpan.',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $enrollment
     * @param  array<int, array<string, mixed>>  $evidence
     * @return array{success: bool, unauthorized: bool, message: string}
     */
    private function updateEnrollmentEvidenceList(int|string $enrollmentId, array $enrollment, array $evidence): array
    {
        $payload = [
            'mata_kuliah_id' => $enrollment['mata_kuliah_id'] ?? null,
            'tahun_akademik_id' => $enrollment['tahun_akademik_id'] ?? null,
            'evidence' => $evidence,
        ];
        foreach (['dosen_id', 'mata_kuliah_angkatan_kelas_id'] as $optionalField) {
            if (array_key_exists($optionalField, $enrollment)) {
                $payload[$optionalField] = $enrollment[$optionalField];
            }
        }

        if (empty($payload['mata_kuliah_id']) || empty($payload['tahun_akademik_id'])) {
            return [
                'success' => false,
                'unauthorized' => false,
                'message' => 'Data enrollment tidak memiliki mata kuliah atau tahun akademik.',
            ];
        }

        try {
            $response = $this->akademikService->updateEnrollmentMataKuliah($enrollmentId, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Tidak dapat terhubung ke API untuk memperbarui bukti pembelajaran.', [
                'enrollment_id' => $enrollmentId,
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'unauthorized' => false,
                'message' => 'Server enrollment sedang tidak dapat dihubungi. Perubahan belum disimpan.',
            ];
        }

        if ($response->status() === 401) {
            return [
                'success' => false,
                'unauthorized' => true,
                'message' => 'Sesi Anda telah kedaluwarsa.',
            ];
        }

        $body = $response->json();
        $successful = $response->successful() && ($body['success'] ?? true);

        return [
            'success' => $successful,
            'unauthorized' => false,
            'message' => $successful
                ? (string) ($body['message'] ?? 'Bukti pembelajaran berhasil diperbarui.')
                : $this->extractErrorMessage($response, 'Bukti pembelajaran gagal diperbarui.'),
        ];
    }

    /**
     * @param  array{success: bool, unauthorized: bool, message: string}  $result
     */
    private function evidenceUpdateRedirect(array $result, string $successTitle, string $successMessage): RedirectResponse
    {
        if ($result['unauthorized']) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        return back()->with('toast', $result['success'] ? [
            'type' => 'success',
            'title' => $successTitle,
            'message' => $successMessage,
        ] : [
            'type' => 'error',
            'title' => 'Gagal Memperbarui Bukti',
            'message' => $result['message'],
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
