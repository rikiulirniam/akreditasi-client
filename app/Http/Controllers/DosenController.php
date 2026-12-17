<?php

namespace App\Http\Controllers;

use App\Services\TridharmaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DosenController extends Controller
{
    public function __construct(
        protected TridharmaService $tridharmaService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($this->isAuthenticatedDosen()) {
            $ownId = $this->authenticatedDosenId();
            abort_unless($ownId !== null, 403, 'ID dosen pada sesi login tidak ditemukan.');

            return redirect()->route('dosen.show', $ownId);
        }

        $page = (int) $request->query('page', 1);
        $search = $request->query('search');
        $jabatanFilter = trim((string) $request->query('jabatan', ''));
        $serdosFilter = strtolower(trim((string) $request->query('serdos', '')));
        $statusKeaktifan = $request->query('status_keaktifan');
        $statusKeaktifan = is_string($statusKeaktifan) ? trim($statusKeaktifan) : '';
        $statusKeaktifan = in_array($statusKeaktifan, ['Aktif', 'Cuti', 'Non-Aktif'], true) ? $statusKeaktifan : '';
        $hasAcademicFilters = $jabatanFilter !== '' || in_array($serdosFilter, ['tersertifikasi', 'belum'], true);

        // API hanya mengenal DTPS/DTT/NONAKTIF, jadi label UI dipetakan ke kode tersebut.
        $statusLabels = [
            'DTPS' => 'DTPS',
            'DTT' => 'Tidak tetap',
            'TIDAK TETAP' => 'Tidak tetap',
        ];
        $status = strtoupper(trim((string) $request->query('status')));
        $status = array_key_exists($status, $statusLabels) ? $status : '';
        if ($status === 'TIDAK TETAP') {
            $status = 'DTT';
        }

        $params = [
            'page' => $hasAcademicFilters ? 1 : $page,
            'per_page' => $hasAcademicFilters ? 100 : 10,
        ];

        if (! empty($search)) {
            $params['search'] = trim($search);
        }

        if (! empty($status)) {
            $params['status'] = $status;
        }

        if ($statusKeaktifan !== '') {
            $params['status_keaktifan'] = $statusKeaktifan;
        }

        $response = $this->tridharmaService->getDosenList($params);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $rawResponse = $response->json();
        $responseData = $rawResponse['data'] ?? [];

        $perPage = 10;
        // Support nested paginator (data.data), API with pagination key, and flat array (data)
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            $dosenList = $responseData['data'];
            $total = (int) ($responseData['total'] ?? count($dosenList));
            $perPage = (int) ($responseData['per_page'] ?? $perPage);
            $lastPage = (int) ($responseData['last_page'] ?? max(1, (int) ceil($total / $perPage)));
            $pagination = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => (int) ($responseData['current_page'] ?? $page),
                'last_page' => $lastPage,
            ];
        } elseif (is_array($responseData)) {
            $rawPagination = $rawResponse['pagination'] ?? [];
            if (! empty($rawPagination) && is_array($rawPagination)) {
                $dosenList = $responseData;
                $total = (int) ($rawPagination['total'] ?? count($dosenList));
                $perPage = (int) ($rawPagination['per_page'] ?? $perPage);
                $lastPage = (int) ($rawPagination['last_page'] ?? max(1, (int) ceil($total / $perPage)));
                $pagination = [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => (int) ($rawPagination['current_page'] ?? $page),
                    'last_page' => $lastPage,
                ];
            } else {
                $total = count($responseData);
                $lastPage = max(1, (int) ceil($total / $perPage));
                $currentPage = max(1, min($page, $lastPage));
                $offset = ($currentPage - 1) * $perPage;
                $dosenList = array_slice($responseData, $offset, $perPage);
                $pagination = [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $currentPage,
                    'last_page' => $lastPage,
                ];
            }
        } else {
            $dosenList = [];
            $pagination = [
                'total' => 0,
                'per_page' => $perPage,
                'current_page' => 1,
                'last_page' => 1,
            ];
        }

        if ($hasAcademicFilters) {
            $allDosen = $dosenList;
            $apiLastPage = (int) ($pagination['last_page'] ?? 1);

            for ($apiPage = 2; $apiPage <= $apiLastPage; $apiPage++) {
                $pageResponse = $this->tridharmaService->getDosenList(array_merge($params, ['page' => $apiPage]));

                if ($pageResponse->status() === 401) {
                    return redirect()->route('login')->with('toast', [
                        'type' => 'warning',
                        'title' => 'Sesi Berakhir',
                        'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
                    ]);
                }

                $pageData = $pageResponse->json('data', []);
                $pageItems = is_array($pageData['data'] ?? null) ? $pageData['data'] : (is_array($pageData) ? $pageData : []);
                $allDosen = array_merge($allDosen, $pageItems);
            }

            $dosenList = array_values(array_filter($allDosen, function (array $dosen) use ($jabatanFilter, $serdosFilter): bool {
                $jabatan = $dosen['jabatan_akademik'] ?? ($dosen['jabatan'] ?? []);
                $jabatanId = $dosen['id_jabatan'] ?? (is_array($jabatan) ? ($jabatan['id_jabatan'] ?? ($jabatan['id'] ?? '')) : '');
                $hasSerdos = $this->hasActiveSerdos($dosen['sertifikasi_dosen'] ?? ($dosen['sertifikasi'] ?? null));

                return ($jabatanFilter === '' || (string) $jabatanId === $jabatanFilter)
                    && ($serdosFilter === ''
                        || ($serdosFilter === 'tersertifikasi' && $hasSerdos)
                        || ($serdosFilter === 'belum' && ! $hasSerdos));
            }));

            $filteredTotal = count($dosenList);
            $perPage = 10;
            $lastPage = max(1, (int) ceil($filteredTotal / $perPage));
            $currentPage = max(1, min($page, $lastPage));
            $dosenList = array_slice($dosenList, ($currentPage - 1) * $perPage, $perPage);
            $pagination = [
                'total' => $filteredTotal,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
            ];
        }

        $dosenList = array_map(function (array $dosen): array {
            $dosenId = $dosen['id_dosen'] ?? null;
            if (! is_scalar($dosenId) || ! is_numeric($dosenId) || (float) $dosenId <= 0) {
                $dosenId = $dosen['id'] ?? null;
            }
            if (! is_scalar($dosenId) || ! is_numeric($dosenId) || (float) $dosenId <= 0) {
                $dosenId = null;
            }
            $dosen['id_dosen'] = $dosenId;
            $dosen['id'] = $dosenId;
            $dosen['nama_dosen'] = $this->extractNullableString($dosen['nama_dosen'] ?? null);
            $dosen['nidn'] = $this->extractNullableString($dosen['nidn'] ?? null);
            $dosen['nuptk'] = $this->extractNullableString($dosen['nuptk'] ?? null);

            $rawJabatan = $dosen['jabatan_akademik'] ?? ($dosen['jabatan'] ?? null);
            $jabatanNama = $this->extractNullableString($rawJabatan);
            $dosen['jabatan_akademik'] = $jabatanNama === null
                ? null
                : ['nama_jabatan' => $jabatanNama];
            $dosen['jurusan'] = $this->extractNullableString($dosen['jurusan'] ?? null);
            $dosen['prodi'] = $this->extractNullableString($dosen['prodi'] ?? null);
            $dosen['status_dosen'] = $this->extractNullableString($dosen['status_dosen'] ?? null);
            $dosen['status_keaktifan'] = $this->extractNullableString($dosen['status_keaktifan'] ?? null);
            $dosen['_serdos_status'] = $this->hasActiveSerdos(
                $dosen['sertifikasi_dosen'] ?? ($dosen['sertifikasi'] ?? null)
            ) ? 'Tersertifikasi' : 'Belum Tersertifikasi';

            return $dosen;
        }, $dosenList);

        // Fetch master data for dropdowns/selects (extract .data if paginated)
        $jabatanResponse = $this->tridharmaService->getJabatanAkademikList(['per_page' => 100]);
        $rawJabatan = $jabatanResponse->json('data') ?? [];
        $jabatanList = isset($rawJabatan['data']) && is_array($rawJabatan['data']) ? $rawJabatan['data'] : (is_array($rawJabatan) ? $rawJabatan : []);

        $pendidikanResponse = $this->tridharmaService->getPendidikanList(['per_page' => 100]);
        $rawPendidikan = $pendidikanResponse->json('data') ?? [];
        $pendidikanList = isset($rawPendidikan['data']) && is_array($rawPendidikan['data']) ? $rawPendidikan['data'] : (is_array($rawPendidikan) ? $rawPendidikan : []);

        $bidangKeahlianResponse = $this->tridharmaService->getBidangKeahlianList(['per_page' => 100]);
        $rawBidang = $bidangKeahlianResponse->json('data') ?? [];
        $bidangKeahlianList = isset($rawBidang['data']) && is_array($rawBidang['data']) ? $rawBidang['data'] : (is_array($rawBidang) ? $rawBidang : []);

        $user = session('user', []);
        $roles = is_array($user) && is_array($user['roles'] ?? null) ? $user['roles'] : [];
        $primaryRole = is_array($roles[0] ?? null)
            ? ($roles[0]['name'] ?? '')
            : ($roles[0] ?? '');
        $role = is_array($user) ? ($user['role'] ?? $user['role_name'] ?? $primaryRole) : '';
        $canManageJabatan = strtolower((string) $role) !== 'dosen';

        return view('dosen.index', [
            'dosenList' => $dosenList,
            'pagination' => $pagination,
            'jabatanList' => $jabatanList,
            'pendidikanList' => $pendidikanList,
            'bidangKeahlianList' => $bidangKeahlianList,
            'canManageJabatan' => $canManageJabatan,
            'search' => $search ?? '',
            'selectedStatus' => $status,
            'selectedStatusLabel' => $statusLabels[$status] ?? 'Status',
            'selectedStatusKeaktifan' => $statusKeaktifan,
            'jabatanFilter' => $jabatanFilter,
            'serdosFilter' => $serdosFilter,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('dosen.index');
    }

    public function export(): Response|RedirectResponse|JsonResponse
    {
        $response = $this->tridharmaService->get('dosen/export');

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if (! $response->successful()) {
            $body = $response->json();

            return response()->json([
                'success' => false,
                'message' => $body['message'] ?? 'Gagal mengunduh data dosen.',
            ], $response->status() >= 400 ? $response->status() : 502);
        }

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            'Content-Disposition' => $response->header('Content-Disposition', 'attachment; filename="dosen.xlsx"'),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_dosen' => ['required', 'string', 'max:255'],
            'nidn' => ['required', 'string', 'max:50'],
            'nuptk' => ['nullable', 'string', 'max:50'],
            'status_dosen' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'sertifikasi_dosen' => ['nullable', 'string', 'max:255'],
            'jurusan' => ['nullable', 'string', 'max:255'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'id_jabatan' => ['nullable', 'integer'],
            'id_pendidikan' => ['nullable', 'integer'],
        ], [
            'nama_dosen.required' => 'Nama dosen wajib diisi.',
            'nidn.required' => 'NIDN wajib diisi.',
            'status_dosen.required' => 'Status dosen wajib dipilih.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $payload = [
            'nama_dosen' => trim($validated['nama_dosen']),
            'nidn' => trim($validated['nidn']),
            'nuptk' => isset($validated['nuptk']) ? trim($validated['nuptk']) : null,
            'status_dosen' => trim($validated['status_dosen']),
            'email' => strtolower(trim($validated['email'])),
            'sertifikasi_dosen' => $validated['sertifikasi_dosen'] ?? null,
            'jurusan' => isset($validated['jurusan']) ? trim($validated['jurusan']) : null,
            'prodi' => isset($validated['prodi']) ? trim($validated['prodi']) : null,
            'id_jabatan' => isset($validated['id_jabatan']) && $validated['id_jabatan'] !== null ? (int) $validated['id_jabatan'] : null,
            'id_pendidikan' => isset($validated['id_pendidikan']) && $validated['id_pendidikan'] !== null ? (int) $validated['id_pendidikan'] : null,
        ];

        $response = $this->tridharmaService->createDosen($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $body['message'] ?? 'Data dosen berhasil ditambahkan.',
                    'data' => $body['data'] ?? [],
                ], $response->status() === 201 ? 201 : 200);
            }

            return redirect()->route('dosen.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $body['message'] ?? 'Data dosen berhasil ditambahkan.',
            ]);
        }

        $errorMessage = $body['message'] ?? 'Gagal menambahkan data dosen.';
        if (! empty($body['errors'])) {
            $firstError = collect($body['errors'])->flatten()->first();
            if ($firstError) {
                $errorMessage = $firstError;
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $errorMessage,
                'errors' => $body['errors'] ?? [],
            ], $response->status() >= 400 ? $response->status() : 422);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $errorMessage,
        ]);
    }

    public function updateStatus(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_keaktifan' => ['required', 'string', 'in:Aktif,Cuti,Non-Aktif'],
        ], [
            'status_keaktifan.required' => 'Status keaktifan dosen wajib dipilih.',
            'status_keaktifan.string' => 'Status keaktifan dosen harus berupa teks.',
            'status_keaktifan.in' => 'Status keaktifan dosen harus Aktif, Cuti, atau Non-Aktif.',
        ]);

        $response = $this->tridharmaService->updateDosenStatus($id, $validated['status_keaktifan']);

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $body = $response->json();
        if ($response->successful() && ($body['success'] ?? true)) {
            return back()->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => 'Status keaktifan dosen berhasil diperbarui.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $body['message'] ?? 'Gagal memperbarui status keaktifan dosen.',
        ]);
    }

    public function show(int|string $id): View|RedirectResponse
    {
        if ($this->isAuthenticatedDosen()) {
            $ownId = $this->authenticatedDosenId();
            abort_unless($ownId !== null && (string) $ownId === (string) $id, 403);
        }

        $response = $this->tridharmaService->getDosenById($id);
        $rawResponse = $response->json();
        $rawResponse = is_array($rawResponse) ? $rawResponse : [];

        if (! $response->successful()) {
            Log::error('Gagal mengambil detail dosen dari API Tri Dharma', [
                'base_url' => $this->tridharmaService->getBaseUrl(),
                'id' => $id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        if ($response->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $dosenData = null;
        if (! $response->successful()) {
            if (in_array($response->status(), [404, 500], true)) {
                $listResponse = $this->tridharmaService->getDosenList(['per_page' => 100]);

                if ($listResponse->status() === 401) {
                    return redirect()->route('login')->with('toast', [
                        'type' => 'warning',
                        'title' => 'Sesi Berakhir',
                        'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
                    ]);
                }

                if ($listResponse->successful()) {
                    $listResponseData = $listResponse->json('data', []);
                    $dosenRecords = is_array($listResponseData['data'] ?? null)
                        ? $listResponseData['data']
                        : (is_array($listResponseData) ? $listResponseData : []);

                    foreach ($dosenRecords as $dosenRecord) {
                        if (! is_array($dosenRecord)) {
                            continue;
                        }

                        $recordId = $dosenRecord['id_dosen'] ?? ($dosenRecord['id'] ?? null);
                        if (is_scalar($recordId) && (string) $recordId === (string) $id) {
                            $dosenData = $dosenRecord;
                            break;
                        }
                    }
                }
            }

            if ($dosenData === null) {
                $message = $response->status() === 404
                    ? "Data dosen dengan ID {$id} tidak ditemukan di server API."
                    : "Gagal memuat detail dosen (HTTP {$response->status()}): ".$this->extractString(
                        $rawResponse['message'] ?? null,
                        'Terjadi kesalahan pada server API.'
                    );

                return redirect()->route('dosen.index')->with('toast', [
                    'type' => 'error',
                    'title' => $response->status() === 404 ? 'Data Dosen Tidak Ditemukan' : 'Gagal Memuat Dosen',
                    'message' => $message,
                ]);
            }
        } else {
            if (($rawResponse['success'] ?? true) === false) {
                Log::error('Gagal mengambil detail dosen dari API Tri Dharma', [
                    'base_url' => $this->tridharmaService->getBaseUrl(),
                    'id' => $id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return redirect()->route('dosen.index')->with('toast', [
                    'type' => 'error',
                    'title' => 'Gagal Memuat Dosen',
                    'message' => "Gagal memuat detail dosen (HTTP {$response->status()}): ".$this->extractString(
                        $rawResponse['message'] ?? null,
                        'Terjadi kesalahan pada server API.'
                    ),
                ]);
            }

            $dosenData = $rawResponse['data'] ?? null;
            if (empty($dosenData)) {
                return redirect()->route('dosen.index')->with('toast', [
                    'type' => 'error',
                    'title' => 'Data Dosen Tidak Ditemukan',
                    'message' => "Data dosen dengan ID {$id} tidak ditemukan di server API.",
                ]);
            }
        }

        if (! is_array($dosenData) || array_is_list($dosenData)) {
            return redirect()->route('dosen.index')->with('toast', [
                'type' => 'error',
                'title' => 'Gagal Memuat Dosen',
                'message' => "Gagal memuat detail dosen (HTTP {$response->status()}): Format data dari server API tidak valid.",
            ]);
        }

        $rawJabatan = $dosenData['jabatan_akademik'] ?? null;
        $rawJabatanNama = is_array($rawJabatan)
            ? ($rawJabatan['nama_jabatan'] ?? ($dosenData['jabatan'] ?? null))
            : ($dosenData['jabatan'] ?? null);
        $rawSertifikasi = $dosenData['sertifikasi_dosen'] ?? ($dosenData['sertifikasi'] ?? null);
        $rawPendidikan = $dosenData['pendidikan_terakhir'] ?? ($dosenData['pendidikan'] ?? null);

        $dosenId = $dosenData['id_dosen'] ?? ($dosenData['id'] ?? $id);
        if (! is_scalar($dosenId)) {
            $dosenId = $id;
        }

        $dosen = [
            'id' => $dosenId,
            'nama_dosen' => $this->extractString($dosenData['nama_dosen'] ?? null, '-'),
            'nidn' => $this->extractString($dosenData['nidn'] ?? null, '-'),
            'nuptk' => $this->extractString($dosenData['nuptk'] ?? null, '-'),
            'jabatan' => $this->extractString($rawJabatanNama, '-'),
            'pendidikan_terakhir' => $this->extractString($rawPendidikan, '-'),
            'jurusan' => $this->extractString($dosenData['jurusan'] ?? null, '-'),
            'prodi' => $this->extractString($dosenData['prodi'] ?? null, '-'),
            'email' => $this->extractString($dosenData['email'] ?? null, '-'),
            'status_dosen' => $this->extractString($dosenData['status_dosen'] ?? null, '-'),
            'status_keaktifan' => $this->extractString($dosenData['status_keaktifan'] ?? null, 'Aktif'),
            'sertifikasi_dosen' => $this->extractString($rawSertifikasi, '-'),
            'sertifikasi' => $this->hasActiveSerdos($rawSertifikasi) ? 'Tersertifikasi' : 'Belum Tersertifikasi',
        ];

        // Penelitian list — API key: penelitian
        $rawPenelitian = $this->normalizeRelationItems($dosenData['penelitian'] ?? null);

        $penelitianList = array_map(function ($item) {
            if (! is_array($item)) {
                return ['judul' => $this->extractString($item, '-'), 'tahun_usulan' => '-', 'tahun_kegiatan' => '-', 'tahun_pelaksanaan' => '-', 'bidang' => '-', 'instansi' => '-'];
            }

            return [
                'judul' => $this->extractString($item['judul_kegiatan'] ?? ($item['judul'] ?? ($item['title'] ?? ($item['nama'] ?? null))), '-'),
                'tahun_usulan' => $this->extractString($item['tahun_usulan'] ?? ($item['usulan'] ?? null), '-'),
                'tahun_kegiatan' => $this->extractString($item['tahun_kegiatan'] ?? ($item['kegiatan'] ?? null), '-'),
                'tahun_pelaksanaan' => $this->extractString($item['tahun_pelaksanaan'] ?? ($item['pelaksanaan'] ?? null), '-'),
                'bidang' => $this->extractString($item['bidang'] ?? ($item['jurusan'] ?? null), '-'),
                'instansi' => $this->extractString($item['instansi'] ?? null, '-'),
            ];
        }, $rawPenelitian);

        // Pengabdian list — API key: pkm
        $rawPkm = $this->normalizeRelationItems($dosenData['pkm'] ?? null);

        $pengabdianMasyarakat = array_map(function ($item) {
            if (! is_array($item)) {
                return ['judul' => $this->extractString($item, '-'), 'tahun' => '-', 'lokasi' => '-'];
            }

            return [
                'judul' => $this->extractString($item['judul_kegiatan'] ?? ($item['judul'] ?? ($item['title'] ?? null)), '-'),
                'tahun' => $this->extractString($item['tahun_pelaksanaan'] ?? ($item['tahun_kegiatan'] ?? ($item['tahun'] ?? null)), '-'),
                'lokasi' => $this->extractString($item['lokasi_kegiatan'] ?? ($item['lokasi'] ?? ($item['tempat'] ?? null)), '-'),
            ];
        }, $rawPkm);

        // Riwayat Pendidikan (Histori S1 -> S2 -> S3)
        $dosenEducationRecords = $this->tridharmaService->getDosenPendidikanList($dosenId, $dosenData);

        $riwayatPendidikan = array_map(function ($item) {
            $jenjang = $this->extractString($item['jenjang'] ?? ($item['tingkat'] ?? null), '-');
            $rawGelar = $this->extractString($item['gelar'] ?? null, '');
            $gelar = ($rawGelar !== '' && $rawGelar !== '-') ? $rawGelar : '';

            return [
                'id' => $item['id'] ?? ($item['id_pendidikan'] ?? null),
                'gelar' => $gelar !== '' ? $gelar : $jenjang,
                'jenjang' => $jenjang,
                'instansi' => $this->extractString($item['instansi'] ?? ($item['universitas'] ?? ($item['kampus'] ?? null)), '-'),
                'jurusan' => $this->extractString($item['jurusan'] ?? ($item['program_studi'] ?? ($item['prodi'] ?? null)), '-'),
                'tahun_lulus' => $this->extractString($item['tahun_lulus'] ?? ($item['tahun'] ?? null), '-'),
            ];
        }, $dosenEducationRecords);

        // Luaran — combines hki, luaran, buku from API
        $hkiItems = $this->normalizeRelationItems($dosenData['hki'] ?? null);
        $luaranItems = $this->normalizeRelationItems($dosenData['luaran'] ?? null);
        $bukuItems = $this->normalizeRelationItems($dosenData['buku'] ?? null);

        $hasLuaranKeys = array_key_exists('hki', $dosenData) || array_key_exists('luaran', $dosenData) || array_key_exists('buku', $dosenData);

        $combinedLuaran = array_merge(
            array_map(function ($item) {
                $rawJenis = is_array($item) ? $this->extractString($item['jenis_luaran'] ?? ($item['jenis'] ?? null), 'HKI') : 'HKI';
                $jenis = (str_contains(strtolower($rawJenis), 'hak cipta') || str_contains(strtolower($rawJenis), 'hki')) ? 'HKI' : $rawJenis;

                return [
                    'judul' => is_array($item) ? $this->extractString($item['judul_hak_cipta'] ?? ($item['judul'] ?? ($item['title'] ?? null)), '-') : $this->extractString($item, '-'),
                    'nomor' => is_array($item) ? $this->extractString($item['nomor_sertifikat_hki'] ?? ($item['nomor_pendaftaran_hki'] ?? ($item['nomor'] ?? ($item['no'] ?? null))), '-') : '-',
                    'tahun' => is_array($item) ? $this->extractString($item['tahun'] ?? (! empty($item['created_at']) && is_scalar($item['created_at']) ? substr((string) $item['created_at'], 0, 4) : null), '-') : '-',
                    'jenis' => $jenis,
                    'status' => is_array($item) ? $this->extractString($item['status_hki'] ?? ($item['status'] ?? null), '-') : '-',
                ];
            }, $hkiItems),
            array_map(function ($item) {
                $rawJenis = is_array($item) ? $this->extractString($item['jenis_luaran'] ?? ($item['jenis'] ?? null), 'Luaran') : 'Luaran';
                $jenis = (str_contains(strtolower($rawJenis), 'hak cipta') || str_contains(strtolower($rawJenis), 'hki')) ? 'HKI' : $rawJenis;

                return [
                    'judul' => is_array($item) ? $this->extractString($item['judul_hak_cipta'] ?? ($item['judul_buku'] ?? ($item['nama_jurnal'] ?? ($item['nama_prosiding'] ?? ($item['nama_produk'] ?? ($item['judul'] ?? ($item['title'] ?? null)))))), '-') : $this->extractString($item, '-'),
                    'nomor' => is_array($item) ? $this->extractString($item['nomor_sertifikat_hki'] ?? ($item['isbn'] ?? ($item['nomor_pendaftaran_hki'] ?? ($item['issn'] ?? ($item['isbn_prosiding'] ?? ($item['nomor'] ?? null))))), '-') : '-',
                    'tahun' => is_array($item) ? $this->extractString($item['tahun_terbit'] ?? ($item['tahun'] ?? (! empty($item['created_at']) && is_scalar($item['created_at']) ? substr((string) $item['created_at'], 0, 4) : null)), '-') : '-',
                    'jenis' => $jenis,
                    'status' => is_array($item) ? $this->extractString($item['status_hki'] ?? ($item['status_pengembangan'] ?? ($item['status'] ?? null)), '-') : '-',
                ];
            }, $luaranItems),
            array_map(function ($item) {
                $rawJenis = is_array($item) ? $this->extractString($item['jenis_luaran'] ?? ($item['jenis'] ?? null), 'Buku') : 'Buku';

                return [
                    'judul' => is_array($item) ? $this->extractString($item['judul_buku'] ?? ($item['judul'] ?? ($item['title'] ?? ($item['nama'] ?? null))), '-') : $this->extractString($item, '-'),
                    'nomor' => is_array($item) ? $this->extractString($item['isbn'] ?? ($item['nomor'] ?? null), '-') : '-',
                    'tahun' => is_array($item) ? $this->extractString($item['tahun_terbit'] ?? ($item['tahun'] ?? null), '-') : '-',
                    'jenis' => $rawJenis,
                    'status' => '-',
                ];
            }, $bukuItems),
        );

        $luaranList = $combinedLuaran;

        return view('dosen.show', [
            'dosen' => $dosen,
            'penelitianList' => $penelitianList,
            'pengabdianMasyarakat' => $pengabdianMasyarakat,
            'riwayatPendidikan' => $riwayatPendidikan,
            'luaranList' => $luaranList,
        ]);
    }

    private function extractNullableString(mixed $value): ?string
    {
        $normalized = $this->extractString($value, '');

        return $normalized !== '' ? $normalized : null;
    }

    /**
     * @return array<int, mixed>
     */
    private function normalizeRelationItems(mixed $value): array
    {
        if (is_array($value)) {
            if ($value === []) {
                return [];
            }

            return array_is_list($value) ? $value : [$value];
        }

        return is_scalar($value) ? [$value] : [];
    }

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
                'nama_jabatan', 'nama_jenis_luaran', 'jenjang', 'nama_bidang', 'nama_jurusan', 'nama_prodi', 'program_studi',
                'nama', 'name', 'label', 'title', 'judul', 'status', 'email', 'link', 'url',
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

    private function hasActiveSerdos(mixed $certificationData): bool
    {
        if (is_string($certificationData)) {
            $value = strtolower(trim($certificationData));

            return $value !== ''
                && ! str_contains($value, 'belum')
                && (
                    str_contains($value, 'tersertifikasi')
                    || str_contains($value, 'serdos')
                    || str_contains($value, 'sertifikat pendidik')
                );
        }

        if (! is_array($certificationData)) {
            return false;
        }

        $certifications = array_is_list($certificationData) ? $certificationData : [$certificationData];

        foreach ($certifications as $certification) {
            if (is_string($certification) && $this->hasActiveSerdos($certification)) {
                return true;
            }

            if (! is_array($certification)) {
                continue;
            }

            $type = strtolower((string) (
                $certification['jenis_sertifikasi']
                ?? ($certification['nama_sertifikasi'] ?? '')
            ));
            $status = strtolower(trim((string) (
                $certification['status_sertifikasi']
                ?? ($certification['status'] ?? '')
            )));

            if (
                $type !== ''
                && (
                    str_contains($type, 'serdos')
                    || str_contains($type, 'sertifikat pendidik')
                )
                && ! in_array($status, ['nonaktif', 'tidak aktif', 'expired', 'kedaluwarsa', 'ditolak'], true)
            ) {
                return true;
            }

            if ($this->hasActiveSerdos($status)) {
                return true;
            }
        }

        return false;
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'Berkas Excel wajib dipilih.',
            'file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $response = $this->tridharmaService->importDosenExcel($request->file('file'));
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('dosen.index')->with('toast', [
                'type' => 'success',
                'title' => 'Import Berhasil',
                'message' => $body['message'] ?? 'Data dosen berhasil diimpor.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'error',
            'title' => 'Import Gagal',
            'message' => $body['message'] ?? 'Gagal mengimpor data dosen dari berkas Excel.',
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return response()->download(
            public_path('templates/template_data_dosen.xlsx'),
            'template_data_dosen.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * Store riwayat pendidikan for a dosen.
     */
    public function storePendidikan(Request $request, int|string $dosenId): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang' => ['required', 'string', 'max:50'],
            'universitas' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'tahun_lulus' => ['nullable', 'string', 'max:10'],
        ], [
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            'universitas.required' => 'Nama institusi/universitas wajib diisi.',
            'program_studi.required' => 'Program studi wajib diisi.',
        ]);

        $this->tridharmaService->storeDosenPendidikan((int) $dosenId, [
            'jenjang' => $validated['jenjang'],
            'universitas' => $validated['universitas'],
            'institusi' => $validated['universitas'],
            'program_studi' => $validated['program_studi'],
            'jurusan' => $validated['program_studi'],
            'tahun_lulus' => $validated['tahun_lulus'] ?? null,
            'gelar' => '',
        ]);

        return redirect()->route('dosen.show', $dosenId)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Riwayat pendidikan berhasil ditambahkan.',
        ]);
    }

    private function isAuthenticatedDosen(): bool
    {
        $user = session('user', []);
        $roles = is_array($user) && is_array($user['roles'] ?? null) ? $user['roles'] : [];
        $primaryRole = is_array($roles[0] ?? null) ? ($roles[0]['name'] ?? '') : ($roles[0] ?? '');
        $role = is_array($user) ? ($user['role'] ?? $user['role_name'] ?? $primaryRole) : '';

        return strtolower(trim((string) $role)) === 'dosen';
    }

    /**
     * Resolve the K2 id_dosen. The SSO user id is never trusted as id_dosen:
     * K2's Dosen search matches nama/nidn/nuptk, so we search by name and
     * match the login email locally.
     */
    private function authenticatedDosenId(): ?int
    {
        $user = session('user', []);
        if (! is_array($user)) {
            return null;
        }

        $idDosen = $user['id_dosen'] ?? null;
        if (is_numeric($idDosen) && (int) $idDosen > 0) {
            return (int) $idDosen;
        }

        $email = strtolower(trim((string) ($user['email'] ?? '')));
        $nama = trim((string) ($user['nama'] ?? ($user['name'] ?? '')));

        if ($email === '' && $nama === '') {
            $legacyId = $user['id'] ?? null;

            return is_numeric($legacyId) && (int) $legacyId > 0 ? (int) $legacyId : null;
        }

        $response = $this->tridharmaService->getDosenList([
            'search' => $nama !== '' ? $nama : $email,
            'per_page' => 100,
        ]);

        $payload = $response->json('data', []);
        $records = is_array($payload) && is_array($payload['data'] ?? null)
            ? $payload['data']
            : (is_array($payload) ? $payload : []);

        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }

            $recordEmail = strtolower(trim((string) ($record['email'] ?? '')));
            $recordId = $record['id_dosen'] ?? ($record['id'] ?? null);

            if ($email !== '' && $recordEmail === $email && is_numeric($recordId) && (int) $recordId > 0) {
                session(['user.id_dosen' => (int) $recordId]);

                return (int) $recordId;
            }
        }

        return null;
    }
}
