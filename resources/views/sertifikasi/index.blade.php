@extends('layouts.app')

@section('browser-title', 'Sertifikasi')

@section('title')
    @if($selectedTendik ?? null)
        <span class="inline-flex items-center gap-2.5 sm:gap-3.5 flex-wrap">
            <a href="{{ route('tenaga-kependidikan.show', $selectedTendik['id']) }}" class="hover:text-additional transition text-black">Tenaga Kependidikan</a>
            <svg class="w-5 h-5 sm:w-7 sm:h-7 stroke-[3] text-black shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
            <span>Sertifikasi</span>
        </span>
        <span class="sr-only">{{ $selectedTendik['nama'] }}</span>
    @elseif($selectedDosen ?? null)
        <span class="inline-flex items-center gap-2.5 sm:gap-3.5 flex-wrap">
            <a href="{{ route('dosen.show', $selectedDosen['id']) }}" class="hover:text-additional transition text-black">Dosen</a>
            <svg class="w-5 h-5 sm:w-7 sm:h-7 stroke-[3] text-black shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
            <span>Sertifikasi</span>
        </span>
        <span class="sr-only">{{ $selectedDosen['nama'] }}</span>
    @else
        Sertifikasi
    @endif
@endsection

@section('subtitle')
    @if(!$apiError)
        {{ number_format((int) ($pagination['total'] ?? count($certifications)), 0, ',', '.') }} Data ditemukan
    @endif
@endsection

@section('content')
@php
    $ownerQuery = array_filter([
        'tipe_pemilik' => $filters['tipe_pemilik'] ?? null,
        'id_dosen' => $filters['id_dosen'] ?? null,
        'id_tendik' => $filters['id_tendik'] ?? null,
    ], static fn ($value) => $value !== null && $value !== '');
    $createUrl = route('sertifikasi.create', $ownerQuery);
    $startNumber = (int) ($pagination['from'] ?? (((int) ($pagination['current_page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 10) + 1));
    $hasActiveFilters = array_filter([
        $filters['search'] ?? null,
        $filters['tahun_sertifikasi'] ?? null,
        $filters['status_sertifikasi'] ?? null,
    ], static fn ($value) => $value !== null && $value !== '') !== [];
    $currentYear = (int) date('Y');
    $yearOptions = range($currentYear + 1, 1900);
    $selectedYear = (string) ($filters['tahun_sertifikasi'] ?? '');
    if ($selectedYear !== '' && ctype_digit($selectedYear) && ! in_array((int) $selectedYear, $yearOptions, true)) {
        $yearOptions[] = (int) $selectedYear;
        rsort($yearOptions);
    }
    $selectedStatus = (string) ($filters['status_sertifikasi'] ?? '');
@endphp

<div class="space-y-5 pb-8">
    @if($apiError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700" role="alert">
            {{ $apiError }}
        </div>
    @else
        @if(count($certifications) > 0 || $hasActiveFilters)
        <form method="GET" action="{{ route('sertifikasi.index') }}" class="mb-2 flex flex-col items-stretch justify-between gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2" id="sertifikasi-filter-form">
            @foreach($ownerQuery as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div class="flex min-w-0 flex-wrap items-center gap-2 lg:flex-1">
                <div class="relative w-full min-w-0 sm:w-[248px] sm:shrink-0">
                    <label class="sr-only" for="sertifikasi-search">Cari sertifikasi</label>
                    <input
                        id="sertifikasi-search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="{{ (($selectedTendik ?? null) || ($selectedDosen ?? null)) ? 'Cari nama' : 'Cari sertifikasi' }}"
                        class="h-10 w-full rounded-lg border border-transparent bg-gray-100 pl-10 pr-3 text-xs font-medium text-gray-800 placeholder:text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 transition"
                    >
                    <button type="submit" class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 transition hover:text-primary cursor-pointer" data-search-button aria-label="Cari">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </button>
                </div>

                <input type="hidden" name="tahun_sertifikasi" value="{{ $selectedYear }}" id="sertifikasi-year-value">
                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <button type="button" class="flex h-10 w-full cursor-pointer select-none items-center justify-between gap-2 rounded-lg border border-transparent bg-gray-100 px-3 text-xs font-semibold text-gray-800 transition focus:outline-none focus:ring-2 focus:ring-primary/10" data-filter-trigger aria-expanded="false" aria-controls="sertifikasi-year-menu">
                        <span class="min-w-0 flex-1 leading-tight">{{ $selectedYear !== '' ? $selectedYear : 'Tahun Sertifikasi' }}</span>
                        <svg class="h-4 w-4 shrink-0 text-gray-500 transition-transform duration-200" data-filter-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div id="sertifikasi-year-menu" class="hidden absolute left-0 top-full mt-1.5 max-h-52 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1.5 shadow-lg z-40" data-filter-menu>
                        <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="" data-filter-label="Tahun Sertifikasi">All Data</button>
                        @foreach($yearOptions as $year)
                            <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="{{ $year }}" data-filter-label="{{ $year }}">{{ $year }}</button>
                        @endforeach
                    </div>
                </div>

                <input type="hidden" name="status_sertifikasi" value="{{ $selectedStatus }}" id="sertifikasi-status-value">
                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <button type="button" class="flex h-10 w-full cursor-pointer select-none items-center justify-between gap-2 rounded-lg border border-transparent bg-gray-100 px-3 text-xs font-semibold text-gray-800 transition focus:outline-none focus:ring-2 focus:ring-primary/10" data-filter-trigger aria-expanded="false" aria-controls="sertifikasi-status-menu">
                        <span class="min-w-0 flex-1 leading-tight">{{ $selectedStatus !== '' ? $selectedStatus : 'Status Sertifikasi' }}</span>
                        <svg class="h-4 w-4 shrink-0 text-gray-500 transition-transform duration-200" data-filter-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div id="sertifikasi-status-menu" class="hidden absolute left-0 top-full mt-1.5 max-h-52 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1.5 shadow-lg z-40" data-filter-menu>
                        <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="" data-filter-label="Status Sertifikasi">All Data</button>
                        @foreach(['Aktif', 'Kedaluwarsa'] as $status)
                            <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="{{ $status }}" data-filter-label="{{ $status }}">{{ $status }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <a href="{{ $createUrl }}" class="inline-flex h-10 w-full min-w-0 shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-additional px-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-primary sm:w-auto">
                <span class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-white text-additional">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                    </svg>
                </span>
                Tambah Sertifikasi
            </a>
        </form>

            <x-table id="sertifikasi-table" class="!border-collapse !border-spacing-0 text-left text-[13px]">
                <x-slot:header>
                    <x-table.th class="!rounded-none !bg-white !px-3 !py-2.5 !text-center !text-[13px] !font-bold border-y border-gray-300">No</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Jenis Sertifikasi</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Nomor Sertifikasi</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Status Sertifikasi</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Tahun Sertifikasi</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-center !text-[13px] !font-bold border-y border-gray-300">Action</x-table.th>
                </x-slot:header>

                @foreach($certifications as $index => $certification)
                    @php
                        $certificationId = $certification['id'] ?? $certification['id_sertifikasi'] ?? null;
                        $certificationType = trim((string) ($certification['jenis_sertifikasi'] ?? '-'));
                        $certificationTypeLines = array_chunk(preg_split('/\s+/', $certificationType) ?: [], 2);
                        $status = $certification['status_sertifikasi'] ?? '-';
                        $year = $certification['tahun_sertifikasi'] ?? '-';
                        $year = preg_match('/^\d{4}/', (string) $year) ? substr((string) $year, 0, 4) : $year;
                    @endphp
                    <x-table.row class="bg-white transition-colors hover:bg-gray-50/40">
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-3 !py-3.5 text-center text-sm text-gray-900">{{ $startNumber + $index }}.</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm font-medium leading-[1.2] text-gray-900">
                            @foreach($certificationTypeLines as $line)
                                <span class="block break-words">{{ implode(' ', $line) }}</span>
                            @endforeach
                        </x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $certification['nomor_sertifikat'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm">
                            <span class="font-medium {{ in_array(strtolower($status), ['aktif'], true) ? 'text-emerald-600' : (in_array(strtolower($status), ['kedaluwarsa', 'kadaluarsa', 'expired'], true) ? 'text-red-700' : 'text-gray-700') }}">
                                {{ in_array(strtolower($status), ['kedaluwarsa', 'kadaluarsa'], true) ? 'Kadaluarsa' : $status }}
                            </span>
                        </x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $year }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5">
                            @if($certificationId)
                                <div class="flex items-center justify-center gap-4">
                                    <a href="{{ route('sertifikasi.edit', $certificationId) }}" class="text-amber-500 transition hover:text-amber-700" title="Edit sertifikasi" aria-label="Edit sertifikasi">
                                        <x-icon.edit class="h-5 w-5" />
                                    </a>
                                    <form method="POST" action="{{ route('sertifikasi.destroy', ['sertifikasi' => $certificationId] + request()->only(['search', 'tipe_pemilik', 'id_dosen', 'id_tendik', 'tahun_sertifikasi', 'status_sertifikasi'])) }}" data-confirm-delete data-title="Hapus Sertifikasi?" data-message="Apakah Anda yakin ingin menghapus sertifikasi ini? Tindakan ini bersifat permanen dan data tidak dapat dikembalikan.">
                                        @csrf
                                        @method('DELETE')
                                        @foreach(request()->only(['search', 'tipe_pemilik', 'id_dosen', 'id_tendik', 'tahun_sertifikasi', 'status_sertifikasi']) as $key => $value)
                                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                        @endforeach
                                        <button type="submit" class="text-red-600 transition hover:text-red-800" title="Hapus sertifikasi" aria-label="Hapus sertifikasi">
                                            <x-icon.delete class="h-5 w-5" />
                                        </button>
                                    </form>
                                    <a href="{{ route('sertifikasi.show', $certificationId) }}" class="text-primary transition hover:text-additional" title="Lihat detail sertifikasi" aria-label="Lihat detail sertifikasi">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.5 7.5-9.75 7.5S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </div>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </x-table.cell>
                    </x-table.row>
                @endforeach
            </x-table>

            <x-pagination :paginator="$pagination" />
            <script>
                (function () {
                    const form = document.getElementById('sertifikasi-filter-form');
                    if (!form) return;

                    const searchInput = document.getElementById('sertifikasi-search');
                    const searchButton = form.querySelector('[data-search-button]');
                    if (searchInput && searchButton) {
                        const updateSearchButton = function () {
                            const isSearching = searchInput.value.trim() !== '';
                            searchButton.classList.toggle('text-primary', isSearching);
                            searchButton.classList.toggle('text-gray-400', !isSearching);
                        };

                        searchInput.addEventListener('input', function () {
                            updateSearchButton();
                        });
                        searchInput.addEventListener('focus', updateSearchButton);
                        searchInput.addEventListener('blur', updateSearchButton);
                    }

                    const closeMenus = function () {
                        form.querySelectorAll('[data-filter-menu]').forEach(function (menu) {
                            menu.classList.add('hidden');
                        });
                        form.querySelectorAll('[data-filter-trigger]').forEach(function (trigger) {
                            trigger.setAttribute('aria-expanded', 'false');
                            trigger.querySelector('[data-filter-chevron]')?.classList.remove('rotate-180');
                        });
                    };

                    form.querySelectorAll('[data-filter-trigger]').forEach(function (trigger) {
                        trigger.addEventListener('click', function () {
                            const menu = document.getElementById(trigger.getAttribute('aria-controls'));
                            const shouldOpen = menu.classList.contains('hidden');
                            closeMenus();
                            if (shouldOpen) {
                                menu.classList.remove('hidden');
                                trigger.setAttribute('aria-expanded', 'true');
                                trigger.querySelector('[data-filter-chevron]')?.classList.add('rotate-180');
                            }
                        });
                    });

                    form.querySelectorAll('[data-filter-menu] [data-filter-value]').forEach(function (option) {
                        option.addEventListener('click', function () {
                            const menu = option.closest('[data-filter-menu]');
                            const field = menu.id === 'sertifikasi-year-menu' ? 'tahun_sertifikasi' : 'status_sertifikasi';
                            const input = document.getElementById('sertifikasi-' + (field === 'tahun_sertifikasi' ? 'year' : 'status') + '-value');
                            const trigger = form.querySelector('[aria-controls="' + menu.id + '"]');
                            input.value = option.dataset.filterValue;
                            trigger.querySelector('span').textContent = option.dataset.filterLabel;
                            form.requestSubmit();
                        });
                    });

                    document.addEventListener('click', function (event) {
                        if (!form.contains(event.target)) closeMenus();
                    });
                    document.addEventListener('keydown', function (event) {
                        if (event.key === 'Escape') closeMenus();
                    });
                })();
            </script>
        @else
            <div class="flex min-h-[420px] flex-col items-center justify-center rounded-2xl border border-gray-100 bg-white px-5 py-12 text-center">
                <h2 class="text-2xl font-extrabold tracking-tight text-black sm:text-3xl">Belum Ada Data Sertifikasi</h2>
                <p class="mt-1 text-sm text-gray-600">Tekan tombol di bawah untuk menambah data</p>
                <a href="{{ $createUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-additional px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Tambah Sertifikasi
                </a>
            </div>
        @endif
    @endif
</div>
@endsection
