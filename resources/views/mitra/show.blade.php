@extends('layouts.app')

@section('browser-title', 'Detail Mitra')

@section('title', 'Detail Mitra')

@section('subtitle')
    {{ $mitra['nama_mitra'] ?? 'Detail Mitra' }}
@endsection

@section('content')
@php
    $mitra = $mitra ?? [];
@endphp
<div class="space-y-6">
    {{-- Breadcrumb --}}
    <nav class="flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-3">
            <li class="inline-flex items-center">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-primary">
                    Dashboard
                </a>
            </li>
            <li>
                <div class="flex items-center">
                    <svg class="w-3 h-3 text-gray-400" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"><path d="M6.293 9.293a1 1 0 011.414 0L10 11.586l2.293-2.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"/></svg>
                    <a href="{{ route('mitra.index') }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-primary md:ml-2">Mitra</a>
                </div>
            </li>
            <li aria-current="page">
                <div class="flex items-center">
                    <svg class="w-3 h-3 text-gray-400" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20"><path d="M6.293 9.293a1 1 0 011.414 0L10 11.586l2.293-2.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"/></svg>
                    <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Detail</span>
                </div>
            </li>
        </ol>
    </nav>

    {{-- General Info Card --}}
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Informasi Umum</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><strong>Nama Mitra:</strong> {{ $mitra['nama_mitra'] ?? '-' }}</div>
            <div><strong>Jenis Mitra:</strong> {{ $mitra['jenis_mitra'] ?? '-' }}</div>
            <div class="col-span-2"><strong>Alamat:</strong> {{ $mitra['alamat'] ?? '-' }}</div>
        </div>
    </div>

    {{-- Contact Card --}}
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Kontak</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><strong>Email:</strong> {{ $mitra['email'] ?? '-' }}</div>
            <div><strong>No Telepon:</strong> {{ $mitra['telepon'] ?? '-' }}</div>
        </div>
        <div class="mt-4 flex space-x-3">
            <a href="mailto:{{ $mitra['email'] ?? '' }}" class="inline-flex items-center px-4 py-2 bg-primary text-white rounded hover:bg-primary-dark">Kirim Email</a>
            <a href="tel:{{ $mitra['telepon'] ?? '' }}" class="inline-flex items-center px-4 py-2 bg-primary text-white rounded hover:bg-primary-dark">Telepon</a>
        </div>
    </div>

    {{-- Dokumentasi Kerja Sama (if available) --}}
    @if(!empty($mitra['kerjasama'] ?? []))
        <div class="bg-white shadow rounded-lg p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Daftar Kerja Sama</h2>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($mitra['kerjasama'] as $ks)
                    <li>{{ $ks['judul_kerja_sama'] ?? '' }} ({{ $ks['status'] ?? '' }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex justify-end space-x-3">
        <a href="{{ route('mitra.index') }}" class="btn btn-secondary">Kembali</a>
        <a href="{{ route('mitra.edit', $mitra['id'] ?? $mitra['id_mitra'] ?? 0) }}" class="btn btn-primary">Edit</a>
    </div>
</div>
@endsection
