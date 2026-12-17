{{-- resources/views/components/sidebar.blade.php --}}

@php
    $sidebarUser = session('user', []);
    $sidebarRoles = is_array($sidebarUser['roles'] ?? null) ? $sidebarUser['roles'] : [];
    $sidebarPrimaryRole = is_array($sidebarRoles[0] ?? null) ? ($sidebarRoles[0]['name'] ?? '') : ($sidebarRoles[0] ?? '');
    $userRole = strtolower((string) ($sidebarUser['role'] ?? $sidebarUser['role_name'] ?? $sidebarPrimaryRole));
    $isKaprodiRole  = str_contains($userRole, 'kaprodi');
    $isDosenRole    = str_contains($userRole, 'dosen');
    $isReviewerRole = str_contains($userRole, 'reviewer');
    $isAssessorRole = str_contains($userRole, 'asesor') || str_contains($userRole, 'assesor') || str_contains($userRole, 'assessor');
    $isAdminRole = ! $isKaprodiRole && ! $isDosenRole && ! $isReviewerRole && ! $isAssessorRole;
@endphp

{{-- Backdrop untuk sidebar mobile --}}
<div
    id="sidebarBackdrop"
    class="fixed inset-0 bg-black/50 z-40 opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden"
></div>

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 -translate-x-full flex-col bg-primary text-white transition-all duration-300 lg:relative lg:inset-auto lg:translate-x-0 shrink-0 select-none shadow-xl overflow-hidden"
>
    {{-- Logo dan identitas sistem --}}
    <div class="relative h-36 sm:h-40 p-4 sm:p-5 flex items-center gap-3.5 bg-cover bg-center overflow-hidden shrink-0"
        style="background-image: url('{{ asset('images/background.jpeg') }}');">
        <div class="absolute inset-0 bg-gradient-to-r from-primary/30 to-black/20 pointer-events-none"></div>

        <div class="relative z-10 shrink-0">
            <img src="{{ asset('images/cap-icon.png') }}" alt="Logo" class="w-12 h-auto drop-shadow-md">
        </div>
        <div class="relative z-10 sidebar-text min-w-0 text-white font-black leading-[1.12] select-none">
            <span class="block text-sm sm:text-base font-extrabold tracking-wide">SISTEM</span>
            <span class="block text-sm sm:text-base font-extrabold tracking-wide">AKREDITASI</span>
            <span class="block text-xs sm:text-sm font-extrabold tracking-wide">PROGRAM STUDI</span>
        </div>
    </div>

    {{-- Curved card envelope --}}
    <div class="relative -mt-5 flex-1 flex flex-col bg-secondary rounded-t-[32px] pt-[5px] overflow-hidden">
        <div class="flex-1 bg-primary rounded-t-[27px] px-3.5 py-4 overflow-y-auto overflow-x-hidden sidebar-scroll-container" style="scrollbar-width: none; -ms-overflow-style: none;">

            <nav class="space-y-2" aria-label="Menu Utama">

                @if ($isDosenRole)
                    {{-- ============================================================== --}}
                    {{-- MENU DOSEN TIM AKREDITASI --}}
                    {{-- ============================================================== --}}

                    <div class="sidebar-section-header pt-1 pb-1 px-3.5">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Portal Dosen Tim</p>
                    </div>

                    {{-- Tugas Saya --}}
                    <div>
                        <a href="{{ route('dosen.my-assignments') }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('dosen.my-assignments*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Tugas Saya">
                            <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span class="sidebar-text truncate">Tugas Saya</span>
                        </a>
                    </div>

                    @foreach ([
                        ['route' => 'dosen.index', 'label' => 'Data Saya', 'active' => 'dosen.*'],
                        ['route' => 'sertifikasi.index', 'label' => 'Sertifikasi Saya', 'active' => 'sertifikasi.*'],
                        ['route' => 'penelitian.index', 'label' => 'Penelitian Saya', 'active' => 'penelitian.*'],
                        ['route' => 'pkm.index', 'label' => 'PkM Saya', 'active' => 'pkm.*'],
                    ] as $selfServiceLink)
                        <a href="{{ route($selfServiceLink['route']) }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs($selfServiceLink['active']) ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-white/50 shrink-0"></span>
                            <span class="sidebar-text truncate">{{ $selfServiceLink['label'] }}</span>
                        </a>
                    @endforeach

                @elseif ($isAssessorRole)
                    <div class="sidebar-section-header pt-1 pb-1 px-3.5">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Data Tri Dharma</p>
                    </div>
                    @foreach ([
                        ['route' => 'dosen.index', 'label' => 'Data Dosen'],
                        ['route' => 'sertifikasi.index', 'label' => 'Sertifikasi'],
                        ['route' => 'penelitian.index', 'label' => 'Penelitian'],
                        ['route' => 'pkm.index', 'label' => 'PkM'],
                        ['route' => 'luaran.index', 'label' => 'Luaran'],
                        ['route' => 'kerja-sama.index', 'label' => 'Kerja Sama'],
                        ['route' => 'evidence.index', 'label' => 'Evidence'],
                    ] as $readOnlyLink)
                        <a href="{{ route($readOnlyLink['route']) }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs(str_replace('.index', '.*', $readOnlyLink['route'])) ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-white/50 shrink-0"></span>
                            <span class="sidebar-text truncate">{{ $readOnlyLink['label'] }}</span>
                        </a>
                    @endforeach
                @else
                    {{-- ============================================================== --}}
                    {{-- MENU UTAMA (KAPRODI / SUPERADMIN / UMUM) --}}
                    {{-- ============================================================== --}}

                    <div class="sidebar-section-header pt-1 pb-1 px-3.5">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Menu Utama</p>
                    </div>

                    {{-- Dashboard --}}
                    @php
                        $isKaprodiContext = request()->routeIs('kaprodi.*');
                        $dashboardRoute = $isReviewerRole && Route::has('reviewer.dashboard')
                            ? route('reviewer.dashboard')
                            : ((($isKaprodiRole || ($isKaprodiContext && ! in_array($userRole, ['admin', 'superadmin', 'administrator']))) && Route::has('kaprodi.dashboard'))
                                ? route('kaprodi.dashboard')
                                : route('dashboard'));
                        $isDashboardActive = $isReviewerRole
                            ? request()->routeIs('reviewer.dashboard')
                            : ($isKaprodiRole
                            ? request()->routeIs('kaprodi.dashboard')
                            : (request()->routeIs('dashboard') || ($isKaprodiContext && request()->routeIs('kaprodi.dashboard'))));
                    @endphp
                    <div>
                        <a href="{{ $dashboardRoute }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ $isDashboardActive ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Dashboard">
                            <svg class="w-6 h-6 shrink-0 fill-current text-white/90 group-hover:text-white" viewBox="0 0 24 24">
                                <path d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h6v6h-6v-6z" />
                            </svg>
                            <span class="sidebar-text truncate">Dashboard</span>
                        </a>
                    </div>

                    {{-- ============================================================== --}}
                    {{-- SEKSI: PENJAMINAN MUTU & AKREDITASI --}}
                    {{-- ============================================================== --}}
                    <div class="sidebar-section-header pt-3 pb-1 px-3.5 border-t border-white/10 mt-3 mb-1">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Akreditasi & SPMI</p>
                    </div>

                    {{-- 1. Project Akreditasi (Admin & Kaprodi) --}}
                    @if (($isAdminRole || $isKaprodiRole) && Route::has('kaprodi.project'))
                    <div>
                        <a href="{{ route('kaprodi.project') }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('kaprodi.project*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Project Akreditasi">
                            <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6" />
                            </svg>
                            <span class="sidebar-text truncate">Project Akreditasi</span>
                        </a>
                    </div>
                    @endif

                    @if ($isKaprodiRole && Route::has('kaprodi.assessments'))
                    <div>
                        <a href="{{ route('kaprodi.assessments') }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('kaprodi.assessment*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Penilaian Indikator">
                            <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12m-12 5.25h12m-12 5.25h12M3.75 6.75h.008v.008H3.75V6.75zm0 5.25h.008v.008H3.75V12zm0 5.25h.008v.008H3.75v-.008z" />
                            </svg>
                            <span class="sidebar-text truncate">Penilaian Indikator</span>
                        </a>
                    </div>
                    @endif

                    @if ($isKaprodiRole && Route::has('kaprodi.narasi'))
                    <div>
                        <a href="{{ route('kaprodi.narasi') }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('kaprodi.narasi*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Pengaturan Narasi">
                            <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            <span class="sidebar-text truncate">Pengaturan Narasi</span>
                        </a>
                    </div>
                    @endif

                    @if ($isAdminRole)
                        {{-- Menu Admin / Superadmin --}}
                        {{-- 2. Instrumen Akreditasi (Single link tanpa dropdown) --}}
                        @if (Route::has('akreditasi.superadmin.lembaga_akreditasi'))
                        @php
                            $isInstrumenActive = request()->routeIs('akreditasi.superadmin.*')
                                && ! request()->routeIs('akreditasi.superadmin.instrumen_aktif', 'akreditasi.superadmin.bukti_dokumen');
                        @endphp
                        <div>
                            <a href="{{ route('akreditasi.superadmin.lembaga_akreditasi') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ $isInstrumenActive ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Instrumen Akreditasi">
                                <svg class="w-6 h-6 shrink-0 fill-current text-white/90 group-hover:text-white" viewBox="0 0 24 24">
                                    <path d="M19.4 13a7.7 7.7 0 0 0 0-2l2-1.6-2-3.4-2.4 1a7.8 7.8 0 0 0-1.7-1L15 3h-4l-.4 2.9a7.8 7.8 0 0 0-1.7 1l-2.4-1-2 3.4 2 1.6a7.7 7.7 0 0 0 0 2l-2 1.6 2 3.4 2.4-1a7.8 7.8 0 0 0 1.7 1L11 21h4l.4-2.9a7.8 7.8 0 0 0 1.7-1l2.4 1 2-3.4-2.1-1.7ZM13 15a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z"/>
                                </svg>
                                <span class="sidebar-text truncate">Instrumen Akreditasi</span>
                            </a>
                        </div>
                        @endif

                        {{-- Hierarki Instrumen Aktif --}}
                        @if (Route::has('akreditasi.superadmin.instrumen_aktif'))
                        <div>
                            <a href="{{ route('akreditasi.superadmin.instrumen_aktif') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('akreditasi.superadmin.instrumen_aktif') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Instrumen Aktif">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12m-12 5.25h12m-12 5.25h12M3.75 6.75h.008v.008H3.75V6.75zm0 5.25h.008v.008H3.75V12zm0 5.25h.008v.008H3.75v-.008z" />
                                </svg>
                                <span class="sidebar-text truncate">Instrumen Aktif</span>
                            </a>
                        </div>
                        @endif

                        {{-- 3. Evidence SPMI --}}
                        @if (Route::has('spmi.evidence'))
                        <div>
                            <a href="{{ route('spmi.evidence') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('spmi.evidence*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Evidence SPMI">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="sidebar-text truncate">Evidence SPMI</span>
                            </a>
                        </div>
                        @endif

                        {{-- Manajemen Bukti Dokumen --}}
                        @if (Route::has('akreditasi.superadmin.bukti_dokumen'))
                        <div>
                            <a href="{{ route('akreditasi.superadmin.bukti_dokumen') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('akreditasi.superadmin.bukti_dokumen') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Manajemen Bukti Dokumen">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                                <span class="sidebar-text truncate">Manajemen Bukti Dokumen</span>
                            </a>
                        </div>
                        @endif

                        {{-- 4. Overview Dokumen Asesor --}}
                        @if (Route::has('spmi.overview'))
                        <div>
                            <a href="{{ route('spmi.overview') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('spmi.overview*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Overview Dokumen Asesor">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                </svg>
                                <span class="sidebar-text truncate">Overview Dokumen</span>
                            </a>
                        </div>
                        @endif

                    @elseif ($isReviewerRole)
                        @if (Route::has('reviewer.assessments'))
                            @php
                                $isReviewerAssessmentActive = request()->routeIs('reviewer.assessments*', 'reviewer.assessment-detail', 'reviewer.review-summary');
                            @endphp
                            <div>
                                <a href="{{ route('reviewer.assessments') }}"
                                    class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ $isReviewerAssessmentActive ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                    title="Penilaian Reviewer">
                                    <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12m-12 5.25h12m-12 5.25h12M3.75 6.75h.008v.008H3.75V6.75zm0 5.25h.008v.008H3.75V12zm0 5.25h.008v.008H3.75v-.008z" />
                                    </svg>
                                    <span class="sidebar-text truncate">Penilaian Reviewer</span>
                                </a>
                            </div>
                        @endif

                    @elseif ($isDosenRole)
                    {{-- ============================================================== --}}
                    {{-- MENU DOSEN TIM AKREDITASI --}}
                    {{-- ============================================================== --}}

                    <div class="sidebar-section-header pt-1 pb-1 px-3.5">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Portal Dosen Tim</p>
                    </div>

                    {{-- Tugas Saya --}}
                    <div>
                        <a href="{{ route('dosen.my-assignments') }}"
                            class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('dosen.my-assignments*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            title="Tugas Saya">
                            <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span class="sidebar-text truncate">Tugas Saya</span>
                        </a>
                    </div>

                @else
                        {{-- Urutan Role Kaprodi:
                             1. Project Akreditasi
                             2. Plotting Tim Akreditasi
                             3. Evidence SPMI
                             4. Laporan Akhir
                        --}}
                        {{-- 2. Plotting Tim Akreditasi (Kaprodi) --}}
                        @if (Route::has('kaprodi.plotting'))
                        <div>
                            <a href="{{ route('kaprodi.plotting') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('kaprodi.plotting*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Plotting Tim Akreditasi">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                </svg>
                                <span class="sidebar-text truncate">Plotting Tim Akreditasi</span>
                            </a>
                        </div>
                        @endif

                        {{-- Validasi & Monitoring Formulir --}}
                        @if (Route::has('validasi-monitoring.index'))
                        <div>
                            <a href="{{ route('validasi-monitoring.index') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('validasi-monitoring.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Validasi & Monitoring">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6" />
                                </svg>
                                <span class="sidebar-text truncate">Validasi &amp; Monitoring</span>
                            </a>
                        </div>
                        @endif

                        {{-- 3. Evidence SPMI --}}
                        <div>
                            <a href="{{ route('spmi.evidence') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('spmi.evidence*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Evidence SPMI">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="sidebar-text truncate">Evidence SPMI</span>
                            </a>
                        </div>

                        {{-- 4. Overview Dokumen Asesor --}}
                        @if (Route::has('spmi.overview'))
                        <div>
                            <a href="{{ route('spmi.overview') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('spmi.overview*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Overview Dokumen Asesor">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                </svg>
                                <span class="sidebar-text truncate">Overview Dokumen</span>
                            </a>
                        </div>
                        @endif

                        {{-- 5. Laporan Akhir --}}
                        <div>
                            <a href="{{ route('laporan-akhir.index') }}"
                                class="sidebar-link w-full flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group {{ request()->routeIs('laporan-akhir.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                title="Laporan Akhir">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                                <span class="sidebar-text truncate">Laporan Akhir</span>
                            </a>
                        </div>
                    @endif

                    {{-- ============================================================== --}}
                    {{-- SEKSI: MANAJEMEN & AKADEMIK --}}
                    {{-- ============================================================== --}}
                    <div class="sidebar-section-header pt-3 pb-1 px-3.5 border-t border-white/10 mt-3 mb-1">
                        <p class="sidebar-text text-[11px] font-bold uppercase tracking-wider text-white/50">Data & Akademik</p>
                    </div>

                    {{-- Pengguna --}}
                    @haspermission('user.read')
                    @php
                        $isUserMgmtActive = request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*');
                    @endphp
                    <div>
                        <button type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isUserMgmtActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-akun" title="Pengguna">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 fill-current text-white/90 group-hover:text-white" viewBox="0 0 24 24">
                                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
                                </svg>
                                <span class="sidebar-text truncate">Pengguna</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isUserMgmtActive ? 'rotate-180' : '' }}"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-akun"
                            data-is-active="{{ $isUserMgmtActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isUserMgmtActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            <a href="{{ route('users.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('users.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('users.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Manajemen Pengguna</span>
                            </a>
                            @hasrole('ADMINISTRATOR')
                            <a href="{{ route('roles.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('roles.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('roles.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Peran</span>
                            </a>
                            <a href="{{ route('permissions.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('permissions.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('permissions.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Hak Akses</span>
                            </a>
                            @endhasrole
                        </div>
                    </div>
                    @endhaspermission

                    {{-- Data Perguruan Tinggi --}}
                    @php
                        $isPtActive = request()->routeIs('perguruan-tinggi.*') || request()->routeIs('upps.*') || request()->routeIs('prodi.*') || request()->routeIs('program-studi.*') || request()->routeIs('tahun-akademik.*');
                    @endphp
                    <div>
                        <button type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isPtActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-pt" title="Perguruan Tinggi">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                                </svg>
                                <span class="sidebar-text truncate">Perguruan Tinggi</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isPtActive ? 'rotate-180' : '' }}"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-pt"
                            data-is-active="{{ $isPtActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isPtActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            <a href="{{ route('perguruan-tinggi.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('perguruan-tinggi.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('perguruan-tinggi.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Perguruan Tinggi</span>
                            </a>
                            <a href="{{ route('prodi.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ (request()->routeIs('prodi.*') || request()->routeIs('program-studi.*')) ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ (request()->routeIs('prodi.*') || request()->routeIs('program-studi.*')) ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Program Studi</span>
                            </a>
                            @if (Route::has('upps.index'))
                            <a href="{{ route('upps.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('upps.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('upps.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">UPPS</span>
                            </a>
                            @endif
                            <a href="{{ route('tahun-akademik.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('tahun-akademik.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('tahun-akademik.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Tahun Akademik</span>
                            </a>
                        </div>
                    </div>

                    {{-- Kemahasiswaan --}}
                    @php
                        $isKemahasiswaanActive = request()->routeIs('angkatan.*') || request()->routeIs('kelas.*') || request()->routeIs('mahasiswa.*') || request()->routeIs('nilai-mahasiswa.*') || request()->routeIs('lulusan.*') || request()->routeIs('kegiatan-mahasiswa.*') || request()->routeIs('prestasi-mahasiswa.*') || request()->routeIs('kemahasiswaan.jenis-prestasi.*');
                    @endphp
                    <div>
                        <button type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isKemahasiswaanActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-kemahasiswaan" title="Kemahasiswaan">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 text-white/90 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-5.25 6.557q0-.36.03-.715" />
                                </svg>
                                <span class="sidebar-text truncate">Kemahasiswaan</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isKemahasiswaanActive ? 'rotate-180' : '' }}"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-kemahasiswaan"
                            data-is-active="{{ $isKemahasiswaanActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isKemahasiswaanActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            <a href="{{ route('angkatan.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('angkatan.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('angkatan.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Angkatan</span>
                            </a>
                            <a href="{{ route('kelas.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('kelas.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('kelas.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Kelas</span>
                            </a>
                            <a href="{{ route('mahasiswa.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('mahasiswa.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('mahasiswa.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Data Mahasiswa</span>
                            </a>
                            @if (Route::has('nilai-mahasiswa.index'))
                            <a href="{{ route('nilai-mahasiswa.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('nilai-mahasiswa.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}"
                                title="Nilai Mahasiswa">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('nilai-mahasiswa.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Nilai Mahasiswa</span>
                            </a>
                            @endif
                            @if (Route::has('lulusan.index'))
                            <a href="{{ route('lulusan.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('lulusan.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}"
                                title="Lulusan">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('lulusan.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Lulusan</span>
                            </a>
                            @endif
                            @if (Route::has('kegiatan-mahasiswa.index'))
                            <a href="{{ route('kegiatan-mahasiswa.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('kegiatan-mahasiswa.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('kegiatan-mahasiswa.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Kegiatan Mahasiswa</span>
                            </a>
                            @endif
                            @if (Route::has('prestasi-mahasiswa.index'))
                            <a href="{{ route('prestasi-mahasiswa.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('prestasi-mahasiswa.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('prestasi-mahasiswa.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Prestasi Mahasiswa</span>
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- Kurikulum & Mata Kuliah --}}
                    @php
                        $isKurikulumMkActive = request()->routeIs('mata-kuliah.*') || request()->routeIs('kurikulum.*') || request()->routeIs('cpl.*');
                    @endphp
                    <div>
                        <button type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isKurikulumMkActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-kurikulum-mk" title="Kurikulum & Mata Kuliah">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 fill-none stroke-current text-white/90 group-hover:text-white" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                </svg>
                                <span class="sidebar-text truncate">Kurikulum & Mata Kuliah</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isKurikulumMkActive ? 'rotate-180' : '' }}"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-kurikulum-mk"
                            data-is-active="{{ $isKurikulumMkActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isKurikulumMkActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            <a href="{{ Route::has('kurikulum.index') ? route('kurikulum.index') : '#' }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('kurikulum.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('kurikulum.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Kurikulum</span>
                            </a>
                            <a href="{{ route('mata-kuliah.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('mata-kuliah.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('mata-kuliah.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Mata Kuliah</span>
                            </a>
                            @if (Route::has('cpl.index'))
                            <a href="{{ route('cpl.index') }}"
                                class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('cpl.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('cpl.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Capaian Pembelajaran (CPL)</span>
                            </a>
                            @endif
                        </div>
                    </div>

                    {{-- SDM --}}
                    @php
                        $isTendikPage = request()->routeIs('tenaga-kependidikan.*') || request()->routeIs('tenaga-pendidikan.*') || (request()->routeIs('pendidikan.*') && (request()->filled('id_tendik') || !empty($selectedTendik)));
                        $isDosenPage = request()->routeIs('dosen.*') || (request()->routeIs('pendidikan.*') && !empty($isDosen)) || (request()->routeIs('pendidikan.*') && (request()->filled('id_dosen') || !empty($selectedDosen)));
                        $isMitraPage = request()->routeIs('mitra.*');
                        $isKerjasamaSdmPage = request()->routeIs('kerja-sama.*') || request()->routeIs('sdm-kerjasama.*') || request()->routeIs('kerjasama-sdm.*');
                        $isSdmActive = $isDosenPage || $isTendikPage || $isMitraPage || $isKerjasamaSdmPage;
                    @endphp
                    <div>
                        <button
                            type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isSdmActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-sdm"
                            title="SDM"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 fill-current text-white/90 group-hover:text-white" viewBox="0 0 24 24">
                                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                                </svg>
                                <span class="sidebar-text truncate">SDM</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isSdmActive ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-sdm"
                            data-is-active="{{ $isSdmActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isSdmActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            <a href="{{ Route::has('dosen.index') ? route('dosen.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ $isDosenPage ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isDosenPage ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Dosen</span>
                            </a>
                            <a href="{{ Route::has('tenaga-kependidikan.index') ? route('tenaga-kependidikan.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ $isTendikPage ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isTendikPage ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Tendik (Tenaga pendidikan)</span>
                            </a>
                            <a href="{{ Route::has('mitra.index') ? route('mitra.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ $isMitraPage ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isMitraPage ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Mitra</span>
                            </a>
                            <a href="{{ Route::has('kerja-sama.index') ? route('kerja-sama.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ $isKerjasamaSdmPage ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isKerjasamaSdmPage ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Kerja Sama</span>
                            </a>
                        </div>
                    </div>

                    {{-- Tri Dharma --}}
                    @php
                        $isPenelitianPkmPage = request()->routeIs('penelitian.*') || request()->routeIs('pkm.*') || request()->routeIs('penelitian-pkm.*');
                        $isLuaranPage = request()->routeIs('luaran.*') || request()->routeIs('luaran-tridharma.*');
                        $isTridharmaActive = $isPenelitianPkmPage || $isLuaranPage;
                    @endphp
                    <div>
                        <button
                            type="button"
                            class="sidebar-link submenu-toggle-btn w-full flex items-center justify-between gap-3.5 px-3.5 py-3 rounded-2xl text-sm font-semibold {{ $isTridharmaActive ? 'bg-white/15 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }} transition-all duration-150 group cursor-pointer"
                            data-target="submenu-tridharma"
                            title="Tri Dharma"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <svg class="w-6 h-6 shrink-0 fill-current text-white/90 group-hover:text-white" viewBox="0 0 70 70">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M59.5 0.2L60.6 1.8L60.6 58.1L57.5 61.9L60.6 65.4L60.6 69.6L59.9 70L13 70L11.2 69.1L10.2 68.2L9.4 66.2L9.4 3.8L10.2 1.8L13.2 0ZM51 21.2L35.4 14L34 14.1L31 15.9L29.6 16.1L19.1 21L19.1 22L22.1 23L23 23.9L23 27.2L22 28.6L21.8 30L22 32.9L22.9 34.2L21.2 38.9L21.9 41.5L23.5 42.6L24.6 42.6L25.8 42.1L26.9 40.5L26.9 38.2L25.5 35L26.5 31.9L26.4 28.9L25.1 26.5L25.5 25L26.8 25.1L35.1 29L48.8 23L50.8 22ZM14 64.8L14.5 65.4L54.8 65.4L55.1 64.5L53.1 62.6L52.9 61.6L54.9 59.6L55.2 58.6L54.5 58.2L14.8 58.2L14 59.1ZM44.6 29.2L42.9 29.1L34.9 32.8L31.1 31L29.8 31L29 35.6L30 39.8L32.1 40.9L37.4 41L41 39.9L42.5 38.9L44 37.1L44.6 35.2Z" />
                                </svg>
                                <span class="sidebar-text truncate">Tri Dharma</span>
                            </div>
                            <svg class="submenu-chevron sidebar-chevron w-4 h-4 text-white/60 group-hover:text-white transition-transform duration-200 {{ $isTridharmaActive ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div id="submenu-tridharma"
                            data-is-active="{{ $isTridharmaActive ? 'true' : 'false' }}"
                            class="submenu-container {{ $isTridharmaActive ? '' : 'hidden' }} pl-10 pr-2 pt-1 pb-1 space-y-1.5">
                            @php
                                $isPenelitianActive = request()->routeIs('penelitian.*') || request()->routeIs('penelitian-pkm.*');
                            @endphp
                            <a href="{{ Route::has('penelitian.index') ? route('penelitian.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ $isPenelitianActive ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isPenelitianActive ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Penelitian</span>
                            </a>
                            <a href="{{ Route::has('pkm.index') ? route('pkm.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('pkm.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('pkm.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">PkM</span>
                            </a>
                            <a href="{{ Route::has('luaran.index') ? route('luaran.index') : '#' }}" class="flex items-center gap-2.5 py-2.5 px-3.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('luaran.*') ? 'bg-white/20 text-white shadow-xs font-bold' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('luaran.*') ? 'bg-secondary' : 'bg-white/40' }} shrink-0"></span>
                                <span class="truncate">Luaran</span>
                            </a>
                        </div>
                    </div>

                @endif

            </nav>
        </div>
    </div>
</aside>
