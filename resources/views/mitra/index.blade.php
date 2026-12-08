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
            <form method="GET" action="{{ route('mitra.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center" id="mitra-filter-form">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="group flex h-[34px] w-[248px] max-w-full shrink-0 overflow-hidden rounded-md border border-primary bg-white-form p-[2px]">
                        <label class="sr-only" for="mitra-search">Cari Mitra</label>
                        <input id="mitra-search" type="text" name="search" value="{{ $searchTerm }}" placeholder="Cari nama" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-1 text-xs text-gray-900 placeholder:text-gray-600 focus:outline-none focus:ring-0" />
                        <button type="submit" class="inline-flex h-full w-[34px] shrink-0 items-center justify-center rounded-[5px] text-black transition {{ filled($searchTerm) ? 'border border-primary bg-[#ffc800]' : 'border border-transparent bg-transparent' }}" data-search-button aria-label="Cari">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </button>
                    </div>
                    <input type="hidden" name="jenis" value="{{ $selectedJenis }}" id="mitra-jenis-value" />
                    <div class="relative">
                        <button type="button" class="flex h-[34px] w-[140px] shrink-0 items-center justify-between overflow-hidden rounded-md border border-primary bg-white-form text-left text-[11px] text-gray-900" data-filter-trigger aria-expanded="false" aria-controls="mitra-jenis-menu">
                            <span class="min-w-0 flex-1 truncate px-2">{{ $selectedJenis !== '' ? $selectedJenis : 'Semua Jenis' }}</span>
                            <span class="mx-[2px] my-[2px] flex h-[26px] w-7 shrink-0 items-center justify-center rounded-[5px] border border-primary bg-[#ffc800]">
                                <svg class="h-4 w-4 transition-transform" data-filter-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </span>
                        </button>
                        <div id="mitra-jenis-menu" class="absolute left-0 top-full z-20 mt-1 hidden w-full rounded-md border border-primary bg-white-form p-1.5 shadow-sm" data-filter-menu>
                            <button type="button" class="block w-full rounded px-1.5 py-0.5 text-left text-[10px] text-gray-700 hover:text-gray-950 hover:underline" data-filter-value="" data-filter-label="Semua Jenis">Semua Jenis</button>
                            @foreach(['Universitas', 'Lembaga', 'Perusahaan'] as $jenis)
                                <button type="button" class="block w-full rounded px-1.5 py-0.5 text-left text-[10px] text-gray-700 hover:text-gray-950 hover:underline" data-filter-value="{{ $jenis }}" data-filter-label="{{ $jenis }}">{{ $jenis }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button type="button" onclick="window.location='{{ route('mitra.index', request()->only(['search','jenis','page']) + ['create' => 1]) }}'" class="inline-flex h-[34px] shrink-0 items-center justify-center gap-1.5 rounded-md bg-additional px-3 text-xs font-bold text-white transition hover:bg-primary">
                    <span class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-white text-additional">
                        <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"/></svg>
                    </span>
                    Tambah Mitra
                </button>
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
                    <tr class="border-b border-gray-200 even:bg-gray-50">
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $rowNumber }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $mitra['nama_mitra'] ?? '-' }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $mitra['jenis_mitra'] ?? '-' }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $mitra['alamat'] ?? '-' }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $mitra['email'] ?? '-' }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-sm text-gray-900">{{ $mitra['telepon'] ?? '-' }}</td>
                        <td class="py-3.5 px-4 sm:px-6 text-center text-sm font-medium">
                            <div class="flex items-center justify-center gap-4">
                                <a href="{{ route('mitra.index', request()->only(['search','jenis','page']) + ['edit' => $mitraId]) }}" class="inline-flex items-center text-amber-500 transition hover:text-amber-700" title="Edit mitra" aria-label="Edit mitra">
                                    <x-icon.edit class="h-5 w-5" />
                                </a>
                                <form method="POST" action="{{ route('mitra.destroy', $mitraId) }}" class="inline-flex items-center" onsubmit="return confirm('Anda yakin ingin menghapus Mitra ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center text-red-600 transition hover:text-red-800 cursor-pointer" title="Hapus mitra" aria-label="Hapus mitra">
                                        <x-icon.delete class="h-5 w-5" />
                                    </button>
                                </form>
                                <a href="{{ route('mitra.show', $mitraId) }}" class="inline-flex items-center text-primary transition hover:text-additional" title="Lihat detail mitra" aria-label="Lihat detail mitra">
                                    <x-icon.detail class="h-5 w-5" />
                                </a>
                            </div>
                        </td>
                    </tr>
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
                searchButton.classList.toggle('bg-[#ffc800]', isSearching);
                searchButton.classList.toggle('bg-transparent', !isSearching);
                searchButton.classList.toggle('border-primary', isSearching);
                searchButton.classList.toggle('border-transparent', !isSearching);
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
