<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KurikulumController extends Controller
{
    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $response = $this->akademikService->getKurikulumList();

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $apiData = $response->json('data') ?? [];
        $kurikulumList = [];

        if (is_array($apiData) && ! empty($apiData)) {
            foreach ($apiData as $item) {
                $kurikulumList[] = $this->normalizeKurikulum($item);
            }
        }

        // Bersihkan cache session lokal lama (temp_*) agar tabel selalu sinkron dengan database API
        if ($response->successful()) {
            session()->forget(['custom_kurikulum_list', 'deleted_kurikulum_ids']);
        }

        // Fetch prodi list for filter dropdown
        $prodiResponse = $this->akademikService->getProdiList();
        $prodiList = $prodiResponse->json('data') ?? [];

        // Search filter
        $search = trim((string) $request->query('search', ''));
        $prodiFilter = trim((string) $request->query('prodi_id', ''));

        if ($search !== '' || $prodiFilter !== '') {
            $kurikulumList = array_values(array_filter($kurikulumList, function ($k) use ($search, $prodiFilter) {
                $matchSearch = $search === '' ||
                    str_contains(strtolower($k['nama_kurikulum'] ?? ''), strtolower($search)) ||
                    str_contains(strtolower($k['sk_kurikulum'] ?? ''), strtolower($search));

                $matchProdi = $prodiFilter === '' || (string) ($k['id_prodi'] ?? '') === $prodiFilter;

                return $matchSearch && $matchProdi;
            }));
        }

        // Paginate (10 data per halaman)
        $page = (int) $request->query('page', 1);
        $perPage = 10;
        $total = count($kurikulumList);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = max(1, min($page, $lastPage));
        $offset = ($currentPage - 1) * $perPage;
        $pagedList = array_slice($kurikulumList, $offset, $perPage);

        $pagination = [
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];

        return view('kurikulum.index', [
            'kurikulumList' => $pagedList,
            'pagination' => $pagination,
            'prodiList' => is_array($prodiList) ? $prodiList : [],
            'search' => $search,
            'selectedProdi' => $prodiFilter,
        ]);
    }

    public function create(): View
    {
        $prodiResponse = $this->akademikService->getProdiList();
        $prodiList = $prodiResponse->json('data') ?? [];

        return view('kurikulum.create', [
            'prodiList' => is_array($prodiList) ? $prodiList : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kurikulum' => ['required', 'string', 'max:255'],
            'sk_kurikulum' => ['required', 'string', 'max:100'],
            'tahun_mulai' => ['required', 'integer', 'min:1900', 'max:2100'],
            'berlaku_sampai' => ['required', 'integer', 'min:1900', 'max:2100'],
            'link_dokumen' => ['nullable', 'url', 'max:500'],
            'id_prodi' => ['required'],
            'status' => ['nullable', 'in:Aktif,Arsip'],
            'deskripsi_cpl' => ['nullable', 'string'],
            'kategori_cpl' => ['nullable', 'string', 'max:100'],
        ], [
            'nama_kurikulum.required' => 'Nama Kurikulum wajib diisi.',
            'sk_kurikulum.required' => 'SK Kurikulum wajib diisi.',
            'tahun_mulai.required' => 'Tahun mulai wajib diisi.',
            'tahun_mulai.integer' => 'Tahun mulai harus berupa angka.',
            'tahun_mulai.min' => 'Tahun mulai minimal tahun 1900.',
            'tahun_mulai.max' => 'Tahun mulai maksimal tahun 2100.',
            'berlaku_sampai.required' => 'Tahun berlaku wajib diisi.',
            'berlaku_sampai.integer' => 'Tahun berlaku harus berupa angka.',
            'berlaku_sampai.min' => 'Tahun berlaku minimal tahun 1900.',
            'berlaku_sampai.max' => 'Tahun berlaku maksimal tahun 2100.',
            'link_dokumen.url' => 'Link dokumen harus berupa URL yang valid (contoh: https://...).',
            'id_prodi.required' => 'Program Studi wajib dipilih.',
        ]);

        $tahunMulai = (int) $validated['tahun_mulai'];
        $berlakuTahun = (int) $validated['berlaku_sampai'];
        $linkDokumen = trim($validated['link_dokumen'] ?? '');

        $payload = [
            'nama_kurikulum' => trim($validated['nama_kurikulum']),
            'sk_kurikulum' => trim($validated['sk_kurikulum']),
            'tahun_mulai' => $tahunMulai,
            'berlaku_sampai' => $berlakuTahun,
            'status' => $validated['status'] ?? 'Aktif',
            'link_dokumen' => $linkDokumen !== '' ? $linkDokumen : null,
            'dokumen_url' => $linkDokumen !== '' ? $linkDokumen : null,
            'id_prodi' => (int) $validated['id_prodi'],
        ];

        $response = $this->akademikService->createKurikulum($payload);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $deskripsiCpl = trim($validated['deskripsi_cpl'] ?? '');
        $kategoriCpl = trim($validated['kategori_cpl'] ?? '');

        if (! $response->successful()) {
            $message = $this->extractErrorMessage($response, 'Gagal menambahkan data Kurikulum ke server.');

            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Menambahkan',
                'message' => $message,
            ]);
        }

        $newId = $response->json('data.id');

        // Handle CPL if provided
        if ($newId && (! empty($deskripsiCpl) || ! empty($kategoriCpl))) {
            $this->akademikService->createCpl([
                'kurikulum_id' => $newId,
                'deskripsi' => $deskripsiCpl,
                'kategori' => $kategoriCpl,
            ]);
        }

        session()->forget(['custom_kurikulum_list', 'deleted_kurikulum_ids']);

        if ($newId) {
            return redirect()->route('kurikulum.show', $newId)->with('toast', [
                'type' => 'success',
                'title' => 'Kurikulum Berhasil Ditambahkan',
                'message' => 'Silakan buat struktur semester dan tambahkan mata kuliah untuk kurikulum ini.',
            ]);
        }

        return redirect()->route('kurikulum.index')->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Ditambahkan',
            'message' => $response->json('message') ?? 'Data Kurikulum berhasil ditambahkan.',
        ]);
    }

    public function show(int|string $id): View|RedirectResponse
    {
        $response = $this->akademikService->getKurikulumById($id);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $kurikulum = $response->json('data');

        if (! $kurikulum) {
            // Try session fallback
            $customList = session('custom_kurikulum_list', []);
            foreach ($customList as $k) {
                if ((string) ($k['id'] ?? '') === (string) $id) {
                    $kurikulum = $k;
                    break;
                }
            }
        }

        if (! $kurikulum) {
            return redirect()->route('kurikulum.index')->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => 'Data kurikulum tidak ditemukan.',
            ]);
        }

        $kurikulum = $this->normalizeKurikulum($kurikulum);

        // Fetch CPL data for this kurikulum
        $cplResponse = $this->akademikService->getCplList(['kurikulum_id' => $id]);
        $cplList = $cplResponse->successful() ? ($cplResponse->json('data') ?? []) : [];

        // Fetch semester kurikulum list for this kurikulum
        $semesterList = [];
        try {
            $semesterResponse = $this->akademikService->getSemesterKurikulumList($id);
            if ($semesterResponse->successful()) {
                $rawSem = $semesterResponse->json('data') ?? [];
                $semesterList = isset($rawSem['data']) && is_array($rawSem['data'])
                    ? $rawSem['data']
                    : (is_array($rawSem) ? $rawSem : []);
            }
        } catch (\Throwable) {
            $semesterList = [];
        }

        // Fetch mata kuliah for this kurikulum using dedicated endpoint
        $mataKuliahResponse = $this->akademikService->getMataKuliahByKurikulumId($id);
        if (! $mataKuliahResponse->successful()) {
            $mataKuliahResponse = $this->akademikService->getMataKuliahList(['kurikulum_id' => $id]);
        }

        $rawDataMk = $mataKuliahResponse->json('data') ?? [];
        $mataKuliahList = isset($rawDataMk['data']) && is_array($rawDataMk['data']) ? $rawDataMk['data'] : (is_array($rawDataMk) ? $rawDataMk : []);

        // Filter by id_kurikulum if data came from generic list containing mixed kurikulum
        $curriculumMataKuliah = array_filter($mataKuliahList, function ($mk) use ($id) {
            return ! isset($mk['id_kurikulum']) || (string) $mk['id_kurikulum'] === (string) $id;
        });

        if (! empty($curriculumMataKuliah)) {
            $mataKuliahList = array_values($curriculumMataKuliah);
        }

        if (! empty($mataKuliahList)) {
            // Normalisasi data mata kuliah dari API (mendukung field kode_mata_kuliah dari API Akademik)
            $mataKuliahList = array_map(function ($mk) use ($kurikulum) {
                $cplItem = $mk['cpl'][0] ?? null;
                $kategori = $mk['kategori_cpl'] ?? ($cplItem['kategori'] ?? ($kurikulum['cpl_kategori'] ?? 'Kategori CPL'));
                $deskripsi = $mk['deskripsi_cpl'] ?? ($cplItem['deskripsi'] ?? ($kurikulum['cpl_deskripsi'] ?? 'Isian Deskripsi CPL'));

                return [
                    'id' => $mk['id'] ?? null,
                    'kode_mk' => $mk['kode_mata_kuliah'] ?? $mk['kode_mk'] ?? $mk['kode'] ?? '-',
                    'nama_mk' => $mk['nama_mata_kuliah'] ?? $mk['nama_mk'] ?? $mk['nama'] ?? '-',
                    'sks' => $mk['sks'] ?? 3,
                    'semester' => $mk['semester'] ?? ($mk['semester_kurikulum']['nomor_semester'] ?? null),
                    'semester_kurikulum_id' => $mk['semester_kurikulum_id'] ?? null,
                    'jenis' => $mk['jenis'] ?? 'Wajib',
                    'kategori_cpl' => ! empty($kategori) ? $kategori : 'Kategori CPL',
                    'deskripsi_cpl' => ! empty($deskripsi) ? $deskripsi : 'Isian Deskripsi CPL',
                ];
            }, $mataKuliahList);
        }

        // Apply session custom mata kuliah CPL overrides
        $customMkCpl = session('custom_mata_kuliah_cpl', [])[$id] ?? [];
        foreach ($mataKuliahList as &$mk) {
            $key = (string) ($mk['id'] ?? $mk['kode_mk'] ?? '');
            if (isset($customMkCpl[$key]['kategori_cpl'])) {
                $cat = $customMkCpl[$key]['kategori_cpl'];
                $mk['kategori_cpl'] = is_array($cat) ? $cat : (empty($cat) ? [] : array_map('trim', explode(',', $cat)));
            } else {
                $cat = $mk['kategori_cpl'] ?? [];
                if (is_string($cat)) {
                    $mk['kategori_cpl'] = (empty($cat) || $cat === 'Kategori CPL') ? ['Keterampilan Khusus'] : array_map('trim', explode(',', $cat));
                } elseif (! is_array($cat)) {
                    $mk['kategori_cpl'] = ['Keterampilan Khusus'];
                }
            }
        }
        unset($mk);

        // Fetch prodi info
        $prodiResponse = $this->akademikService->getProdiById($kurikulum['id_prodi'] ?? 0);
        $prodiDetail = $prodiResponse->successful() ? ($prodiResponse->json('data') ?? null) : null;

        $kategoriCplList = $this->getKategoriCplList();

        return view('kurikulum.show', [
            'kurikulum' => $kurikulum,
            'cplList' => is_array($cplList) ? $cplList : [],
            'semesterList' => $semesterList,
            'mataKuliahList' => $mataKuliahList,
            'prodiDetail' => $prodiDetail,
            'kategoriCplList' => $kategoriCplList,
        ]);
    }

    public function storeSemester(Request $request, int|string $kurikulumId): RedirectResponse
    {
        if ($request->filled('jumlah_semester')) {
            $validated = $request->validate([
                'jumlah_semester' => ['required', 'integer', 'between:1,14'],
            ]);

            $payload = ['jumlah_semester' => (int) $validated['jumlah_semester']];
        } else {
            $validated = $request->validate([
                'nomor_semester' => ['required', 'integer', 'between:1,14'],
                'nama_semester' => ['nullable', 'string', 'max:100'],
            ], [
                'nomor_semester.required' => 'Nomor semester wajib diisi.',
                'nomor_semester.between' => 'Nomor semester harus antara 1 sampai 14.',
            ]);

            $payload = [
                'nomor_semester' => (int) $validated['nomor_semester'],
                'nama_semester' => ! empty($validated['nama_semester']) ? trim($validated['nama_semester']) : null,
            ];
        }

        $response = $this->akademikService->createSemesterKurikulum($kurikulumId, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kurikulum.show', $kurikulumId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Semester kurikulum berhasil ditambahkan.',
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan Semester',
            'message' => $this->extractErrorMessage($response, 'Gagal menambahkan semester kurikulum.'),
        ]);
    }

    public function updateSemester(Request $request, int|string $kurikulumId, int|string $semesterId): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_semester' => ['required', 'integer', 'between:1,14'],
            'nama_semester' => ['nullable', 'string', 'max:100'],
        ]);

        $response = $this->akademikService->updateSemesterKurikulum($kurikulumId, $semesterId, [
            'nomor_semester' => (int) $validated['nomor_semester'],
            'nama_semester' => ! empty($validated['nama_semester']) ? trim($validated['nama_semester']) : null,
        ]);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kurikulum.show', $kurikulumId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => $body['message'] ?? 'Semester kurikulum berhasil diperbarui.',
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui Semester',
            'message' => $this->extractErrorMessage($response, 'Gagal memperbarui semester kurikulum.'),
        ]);
    }

    public function destroySemester(int|string $kurikulumId, int|string $semesterId): RedirectResponse
    {
        $response = $this->akademikService->deleteSemesterKurikulum($kurikulumId, $semesterId);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kurikulum.show', $kurikulumId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Semester kurikulum berhasil dihapus.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus Semester',
            'message' => $this->extractErrorMessage($response, 'Gagal menghapus semester kurikulum.'),
        ]);
    }

    public function storeMataKuliahSemester(Request $request, int|string $kurikulumId, int|string $semesterId): RedirectResponse
    {
        $validated = $request->validate([
            'kode_mata_kuliah' => ['required', 'string', 'max:50'],
            'nama_mata_kuliah' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:20'],
            'jenis' => ['nullable', 'in:Wajib,Pilihan'],
        ], [
            'kode_mata_kuliah.required' => 'Kode mata kuliah wajib diisi.',
            'nama_mata_kuliah.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'SKS wajib diisi.',
        ]);

        $response = $this->akademikService->createMataKuliahBySemester($kurikulumId, $semesterId, [
            'kode_mata_kuliah' => trim($validated['kode_mata_kuliah']),
            'nama_mata_kuliah' => trim($validated['nama_mata_kuliah']),
            'sks' => (int) $validated['sks'],
            'jenis' => $validated['jenis'] ?? 'Wajib',
        ]);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('kurikulum.show', $kurikulumId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => $body['message'] ?? 'Mata kuliah berhasil ditambahkan ke semester.',
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan Mata Kuliah',
            'message' => $this->extractErrorMessage($response, 'Gagal menambahkan mata kuliah ke semester.'),
        ]);
    }

    public function updateMataKuliahCpl(Request $request, int|string $kurikulumId): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'mata_kuliah_id' => ['required'],
            'kategori_cpl' => ['nullable', 'array'],
            'kategori_cpl.*' => ['string'],
        ]);

        $mkId = (string) $validated['mata_kuliah_id'];
        $kategoriList = array_values(array_filter($validated['kategori_cpl'] ?? []));

        $mkCplMap = session('custom_mata_kuliah_cpl', []);
        if (! isset($mkCplMap[$kurikulumId])) {
            $mkCplMap[$kurikulumId] = [];
        }
        $mkCplMap[$kurikulumId][$mkId] = [
            'kategori_cpl' => $kategoriList,
        ];
        session(['custom_mata_kuliah_cpl' => $mkCplMap]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori CPL Mata Kuliah berhasil diperbarui.',
                'data' => [
                    'kategori_cpl' => $kategoriList,
                ],
            ]);
        }

        return redirect()->route('kurikulum.show', $kurikulumId)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Diperbarui',
            'message' => 'Kategori CPL Mata Kuliah berhasil diperbarui.',
        ]);
    }

    public function edit(int|string $id): View|RedirectResponse
    {
        $response = $this->akademikService->getKurikulumById($id);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $kurikulum = $response->json('data');

        if (! $kurikulum) {
            // Try session fallback
            $customList = session('custom_kurikulum_list', []);
            foreach ($customList as $k) {
                if ((string) ($k['id'] ?? '') === (string) $id) {
                    $kurikulum = $k;
                    break;
                }
            }
        }

        if (! $kurikulum) {
            return redirect()->route('kurikulum.index')->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => 'Data kurikulum tidak ditemukan.',
            ]);
        }

        $kurikulum = $this->normalizeKurikulum($kurikulum);

        $prodiResponse = $this->akademikService->getProdiList();
        $prodiList = $prodiResponse->json('data') ?? [];

        return view('kurikulum.edit', [
            'kurikulum' => $kurikulum,
            'prodiList' => is_array($prodiList) ? $prodiList : [],
        ]);
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kurikulum' => ['required', 'string', 'max:255'],
            'sk_kurikulum' => ['required', 'string', 'max:100'],
            'tahun_mulai' => ['required', 'integer', 'min:1900', 'max:2100'],
            'berlaku_sampai' => ['required', 'integer', 'min:1900', 'max:2100'],
            'link_dokumen' => ['nullable', 'url', 'max:500'],
            'id_prodi' => ['required'],
            'status' => ['nullable', 'in:Aktif,Arsip'],
            'deskripsi_cpl' => ['nullable', 'string'],
            'kategori_cpl' => ['nullable', 'string', 'max:100'],
        ], [
            'nama_kurikulum.required' => 'Nama Kurikulum wajib diisi.',
            'sk_kurikulum.required' => 'SK Kurikulum wajib diisi.',
            'tahun_mulai.required' => 'Tahun mulai wajib diisi.',
            'tahun_mulai.integer' => 'Tahun mulai harus berupa angka.',
            'tahun_mulai.min' => 'Tahun mulai minimal tahun 1900.',
            'tahun_mulai.max' => 'Tahun mulai maksimal tahun 2100.',
            'berlaku_sampai.required' => 'Tahun berlaku wajib diisi.',
            'berlaku_sampai.integer' => 'Tahun berlaku harus berupa angka.',
            'berlaku_sampai.min' => 'Tahun berlaku minimal tahun 1900.',
            'berlaku_sampai.max' => 'Tahun berlaku maksimal tahun 2100.',
            'link_dokumen.url' => 'Link dokumen harus berupa URL yang valid (contoh: https://...).',
            'id_prodi.required' => 'Program Studi wajib dipilih.',
        ]);

        $tahunMulai = (int) $validated['tahun_mulai'];
        $berlakuTahun = (int) $validated['berlaku_sampai'];
        $linkDokumen = trim($validated['link_dokumen'] ?? '');

        $payload = [
            'nama_kurikulum' => trim($validated['nama_kurikulum']),
            'sk_kurikulum' => trim($validated['sk_kurikulum']),
            'tahun_mulai' => $tahunMulai,
            'berlaku_sampai' => $berlakuTahun,
            'status' => $validated['status'] ?? 'Aktif',
            'link_dokumen' => $linkDokumen !== '' ? $linkDokumen : null,
            'dokumen_url' => $linkDokumen !== '' ? $linkDokumen : null,
            'id_prodi' => (int) $validated['id_prodi'],
        ];

        $response = $this->akademikService->updateKurikulum($id, $payload);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $response->successful()) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Memperbarui',
                'message' => $this->extractErrorMessage($response, 'Gagal memperbarui data Kurikulum.'),
            ]);
        }

        session()->forget(['custom_kurikulum_list', 'deleted_kurikulum_ids']);

        return redirect()->route('kurikulum.index')->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Diperbarui',
            'message' => $response->json('message') ?? 'Data Kurikulum berhasil diperbarui.',
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deleteKurikulum($id);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $response->successful()) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Menghapus',
                'message' => $this->extractErrorMessage($response, 'Gagal menghapus data Kurikulum.'),
            ]);
        }

        session()->forget(['custom_kurikulum_list', 'deleted_kurikulum_ids']);

        return redirect()->route('kurikulum.index')->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil Dihapus',
            'message' => $response->json('message') ?? 'Data Kurikulum berhasil dihapus.',
        ]);
    }

    /**
     * Ambil list kategori CPL (menggabungkan data dari service atau daftar default).
     *
     * @return array<int, string>
     */
    protected function getKategoriCplList(): array
    {
        $defaultCategories = [
            'Sikap',
            'Keterampilan Umum',
            'Keterampilan Khusus',
            'Pengetahuan',
        ];

        try {
            $response = $this->akademikService->getCplList();
            if ($response->successful()) {
                $cplData = $response->json('data') ?? [];
                if (is_array($cplData) && ! empty($cplData)) {
                    $extracted = [];
                    foreach ($cplData as $c) {
                        if (! empty($c['kategori'])) {
                            $extracted[] = trim($c['kategori']);
                        }
                    }
                    if (! empty($extracted)) {
                        return array_values(array_unique(array_merge($defaultCategories, $extracted)));
                    }
                }
            }
        } catch (\Throwable) {
            // Silently fallback to defaults
        }

        return $defaultCategories;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function normalizeKurikulum(array $item): array
    {
        $deskripsiFallback = 'Menjadi perguruan tinggi terapan berstandar nasional dan internasional yang mampu bersaing, akuntabel, berkarakter, dan beretika dalam bidang teknologi dan bisnis.';

        $tahunMulai = $item['tahun_mulai'] ?? 2024;
        if (preg_match('/\b(19\d{2}|20\d{2})\b/', (string) $tahunMulai, $matches)) {
            $tahunMulai = (int) $matches[1];
        } else {
            $tahunMulai = is_numeric($tahunMulai) ? (int) $tahunMulai : 2024;
        }

        $berlakuSampai = $item['berlaku_sampai'] ?? 2028;
        if (preg_match('/\b(19\d{2}|20\d{2})\b/', (string) $berlakuSampai, $matches)) {
            $berlakuSampai = (int) $matches[1];
        } else {
            $berlakuSampai = is_numeric($berlakuSampai) ? (int) $berlakuSampai : 2028;
        }

        $linkDokumen = $item['link_dokumen']
            ?? $item['dokumen_url']
            ?? $item['dokumen_kurikulum']
            ?? $item['dokumen']
            ?? $item['link']
            ?? $item['url']
            ?? null;

        return [
            'id' => $item['id'] ?? null,
            'nama_kurikulum' => $item['nama_kurikulum'] ?? 'Kurikulum Merdeka 2024',
            'sk_kurikulum' => $item['sk_kurikulum'] ?? 'SK-08202421/2024',
            'tahun_mulai' => $tahunMulai,
            'berlaku_sampai' => $berlakuSampai,
            'status' => $item['status'] ?? 'Aktif',
            'jumlah_semester' => (int) ($item['jumlah_semester'] ?? 0),
            'jumlah_mata_kuliah' => (int) ($item['jumlah_mata_kuliah'] ?? (is_array($item['mata_kuliah'] ?? null) ? count($item['mata_kuliah']) : 0)),
            'link_dokumen' => $linkDokumen,
            'dokumen_url' => $linkDokumen,
            'id_prodi' => $item['id_prodi'] ?? null,
            'nama_prodi' => $item['prodi']['nama_prodi'] ?? $item['nama_prodi'] ?? 'Teknologi Rekayasa Komputer',
            'cpl' => $item['cpl'] ?? [],
            'mata_kuliah' => $item['mata_kuliah'] ?? [],
            'cpl_deskripsi' => ! empty($item['cpl_deskripsi']) ? $item['cpl_deskripsi'] : (! empty($item['cpl'][0]['deskripsi']) ? $item['cpl'][0]['deskripsi'] : $deskripsiFallback),
            'cpl_kategori' => ! empty($item['cpl_kategori']) ? $item['cpl_kategori'] : (! empty($item['cpl'][0]['kategori']) ? $item['cpl'][0]['kategori'] : 'Kategori CPL'),
        ];
    }

    protected function extractErrorMessage(mixed $response, string $fallback): string
    {
        $errors = $response->json('errors');
        if (is_array($errors) && ! empty($errors)) {
            $firstField = reset($errors);
            if (is_array($firstField) && ! empty($firstField)) {
                return (string) $firstField[0];
            }
            if (is_string($firstField)) {
                return $firstField;
            }
        }

        return (string) ($response->json('message') ?? $fallback);
    }
}
