{{-- resources/views/pages/dosen/my_assignments.blade.php --}}
@extends('layouts.app')

@section('title', 'Tugas Saya - Tim Akreditasi')

@section('content')
<style>
    .dosen-assignment-list { container-type: inline-size; }
    .dosen-assignment-list .assignment-row[hidden] { display: none; }

    @container (max-width: 960px) {
        .dosen-assignment-list table,
        .dosen-assignment-list tbody { display: block; }
        .dosen-assignment-list thead {
            position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%);
        }
        .dosen-assignment-list .assignment-row {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            grid-template-areas: "code role status" "title title title" "actions actions actions";
            align-items: start;
            gap: .65rem;
            padding: 1rem;
        }
        .dosen-assignment-list .assignment-row > td { padding: 0; min-width: 0; }
        .dosen-assignment-list .assignment-code { grid-area: code; }
        .dosen-assignment-list .assignment-role { grid-area: role; text-align: left; }
        .dosen-assignment-list .assignment-role > div { display: none; }
        .dosen-assignment-list .status-cell { grid-area: status; }
        .dosen-assignment-list .assignment-title { grid-area: title; overflow-wrap: anywhere; }
        .dosen-assignment-list .action-cell { grid-area: actions; }
        .dosen-assignment-list .action-cell > div { justify-content: flex-start; }
    }
</style>

<div class="space-y-6 pb-12">

    <!-- Toast Notification -->
    <x-toast />

    @php
        $totalAssignments = count($assignments);
        $belumCount = 0;
        $adaCount = 0;
        $picCount = 0;
        $pjCount = 0;
        $revisiCount = 0;

        foreach ($assignments as $assignment) {
            if (! empty($assignment['has_bukti'])) {
                $adaCount++;
            } else {
                $belumCount++;
            }

            if (! empty($assignment['needs_revision'])) {
                $revisiCount++;
            }

            if (strtoupper((string) ($assignment['role'] ?? 'PIC')) === 'PJ') {
                $pjCount++;
            } else {
                $picCount++;
            }
        }
        $initialAssignmentFilter = $revisiCount > 0 ? 'revisi' : ($belumCount > 0 ? 'belum' : 'semua');
    @endphp

    <!-- 1. Header Halaman -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <p class="text-xs sm:text-sm text-[#5A6E85] mt-1">
                Daftar butir indikator borang yang ditugaskan kepada Anda sebagai <strong>Penanggung Jawab (PJ)</strong> atau <strong>Pelaksana (PIC)</strong>.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-white border border-[#EAEAEA] text-gray-700 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Masuk sebagai: <strong>{{ $userName }}</strong></span>
            </span>
        </div>
    </div>

    <!-- 2. Kartu Metrik Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Butir Ditugaskan -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Tugas</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-primary font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-extrabold text-primary leading-none">{{ $stats['total'] }}</div>
                <p class="text-[11px] text-gray-400 mt-1">Butir indikator borang</p>
            </div>
        </div>

        <!-- Peran PJ -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider">Sebagai PJ</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-700 font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-extrabold text-indigo-800 leading-none">{{ $stats['pj'] }}</div>
                <p class="text-[11px] text-gray-400 mt-1">Penanggung jawab mutu</p>
            </div>
        </div>

        <!-- Peran PIC -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Sebagai PIC</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-700 font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-extrabold text-emerald-800 leading-none">{{ $stats['pic'] }}</div>
                <p class="text-[11px] text-gray-400 mt-1">Pelaksana pengisi bukti</p>
            </div>
        </div>

        <!-- Progress Kelengkapan Bukti -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Bukti Terunggah</span>
                <span class="text-xs font-black text-primary">{{ $stats['persen'] }}%</span>
            </div>
            <div class="mt-3 space-y-1.5">
                <div class="text-2xl font-extrabold text-primary leading-none">{{ $stats['terisi'] }} / {{ $stats['total'] }}</div>
                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: {{ $stats['persen'] }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Panel Utama Tabel Penugasan -->
    <div class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xs overflow-hidden">
        <!-- Header Panel & Filter -->
        <div class="p-5 border-b border-[#EAEAEA] flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white">
            <div>
                <h2 class="text-base font-extrabold text-primary tracking-tight">Daftar Indikator yang Ditugaskan</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Khusus peran <strong>PIC</strong>, silakan unggah tautan folder/berkas Google Drive yang memuat seluruh bukti pendukung.
                </p>
            </div>

            <!-- Filter Tabs -->
            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl border border-[#EAEAEA] bg-gray-50 p-1 select-none" role="tablist" aria-label="Filter tugas">
                <button type="button" onclick="filterAssignments('semua')" id="tab-semua" aria-pressed="{{ $initialAssignmentFilter === 'semua' ? 'true' : 'false' }}" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer {{ $initialAssignmentFilter === 'semua' ? 'bg-primary text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100' }}">
                    Semua <span class="text-[10px] text-gray-400">({{ $totalAssignments }})</span>
                </button>
                <button type="button" onclick="filterAssignments('belum')" id="tab-belum" aria-pressed="{{ $initialAssignmentFilter === 'belum' ? 'true' : 'false' }}" title="Belum Ada Bukti" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer {{ $initialAssignmentFilter === 'belum' ? 'bg-primary text-white shadow-xs' : 'bg-white text-gray-600 hover:bg-gray-100' }}">
                    Belum <span class="text-[10px] opacity-80">({{ $belumCount }})</span>
                </button>
                <button type="button" onclick="filterAssignments('ada')" id="tab-ada" aria-pressed="false" title="Sudah Ada Bukti" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer">
                    Ada Bukti <span class="text-[10px] text-gray-400">({{ $adaCount }})</span>
                </button>
                <button type="button" onclick="filterAssignments('revisi')" id="tab-revisi" aria-pressed="{{ $initialAssignmentFilter === 'revisi' ? 'true' : 'false' }}" title="Indikator Perlu Revisi" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg transition-colors cursor-pointer {{ $initialAssignmentFilter === 'revisi' ? 'bg-primary text-white shadow-xs' : 'bg-white text-rose-700 border border-rose-200 hover:bg-gray-100' }}">
                    Perlu Revisi <span class="text-[10px] {{ $revisiCount > 0 ? 'text-rose-600 font-extrabold' : 'text-gray-400' }}">({{ $revisiCount }})</span>
                </button>
                <button type="button" onclick="filterAssignments('pic')" id="tab-pic" aria-pressed="false" title="Peran PIC" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer">
                    PIC <span class="text-[10px] text-gray-400">({{ $picCount }})</span>
                </button>
                <button type="button" onclick="filterAssignments('pj')" id="tab-pj" aria-pressed="false" title="Peran PJ" class="filter-btn inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer">
                    PJ <span class="text-[10px] text-gray-400">({{ $pjCount }})</span>
                </button>
            </div>
        </div>

        @if($revisiCount > 0)
            <div class="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 flex items-start gap-2.5 text-xs text-rose-800">
                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <div>
                    <span class="font-bold">Ada {{ $revisiCount }} indikator yang memerlukan revisi.</span>
                    Periksa catatan revisi pada indikator terkait lalu perbarui narasi atau tautan bukti.
                </div>
            </div>
        @endif

        <!-- Tabel List Penugasan -->
        <div class="dosen-assignment-list overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-[#EAEAEA]">
                        <th class="py-3.5 px-5 w-28 whitespace-nowrap">Kode</th>
                        <th class="py-3.5 px-5 min-w-[280px]">Butir Indikator Penilaian</th>
                        <th class="py-3.5 px-5 w-36 text-center whitespace-nowrap">Peran Anda</th>
                        <th class="py-3.5 px-5 w-40 text-center whitespace-nowrap">Status Bukti</th>
                        <th class="py-3.5 px-5 w-64 text-right whitespace-nowrap">Aksi Bukti &amp; Narasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm" id="table-assignments-body">
                    @forelse($assignments as $item)
                        @php
                            $roleUpper = strtoupper($item['role'] ?? 'PIC');
                            $hasBukti = !empty($item['has_bukti']);
                            $evidenceUrl = $item['evidence_url'] ?? null;
                            $evidenceUrls = is_array($item['evidence_urls'] ?? null)
                                ? array_values(array_filter($item['evidence_urls'], 'is_string'))
                                : ($evidenceUrl ? [$evidenceUrl] : []);
                            $evidenceNotes = $item['evidence_notes'] ?? '';
                            $code = $item['kode_indikator'] ?? 'Indikator';
                            $desc = $item['deskripsi'] ?? 'Deskripsi butir indikator';
                            $bobot = $item['bobot'] ?? 1.0;
                            $indId = $item['id_indikator'] ?? 1;
                            $projId = $item['id_project'] ?? 1;
                            $kalimatOtomatis = is_array($item['kalimat_otomatis'] ?? null) ? $item['kalimat_otomatis'] : [];
                            $kalimatTeks = $kalimatOtomatis['teks'] ?? '';
                            $kalimatStatus = $kalimatOtomatis['status'] ?? null;
                            $kalimatSumber = $kalimatOtomatis['sumber'] ?? '';
                            $kalimatSumber = is_scalar($kalimatSumber) ? trim((string) $kalimatSumber) : '';
                            $narasiPic = $item['narasi_pic'] ?? '';
                            $narasiLengkap = $item['narasi_lengkap'] ?? null;
                            $evidenceAuto = is_array($item['evidence']['auto'] ?? null) ? $item['evidence']['auto'] : [];
                            $evidencePic = is_array($item['evidence']['pic'] ?? null) ? $item['evidence']['pic'] : [];
                            $canEdit = is_array($item['can_edit'] ?? null) ? $item['can_edit'] : [];
                            $canEditNarasi = (bool) ($canEdit['narasi_pic'] ?? true);
                            $canEditLink = (bool) ($canEdit['link_evidence_pic'] ?? true);
                            $canEditKalimat = (bool) ($canEdit['kalimat_otomatis'] ?? false);
                            $isSimulation = ! empty($item['is_simulation']);
                            $statusValidasi = (string) ($item['status_validasi'] ?? '');
                            $catatanRevisi = trim((string) ($item['catatan_revisi'] ?? ''));
                            $needsRevision = ! empty($item['needs_revision']);
                            $statusValidasiNorm = strtolower(str_replace([' ', '-'], '_', $statusValidasi));
                        @endphp
                        <tr
                            @if(($initialAssignmentFilter === 'revisi' && !$needsRevision) || ($initialAssignmentFilter === 'belum' && $hasBukti)) hidden @endif
                            class="assignment-row hover:bg-slate-50/60 transition-colors {{ $needsRevision ? 'bg-rose-50/30' : '' }}"
                            data-has-bukti="{{ $hasBukti ? 'true' : 'false' }}"
                            data-revisi="{{ $needsRevision ? 'true' : 'false' }}"
                            data-role="{{ strtolower($roleUpper) }}"
                            data-indicator-id="{{ $indId }}"
                            data-project-id="{{ $projId }}"
                            data-code="{{ $code }}"
                            data-narasi-pic="{{ $narasiPic }}"
                            data-description="{{ $desc }}"
                            data-evidence-url="{{ $evidenceUrl ?? '' }}"
                            data-evidence-links="{{ json_encode($evidenceUrls) }}"
                            data-evidence-notes="{{ $evidenceNotes }}"
                            data-can-edit-narasi="{{ $canEditNarasi ? 'true' : 'false' }}"
                            data-can-edit-link="{{ $canEditLink ? 'true' : 'false' }}"
                            id="row-{{ $code }}"
                        >
                            <!-- Kode Indikator -->
                            <td class="assignment-code py-4 px-5 align-top">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-sky-50 text-additional font-extrabold text-xs border border-sky-100">
                                    {{ $code }}
                                </span>
                                <div class="text-[10px] text-gray-400 font-semibold mt-1">Bobot: {{ $bobot }}</div>
                                @if($kalimatStatus)
                                    <div class="mt-1 text-[10px] font-bold text-slate-500">{{ $kalimatStatus }}</div>
                                @endif
                            </td>

                            <!-- Judul & Deskripsi -->
                            <td class="assignment-title py-4 px-5 align-top">
                                <div class="font-bold text-primary text-sm leading-snug">{{ $desc }}</div>
                                <div class="text-[11px] text-gray-400 mt-1 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                    </svg>
                                    <span>{{ $item['nama_project'] ?? 'Project Akreditasi' }}</span>
                                </div>
                                <details class="mt-2 assignment-details">
                                    <summary class="w-fit cursor-pointer rounded-lg border border-sky-100 bg-sky-50 px-3 py-2 text-xs font-bold text-additional hover:bg-sky-100">
                                        Rincian tugas<span class="sr-only"> {{ $code }}</span>
                                    </summary>
                                    @if($needsRevision)
                                        <div class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs leading-relaxed text-rose-900">
                                            <strong class="text-[10px] font-extrabold uppercase tracking-wider text-rose-700 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                                </svg>
                                                Catatan Revisi
                                            </strong>
                                            <p class="mt-1">{{ $catatanRevisi !== '' ? $catatanRevisi : 'Periksa kembali narasi dan bukti pendukung.' }}</p>
                                        </div>
                                    @endif
                                    @if($narasiPic === '' && empty($evidenceNotes) && $evidenceAuto === [])
                                        <p class="mt-2 text-xs text-slate-500 assignment-details-empty">Belum ada narasi PIC atau bukti.</p>
                                    @endif
                                    <div class="flex flex-wrap gap-x-4 assignment-details-content">
                                        @if($narasiPic !== '')
                                            <div class="mt-2 min-w-0 flex-1 basis-56 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-700 narasi-pic-block">
                                                <strong class="font-bold text-primary">Narasi PIC</strong>
                                                <p class="mt-1 break-words">{{ $narasiPic }}</p>
                                            </div>
                                        @endif

                                        @if(!empty($evidenceNotes) || $evidenceAuto !== [])
                                            <div class="mt-2 min-w-0 flex-1 basis-56 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-700">
                                                <strong class="font-bold text-primary">Bukti pendukung</strong>
                                                @if(!empty($evidenceNotes))
                                                    <p class="mt-1 break-words">{{ $evidenceNotes }}</p>
                                                @endif
                                                @if($evidenceAuto !== [])
                                                    <p class="mt-1">{{ count($evidenceAuto) }} lampiran otomatis</p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    @if($kalimatTeks !== '' || ($narasiLengkap !== null && $narasiLengkap !== '') || $isSimulation)
                                        <details class="mt-2 border-t border-slate-200 pt-2 text-xs text-slate-600">
                                            <summary class="w-fit cursor-pointer font-semibold text-additional hover:underline">
                                                Referensi narasi<span class="sr-only"> {{ $code }}</span>
                                            </summary>
                                            @if($isSimulation)
                                                <p class="mt-2 font-semibold text-amber-800">Data simulasi</p>
                                            @endif
                                            @if($kalimatTeks !== '')
                                                <div class="mt-2">
                                                    <strong class="text-primary">Kalimat otomatis</strong>
                                                    <p class="mt-1 break-words">{{ $kalimatTeks }}</p>
                                                    @if($kalimatSumber !== '')
                                                        <p class="mt-1 text-slate-500">Sumber: {{ $kalimatSumber }}</p>
                                                    @endif
                                                </div>
                                            @endif
                                            @if($narasiLengkap !== null && $narasiLengkap !== '')
                                                <div class="mt-2">
                                                    <strong class="text-primary">Narasi lengkap</strong>
                                                    <p class="mt-1 break-words">{{ $narasiLengkap }}</p>
                                                </div>
                                            @endif
                                        </details>
                                    @endif
                                </details>
                            </td>

                            <!-- Peran Dosen -->
                            <td class="assignment-role py-4 px-5 align-top text-center whitespace-nowrap">
                                @if($roleUpper === 'PJ')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-black bg-indigo-50 text-indigo-700 border border-indigo-200/80" title="Penanggung Jawab">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                        PJ
                                    </span>
                                    <div class="mt-1 text-[10px] font-semibold text-indigo-500">Penanggung Jawab</div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200/80" title="Pelaksana">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        PIC
                                    </span>
                                    <div class="mt-1 text-[10px] font-semibold text-emerald-600">Pelaksana</div>
                                @endif
                            </td>

                            <!-- Status Bukti -->
                            <td class="py-4 px-5 align-top text-center whitespace-nowrap status-cell">
                                <div class="inline-flex flex-col items-center gap-1.5">
                                    @if($hasBukti)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 evidence-status-badge">
                                            <span aria-hidden="true" class="text-emerald-600">&#10003;</span>
                                            Tautan Terisi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/80 evidence-status-badge">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Belum Ada Bukti
                                        </span>
                                    @endif

                                    @if($needsRevision)
                                        <span class="order-first inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                            Perlu Revisi
                                        </span>
                                    @elseif(in_array($statusValidasiNorm, ['siap_ditinjau', 'disetujui', 'valid'], true))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                            Disetujui
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td class="py-4 px-5 align-top text-right action-cell">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if($hasBukti && $evidenceUrl)
                                        @php $resolvedDosenEvidenceUrl = \App\Support\EvidenceUrl::resolve($evidenceUrl) ?? $evidenceUrl; @endphp
                                        <a 
                                            href="{{ $resolvedDosenEvidenceUrl }}"
                                            target="_blank" 
                                            rel="noopener noreferrer" 
                                            class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-additional text-xs font-bold border border-sky-100 transition-colors"
                                            title="Buka Google Drive"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                            Buka Drive
                                        </a>
                                    @endif

                                    @if($canEditNarasi)
                                        <button
                                            type="button"
                                            onclick="openNarasiModalFromRow(this)"
                                            class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl border border-primary/30 bg-white text-primary text-xs font-bold hover:bg-primary/5 transition-colors cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 012.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                            </svg>
                                            {{ $hasBukti ? 'Edit Narasi & Bukti' : 'Isi Narasi & Bukti' }}
                                        </button>
                                    @elseif($canEditLink)
                                        <button
                                            type="button"
                                            onclick="openEvidenceModalFromRow(this)"
                                            class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl bg-primary hover:bg-additional text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                            {{ $hasBukti ? 'Ubah Link Drive' : 'Unggah Link Drive' }}
                                        </button>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400 whitespace-nowrap">Hanya dapat divalidasi</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <svg class="w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="text-sm font-bold text-gray-500">Belum ada butir penugasan untuk Anda</p>
                                    <p class="text-xs text-gray-400">
                                        {{ $assignmentError ?: 'Kaprodi belum menetapkan indikator borang kepada akun Anda di database.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Edit Narasi PIC (hanya narasi_pic dan tautan PIC) -->
<div id="modal-edit-narasi-pic" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-[2px] select-none" role="dialog" aria-modal="true" aria-labelledby="narasi-pic-title">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-gray-100">
        <div class="flex items-start justify-between gap-3 border-b border-[#EAEAEA] pb-4">
            <div>
                <h2 id="narasi-pic-title" class="text-base font-extrabold text-primary">Isi Narasi &amp; Bukti PIC</h2>
                <p class="mt-0.5 text-xs text-gray-500">Hanya narasi PIC dan tautan bukti PIC yang dapat diubah.</p>
            </div>
            <button type="button" onclick="closeNarasiModal()" class="rounded-lg px-2 py-1 text-gray-400 hover:bg-gray-100" aria-label="Tutup">&times;</button>
        </div>
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs font-bold text-amber-800" role="status">
            Kalimat otomatis tidak dapat diubah setelah dibuat.
        </div>
        <div class="mt-4 space-y-3">
            <div>
                <label for="narasi-pic-text" class="mb-1 block text-xs font-bold text-gray-700">Narasi PIC</label>
                <textarea id="narasi-pic-text" rows="6" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"></textarea>
            </div>
            <div id="narasi-pic-link-group">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-bold text-gray-700">Tautan Bukti PIC</p>
                    <button type="button" id="narasi-pic-link-add" class="rounded-lg border border-sky-200 px-2.5 py-1 text-[11px] font-bold text-sky-700 hover:bg-sky-50">+ Tambah bukti</button>
                </div>
                <div id="narasi-pic-link-list" class="mt-1 space-y-2"></div>
                <p id="narasi-pic-link-hint" class="mt-1 text-[10px] text-gray-400">Satu indikator dapat memiliki beberapa tautan bukti PIC.</p>
            </div>
            <p id="narasi-pic-status" class="text-xs text-gray-500" aria-live="polite"></p>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="closeNarasiModal()" class="rounded-xl bg-gray-100 px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-200">Batal</button>
            <button type="button" id="narasi-pic-save" onclick="saveNarasiPic()" class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary/90 disabled:opacity-60">Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Upload Evidence Link Component -->
<x-modal-upload-evidence-link id="modal-upload-evidence-link" />

<script>
    const TAB_ACTIVE = ['bg-primary', 'text-white', 'shadow-xs'];
    const TAB_INACTIVE = ['bg-white', 'text-gray-600', 'hover:bg-gray-100'];

    function filterAssignments(type) {
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove(...TAB_ACTIVE);
            btn.classList.add(...TAB_INACTIVE);
            btn.setAttribute('aria-pressed', 'false');
            btn.querySelectorAll('span').forEach(span => span.classList.add('text-gray-400'));
        });

        const activeBtn = document.getElementById('tab-' + type);
        if (activeBtn) {
            activeBtn.classList.remove(...TAB_INACTIVE);
            activeBtn.classList.add(...TAB_ACTIVE);
            activeBtn.setAttribute('aria-pressed', 'true');
            activeBtn.querySelectorAll('span').forEach(span => span.classList.remove('text-gray-400'));
        }

        const rows = document.querySelectorAll('.assignment-row');
        rows.forEach(row => {
            const hasBukti = row.getAttribute('data-has-bukti') === 'true';
            const isRevisi = row.getAttribute('data-revisi') === 'true';
            const role = row.getAttribute('data-role');

            row.hidden = (type === 'belum' && hasBukti)
                || (type === 'ada' && !hasBukti)
                || (type === 'revisi' && !isRevisi)
                || (type === 'pic' && role !== 'pic')
                || (type === 'pj' && role !== 'pj');
        });
    }

    // Edit narasi PIC: payload berisi narasi_pic plus kumpulan tautan evidences[].
    let narasiPicContext = null;

    function narasiPicLinksFromRow(row) {
        try {
            const parsed = JSON.parse(row.getAttribute('data-evidence-links') || '[]');
            if (!Array.isArray(parsed)) return [];
            return parsed.filter(link => typeof link === 'string' && link.trim() !== '').map(link => link.trim());
        } catch (error) {
            return [];
        }
    }

    function createNarasiPicLinkRow(value = '', removable = true) {
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';

        const input = document.createElement('input');
        input.type = 'url';
        input.value = value;
        input.placeholder = 'https://drive.google.com/...';
        input.className = 'w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
        input.dataset.narasiPicLink = 'true';
        input.disabled = narasiPicContext?.canEditLink === false;
        row.appendChild(input);

        if (removable && narasiPicContext?.canEditLink !== false) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 rounded-lg border border-rose-200 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-50';
            remove.textContent = 'Hapus';
            remove.addEventListener('click', () => row.remove());
            row.appendChild(remove);
        }

        return row;
    }

    function renderNarasiPicLinks(links) {
        const list = document.getElementById('narasi-pic-link-list');
        if (!list) return;
        list.replaceChildren();
        const values = Array.isArray(links) && links.length > 0 ? links : [''];
        values.forEach((link, index) => {
            list.appendChild(createNarasiPicLinkRow(link, values.length > 1 || index > 0));
        });
        const addButton = document.getElementById('narasi-pic-link-add');
        if (addButton) addButton.classList.toggle('hidden', narasiPicContext?.canEditLink === false);
    }

    function collectNarasiPicLinks() {
        const links = [];
        const invalid = [];
        document.querySelectorAll('#narasi-pic-link-list input[data-narasi-pic-link]').forEach(input => {
            const value = input.value.trim();
            if (value === '') return;
            try {
                const parsed = new URL(value);
                if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error('Skema tidak didukung');
                if (!links.includes(value)) links.push(value);
            } catch (error) {
                invalid.push(value);
            }
        });
        return { links, invalid };
    }

    function rowContext(button) {
        const row = button.closest('.assignment-row');
        if (!row) return null;

        return {
            row,
            indicatorId: row.getAttribute('data-indicator-id') || '1',
            projectId: row.getAttribute('data-project-id') || '1',
            code: row.getAttribute('data-code') || '',
            narasiPic: row.getAttribute('data-narasi-pic') || '',
            linkEvidence: row.getAttribute('data-evidence-url') || '',
            evidenceLinks: narasiPicLinksFromRow(row),
            evidenceNotes: row.getAttribute('data-evidence-notes') || '',
            description: row.getAttribute('data-description') || '',
            canEditNarasi: row.getAttribute('data-can-edit-narasi') === 'true',
            canEditLink: row.getAttribute('data-can-edit-link') === 'true',
            hasBukti: row.getAttribute('data-has-bukti') === 'true',
        };
    }

    function openNarasiModalFromRow(button) {
        const context = rowContext(button);
        if (!context) return;

        openNarasiModal({
            indicatorId: context.indicatorId,
            projectId: context.projectId,
            code: context.code,
            narasiPic: context.narasiPic,
            linkEvidence: context.linkEvidence,
            evidenceLinks: context.evidenceLinks,
            canEditLink: context.canEditLink,
            hasBukti: context.hasBukti,
        });
    }

    function openEvidenceModalFromRow(button) {
        const context = rowContext(button);
        if (!context) return;

        openUploadEvidenceModal('modal-upload-evidence-link', {
            indicatorId: context.indicatorId,
            projectId: context.projectId,
            code: context.code,
            description: context.description,
            existingUrl: context.linkEvidence,
            existingNotes: context.evidenceNotes,
        });
    }

    function openNarasiModal(context) {
        narasiPicContext = {
            ...(context || {}),
            canEditLink: context?.canEditLink !== false,
        };

        const linkGroup = document.getElementById('narasi-pic-link-group');
        renderNarasiPicLinks(context?.evidenceLinks ?? []);
        linkGroup.classList.toggle('hidden', !narasiPicContext.canEditLink);

        document.getElementById('narasi-pic-text').value = context?.narasiPic ?? '';
        document.getElementById('narasi-pic-status').textContent = '';
        document.getElementById('modal-edit-narasi-pic').classList.remove('hidden');
    }

    function closeNarasiModal() {
        document.getElementById('modal-edit-narasi-pic').classList.add('hidden');
        narasiPicContext = null;
    }

    function refreshAssignmentCounts() {
        const rows = Array.from(document.querySelectorAll('.assignment-row'));
        const counts = {
            semua: rows.length,
            belum: rows.filter(row => row.getAttribute('data-has-bukti') !== 'true').length,
            ada: rows.filter(row => row.getAttribute('data-has-bukti') === 'true').length,
            pic: rows.filter(row => row.getAttribute('data-role') === 'pic').length,
            pj: rows.filter(row => row.getAttribute('data-role') === 'pj').length,
        };

        Object.entries(counts).forEach(([key, value]) => {
            const countEl = document.querySelector('#tab-' + key + ' span');
            if (countEl) countEl.textContent = '(' + value + ')';
        });
    }

    function renderEvidenceStatus(row, hasBukti) {
        row.setAttribute('data-has-bukti', hasBukti ? 'true' : 'false');
        const cell = row.querySelector('.status-cell');
        if (!cell) return;

        const badge = document.createElement('span');
        badge.className = hasBukti
            ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80'
            : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/80';

        const icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.className = hasBukti ? 'text-emerald-600' : 'w-1.5 h-1.5 rounded-full bg-amber-500';
        icon.textContent = hasBukti ? '✓' : '';
        badge.appendChild(icon);
        badge.appendChild(document.createTextNode(hasBukti ? ' Tautan Terisi' : ' Belum Ada Bukti'));
        badge.classList.add('evidence-status-badge');
        cell.querySelector('.evidence-status-badge')?.replaceWith(badge);
        refreshAssignmentCounts();
    }

    function renderEvidenceActions(row, urls, notes) {
        const cell = row.querySelector('.action-cell');
        if (!cell) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-wrap items-center justify-end gap-2';

        const links = (Array.isArray(urls) ? urls : [urls])
            .map(url => (url || '').trim())
            .filter((url, index, all) => url !== '' && all.indexOf(url) === index);
        const link = links[0] || '';
        const canEditNarasi = row.getAttribute('data-can-edit-narasi') === 'true';
        const canEditLink = row.getAttribute('data-can-edit-link') === 'true';

        links.forEach((item, index) => {
            const openLink = document.createElement('a');
            openLink.href = item;
            openLink.target = '_blank';
            openLink.rel = 'noopener noreferrer';
            openLink.title = 'Buka Google Drive';
            openLink.className = 'inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-additional text-xs font-bold border border-sky-100 transition-colors';
            openLink.textContent = links.length > 1 ? `Buka Bukti ${index + 1}` : 'Buka Drive';
            wrapper.appendChild(openLink);
        });

        if (canEditNarasi) {
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl border border-primary/30 bg-white text-primary text-xs font-bold hover:bg-primary/5 transition-colors cursor-pointer';
            editButton.textContent = link
                ? (links.length > 1 ? `Edit Narasi & ${links.length} Bukti` : 'Edit Narasi & Bukti')
                : 'Isi Narasi & Bukti';
            editButton.addEventListener('click', () => openNarasiModalFromRow(editButton));
            wrapper.appendChild(editButton);
        } else if (canEditLink) {
            const linkButton = document.createElement('button');
            linkButton.type = 'button';
            linkButton.className = 'inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1.5 rounded-xl bg-primary hover:bg-additional text-white text-xs font-bold transition-colors shadow-xs cursor-pointer';
            linkButton.textContent = link ? 'Ubah Link Drive' : 'Unggah Link Drive';
            linkButton.addEventListener('click', () => openEvidenceModalFromRow(linkButton));
            wrapper.appendChild(linkButton);
        } else {
            const fallback = document.createElement('span');
            fallback.className = 'text-[10px] font-bold text-slate-400 whitespace-nowrap';
            fallback.textContent = 'Hanya dapat divalidasi';
            wrapper.appendChild(fallback);
        }

        cell.replaceChildren(wrapper);
        row.setAttribute('data-evidence-url', link);
        row.setAttribute('data-evidence-links', JSON.stringify(links));
        row.setAttribute('data-evidence-notes', notes || '');
    }

    async function saveNarasiPic() {
        if (!narasiPicContext) return;
        const saveButton = document.getElementById('narasi-pic-save');
        const status = document.getElementById('narasi-pic-status');
        const narasiText = document.getElementById('narasi-pic-text').value;
        const collected = collectNarasiPicLinks();
        if (collected.invalid.length > 0) {
            status.textContent = `Tautan bukti tidak valid: ${collected.invalid.join(', ')}`;
            return;
        }
        const payload = { narasi_pic: narasiText };
        if (narasiPicContext.canEditLink) {
            payload.link_evidence = collected.links[0] ?? '';
            payload.evidences = collected.links;
        }

        saveButton.disabled = true;
        status.textContent = 'Menyimpan narasi PIC...';
        try {
            const url = `{{ url('/akreditasi/projects') }}/${encodeURIComponent(narasiPicContext.projectId)}/indicators/${encodeURIComponent(narasiPicContext.indicatorId)}/narasi`;
            const response = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify(payload),
            });
            const body = await response.json();
            if (!response.ok || body.success === false) throw new Error(body.message || 'Narasi PIC gagal disimpan.');
            status.textContent = 'Narasi PIC berhasil disimpan.';

            const row = document.getElementById('row-' + narasiPicContext.code);
            if (row) {
                let block = row.querySelector('.narasi-pic-block');
                if (!block) {
                    block = document.createElement('div');
                    block.className = 'mt-2 min-w-0 flex-1 basis-56 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-700 narasi-pic-block';

                    const label = document.createElement('strong');
                    label.className = 'font-bold text-primary';
                    label.textContent = 'Narasi PIC';
                    const paragraph = document.createElement('p');
                    paragraph.className = 'mt-1 break-words';

                    block.append(label, paragraph);
                    const details = row.querySelector('.assignment-details');
                    details.querySelector('.assignment-details-empty')?.remove();
                    details.querySelector('.assignment-details-content').prepend(block);
                }
                block.querySelector('p').textContent = narasiText;
                row.setAttribute('data-narasi-pic', narasiText);

                if (narasiPicContext.canEditLink) {
                    const links = collected.links;
                    renderEvidenceStatus(row, links.length > 0);
                    renderEvidenceActions(row, links, row.getAttribute('data-evidence-notes') || '');
                }
            }
            window.setTimeout(closeNarasiModal, 600);
        } catch (error) {
            status.textContent = error.message || 'Narasi PIC gagal disimpan.';
        } finally {
            saveButton.disabled = false;
        }
    }

    const narasiPicLinkAdd = document.getElementById('narasi-pic-link-add');
    if (narasiPicLinkAdd) {
        narasiPicLinkAdd.addEventListener('click', () => {
            const list = document.getElementById('narasi-pic-link-list');
            if (!list || narasiPicContext?.canEditLink === false) return;
            list.appendChild(createNarasiPicLinkRow('', true));
        });
    }

    // Callback setelah bukti berhasil disimpan
    window.onEvidenceSaved = function(code, url, notes) {
        const row = document.getElementById('row-' + code)
            || Array.from(document.querySelectorAll('.assignment-row')).find(item => item.getAttribute('data-code') === code);
        if (!row) return;

        const link = (url || '').trim();
        const links = narasiPicLinksFromRow(row);
        if (link !== '' && !links.includes(link)) links.push(link);
        renderEvidenceStatus(row, links.length > 0);
        renderEvidenceActions(row, links, notes);
    };
</script>
@endsection

