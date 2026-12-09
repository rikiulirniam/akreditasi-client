@extends('layouts.app')

@section('title', 'Detail Project Akreditasi')

@section('content')
@php
    $displayScalar = function (mixed $value, mixed $fallback = '-'): mixed {
        if (is_array($value)) {
            foreach (['nama', 'nama_prodi', 'nama_program_studi', 'nama_jenjang', 'nama_jenis', 'nomor_versi', 'nama_versi', 'nama_project', 'name', 'label', 'value'] as $key) {
                if (isset($value[$key]) && ! is_array($value[$key])) {
                    return $value[$key];
                }
            }
            return $fallback;
        }
        if ($value === null || $value === '') {
            return $fallback;
        }
        return is_scalar($value) ? $value : $fallback;
    };

    $sidebarUser = session('user', []);
    $userRole = strtolower((string) (($sidebarUser['role'] ?? null) ?: ($sidebarUser['role_name'] ?? '')));
    $isKaprodi = str_contains($userRole, 'kaprodi');

    $compositeOverview = is_array($compositeOverview ?? null) ? $compositeOverview : [];
    $overviewData = $compositeOverview;
    $profile = $overviewData['profil_project'] ?? $project;
    $profile = is_array($profile) ? $profile : [];

    $id = $displayScalar($profile['id'] ?? $project['id'] ?? $projectId ?? null);
    $namaProject = $displayScalar($profile['nama_project'] ?? $profile['nama'] ?? $profile['name'] ?? ($project['nama_project'] ?? 'Project Akreditasi'));
    $programStudi = $displayScalar($profile['program_studi'] ?? null, 'Belum tersedia');
    $rawVersi = (string) ($profile['versi_instrumen']['nomor_versi'] ?? ($profile['nomor_versi'] ?? ($profile['versi_instrumen'] ?? ($project['versi_instrumen']['nomor_versi'] ?? ($project['nomor_versi'] ?? '2.1')))));
    $versiNomor = ltrim($rawVersi, 'vV');
    $lembagaNama = $profile['versi_instrumen']['lembaga']['nama_lembaga'] ?? ($project['versi_instrumen']['lembaga']['nama_lembaga'] ?? ($project['lembaga']['nama_lembaga'] ?? 'LAM INFOKOM'));
    $jenjangNama = $displayScalar($profile['jenjang']['nama_jenjang'] ?? ($project['jenjang']['nama_jenjang'] ?? ($profile['jenjang'] ?? 'Sarjana Terapan')));
    $jenisNama = $displayScalar($profile['jenis_instrumen']['nama_jenis'] ?? ($project['jenis_instrumen']['nama_jenis'] ?? ($profile['jenis_instrumen'] ?? 'APS')));
    $tahunTarget = $displayScalar($profile['tahun_target_submit'] ?? $profile['tahun'] ?? $profile['periode'] ?? ($project['tahun_target_submit'] ?? 2026));

    $statusRaw = strtolower(trim((string) $displayScalar($profile['status_project'] ?? $project['status_project'] ?? null, 'draft')));
    $statusKey = str_replace([' ', '-'], '_', $statusRaw);

    $statusConfig = [
        'draft' => [
            'label' => 'Draft',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-300',
            'dot' => 'bg-slate-400',
            'text' => 'text-slate-600',
            'desc' => 'Penyusunan Awal',
        ],
        'in_progress' => [
            'label' => 'On Progress',
            'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
            'dot' => 'bg-amber-500 animate-pulse',
            'text' => 'text-amber-600',
            'desc' => 'Sedang Berjalan',
        ],
        'on_progress' => [
            'label' => 'On Progress',
            'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
            'dot' => 'bg-amber-500 animate-pulse',
            'text' => 'text-amber-600',
            'desc' => 'Sedang Berjalan',
        ],
        'pending' => [
            'label' => 'Pending',
            'badge' => 'bg-orange-100 text-orange-800 border-orange-300',
            'dot' => 'bg-orange-500',
            'text' => 'text-orange-600',
            'desc' => 'Ditangguhkan',
        ],
        'cancel' => [
            'label' => 'Cancel',
            'badge' => 'bg-rose-100 text-rose-800 border-rose-300',
            'dot' => 'bg-rose-500',
            'text' => 'text-rose-600',
            'desc' => 'Dibatalkan',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'dot' => 'bg-emerald-500',
            'text' => 'text-emerald-600',
            'desc' => 'Selesai & Terverifikasi SK',
        ],
    ];

    $currentStatusCfg = $statusConfig[$statusKey] ?? $statusConfig[$statusRaw] ?? $statusConfig['draft'];
    $statusLabel = $currentStatusCfg['label'];
    $isSelesai = $statusRaw === 'selesai' || str_contains($statusRaw, 'selesai');
    $nomorSk = $profile['nomor_sk_akreditasi'] ?? ($project['nomor_sk_akreditasi'] ?? ($profile['nomor_sk'] ?? ($project['nomor_sk'] ?? null)));
    $tanggalSk = $profile['tanggal_verifikasi_akreditasi'] ?? ($project['tanggal_verifikasi_akreditasi'] ?? ($profile['tanggal_sk'] ?? ($project['tanggal_sk'] ?? null)));

    $progressSummary = is_array($overviewData['progress'] ?? null) ? $overviewData['progress'] : [];
    $criterionItems = is_array($overviewData['progress_9_kriteria'] ?? null) ? array_values($overviewData['progress_9_kriteria']) : [];
    $evidenceItems = is_array($overviewData['ringkasan_evidence_per_kriteria'] ?? null) ? array_values($overviewData['ringkasan_evidence_per_kriteria']) : [];
    $scoring = is_array($overviewData['simulasi_skor'] ?? null) ? $overviewData['simulasi_skor'] : [];
    $overallProgress = is_numeric($progressSummary['progres_total_persen'] ?? null) ? (float) $progressSummary['progres_total_persen'] : null;
    $totalIndicators = is_numeric($progressSummary['total_indikator'] ?? null) ? (int) $progressSummary['total_indikator'] : null;
    $filledIndicators = is_numeric($progressSummary['indikator_terisi_bukti'] ?? null) ? (int) $progressSummary['indikator_terisi_bukti'] : null;
    $picSummary = is_array($picSummary ?? null) ? $picSummary : null;
@endphp

<div class="space-y-6 pb-10">

    <!-- Toast Notification Component -->
    <x-toast />

    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($apiError)
        <div role="alert" class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-bold text-amber-900">Ringkasan project belum dapat dimuat</p>
                <p class="mt-0.5 text-xs text-amber-800">{{ $apiError }}</p>
            </div>
            @if ($id)
                <button type="button" id="retry-composite" class="inline-flex shrink-0 items-center justify-center rounded-xl border border-amber-300 bg-white px-4 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100">
                    Retry
                </button>
            @endif
        </div>
    @endif

    @php
        $criteriaCards = [];
        foreach ($criterionItems as $criterion) {
            if (! is_array($criterion)) {
                continue;
            }
            $criterionProgress = is_numeric($criterion['progres_persen'] ?? null)
                ? max(0, min(100, (float) $criterion['progres_persen']))
                : null;
            $criteriaCards[] = [
                'code' => $displayScalar($criterion['kode_kriteria'] ?? null, 'Kriteria'),
                'name' => $displayScalar($criterion['nama_kriteria'] ?? null, 'Data belum tersedia'),
                'progress' => $criterionProgress,
                'total' => is_numeric($criterion['total_indikator'] ?? null) ? (int) $criterion['total_indikator'] : null,
                'filled' => is_numeric($criterion['indikator_terisi_bukti'] ?? null) ? (int) $criterion['indikator_terisi_bukti'] : null,
            ];
        }
    @endphp

    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-primary tracking-tight leading-tight">Project Akreditasi</h1>
        </div>
        <div class="flex items-center gap-3">
            <a 
                href="{{ route('kaprodi.project') }}" 
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition-colors cursor-pointer"
            >
                &larr; Kembali ke Daftar Project
            </a>
        </div>
    </div>
    <section class="grid gap-4 {{ $apiError ? '' : 'lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,.65fr)]' }}" aria-label="Ringkasan composite project">
        <article class="rounded-2xl border border-slate-200 bg-white p-5">
            @if (! $apiError)
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-additional">Profil project</p>
                        <h2 class="mt-1 text-xl font-extrabold text-primary">{{ $namaProject }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $programStudi }}</p>
                    </div>
                    <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $currentStatusCfg['badge'] }}">
                        {{ $statusLabel }}
                    </span>
                </div>

            </div>

            <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                <div><dt class="text-xs text-slate-400">Lembaga akreditasi</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $lembagaNama }}</dd></div>
                <div><dt class="text-xs text-slate-400">Jenjang pendidikan</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $jenjangNama }}</dd></div>
                <div><dt class="text-xs text-slate-400">Jenis instrumen</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $jenisNama }}</dd></div>
                <div><dt class="text-xs text-slate-400">Versi instrumen</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $versiNomor }}</dd></div>
                <div><dt class="text-xs text-slate-400">Tahun / periode</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $tahunTarget }}</dd></div>
                <div><dt class="text-xs text-slate-400">Identitas project</dt><dd class="mt-0.5 break-all text-sm font-bold text-slate-700">{{ $id !== null ? $id : '-' }}</dd></div>
                @if ($isSelesai && $nomorSk)
                    <div><dt class="text-xs text-slate-400">Nomor SK Akreditasi</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $nomorSk }}</dd></div>
                    @if ($tanggalSk)
                        <div><dt class="text-xs text-slate-400">Tanggal verifikasi</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $tanggalSk }}</dd></div>
                    @endif
                @endif
            </dl>
            @else
                <p class="text-xs font-bold uppercase tracking-wider text-additional">Profil project</p>
                <h2 class="mt-1 text-xl font-extrabold text-primary">Project Akreditasi</h2>
            @endif

            <div class="mt-4 flex flex-wrap justify-end items-center gap-2 border-t border-slate-100 pt-4">
                <a
                    href="{{ route('kaprodi.project') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-gray-100 px-3.5 py-2 text-xs font-bold text-gray-700 transition-colors hover:bg-gray-200"
                >
                    &larr; Kembali ke Daftar Project
                </a>
                @if ($id && Route::has('reviewer.review-summary'))
                    <a
                        href="{{ route('reviewer.review-summary', ['projectId' => $id]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#183A5F] px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-additional"
                    >
                        Lihat Review Summary
                    </a>
                @endif
                @if (Route::has('kaprodi.plotting'))
                    <a
                        href="{{ route('kaprodi.plotting', ['project_id' => $id]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-primary/90"
                    >
                        Plotting Tim
                    </a>
                @endif
                @if ($isKaprodi && $id)
                    <button
                        type="button"
                        onclick="openStatusModal({{ json_encode($profile ?: $project) }})"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-additional"
                        title="Ubah Lifecycle Status Project"
                    >
                        Ubah Status
                    </button>
                @endif
                <button
                    type="button"
                    onclick="openEditModal({{ json_encode($project) }})"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-bold text-blue-700 transition-colors hover:bg-blue-100"
                >
                    Edit Project
                </button>
            </div>
        </article>

        @if (! $apiError)
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-additional">Progress keseluruhan</p>
            <p class="mt-3 text-3xl font-extrabold text-primary">{{ $overallProgress !== null ? $overallProgress.'%' : 'Belum tersedia' }}</p>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100">
                @if ($overallProgress !== null)
                    <div class="h-full rounded-full bg-primary" style="width: {{ max(0, min(100, $overallProgress)) }}%"></div>
                @endif
            </div>
            <p class="mt-3 text-xs text-slate-500">
                {{ $displayScalar($progressSummary['kriteria'] ?? null) }} kriteria · {{ $filledIndicators !== null ? $filledIndicators : '-' }} dari {{ $totalIndicators !== null ? $totalIndicators : '-' }} indikator terisi bukti
            </p>
            </article>
        @endif
    </section>

    @if (! $apiError)
        <section class="rounded-2xl border border-slate-200 bg-white p-5" aria-label="Progress kriteria">
            <h2 class="text-base font-extrabold text-primary">Progress {{ count($criteriaCards) }} Kriteria LAM-INFOKOM</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($criteriaCards as $criterion)
                    <article class="min-w-0 rounded-xl border border-slate-200 p-4">
                        <p class="text-xs font-extrabold text-additional">{{ $criterion['code'] }}</p>
                        <p class="mt-1 truncate text-sm font-bold text-slate-700" title="{{ $criterion['name'] }}">{{ $criterion['name'] }}</p>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                            @if ($criterion['progress'] !== null)
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $criterion['progress'] }}%"></div>
                            @endif
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-500">
                                {{ $criterion['filled'] !== null && $criterion['total'] !== null ? $criterion['filled'].'/'.$criterion['total'].' indikator terisi' : 'Data belum tersedia' }}
                            </span>
                            <span class="font-bold text-slate-700">{{ $criterion['progress'] !== null ? $criterion['progress'].'%' : '-' }}</span>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">Data progress kriteria belum tersedia dari server.</p>
                @endforelse
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-3" aria-label="Ringkasan evidence, plotting, dan scoring">
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-extrabold text-primary">Evidence per Kriteria</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($evidenceItems as $evidenceItem)
                        @if (is_array($evidenceItem))
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2 text-xs last:border-0">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-700">{{ $displayScalar($evidenceItem['kode_kriteria'] ?? null, 'Kriteria') }} · {{ $displayScalar($evidenceItem['nama_kriteria'] ?? null, 'Data belum tersedia') }}</p>
                                    <p class="mt-0.5 text-slate-500">{{ $displayScalar($evidenceItem['jumlah_evidence'] ?? null) }} evidence / {{ $displayScalar($evidenceItem['total_indikator'] ?? null) }} indikator</p>
                                </div>
                            </div>
                        @endif
                    @empty
                        <p class="text-xs text-slate-500">Ringkasan evidence belum tersedia.</p>
                    @endforelse
                </div>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-extrabold text-primary">Ringkasan PIC</h2>
                <p class="mt-1 text-[11px] text-slate-500">Jumlah indikator project secara keseluruhan; modal Readiness Check menghitung subset indikator kritis.</p>
                @if ($picSummary !== null)
                    <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-slate-400">Indikator seluruh project dengan PIC</dt><dd class="mt-1 font-bold text-slate-700">{{ $picSummary['assigned'] }}</dd></div>
                        <div><dt class="text-xs text-slate-400">Indikator seluruh project tanpa PIC</dt><dd class="mt-1 font-bold text-slate-700">{{ $picSummary['unassigned'] ?? 'Belum tersedia' }}</dd></div>
                    </dl>
                @else
                    <p class="mt-3 text-xs text-slate-500">Data PIC belum tersedia.</p>
                @endif
                @if ($id !== null && $id !== '-')
                    <button
                        type="button"
                        data-project-id="{{ $id }}"
                        data-project-name="{{ $namaProject }}"
                        onclick="openReadinessModal(this.dataset.projectId, this.dataset.projectName)"
                        class="mt-4 inline-flex items-center justify-center rounded-xl bg-primary px-3.5 py-2 text-xs font-bold text-white transition hover:bg-additional"
                    >
                        Cek Kesiapan Submit
                    </button>
                @endif
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-extrabold text-primary">Simulasi skor</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-xs text-slate-400">Total skor</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['total_skor'] ?? null) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Predikat</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['predikat'] ?? null) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Dinilai</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['jumlah_dinilai'] ?? null) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Belum dinilai</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['jumlah_belum_dinilai'] ?? null) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Jumlah total</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['jumlah_total'] ?? null) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Ambang Kriteria D</dt><dd class="mt-1 font-bold text-slate-700">{{ $displayScalar($scoring['threshold_kriteria_d'] ?? null) }}</dd></div>
                    <div class="col-span-2"><dt class="text-xs text-slate-400">Kelengkapan penilaian</dt><dd class="mt-1 font-bold text-slate-700">{{ is_numeric($scoring['persentase_kelengkapan'] ?? null) ? $scoring['persentase_kelengkapan'].'%' : 'Belum tersedia' }}</dd></div>
                </dl>
            </article>
        </section>
    @endif



    @if ($id !== null && $id !== '-')
        <section class="rounded-2xl border border-slate-200 bg-white p-5" aria-labelledby="narrative-template-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="narrative-template-title" class="text-base font-extrabold text-primary">Template Narasi Subkriteria</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Draft dari data live backend; angka kuantitatif tidak dapat diubah melalui narasi.</p>
                </div>
            </div>
            @if ($narrativeSubkriteria === [])
                <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                    {{ $narrativeSubkriteriaError }}
                </p>
            @else
                <div class="mt-4 grid gap-4 lg:grid-cols-[220px_minmax(0,1fr)]">
                    <div>
                        <label for="narrative-subkriteria" class="mb-1.5 block text-xs font-bold text-slate-700">Subkriteria</label>
                        <select id="narrative-subkriteria" class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            @foreach ($narrativeSubkriteria as $subkriteria)
                                <option value="{{ $subkriteria['id'] }}">{{ $subkriteria['kode_subkriteria'] ?? $subkriteria['kode'] ?? '-' }} — {{ $subkriteria['nama_subkriteria'] ?? $subkriteria['nama'] ?? 'Subkriteria' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div id="narrative-facts" class="mb-3 rounded-xl border border-sky-100 bg-sky-50 p-3 text-xs text-sky-900">Pilih subkriteria untuk memuat template.</div>
                        <label for="narrative-text" class="mb-1.5 block text-xs font-bold text-slate-700">Narasi deskriptif</label>
                        <textarea id="narrative-text" rows="8" class="block w-full resize-y rounded-xl border border-slate-200 px-3 py-3 text-sm leading-relaxed text-slate-700 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" placeholder="Memuat draft narasi..."></textarea>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                            <p id="narrative-status" class="text-xs text-slate-500" aria-live="polite"></p>
                            <div class="flex items-center gap-2">
                                <button type="button" id="narrative-cancel" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                                <button type="button" id="narrative-save" class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60">Simpan</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- Legacy sample matrix is intentionally disabled; only Composite Overview data is rendered.
    @php
        // Ambil data dari API atau gunakan fallback lengkap 9 kriteria
        $apiC1 = !empty($apiKriteria[0]) ? $apiKriteria[0] : null;

        $kriteriaList = [
            [
                'code' => $apiC1['kode_kriteria'] ?? 'C1',
                'name' => $apiC1['nama_kriteria'] ?? 'Visi, Misi, Tujuan, dan Strategi',
                'isOpen' => true,
                'subkriteria' => [
                    [
                        'code' => 'C1.1',
                        'name' => 'Kejelasan & kerealistisan VMTS',
                        'indikator' => [
                            [
                                'code' => 'C1.1.1',
                                'name' => 'Ketersediaan dokumen formal — kejelasan & kerealistisan vmts',
                                'desc' => 'Kelengkapan, konsistensi, dan ketercapaian ketersediaan dokumen formal.',
                                'bobot' => '2.6',
                            ],
                            [
                                'code' => 'C1.1.2',
                                'name' => 'Tingkat ketercapaian target — kejelasan & kerealistisan vmts',
                                'desc' => 'Kelengkapan, konsistensi, dan ketercapaian tingkat ketercapaian target.',
                                'bobot' => '2.6',
                            ],
                        ],
                    ],
                    [
                        'code' => 'C1.2',
                        'name' => 'Mekanisme penyusunan & sosialisasi',
                        'indikator' => [
                            [
                                'code' => 'C1.2.1',
                                'name' => 'Rasio dan kecukupan — mekanisme penyusunan & sosialisasi',
                                'desc' => 'Kesesuaian dan keterlibatan seluruh pemangku kepentingan.',
                                'bobot' => '2.0',
                            ],
                            [
                                'code' => 'C1.2.2',
                                'name' => 'Monitoring dan evaluasi berkala — mekanisme penyusunan & sosialisasi',
                                'desc' => 'Ketersediaan bukti monev pelaksanaan dan pencapaian visi misi.',
                                'bobot' => '2.0',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C2',
                'name' => 'Tata Kelola, Tata Pamong, dan Kerjasama',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C2.1',
                        'name' => 'Sistem Tata Pamong & Kepemimpinan',
                        'indikator' => [
                            [
                                'code' => 'C2.1.1',
                                'name' => 'Efektivitas kepemimpinan operasional, organisasi, dan publik',
                                'desc' => 'Akuntabilitas kelembagaan tata pamong UPPS.',
                                'bobot' => '3.0',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C3',
                'name' => 'Mahasiswa',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C3.1',
                        'name' => 'Kualitas Input & Layanan Mahasiswa',
                        'indikator' => [
                            [
                                'code' => 'C3.1.1',
                                'name' => 'Rasio pendaftar terhadap daya tampung program studi',
                                'desc' => 'Daya tarik dan rasio selektivitas mahasiswa baru.',
                                'bobot' => '2.5',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C4',
                'name' => 'Sumber Daya Manusia',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C4.1',
                        'name' => 'Kualifikasi & Kecukupan Dosen Tetap',
                        'indikator' => [
                            [
                                'code' => 'C4.1.1',
                                'name' => 'Kualifikasi akademik dan jabatan fungsional dosen',
                                'desc' => 'Persentase DTPS berpendidikan S3 dan Lektor Kepala/Guru Besar.',
                                'bobot' => '3.5',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C5',
                'name' => 'Keuangan, Sarana, dan Prasarana',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C5.1',
                        'name' => 'Kecukupan dan Keberlanjutan Finansial',
                        'indikator' => [
                            [
                                'code' => 'C5.1.1',
                                'name' => 'Alokasi dana operasional per mahasiswa per tahun',
                                'desc' => 'Realisasi biaya operasional pendidikan.',
                                'bobot' => '3.0',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C6',
                'name' => 'Pendidikan',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C6.1',
                        'name' => 'Kurikulum & Pembelajaran',
                        'indikator' => [
                            [
                                'code' => 'C6.1.1',
                                'name' => 'Kesesuaian kurikulum dengan perkembangan IPTEK dan industri',
                                'desc' => 'Keterlibatan stakeholders dalam peninjauan kurikulum.',
                                'bobot' => '3.5',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C7',
                'name' => 'Penelitian',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C7.1',
                        'name' => 'Relevansi & Produktivitas Penelitian',
                        'indikator' => [
                            [
                                'code' => 'C7.1.1',
                                'name' => 'Jumlah publikasi ilmiah dosen dan mahasiswa per tahun',
                                'desc' => 'Publikasi pada jurnal terakreditasi dan bereputasi.',
                                'bobot' => '2.5',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C8',
                'name' => 'Pengabdian kepada Masyarakat (PkM)',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C8.1',
                        'name' => 'Dampak & Manfaat PkM bagi Masyarakat',
                        'indikator' => [
                            [
                                'code' => 'C8.1.1',
                                'name' => 'Penerapan hasil penelitian dalam kegiatan PkM',
                                'desc' => 'Kegiatan pengabdian masyarakat yang terintegrasi pembelajaran.',
                                'bobot' => '2.5',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'C9',
                'name' => 'Luaran dan Capaian Tridharma',
                'isOpen' => false,
                'subkriteria' => [
                    [
                        'code' => 'C9.1',
                        'name' => 'Prestasi & Kelulusan Tepat Waktu',
                        'indikator' => [
                            [
                                'code' => 'C9.1.1',
                                'name' => 'Persentase kelulusan tepat waktu dan rata-rata IPK lulusan',
                                'desc' => 'Waktu tunggu kerja lulusan mendapatkan pekerjaan pertama yang relevan.',
                                'bobot' => '4.0',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    @endphp
    --}}

</div>

<!-- MODAL EDIT PROJECT -->
<div id="modal-edit-project" class="hidden fixed inset-0 z-50 bg-black/45 flex items-center justify-center p-4 backdrop-blur-xs select-none">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 relative">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900 tracking-tight">Edit Project Akreditasi</h2>
                <p class="text-xs text-gray-500 mt-0.5">Perbarui informasi parameter project akreditasi.</p>
            </div>
            <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-2xl font-normal transition-colors cursor-pointer">&times;</button>
        </div>

        <form id="formEditProject" method="POST" action="">
            @csrf
            @method('PUT')

            <input type="hidden" name="id_prodi" id="editProdiId" value="1">
            <input type="hidden" name="id_jenis_instrumen" id="editJenisId" value="1">

            <div class="space-y-4">
                <div>
                    <label for="editNamaProject" class="block text-xs font-bold text-gray-800 mb-1.5">Nama Project <span class="text-red-500">*</span></label>
                    <x-input
                        type="text"
                        name="nama_project"
                        id="editNamaProject"
                        required
                        class="text-xs"
                    />
                </div>

                <div>
                    <label for="editInstrumen" class="block text-xs font-bold text-gray-800 mb-1.5">
                        Instrumen <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="id_instrumen"
                        id="editInstrumen"
                        onchange="syncInstrumenData(this, 'edit')"
                        required
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary"
                    >
                        @forelse ($instrumenList ?? [] as $ins)
                            <option value="{{ $ins['id'] }}"
                                data-versi="{{ $ins['id_versi_instrumen'] ?? 1 }}"
                                data-jenjang="{{ $ins['id_jenjang'] ?? 1 }}"
                                data-jenis="{{ $ins['id_jenis_instrumen'] ?? 1 }}">
                                {{ $ins['formatted_label'] }}
                            </option>
                        @empty
                            <option value="1" data-versi="1" data-jenjang="1" data-jenis="1">LAM INFOKOM - v2.1 - Sarjana Terapan - APS</option>
                        @endforelse
                    </select>
                    <input type="hidden" name="id_versi_instrumen" id="editVersiId" value="1">
                    <input type="hidden" name="id_jenjang" id="editJenjangId" value="1">
                    <input type="hidden" name="id_jenis_instrumen" id="editJenisId" value="1">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label for="editTahun" class="block text-xs font-bold text-gray-800 mb-1.5">Tahun Target Submit</label>
                        <input
                            type="number"
                            name="tahun_target_submit"
                            id="editTahun"
                            required
                            class="block w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Status Project</label>
                        @if ($isKaprodi)
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach (['Draft', 'On Progress', 'Pending', 'Cancel', 'Selesai'] as $stOpt)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="status_project" value="{{ $stOpt }}" class="peer sr-only edit-status-radio" data-status="{{ strtolower(str_replace(' ', '_', $stOpt)) }}">
                                        <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-2 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">
                                            {{ $stOpt }}
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3 bg-gray-50 rounded-xl text-xs text-gray-500 font-medium border border-gray-200">
                                Status project: <span id="editStatusReadonly" class="font-bold text-primary">{{ $statusLabel }}</span>.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-5 border-t border-slate-100">
                    <button type="button" onclick="closeEditModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-gray-600 text-xs font-bold rounded-xl transition-colors cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-additional text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Simpan Perubahan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // --- SINKRONISASI INSTRUMEN DATA ---
    function syncInstrumenData(selectEl, prefix) {
        if (!selectEl) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return;

        const vId = opt.getAttribute('data-versi') || '1';
        const jId = opt.getAttribute('data-jenjang') || '1';
        const kId = opt.getAttribute('data-jenis') || '1';

        const vInput = document.getElementById(prefix + 'VersiId');
        const jInput = document.getElementById(prefix + 'JenjangId');
        const kInput = document.getElementById(prefix + 'JenisId');

        if (vInput) vInput.value = vId;
        if (jInput) jInput.value = jId;
        if (kInput) kInput.value = kId;
    }

    // --- FUNGSI ACCORDION ---
    function toggleAccordion(id) {
        const content = document.getElementById('content-' + id);
        const icon = document.getElementById('icon-' + id);
        const title = document.getElementById('title-' + id);

        if (!content || !icon) return;

        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            content.classList.add('flex');
            icon.innerText = '−';
            if (title) {
                title.classList.add('text-primary');
                title.classList.remove('text-gray-800');
            }
        } else {
            content.classList.add('hidden');
            content.classList.remove('flex');
            icon.innerText = '+';
            if (title) {
                title.classList.remove('text-primary');
                title.classList.add('text-gray-800');
            }
        }
    }

    // --- FUNGSI MODAL EDIT ---
    function openEditModal(item) {
        const modal = document.getElementById('modal-edit-project');
        const form = document.getElementById('formEditProject');
        if (!modal || !form || !item) return;

        form.action = "{{ url('kaprodi/project') }}/" + item.id;
        document.getElementById('editNamaProject').value = item.nama_project || '';
        document.getElementById('editTahun').value = item.tahun_target_submit || '2026';

        if (document.getElementById('editInstrumen')) {
            const select = document.getElementById('editInstrumen');
            let matched = false;

            if (item.id_instrumen) {
                select.value = item.id_instrumen;
                matched = select.value == item.id_instrumen;
            }

            if (!matched) {
                const targetVersi = item.id_versi_instrumen || (item.versi_instrumen?.id);
                for (let i = 0; i < select.options.length; i++) {
                    const opt = select.options[i];
                    if (targetVersi && opt.getAttribute('data-versi') == targetVersi) {
                        select.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
            }

            syncInstrumenData(select, 'edit');
        }

        const statusRaw = (item.status_project || 'draft').toLowerCase();
        const statusNormalized = statusRaw.replace(/[\s-]+/g, '_');
        const radioEls = form.querySelectorAll('.edit-status-radio');
        let matchedRadio = false;
        radioEls.forEach((radio) => {
            const value = (radio.value || '').toLowerCase();
            const dataStatus = (radio.dataset.status || '').toLowerCase();
            const isProgressStatus = ['in_progress', 'on_progress', 'pengisian'].includes(statusNormalized);
            const isMatch = value === statusRaw
                || dataStatus === statusNormalized
                || (isProgressStatus && dataStatus === 'on_progress');

            radio.checked = isMatch;
            matchedRadio = matchedRadio || isMatch;
        });
        if (!matchedRadio && radioEls.length > 0) {
            radioEls[0].checked = true;
        }

        const statusReadonly = document.getElementById('editStatusReadonly');
        if (statusReadonly) {
            const statusLabels = {
                draft: 'Draft',
                in_progress: 'On Progress',
                on_progress: 'On Progress',
                pengisian: 'On Progress',
                pending: 'Pending',
                cancel: 'Cancel',
                selesai: 'Selesai',
            };
            statusReadonly.innerText = statusLabels[statusNormalized] || item.status_project || 'Draft';
        }

        modal.classList.remove('hidden');
    }

    function closeEditModal() {
        const modal = document.getElementById('modal-edit-project');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    const compositeProjectId = {{ $id !== null ? json_encode((string) $id) : 'null' }};
    const retryButton = document.getElementById('retry-composite');
    if (retryButton && compositeProjectId) {
        retryButton.addEventListener('click', async () => {
            retryButton.disabled = true;
            retryButton.textContent = 'Memuat...';
            try {
                const response = await fetch(`{{ url('/kaprodi/project') }}/${encodeURIComponent(compositeProjectId)}/composite-overview`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) throw new Error('Retry gagal');
                window.location.reload();
            } catch (error) {
                retryButton.disabled = false;
                retryButton.textContent = 'Retry';
            }
        });
    }

    const narrativeSelect = document.getElementById('narrative-subkriteria');
    const narrativeText = document.getElementById('narrative-text');
    const narrativeFacts = document.getElementById('narrative-facts');
    const narrativeStatus = document.getElementById('narrative-status');
    const narrativeSave = document.getElementById('narrative-save');
    const narrativeCancel = document.getElementById('narrative-cancel');
    let originalNarrative = '';
    let narrativeDirty = false;

    async function loadNarrativeTemplate() {
        if (!narrativeSelect || !narrativeText || !compositeProjectId || !narrativeSelect.value) return;
        const subkriteriaId = narrativeSelect.value;
        narrativeStatus.textContent = 'Memuat template...';
        narrativeText.disabled = true;
        try {
            const templateUrl = `{{ url('/kaprodi/project') }}/${encodeURIComponent(compositeProjectId)}/subkriteria/${encodeURIComponent(subkriteriaId)}/narasi-template`;
            const response = await fetch(templateUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const body = await response.json();
            if (!response.ok) throw new Error(body.message || 'Template tidak dapat dimuat.');
            const data = body.data && typeof body.data === 'object' ? body.data : body;
            const draft = data.narasi ?? data.narrative ?? data.template_narasi ?? data.draft_narasi ?? data.template ?? '';
            const facts = data.data ?? data.statistik ?? data.fakta ?? data.quantitative_data ?? null;
            narrativeFacts.textContent = facts && typeof facts === 'object'
                ? 'Data kuantitatif berasal dari data akademik terintegrasi dan tidak dapat diubah melalui narasi.'
                : 'Data kuantitatif berasal dari data akademik terintegrasi dan tidak dapat diubah melalui narasi.';
            narrativeText.value = typeof draft === 'string' ? draft : '';
            originalNarrative = narrativeText.value;
            narrativeDirty = false;
            narrativeStatus.textContent = '';
        } catch (error) {
            narrativeText.value = '';
            narrativeStatus.textContent = error.message || 'Template tidak dapat dimuat.';
        } finally {
            narrativeText.disabled = false;
        }
    }

    if (narrativeSelect) {
        narrativeSelect.addEventListener('change', loadNarrativeTemplate);
        narrativeText.addEventListener('input', () => {
            narrativeDirty = narrativeText.value !== originalNarrative;
            narrativeStatus.textContent = narrativeDirty ? `${narrativeText.value.length} karakter · Perubahan belum disimpan` : '';
        });
        narrativeCancel.addEventListener('click', () => {
            if (narrativeDirty && !window.confirm('Batalkan perubahan narasi yang belum disimpan?')) return;
            narrativeText.value = originalNarrative;
            narrativeDirty = false;
            narrativeStatus.textContent = 'Perubahan dibatalkan.';
        });
        narrativeSave.addEventListener('click', async () => {
            if (!compositeProjectId || !narrativeSelect.value) return;
            narrativeSave.disabled = true;
            narrativeSave.textContent = 'Menyimpan...';
            narrativeStatus.textContent = '';
            try {
                const saveUrl = `{{ url('/kaprodi/project') }}/${encodeURIComponent(compositeProjectId)}/subkriteria/${encodeURIComponent(narrativeSelect.value)}/narasi`;
                const response = await fetch(saveUrl, {
                    method: 'PUT',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ narasi: narrativeText.value }),
                });
                const body = await response.json();
                if (!response.ok) throw new Error(body.message || 'Narasi gagal disimpan.');
                originalNarrative = narrativeText.value;
                narrativeDirty = false;
                narrativeStatus.textContent = body.message || 'Narasi berhasil disimpan.';
            } catch (error) {
                narrativeStatus.textContent = error.message || 'Narasi gagal disimpan.';
            } finally {
                narrativeSave.disabled = false;
                narrativeSave.textContent = 'Simpan';
            }
        });
        window.addEventListener('beforeunload', (event) => {
            if (!narrativeDirty) return;
            event.preventDefault();
            event.returnValue = '';
        });
        loadNarrativeTemplate();
    }
</script>

<!-- MODAL LIFECYCLE STATUS & VERIFIKASI SK AKREDITASI -->
<x-modal-status-project />

<!-- MODAL PENGECEKAN KESIAPAN SUBMIT (READINESS CHECK) -->
<x-modal-readiness-check />
@endsection
