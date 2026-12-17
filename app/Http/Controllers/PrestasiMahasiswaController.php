<?php

namespace App\Http\Controllers;

use App\Services\AkademikService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrestasiMahasiswaController extends Controller
{
    public function __construct(
        protected AkademikService $akademikService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 9;
        $search = trim((string) $request->query('search', ''));
        $prestasiResponse = $this->akademikService->getPrestasiMahasiswaList(['per_page' => 500]);
        $mahasiswaResponse = $this->akademikService->getMahasiswaList(['per_page' => 500]);
        $evidenceResponse = $this->akademikService->getEvidencePrestasiMahasiswaList(['per_page' => 500]);
        $jenisResponse = $this->akademikService->getJenisPrestasiList(['per_page' => 500]);
        $prodiResponse = $this->akademikService->getProdiList(['per_page' => 500]);
        $kelasResponse = $this->akademikService->getKelasList(['per_page' => 500]);
        $angkatanResponse = $this->akademikService->getAngkatanList(['per_page' => 500]);
        $angkatanKelasResponse = $this->akademikService->getAngkatanKelasList(['per_page' => 500]);
        $enrollmentKelasResponse = $this->akademikService->getEnrollmentKelasList(['per_page' => 500]);
        $tahunAkademikResponse = $this->akademikService->getTahunAkademikList(['per_page' => 100]);

        $responses = [
            'prestasi' => $prestasiResponse,
            'mahasiswa' => $mahasiswaResponse,
            'evidence' => $evidenceResponse,
            'jenis' => $jenisResponse,
            'program studi' => $prodiResponse,
            'kelas' => $kelasResponse,
            'angkatan' => $angkatanResponse,
            'relasi kelas' => $angkatanKelasResponse,
            'anggota kelas' => $enrollmentKelasResponse,
        ];
        foreach ($responses as $response) {
            if ($response->status() === 401) {
                return redirect()->route('login')->with('toast', [
                    'type' => 'warning',
                    'title' => 'Sesi Berakhir',
                    'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
                ]);
            }
        }

        $prestasiList = $this->responseList($prestasiResponse);
        $mahasiswaList = $this->responseList($mahasiswaResponse);
        $mahasiswaMap = collect($mahasiswaList)->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));
        $evidenceByPrestasi = collect($this->responseList($evidenceResponse))
            ->groupBy(fn (array $item) => (string) ($item['id_prestasi_mahasiswa'] ?? ''));

        // Perbaikan: Mapping master jenis prestasi berdasarkan ID (arsitektur master baru)
        $jenisMasterMap = collect($this->responseList($jenisResponse))
            ->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));

        $errorMessages = [];
        foreach ($responses as $name => $response) {
            if (! $response->successful()) {
                $errorMessages[] = $this->extractErrorMessage($response, "Data {$name} gagal dimuat.");
            }
        }

        foreach ($prestasiList as &$prestasi) {
            $prestasiId = (string) ($prestasi['id'] ?? '');
            $mahasiswa = $prestasi['mahasiswa'] ?? $mahasiswaMap->get((string) ($prestasi['id_mahasiswa'] ?? ''));
            $prestasi['nama_mahasiswa'] = is_array($mahasiswa)
                ? ($mahasiswa['nama_mahasiswa'] ?? $mahasiswa['nama'] ?? '-')
                : '-';
            $prestasi['nim'] = is_array($mahasiswa)
                ? ($mahasiswa['nim_display'] ?? $mahasiswa['nim'] ?? '-')
                : '-';

            // Perbaikan: Ambil nama jenis prestasi berdasarkan relasi id_jenis_prestasi ke master atau cache fallback
            $idJenis = $prestasi['id_jenis_prestasi'] ?? cache()->get("prestasi_jenis_{$prestasiId}");
            if (! empty($idJenis)) {
                $prestasi['id_jenis_prestasi'] = (int) $idJenis;
            }

            $jenisMaster = null;
            if (! empty($prestasi['jenis_prestasi']) && is_array($prestasi['jenis_prestasi'])) {
                $jenisMaster = $prestasi['jenis_prestasi'];
            } elseif ($idJenis) {
                $jenisMaster = $jenisMasterMap->get((string) $idJenis);
            }

            $prestasi['jenis'] = $this->formatJenisPrestasiName($jenisMaster, $prestasi['jenis'] ?? null);

            $prestasi['evidence'] = $evidenceByPrestasi->get($prestasiId, collect())->first()['evidence'] ?? '';
        }
        unset($prestasi);

        if ($search !== '') {
            $keyword = mb_strtolower($search);
            $prestasiList = array_values(array_filter($prestasiList, function (array $item) use ($keyword): bool {
                $searchable = implode(' ', [
                    $item['nama_mahasiswa'] ?? '',
                    $item['nim'] ?? '',
                    $item['nama_aktivitas'] ?? '',
                    $item['jenis'] ?? '',
                    $item['tahun'] ?? '',
                ]);

                return str_contains(mb_strtolower($searchable), $keyword);
            }));
        }

        $total = count($prestasiList);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min($page, $lastPage);
        $offset = ($currentPage - 1) * $perPage;
        $pagination = [
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];

        $prodiList = $this->responseList($prodiResponse);
        $kelasMap = collect($this->responseList($kelasResponse))->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));
        $angkatanMap = collect($this->responseList($angkatanResponse))->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));
        $prodiMap = collect($prodiList)->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));
        $tahunAkademikList = $this->responseList($tahunAkademikResponse);
        $activeTa = collect($tahunAkademikList)->first(fn (array $ta) => ! empty($ta['is_active']));
        $activeTaId = isset($activeTa['id']) ? (string) $activeTa['id'] : null;
        $activeTaLabel = is_array($activeTa)
            ? trim(($activeTa['tahun'] ?? $activeTa['nama_tahun_akademik'] ?? '').' '.($activeTa['semester'] ?? ''))
            : null;

        $angkatanKelasList = $this->responseList($angkatanKelasResponse);
        if ($activeTaId !== null) {
            $activeYearAssignments = array_values(array_filter(
                $angkatanKelasList,
                fn (array $ak): bool => (string) ($ak['tahun_akademik_id'] ?? ($ak['tahun_akademik']['id'] ?? '')) === $activeTaId
            ));
            if (! empty($activeYearAssignments)) {
                $angkatanKelasList = $activeYearAssignments;
            }
        }

        // Pastikan setiap (prodi_id, kelas_id) hanya punya 1 entri terbaru (tahun akademik berjalan)
        $latestByProdiKelas = [];
        foreach ($angkatanKelasList as $ak) {
            $key = ($ak['prodi_id'] ?? '').'_'.($ak['kelas_id'] ?? '');
            if (! isset($latestByProdiKelas[$key]) || (int) ($ak['id'] ?? 0) > (int) ($latestByProdiKelas[$key]['id'] ?? 0)) {
                $latestByProdiKelas[$key] = $ak;
            }
        }
        $angkatanKelasList = array_values($latestByProdiKelas);

        $enrollmentKelasByAngkatanKelas = collect($this->responseList($enrollmentKelasResponse))
            ->groupBy(fn (array $item) => (string) ($item['angkatan_kelas_id'] ?? ''));

        $assignmentOptions = [];
        $studentOptions = [];
        foreach ($angkatanKelasList as $assignment) {
            $assignmentId = (string) ($assignment['id'] ?? '');
            $prodiId = (string) ($assignment['prodi_id'] ?? '');
            $kelasId = (string) ($assignment['kelas_id'] ?? '');
            $angkatanId = (string) ($assignment['angkatan_id'] ?? '');
            $kelas = $kelasMap->get($kelasId);
            $angkatan = $angkatanMap->get($angkatanId);
            $prodi = $prodiMap->get($prodiId);

            if ($assignmentId === '' || ! is_array($kelas) || ! is_array($prodi)) {
                continue;
            }

            $assignmentOptions[] = [
                'id' => $assignmentId,
                'prodi_id' => $prodiId,
                'prodi' => $prodi['nama_prodi'] ?? $prodi['nama_program_studi'] ?? '-',
                'kelas_id' => $kelasId,
                'kelas' => $kelas['kelas'] ?? $kelas['nama_kelas'] ?? '-',
                'angkatan_id' => $angkatanId,
                'angkatan' => is_array($angkatan) ? ($angkatan['angkatan'] ?? $angkatan['tahun'] ?? '-') : '-',
            ];

            foreach ($enrollmentKelasByAngkatanKelas->get($assignmentId, collect()) as $enrollment) {
                $student = $mahasiswaMap->get((string) ($enrollment['id_mahasiswa'] ?? ''));
                if (! is_array($student)) {
                    continue;
                }

                $studentOptions[] = [
                    'id' => (string) ($student['id'] ?? ''),
                    'nama' => $student['nama_mahasiswa'] ?? $student['nama'] ?? '-',
                    'nim' => $student['nim_display'] ?? $student['nim'] ?? '-',
                    'label' => ($student['nim_display'] ?? $student['nim'] ?? '-').' – '.($student['nama_mahasiswa'] ?? $student['nama'] ?? 'Mahasiswa'),
                    'assignment_id' => $assignmentId,
                ];
            }
        }

        usort($assignmentOptions, fn (array $a, array $b): int => strnatcasecmp((string) $a['kelas'], (string) $b['kelas']));

        $jenisOptions = ['Akademik', 'Non-Akademik'];

        $formDataReady = collect([
            $mahasiswaResponse,
            $prodiResponse,
            $kelasResponse,
            $angkatanResponse,
            $angkatanKelasResponse,
            $enrollmentKelasResponse,
        ])->every(fn (Response $response) => $response->successful());

        return view('prestasi-mahasiswa.index', [
            'prestasiList' => array_slice($prestasiList, $offset, $perPage),
            'mahasiswaList' => $mahasiswaList,
            'pagination' => $pagination,
            'search' => $search,
            'errorMessages' => array_values(array_unique($errorMessages)),
            'formDataReady' => $formDataReady,
            'assignmentOptions' => $assignmentOptions,
            'studentOptions' => $studentOptions,
            'activeTaLabel' => $activeTaLabel,
            'jenisOptions' => $jenisOptions,
        ]);
    }

    public function show(int|string $id): View|RedirectResponse
    {
        $prestasiResponse = $this->akademikService->getPrestasiMahasiswaById($id);

        if ($prestasiResponse->status() === 401) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $prestasi = $prestasiResponse->json('data');
        if (! $prestasiResponse->successful() || ! is_array($prestasi)) {
            return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                'type' => 'error',
                'title' => 'Prestasi Tidak Ditemukan',
                'message' => $this->extractErrorMessage($prestasiResponse, 'Data prestasi mahasiswa tidak ditemukan.'),
            ]);
        }

        $mahasiswaResponse = $this->akademikService->getMahasiswaById($prestasi['id_mahasiswa']);
        $mahasiswaListResponse = $this->akademikService->getMahasiswaList(['per_page' => 500]);
        $evidenceResponse = $this->akademikService->getEvidencePrestasiMahasiswaList(['per_page' => 500]);
        $jenisResponse = $this->akademikService->getJenisPrestasiList(['per_page' => 500]);

        if (in_array(401, [
            $mahasiswaResponse->status(),
            $mahasiswaListResponse->status(),
            $evidenceResponse->status(),
            $jenisResponse->status(),
        ], true)) {
            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'title' => 'Sesi Berakhir',
                'message' => 'Sesi Anda telah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        $mahasiswa = $mahasiswaResponse->json('data');
        $mahasiswaList = $this->responseList($mahasiswaListResponse);
        $evidenceList = array_values(array_filter(
            $this->responseList($evidenceResponse),
            fn (array $item) => (string) ($item['id_prestasi_mahasiswa'] ?? '') === (string) $id
        ));

        $jenisMasterList = $this->responseList($jenisResponse);
        $jenisMasterMap = collect($jenisMasterList)
            ->keyBy(fn (array $item) => (string) ($item['id'] ?? ''));

        $idJenis = $prestasi['id_jenis_prestasi'] ?? cache()->get("prestasi_jenis_{$id}");
        if (! empty($idJenis)) {
            $prestasi['id_jenis_prestasi'] = (int) $idJenis;
        }

        $jenisMaster = null;
        if (! empty($prestasi['jenis_prestasi']) && is_array($prestasi['jenis_prestasi'])) {
            $jenisMaster = $prestasi['jenis_prestasi'];
        } elseif ($idJenis) {
            $jenisMaster = $jenisMasterMap->get((string) $idJenis);
        }

        if (! $jenisMaster) {
            $legacyItem = collect($jenisMasterList)->first(fn ($item) => (string) ($item['id_prestasi_mahasiswa'] ?? '') === (string) $id);
            if ($legacyItem) {
                $jenisMaster = $legacyItem;
            }
        }

        $jenisPrestasiName = $this->formatJenisPrestasiName($jenisMaster, $prestasi['jenis'] ?? null);
        if ($jenisMaster) {
            $jenisMaster['jenis'] = $jenisPrestasiName;
            $jenisMaster['nama'] = $jenisPrestasiName;
        }

        $jenisOptions = ['Akademik', 'Non-Akademik'];

        $relatedErrors = [];
        foreach ([
            'mahasiswa' => $mahasiswaResponse,
            'daftar mahasiswa' => $mahasiswaListResponse,
            'evidence' => $evidenceResponse,
            'jenis' => $jenisResponse,
        ] as $name => $response) {
            if (! $response->successful()) {
                $relatedErrors[] = $this->extractErrorMessage($response, "Data {$name} gagal dimuat.");
            }
        }

        return view('prestasi-mahasiswa.show', [
            'prestasi' => $prestasi,
            'mahasiswa' => is_array($mahasiswa) ? $mahasiswa : [],
            'mahasiswaList' => $mahasiswaList,
            'evidenceList' => $evidenceList,
            'idJenisPrestasi' => $idJenis,
            'jenisPrestasi' => $jenisPrestasiName,
            'jenisList' => $jenisMaster ? [$jenisMaster] : [],
            'jenisOptions' => $jenisOptions,
            'relatedErrors' => $relatedErrors,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_mahasiswa' => ['required', 'integer', 'min:1'],
            'angkatan_kelas_id' => ['required', 'integer', 'min:1'],
            'nama_aktivitas' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:1900', 'max:2100'],
            'evidence' => ['required', 'url', 'max:2048'],
        ], [
            'id_mahasiswa.required' => 'Mahasiswa wajib dipilih.',
            'angkatan_kelas_id.required' => 'Program studi, kelas, dan angkatan wajib dipilih.',
            'nama_aktivitas.required' => 'Nama aktivitas wajib diisi.',
            'jenis.required' => 'Jenis prestasi wajib dipilih.',
            'tahun.required' => 'Tahun prestasi wajib diisi.',
            'tahun.min' => 'Tahun prestasi tidak valid.',
            'tahun.max' => 'Tahun prestasi tidak valid.',
            'evidence.required' => 'Link sertifikat prestasi wajib diisi.',
            'evidence.url' => 'Link sertifikat harus berupa URL yang valid.',
        ]);

        $cohortError = $this->validateStudentCohort(
            (int) $validated['id_mahasiswa'],
            (int) $validated['angkatan_kelas_id']
        );
        if ($cohortError) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Mahasiswa Tidak Sesuai',
                'message' => $cohortError,
            ]);
        }

        $jenisMasterList = $this->responseList($this->akademikService->getJenisPrestasiList(['per_page' => 500]));
        $idJenisPrestasi = $this->resolveJenisPrestasiId($validated['jenis'], $jenisMasterList);

        $payload = [
            'id_mahasiswa' => (int) $validated['id_mahasiswa'],
            'nama_aktivitas' => trim($validated['nama_aktivitas']),
            'tahun' => (int) $validated['tahun'],
        ];
        if ($idJenisPrestasi) {
            $payload['id_jenis_prestasi'] = (int) $idJenisPrestasi;
        }

        $response = $this->akademikService->createPrestasiMahasiswa($payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            $prestasiId = $body['data']['id'] ?? null;
            if (! $prestasiId) {
                return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                    'type' => 'error',
                    'title' => 'Prestasi Dibuat, Data Belum Lengkap',
                    'message' => 'Prestasi berhasil dibuat, tetapi API tidak mengembalikan ID untuk menyimpan link sertifikat.',
                ]);
            }

            if ($idJenisPrestasi) {
                cache()->forever("prestasi_jenis_{$prestasiId}", (int) $idJenisPrestasi);
            }

            $evidenceResponse = $this->akademikService->createEvidencePrestasiMahasiswa([
                'id_prestasi_mahasiswa' => (int) $prestasiId,
                'evidence' => trim($validated['evidence']),
            ]);
            if (! $evidenceResponse->successful() || ! ($evidenceResponse->json('success') ?? true)) {
                return redirect()->route('prestasi-mahasiswa.show', $prestasiId)->with('toast', [
                    'type' => 'error',
                    'title' => 'Prestasi Dibuat, Sertifikat Gagal Disimpan',
                    'message' => $this->extractErrorMessage($evidenceResponse, 'Sertifikat gagal ditautkan pada prestasi.'),
                ]);
            }

            return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Ditambahkan',
                'message' => 'Prestasi mahasiswa berhasil ditambahkan.',
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menambahkan',
            'message' => $this->extractErrorMessage($response, 'Prestasi mahasiswa gagal ditambahkan.'),
        ]);
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'id_mahasiswa' => ['required', 'integer', 'min:1'],
            'nama_aktivitas' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:1900', 'max:2100'],
            'evidence' => ['nullable', 'url', 'max:2048'],
        ]);

        $jenisMasterList = $this->responseList($this->akademikService->getJenisPrestasiList(['per_page' => 500]));
        $idJenisPrestasi = $this->resolveJenisPrestasiId($validated['jenis'], $jenisMasterList);

        $payload = [
            'id_mahasiswa' => (int) $validated['id_mahasiswa'],
            'nama_aktivitas' => trim($validated['nama_aktivitas']),
            'tahun' => (int) $validated['tahun'],
        ];
        if ($idJenisPrestasi !== null) {
            $payload['id_jenis_prestasi'] = (int) $idJenisPrestasi;
            cache()->forever("prestasi_jenis_{$id}", (int) $idJenisPrestasi);
        }

        $response = $this->akademikService->updatePrestasiMahasiswa($id, $payload);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            if (! empty($validated['evidence'])) {
                $evidenceResponse = $this->syncAchievementRelation(
                    $id,
                    trim($validated['evidence']),
                    $this->akademikService->getEvidencePrestasiMahasiswaList(['per_page' => 500]),
                    fn (?string $relatedId, array $payload) => $relatedId
                        ? $this->akademikService->updateEvidencePrestasiMahasiswa($relatedId, $payload)
                        : $this->akademikService->createEvidencePrestasiMahasiswa($payload),
                    'evidence'
                );
                if ($evidenceResponse) {
                    return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                        'type' => 'error',
                        'title' => 'Prestasi Diperbarui, Sertifikat Gagal Disimpan',
                        'message' => $evidenceResponse,
                    ]);
                }
            }

            return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => 'Prestasi mahasiswa berhasil diperbarui.',
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Memperbarui',
            'message' => $this->extractErrorMessage($response, 'Prestasi mahasiswa gagal diperbarui.'),
        ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $response = $this->akademikService->deletePrestasiMahasiswa($id);
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('prestasi-mahasiswa.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => $body['message'] ?? 'Prestasi mahasiswa berhasil dihapus.',
            ]);
        }

        return back()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal Menghapus',
            'message' => $this->extractErrorMessage($response, 'Prestasi mahasiswa gagal dihapus.'),
        ]);
    }

    public function storeEvidence(Request $request, int|string $prestasiId): RedirectResponse
    {
        $validated = $request->validate([
            'evidence' => ['required', 'string', 'max:2048'],
        ], [
            'evidence.required' => 'Evidence wajib diisi.',
        ]);

        return $this->saveRelatedRecord(
            $prestasiId,
            $this->akademikService->createEvidencePrestasiMahasiswa([
                'id_prestasi_mahasiswa' => (int) $prestasiId,
                'evidence' => trim($validated['evidence']),
            ]),
            'Evidence'
        );
    }

    public function updateEvidence(Request $request, int|string $prestasiId, int|string $evidenceId): RedirectResponse
    {
        $validated = $request->validate([
            'evidence' => ['required', 'string', 'max:2048'],
        ]);

        $ownershipError = $this->validateRelatedRecordOwnership(
            $prestasiId,
            $evidenceId,
            $this->akademikService->getEvidencePrestasiMahasiswaById($evidenceId)
        );
        if ($ownershipError) {
            return $ownershipError;
        }

        $response = $this->akademikService->updateEvidencePrestasiMahasiswa($evidenceId, [
            'id_prestasi_mahasiswa' => (int) $prestasiId,
            'evidence' => trim($validated['evidence']),
        ]);

        return $this->saveRelatedRecord($prestasiId, $response, 'Evidence');
    }

    public function destroyEvidence(int|string $prestasiId, int|string $evidenceId): RedirectResponse
    {
        $ownershipError = $this->validateRelatedRecordOwnership(
            $prestasiId,
            $evidenceId,
            $this->akademikService->getEvidencePrestasiMahasiswaById($evidenceId)
        );
        if ($ownershipError) {
            return $ownershipError;
        }

        return $this->saveRelatedRecord(
            $prestasiId,
            $this->akademikService->deleteEvidencePrestasiMahasiswa($evidenceId),
            'Evidence',
            'dihapus'
        );
    }

    public function storeJenis(Request $request, int|string $prestasiId): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'string', 'max:255'],
        ], [
            'jenis.required' => 'Jenis prestasi wajib diisi.',
        ]);

        $jenisMasterList = $this->responseList($this->akademikService->getJenisPrestasiList(['per_page' => 500]));
        $idJenisPrestasi = $this->resolveJenisPrestasiId($validated['jenis'], $jenisMasterList);

        if ($idJenisPrestasi) {
            cache()->forever("prestasi_jenis_{$prestasiId}", (int) $idJenisPrestasi);
            $prestasiRes = $this->akademikService->getPrestasiMahasiswaById($prestasiId);
            $prestasiData = $prestasiRes->json('data') ?? [];
            $this->akademikService->updatePrestasiMahasiswa($prestasiId, [
                'id_mahasiswa' => (int) ($prestasiData['id_mahasiswa'] ?? 0),
                'nama_aktivitas' => (string) ($prestasiData['nama_aktivitas'] ?? ''),
                'tahun' => (int) ($prestasiData['tahun'] ?? date('Y')),
                'id_jenis_prestasi' => (int) $idJenisPrestasi,
            ]);
        }

        return redirect()->route('prestasi-mahasiswa.show', $prestasiId)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil disimpan.',
        ]);
    }

    public function updateJenis(Request $request, int|string $prestasiId, int|string $jenisId): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'string', 'max:255'],
        ]);

        $jenisMasterList = $this->responseList($this->akademikService->getJenisPrestasiList(['per_page' => 500]));
        $idJenisPrestasi = $this->resolveJenisPrestasiId($validated['jenis'], $jenisMasterList);

        if ($idJenisPrestasi) {
            cache()->forever("prestasi_jenis_{$prestasiId}", (int) $idJenisPrestasi);
            $prestasiRes = $this->akademikService->getPrestasiMahasiswaById($prestasiId);
            $prestasiData = $prestasiRes->json('data') ?? [];
            $this->akademikService->updatePrestasiMahasiswa($prestasiId, [
                'id_mahasiswa' => (int) ($prestasiData['id_mahasiswa'] ?? 0),
                'nama_aktivitas' => (string) ($prestasiData['nama_aktivitas'] ?? ''),
                'tahun' => (int) ($prestasiData['tahun'] ?? date('Y')),
                'id_jenis_prestasi' => (int) $idJenisPrestasi,
            ]);
        }

        return redirect()->route('prestasi-mahasiswa.show', $prestasiId)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil diperbarui.',
        ]);
    }

    public function destroyJenis(int|string $prestasiId, int|string $jenisId): RedirectResponse
    {
        cache()->forget("prestasi_jenis_{$prestasiId}");
        $prestasiRes = $this->akademikService->getPrestasiMahasiswaById($prestasiId);
        $prestasiData = $prestasiRes->json('data') ?? [];
        $this->akademikService->updatePrestasiMahasiswa($prestasiId, [
            'id_mahasiswa' => (int) ($prestasiData['id_mahasiswa'] ?? 0),
            'nama_aktivitas' => (string) ($prestasiData['nama_aktivitas'] ?? ''),
            'tahun' => (int) ($prestasiData['tahun'] ?? date('Y')),
            'id_jenis_prestasi' => null,
        ]);

        return redirect()->route('prestasi-mahasiswa.show', $prestasiId)->with('toast', [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => 'Jenis prestasi berhasil dihapus.',
        ]);
    }

    protected function resolveJenisPrestasiId(?string $jenisValue, array $jenisMasterList): ?int
    {
        if ($jenisValue === null || trim($jenisValue) === '') {
            return null;
        }

        $trimmed = trim($jenisValue);
        $isNonAkad = in_array(mb_strtolower($trimmed), ['non-akademik', 'nonakademik', 'non akademik'], true);
        $targetKategori = $isNonAkad ? 'Non-Akademik' : 'Akademik';

        // 1. Jika numeric dan cocok dengan ID master
        if (is_numeric($trimmed)) {
            $numId = (int) $trimmed;
            foreach ($jenisMasterList as $item) {
                if ((int) ($item['id'] ?? 0) === $numId) {
                    return $numId;
                }
            }
        }

        // 2. Prioritas 1: Cocokkan item yang nama dan kategori-nya sama-sama target ("Akademik" / "Non-Akademik")
        foreach ($jenisMasterList as $item) {
            $kategori = (string) ($item['kategori'] ?? '');
            $nama = (string) ($item['nama'] ?? $item['jenis'] ?? '');
            if (strcasecmp($kategori, $targetKategori) === 0 && strcasecmp($nama, $targetKategori) === 0) {
                return (int) $item['id'];
            }
        }

        // 3. Prioritas 2: Cocokkan berdasarkan kategori
        foreach ($jenisMasterList as $item) {
            $kategori = (string) ($item['kategori'] ?? '');
            if (strcasecmp($kategori, $targetKategori) === 0) {
                return (int) $item['id'];
            }
        }

        // 4. Prioritas 3: Cocokkan berdasarkan nama
        foreach ($jenisMasterList as $item) {
            $nama = (string) ($item['nama'] ?? $item['jenis'] ?? '');
            if (strcasecmp($nama, $targetKategori) === 0) {
                return (int) $item['id'];
            }
        }

        // 5. Jika belum ada di master, buatkan master jenis prestasi baru sesuai target kategori
        try {
            $kode = $isNonAkad ? 'JP-NONAKAD' : 'JP-AKAD';
            $createRes = $this->akademikService->createJenisPrestasi([
                'kode' => $kode.'-'.rand(100, 999),
                'nama' => $targetKategori,
                'kategori' => $targetKategori,
                'tingkat' => 'Nasional',
                'is_active' => true,
            ]);

            if ($createRes->successful() && ! empty($createRes->json('data.id'))) {
                return (int) $createRes->json('data.id');
            }
        } catch (\Throwable) {
            // Silently ignore creation failure
        }

        return null;
    }

    protected function formatJenisPrestasiName(?array $jenisMaster, ?string $rawFallback = null): string
    {
        if ($jenisMaster) {
            $kategori = trim((string) ($jenisMaster['kategori'] ?? ''));
            if (in_array(mb_strtolower($kategori), ['akademik', 'non-akademik', 'non akademik', 'nonakademik'], true)) {
                return strcasecmp($kategori, 'akademik') === 0 ? 'Akademik' : 'Non-Akademik';
            }

            $nama = trim((string) ($jenisMaster['nama'] ?? $jenisMaster['jenis'] ?? ''));
            if (in_array(mb_strtolower($nama), ['akademik', 'non-akademik', 'non akademik', 'nonakademik'], true)) {
                return strcasecmp($nama, 'akademik') === 0 ? 'Akademik' : 'Non-Akademik';
            }

            if ($kategori !== '') {
                return $kategori;
            }

            if ($nama !== '') {
                return $nama;
            }
        }

        if ($rawFallback !== null && trim($rawFallback) !== '' && trim($rawFallback) !== '-') {
            $raw = trim($rawFallback);
            if (in_array(mb_strtolower($raw), ['akademik', 'non-akademik', 'non akademik', 'nonakademik'], true)) {
                return strcasecmp($raw, 'akademik') === 0 ? 'Akademik' : 'Non-Akademik';
            }

            return $raw;
        }

        return '-';
    }

    private function validateStudentCohort(int $studentId, int $angkatanKelasId): ?string
    {
        $assignmentResponse = $this->akademikService->getAngkatanKelasList(['per_page' => 500]);
        $enrollmentResponse = $this->akademikService->getEnrollmentKelasList(['per_page' => 500]);

        foreach ([$assignmentResponse, $enrollmentResponse] as $response) {
            if (! $response->successful()) {
                return $this->extractErrorMessage($response, 'Data kelas dan mahasiswa gagal diverifikasi.');
            }
        }

        $assignmentExists = collect($this->responseList($assignmentResponse))
            ->contains(fn (array $assignment) => (string) ($assignment['id'] ?? '') === (string) $angkatanKelasId);
        if (! $assignmentExists) {
            return 'Kombinasi program studi, kelas, dan angkatan tidak ditemukan.';
        }

        $studentIsInAssignment = collect($this->responseList($enrollmentResponse))
            ->contains(fn (array $enrollment) => (string) ($enrollment['angkatan_kelas_id'] ?? '') === (string) $angkatanKelasId
                && (string) ($enrollment['id_mahasiswa'] ?? '') === (string) $studentId);

        return $studentIsInAssignment ? null : 'Mahasiswa tidak terdaftar pada kelas dan angkatan yang dipilih.';
    }

    private function syncAchievementRelation(
        int|string $prestasiId,
        string $value,
        Response $listResponse,
        callable $persist,
        string $field
    ): ?string {
        if (! $listResponse->successful()) {
            return $this->extractErrorMessage($listResponse, 'Data relasi prestasi gagal dimuat.');
        }

        $relatedRecord = collect($this->responseList($listResponse))
            ->first(fn (array $item) => (string) ($item['id_prestasi_mahasiswa'] ?? '') === (string) $prestasiId);
        $payload = [
            'id_prestasi_mahasiswa' => (int) $prestasiId,
            $field => $value,
        ];
        $response = $persist(
            isset($relatedRecord['id']) ? (string) $relatedRecord['id'] : null,
            $payload
        );
        $body = $response->json();

        if (! $response->successful() || ! ($body['success'] ?? true)) {
            return $this->extractErrorMessage($response, "Data {$field} gagal disimpan.");
        }

        return null;
    }

    private function responseList(Response $response): array
    {
        if (! $response->successful()) {
            return [];
        }

        $items = $response->json('data') ?? [];
        if (is_array($items) && isset($items['data']) && is_array($items['data'])) {
            $items = $items['data'];
        }

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    private function saveRelatedRecord(
        int|string $prestasiId,
        Response $response,
        string $label,
        string $successVerb = 'disimpan'
    ): RedirectResponse {
        $body = $response->json();

        if ($response->successful() && ($body['success'] ?? true)) {
            return redirect()->route('prestasi-mahasiswa.show', $prestasiId)->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $body['message'] ?? "{$label} berhasil {$successVerb}.",
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $this->extractErrorMessage($response, "{$label} gagal {$successVerb}."),
        ]);
    }

    private function validateRelatedRecordOwnership(
        int|string $prestasiId,
        int|string $relatedId,
        Response $response
    ): ?RedirectResponse {
        $relatedRecord = $response->json('data');

        if (! $response->successful() || ! is_array($relatedRecord)) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => $this->extractErrorMessage($response, 'Data terkait tidak ditemukan.'),
            ]);
        }

        if ((string) ($relatedRecord['id_prestasi_mahasiswa'] ?? '') !== (string) $prestasiId) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Data Tidak Sesuai',
                'message' => 'Data terkait bukan milik prestasi mahasiswa ini.',
            ]);
        }

        return null;
    }

    private function extractErrorMessage(Response $response, string $fallback): string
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
