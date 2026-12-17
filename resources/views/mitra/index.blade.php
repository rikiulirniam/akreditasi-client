@extends('layouts.app')

@section('browser-title', 'Mitra')

@section('title', 'Mitra')

@section('subtitle')
    @if(!$apiError)
        {{ number_format((int) ($pagination['total'] ?? 0), 0, ',', '.') }} Data ditemukan
    @endif
@endsection

@section('content')
@php
    $hasActiveFilters = filled($filters['search'] ?? null) || filled($filters['jenis'] ?? null);
    $selectedJenis = (string) ($filters['jenis'] ?? '');
    $searchTerm = $filters['search'] ?? '';
    $startNumber = (int) ($pagination['from'] ?? (((int) ($pagination['current_page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 10) + 1));
    $isEditing = $editing !== [];
    $formId = $editing['id'] ?? $editing['id_mitra'] ?? null;
    $formAction = $isEditing ? route('mitra.update', $formId) : route('mitra.store');
    $closeModalUrl = route('mitra.index', request()->only(['search', 'jenis', 'page']));
@endphp

<div class="space-y-5 pb-8">
    @if($apiError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700" role="alert">
            {{ $apiError }}
        </div>
    @else
        @if(count($mitras) > 0 || $hasActiveFilters || $isEditing)
            <form method="GET" action="{{ route('mitra.index') }}" class="mb-2 flex flex-col items-stretch justify-between gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2" id="mitra-filter-form">
                <div class="flex min-w-0 flex-wrap items-center gap-2 lg:flex-1">
                    <div class="relative w-full min-w-0 sm:w-[248px] sm:shrink-0">
                        <label class="sr-only" for="mitra-search">Cari mitra</label>
                        <input
                            id="mitra-search"
                            type="text"
                            name="search"
                            value="{{ $searchTerm }}"
                            placeholder="Cari nama"
                            class="h-[34px] w-[248px] max-w-full rounded-lg border border-transparent bg-gray-100 pl-10 pr-3 text-xs font-medium text-gray-800 placeholder:text-gray-800 focus:border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary/10 transition"
                        >
                        <button type="submit" class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 transition hover:text-primary cursor-pointer" data-search-button aria-label="Cari">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </button>
                    </div>

                    <input type="hidden" name="jenis" value="{{ $selectedJenis }}" id="mitra-jenis-value">
                    <div class="relative w-full min-w-0 sm:w-44 sm:shrink-0">
                        <button type="button" class="flex h-10 w-full cursor-pointer select-none items-center justify-between gap-2 rounded-lg border border-transparent bg-gray-100 px-3 text-xs font-semibold text-gray-800 transition focus:outline-none focus:ring-2 focus:ring-primary/10" data-filter-trigger aria-expanded="false" aria-controls="mitra-jenis-menu">
                            <span class="min-w-0 flex-1 leading-tight">{{ $selectedJenis !== '' ? $selectedJenis : 'Semua Jenis' }}</span>
                            <svg class="h-4 w-4 shrink-0 text-gray-500 transition-transform duration-200" data-filter-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div id="mitra-jenis-menu" class="hidden absolute left-0 top-full mt-1.5 max-h-52 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1.5 shadow-lg z-40" data-filter-menu>
                            <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="" data-filter-label="Semua Jenis">Semua Jenis</button>
                            @foreach(['Universitas', 'Lembaga', 'Perusahaan'] as $jenis)
                                <button type="button" class="w-full text-left px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 hover:text-primary transition cursor-pointer select-none" data-filter-value="{{ $jenis }}" data-filter-label="{{ $jenis }}">{{ $jenis }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <a href="{{ route('mitra.index', request()->only(['search','jenis','page']) + ['create' => 1]) }}" class="inline-flex h-10 w-full min-w-0 shrink-0 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border-0 bg-primary px-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-additional sm:w-auto" style="background-color: #0F294A; color: #FFFFFF;">
                    <svg class="w-4 h-4 stroke-[2.5] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v7m3.5-3.5h-7" />
                    </svg>
                    <span>Tambah Mitra</span>
                </a>
            </form>

            <x-table id="mitra-table" class="!border-collapse !border-spacing-0 text-left text-[13px]">
                <x-slot:header>
                    <x-table.th class="!rounded-none !bg-white !px-3 !py-2.5 !text-center !text-[13px] !font-bold border-y border-gray-300">No</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Nama Mitra</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Jenis Mitra</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Alamat</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">Email</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-[13px] !font-bold border-y border-gray-300">No Telp</x-table.th>
                    <x-table.th class="!rounded-none !bg-white !px-4 !py-2.5 !text-center !text-[13px] !font-bold border-y border-gray-300">Action</x-table.th>
                </x-slot:header>
                @forelse($mitras as $index => $mitra)
                    @php
                        $rowNumber = $startNumber + $index;
                        $mitraId = $mitra['id'] ?? $mitra['id_mitra'] ?? null;
                    @endphp
                    <x-table.row class="bg-white transition-colors hover:bg-gray-50/40">
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-3 !py-3.5 text-center text-sm text-gray-900">{{ $rowNumber }}.</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm font-medium text-gray-900">{{ $mitra['nama_mitra'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $mitra['jenis_mitra'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $mitra['alamat'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $mitra['email'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5 !text-sm text-gray-900">{{ $mitra['telepon'] ?? '-' }}</x-table.cell>
                        <x-table.cell class="!rounded-none !border-x-0 border-y border-gray-300 !px-4 !py-3.5">
                            <div class="flex items-center justify-center gap-4">
                                <a href="{{ route('mitra.index', request()->only(['search','jenis','page']) + ['edit' => $mitraId]) }}" class="text-amber-500 transition hover:text-amber-700" title="Edit mitra" aria-label="Edit mitra">
                                    <x-icon.edit class="h-5 w-5" />
                                </a>
                                <form method="POST" action="{{ route('mitra.destroy', $mitraId) }}" data-confirm-delete data-title="Hapus Mitra?" data-message="Apakah Anda yakin ingin menghapus mitra ini? Tindakan ini bersifat permanen dan data tidak dapat dikembalikan.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 transition hover:text-red-800 cursor-pointer" title="Hapus mitra" aria-label="Hapus mitra">
                                        <x-icon.delete class="h-5 w-5" />
                                    </button>
                                </form>
                                <a href="{{ route('mitra.show', $mitraId) }}" class="text-primary transition hover:text-additional" title="Lihat detail mitra" aria-label="Lihat detail mitra">
                                    <x-icon.detail class="h-5 w-5" />
                                </a>
                            </div>
                        </x-table.cell>
                    </x-table.row>
                @empty
                    <tr><td colspan="7" class="py-4 text-center text-gray-600">Tidak ada data Mitra.</td></tr>
                @endforelse
            </x-table>

            @if($pagination['last_page'] > 1)
                <div class="flex justify-center mt-4">
                    {{ $mitras instanceof \Illuminate\Pagination\LengthAwarePaginator ? $mitras->links() : '' }}
                </div>
            @endif
        @else
            <div class="text-center py-10 text-gray-500">
                <p>Belum ada data Mitra.</p>
                <button type="button" onclick="window.location='{{ route('mitra.index', request()->only(['search','jenis','page']) + ['create' => 1]) }}'" class="inline-block mt-4 bg-primary text-white px-4 py-2 rounded">Tambah Mitra</button>
            </div>
        @endif
    @endif
</div>

{{-- Modal for create / edit (re‑used) --}}
@if($showModal)
    @php $modalTitle = $isEditing ? 'Edit Mitra' : 'Tambah Mitra'; @endphp
    <x-modal id="mitra-modal" :title="$modalTitle" :close-url="$closeModalUrl" :open="true">
        <form method="POST" action="{{ $formAction }}" class="space-y-4">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-700">Nama Mitra</label>
                <input type="text" name="nama_mitra" value="{{ old('nama_mitra', $editing['nama_mitra'] ?? '') }}" class="mt-1 block w-full bg-gray-200 rounded-md border-gray-300 focus:border-primary focus:ring-primary" required />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Jenis Mitra</label>
                <select name="jenis_mitra" class="mt-1 block w-full bg-gray-200 rounded-md border-gray-300 focus:border-primary focus:ring-primary" required>
                    <option value="">-- Pilih Jenis --</option>
                    @foreach(['Universitas', 'Lembaga', "Perusahaan"] as $jenis)
                        <option value="{{ $jenis }}" {{ old('jenis_mitra', $editing['jenis_mitra'] ?? '') == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Alamat</label>
                <textarea name="alamat" rows="3" class="mt-1 block w-full bg-gray-200 rounded-md border-gray-300 focus:border-primary focus:ring-primary" required>{{ old('alamat', $editing['alamat'] ?? '') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $editing['email'] ?? '') }}" class="mt-1 block w-full bg-gray-200 rounded-md border-gray-300 focus:border-primary focus:ring-primary" required />>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">No Telepon</label>
                <input type="text" name="telepon" value="{{ old('telepon', $editing['telepon'] ?? '') }}" class="mt-1 block w-full bg-gray-200 rounded-md border-gray-300 focus:border-primary focus:ring-primary" required />
            </div>
            <div class="flex justify-end space-x-2">
                <a href="{{ $closeModalUrl }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">Batal</a>
                <button type="submit" class="px-4 py-2 bg-[#00569c] text-white rounded-md hover:bg-[#004080]">{{ $isEditing ? 'Update' : 'Simpan' }}</button>
            </div>
        </form>
    </x-modal>
@endif

<script>
    (function () {
        const form = document.getElementById('mitra-filter-form');
        if (!form) return;
        const searchInput = document.getElementById('mitra-search');
        const searchButton = form.querySelector('[data-search-button]');
        if (searchInput && searchButton) {
            const updateSearchButton = function () {
                const isSearching = searchInput.value.trim() !== '' || document.activeElement === searchInput;
                searchButton.classList.toggle('text-primary', isSearching);
                searchButton.classList.toggle('text-gray-400', !isSearching);
                searchButton.classList.toggle('bg-[#ffc800]', isSearching);
            };
            searchInput.addEventListener('input', updateSearchButton);
            searchInput.addEventListener('focus', updateSearchButton);
            searchInput.addEventListener('blur', updateSearchButton);
            updateSearchButton();
        }
        const closeMenus = function () {
            form.querySelectorAll('[data-filter-menu]').forEach(function (menu) { menu.classList.add('hidden'); });
            form.querySelectorAll('[data-filter-trigger]').forEach(function (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
                trigger.querySelector('[data-filter-chevron]')?.classList.remove('rotate-180');
            });
        };
        form.querySelectorAll('[data-filter-trigger]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const menu = document.getElementById(trigger.getAttribute('aria-controls'));
                if (!menu) return;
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
                if (!menu) return;
                const field = menu.id === 'mitra-jenis-menu' ? 'jenis' : '';
                const input = document.getElementById('mitra-' + field + '-value');
                const trigger = form.querySelector('[aria-controls="' + menu.id + '"]');
                if (!input || !trigger) return;
                input.value = option.dataset.filterValue || '';
                trigger.querySelector('span').textContent = option.dataset.filterLabel || '';
                form.requestSubmit();
            });
        });
        document.addEventListener('click', function (event) { if (!form.contains(event.target)) closeMenus(); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeMenus(); });
    })();
</script>
@endsection
