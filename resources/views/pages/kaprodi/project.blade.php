@extends('layouts.app')

@section('title', 'Project Akreditasi')

@section('content')
@php
    $sidebarUser = session('user', []);
    $userRole = strtolower((string) (($sidebarUser['role'] ?? null) ?: ($sidebarUser['role_name'] ?? '')));
    $isKaprodi = str_contains($userRole, 'kaprodi');
    $isAdmin = ! $isKaprodi && ! str_contains($userRole, 'reviewer');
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

    @php
        $qcSummary = session('quick_create_summary');
        $qcSummary = is_array($qcSummary) ? $qcSummary : [];
        $qcSnapshots = is_array($qcSummary['snapshot_kalimat'] ?? null) ? array_values(array_filter($qcSummary['snapshot_kalimat'], 'is_array')) : [];
        $qcEvidence = is_array($qcSummary['auto_evidence'] ?? null) ? array_values(array_filter($qcSummary['auto_evidence'], 'is_array')) : [];
        $qcProgress = is_array($qcSummary['completion_by_indicator'] ?? null) ? array_values(array_filter($qcSummary['completion_by_indicator'], 'is_array')) : [];
        $qcAttach = is_array($qcSummary['auto_attach'] ?? null) ? $qcSummary['auto_attach'] : [];
        $qcPercent = $qcSummary['completion_percent'] ?? null;
        $qcHasSummary = ! empty($qcSummary);
    @endphp

    @if ($qcHasSummary)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5" aria-labelledby="quick-create-summary-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="quick-create-summary-title" class="text-base font-extrabold text-emerald-900">Ringkasan Quick-Create Project</h2>
                    <p class="mt-0.5 text-xs text-emerald-800">
                        Project ID: <strong>{{ $qcSummary['project_id'] ?? '-' }}</strong> · data di bawah berasal dari respons API.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-[11px] font-bold text-amber-800">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 0H6.75a2.25 2.25 0 00-2.25 2.25v7.5A2.25 2.25 0 006.75 22.5h10.5a2.25 2.25 0 002.25-2.25v-7.5a2.25 2.25 0 00-2.25-2.25h-.75z" />
                    </svg>
                    Kalimat otomatis tidak dapat diubah setelah dibuat
                </span>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-emerald-200 bg-white p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Snapshot Kalimat</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-900">{{ count($qcSnapshots) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Butir dengan kalimat otomatis</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Auto Evidence</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-900">{{ count($qcEvidence) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Bukti yang berhasil dilampirkan</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Auto Attach</p>
                    <p class="mt-1 text-sm font-extrabold text-emerald-900">
                        {{ $qcAttach['attached'] ?? 0 }} berhasil · {{ $qcAttach['failed'] ?? 0 }} gagal
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Idempoten, tidak menimpa bukti PIC</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Kelengkapan</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-900">{{ is_numeric($qcPercent) ? $qcPercent.'%' : '-' }}</p>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-emerald-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ is_numeric($qcPercent) ? min(100, max(0, (float) $qcPercent)) : 0 }}%"></div>
                    </div>
                </div>
            </div>

            @if (! empty($qcSummary['is_simulation']))
                <p class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900" role="status">
                    Data berstatus simulasi (<code>is_simulation=true</code>). Angka di bawah bukan data resmi dan tidak boleh dipakai sebagai penilaian final.
                </p>
            @endif

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div>
                    <h3 class="mb-2 text-xs font-extrabold uppercase tracking-wider text-emerald-900">Snapshot Kalimat Otomatis</h3>
                    @forelse ($qcSnapshots as $snapshot)
                        @php
                            $snapshotCode = $snapshot['kode_butir'] ?? $snapshot['kode_indikator'] ?? '-';
                            $snapshotText = $snapshot['kalimat_otomatis'] ?? $snapshot['kalimat'] ?? '-';
                            if (is_array($snapshotText)) {
                                $snapshotText = $snapshotText['teks'] ?? $snapshotText['text'] ?? '-';
                            }
                            $snapshotStatus = $snapshot['status_kalimat'] ?? $snapshot['status'] ?? null;
                        @endphp
                        <div class="mb-2 rounded-xl border border-slate-200 bg-white p-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-800">{{ $snapshotCode }}</span>
                                @if ($snapshotStatus)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $snapshotStatus }}</span>
                                @endif
                                @if (! empty($snapshot['is_simulation']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Simulasi · bukan data resmi</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-700">{{ is_scalar($snapshotText) ? $snapshotText : '-' }}</p>
                        </div>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-500">API belum mengirim snapshot kalimat.</p>
                    @endforelse
                </div>

                <div>
                    <h3 class="mb-2 text-xs font-extrabold uppercase tracking-wider text-emerald-900">Progres Kelengkapan per Indikator</h3>
                    @forelse ($qcProgress as $progressItem)
                        @php
                            $progressCode = $progressItem['kode_butir'] ?? $progressItem['kode_indikator'] ?? '-';
                            $progressName = $progressItem['nama'] ?? $progressItem['nama_indikator'] ?? '';
                            $progressFilled = $progressItem['terpenuhi'] ?? $progressItem['aspek_terpenuhi'] ?? null;
                            $progressTotal = $progressItem['total'] ?? $progressItem['total_aspek'] ?? null;
                            $progressPercent = $progressItem['persentase'] ?? $progressItem['completion_percent'] ?? null;
                        @endphp
                        <div class="mb-2 rounded-xl border border-slate-200 bg-white p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800">{{ $progressCode }} @if ($progressName) <span class="font-normal text-slate-500">— {{ $progressName }}</span>@endif</span>
                                <span class="text-xs font-extrabold text-emerald-700">{{ is_numeric($progressPercent) ? $progressPercent.'%' : '-' }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center gap-2">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ is_numeric($progressPercent) ? min(100, max(0, (float) $progressPercent)) : 0 }}%"></div>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500">{{ $progressFilled ?? '-' }}/{{ $progressTotal ?? '-' }} aspek</span>
                            </div>
                            @if (! empty($progressItem['is_simulation']))
                                <p class="mt-1 text-[10px] font-bold text-amber-700">Simulasi · bukan data resmi</p>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-500">API belum mengirim progres per indikator.</p>
                    @endforelse

                    @if ($qcEvidence !== [])
                        <h3 class="mb-2 mt-4 text-xs font-extrabold uppercase tracking-wider text-emerald-900">Auto Evidence</h3>
                        @foreach ($qcEvidence as $evidenceItem)
                            @php
                                $evidenceCode = $evidenceItem['kode_butir'] ?? $evidenceItem['kode_indikator'] ?? '-';
                                $evidenceUrl = $evidenceItem['url'] ?? $evidenceItem['link'] ?? $evidenceItem['file_url'] ?? null;
                            @endphp
                            <div class="mb-1.5 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                                <span class="font-bold text-slate-700">{{ $evidenceCode }}</span>
                                @if (is_string($evidenceUrl) && $evidenceUrl !== '')
                                    <a href="{{ $evidenceUrl }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 underline">Buka bukti</a>
                                @else
                                    <span class="text-slate-400">Tautan tidak tersedia</span>
                                @endif
                                @if (! empty($evidenceItem['is_simulation']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Simulasi</span>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </section>
    @endif

    <!-- Bagian Header Judul & Tombol -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-primary tracking-tight leading-tight">Dashboard Project Akreditasi</h1>
            <p class="text-xs sm:text-sm text-[#5A6E85] mt-1">Monitoring status pengajuan akreditasi prodi dan manajemen data project akreditasi terintegrasi.</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- Tombol Utama: Buat Cepat Project Sarjana 2.1 -->
            <form action="{{ route('kaprodi.project.quick-create') }}" method="POST" id="formQuickCreate" class="inline">
                @csrf
                <input type="hidden" name="id_prodi" value="101">
                <button
                    type="button"
                    onclick="openQuickCreateConfirm()"
                    id="btnQuickCreateSarjana"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white text-sm font-bold shadow-sm transition-all duration-200 cursor-pointer hover:shadow-md"
                    title="Buat Cepat Project Akreditasi Sarjana 2.1 otomatis dengan id_prodi: 101"
                >
                    <svg class="w-5 h-5 text-emerald-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    <span>Buat Cepat Project Sarjana 2.1</span>
                </button>
            </form>

            <button
                type="button"
                onclick="openModal()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-primary text-white text-sm font-bold shadow-sm hover:bg-additional transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Project Baru
            </button>
        </div>
    </div>

    <!-- Bagian 4 Kotak Statistik (Grid) - Dihitung Dinamis dari Data Aktual Tabel -->
    @php
        $calcCurrentYear = (int) date('Y');
        $calcTotal = count($projects ?? []);
        $calcTahunBerjalan = 0;
        $calcInProgress = 0;
        $calcDraft = 0;
        foreach ($projects ?? [] as $p) {
            if ((int) ($p['tahun_target_submit'] ?? 0) === $calcCurrentYear) {
                $calcTahunBerjalan++;
            }
            $st = strtolower((string) ($p['status_project'] ?? 'draft'));
            if ($st === 'on_progress' || $st === 'on progress' || $st === 'in_progress' || $st === 'pengisian' || str_contains($st, 'progress')) {
                $calcInProgress++;
            } elseif ($st === 'draft' || empty($st)) {
                $calcDraft++;
            }
        }
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
        <!-- Card 1 -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 flex flex-col justify-center shadow-xs">
            <div class="text-gray-500 text-xs font-bold tracking-wider uppercase mb-2">Total Project</div>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <span id="stat-total" class="text-primary text-[28px] font-extrabold leading-none">{{ $calcTotal }}</span>
            </div>
        </div>

        <!-- Card 2 -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 flex flex-col justify-center shadow-xs">
            <div class="text-gray-500 text-xs font-bold tracking-wider uppercase mb-2">Tahun Berjalan</div>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <span id="stat-tahun" class="text-primary text-[28px] font-extrabold leading-none">{{ $calcTahunBerjalan }}</span>
            </div>
        </div>

        <!-- Card 3 -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 flex flex-col justify-center shadow-xs">
            <div class="text-gray-500 text-xs font-bold tracking-wider uppercase mb-2">On Progress</div>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                </div>
                <span id="stat-inprogress" class="text-amber-600 text-[28px] font-extrabold leading-none">
                    {{ $calcInProgress }}
                </span>
            </div>
        </div>

        <!-- Card 4 -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-5 flex flex-col justify-center shadow-xs">
            <div class="flex items-center justify-between mb-2">
                <span class="text-gray-500 text-xs font-bold tracking-wider uppercase">Draft</span>
                @if (!empty($stats['selesai']) && $stats['selesai'] > 0)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="{{ $stats['selesai'] }} Project Berstatus Selesai">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        {{ $stats['selesai'] }} Selesai
                    </span>
                @endif
            </div>
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                    </svg>
                </div>
                <span id="stat-draft" class="text-slate-700 text-[28px] font-extrabold leading-none">
                    {{ $calcDraft }}
                </span>
            </div>
        </div>
    </div>

    @php
        $hasProjects = ! empty($projects) && count($projects) > 0;
    @endphp

    <!-- STATE 1: KOSONG (JIKA BELUM ADA DATA DARI API) -->
    <div id="empty-state" class="w-full bg-white rounded-2xl border border-[#EAEAEA] shadow-xs p-10 mt-6 {{ $hasProjects ? 'hidden' : '' }}">
        <x-table.empty
            colspan="6"
            message="Belum ada project akreditasi di server"
            submessage="Klik tombol '+ Project Baru' untuk membuat project akreditasi pertama Anda."
        />
    </div>

    <!-- STATE 2: ADA DATA (TABEL DARI API MENGGUNAKAN X-TABLE) -->
    <div id="data-state" class="{{ $hasProjects ? '' : 'hidden' }} bg-white rounded-2xl border border-[#EAEAEA] shadow-xs overflow-hidden mt-6">
        <x-table class="min-w-[1100px] table-auto">
            <x-slot:header>
                <x-table.th class="min-w-[240px]">Program Studi / Project</x-table.th>
                <x-table.th class="min-w-[170px] whitespace-nowrap">Jenjang & Jenis</x-table.th>
                <x-table.th class="min-w-[140px] whitespace-nowrap">Instrumen & Tahun</x-table.th>
                <x-table.th class="min-w-[120px] whitespace-nowrap">Kelengkapan</x-table.th>
                <x-table.th class="text-center min-w-[170px] whitespace-nowrap">Status Project</x-table.th>
                <x-table.th class="text-right min-w-[200px] whitespace-nowrap">Action</x-table.th>
            </x-slot:header>

            @foreach($projects as $item)
                @php
                    $id = $item['id'] ?? null;
                    $namaProject = $item['nama_project'] ?? 'Project Akreditasi';
                    $rawVersi = (string) ($item['versi_instrumen']['nomor_versi'] ?? ($item['nomor_versi'] ?? '2.1'));
                    $versiNomor = 'v' . ltrim($rawVersi, 'vV');
                    $lembagaNama = $item['versi_instrumen']['lembaga']['nama_lembaga'] ?? ($item['lembaga']['nama_lembaga'] ?? 'LAM INFOKOM');
                    $jenjangNama = $item['jenjang']['nama_jenjang'] ?? 'Sarjana';
                    $jenisNama = $item['jenis_instrumen']['nama_jenis'] ?? 'APS';
                    $tahunSubmit = $item['tahun_target_submit'] ?? '2026';
                    $statusRaw = strtolower((string) ($item['status_project'] ?? 'draft'));
                    // Normalise "on progress" (spasi, dari backend Title Case) → "on_progress"
                    $statusKey = str_replace(' ', '_', $statusRaw);
                    $statusConfig = [
                        'draft' => ['label' => 'Draft', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300', 'dot' => 'bg-slate-400'],
                        'in_progress' => ['label' => 'On Progress', 'badge' => 'bg-amber-100 text-amber-800 border-amber-300', 'dot' => 'bg-amber-500 animate-pulse'],
                        'on_progress' => ['label' => 'On Progress', 'badge' => 'bg-amber-100 text-amber-800 border-amber-300', 'dot' => 'bg-amber-500 animate-pulse'],
                        'pending' => ['label' => 'Pending', 'badge' => 'bg-orange-100 text-orange-800 border-orange-300', 'dot' => 'bg-orange-500'],
                        'cancel' => ['label' => 'Cancel', 'badge' => 'bg-rose-100 text-rose-800 border-rose-300', 'dot' => 'bg-rose-500'],
                        'selesai' => ['label' => 'Selesai', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'dot' => 'bg-emerald-500'],
                    ];
                    $currentStatusCfg = $statusConfig[$statusKey] ?? $statusConfig[$statusRaw] ?? $statusConfig['draft'];
                    $statusLabel = $currentStatusCfg['label'];
                    $isInProgress = str_contains($statusRaw, 'progress');
                @endphp
                <x-table.row>
                    <!-- Program Studi / Project -->
                    <x-table.cell>
                        <div class="flex flex-col">
                            @if ($id)
                                <a href="{{ route('kaprodi.project.detail', $id) }}" class="text-primary hover:text-additional hover:underline font-bold text-sm tracking-tight leading-snug transition-colors" title="Lihat detail monitoring {{ $namaProject }}">
                                    {{ $namaProject }}
                                </a>
                            @else
                                <span class="text-primary font-bold text-sm tracking-tight leading-snug">{{ $namaProject }}</span>
                            @endif
                            <span class="text-gray-400 text-[10px] font-semibold uppercase mt-0.5">{{ $lembagaNama }} · {{ $versiNomor }}</span>
                        </div>
                    </x-table.cell>

                    <!-- Jenjang & Jenis (2 Data) -->
                    <x-table.cell>
                        <div class="flex flex-col items-start gap-1">
                            <span class="text-xs font-bold text-gray-900 tracking-tight leading-tight">{{ $jenjangNama }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200/80 leading-snug">
                                {{ $jenisNama }}
                            </span>
                        </div>
                    </x-table.cell>

                    <!-- Instrumen & Tahun (2 Data) -->
                    <x-table.cell>
                        <div class="flex flex-col items-start gap-1">
                            <span class="text-xs font-bold text-primary tracking-tight leading-tight">{{ $versiNomor }}</span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Tahun {{ $tahunSubmit }}</span>
                            </span>
                        </div>
                    </x-table.cell>

                    <!-- Kelengkapan -->
                    <x-table.cell>
                        <div class="flex items-center gap-2">
                            <div class="w-16 h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-additional {{ $isInProgress || $statusRaw === 'selesai' ? 'w-2/5' : 'w-0' }} transition-all duration-300"></div>
                            </div>
                            <span class="text-gray-500 text-xs font-medium">{{ $statusRaw === 'selesai' ? 'Tuntas' : ($isInProgress ? 'Monev' : '0/36') }}</span>
                        </div>
                    </x-table.cell>

                    <!-- Status Project (Dropdown Lifecycle Status) -->
                    <x-table.cell class="text-center">
                        <div class="flex items-center justify-center">
                            @if ($isKaprodi && $id)
                                <form action="{{ route('kaprodi.project.update-status', $id) }}" method="POST" class="inline-block m-0 p-0">
                                    @csrf
                                    @method('PATCH')
                                    <div class="relative inline-flex items-center">
                                        <span class="absolute left-2.5 w-2 h-2 rounded-full {{ $currentStatusCfg['dot'] }} pointer-events-none"></span>
                                        <select
                                            name="status_project"
                                            onchange="this.form.submit()"
                                            title="Pilih untuk langsung mengubah status project"
                                            class="appearance-none pl-6 pr-6 py-1 rounded-full text-xs font-bold border transition-all cursor-pointer shadow-2xs hover:scale-105 focus:outline-none focus:ring-2 focus:ring-primary/20 {{ $currentStatusCfg['badge'] }}"
                                        >
                                            <option value="Draft" {{ $statusLabel === 'Draft' ? 'selected' : '' }} class="bg-white text-slate-700 font-semibold">Draft</option>
                                            <option value="On Progress" {{ $statusLabel === 'On Progress' ? 'selected' : '' }} class="bg-white text-amber-800 font-semibold">On Progress</option>
                                            <option value="Pending" {{ $statusLabel === 'Pending' ? 'selected' : '' }} class="bg-white text-orange-800 font-semibold">Pending</option>
                                            <option value="Cancel" {{ $statusLabel === 'Cancel' ? 'selected' : '' }} class="bg-white text-rose-800 font-semibold">Cancel</option>
                                            <option value="Selesai" {{ $statusLabel === 'Selesai' ? 'selected' : '' }} class="bg-white text-emerald-800 font-semibold">Selesai</option>
                                        </select>
                                        <svg class="w-3 h-3 absolute right-2 text-current opacity-60 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </div>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $currentStatusCfg['badge'] }} border">
                                    <span class="w-2 h-2 rounded-full {{ $currentStatusCfg['dot'] }}"></span>
                                    {{ $statusLabel }}
                                </span>
                            @endif
                        </div>
                    </x-table.cell>

                    <!-- Action (Kesiapan, Plotting & Monitoring vertikal, Edit & Delete) -->
                    <x-table.cell class="text-right whitespace-nowrap min-w-[220px]">
                        <div class="flex items-center justify-end gap-2.5">
                            <!-- Tombol Kesiapan Submit (Readiness Check) -->
                            <button
                                type="button"
                                onclick="openReadinessModal({{ $id }}, '{{ addslashes($namaProject) }}')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer shadow-2xs shrink-0"
                                title="Pengecekan Kesiapan Submit (Readiness Check)"
                            >
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Kesiapan</span>
                            </button>

                            <!-- Tombol Simulasi Skor SDM Dosen LAM-INFOKOM -->
                            <button
                                type="button"
                                onclick="openScoringSimulationModal({{ $id }}, '{{ addslashes($namaProject) }}')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg transition-colors cursor-pointer shadow-2xs shrink-0"
                                title="Simulasi Skor Kuantitatif SDM Dosen LAM-INFOKOM"
                            >
                                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                </svg>
                                <span>Simulasi SDM</span>
                            </button>

                            <!-- Stack Vertikal Tombol Plotting & Monitoring -->
                            <div class="flex flex-col gap-1.5 items-end shrink-0 min-w-[105px]">
                                @if(Route::has('kaprodi.plotting'))
                                <a
                                    href="{{ route('kaprodi.plotting', ['project_id' => $id]) }}"
                                    class="inline-flex items-center justify-center gap-1.5 w-full px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200/80 rounded-lg transition shrink-0 whitespace-nowrap"
                                    title="Plotting Tim Akreditasi"
                                >
                                    <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                    </svg>
                                    <span>Plotting</span>
                                </a>
                                @endif

                                <a
                                    href="{{ route('kaprodi.project.detail', $id) }}"
                                    class="inline-flex items-center justify-center gap-1.5 w-full px-2.5 py-1 text-xs font-bold text-white bg-primary hover:bg-additional rounded-lg shadow-xs transition shrink-0 whitespace-nowrap"
                                    title="Monitoring Detail"
                                >
                                    <span>Monitoring</span>
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            </div>

                            <!-- Tombol Edit & Delete -->
                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    onclick="openEditModal({{ json_encode($item) }})"
                                    class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition-colors cursor-pointer shrink-0"
                                    title="Edit Project"
                                >
                                    <x-icon.edit class="w-4 h-4 shrink-0" />
                                </button>

                                @if($id)
                                    <form
                                        action="{{ route('kaprodi.project.destroy', $id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus project ini dari server?');"
                                        class="inline shrink-0 m-0"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer shrink-0"
                                            title="Hapus Project"
                                        >
                                            <x-icon.delete class="w-4 h-4 shrink-0" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </x-table.cell>
                </x-table.row>
            @endforeach
        </x-table>

        <!-- Table Footer Counter -->
        <div class="py-3 px-6 bg-gray-50/60 border-t border-gray-100 text-gray-500 text-xs font-medium">
            {{ count($projects) }} baris project dari API
        </div>
    </div>

</div>

<!-- MODAL PROJECT BARU -->
<div id="modal-project" class="hidden fixed inset-0 z-50 bg-black/45 flex items-center justify-center p-4 backdrop-blur-xs select-none">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 sm:p-8 relative">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900 tracking-tight">Project Akreditasi Baru</h2>
            <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-2xl font-normal transition-colors cursor-pointer">&times;</button>
        </div>

        <!-- STEP TABS -->
        <div class="flex items-center gap-2 mb-6">
            <button type="button" id="tab-1" onclick="switchStep(1)" class="bg-primary text-white text-xs font-bold px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer">01 Parameter</button>
            <button type="button" id="tab-2" onclick="switchStep(2)" class="bg-slate-100 text-slate-400 text-xs font-bold px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer">02 Memuat Instrumen</button>
            <button type="button" id="tab-3" onclick="switchStep(3)" class="bg-slate-100 text-slate-400 text-xs font-bold px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer">03 Simpan</button>
        </div>

        <form id="formProject" action="{{ route('kaprodi.project.store') }}" method="POST">
            @csrf

            <!-- Hidden Foreign Key IDs untuk API -->
            <input type="hidden" name="id_prodi" value="1">
            <input type="hidden" name="id_jenis_instrumen" id="hiddenJenisInstrumen" value="1">

            <!-- STEP 1: PARAMETER -->
            <div id="step-1" class="block space-y-4">
                <div>
                    <label for="inputNama" class="block text-xs font-bold text-gray-800 mb-1.5">Nama Project <span class="text-red-500">*</span></label>
                    <x-input
                        type="text"
                        name="nama_project"
                        id="inputNama"
                        placeholder="Contoh: Akreditasi Prodi D4 Rekayasa Perangkat Lunak 2026"
                        required
                        class="text-xs"
                    />
                </div>

                <div>
                    <label for="inputInstrumen" class="block text-xs font-bold text-gray-800 mb-1.5">
                        Instrumen <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="id_instrumen"
                        id="inputInstrumen"
                        onchange="syncInstrumenData(this, 'add')"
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
                            <option value="1" data-versi="1" data-jenjang="1" data-jenis="1">LAM INFOKOM - v2.1 - Sarjana - APS</option>
                        @endforelse
                    </select>
                    <input type="hidden" name="id_versi_instrumen" id="addVersiId" value="1">
                    <input type="hidden" name="id_jenjang" id="addJenjangId" value="1">
                    <input type="hidden" name="id_jenis_instrumen" id="addJenisId" value="1">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label for="inputTahun" class="block text-xs font-bold text-gray-800 mb-1.5">Tahun Target Submit</label>
                        <input
                            type="number"
                            name="tahun_target_submit"
                            id="inputTahun"
                            value="{{ date('Y') }}"
                            required
                            class="block w-full rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Status Project Awal</label>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <label class="cursor-pointer">
                                <input type="radio" name="status_project" value="Draft" class="peer sr-only" checked>
                                <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-lg peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">Draft</div>
                            </label>
                            @if ($isKaprodi)
                            <label class="cursor-pointer">
                                <input type="radio" name="status_project" value="On Progress" class="peer sr-only">
                                <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-lg peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">On Progress</div>
                            </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-slate-100">
                    <button type="button" onclick="closeModal()" class="px-5 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold rounded-xl transition-colors cursor-pointer">Batal</button>
                    <button type="button" onclick="switchStep(2)" class="px-5 py-2.5 bg-primary hover:bg-additional text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Muat Instrumen</button>
                </div>
            </div>

            <!-- STEP 2: MEMUAT INSTRUMEN -->
            <div id="step-2" class="hidden space-y-4">
                <div class="w-full flex flex-col gap-2.5 pt-2">
                    <div class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl flex justify-between items-center">
                        <div class="text-gray-700 text-xs font-semibold">■ Kriteria Penilaian</div>
                        <div class="text-primary text-sm font-extrabold">9 Kriteria</div>
                    </div>
                    <div class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl flex justify-between items-center">
                        <div class="text-gray-700 text-xs font-semibold">■ Subkriteria & Indikator</div>
                        <div class="text-primary text-sm font-extrabold">Standar LAM-INFOKOM 2.1</div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-slate-100">
                    <button type="button" onclick="switchStep(1)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-gray-600 text-xs font-bold rounded-xl transition-colors cursor-pointer">Kembali</button>
                    <button type="button" onclick="switchStep(3)" class="px-5 py-2.5 bg-primary hover:bg-additional text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Lanjut</button>
                </div>
            </div>

            <!-- STEP 3: SIMPAN -->
            <div id="step-3" class="hidden space-y-4">
                <div id="summaryText" class="text-gray-600 text-xs font-semibold pt-2 pb-2 p-3 bg-gray-50 rounded-xl border border-gray-100">
                    Konfirmasi pembuatan project akreditasi baru ke server akreditasi.
                </div>

                <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-slate-100">
                    <button type="button" onclick="switchStep(2)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-gray-600 text-xs font-bold rounded-xl transition-colors cursor-pointer flex items-center justify-center">&larr; Ubah</button>
                    <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-additional text-white text-xs font-bold rounded-xl transition-colors cursor-pointer flex items-center justify-center">Simpan Project</button>
                </div>
            </div>
        </form>
    </div>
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
                            <option value="1" data-versi="1" data-jenjang="1" data-jenis="1">LAM INFOKOM - v2.1 - Sarjana - APS</option>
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
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_project" value="Draft" class="edit-status-radio peer sr-only">
                                    <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">Draft</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_project" value="On Progress" class="edit-status-radio peer sr-only">
                                    <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">On Progress</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_project" value="Pending" class="edit-status-radio peer sr-only">
                                    <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">Pending</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_project" value="Cancel" class="edit-status-radio peer sr-only">
                                    <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">Cancel</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="status_project" value="Selesai" class="edit-status-radio peer sr-only">
                                    <div class="bg-slate-100 text-gray-600 text-xs font-semibold px-3 py-1.5 rounded-xl peer-checked:bg-primary peer-checked:text-white hover:bg-slate-200 transition-colors">Selesai</div>
                                </label>
                            </div>
                        @else
                            <div class="p-3 bg-gray-50 rounded-xl text-xs text-gray-500 font-medium border border-gray-200">
                                Status project dikelola oleh Kaprodi (<span id="editStatusReadonly" class="font-bold text-primary">Draft</span>).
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

<!-- MODAL KONFIRMASI QUICK-CREATE (KALIMAT OTOMATIS IMMUTABLE) -->
<div id="modal-quick-create-confirm" class="hidden fixed inset-0 z-50 bg-black/45 flex items-center justify-center p-4 backdrop-blur-xs select-none">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-6 sm:p-7" role="dialog" aria-modal="true" aria-labelledby="quick-create-confirm-title">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <div>
                <h2 id="quick-create-confirm-title" class="text-lg font-extrabold text-gray-900">Buat Cepat Project Sarjana 2.1?</h2>
                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                    Sistem akan membuat project, merender kalimat otomatis, dan melampirkan bukti dari API secara idempoten.
                </p>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3.5" role="status">
            <p class="text-sm font-bold text-amber-900">Kalimat otomatis tidak dapat diubah setelah dibuat</p>
            <p class="mt-1 text-xs text-amber-800">Anda tetap dapat mengisi narasi PIC dan tautan bukti PIC setelah project dibuat.</p>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <button type="button" onclick="closeQuickCreateConfirm()" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer">Batal</button>
            <button type="button" onclick="confirmQuickCreate()" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition-colors cursor-pointer">Lanjutkan</button>
        </div>
    </div>
</div>

<script>
    // --- KONFIRMASI QUICK-CREATE ---
    function openQuickCreateConfirm() {
        const modal = document.getElementById('modal-quick-create-confirm');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeQuickCreateConfirm() {
        const modal = document.getElementById('modal-quick-create-confirm');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function confirmQuickCreate() {
        closeQuickCreateConfirm();
        const form = document.getElementById('formQuickCreate');
        if (!form) return;
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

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

    // --- FUNGSI MODAL TAMBAH ---
    function openModal() {
        const modal = document.getElementById('modal-project');
        if (modal) {
            modal.classList.remove('hidden');
            switchStep(1);
            syncInstrumenData(document.getElementById('inputInstrumen'), 'add');
        }
    }

    function closeModal() {
        const modal = document.getElementById('modal-project');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function switchStep(step) {
        document.getElementById('step-1').classList.add('hidden');
        document.getElementById('step-2').classList.add('hidden');
        document.getElementById('step-3').classList.add('hidden');

        for(let i=1; i<=3; i++) {
            let tab = document.getElementById('tab-' + i);
            if(tab) {
                tab.classList.remove('bg-primary', 'text-white');
                tab.classList.add('bg-slate-100', 'text-slate-400');
            }
        }

        document.getElementById('step-' + step).classList.remove('hidden');
        document.getElementById('step-' + step).classList.add('block');

        let activeTab = document.getElementById('tab-' + step);
        if(activeTab) {
            activeTab.classList.remove('bg-slate-100', 'text-slate-400');
            activeTab.classList.add('bg-primary', 'text-white');
        }

        if (step === 3) {
            const nama = document.getElementById('inputNama')?.value || 'Project Baru';
            const tahun = document.getElementById('inputTahun')?.value || '2026';
            const summaryEl = document.getElementById('summaryText');
            if (summaryEl) {
                summaryEl.innerText = `${nama} · Target Tahun ${tahun}`;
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

        const rawStatus = (item.status_project || 'Draft').toLowerCase();
        const radios = document.querySelectorAll('#modal-edit-project .edit-status-radio');
        let radioMatched = false;
        radios.forEach(radio => {
            const rVal = radio.value.toLowerCase();
            const isProg = (rVal === 'on progress') && (rawStatus === 'in_progress' || rawStatus === 'on_progress' || rawStatus === 'on progress' || rawStatus.includes('progress'));
            if (rVal === rawStatus || isProg) {
                radio.checked = true;
                radioMatched = true;
            } else {
                radio.checked = false;
            }
        });
        if (!radioMatched && radios.length > 0) {
            radios[0].checked = true;
        }

        const statusReadonly = document.getElementById('editStatusReadonly');
        if (statusReadonly) {
            statusReadonly.innerText = item.status_project || 'Draft';
        }

        modal.classList.remove('hidden');
    }

    function closeEditModal() {
        const modal = document.getElementById('modal-edit-project');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    // Sinkronisasi JWT Token dan User Profile dari Session ke LocalStorage browser untuk Otorisasi Axios
    (function syncAuthCredentials() {
        try {
            const token = @json(session('access_token'));
            const user = @json(session('user'));

            if (token) {
                localStorage.setItem('access_token', token);
                localStorage.setItem('jwt_token', token);
                localStorage.setItem('token', token);

                if (window.axios) {
                    window.axios.defaults.headers.common['Authorization'] = 'Bearer ' + token;
                }
            }

            if (user && typeof user === 'object') {
                localStorage.setItem('user', JSON.stringify(user));
                if (user.role || user.role_name) {
                    localStorage.setItem('role', user.role || user.role_name);
                }
                if (user.nama || user.name) {
                    localStorage.setItem('nama', user.nama || user.name);
                }
                if (user.email) {
                    localStorage.setItem('email', user.email);
                }
            }
        } catch (e) {
            console.error('Gagal sinkronisasi kredensial ke localStorage:', e);
        }
    })();

    // Indikator loading untuk form Quick Create Project Sarjana 2.1
    document.getElementById('formQuickCreate')?.addEventListener('submit', function() {
        const btn = document.getElementById('btnQuickCreateSarjana');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `
                <svg class="animate-spin w-4 h-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Membuat Project Sarjana 2.1...</span>
            `;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
        }
    });
</script>

<!-- MODAL LIFECYCLE STATUS & VERIFIKASI SK AKREDITASI -->
<x-modal-status-project />

<!-- MODAL PENGECEKAN KESIAPAN SUBMIT (READINESS CHECK) -->
<x-modal-readiness-check />

<!-- MODAL SIMULASI KUANTITATIF SDM DOSEN LAM-INFOKOM -->
<x-modal-scoring-simulation />
@endsection
