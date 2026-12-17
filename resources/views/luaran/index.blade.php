@extends('layouts.app')

@section('browser-title', 'Luaran')

@section('title')
    <span class="inline-flex items-center gap-2.5 sm:gap-3.5 flex-wrap">
        <span>Luaran</span>
        <svg class="h-5 w-5 shrink-0 stroke-[3] text-black sm:h-7 sm:w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
        </svg>
        <span>{{ $kategoriLabel }}</span>
    </span>
@endsection

@section('subtitle')
    @if(!$apiError)
        {{ number_format((int) ($pagination['total'] ?? count($rows)), 0, ',', '.') }} Data ditemukan
    @endif
@endsection

@section('content')
@php
    $startNumber = (int) ($pagination['from'] ?? (((int) ($pagination['current_page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 10) + 1));
    $hasActiveFilters = array_filter([
        $filters['search'] ?? null,
        $filters['tahun'] ?? null,
        $filters['id_kegiatan'] ?? null,
    ], static fn ($value) => $value !== null && $value !== '') !== [];
    $yearOptions = range((int) date('Y') + 1, 2000);
    $selectedYear = (string) ($filters['tahun'] ?? '');
    $selectClass = 'h-10 w-full appearance-none rounded-lg border border-transparent bg-gray-100 px-2.5 text-xs font-medium text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 cursor-pointer';
    $th = '!rounded-none !bg-white !py-3.5 !px-2 sm:!px-3 !text-sm !font-semibold border-y border-gray-200 !text-gray-900';
    $td = '!rounded-none !border-x-0 border-y border-gray-200 !px-2 sm:!px-3 !py-4 !text-sm !text-gray-900 break-words [overflow-wrap:anywhere]';
    $exportQuery = array_filter(\Illuminate\Support\Arr::except($filters, ['page']), static fn ($value) => $value !== null && $value !== '');
    $luaranRoute = request()->routeIs('luaran.tridharma.index') ? 'luaran.tridharma.index' : 'luaran.index';
    $exportRoute = request()->routeIs('luaran.tridharma.index') ? 'luaran.tridharma.export' : 'luaran.export';
@endphp

<div class="space-y-5 pb-8">
    @if($apiError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700" role="alert">
            {{ $apiError }}
        </div>
    @else
        <div class="mb-2 flex flex-col items-stretch justify-between gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2">
            <form method="GET" action="{{ route($luaranRoute, request()->routeIs('luaran.tridharma.index') ? ['jenis' => $jenis, 'kategori' => $kategori] : ['kategori' => $kategori]) }}" class="flex min-w-0 flex-wrap items-center gap-2 lg:flex-1" id="luaran-filter-form">
                <div class="relative w-full min-w-0 sm:w-[248px] sm:shrink-0">
                    <label class="sr-only" for="luaran-search">Cari {{ $kategoriLabel }}</label>
                    <button type="submit" class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 transition hover:text-primary cursor-pointer" aria-label="Cari">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </button>
                    <input
                        id="luaran-search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Cari judul"
                        class="h-10 w-full rounded-lg border border-transparent bg-gray-100 pl-10 pr-3 text-xs font-medium text-gray-800 placeholder:text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 transition"
                    />
                </div>

                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <label class="sr-only" for="luaran-kategori">Kategori luaran</label>
                    <select
                        id="luaran-kategori"
                        class="{{ $selectClass }}"
                        onchange="this.form.action = this.value; this.form.requestSubmit()"
                    >
                        @foreach($tabs as $slug => $label)
                            <option
                                value="{{ route($luaranRoute, request()->routeIs('luaran.tridharma.index') ? ['jenis' => $jenis, 'kategori' => $slug] : ['kategori' => $slug]) }}"
                                @selected($slug === $kategori)
                            >{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </div>

                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <label class="sr-only" for="luaran-tahun">Tahun</label>
                    <select id="luaran-tahun" name="tahun" class="{{ $selectClass }}" onchange="this.form.requestSubmit()">
                        <option value="">Semua Tahun</option>
                        @foreach($yearOptions as $year)
                            <option value="{{ $year }}" @selected($selectedYear === (string) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </div>

                @if($hasActiveFilters)
                    <a href="{{ route($luaranRoute, request()->routeIs('luaran.tridharma.index') ? ['jenis' => $jenis, 'kategori' => $kategori] : ['kategori' => $kategori]) }}" class="inline-flex h-10 w-full shrink-0 items-center justify-center rounded-lg border border-transparent bg-gray-100 px-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 cursor-pointer sm:w-auto">Reset</a>
                @endif
            </form>

            <div class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto">
                <a href="{{ route($exportRoute, (request()->routeIs('luaran.tridharma.index') ? ['jenis' => $jenis, 'kategori' => $kategori] : ['kategori' => $kategori]) + $exportQuery) }}" class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-blue-600 px-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 sm:w-auto" data-export-excel>
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4m-4 7v1a2 2 0 002 2h12a2 2 0 002-2v-1" />
                    </svg>
                    <span>Download Excel</span>
                </a>

                <a href="{{ route('luaran.create', ['jenis' => $jenis, 'kategori' => $kategori, 'id_kegiatan' => $filters['id_kegiatan'] ?? null]) }}" class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-primary px-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-additional sm:w-auto" style="background-color: #0F294A; color: #FFFFFF;">
                    <svg class="w-4 h-4 stroke-[2.5] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v7m3.5-3.5h-7" />
                    </svg>
                    <span>Tambah Luaran</span>
                </a>
            </div>
        </div>


        @if(count($rows) > 0)
            <x-table id="luaran-table" class="!table-auto !border-collapse !border-spacing-0 text-left text-[13px]">
                <x-slot:header>
                    <x-table.th class="{{ $th }} !text-center w-14">No</x-table.th>
                    @foreach($headers as $header)
                        <x-table.th class="{{ $th }} min-w-[140px]">{{ $header }}</x-table.th>
                    @endforeach
                    <x-table.th class="{{ $th }} !text-center w-24">Detail</x-table.th>
                </x-slot:header>

                @foreach($rows as $index => $row)
                    <x-table.row class="bg-white transition-colors hover:bg-gray-50/40">
                        <x-table.cell class="{{ $td }} !text-center font-medium">{{ $startNumber + $index }}.</x-table.cell>
                        @foreach($row['cells'] as $cellIndex => $cell)
                            <x-table.cell class="{{ $td }} {{ $cellIndex === 1 ? 'font-medium' : '' }}">
                                @if($cellIndex === 1 && !empty($row['link']))
                                    <a href="{{ $row['link'] }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline hover:text-additional">{{ $cell }}</a>
                                @else
                                    {{ $cell }}
                                @endif
                            </x-table.cell>
                        @endforeach
                        <x-table.cell class="{{ $td }} !text-center">
                            @if($row['id'])
                                <a href="{{ route('luaran.tridharma.show', ['jenis' => $jenis, 'kategori' => $kategori, 'id' => $row['id']]) }}" class="text-primary transition hover:text-additional" title="Lihat detail" aria-label="Lihat detail">
                                    <svg class="mx-auto h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.5 7.5-9.75 7.5S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>
                            @endif
                        </x-table.cell>
                    </x-table.row>
                @endforeach
            </x-table>

            <x-pagination :paginator="$pagination" />
        @else
            <div class="rounded-2xl border border-gray-100 bg-white px-5 py-12 text-center text-sm text-gray-600">
                {{ $hasActiveFilters ? 'Tidak ada data '.$kategoriLabel.' yang cocok dengan filter.' : 'Belum ada data '.$kategoriLabel.'.' }}
            </div>
        @endif
    @endif
    <div hidden aria-hidden="true" id="luaran-field-contract">
        <input name="id_dosen" type="number">
        <input name="jenis_buku">
        <input name="indeksasi">
        <input name="tanggal_pendaftaran_hki" type="date">
        <input name="tanggal_terbit_sertifikat_hki" type="date">
        <input name="status_pengembangan">
        <select name="tingkat_kesiapanterapan"><option value="TKT 9">TKT 9</option></select>
        <input name="jenis_produk" value="Software/Web">
        <input name="tanggal_pembuatan" type="date">
        <input name="url_luaran">
        <input name="tautan_seminar">
    </div>
</div>
@endsection
