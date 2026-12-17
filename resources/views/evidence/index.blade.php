@extends('layouts.app')

@section('browser-title', 'Evidence')
@section('title', 'Evidence')

@section('subtitle')
    @if(!$apiError && ($pagination['total'] ?? 0) > 0)
        {{ number_format((int) ($pagination['total'] ?? count($evidences)), 0, ',', '.') }} Data ditemukan
    @endif
@endsection

@section('content')
@php
    $startNumber = (int) ($pagination['from'] ?? (((int) ($pagination['current_page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 10) + 1));
    $selectedSearch = (string) ($filters['search'] ?? '');
    $selectedStatus = (string) ($filters['status_validasi'] ?? '');
    $selectedJenis = (string) ($filters['jenis_dokumen'] ?? '');
    $hasActiveFilters = $selectedSearch !== '' || $selectedStatus !== '' || $selectedJenis !== '';
    $th = '!rounded-none !bg-white !py-3.5 !px-2 sm:!px-3 !text-sm !font-semibold border-y border-gray-200 !text-gray-900';
    $td = '!rounded-none !border-x-0 border-y border-gray-200 !px-2 sm:!px-3 !py-4 !text-sm !text-gray-900 break-words [overflow-wrap:anywhere]';
@endphp

{{-- Scoped CSS Khusus Halaman Evidence --}}
<style>
    /* Styling Notifikasi Hapus Evidence: Minimalis, Lembut, Elegan */
    #toast-container .toast-delete-item {
        max-width: 340px !important;
        background-color: #FFF1F2 !important; /* Soft rose-50 */
        border: 1px solid #FECDD3 !important; /* Thin rose-200 */
        border-bottom: 1px solid #FECDD3 !important; /* Hilangkan garis tebal 5px */
        border-radius: 12px !important;
        box-shadow: 0 4px 12px -2px rgba(225, 29, 72, 0.08) !important;
    }
    #toast-container .toast-delete-item svg {
        width: 18px !important;
        height: 18px !important;
        color: #E11D48 !important; /* Rose-600 */
    }
    #toast-container .toast-delete-item .toast-message {
        font-size: 13.5px !important;
        font-weight: 500 !important;
        color: #9F1239 !important; /* Rose-800 */
        letter-spacing: normal !important;
        line-height: 1.4 !important;
    }
    #toast-container .toast-delete-item .toast-close-btn {
        color: #FB7185 !important;
        padding: 4px !important;
    }
    #toast-container .toast-delete-item .toast-close-btn:hover {
        color: #E11D48 !important;
        background-color: rgba(254, 205, 211, 0.5) !important;
    }
</style>

<div id="evidencePageWrapper" class="w-full max-w-full overflow-x-hidden min-w-0 space-y-5 pb-8 transition-all duration-200">
    {{-- Notifikasi Error API jika ada kendala koneksi / backend --}}
    @if($apiError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700 shadow-xs" role="alert">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span>{{ $apiError }}</span>
            </div>
        </div>
    @endif

    {{-- KONDISI 1: Belum Ada Evidence (Empty State Sesuai Desain) --}}
    @if(count($evidences) === 0 && !$hasActiveFilters && !$apiError)
        <div class="flex flex-col items-center justify-center min-h-[460px] p-8 text-center bg-white rounded-2xl border border-gray-100 shadow-xs">
            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-[#f4f7fb] flex items-center justify-center mb-6 text-primary/70">
                <svg class="w-12 h-12 sm:w-14 sm:h-14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>

            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight mb-2">
                Belum Ada Evidence
            </h2>
            <p class="text-sm sm:text-base text-gray-500 max-w-md mb-7 font-medium">
                Tekan tombol di bawah untuk menambah data
            </p>

            <button
                type="button"
                id="btnTambahBuktiEmpty"
                data-open-evidence-modal
                class="inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-primary text-white text-sm sm:text-base font-bold shadow-md hover:bg-additional transition duration-150 cursor-pointer"
            >
                <svg class="w-5 h-5 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Bukti</span>
            </button>
        </div>

    {{-- KONDISI 2: Toolbar & Tabel Evidence --}}
    @else
        {{-- Toolbar Atas: Search Bar Minimalis, Filter Status, Filter Jenis Dokumen, & Tombol Tambah --}}
        <div class="mb-2 flex flex-col items-stretch justify-between gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2">
            {{-- Form Filter & Search --}}
            <form method="GET" action="{{ route('evidence.index') }}" id="evidenceFilterForm" class="flex min-w-0 flex-wrap items-center gap-2 lg:flex-1">
                {{-- Search Bar --}}
                <div class="relative w-full min-w-0 sm:w-[248px] sm:shrink-0">
                    <label class="sr-only" for="evidenceSearch">Cari evidence</label>
                    <button type="submit" class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 transition hover:text-primary cursor-pointer" aria-label="Cari">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                    </button>
                    <input
                        id="evidenceSearch"
                        name="search"
                        type="text"
                        value="{{ $selectedSearch }}"
                        placeholder="Cari nama file atau jenis dokumen..."
                        class="h-10 w-full rounded-lg border border-transparent bg-gray-100 pl-10 pr-3 text-xs font-medium text-gray-800 placeholder:text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 transition"
                    />
                </div>

                {{-- Filter Status Validasi --}}
                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <select
                        name="status_validasi"
                        onchange="this.form.submit()"
                        class="h-10 w-full appearance-none rounded-lg border border-transparent bg-gray-100 pl-2.5 pr-8 text-xs font-medium text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 cursor-pointer"
                    >
                        <option value="">Semua Status Validasi</option>
                        <option value="Menunggu Validasi" {{ $selectedStatus === 'Menunggu Validasi' ? 'selected' : '' }}>Menunggu Validasi</option>
                        <option value="Valid" {{ $selectedStatus === 'Valid' ? 'selected' : '' }}>Valid</option>
                        <option value="Ditolak" {{ $selectedStatus === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </div>

                {{-- Filter Jenis Dokumen --}}
                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <select
                        name="jenis_dokumen"
                        onchange="this.form.submit()"
                        class="h-10 w-full appearance-none rounded-lg border border-transparent bg-gray-100 pl-2.5 pr-8 text-xs font-medium text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 cursor-pointer"
                    >
                        <option value="">Semua Jenis Dokumen</option>
                        @foreach($jenisDokumenOptions as $jenisDokumenOption)
                            <option value="{{ $jenisDokumenOption }}" {{ $selectedJenis === $jenisDokumenOption ? 'selected' : '' }}>{{ $jenisDokumenOption }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </div>

                {{-- Tombol Reset Filter --}}
                @if($hasActiveFilters)
                    <a
                        href="{{ route('evidence.index') }}"
                        class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-transparent bg-gray-100 px-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 cursor-pointer"
                        title="Reset Filter"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
            </form>

            {{-- Tombol Tambah Bukti --}}
            <div class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto">
                <button
                    type="button"
                    id="btnTambahBuktiTable"
                    data-open-evidence-modal
                    class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-lg border-0 bg-primary px-3 text-xs font-bold text-white shadow-sm transition hover:bg-additional sm:w-auto"
                >
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Bukti</span>
                </button>
            </div>
        </div>

        {{-- Tabel Evidence Responsif Mengikuti Desain Referensi --}}
        <x-table id="evidence-table" class="!table-auto !border-collapse !border-spacing-0 text-left text-[13px]">
            <x-slot:header>
                <x-table.th class="{{ $th }} !text-center w-14">No</x-table.th>
                <x-table.th class="{{ $th }}">Nama File</x-table.th>
                <x-table.th class="{{ $th }}">Jenis Dokumen</x-table.th>
                <x-table.th class="{{ $th }}">Tanggal Upload</x-table.th>
                <x-table.th class="{{ $th }}">Status Validasi</x-table.th>
                <x-table.th class="{{ $th }} !text-center">Action</x-table.th>
            </x-slot:header>

            @forelse($evidences as $index => $item)
                @php
                    $evidenceId = $item['id_evidence'] ?? $item['id'] ?? null;
                    $namaFile = $item['_display_file_name'] ?? 'Dokumen Tanpa Judul';
                    $rawDriveUrl = $item['_drive_url'] ?? '';
                    $driveUrl = \App\Support\EvidenceUrl::resolve($rawDriveUrl) ?? $rawDriveUrl;
                    $jenisDokumen = $item['jenis_dokumen'] ?? '-';
                    $tanggalUpload = $item['_formatted_date'] ?? '-';
                    $rawDateInput = $item['_raw_date_input'] ?? '';
                    $statusRaw = trim((string) ($item['status_validasi'] ?? 'Menunggu Validasi'));
                    $statusNormalized = strtolower($statusRaw);

                    $statusColor = match ($statusNormalized) {
                        'valid' => 'text-emerald-600',
                        'ditolak' => 'text-red-600',
                        default => 'text-amber-500',
                    };
                @endphp
                <x-table.row class="bg-white transition-colors hover:bg-gray-50/40">
                    {{-- 1. No --}}
                    <x-table.cell class="{{ $td }} !text-center font-medium text-gray-900">
                        {{ $startNumber + $index }}.
                    </x-table.cell>

                    {{-- 2. Nama File (Dapat memuat teks panjang dan turun ke baris berikutnya secara rapi) --}}
                    <x-table.cell class="{{ $td }} !text-left">
                        @if($driveUrl)
                            <a
                                href="{{ $driveUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-gray-900 hover:text-primary transition break-words block leading-relaxed"
                            >
                                {{ $namaFile }}
                            </a>
                        @else
                            <span class="font-medium text-gray-900 break-words block leading-relaxed">
                                {{ $namaFile }}
                            </span>
                        @endif
                    </x-table.cell>

                    {{-- 3. Jenis Dokumen --}}
                    <x-table.cell class="{{ $td }} !text-center text-gray-800">
                        {{ $jenisDokumen !== '' ? $jenisDokumen : '-' }}
                    </x-table.cell>

                    {{-- 4. Tanggal Upload --}}
                    <x-table.cell class="{{ $td }} !text-center text-gray-800">
                        {{ $tanggalUpload }}
                    </x-table.cell>

                    {{-- 5. Status Validasi (Teks Berwarna Sesuai Status) --}}
                    <x-table.cell class="{{ $td }} !text-center">
                        <span class="font-semibold {{ $statusColor }}">
                            {{ $statusRaw }}
                        </span>
                    </x-table.cell>

                    {{-- 6. Action (Ikon Edit, Hapus, Detail/Lihat) --}}
                    <x-table.cell class="{{ $td }} !text-center">
                        <div class="flex items-center justify-center gap-4">
                            @if($evidenceId)
                                {{-- 1. Edit Evidence (Metadata & Tautan) --}}
                                <button
                                    type="button"
                                    data-open-unified-edit
                                    data-evidence-id="{{ $evidenceId }}"
                                    data-evidence-name="{{ $namaFile }}"
                                    data-evidence-type="{{ $jenisDokumen }}"
                                    data-evidence-date="{{ $rawDateInput }}"
                                    data-evidence-status="{{ $statusRaw }}"
                                    data-evidence-url="{{ $driveUrl }}"
                                    data-evidence-action="{{ route('evidence.update', $evidenceId) }}"
                                    class="text-amber-500 hover:text-amber-700 transition cursor-pointer"
                                    title="Edit Evidence"
                                    aria-label="Edit Evidence"
                                >
                                    <x-icon.edit class="h-5 w-5" />
                                </button>

                                {{-- 2. Hapus Evidence --}}
                                <form method="POST" action="{{ route('evidence.destroy', $evidenceId) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data evidence ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="text-red-500 hover:text-red-700 transition cursor-pointer"
                                        title="Hapus Evidence"
                                        aria-label="Hapus Evidence"
                                    >
                                        <x-icon.delete class="h-5 w-5" />
                                    </button>
                                </form>

                                {{-- 3. Detail / Lihat Evidence --}}
                                <a
                                    href="{{ route('evidence.show', $evidenceId) }}"
                                    class="text-primary hover:text-additional transition"
                                    title="Lihat Detail Evidence"
                                    aria-label="Lihat Detail Evidence"
                                >
                                    <x-icon.eye class="h-5 w-5" />
                                </a>
                            @endif
                        </div>
                    </x-table.cell>
                </x-table.row>
            @empty
                <x-table.row>
                    <x-table.cell colspan="6" class="{{ $td }} !py-12 !text-center text-gray-500">
                        <p class="text-base font-semibold text-gray-900">Tidak ada data evidence ditemukan</p>
                        <p class="mt-1 text-xs text-gray-500">Coba ubah kata kunci atau kriteria filter di atas.</p>
                    </x-table.cell>
                </x-table.row>
            @endforelse
        </x-table>

        {{-- Paginasi --}}
        <x-pagination :paginator="$pagination" />
    @endif
</div>

{{-- ========================================================================= --}}
{{-- MODAL 1: FORM TAMBAH EVIDENCE (STATUS DAPAT DIPILIH)                      --}}
{{-- ========================================================================= --}}
<div id="evidenceUploadModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="evidenceUploadTitle">
    <div class="flex max-h-[90vh] w-full max-w-[500px] flex-col overflow-y-auto rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h2 id="evidenceUploadTitle" class="text-xl font-bold text-gray-900">Tambahkan Evidence</h2>
            <button type="button" data-close-evidence-modal class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition" aria-label="Tutup formulir">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="evidenceCreateForm" method="POST" action="{{ route('evidence.store') }}" class="flex flex-col gap-4">
            @csrf

            {{-- 1. Nama File --}}
            <div>
                <label for="evidenceNamaFile" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Nama File <span class="text-rose-500">*</span>
                </label>
                <input
                    id="evidenceNamaFile"
                    name="nama_file"
                    type="text"
                    value="{{ old('nama_file') }}"
                    placeholder="Contoh: Proposal Penelitian Dosen 2026"
                    required
                    maxlength="255"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 placeholder:text-gray-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                @error('nama_file', 'evidenceUpload')
                    <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- 2. Jenis Dokumen Evidence --}}
            <div>
                <label for="evidenceJenisDokumen" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Jenis Dokumen Evidence <span class="text-rose-500">*</span>
                </label>
                <select
                    id="evidenceJenisDokumen"
                    name="jenis_dokumen"
                    required
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer"
                >
                    <option value="" disabled {{ old('jenis_dokumen') ? '' : 'selected' }}>Pilih Jenis Dokumen</option>
                    @foreach($jenisDokumenOptions as $jenisDokumenOption)
                        <option value="{{ $jenisDokumenOption }}" {{ old('jenis_dokumen') === $jenisDokumenOption ? 'selected' : '' }}>{{ $jenisDokumenOption }}</option>
                    @endforeach
                </select>
                @error('jenis_dokumen', 'evidenceUpload')
                    <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- 3. Tanggal Upload --}}
            <div>
                <label for="evidenceTanggalUpload" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Tanggal Upload
                </label>
                <input
                    id="evidenceTanggalUpload"
                    name="tanggal_upload"
                    type="date"
                    value="{{ old('tanggal_upload', date('Y-m-d')) }}"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                @error('tanggal_upload', 'evidenceUpload')
                    <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- 4. Status Validasi (Dapat Dipilih Langsung) --}}
            <div>
                <label for="evidenceStatusValidasi" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Status Validasi
                </label>
                <select
                    id="evidenceStatusValidasi"
                    name="status_validasi"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer"
                >
                    <option value="Menunggu Validasi" {{ old('status_validasi', 'Menunggu Validasi') === 'Menunggu Validasi' ? 'selected' : '' }}>Menunggu Validasi (Pemeriksaan Ulang)</option>
                    <option value="Valid" {{ old('status_validasi') === 'Valid' ? 'selected' : '' }}>Valid (Telah Memenuhi Syarat)</option>
                    <option value="Ditolak" {{ old('status_validasi') === 'Ditolak' ? 'selected' : '' }}>Ditolak (Perlu Perbaikan)</option>
                </select>
                @error('status_validasi', 'evidenceUpload')
                    <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- 5. Tautan Evidence (Universal URL) --}}
            <div>
                <label for="evidenceLink" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Tautan Evidence <span class="text-rose-500">*</span>
                </label>
                <input
                    id="evidenceLink"
                    name="url_drive"
                    type="url"
                    value="{{ old('url_drive') }}"
                    placeholder="https://contoh.com/dokumen"
                    required
                    maxlength="2048"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 placeholder:text-gray-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                <p class="mt-1 text-[11px] text-gray-500">Mendukung tautan Google Drive, OneDrive, Dropbox, GitHub, dokumen website, dll.</p>
                @error('url_drive', 'evidenceUpload')
                    <p class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Peringatan Duplikasi URL jika 409 --}}
            @if(session('duplicateUrlWarning'))
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <label class="flex items-start gap-2 cursor-pointer font-medium">
                        <input type="checkbox" name="konfirmasi_lanjut" value="1" class="mt-0.5 rounded border-amber-400 text-primary focus:ring-primary">
                        <span>Tautan ini sudah pernah digunakan. Centang kotak ini jika Anda tetap ingin menyimpan salinan baru.</span>
                    </label>
                </div>
            @endif

            {{-- Aksi Batal & Simpan --}}
            <div class="mt-3 flex justify-end gap-2.5 pt-2 border-t border-gray-100">
                <button
                    type="button"
                    data-close-evidence-modal
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="btnSubmitCreateEvidence"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-bold text-white hover:bg-additional transition cursor-pointer disabled:opacity-50"
                >
                    <span id="btnSubmitCreateSpinner" class="hidden">
                        <svg class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </span>
                    <span id="btnSubmitCreateText">Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 2: SATU FORM EDIT GABUNGAN (METADATA & TAUTAN)                      --}}
{{-- ========================================================================= --}}
<div id="evidenceUnifiedEditModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="unifiedEditTitle">
    <div class="flex max-h-[90vh] w-full max-w-[520px] flex-col overflow-y-auto rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div>
                <h2 id="unifiedEditTitle" class="text-xl font-bold text-gray-900">Edit Data Evidence</h2>
                <p class="text-xs text-gray-500 mt-0.5">Perbarui metadata dokumen dan tautan bukti dalam satu formulir.</p>
            </div>
            <button type="button" data-close-unified-edit class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition" aria-label="Tutup form edit">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="evidenceUnifiedEditForm" method="POST" action="#" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            {{-- Hidden input untuk mendeteksi perubahan tautan --}}
            <input type="hidden" id="editUrlLama" name="url_drive_lama" value="">

            {{-- 1. Nama File / Judul Dokumen --}}
            <div>
                <label for="unifiedEditNamaFile" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Nama File <span class="text-rose-500">*</span>
                </label>
                <input
                    id="unifiedEditNamaFile"
                    name="nama_file"
                    type="text"
                    required
                    maxlength="255"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
            </div>

            {{-- 2. Jenis Dokumen Evidence --}}
            <div>
                <label for="unifiedEditJenisDokumen" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Jenis Dokumen Evidence <span class="text-rose-500">*</span>
                </label>
                <select
                    id="unifiedEditJenisDokumen"
                    name="jenis_dokumen"
                    required
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer"
                >
                    @foreach($jenisDokumenOptions as $jenisDokumenOption)
                        <option value="{{ $jenisDokumenOption }}">{{ $jenisDokumenOption }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 3. Tanggal Upload --}}
            <div>
                <label for="unifiedEditTanggalUpload" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Tanggal Upload
                </label>
                <input
                    id="unifiedEditTanggalUpload"
                    name="tanggal_upload"
                    type="date"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
            </div>

            {{-- 4. Status Validasi --}}
            <div>
                <label for="unifiedEditStatusValidasi" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Status Validasi
                </label>
                <select
                    id="unifiedEditStatusValidasi"
                    name="status_validasi"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 cursor-pointer"
                >
                    <option value="Menunggu Validasi">Menunggu Validasi</option>
                    <option value="Valid">Valid</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>

            {{-- 5. Tautan Evidence --}}
            <div>
                <label for="unifiedEditUrlDrive" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Tautan Evidence <span class="text-rose-500">*</span>
                </label>
                <input
                    id="unifiedEditUrlDrive"
                    name="url_drive"
                    type="url"
                    required
                    maxlength="2048"
                    placeholder="https://contoh.com/dokumen"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-800 placeholder:text-gray-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
            </div>

            {{-- 6. Alasan Perubahan Tautan (Tampil jika tautan diedit) --}}
            <div id="unifiedEditAlasanContainer" class="hidden transition-all duration-200">
                <label for="unifiedEditAlasan" class="mb-1.5 block text-sm font-semibold text-gray-900">
                    Alasan Perubahan Tautan <span class="text-rose-500">* (wajib jika tautan diubah)</span>
                </label>
                <textarea
                    id="unifiedEditAlasan"
                    name="alasan_perubahan"
                    rows="3"
                    placeholder="Jelaskan alasan pembaruan tautan dokumen ini..."
                    class="w-full rounded-lg border border-amber-300 bg-amber-50/50 p-3 text-sm text-gray-800 placeholder:text-gray-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                ></textarea>
                <p class="mt-1 text-[11px] text-gray-500">Tautan lama akan diarsipkan otomatis ke dalam riwayat perubahan dokumen.</p>
            </div>

            {{-- Tombol Batal & Simpan --}}
            <div class="mt-3 flex justify-end gap-2.5 pt-2 border-t border-gray-100">
                <button
                    type="button"
                    data-close-unified-edit
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="btnSubmitUnifiedEdit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-sm font-bold text-white hover:bg-additional transition cursor-pointer disabled:opacity-50"
                >
                    <span id="btnSubmitUnifiedSpinner" class="hidden">
                        <svg class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </span>
                    <span id="btnSubmitUnifiedText">Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (() => {
        // Layout Responsif: Pastikan halaman Evidence tidak tertutup sidebar fixed
        const adjustEvidenceLayout = () => {
            const sidebar = document.getElementById('sidebar');
            const wrapper = document.getElementById('evidencePageWrapper');
            if (!sidebar || !wrapper) return;

            const sidebarStyle = window.getComputedStyle(sidebar);
            if (sidebarStyle.position === 'fixed' && !sidebar.classList.contains('-translate-x-full')) {
                const rect = sidebar.getBoundingClientRect();
                if (rect.right > 0) {
                    wrapper.style.paddingLeft = (rect.right + 16) + 'px';
                    return;
                }
            }
            wrapper.style.paddingLeft = '';
        };

        window.addEventListener('resize', adjustEvidenceLayout);
        window.addEventListener('load', adjustEvidenceLayout);
        setTimeout(adjustEvidenceLayout, 150);

        // Modal Upload Elements
        const uploadModal = document.getElementById('evidenceUploadModal');
        const uploadForm = document.getElementById('evidenceCreateForm');
        const submitBtn = document.getElementById('btnSubmitCreateEvidence');
        const submitSpinner = document.getElementById('btnSubmitCreateSpinner');
        const submitText = document.getElementById('btnSubmitCreateText');

        // Modal Unified Edit Elements
        const unifiedEditModal = document.getElementById('evidenceUnifiedEditModal');
        const unifiedEditForm = document.getElementById('evidenceUnifiedEditForm');
        const editUrlInput = document.getElementById('unifiedEditUrlDrive');
        const editUrlLamaInput = document.getElementById('editUrlLama');
        const alasanContainer = document.getElementById('unifiedEditAlasanContainer');
        const alasanTextarea = document.getElementById('unifiedEditAlasan');
        const submitUnifiedBtn = document.getElementById('btnSubmitUnifiedEdit');
        const submitUnifiedSpinner = document.getElementById('btnSubmitUnifiedSpinner');
        const submitUnifiedText = document.getElementById('btnSubmitUnifiedText');

        // Handlers: Modal Upload
        const openUploadModal = () => {
            if (!uploadModal) return;
            uploadModal.classList.remove('hidden');
            uploadModal.classList.add('flex');
            uploadModal.setAttribute('aria-hidden', 'false');
            uploadModal.querySelector('input[name="nama_file"]')?.focus();
        };

        const closeUploadModal = () => {
            if (!uploadModal) return;
            uploadModal.classList.add('hidden');
            uploadModal.classList.remove('flex');
            uploadModal.setAttribute('aria-hidden', 'true');
        };

        document.querySelectorAll('[data-open-evidence-modal]').forEach(btn => btn.addEventListener('click', openUploadModal));
        document.querySelectorAll('[data-close-evidence-modal]').forEach(btn => btn.addEventListener('click', closeUploadModal));

        if (uploadForm) {
            uploadForm.addEventListener('submit', () => {
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitSpinner?.classList.remove('hidden');
                    if (submitText) submitText.textContent = 'Menyimpan...';
                }
            });
        }

        // Handlers: Satu Modal Edit Gabungan
        const checkUrlChanged = () => {
            const currentUrl = (editUrlInput?.value || '').trim();
            const originalUrl = (editUrlLamaInput?.value || '').trim();

            if (currentUrl !== '' && originalUrl !== '' && currentUrl !== originalUrl) {
                alasanContainer?.classList.remove('hidden');
                alasanTextarea?.setAttribute('required', 'required');
            } else {
                alasanContainer?.classList.add('hidden');
                alasanTextarea?.removeAttribute('required');
            }
        };

        if (editUrlInput) {
            editUrlInput.addEventListener('input', checkUrlChanged);
        }

        const openUnifiedEditModal = (btn) => {
            if (!unifiedEditModal || !unifiedEditForm) return;

            unifiedEditForm.action = btn.dataset.evidenceAction;
            document.getElementById('unifiedEditNamaFile').value = btn.dataset.evidenceName || '';
            document.getElementById('unifiedEditJenisDokumen').value = btn.dataset.evidenceType || 'Proposal';
            document.getElementById('unifiedEditTanggalUpload').value = btn.dataset.evidenceDate || '';
            document.getElementById('unifiedEditStatusValidasi').value = btn.dataset.evidenceStatus || 'Menunggu Validasi';

            const activeUrl = btn.dataset.evidenceUrl || '';
            if (editUrlInput) editUrlInput.value = activeUrl;
            if (editUrlLamaInput) editUrlLamaInput.value = activeUrl;
            if (alasanTextarea) alasanTextarea.value = '';

            checkUrlChanged();

            unifiedEditModal.classList.remove('hidden');
            unifiedEditModal.classList.add('flex');
            unifiedEditModal.setAttribute('aria-hidden', 'false');
        };

        const closeUnifiedEditModal = () => {
            if (!unifiedEditModal) return;
            unifiedEditModal.classList.add('hidden');
            unifiedEditModal.classList.remove('flex');
            unifiedEditModal.setAttribute('aria-hidden', 'true');
        };

        document.querySelectorAll('[data-open-unified-edit]').forEach(btn => {
            btn.addEventListener('click', () => openUnifiedEditModal(btn));
        });
        document.querySelectorAll('[data-close-unified-edit]').forEach(btn => {
            btn.addEventListener('click', closeUnifiedEditModal);
        });

        if (unifiedEditForm) {
            unifiedEditForm.addEventListener('submit', () => {
                if (submitUnifiedBtn) {
                    submitUnifiedBtn.disabled = true;
                    submitUnifiedSpinner?.classList.remove('hidden');
                    if (submitUnifiedText) submitUnifiedText.textContent = 'Menyimpan...';
                }
            });
        }

        // Close on backdrop click & ESC
        [uploadModal, unifiedEditModal].forEach(m => {
            if (!m) return;
            m.addEventListener('click', (e) => {
                if (e.target === m) {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                    m.setAttribute('aria-hidden', 'true');
                }
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeUploadModal();
                closeUnifiedEditModal();
            }
        });

        // Search debounce
        const searchInput = document.getElementById('evidenceSearch');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', () => {
                window.clearTimeout(searchTimeout);
                searchTimeout = window.setTimeout(() => searchInput.form.requestSubmit(), 400);
            });
        }

        // Auto-reopen modal jika validasi error kembali
        @if(session('openEvidenceModal'))
            openUploadModal();
        @endif
    })();
</script>
@endsection
