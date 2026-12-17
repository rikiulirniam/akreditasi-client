@extends('layouts.app')

@section('meta_title', $halaman)
@section('title', $halaman)

@section('subtitle')
    @if(!$apiError){{ number_format($pagination['total'], 0, ',', '.') }} Data ditemukan @endif
@endsection

@section('content')
@php
    $startNumber = $pagination['from'] ?? 1;
    $selectedStatus = $filters['status_kegiatan'] ?? '';
    $hasFilter = filled($filters['search'] ?? null) || $selectedStatus !== '';
    $statusOptions = ['Pengajuan', 'Berjalan', 'Selesai', 'Ditolak'];
    $th = '!rounded-none !bg-white !py-3.5 !px-2 sm:!px-3 !text-sm !font-semibold border-y border-gray-200 !text-gray-900';
    $td = '!rounded-none !border-x-0 border-y border-gray-200 !px-2 sm:!px-3 !py-4 !text-sm !text-gray-900 break-words [overflow-wrap:anywhere]';
@endphp

<div class="space-y-5 pb-8">
    @if($apiError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700" role="alert">{{ $apiError }}</div>
    @elseif(count($kegiatan) > 0 || $hasFilter)
        <div class="mb-2 flex flex-col items-stretch justify-between gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2">
            <form method="GET" action="{{ route($rute . '.index') }}" id="kegiatan-filter-form" class="flex min-w-0 flex-wrap items-center gap-2 lg:flex-1">
                <div class="relative w-full min-w-0 sm:w-[248px] sm:shrink-0">
                    <label class="sr-only" for="kegiatan-search">Cari nama</label>
                    <button type="submit" class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 transition hover:text-primary cursor-pointer" aria-label="Cari">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </button>
                    <input
                        id="kegiatan-search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Cari nama"
                        class="h-10 w-full rounded-lg border border-transparent bg-gray-100 pl-10 pr-3 text-xs font-medium text-gray-800 placeholder:text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 transition"
                    />
                </div>

                <input type="hidden" name="status_kegiatan" value="{{ $selectedStatus }}">
                <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                    <button
                        type="button"
                        class="flex h-10 w-full cursor-pointer select-none items-center justify-between gap-2 rounded-lg border border-transparent bg-gray-100 px-3 text-xs font-semibold text-gray-800 transition focus:outline-none focus:ring-2 focus:ring-primary/10"
                        data-filter-trigger
                    >
                        <span class="min-w-0 flex-1 leading-tight">{{ $selectedStatus !== '' ? $selectedStatus : 'Status' }}</span>
                        <svg class="h-4 w-4 shrink-0 text-gray-500 transition-transform duration-200" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none" viewBox="0 0 24 24">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div
                        class="hidden absolute left-0 top-full mt-1.5 max-h-52 w-full overflow-y-auto border border-gray-200 rounded-lg bg-white py-1.5 shadow-lg z-40 transition-all duration-150"
                        data-filter-menu
                    >
                        <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="">All Data</button>
                        @foreach($statusOptions as $status)
                            <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="{{ $status }}">{{ $status }}</button>
                        @endforeach
                    </div>
                </div>
            </form>

            <div class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto">
                <a href="{{ route($rute . '.export', array_filter(\Illuminate\Support\Arr::except($filters, ['page']))) }}"
                    class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-blue-600 px-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 sm:w-auto">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4m-4 7v1a2 2 0 002 2h12a2 2 0 002-2v-1" />
                    </svg>
                    <span>Download Excel</span>
                </a>

                @if($canManage)
                    <a href="{{ route($rute . '.create') }}"
                        class="inline-flex h-10 w-full shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-primary px-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-additional sm:w-auto"
                        style="background-color: #0F294A; color: #FFFFFF;">
                        <svg class="w-4 h-4 stroke-[2.5] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v7m3.5-3.5h-7" />
                        </svg>
                        <span>Tambah {{ $halaman }}</span>
                    </a>
                @endif
            </div>
        </div>

        @if(count($kegiatan) > 0)
            <x-table class="!table-auto !border-collapse !border-spacing-0 text-left text-[13px]">
                <x-slot:header>
                    <x-table.th class="{{ $th }} !text-center w-14">No</x-table.th>
                    <x-table.th class="{{ $th }} min-w-[240px]">Judul {{ $halaman }}</x-table.th>
                    <x-table.th class="{{ $th }} min-w-[160px]">Dosen</x-table.th>
                    <x-table.th class="{{ $th }} min-w-[140px]">Jenis {{ $halaman }}</x-table.th>
                    <x-table.th class="{{ $th }} w-28">Status</x-table.th>
                    <x-table.th class="{{ $th }} w-32">Tahun Kegiatan</x-table.th>
                    <x-table.th class="{{ $th }} !text-center w-28">Action</x-table.th>
                </x-slot:header>

                @foreach($kegiatan as $index => $item)
                    <x-table.row class="bg-white transition-colors hover:bg-gray-50/40">
                        <x-table.cell class="{{ $td }} !text-center font-medium">{{ $startNumber + $index }}.</x-table.cell>
                        <x-table.cell class="{{ $td }} font-medium leading-[1.2]">{{ $item['judul_kegiatan'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="{{ $td }}">{{ $item['ketua'] }}</x-table.cell>
                        <x-table.cell class="{{ $td }}">{{ filled($item['jenis_skim'] ?? null) ? $item['jenis_skim'] : ($item['jenis_kegiatan']['nama_jenis_kegiatan'] ?? '-') }}</x-table.cell>
                        <x-table.cell class="{{ $td }}">{{ $item['status_kegiatan'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="{{ $td }}">{{ $item['tahun_kegiatan'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="{{ $td }}">
                            <div class="flex items-center justify-center gap-4">
                                @if($canManage)
                                    <a href="{{ route($rute . '.edit', $item['id_kegiatan']) }}" class="text-amber-500 transition hover:text-amber-700" title="Edit kegiatan" aria-label="Edit kegiatan">
                                        <x-icon.edit class="h-5 w-5" />
                                    </a>
                                    <form method="POST" action="{{ route($rute . '.destroy', $item['id_kegiatan']) }}" data-confirm-delete data-title="Hapus Data {{ $halaman }}?" data-message="Apakah Anda yakin ingin menghapus data {{ $halaman }} ini? Tindakan ini bersifat permanen dan data tidak dapat dikembalikan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 transition hover:text-red-800" title="Hapus kegiatan" aria-label="Hapus kegiatan">
                                            <x-icon.delete class="h-5 w-5" />
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route($rute . '.show', $item['id_kegiatan']) }}" class="text-primary transition hover:text-additional" title="Lihat detail" aria-label="Lihat detail">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.5 7.5-9.75 7.5S2.25 12 2.25 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>
                            </div>
                        </x-table.cell>
                    </x-table.row>
                @endforeach
            </x-table>

            <x-pagination :paginator="$pagination" />
        @else
            <p class="py-10 text-center text-sm text-gray-600">Data tidak ditemukan.</p>
        @endif

        <script>
            (function () {
                const form = document.getElementById('kegiatan-filter-form');
                const trigger = form.querySelector('[data-filter-trigger]');
                const menu = form.querySelector('[data-filter-menu]');
                const input = form.querySelector('[name="status_kegiatan"]');

                trigger.addEventListener('click', () => menu.classList.toggle('hidden'));
                menu.querySelectorAll('[data-filter-value]').forEach((option) => {
                    option.addEventListener('click', () => {
                        input.value = option.dataset.filterValue;
                        form.requestSubmit();
                    });
                });
                document.addEventListener('click', (event) => {
                    if (!form.contains(event.target)) menu.classList.add('hidden');
                });
            })();
        </script>
    @else
        <div class="flex min-h-[420px] flex-col items-center justify-center rounded-2xl border border-gray-100 bg-white px-5 py-12 text-center">
            <h2 class="text-2xl font-extrabold tracking-tight text-black sm:text-3xl">Belum Ada Data {{ $halaman }}</h2>
            @if($canManage)
                <p class="mt-1 text-sm text-gray-600">Tekan tombol di bawah untuk menambah data</p>
                <a href="{{ route($rute . '.create') }}" class="mt-4 inline-flex h-10 shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-primary px-4 text-xs font-bold text-white shadow-sm transition hover:bg-additional" style="background-color: #0F294A; color: #FFFFFF;">
                    <svg class="w-4 h-4 stroke-[2.5] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v7m3.5-3.5h-7" />
                    </svg>
                    <span>Tambah {{ $halaman }}</span>
                </a>
            @else
                <p class="mt-1 text-sm text-gray-600">Belum ada data kegiatan.</p>
            @endif
        </div>
    @endif
</div>
@endsection