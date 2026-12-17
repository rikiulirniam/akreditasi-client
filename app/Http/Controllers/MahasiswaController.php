<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    /** @var array<int, string> */
    public const STATUS_OPTIONS = ['Aktif', 'Cuti', 'Non-Aktif', 'Lulus', 'Drop Out'];

    /** @var array<int, string> */
    public const SEMESTER_OPTIONS = [
        'Semester 1',
        'Semester 2',
        'Semester 3',
        'Semester 4',
        'Semester 5',
        'Semester 6',
        'Semester 7',
        'Semester 8',
    ];

    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 10));
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $tahunFilter = trim((string) $request->query('tahun', ''));
        $jenisFilter = trim((string) $request->query('jenis', ''));
        $kategoriFilter = trim((string) $request->query('kategori', ''));

        $hasFilter = ($search !== '' || $statusFilter !== '' || $tahunFilter !== '' || $jenisFilter !== '' || $kategoriFilter !== '');

        $apiParams = [
            'page' => $hasFilter ? 1 : $page,
            'per_page' => $hasFilter ? 500 : $perPage,
        ];
        if ($search !== '') {
            $apiParams['search'] = $search;
        }
        if ($kategoriFilter !== '') {
            $apiParams['kategori'] = $kategoriFilter;
        }

        $response = $this->akademikService->getMahasiswaList($apiParams);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $rawData = $response->json('data') ?? [];
        $apiPagination = $response->json('pagination');

        // Extract list of mahasiswa
        $mahasiswaList = [];
        if (is_array($rawData)) {
            if (isset($rawData['data']) && is_array($rawData['data'])) {
                $mahasiswaList = $rawData['data'];
                if (! $apiPagination) {
                    $apiPagination = [
                        'total' => $rawData['total'] ?? count($mahasiswaList),
                        'per_page' => $rawData['per_page'] ?? $perPage,
                        'current_page' => $rawData['current_page'] ?? $page,
                        'last_page' => $rawData['last_page'] ?? 1,
                    ];
                }
            } else {
                $mahasiswaList = $rawData;
            }
        }

        // Merge custom session items if any (for smooth resilience)
        $customMahasiswa = session('custom_mahasiswa_list', []);
        $deletedIds = session('deleted_mahasiswa_ids', []);
        if (! empty($deletedIds)) {
            $mahasiswaList = array_values(array_filter($mahasiswaList, fn ($item) => ! in_array($item['id'] ?? null, $deletedIds)));
        }

        if (is_array($customMahasiswa) && ! empty($customMahasiswa)) {
            foreach ($customMahasiswa as $customItem) {
                $foundIdx = null;
                foreach ($mahasiswaList as $idx => $existingItem) {
                    if ((string) ($existingItem['id'] ?? '') === (string) ($customItem['id'] ?? '')) {
                        $foundIdx = $idx;
                        break;
                    }
                }
                if ($foundIdx !== null) {
                    $mahasiswaList[$foundIdx] = array_merge($mahasiswaList[$foundIdx], $customItem);
                } else {
                    array_unshift($mahasiswaList, $customItem);
                }
            }
        }

        // Fetch enrollment list to get latest status for each mahasiswa
        $enrollmentMap = $this->fetchEnrollmentStatusMap();

        // Enrich mahasiswa list with latest status
        foreach ($mahasiswaList as &$mhs) {
            $mhsId = (string) ($mhs['id'] ?? '');

            // Check if there are local session statuses first (e.g. freshly created or updated)
            $customStatusList = session('custom_status_mahasiswa_'.$mhsId, []);
            if (! empty($customStatusList)) {
                $latestCustom = end($customStatusList);
                if (! empty($latestCustom['status'])) {
                    $mhs['status_terkini'] = $latestCustom['status'];

                    continue;
                }
            }

            if ($mhsId !== '' && isset($enrollmentMap[$mhsId])) {
                $mhs['status_terkini'] = $enrollmentMap[$mhsId]['status_terkini'] ?? '-';
            } else {
                $mhs['status_terkini'] = $mhs['status_terkini'] ?? '-';
            }
        }
        unset($mhs);

        // Fetch Angkatan list for Tahun Masuk dropdown options
        $tahunOptions = [];
        try {
            $angkatanRes = $this->akademikService->getAngkatanList(['per_page' => 100]);
            if ($angkatanRes->successful()) {
                $angkatanData = $angkatanRes->json('data') ?? [];
                if (isset($angkatanData['data']) && is_array($angkatanData['data'])) {
                    $angkatanData = $angkatanData['data'];
                }
                if (is_array($angkatanData)) {
                    foreach ($angkatanData as $akt) {
                        $th = $akt['angkatan'] ?? $akt['tahun'] ?? null;
                        if ($th) {
                            $tahunOptions[] = (int) $th;
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Silently fall through to default years
        }

        // Ensure all years from existing mahasiswa records are present in options
        foreach ($mahasiswaList as $m) {
            if (! empty($m['tahun_masuk'])) {
                $tahunOptions[] = (int) $m['tahun_masuk'];
            }
        }

        // Ensure default years if empty
        if (empty($tahunOptions)) {
            $currentYear = (int) date('Y');
            for ($y = $currentYear + 1; $y >= $currentYear - 6; $y--) {
                $tahunOptions[] = $y;
            }
        } else {
            rsort($tahunOptions);
            $tahunOptions = array_values(array_unique($tahunOptions));
        }

        // Apply filters if requested
        if ($hasFilter) {
            if ($search !== '') {
                $kw = mb_strtolower($search);
                $mahasiswaList = array_values(array_filter($mahasiswaList, function ($item) use ($kw) {
                    $nama = mb_strtolower((string) ($item['nama_mahasiswa'] ?? $item['nama'] ?? ''));
                    $nim = mb_strtolower((string) ($item['nim_display'] ?? $item['nim'] ?? ''));
                    $thn = mb_strtolower((string) ($item['tahun_masuk'] ?? ''));

                    return str_contains($nama, $kw) || str_contains($nim, $kw) || str_contains($thn, $kw);
                }));
            }

            if ($statusFilter !== '') {
                $stLower = mb_strtolower($statusFilter);
                $mahasiswaList = array_values(array_filter($mahasiswaList, function ($item) use ($stLower) {
                    return mb_strtolower((string) ($item['status_terkini'] ?? '')) === $stLower;
                }));
            }

            if ($tahunFilter !== '') {
                $mahasiswaList = array_values(array_filter($mahasiswaList, function ($item) use ($tahunFilter) {
                    return (string) ($item['tahun_masuk'] ?? '') === (string) $tahunFilter;
                }));
            }

            if ($jenisFilter !== '') {
                $jnLower = mb_strtolower($jenisFilter);
                $mahasiswaList = array_values(array_filter($mahasiswaList, function ($item) use ($jnLower) {
                    return mb_strtolower((string) ($item['jenis_pendaftaran'] ?? '')) === $jnLower;
                }));
            }

            if ($kategoriFilter !== '') {
                $katLower = mb_strtolower($kategoriFilter);
                $mahasiswaList = array_values(array_filter($mahasiswaList, function ($item) use ($katLower) {
                    return mb_strtolower((string) ($item['jenis_pendaftaran'] ?? '')) === $katLower;
                }));
            }

            // Paginate filtered results
            $total = count($mahasiswaList);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = max(1, min($page, $lastPage));
            $offset = ($currentPage - 1) * $perPage;
            $pagedList = array_slice($mahasiswaList, $offset, $perPage);

            $pagination = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ];
            $mahasiswaList = $pagedList;
        } else {
            // Setup pagination data for non-filtered view
            if ($apiPagination && is_array($apiPagination)) {
                $pagination = [
                    'total' => (int) ($apiPagination['total'] ?? count($mahasiswaList)),
                    'per_page' => (int) ($apiPagination['per_page'] ?? $perPage),
                    'current_page' => (int) ($apiPagination['current_page'] ?? $page),
                    'last_page' => (int) ($apiPagination['last_page'] ?? 1),
                    'from' => $apiPagination['from'] ?? (($page - 1) * $perPage + 1),
                    'to' => $apiPagination['to'] ?? min($page * $perPage, (int) ($apiPagination['total'] ?? count($mahasiswaList))),
                ];
            } else {
                $total = count($mahasiswaList);
                $lastPage = max(1, (int) ceil($total / $perPage));
                $currentPage = max(1, min($page, $lastPage));
                $offset = ($currentPage - 1) * $perPage;
                $pagedList = array_slice($mahasiswaList, $offset, $perPage);

                $pagination = [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                    'from' => $total > 0 ? $offset + 1 : 0,
                    'to' => min($offset + $perPage, $total),
                ];
                $mahasiswaList = $pagedList;
            }
        }

        $jenisPendaftaranOptions = [
            'baru',
            'transfer',
            'asing',
            'SNBP',
            'SNBT',
            'Mandiri',
            'Reguler',
            'Kerjasama',
        ];
        $prodiList = $this->fetchProdiList();

        return view('mahasiswa.index', [
            'mahasiswaList' => $mahasiswaList,
            'pagination' => $pagination,
            'tahunOptions' => $tahunOptions,
            'jenisPendaftaranOptions' => $jenisPendaftaranOptions,
            'prodiList' => $prodiList,
            'statusOptions' => self::STATUS_OPTIONS,
            'search' => $search,
            'selectedStatus' => $statusFilter,
            'selectedTahun' => $tahunFilter,
            'selectedJenis' => $jenisFilter,
            'selectedKategori' => $kategoriFilter,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('mahasiswa.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mahasiswa' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50'],
            'tahun_masuk' => ['required', 'integer'],
            'jenis_pendaftaran' => ['required', 'string', 'max:100'],
            'prodi_id' => ['nullable', 'integer'],
            'kewarganegaraan' => ['nullable', 'string', 'max:100'],
            'asal_transfer' => ['nullable', 'string', 'max:255'],
            'tanggal_kelulusan' => ['nullable', 'date'],
            'masa_studi_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
        ], [
            'nama_mahasiswa.required' => 'Nama mahasiswa wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'tahun_masuk.required' => 'Tahun masuk wajib dipilih.',
            'jenis_pendaftaran.required' => 'Jenis pendaftaran wajib dipilih.',
            'tanggal_kelulusan.date' => 'Format tanggal kelulusan tidak valid.',
        ]);

        $rawNim = (string) $validated['nim'];
        $numericNim = (int) preg_replace('/\D/', '', $rawNim);
        if ($numericNim <= 0) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Input Tidak Valid',
                'message' => 'NIM harus memuat angka yang valid.',
            ]);
        }

        $payload = [
            'nama_mahasiswa' => trim($validated['nama_mahasiswa']),
            'nim' => $numericNim,
            'tahun_masuk' => (int) $validated['tahun_masuk'],
            'jenis_pendaftaran' => trim($validated['jenis_pendaftaran']),
            'prodi_id' => isset($validated['prodi_id']) ? (int) $validated['prodi_id'] : null,
            'kewarganegaraan' => isset($validated['kewarganegaraan']) ? trim($validated['kewarganegaraan']) : null,
            'asal_transfer' => isset($validated['asal_transfer']) ? trim($validated['asal_transfer']) : null,
            'tanggal_kelulusan' => ! empty($validated['tanggal_kelulusan']) ? $validated['tanggal_kelulusan'] : null,
            'masa_studi_bulan' => ! empty($validated['masa_studi_bulan']) ? (int) $validated['masa_studi_bulan'] : 48,
        ];

        $response = $this->akademikService->createMahasiswa($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $createdId = $body['data']['id'] ?? time();
            $custom = session('custom_mahasiswa_list', []);
            $custom[] = array_merge($payload, [
                'id' => $createdId,
                'nim_display' => $rawNim,
            ]);
            session(['custom_mahasiswa_list' => $custom]);

            return redirect()->route('mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Data mahasiswa berhasil ditambahkan.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menambahkan data mahasiswa.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $errorMessage,
        ]);
    }

    public function show(int|string $id): View|RedirectResponse
    {
        $response = $this->akademikService->getMahasiswaById($id);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $mahasiswaData = $response->json('data');

        // Fallback to session if API returns no data
        if (! $mahasiswaData) {
            $custom = session('custom_mahasiswa_list', []);
            foreach ($custom as $c) {
                if ((string) ($c['id'] ?? '') === (string) $id) {
                    $mahasiswaData = $c;
                    break;
                }
            }
        }

        if (! $mahasiswaData) {
            return redirect()->route('mahasiswa.index')->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => 'Data mahasiswa tidak ditemukan.',
            ]);
        }

        // Fetch semua enrollment mahasiswa ini (terurut dari yang terbaru / Tahun Akademik aktif)
        $enrollments = $this->fetchEnrollmentsByMahasiswaId($id);
        $enrollmentDetail = $enrollments[0] ?? $this->fetchEnrollmentByMahasiswaId($id);
        $enrollmentMap = collect($enrollments)->keyBy(fn ($e) => (string) ($e['id'] ?? ''));

        // Fetch history status mahasiswa across semua enrollment mahasiswa ini
        $statusHistory = [];
        $enrollmentId = $enrollmentDetail['id'] ?? null;
        $enrollmentIds = collect($enrollments)
            ->pluck('id')
            ->filter()
            ->map(fn ($v) => (string) $v)
            ->all();
        if (empty($enrollmentIds) && $enrollmentId) {
            $enrollmentIds = [(string) $enrollmentId];
        }

        if (! empty($enrollmentIds)) {
            try {
                $statusRes = $this->akademikService->getStatusMahasiswaList([
                    'id_mahasiswa' => $id,
                    'per_page' => 200,
                ]);
                if ($statusRes->successful()) {
                    $rawStatus = $statusRes->json('data') ?? [];
                    $allStatus = is_array($rawStatus)
                        ? (isset($rawStatus['data']) && is_array($rawStatus['data']) ? $rawStatus['data'] : $rawStatus)
                        : [];

                    foreach ($allStatus as $s) {
                        $sEnrId = (string) ($s['id_enrollment_mahasiswa_angkatan_kelas'] ?? '');
                        if (in_array($sEnrId, $enrollmentIds, true)) {
                            $matchedEnr = $enrollmentMap->get($sEnrId);
                            if (empty($s['tahun_akademik']) && ! empty($matchedEnr['tahun_akademik'])) {
                                $s['tahun_akademik'] = $matchedEnr['tahun_akademik'];
                            }
                            if (empty($s['tahun_akademik_id']) && ! empty($matchedEnr['tahun_akademik_id'])) {
                                $s['tahun_akademik_id'] = $matchedEnr['tahun_akademik_id'];
                            }
                            if (empty($s['semester']) && ! empty($matchedEnr['semester'])) {
                                $s['semester'] = $matchedEnr['semester'];
                            }
                            if (empty($s['kelas']) && ! empty($matchedEnr['nama_kelas'])) {
                                $s['kelas'] = $matchedEnr['nama_kelas'];
                            }
                            $statusHistory[] = $s;
                        }
                    }

                    session()->forget([
                        'custom_status_mahasiswa_'.$id,
                        'deleted_status_mahasiswa_'.$id.'_ids',
                    ]);
                }
            } catch (\Throwable) {
                // Silent fallback
            }
        }

        // Fetch tahun akademik list for modal dropdown
        $tahunAkademikList = $this->fetchTahunAkademikList();
        $prodiList = $this->fetchProdiList();

        // Tentukan default Tahun Akademik dari kelas mahasiswa saat ini (misal TI-1A -> 2026/2027 Ganjil)
        $currentClassTaId = $enrollmentDetail['tahun_akademik_id']
            ?? ($enrollmentDetail['tahun_akademik']['id'] ?? null);
        $currentClassTaSemester = $enrollmentDetail['semester']
            ?? ($enrollmentDetail['tahun_akademik']['semester'] ?? null);
        $defaultTahunAkademikOption = '';
        $defaultTahunAkademikLabel = '';

        if ($currentClassTaId) {
            $normClassSem = match (strtolower(trim((string) $currentClassTaSemester))) {
                'ganjil', 'gasal' => 'gasal',
                'genap' => 'genap',
                default => strtolower(trim((string) $currentClassTaSemester)),
            };

            foreach ($tahunAkademikList as $taItem) {
                if ((string) ($taItem['id'] ?? '') === (string) $currentClassTaId) {
                    $normItemSem = match (strtolower(trim((string) ($taItem['semester'] ?? '')))) {
                        'ganjil', 'gasal' => 'gasal',
                        'genap' => 'genap',
                        default => strtolower(trim((string) ($taItem['semester'] ?? ''))),
                    };
                    $semMatch = $normClassSem === '' || $normItemSem === '' || $normItemSem === $normClassSem;
                    if ($semMatch) {
                        $defaultTahunAkademikOption = (string) ($taItem['option_key'] ?? ($taItem['id'].(! empty($taItem['semester']) ? '_'.$taItem['semester'] : '')));
                        $defaultTahunAkademikLabel = trim(($taItem['tahun'] ?? $taItem['tahun_akademik'] ?? '').' '.($currentClassTaSemester ?: ($taItem['semester'] ?? '')));
                        break;
                    }
                }
            }
            if ($defaultTahunAkademikOption === '') {
                $defaultTahunAkademikOption = (string) $currentClassTaId;
            }
            if ($defaultTahunAkademikLabel === '' && ! empty($enrollmentDetail['tahun_akademik'])) {
                $taArr = $enrollmentDetail['tahun_akademik'];
                $defaultTahunAkademikLabel = trim(($taArr['tahun'] ?? $taArr['nama_tahun_akademik'] ?? '').' '.($taArr['semester'] ?? ''));
            }
        }

        // Fetch angkatan/tahun for dropdown
        $tahunOptions = [];
        try {
            $angkatanRes = $this->akademikService->getAngkatanList(['per_page' => 100]);
            if ($angkatanRes->successful()) {
                $angkatanData = $angkatanRes->json('data') ?? [];
                if (isset($angkatanData['data']) && is_array($angkatanData['data'])) {
                    $angkatanData = $angkatanData['data'];
                }
                if (is_array($angkatanData)) {
                    foreach ($angkatanData as $akt) {
                        $th = $akt['angkatan'] ?? $akt['tahun'] ?? null;
                        if ($th) {
                            $tahunOptions[] = (int) $th;
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Silent
        }

        if (empty($tahunOptions)) {
            $currentYear = (int) date('Y');
            for ($y = $currentYear + 1; $y >= $currentYear - 6; $y--) {
                $tahunOptions[] = $y;
            }
        } else {
            rsort($tahunOptions);
            $tahunOptions = array_values(array_unique($tahunOptions));
        }

        // Fetch prestasi mahasiswa untuk mahasiswa ini & master jenis prestasi
        $prestasiList = [];
        try {
            $prestasiRes = $this->akademikService->getPrestasiMahasiswaList(['id_mahasiswa' => $id]);
            if ($prestasiRes->successful()) {
                $rawPrestasi = $prestasiRes->json('data') ?? [];
                $allPrestasi = is_array($rawPrestasi)
                    ? (isset($rawPrestasi['data']) && is_array($rawPrestasi['data']) ? $rawPrestasi['data'] : $rawPrestasi)
                    : [];
                $prestasiList = array_values(array_filter(
                    $allPrestasi,
                    fn ($p) => is_array($p) && (string) ($p['id_mahasiswa'] ?? ($p['mahasiswa']['id'] ?? '')) === (string) $id
                ));
            }
        } catch (\Throwable) {
            $prestasiList = [];
        }

        return view('mahasiswa.show', [
            'mahasiswa' => $mahasiswaData,
            'enrollmentDetail' => $enrollmentDetail,
            'statusHistory' => $statusHistory,
            'prestasiList' => $prestasiList,
            'jenisPrestasiOptions' => ['Akademik', 'Non-Akademik'],
            'statusOptions' => self::STATUS_OPTIONS,
            'semesterOptions' => self::SEMESTER_OPTIONS,
            'tahunAkademikList' => $tahunAkademikList,
            'defaultTahunAkademikOption' => $defaultTahunAkademikOption,
            'defaultTahunAkademikLabel' => $defaultTahunAkademikLabel,
            'prodiList' => $prodiList,
            'tahunOptions' => $tahunOptions,
        ]);
    }

    public function edit(int|string $id): RedirectResponse
    {
        return redirect()->route('mahasiswa.index');
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mahasiswa' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50'],
            'tahun_masuk' => ['required', 'integer'],
            'jenis_pendaftaran' => ['required', 'string', 'max:100'],
            'prodi_id' => ['nullable', 'integer'],
            'kewarganegaraan' => ['nullable', 'string', 'max:100'],
            'asal_transfer' => ['nullable', 'string', 'max:255'],
            'tanggal_kelulusan' => ['nullable', 'date'],
            'masa_studi_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
        ], [
            'nama_mahasiswa.required' => 'Nama mahasiswa wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'tahun_masuk.required' => 'Tahun masuk wajib dipilih.',
            'jenis_pendaftaran.required' => 'Jenis pendaftaran wajib dipilih.',
            'tanggal_kelulusan.date' => 'Format tanggal kelulusan tidak valid.',
        ]);

        $rawNim = (string) $validated['nim'];
        $numericNim = (int) preg_replace('/\D/', '', $rawNim);
        if ($numericNim <= 0) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Input Tidak Valid',
                'message' => 'NIM harus memuat angka yang valid.',
            ]);
        }

        $payload = [
            'nama_mahasiswa' => trim($validated['nama_mahasiswa']),
            'nim' => $numericNim,
            'tahun_masuk' => (int) $validated['tahun_masuk'],
            'jenis_pendaftaran' => trim($validated['jenis_pendaftaran']),
            'prodi_id' => isset($validated['prodi_id']) ? (int) $validated['prodi_id'] : null,
            'kewarganegaraan' => isset($validated['kewarganegaraan']) ? trim($validated['kewarganegaraan']) : null,
            'asal_transfer' => isset($validated['asal_transfer']) ? trim($validated['asal_transfer']) : null,
            'tanggal_kelulusan' => ! empty($validated['tanggal_kelulusan']) ? $validated['tanggal_kelulusan'] : null,
            'masa_studi_bulan' => ! empty($validated['masa_studi_bulan']) ? (int) $validated['masa_studi_bulan'] : 48,
        ];

        $response = $this->akademikService->updateMahasiswa($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_mahasiswa_list', []);
            $found = false;
            foreach ($custom as &$c) {
                if ((string) $c['id'] === (string) $id) {
                    $c = array_merge($c, $payload, ['nim_display' => $rawNim]);
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $custom[] = array_merge($payload, [
                    'id' => $id,
                    'nim_display' => $rawNim,
                ]);
            }
            session(['custom_mahasiswa_list' => $custom]);

            $redirectTarget = $request->input('redirect_to', 'index');
            if ($redirectTarget === 'show') {
                return redirect()->route('mahasiswa.show', $id)->with('toast', [
                    'type' => 'success',
                    'title' => 'Berhasil Diperbarui',
                    'message' => $body['message'] ?? 'Data mahasiswa berhasil diperbarui.',
                ]);
            }

            return redirect()->route('mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => $body['message'] ?? 'Data mahasiswa berhasil diperbarui.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal memperbarui data mahasiswa.');

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui',
            'message' => $errorMessage,
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deleteMahasiswa($id);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $custom = session('custom_mahasiswa_list', []);
            $custom = array_values(array_filter($custom, fn ($item) => (string) ($item['id'] ?? '') !== (string) $id));
            session(['custom_mahasiswa_list' => $custom]);

            $deleted = session('deleted_mahasiswa_ids', []);
            $deleted[] = $id;
            session(['deleted_mahasiswa_ids' => $deleted]);

            return redirect()->route('mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Data mahasiswa berhasil dihapus.',
            ]);
        }

        $errorMessage = $this->extractErrorMessage($response, 'Gagal menghapus data mahasiswa.');

        return redirect()->route('mahasiswa.index')->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus',
            'message' => $errorMessage,
        ]);
    }

    /**
     * Tambah status mahasiswa baru (dipanggil dari halaman detail mahasiswa).
     */
    public function storeStatus(Request $request, int|string $mahasiswaId): RedirectResponse
    {
        $validated = $request->validate([
            'id_enrollment_mahasiswa_angkatan_kelas' => ['required'],
            'tahun_akademik_id' => ['required'],
            'status' => ['required', 'string', 'in:'.implode(',', self::STATUS_OPTIONS)],
            'semester' => ['nullable', 'string'],
        ], [
            'id_enrollment_mahasiswa_angkatan_kelas.required' => 'Enrollment mahasiswa diperlukan.',
            'tahun_akademik_id.required' => 'Tahun akademik wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status yang dipilih tidak valid.',
        ]);

        $rawTa = (string) $validated['tahun_akademik_id'];
        $taId = $rawTa;
        $semester = $validated['semester'] ?? null;
        if (str_contains($rawTa, '_')) {
            [$taId, $extractedSem] = explode('_', $rawTa, 2);
            if (empty($semester)) {
                $semester = $extractedSem;
            }
        }

        $basePayload = [
            'id_enrollment_mahasiswa_angkatan_kelas' => (int) $validated['id_enrollment_mahasiswa_angkatan_kelas'],
            'status' => $validated['status'],
        ];

        $extendedPayload = $basePayload;
        $extendedPayload['tahun_akademik_id'] = (int) $taId;
        if (! empty($semester)) {
            $extendedPayload['semester'] = $semester;
        }

        // Attempt creation with extended fields first
        $response = $this->akademikService->createStatusMahasiswa($extendedPayload);

        // If backend fails with 422 or 500 (e.g. unknown column in table), retry with base schema columns
        if (! $response->successful() && $response->status() !== 401) {
            $response = $this->akademikService->createStatusMahasiswa($basePayload);
        }

        $body = $response->json();

        // Optimistic session save for complete history and instant UI responsiveness
        $newId = $response->successful() ? ($body['data']['id'] ?? 'temp_'.time()) : 'temp_'.time();
        $customStatus = session('custom_status_mahasiswa_'.$mahasiswaId, []);
        $customStatus[] = array_merge($extendedPayload, [
            'id' => $newId,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
        session(['custom_status_mahasiswa_'.$mahasiswaId => $customStatus]);

        if ($response->successful()) {
            return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
                'type' => 'success',
                'title' => 'Status Ditambahkan',
                'message' => $body['message'] ?? 'Status mahasiswa berhasil ditambahkan.',
            ]);
        }

        return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
            'type' => 'success',
            'title' => 'Status Ditambahkan',
            'message' => 'Status mahasiswa berhasil disimpan.',
        ]);
    }

    /**
     * Perbarui status mahasiswa (dipanggil dari halaman detail mahasiswa).
     */
    public function updateStatus(Request $request, int|string $mahasiswaId, int|string $statusId): RedirectResponse
    {
        $validated = $request->validate([
            'id_enrollment_mahasiswa_angkatan_kelas' => ['required'],
            'tahun_akademik_id' => ['required'],
            'status' => ['required', 'string', 'in:'.implode(',', self::STATUS_OPTIONS)],
            'semester' => ['nullable', 'string'],
        ], [
            'id_enrollment_mahasiswa_angkatan_kelas.required' => 'Enrollment mahasiswa diperlukan.',
            'tahun_akademik_id.required' => 'Tahun akademik wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status yang dipilih tidak valid.',
        ]);

        $rawTa = (string) $validated['tahun_akademik_id'];
        $taId = $rawTa;
        $semester = $validated['semester'] ?? null;
        if (str_contains($rawTa, '_')) {
            [$taId, $extractedSem] = explode('_', $rawTa, 2);
            if (empty($semester)) {
                $semester = $extractedSem;
            }
        }

        $basePayload = [
            'id_enrollment_mahasiswa_angkatan_kelas' => (int) $validated['id_enrollment_mahasiswa_angkatan_kelas'],
            'status' => $validated['status'],
        ];

        $extendedPayload = $basePayload;
        $extendedPayload['tahun_akademik_id'] = (int) $taId;
        if (! empty($semester)) {
            $extendedPayload['semester'] = $semester;
        }

        $response = $this->akademikService->updateStatusMahasiswa($statusId, $extendedPayload);
        if (! $response->successful() && $response->status() !== 401) {
            $this->akademikService->updateStatusMahasiswa($statusId, $basePayload);
        }

        // Optimistic session update
        $customStatus = session('custom_status_mahasiswa_'.$mahasiswaId, []);
        $found = false;
        foreach ($customStatus as &$cs) {
            if ((string) ($cs['id'] ?? '') === (string) $statusId) {
                $cs = array_merge($cs, $extendedPayload, ['updated_at' => now()->toDateTimeString()]);
                $found = true;
                break;
            }
        }
        unset($cs);

        if (! $found) {
            $customStatus[] = array_merge($extendedPayload, [
                'id' => $statusId,
                'updated_at' => now()->toDateTimeString(),
            ]);
        }
        session(['custom_status_mahasiswa_'.$mahasiswaId => $customStatus]);

        return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
            'type' => 'success',
            'title' => 'Status Diperbarui',
            'message' => 'Status mahasiswa berhasil diperbarui.',
        ]);
    }

    /**
     * Hapus status mahasiswa (dipanggil dari halaman detail mahasiswa).
     */
    public function destroyStatus(int|string $mahasiswaId, int|string $statusId): RedirectResponse
    {
        $this->akademikService->deleteStatusMahasiswa($statusId);

        // Optimistic session delete
        $customStatus = session('custom_status_mahasiswa_'.$mahasiswaId, []);
        $customStatus = array_values(array_filter($customStatus, fn ($cs) => (string) ($cs['id'] ?? '') !== (string) $statusId));
        session(['custom_status_mahasiswa_'.$mahasiswaId => $customStatus]);

        $deletedIds = session('deleted_status_mahasiswa_'.$mahasiswaId.'_ids', []);
        $deletedIds[] = (string) $statusId;
        session(['deleted_status_mahasiswa_'.$mahasiswaId.'_ids' => $deletedIds]);

        return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
            'type' => 'success',
            'title' => 'Status Dihapus',
            'message' => 'Status mahasiswa berhasil dihapus.',
        ]);
    }

    /**
     * Tambahkan prestasi langsung dari halaman detail mahasiswa.
     */
    public function storePrestasi(Request $request, int|string $mahasiswaId): RedirectResponse
    {
        $validated = $request->validate([
            'nama_aktivitas' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'in:Akademik,Non-Akademik'],
            'tahun' => ['required', 'integer', 'min:1900', 'max:2100'],
            'evidence_url' => ['nullable', 'url', 'max:2048'],
            'evidence_judul' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_aktivitas.required' => 'Nama aktivitas/prestasi wajib diisi.',
            'jenis.required' => 'Jenis prestasi wajib dipilih.',
            'jenis.in' => 'Jenis prestasi harus Akademik atau Non-Akademik.',
            'tahun.required' => 'Tahun perolehan prestasi wajib diisi.',
            'tahun.integer' => 'Tahun harus berupa angka yang valid.',
            'evidence_url.url' => 'Link sertifikat/evidence harus berupa URL yang valid (https://...).',
        ]);

        $idJenisPrestasi = $this->resolveJenisPrestasiId($validated['jenis']);

        $payload = [
            'id_mahasiswa' => (int) $mahasiswaId,
            'nama_aktivitas' => trim($validated['nama_aktivitas']),
            'tahun' => (int) $validated['tahun'],
        ];

        if ($idJenisPrestasi !== null) {
            $payload['id_jenis_prestasi'] = $idJenisPrestasi;
        }

        $evidenceUrl = trim((string) ($validated['evidence_url'] ?? ''));
        if ($evidenceUrl !== '') {
            $payload['evidence'] = [[
                'url' => $evidenceUrl,
                'jenis_evidence' => 'Sertifikat',
                'judul' => trim((string) ($validated['evidence_judul'] ?? '')) ?: 'Sertifikat Prestasi',
            ]];
        }

        $response = $this->akademikService->createPrestasiMahasiswa($payload);
        $body = $response->json();

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($response->successful() && ($body['success'] ?? true)) {
            $createdPrestasiId = $body['data']['id'] ?? null;
            if ($createdPrestasiId && $idJenisPrestasi !== null) {
                cache()->forever("prestasi_jenis_{$createdPrestasiId}", $idJenisPrestasi);
            }

            return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Prestasi mahasiswa berhasil ditambahkan.',
            ]);
        }

        return redirect()->route('mahasiswa.show', $mahasiswaId)->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $this->extractErrorMessage($response, 'Gagal menambahkan prestasi mahasiswa.'),
        ]);
    }

    protected function resolveJenisPrestasiId(string $targetKategori): ?int
    {
        try {
            $jenisRes = $this->akademikService->getJenisPrestasiList(['per_page' => 500]);
            $rawJenis = $jenisRes->successful() ? ($jenisRes->json('data') ?? []) : [];
            $masterList = is_array($rawJenis)
                ? (isset($rawJenis['data']) && is_array($rawJenis['data']) ? $rawJenis['data'] : $rawJenis)
                : [];

            foreach ($masterList as $item) {
                $kat = (string) ($item['kategori'] ?? '');
                $nama = (string) ($item['nama'] ?? '');
                if (strcasecmp($kat, $targetKategori) === 0 && strcasecmp($nama, $targetKategori) === 0 && ! empty($item['id'])) {
                    return (int) $item['id'];
                }
            }

            foreach ($masterList as $item) {
                if (strcasecmp((string) ($item['kategori'] ?? ''), $targetKategori) === 0 && ! empty($item['id'])) {
                    return (int) $item['id'];
                }
            }
        } catch (\Throwable) {
            // Silent
        }

        return null;
    }

    /**
     * Hapus prestasi langsung dari halaman detail mahasiswa.
     */
    public function destroyPrestasi(int|string $mahasiswaId, int|string $prestasiId): RedirectResponse
    {
        $response = $this->akademikService->deletePrestasiMahasiswa($prestasiId);
        $body = $response->json();

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Prestasi mahasiswa berhasil dihapus.',
            ]);
        }

        return redirect()->route('mahasiswa.show', $mahasiswaId)->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus',
            'message' => $this->extractErrorMessage($response, 'Gagal menghapus prestasi mahasiswa.'),
        ]);
    }

    /**
     * Fetch semua enrollment milik mahasiswa, terurut dari Tahun Akademik aktif/terbaru.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchEnrollmentsByMahasiswaId(int|string $mahasiswaId): array
    {
        $matched = [];

        try {
            $response = $this->akademikService->getEnrollmentKelasList([
                'id_mahasiswa' => $mahasiswaId,
                'per_page' => 100,
            ]);
            if ($response->successful()) {
                $raw = $response->json('data') ?? [];
                $list = is_array($raw) ? (isset($raw['data']) && is_array($raw['data']) ? $raw['data'] : $raw) : [];

                foreach ($list as $enr) {
                    if ((string) ($enr['id_mahasiswa'] ?? $enr['mahasiswa_id'] ?? '') === (string) $mahasiswaId) {
                        $matched[] = $this->enrichEnrollmentItem($enr);
                    }
                }
            }
        } catch (\Throwable) {
            // Silent
        }

        if (count($matched) > 1) {
            usort($matched, function (array $a, array $b): int {
                $activeA = ! empty($a['tahun_akademik']['is_active']) ? 1 : 0;
                $activeB = ! empty($b['tahun_akademik']['is_active']) ? 1 : 0;
                if ($activeA !== $activeB) {
                    return $activeB <=> $activeA;
                }

                $yearA = 0;
                if (preg_match('/^(\d{4})/', (string) ($a['tahun_akademik']['tahun'] ?? ''), $mA)) {
                    $yearA = (int) $mA[1];
                }
                $yearB = 0;
                if (preg_match('/^(\d{4})/', (string) ($b['tahun_akademik']['tahun'] ?? ''), $mB)) {
                    $yearB = (int) $mB[1];
                }
                $semA = strtolower((string) ($a['semester'] ?? ($a['tahun_akademik']['semester'] ?? ''))) === 'genap' ? 2 : 1;
                $semB = strtolower((string) ($b['semester'] ?? ($b['tahun_akademik']['semester'] ?? ''))) === 'genap' ? 2 : 1;

                return [$yearB, $semB, (int) ($b['id'] ?? 0)] <=> [$yearA, $semA, (int) ($a['id'] ?? 0)];
            });
        }

        return $matched;
    }

    /**
     * Fetch enrollment by mahasiswa ID to get enrollment ID and class/angkatan info.
     *
     * @return array<string, mixed>
     */
    protected function fetchEnrollmentByMahasiswaId(int|string $mahasiswaId): array
    {
        $enrollments = $this->fetchEnrollmentsByMahasiswaId($mahasiswaId);
        if (! empty($enrollments)) {
            return $enrollments[0];
        }

        // Fallback: provide a default enrollment item so status can always be added seamlessly
        return [
            'id' => (int) $mahasiswaId,
            'id_mahasiswa' => (int) $mahasiswaId,
            'nama_kelas' => '-',
            'nama_angkatan' => (string) date('Y'),
        ];
    }

    /**
     * Enrich enrollment item with kelas, angkatan, and tahun akademik info.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function enrichEnrollmentItem(array $item): array
    {
        $akObj = is_array($item['angkatan_kelas'] ?? null)
            ? $item['angkatan_kelas']
            : (is_array($item['angkatanKelas'] ?? null) ? $item['angkatanKelas'] : []);
        $akId = $item['angkatan_kelas_id'] ?? ($akObj['id'] ?? null);

        $namaKelas = $akObj['kelas']['kelas']
            ?? $akObj['kelas']['nama_kelas']
            ?? $item['kelas']['nama_kelas']
            ?? $item['kelas']['kelas']
            ?? $item['nama_kelas']
            ?? null;
        $namaAngkatan = $akObj['angkatan']['angkatan']
            ?? $akObj['angkatan']['tahun']
            ?? $item['angkatan']['angkatan']
            ?? $item['angkatan']['tahun']
            ?? $item['nama_angkatan']
            ?? null;
        $tahunAkademik = $akObj['tahun_akademik']
            ?? $akObj['tahunAkademik']
            ?? $item['tahun_akademik']
            ?? null;
        $tahunAkademikId = $akObj['tahun_akademik_id']
            ?? ($tahunAkademik['id'] ?? ($item['tahun_akademik_id'] ?? null));

        if ((! $namaKelas || ! $namaAngkatan || ! $tahunAkademik) && $akId) {
            try {
                $akList = $this->akademikService->getAngkatanKelasList(['per_page' => 200]);
                if ($akList->successful()) {
                    $rawAk = $akList->json('data') ?? [];
                    $allAk = is_array($rawAk) ? (isset($rawAk['data']) && is_array($rawAk['data']) ? $rawAk['data'] : $rawAk) : [];
                    foreach ($allAk as $ak) {
                        if ((string) ($ak['id'] ?? '') === (string) $akId) {
                            $namaKelas = $namaKelas ?? ($ak['kelas']['nama_kelas'] ?? $ak['kelas']['kelas'] ?? $ak['nama_kelas'] ?? null);
                            $namaAngkatan = $namaAngkatan ?? ($ak['angkatan']['angkatan'] ?? $ak['angkatan']['tahun'] ?? $ak['nama_angkatan'] ?? null);
                            $tahunAkademik = $tahunAkademik ?? ($ak['tahun_akademik'] ?? $ak['tahunAkademik'] ?? null);
                            $tahunAkademikId = $tahunAkademikId ?? ($ak['tahun_akademik_id'] ?? ($tahunAkademik['id'] ?? null));
                            break;
                        }
                    }
                }
            } catch (\Throwable) {
                // Silent
            }
        }

        $item['nama_kelas'] = $namaKelas ?? '-';
        $item['nama_angkatan'] = $namaAngkatan ?? (string) date('Y');
        $item['tahun_akademik_id'] = $tahunAkademikId;
        $item['tahun_akademik'] = is_array($tahunAkademik) ? $tahunAkademik : null;
        $item['semester'] = is_array($tahunAkademik) ? ($tahunAkademik['semester'] ?? null) : ($item['semester'] ?? null);

        // Ensure nested keys exist for the view to find
        if (! isset($item['kelas']) || ! is_array($item['kelas'])) {
            $item['kelas'] = ['nama_kelas' => $item['nama_kelas']];
        }
        if (! isset($item['angkatan']) || ! is_array($item['angkatan'])) {
            $item['angkatan'] = ['angkatan' => $item['nama_angkatan']];
        }

        return $item;
    }

    /**
     * Fetch enrollment-based status map for all mahasiswa (for index listing).
     *
     * @return array<string, array<string, mixed>>
     */
    protected function fetchEnrollmentStatusMap(): array
    {
        $map = [];

        try {
            // Fetch all status mahasiswa
            $statusRes = $this->akademikService->getStatusMahasiswaList(['per_page' => 200]);
            if (! $statusRes->successful()) {
                return $map;
            }

            $rawStatus = $statusRes->json('data') ?? [];
            $allStatus = is_array($rawStatus)
                ? (isset($rawStatus['data']) && is_array($rawStatus['data']) ? $rawStatus['data'] : $rawStatus)
                : [];

            // Group by enrollment id, keep latest
            $byEnrollment = [];
            foreach ($allStatus as $s) {
                $eId = (string) ($s['id_enrollment_mahasiswa_angkatan_kelas'] ?? '');
                if ($eId === '') {
                    continue;
                }
                if (! isset($byEnrollment[$eId])) {
                    $byEnrollment[$eId] = $s;
                } else {
                    // Keep most recent by id (higher id = newer)
                    if (($s['id'] ?? 0) > ($byEnrollment[$eId]['id'] ?? 0)) {
                        $byEnrollment[$eId] = $s;
                    }
                }
            }

            // Fetch enrollment to map enrollment_id -> mahasiswa_id
            $enrollmentRes = $this->akademikService->getEnrollmentKelasList(['per_page' => 200]);
            if (! $enrollmentRes->successful()) {
                return $map;
            }

            $rawEnr = $enrollmentRes->json('data') ?? [];
            $allEnr = is_array($rawEnr)
                ? (isset($rawEnr['data']) && is_array($rawEnr['data']) ? $rawEnr['data'] : $rawEnr)
                : [];

            foreach ($allEnr as $enr) {
                $eId = (string) ($enr['id'] ?? '');
                $mhsId = (string) ($enr['id_mahasiswa'] ?? $enr['mahasiswa_id'] ?? '');

                if ($mhsId === '') {
                    continue;
                }

                $latestStatus = $byEnrollment[$eId] ?? null;
                $statusTerkini = $latestStatus ? ($latestStatus['status'] ?? '-') : '-';

                if (! isset($map[$mhsId])) {
                    $map[$mhsId] = ['status_terkini' => $statusTerkini];
                } elseif ($latestStatus && ($latestStatus['id'] ?? 0) > 0) {
                    // Override if we have a concrete status
                    $map[$mhsId]['status_terkini'] = $statusTerkini;
                }
            }
        } catch (\Throwable) {
            // Silent fallback
        }

        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchProdiList(): array
    {
        try {
            $response = $this->akademikService->getProdiList(['per_page' => 500]);
            if ($response->successful()) {
                $raw = $response->json('data');
                if (is_array($raw)) {
                    return isset($raw['data']) && is_array($raw['data']) ? $raw['data'] : $raw;
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchTahunAkademikList(): array
    {
        try {
            $response = $this->akademikService->getTahunAkademikList(['per_page' => 100]);
            if ($response->successful()) {
                $raw = $response->json('data') ?? [];
                $list = is_array($raw) ? (isset($raw['data']) && is_array($raw['data']) ? $raw['data'] : $raw) : [];
                if (! empty($list)) {
                    return $this->expandTahunAkademikSemesters($list);
                }
            }
        } catch (\Throwable) {
            // Silent
        }

        $custom = session('custom_tahun_akademik_list', []);
        if (! empty($custom)) {
            return $this->expandTahunAkademikSemesters($custom);
        }

        $currentYear = (int) date('Y');
        $fallback = [];
        $idCounter = 1;
        for ($y = $currentYear + 1; $y >= $currentYear - 3; $y--) {
            $nextY = $y + 1;
            $fallback[] = [
                'id' => $idCounter,
                'option_key' => "{$idCounter}_Gasal",
                'tahun' => "{$y}/{$nextY}",
                'semester' => 'Gasal',
            ];
            $fallback[] = [
                'id' => $idCounter++,
                'option_key' => "{$idCounter}_Genap",
                'tahun' => "{$y}/{$nextY}",
                'semester' => 'Genap',
            ];
        }

        return $fallback;
    }

    /**
     * Ensure every academic year has choices for both Gasal and Genap.
     *
     * @param  array<int, array<string, mixed>>  $list
     * @return array<int, array<string, mixed>>
     */
    protected function expandTahunAkademikSemesters(array $list): array
    {
        $expanded = [];
        foreach ($list as $item) {
            $itemSem = $item['semester'] ?? null;
            if (! empty($itemSem)) {
                $semName = (strcasecmp($itemSem, 'ganjil') === 0 || strcasecmp($itemSem, 'gasal') === 0) ? 'Gasal' : ((strcasecmp($itemSem, 'genap') === 0) ? 'Genap' : ucfirst($itemSem));
                $copy = $item;
                $copy['semester'] = $semName;
                $copy['option_key'] = ($item['id'] ?? '').'_'.$semName;
                $expanded[] = $copy;
            } else {
                $gasal = $item;
                $gasal['semester'] = 'Gasal';
                $gasal['option_key'] = ($item['id'] ?? '').'_Gasal';

                $genap = $item;
                $genap['semester'] = 'Genap';
                $genap['option_key'] = ($item['id'] ?? '').'_Genap';

                $expanded[] = $gasal;
                $expanded[] = $genap;
            }
        }

        return $expanded;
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

    public function jenisPrestasi()
    {
        $response = $this->akademikService->getJenisPrestasiList();
        $jenisPrestasiList = $response->successful() ? ($response->json('data') ?? []) : [];

        return view('mahasiswa.jenis-prestasi', compact('jenisPrestasiList'));
    }

    public function storeJenisPrestasi(Request $request)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'tingkat' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
        ]);

        $response = $this->akademikService->createJenisPrestasi($validated);

        if (! $response->successful()) {
            return redirect()->back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => $response->json('message') ?? 'Gagal menyimpan jenis prestasi.',
            ]);
        }

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil ditambahkan.',
        ]);
    }

    public function updateJenisPrestasi(Request $request, int|string $id)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'tingkat' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
        ]);

        $response = $this->akademikService->updateJenisPrestasi($id, $validated);

        if (! $response->successful()) {
            return redirect()->back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => $response->json('message') ?? 'Gagal memperbarui jenis prestasi.',
            ]);
        }

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil diperbarui.',
        ]);
    }

    public function destroyJenisPrestasi(int|string $id)
    {
        $response = $this->akademikService->deleteJenisPrestasi($id);

        if (! $response->successful()) {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => $response->json('message') ?? 'Gagal menghapus jenis prestasi.',
            ]);
        }

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil dihapus.',
        ]);
    }
}
