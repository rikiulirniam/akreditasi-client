<?php

use App\Http\Controllers\Akreditasi\Superadmin\BuktiDokumenController;
use App\Http\Controllers\Akreditasi\Superadmin\DashboardController as SuperadminDashboard;
use App\Http\Controllers\Akreditasi\Superadmin\IndikatorController;
use App\Http\Controllers\Akreditasi\Superadmin\InstrumenAktifController;
use App\Http\Controllers\Akreditasi\Superadmin\InstrumenController;
use App\Http\Controllers\Akreditasi\Superadmin\KriteriaController;
use App\Http\Controllers\Akreditasi\Superadmin\LembagaAkreditasiController;
use App\Http\Controllers\Akreditasi\Superadmin\RubrikController;
use App\Http\Controllers\Akreditasi\Superadmin\SubkriteriaController;
use App\Http\Controllers\Akreditasi\Superadmin\VersiInstrumenController;
use App\Http\Controllers\AngkatanController;
use App\Http\Controllers\AngkatanKelasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CplController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenAssignmentController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\KaprodiController;
use App\Http\Controllers\KegiatanMahasiswaController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KerjaSamaController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\LaporanAkhirController;
use App\Http\Controllers\LuaranController;
use App\Http\Controllers\LulusanController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\NilaiMahasiswaController;
use App\Http\Controllers\PendidikanController;
use App\Http\Controllers\PenelitianPkmController;
use App\Http\Controllers\PerguruanTinggiController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PrestasiMahasiswaController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\ReviewerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SertifikasiController;
use App\Http\Controllers\SpmiController;
use App\Http\Controllers\TahunAkademikController;
use App\Http\Controllers\TenagaKependidikanController;
use App\Http\Controllers\UppsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ValidasiMonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (session()->has('access_token')) {
        return redirect()->route('dashboard');
        $user = session('user', []);
        $role = strtolower((string) ($user['role'] ?? $user['role_name'] ?? ($user['roles'][0]['name'] ?? '')));

        if (str_contains($role, 'kaprodi')) {
            return redirect()->route('kaprodi.dashboard');
        }

        if (str_contains($role, 'dosen')) {
            return redirect()->to('/dosen/my-assignments');
        }

        if (str_contains($role, 'reviewer')) {
            return redirect()->route('reviewer.dashboard');
        }

        if (str_contains($role, 'admin') || str_contains($role, 'superadmin') || str_contains($role, 'administrator')) {
            return redirect('/superadmin');
        }

        return redirect('/superadmin');
    }

    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public Read-Only Access untuk Asesor Eksternal (Token Link)
Route::get('/public/evidence/{token}', [SpmiController::class, 'publicEvidenceOverview'])->name('spmi.public-overview');

Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::middleware('auth.akademik')->group(function () {
    // ... existing routes ...

    // ----- MITRA MODULE -----
    Route::get('/mitra', [MitraController::class, 'index'])->name('mitra.index');
    Route::get('/mitra/create', [MitraController::class, 'create'])->name('mitra.create');
    Route::post('/mitra', [MitraController::class, 'store'])->name('mitra.store');

    Route::get('/mitra/{id}', [MitraController::class, 'show'])->name('mitra.show');
    Route::get('/mitra/{id}/edit', [MitraController::class, 'edit'])->name('mitra.edit');
    Route::put('/mitra/{id}', [MitraController::class, 'update'])->name('mitra.update');

    Route::delete('/mitra/{id}', [MitraController::class, 'destroy'])->name('mitra.destroy');
    // ------------------------
    Route::post('/auth/refresh-token', [AuthController::class, 'refreshToken'])->name('auth.refresh-token');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reviewer/dashboard', [ReviewerController::class, 'dashboard'])->name('reviewer.dashboard');

    // ==========================================
    // PENELITIAN & PKM
    // ==========================================

    Route::middleware('tridharma.access')->group(function () {
        foreach (['penelitian', 'pkm'] as $slug) {
            Route::get("/{$slug}", [PenelitianPkmController::class, 'index'])
                ->name("{$slug}.index");

            Route::get("/{$slug}/export", [PenelitianPkmController::class, 'export'])
                ->name("{$slug}.export");

            Route::get("/{$slug}/{id}", [PenelitianPkmController::class, 'show'])
                ->whereNumber('id')
                ->name("{$slug}.show");

            Route::middleware('role:administrator')->group(function () use ($slug) {
                Route::get("/{$slug}/create", [PenelitianPkmController::class, 'create'])
                    ->name("{$slug}.create");

                Route::post("/{$slug}", [PenelitianPkmController::class, 'store'])
                    ->name("{$slug}.store");

                Route::get("/{$slug}/{id}/edit", [PenelitianPkmController::class, 'edit'])
                    ->whereNumber('id')
                    ->name("{$slug}.edit");

                Route::put("/{$slug}/{id}", [PenelitianPkmController::class, 'update'])
                    ->whereNumber('id')
                    ->name("{$slug}.update");

                Route::delete("/{$slug}/{id}", [PenelitianPkmController::class, 'destroy'])
                    ->whereNumber('id')
                    ->name("{$slug}.destroy");
                Route::get("/{$slug}/mahasiswa", [PenelitianPkmController::class, 'cariMahasiswa'])->name("{$slug}.mahasiswa");
            });
        }
        Route::get('/penelitian-pkm', [PenelitianPkmController::class, 'index'])->name('penelitian-pkm.index');

        // Luaran per jenis kegiatan dan kategori.
        Route::get('/{jenis}/luaran/create', [LuaranController::class, 'create'])
            ->where('jenis', 'penelitian|pkm')
            ->name('luaran.create');
        Route::post('/{jenis}/luaran', [LuaranController::class, 'store'])
            ->where('jenis', 'penelitian|pkm')
            ->name('luaran.tridharma.store');
        Route::get('/{jenis}/luaran/{kategori}/{id}', [LuaranController::class, 'show'])
            ->where([
                'jenis' => 'penelitian|pkm',
                'kategori' => 'artikel|buku|hki|seminar',
                'id' => '[0-9]+',
            ])
            ->name('luaran.tridharma.show');
        Route::get('/{jenis}/luaran/{kategori}/export', [LuaranController::class, 'export'])
            ->where([
                'jenis' => 'penelitian|pkm',
                'kategori' => 'artikel|buku|hki|seminar',
            ])
            ->name('luaran.tridharma.export');
        Route::get('/{jenis}/luaran/{kategori?}', [LuaranController::class, 'index'])
            ->where([
                'jenis' => 'penelitian|pkm',
                'kategori' => 'artikel|buku|hki|seminar',
            ])
            ->name('luaran.tridharma.index');
    });

    Route::get('/reviewer/penilaian', [ReviewerController::class, 'assessments'])->name('reviewer.assessments');
    Route::get('/reviewer/penilaian/{projectId}', [ReviewerController::class, 'assessmentDetail'])->name('reviewer.assessment-detail');
    Route::post('/reviewer/penilaian/{projectId}/indikator/{indicatorId}', [ReviewerController::class, 'saveAssessment'])->name('reviewer.assessment-save');
    Route::get('/reviewer/project/{projectId}/review-summary', [ReviewerController::class, 'showReviewSummary'])->name('reviewer.review-summary');
    Route::post('/reviewer/self-assessment/{assessmentId}/penjelasan-prodi', [ReviewerController::class, 'storePenjelasanProdi'])->name('reviewer.penjelasan-prodi');

    Route::prefix('kaprodi')->name('kaprodi.')->group(function () {
        Route::get('/dashboard', [KaprodiController::class, 'dashboard'])->name('dashboard');
        Route::get('/project', [KaprodiController::class, 'project'])->name('project');
        Route::post('/project', [KaprodiController::class, 'storeProject'])->name('project.store');
        Route::post('/project/quick-create', [KaprodiController::class, 'quickCreateProject'])->name('project.quick-create');
        Route::get('/project/{id}/readiness', [KaprodiController::class, 'projectReadiness'])->name('project.readiness');
        Route::get('/project/{id}/scoring-simulation', [KaprodiController::class, 'scoringSimulation'])->name('project.scoring-simulation');
        Route::put('/project/{id}', [KaprodiController::class, 'updateProject'])->name('project.update');
        Route::match(['patch', 'post'], '/project/{id}/status', [KaprodiController::class, 'updateStatusProject'])->name('project.update-status');
        Route::delete('/project/{id}', [KaprodiController::class, 'destroyProject'])->name('project.destroy');
        Route::get('/project/detail/{id?}', [KaprodiController::class, 'projectDetail'])->name('project.detail');
        Route::get('/narasi', [KaprodiController::class, 'narasi'])->name('narasi');
        Route::get('/project/{project_id}/data-summary', [KaprodiController::class, 'dataSummary'])->name('project.data-summary');
        Route::get('/project/{id}/composite-overview', [KaprodiController::class, 'compositeOverview'])->name('project.composite-overview');
        Route::get('/project/{id}/indicators', [KaprodiController::class, 'projectIndicators'])->name('project.indicators');
        Route::get('/project/{projectId}/subkriteria/{subkriteriaId}/narasi-template', [KaprodiController::class, 'subkriteriaNarrativeTemplate'])->name('subkriteria.narrative-template');
        Route::put('/project/{projectId}/subkriteria/{subkriteriaId}/narasi', [KaprodiController::class, 'updateSubkriteriaNarrative'])->name('subkriteria.narrative.update');
        Route::get('/penilaian', [ReviewerController::class, 'assessments'])->name('assessments');
        Route::get('/penilaian/{projectId}', [ReviewerController::class, 'assessmentDetail'])->name('assessment-detail');
        Route::post('/penilaian/{projectId}/indikator/{indicatorId}', [ReviewerController::class, 'saveAssessment'])->name('assessment-save');

        Route::get('/plotting', [KaprodiController::class, 'plotting'])->name('plotting');
        Route::post('/plotting', [KaprodiController::class, 'storePlotting'])->name('plotting.store');
    });

    // ==========================================
    // MODUL DOSEN (PENUGASAN TIM & EVIDENCE)
    // ==========================================
    Route::middleware('tridharma.access')->group(function () {
        Route::get('/dosen/my-assignments', [DosenAssignmentController::class, 'myAssignments'])->name('dosen.my-assignments');
        Route::post('/dosen/evidence', [DosenAssignmentController::class, 'storeEvidence'])->name('dosen.evidence.store');
    });

    // ==========================================
    // NARASI PER INDIKATOR & AUTO EVIDENCE (API v1)
    // Dipakai bersama oleh Kaprodi/Administrator dan dosen PJ/PIC.
    // ==========================================
    Route::prefix('akreditasi')->name('akreditasi.')->group(function () {
        Route::get('/projects/{projectId}/indicators/{indicatorId}/narasi-template', [KaprodiController::class, 'indikatorNarrativeTemplate'])
            ->name('indikator.narrative-template');
        Route::put('/projects/{projectId}/indicators/{indicatorId}/narasi', [KaprodiController::class, 'updateIndikatorNarrative'])
            ->name('indikator.narrative.update');
        Route::get('/projects/{projectId}/indicators/{indicatorId}/auto-evidence', [KaprodiController::class, 'autoEvidence'])
            ->name('indikator.auto-evidence');
        Route::post('/projects/{projectId}/auto-evidence/attach', [KaprodiController::class, 'attachAutoEvidence'])
            ->name('auto-evidence.attach');
        Route::post('/projects/{projectId}/auto-evidence/refresh', [KaprodiController::class, 'refreshAutoEvidence'])
            ->name('auto-evidence.refresh');
    });

    // ==========================================
    // MODUL PERGURUAN TINGGI & KELEMBAGAAN
    // ==========================================
    Route::middleware('permission:perguruan_tinggi.read')->get('/perguruan-tinggi', [PerguruanTinggiController::class, 'index'])->name('perguruan-tinggi.index');
    Route::middleware('permission:perguruan_tinggi.update')->put('/perguruan-tinggi/{id}', [PerguruanTinggiController::class, 'update'])->name('perguruan-tinggi.update');
    Route::middleware('permission:prodi')->resource('prodi', ProdiController::class);
    Route::middleware('permission:upps')->resource('upps', UppsController::class);
    Route::get('/upps/{id}/anggota', [UppsController::class, 'anggota'])->name('upps.anggota');
    Route::post('/upps/{id}/anggota', [UppsController::class, 'storeAnggota'])->name('upps.anggota.store');
    Route::put('/upps/{id}/anggota/{anggotaId}', [UppsController::class, 'updateAnggota'])->name('upps.anggota.update');
    Route::delete('/upps/{id}/anggota/{anggotaId}', [UppsController::class, 'destroyAnggota'])->name('upps.anggota.destroy');

    // ==========================================
    // MODUL PENGGUNA, PERAN, & HAK AKSES
    // ==========================================
    Route::middleware('permission:user')->resource('users', UserController::class);
    Route::middleware('permission:role')->resource('roles', RoleController::class)->except(['show']);
    Route::middleware('permission:permission.update')->put('/permissions/module/{module}', [PermissionController::class, 'updateModule'])->name('permissions.update-module');
    Route::middleware('permission:permission.delete')->delete('/permissions/module/{module}', [PermissionController::class, 'destroyModule'])->name('permissions.destroy-module');
    Route::middleware('permission:permission')->resource('permissions', PermissionController::class)->except(['show']);

    // ==========================================
    // MODUL KEMAHASISWAAN & KELAS
    // ==========================================
    Route::middleware('permission:angkatan')->resource('angkatan', AngkatanController::class);
    Route::middleware('permission:angkatan.update')->put('/angkatan/{angkatan}/kurikulum', [AngkatanController::class, 'assignKurikulum'])->name('angkatan.kurikulum.update');
    Route::middleware('permission:angkatan_kelas')->resource('angkatan-kelas', AngkatanKelasController::class)->only(['store', 'update', 'destroy']);
    Route::middleware('permission:kelas')->resource('kelas', KelasController::class);
    Route::middleware('permission:kelas.update,enrollment_mata_kuliah.create')->post('/kelas/{id}/mata-kuliah', [KelasController::class, 'storeMataKuliah'])->name('kelas.mata-kuliah.store');
    Route::middleware('permission:kelas.update,enrollment_mata_kuliah.create')->post('/kelas/{id}/sync-mata-kuliah', [KelasController::class, 'syncMataKuliah'])->name('kelas.mata-kuliah.sync');
    Route::middleware('permission:kelas.update,enrollment_kelas.create')->post('/kelas/{id}/mahasiswa', [KelasController::class, 'storeMahasiswa'])->name('kelas.mahasiswa.store');
    Route::middleware('permission:kelas.update,enrollment_kelas.create')->post('/kelas/{id}/mahasiswa/import', [KelasController::class, 'importMahasiswa'])->name('kelas.mahasiswa.import');
    Route::middleware('permission:kelas.read')->get('/kelas/{id}/mahasiswa/template', [KelasController::class, 'downloadMahasiswaTemplate'])->name('kelas.mahasiswa.template');
    Route::middleware('permission:kelas.update,enrollment_kelas.delete')->delete('/kelas/{id}/mahasiswa/{enrollmentId}', [KelasController::class, 'destroyMahasiswa'])->name('kelas.mahasiswa.destroy');
    Route::middleware('permission:kelas.update,enrollment_mata_kuliah.update')->put('/kelas/{id}/mata-kuliah/{enrollmentId}', [KelasController::class, 'updateMataKuliah'])->name('kelas.mata-kuliah.update');
    Route::middleware('permission:kelas.update,mata_kuliah_angkatan_kelas.delete')->delete('/kelas/{id}/mata-kuliah/{mkAkId}', [KelasController::class, 'destroyMataKuliah'])->name('kelas.mata-kuliah.destroy');
    Route::middleware('permission:kelas.update,enrollment_mata_kuliah.update')->post('/kelas/{id}/mata-kuliah/{enrollmentId}/bukti', [KelasController::class, 'storeBuktiPembelajaran'])->name('kelas.mata-kuliah.bukti.store');
    Route::middleware('permission:kelas.update,enrollment_mata_kuliah.update')->delete('/kelas/{id}/mata-kuliah/{enrollmentId}/bukti/{buktiId}', [KelasController::class, 'destroyBuktiPembelajaran'])->name('kelas.mata-kuliah.bukti.destroy');
    Route::middleware('permission:mahasiswa')->resource('mahasiswa', MahasiswaController::class);
    Route::middleware('permission:prestasi_mahasiswa')->resource('prestasi-mahasiswa', PrestasiMahasiswaController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::middleware('permission:evidence_prestasi_mahasiswa.create')->post('/prestasi-mahasiswa/{prestasiId}/evidence', [PrestasiMahasiswaController::class, 'storeEvidence'])->name('prestasi-mahasiswa.evidence.store');
    Route::middleware('permission:evidence_prestasi_mahasiswa.update')->put('/prestasi-mahasiswa/{prestasiId}/evidence/{evidenceId}', [PrestasiMahasiswaController::class, 'updateEvidence'])->name('prestasi-mahasiswa.evidence.update');
    Route::middleware('permission:evidence_prestasi_mahasiswa.delete')->delete('/prestasi-mahasiswa/{prestasiId}/evidence/{evidenceId}', [PrestasiMahasiswaController::class, 'destroyEvidence'])->name('prestasi-mahasiswa.evidence.destroy');
    Route::middleware('permission:jenis_prestasi.create')->post('/prestasi-mahasiswa/{prestasiId}/jenis', [PrestasiMahasiswaController::class, 'storeJenis'])->name('prestasi-mahasiswa.jenis.store');
    Route::middleware('permission:jenis_prestasi.update')->put('/prestasi-mahasiswa/{prestasiId}/jenis/{jenisId}', [PrestasiMahasiswaController::class, 'updateJenis'])->name('prestasi-mahasiswa.jenis.update');
    Route::middleware('permission:jenis_prestasi.delete')->delete('/prestasi-mahasiswa/{prestasiId}/jenis/{jenisId}', [PrestasiMahasiswaController::class, 'destroyJenis'])->name('prestasi-mahasiswa.jenis.destroy');
    Route::post('/mahasiswa/{mahasiswa}/status', [MahasiswaController::class, 'storeStatus'])->name('mahasiswa.status.store');
    Route::put('/mahasiswa/{mahasiswa}/status/{statusId}', [MahasiswaController::class, 'updateStatus'])->name('mahasiswa.status.update');
    Route::delete('/mahasiswa/{mahasiswa}/status/{statusId}', [MahasiswaController::class, 'destroyStatus'])->name('mahasiswa.status.destroy');
    Route::middleware('permission:prestasi_mahasiswa.create')->post('/mahasiswa/{mahasiswa}/prestasi', [MahasiswaController::class, 'storePrestasi'])->name('mahasiswa.prestasi.store');
    Route::middleware('permission:prestasi_mahasiswa.delete')->delete('/mahasiswa/{mahasiswa}/prestasi/{prestasiId}', [MahasiswaController::class, 'destroyPrestasi'])->name('mahasiswa.prestasi.destroy');
    Route::resource('kegiatan-mahasiswa', KegiatanMahasiswaController::class);
    Route::get('/lulusan/dashboard', [LulusanController::class, 'dashboard'])->name('lulusan.dashboard');
    Route::get('/lulusan', [LulusanController::class, 'index'])->name('lulusan.index');
    Route::get('/lulusan/{id}/edit', [LulusanController::class, 'edit'])->name('lulusan.edit');
    Route::put('/lulusan/{id}', [LulusanController::class, 'update'])->name('lulusan.update');
    Route::get('/lulusan/{nim}', [LulusanController::class, 'show'])->name('lulusan.show');

    Route::get('/kemahasiswaan/jenis-prestasi', [MahasiswaController::class, 'jenisPrestasi'])->name('kemahasiswaan.jenis-prestasi.index');
    Route::post('/kemahasiswaan/jenis-prestasi', [MahasiswaController::class, 'storeJenisPrestasi'])->name('kemahasiswaan.jenis-prestasi.store');
    Route::put('/kemahasiswaan/jenis-prestasi/{id}', [MahasiswaController::class, 'updateJenisPrestasi'])->name('kemahasiswaan.jenis-prestasi.update');
    Route::delete('/kemahasiswaan/jenis-prestasi/{id}', [MahasiswaController::class, 'destroyJenisPrestasi'])->name('kemahasiswaan.jenis-prestasi.destroy');

    // ==========================================
    // MODUL AKADEMIK, KURIKULUM, & MATA KULIAH
    // ==========================================
    Route::middleware('permission:mata_kuliah')->resource('mata-kuliah', MataKuliahController::class);
    Route::middleware('permission:mata_kuliah.update,enrollment_mata_kuliah.update')->put('/mata-kuliah-enrollment/{enrollmentId}/evidence', [MataKuliahController::class, 'updateEvidence'])->name('mata-kuliah.update-evidence');
    Route::middleware('permission:mata_kuliah.update,enrollment_mata_kuliah.update')->patch('/mata-kuliah/{mataKuliahId}/kelas/{angkatanKelasId}/link-nilai', [MataKuliahController::class, 'updateNilaiLink'])->name('mata-kuliah.update-grade-link');
    Route::middleware('permission:mata_kuliah.update,enrollment_mata_kuliah.update')->patch('/mata-kuliah/{mataKuliahId}/kelas/{angkatanKelasId}/link-evidence', [MataKuliahController::class, 'updateEvidenceLink'])->name('mata-kuliah.update-grade-evidence');

    Route::middleware('permission:tahun_akademik')->resource('tahun-akademik', TahunAkademikController::class);
    Route::middleware('permission:tahun_akademik.read')->get('/tahun-akademik/{id}/kelas', [TahunAkademikController::class, 'daftarKelas'])->name('tahun-akademik.kelas');
    Route::middleware('permission:kelas.read')->get('/tahun-akademik/{id}/kelas/{kelasId}', [TahunAkademikController::class, 'detailKelas'])->name('tahun-akademik.detail-kelas');
    Route::middleware('permission:tahun_akademik.update')->get('/tahun-akademik/{id}/preview-naik-tingkat', [TahunAkademikController::class, 'previewNaikTingkat'])->name('tahun-akademik.preview-naik-tingkat');
    Route::middleware('permission:tahun_akademik.update')->post('/tahun-akademik/{id}/naik-tingkat', [TahunAkademikController::class, 'naikTingkat'])->name('tahun-akademik.naik-tingkat');

    Route::middleware('permission:kurikulum')->resource('kurikulum', KurikulumController::class);
    Route::middleware('permission:kurikulum.update')->post('/kurikulum/{kurikulum}/semester', [KurikulumController::class, 'storeSemester'])->name('kurikulum.semester.store');
    Route::middleware('permission:kurikulum.update')->put('/kurikulum/{kurikulum}/semester/{semester}', [KurikulumController::class, 'updateSemester'])->name('kurikulum.semester.update');
    Route::middleware('permission:kurikulum.update')->delete('/kurikulum/{kurikulum}/semester/{semester}', [KurikulumController::class, 'destroySemester'])->name('kurikulum.semester.destroy');
    Route::middleware('permission:kurikulum.update,mata_kuliah.create')->post('/kurikulum/{kurikulum}/semester/{semester}/mata-kuliah', [KurikulumController::class, 'storeMataKuliahSemester'])->name('kurikulum.semester.mata-kuliah.store');
    Route::middleware('permission:kurikulum.update')->put('kurikulum/{kurikulum}/cpl-mata-kuliah', [KurikulumController::class, 'updateMataKuliahCpl'])->name('kurikulum.update-mk-cpl');
    Route::middleware('permission:cpl')->resource('cpl', CplController::class);

    // ==========================================
    // MODUL NILAI MAHASISWA & AKADEMIK
    // ==========================================
    Route::middleware('permission:nilai_mahasiswa.read')->get('/nilai-mahasiswa', [NilaiMahasiswaController::class, 'index'])->name('nilai-mahasiswa.index');
    Route::middleware('permission:nilai_mahasiswa.read')->get('/nilai-mahasiswa/kelas/{mkAkId}', [NilaiMahasiswaController::class, 'batchForm'])->name('nilai-mahasiswa.batch-form');
    Route::middleware('permission:nilai_mahasiswa.create')->post('/nilai-mahasiswa/kelas/{mkAkId}/batch', [NilaiMahasiswaController::class, 'batchStore'])->name('nilai-mahasiswa.batch-store');
    Route::middleware('permission:nilai_mahasiswa.read')->get('/nilai-mahasiswa/template', [NilaiMahasiswaController::class, 'downloadTemplate'])->name('nilai-mahasiswa.template');
    Route::middleware('permission:nilai_mahasiswa.create')->post('/nilai-mahasiswa/import', [NilaiMahasiswaController::class, 'import'])->name('nilai-mahasiswa.import');
    Route::middleware('permission:nilai_mahasiswa.create')->post('/nilai-mahasiswa', [NilaiMahasiswaController::class, 'store'])->name('nilai-mahasiswa.store');
    Route::middleware('permission:nilai_mahasiswa.update')->put('/nilai-mahasiswa/{id}', [NilaiMahasiswaController::class, 'update'])->name('nilai-mahasiswa.update');
    Route::middleware('permission:nilai_mahasiswa.delete')->delete('/nilai-mahasiswa/{id}', [NilaiMahasiswaController::class, 'destroy'])->name('nilai-mahasiswa.destroy');
    Route::middleware('permission:nilai_mahasiswa.read')->get('/nilai-mahasiswa/khs/{mahasiswaId}', [NilaiMahasiswaController::class, 'khs'])->name('nilai-mahasiswa.khs');
    Route::middleware('permission:nilai_mahasiswa.read')->get('/nilai-mahasiswa/transkrip/{mahasiswaId}', [NilaiMahasiswaController::class, 'transkrip'])->name('nilai-mahasiswa.transkrip');

    // ==========================================
    // MODUL DOSEN & SDM
    // ==========================================
    Route::middleware('tridharma.access')->group(function () {
        Route::get('/dosen/template', [DosenController::class, 'template'])->name('dosen.template');
        Route::get('/dosen/export', [DosenController::class, 'export'])->name('dosen.export');
        Route::post('/dosen/import', [DosenController::class, 'import'])->name('dosen.import');
        Route::patch('/dosen/{dosen}/status', [DosenController::class, 'updateStatus'])->name('dosen.updateStatus');
        Route::resource('dosen', DosenController::class)->only(['index', 'store', 'show']);
        Route::get('/dosen/{dosenId}/pendidikan', function ($dosenId) {
            return redirect()->route('pendidikan.index', ['id_dosen' => $dosenId]);
        })->name('dosen.pendidikan.index');
        Route::post('/dosen/{dosenId}/pendidikan', [DosenController::class, 'storePendidikan'])->name('dosen.pendidikan.store');
        Route::get('/dosen/{dosenId}/sertifikasi', function ($dosenId) {
            return redirect()->route('sertifikasi.index', ['tipe_pemilik' => 'dosen', 'id_dosen' => $dosenId]);
        })->name('dosen.sertifikasi.index');

        // ==========================================
        // MODUL TRI DHARMA: LUARAN (Publikasi, HKI, Buku)
        // ==========================================
        Route::get('/luaran/{kategori?}', [LuaranController::class, 'legacyIndex'])->name('luaran.index');
        Route::get('/luaran/{kategori}/export', [LuaranController::class, 'legacyExport'])
            ->where('kategori', 'artikel|buku|hki|seminar')
            ->name('luaran.export');
        Route::post('/luaran', [LuaranController::class, 'store'])->name('luaran.store');
        Route::put('/luaran/{id}', [LuaranController::class, 'update'])->name('luaran.update');
        Route::delete('/luaran/{id}', [LuaranController::class, 'destroy'])->name('luaran.destroy');

        // Modul Sertifikasi
        Route::get('/sertifikasi', [SertifikasiController::class, 'index'])->name('sertifikasi.index');
        Route::get('/sertifikasi/create', [SertifikasiController::class, 'create'])->name('sertifikasi.create');
        Route::post('/sertifikasi', [SertifikasiController::class, 'store'])->name('sertifikasi.store');
        Route::get('/sertifikasi/{sertifikasi}/edit', [SertifikasiController::class, 'edit'])->whereNumber('sertifikasi')->name('sertifikasi.edit');
        Route::put('/sertifikasi/{sertifikasi}', [SertifikasiController::class, 'update'])->whereNumber('sertifikasi')->name('sertifikasi.update');
        Route::delete('/sertifikasi/{sertifikasi}', [SertifikasiController::class, 'destroy'])->whereNumber('sertifikasi')->name('sertifikasi.destroy');
        Route::get('/sertifikasi/{sertifikasi}', [SertifikasiController::class, 'show'])->whereNumber('sertifikasi')->name('sertifikasi.show');

    });

    Route::middleware('tridharma.access')->group(function () {
        Route::get('/kerja-sama', [KerjaSamaController::class, 'index'])->name('kerja-sama.index');
        Route::post('/kerja-sama', [KerjaSamaController::class, 'store'])->name('kerja-sama.store');
        Route::get('/kerja-sama/{id}/edit', [KerjaSamaController::class, 'edit'])->whereNumber('id')->name('kerja-sama.edit');
        Route::put('/kerja-sama/{id}', [KerjaSamaController::class, 'update'])->whereNumber('id')->name('kerja-sama.update');
        Route::delete('/kerja-sama/{id}', [KerjaSamaController::class, 'destroy'])->whereNumber('id')->name('kerja-sama.destroy');
        Route::get('/kerja-sama/{id}', [KerjaSamaController::class, 'show'])->whereNumber('id')->name('kerja-sama.show');

        // Modul Evidence (Kelompok 2: SDM & Tri Dharma)
        Route::get('/evidence', [EvidenceController::class, 'index'])->name('evidence.index');
        Route::get('/evidence/open', [EvidenceController::class, 'open'])->name('evidence.open');
        Route::post('/evidence', [EvidenceController::class, 'store'])->name('evidence.store');
        Route::get('/evidence/{id}', [EvidenceController::class, 'show'])->whereNumber('id')->name('evidence.show');
        Route::put('/evidence/{id}', [EvidenceController::class, 'update'])->whereNumber('id')->name('evidence.update');
        Route::post('/evidence/{id}/ganti-link', [EvidenceController::class, 'updateLink'])->whereNumber('id')->name('evidence.update-link');
        Route::post('/evidence/{id}/validasi', [EvidenceController::class, 'validasi'])->whereNumber('id')->name('evidence.validasi');
        Route::get('/evidence/{id}/download', [EvidenceController::class, 'download'])->whereNumber('id')->name('evidence.download');
        Route::delete('/evidence/{id}', [EvidenceController::class, 'destroy'])->whereNumber('id')->name('evidence.destroy');
    });

    // Modul Tenaga Kependidikan
    Route::resource('tenaga-kependidikan', TenagaKependidikanController::class);
    Route::get('/tenaga-pendidikan', [TenagaKependidikanController::class, 'index'])->name('tenaga-pendidikan.index');
    Route::get('/tenaga-pendidikan/{tenaga_kependidikan}', [TenagaKependidikanController::class, 'show'])->name('tenaga-pendidikan.show');
    Route::post('/tenaga-pendidikan/{tendikId}/sertifikasi', [TenagaKependidikanController::class, 'storeSertifikasi'])->name('tenaga-pendidikan.sertifikasi.store');
    Route::put('/tenaga-pendidikan/{tendikId}/sertifikasi/{sertifikasiId}', [TenagaKependidikanController::class, 'updateSertifikasi'])->name('tenaga-pendidikan.sertifikasi.update');
    Route::delete('/tenaga-pendidikan/{tendikId}/sertifikasi/{sertifikasiId}', [TenagaKependidikanController::class, 'destroySertifikasi'])->name('tenaga-pendidikan.sertifikasi.destroy');
    Route::post('/tenaga-kependidikan/{tendikId}/sertifikasi', [TenagaKependidikanController::class, 'storeSertifikasi'])->name('tenaga-kependidikan.sertifikasi.store');
    Route::delete('/tenaga-kependidikan/{tendikId}/sertifikasi/{sertifikasiId}', [TenagaKependidikanController::class, 'destroySertifikasi'])->name('tenaga-kependidikan.sertifikasi.destroy');
    Route::get('/tenaga-kependidikan/{tendikId}/sertifikasi', function ($tendikId) {
        return redirect()->route('sertifikasi.index', ['tipe_pemilik' => 'tendik', 'id_tendik' => $tendikId]);
    })->name('tenaga-kependidikan.sertifikasi.index');
    Route::get('/tenaga-pendidikan/{tendikId}/sertifikasi', function ($tendikId) {
        return redirect()->route('sertifikasi.index', ['tipe_pemilik' => 'tendik', 'id_tendik' => $tendikId]);
    })->name('tenaga-pendidikan.sertifikasi.index');
    Route::get('/tenaga-kependidikan/{tendikId}/pendidikan', function ($tendikId) {
        return redirect()->route('pendidikan.index', ['id_tendik' => $tendikId]);
    })->name('tenaga-kependidikan.pendidikan.index');
    Route::get('/tenaga-pendidikan/{tendikId}/pendidikan', function ($tendikId) {
        return redirect()->route('pendidikan.index', ['id_tendik' => $tendikId]);
    })->name('tenaga-pendidikan.pendidikan.index');
    Route::post('/tenaga-kependidikan/{tendikId}/pendidikan', [TenagaKependidikanController::class, 'storePendidikan'])->name('tenaga-kependidikan.pendidikan.store');
    Route::post('/tenaga-pendidikan/{tendikId}/pendidikan', [TenagaKependidikanController::class, 'storePendidikan'])->name('tenaga-pendidikan.pendidikan.store');

    // Modul Pendidikan
    Route::resource('pendidikan', PendidikanController::class);

    // ==========================================
    // MODUL VALIDASI, SPMI & LAPORAN AKHIR
    // ==========================================
    Route::get('/validasi-monitoring', [ValidasiMonitoringController::class, 'index'])->name('validasi-monitoring.index');
    Route::post('/validasi-monitoring/status', [ValidasiMonitoringController::class, 'updateStatus'])->name('validasi-monitoring.update-status');

    Route::get('/spmi/tindak-lanjut', [SpmiController::class, 'tindakLanjut'])->name('spmi.tindak-lanjut');
    Route::post('/spmi/tindak-lanjut', [SpmiController::class, 'storeTindakLanjut'])->name('spmi.tindak-lanjut.store');
    Route::get('/spmi/evidence', [SpmiController::class, 'evidenceSpmi'])->name('spmi.evidence');
    Route::post('/spmi/evidence', [SpmiController::class, 'storeEvidence'])->name('spmi.evidence.store');
    Route::put('/spmi/evidence/{id}', [SpmiController::class, 'updateEvidence'])->name('spmi.evidence.update');
    Route::get('/spmi/overview/{id?}', [SpmiController::class, 'evidenceOverview'])->name('spmi.overview');

    Route::get('/laporan-akhir', [LaporanAkhirController::class, 'index'])->name('laporan-akhir.index');
    Route::get('/laporan-akhir/download', [LaporanAkhirController::class, 'download'])->name('laporan-akhir.download');
});

// =====================================================================
// ROUTE MODUL AKREDITASI (SUPERADMIN)
// =====================================================================

Route::prefix('pages')->name('akreditasi.superadmin.')->group(function () {
    Route::get('/superadmin', [SuperadminDashboard::class, 'index'])->name('dashboard');
    Route::get('/superadmin/dashboard', [SuperadminDashboard::class, 'index']);
    Route::get('/superadmin/instrumen-aktif', [InstrumenAktifController::class, 'index'])
        ->name('instrumen_aktif');

    // Master Data Akreditasi - Level 1: Lembaga
    Route::get('/superadmin/lembaga-akreditasi', [LembagaAkreditasiController::class, 'index'])->name('lembaga_akreditasi');
    Route::post('/superadmin/lembaga-akreditasi', [LembagaAkreditasiController::class, 'store'])->name('lembaga_akreditasi.store');
    Route::put('/superadmin/lembaga-akreditasi/{id}', [LembagaAkreditasiController::class, 'update'])->name('lembaga_akreditasi.update');
    Route::delete('/superadmin/lembaga-akreditasi/{id}', [LembagaAkreditasiController::class, 'destroy'])->name('lembaga_akreditasi.destroy');

    // Master Data Akreditasi - Level 2: Detail Lembaga -> Daftar Versi Instrumen
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}', [VersiInstrumenController::class, 'index'])->name('versi_instrumen');
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/versi', [VersiInstrumenController::class, 'index']);
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/versi-instrumen', [VersiInstrumenController::class, 'store'])->name('versi_instrumen.store');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/versi', [VersiInstrumenController::class, 'store']);
    Route::put('/superadmin/versi-instrumen/{id}', [VersiInstrumenController::class, 'update'])->name('versi_instrumen.update');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId}', [VersiInstrumenController::class, 'update']);
    Route::patch('/superadmin/versi-instrumen/{id}/aktifkan', [VersiInstrumenController::class, 'activate'])->name('versi_instrumen.aktifkan');
    Route::delete('/superadmin/versi-instrumen/{id}', [VersiInstrumenController::class, 'destroy'])->name('versi_instrumen.destroy');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId}', [VersiInstrumenController::class, 'destroy']);

    // Standalone & backward compatibility routes for versi_instrumen
    Route::get('/superadmin/versi_instrumen', [VersiInstrumenController::class, 'indexLegacy'])->name('versi_instrumen.legacy');
    Route::post('/superadmin/versi_instrumen', [VersiInstrumenController::class, 'store']);

    // Master Data Akreditasi - Level 3: Detail Versi Instrumen -> Daftar Instrumen
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/versi-instrumen/{versiId?}', [InstrumenController::class, 'index'])->name('instrumen');
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId?}/instrumen', [InstrumenController::class, 'index']);
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/versi-instrumen/{versiId?}/instrumen', [InstrumenController::class, 'store'])->name('instrumen.store');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId?}/instrumen', [InstrumenController::class, 'store']);
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen', [InstrumenController::class, 'store']);
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}', [InstrumenController::class, 'update'])->name('instrumen.update');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId}/instrumen/{instrumenId}', [InstrumenController::class, 'update']);
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}', [InstrumenController::class, 'destroy'])->name('instrumen.destroy');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/versi/{versiId}/instrumen/{instrumenId}', [InstrumenController::class, 'destroy']);
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/hierarchy', [InstrumenController::class, 'hierarchy'])->name('instrumen.hierarchy');

    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen', function ($lembagaId) {
        return redirect()->route('akreditasi.superadmin.versi_instrumen', $lembagaId);
    });
    Route::get('/superadmin/instrumen', function () {
        return redirect()->route('akreditasi.superadmin.lembaga_akreditasi');
    });

    // Master Data Akreditasi - Level 3: Detail Instrumen -> Daftar Kriteria
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}', [KriteriaController::class, 'index'])->name('kriteria');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria', [KriteriaController::class, 'store'])->name('kriteria.store');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}', [KriteriaController::class, 'update'])->name('kriteria.update');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}', [KriteriaController::class, 'destroy'])->name('kriteria.destroy');
    Route::get('/superadmin/kriteria', function () {
        return redirect()->route('akreditasi.superadmin.lembaga_akreditasi');
    });

    // Master Data Akreditasi - Level 4: Detail Kriteria -> Daftar Subkriteria
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}', [SubkriteriaController::class, 'index'])->name('subkriteria');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria', [SubkriteriaController::class, 'store'])->name('subkriteria.store');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}', [SubkriteriaController::class, 'update'])->name('subkriteria.update');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}', [SubkriteriaController::class, 'destroy'])->name('subkriteria.destroy');
    Route::get('/superadmin/subkriteria', function () {
        return redirect()->route('akreditasi.superadmin.lembaga_akreditasi');
    });

    // Master Data Akreditasi - Level 5: Detail Subkriteria -> Daftar Indikator
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}', [IndikatorController::class, 'index'])->name('indikator');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator', [IndikatorController::class, 'store'])->name('indikator.store');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}', [IndikatorController::class, 'update'])->name('indikator.update');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}', [IndikatorController::class, 'destroy'])->name('indikator.destroy');
    Route::get('/superadmin/indikator', function () {
        return redirect()->route('akreditasi.superadmin.lembaga_akreditasi');
    });

    // Master Data Akreditasi - Level 6: Detail Indikator -> Daftar Rubrik
    Route::get('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}', [RubrikController::class, 'index'])->name('rubrik');
    Route::post('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}/rubrik', [RubrikController::class, 'store'])->name('rubrik.store');
    Route::put('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}/rubrik/{rubrikId}', [RubrikController::class, 'update'])->name('rubrik.update');
    Route::delete('/superadmin/lembaga-akreditasi/{lembagaId}/instrumen/{instrumenId}/kriteria/{kriteriaId}/subkriteria/{subkriteriaId}/indikator/{indikatorId}/rubrik/{rubrikId}', [RubrikController::class, 'destroy'])->name('rubrik.destroy');
    Route::get('/superadmin/rubrik', function () {
        return redirect()->route('akreditasi.superadmin.lembaga_akreditasi');
    });

    Route::get('/superadmin/lembar-kerja', function () {
        return redirect()->route('akreditasi.superadmin.instrumen_aktif');
    })->name('lembar_kerja');
    Route::get('/superadmin/bukti-dokumen', [BuktiDokumenController::class, 'index'])->name('bukti_dokumen');
});
Route::get('/superadmin', [SuperadminDashboard::class, 'index']);
