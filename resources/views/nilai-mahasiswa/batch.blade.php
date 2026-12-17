@extends('layouts.app')

@section('title', 'Input Nilai Per Kelas')

@section('content')
@php
    $mkAkId = $offering['mata_kuliah_angkatan_kelas_id'] ?? '';
    $mk = $offering['mata_kuliah'] ?? [];
    $kelas = $offering['kelas'] ?? [];
    $angkatan = $offering['angkatan'] ?? [];
    $prodi = $offering['prodi'] ?? [];
    $ta = $offering['tahun_akademik'] ?? [];
    $mahasiswaList = $offering['mahasiswa'] ?? [];

    $namaMk = $mk['nama_mata_kuliah'] ?? '-';
    $kodeMk = $mk['kode_mata_kuliah'] ?? '-';
    $sks = $mk['sks'] ?? 0;
    $namaKelas = $kelas['kelas'] ?? ($kelas['nama_kelas'] ?? '-');
    $tahunAngkatan = $angkatan['angkatan'] ?? '-';
    $namaProdi = $prodi['nama_prodi'] ?? '-';
    $namaTa = $ta['nama_tahun_akademik'] ?? trim(($ta['tahun'] ?? '').' '.($ta['semester'] ?? ''));
    $namaDosen = $offering['nama_dosen'] ?? 'Belum ditentukan';
    $totalMhs = (int) ($offering['total_mahasiswa'] ?? count($mahasiswaList));
    $totalTerisi = (int) ($offering['total_nilai_terisi'] ?? 0);
@endphp

<div class="space-y-6">
    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight">Input Nilai Per Kelas</h1>
            <p class="text-xs text-gray-500 mt-0.5">Isi nilai seluruh mahasiswa pada kelas dan mata kuliah ini sekaligus.</p>
        </div>
        <a
            href="{{ route('nilai-mahasiswa.index') }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white-form hover:bg-gray-200 text-gray-800 text-xs sm:text-sm font-bold transition"
        >
            <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Daftar Nilai
        </a>
    </div>

    <!-- Offering Summary Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 p-6 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Mata Kuliah</p>
            <p class="text-sm font-extrabold text-gray-900">{{ $namaMk }}</p>
            <p class="font-mono text-gray-600">{{ $kodeMk }} · {{ $sks }} SKS</p>
        </div>
        <div class="space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Kelas &amp; Periode</p>
            <p class="text-sm font-extrabold text-primary">{{ $namaKelas }} <span class="text-gray-500 font-semibold">(Angkatan {{ $tahunAngkatan }})</span></p>
            <p class="text-gray-600">{{ $namaProdi }} · {{ $namaTa }}</p>
        </div>
        <div class="space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Dosen Pengampu &amp; Progres</p>
            <p class="text-sm font-bold text-gray-900">{{ $namaDosen }}</p>
            <p class="text-emerald-700 font-bold">{{ $totalTerisi }} / {{ $totalMhs }} mahasiswa sudah dinilai</p>
        </div>
    </div>

    <!-- Batch Grading Form -->
    <form action="{{ route('nilai-mahasiswa.batch-store', $mkAkId) }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="tahun_akademik_id" value="{{ $ta['id'] ?? '' }}">

        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-[11px] font-extrabold uppercase tracking-wider text-gray-600">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4 w-36">NIM</th>
                            <th class="py-3 px-4">Nama Mahasiswa</th>
                            <th class="py-3 px-4 w-32 text-center">Nilai Angka</th>
                            <th class="py-3 px-4 w-28 text-center">Huruf</th>
                            <th class="py-3 px-4 w-24 text-center">Bobot</th>
                            <th class="py-3 px-4 w-52">Link Nilai (Opsional)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($mahasiswaList as $idx => $mhs)
                            <tr class="hover:bg-gray-50/70 transition batch-grade-row">
                                <td class="py-3 px-4 text-center text-gray-500 font-semibold">{{ $idx + 1 }}.</td>
                                <td class="py-3 px-4 font-mono text-gray-700 whitespace-nowrap">
                                    {{ $mhs['nim_display'] ?? $mhs['nim'] ?? '-' }}
                                    <input type="hidden" name="nilai[{{ $idx }}][mahasiswa_id]" value="{{ $mhs['mahasiswa_id'] }}">
                                </td>
                                <td class="py-3 px-4 font-bold text-gray-900 whitespace-nowrap">
                                    {{ $mhs['nama_mahasiswa'] ?? '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        name="nilai[{{ $idx }}][nilai_angka]"
                                        value="{{ $mhs['nilai_angka'] ?? '' }}"
                                        placeholder="0 - 100"
                                        class="batch-nilai-angka w-full px-3 py-2 rounded-xl bg-white-form border border-gray-200 text-xs font-bold text-center text-gray-900 focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    >
                                </td>
                                <td class="py-3 px-4">
                                    <select
                                        name="nilai[{{ $idx }}][nilai_huruf]"
                                        class="batch-nilai-huruf w-full px-2.5 py-2 rounded-xl bg-white-form border border-gray-200 text-xs font-bold text-center text-gray-900 focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    >
                                        <option value="">-</option>
                                        @foreach(['A', 'AB', 'B', 'BC', 'C', 'D', 'E'] as $huruf)
                                            <option value="{{ $huruf }}" {{ ($mhs['nilai_huruf'] ?? '') === $huruf ? 'selected' : '' }}>{{ $huruf }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-3 px-4">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="4"
                                        name="nilai[{{ $idx }}][bobot]"
                                        value="{{ $mhs['bobot'] ?? '' }}"
                                        placeholder="4.00"
                                        class="batch-nilai-bobot w-full px-2.5 py-2 rounded-xl bg-gray-100 border border-gray-200 text-xs font-mono font-bold text-center text-gray-900 focus:outline-none"
                                    >
                                </td>
                                <td class="py-3 px-4">
                                    <input
                                        type="url"
                                        name="nilai[{{ $idx }}][link_nilai]"
                                        value="{{ $mhs['link_nilai'] ?? '' }}"
                                        placeholder="https://..."
                                        class="w-full px-3 py-2 rounded-xl bg-white-form border border-gray-200 text-xs text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    >
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400 text-xs">
                                    Belum ada mahasiswa yang terdaftar pada kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(!empty($mahasiswaList))
            <div class="flex items-center justify-end gap-3">
                <a
                    href="{{ route('nilai-mahasiswa.index') }}"
                    class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold transition"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-primary hover:bg-additional text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer"
                >
                    Simpan Semua Nilai
                </button>
            </div>
        @endif
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const hurufToBobot = { A: '4.00', AB: '3.50', B: '3.00', BC: '2.50', C: '2.00', D: '1.00', E: '0.00' };

        function calcGrade(val) {
            if (val >= 85) return { huruf: 'A', bobot: '4.00' };
            if (val >= 80) return { huruf: 'AB', bobot: '3.50' };
            if (val >= 70) return { huruf: 'B', bobot: '3.00' };
            if (val >= 65) return { huruf: 'BC', bobot: '2.50' };
            if (val >= 55) return { huruf: 'C', bobot: '2.00' };
            if (val >= 40) return { huruf: 'D', bobot: '1.00' };
            return { huruf: 'E', bobot: '0.00' };
        }

        document.querySelectorAll('.batch-grade-row').forEach(row => {
            const angkaInput = row.querySelector('.batch-nilai-angka');
            const hurufSelect = row.querySelector('.batch-nilai-huruf');
            const bobotInput = row.querySelector('.batch-nilai-bobot');

            angkaInput?.addEventListener('input', function () {
                const raw = this.value.trim();
                if (raw === '' || isNaN(parseFloat(raw))) return;
                const res = calcGrade(parseFloat(raw));
                if (hurufSelect) hurufSelect.value = res.huruf;
                if (bobotInput) bobotInput.value = res.bobot;
            });

            hurufSelect?.addEventListener('change', function () {
                if (bobotInput && hurufToBobot[this.value] !== undefined) {
                    bobotInput.value = hurufToBobot[this.value];
                }
            });
        });
    });
</script>
@endsection
