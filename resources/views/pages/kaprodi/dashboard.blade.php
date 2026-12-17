@extends('layouts.app')

@section('title', 'Dashboard Kaprodi')

@section('content')
<div class="space-y-6">

    <!-- Toast Notification Component -->
    <x-toast />

    <!-- Header -->
    <div>
        <h1 class="text-2xl font-extrabold text-primary tracking-tight">Dashboard</h1>
        <p class="text-xs sm:text-sm text-[#5A6E85] mt-1">Monitoring progress pengisian borang prodi, rekap skor sementara, dan status audit SPMI terintegrasi API.</p>
        @if(!empty($projectName))
            <p class="text-xs text-gray-500 mt-1">Project aktif: <strong class="text-primary">{{ $projectName }}</strong></p>
        @endif
    </div>

    @if(!empty($dataError))
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm">
            {{ $dataError }} Data tidak ditampilkan sampai server akreditasi dapat dihubungi.
        </div>
    @endif

    <!-- Ringkasan data akreditasi dari endpoint lokal /kaprodi/project/{project_id}/data-summary -->
    <x-data-summary :project-id="$projectId" />

    <!-- Grid (2 Kolom): Rekap Skor Sementara & Status Audit SPMI -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Card 2: Rekap Skor Sementara -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h2 class="text-base font-extrabold text-primary tracking-tight">Rekap skor sementara</h2>
                        <p class="text-xs text-gray-500 mt-1 leading-relaxed">Skala resmi 400 = bobot × (skor rubrik / 4). Garis tegak menandai target 75% bobot</p>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-extrabold text-additional">
                            {{ $nilaiAkhir !== null ? number_format($nilaiAkhir, 2, ',', '.') : '—' }}
                        </div>
                        <div class="text-[11px] text-gray-400 mt-0.5">
                            {{ $predikat ?? 'dari 400,00' }}
                        </div>
                    </div>
                </div>

                @if(!empty($skorList))
                    <div class="space-y-5">
                        @foreach($skorList as $skor)
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-gray-800 mb-2">
                                    <span>{{ $skor['nama'] }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900">{{ $skor['skor'] }}</span>
                                        <span class="px-1.5 py-0.5 {{ $skor['capai'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} text-[10px] font-semibold rounded">
                                            {{ $skor['capai'] ? 'Tercapai' : 'Di bawah target' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="relative w-full h-2 bg-gray-100 rounded-full">
                                    <div class="absolute top-0 left-0 h-full {{ $skor['capai'] ? 'bg-emerald-600' : 'bg-amber-400' }} rounded-full" style="width: {{ $skor['persen'] }}%"></div>
                                    <div class="absolute top-[-3px] bottom-[-3px] w-0.5 bg-gray-900 z-10" style="left: 75%" title="Target 75% bobot"></div>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Bobot kriteria: {{ $skor['bobot'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-gray-50 rounded-xl p-5 text-sm text-gray-500 text-center">
                        Skor self-assessment belum tersedia untuk project ini.
                    </div>
                @endif
            </div>
        </div>

        <!-- Card 3: Status Audit SPMI -->
        <div class="bg-white rounded-2xl border border-[#EAEAEA] p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-primary tracking-tight">Status audit SPMI</h2>
            <p class="text-xs text-gray-500 mt-1">Siklus PPEPP, AMI, dan RTM</p>

            <div class="grid grid-cols-3 gap-3 mt-5 mb-6">
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100 text-center">
                    <div class="text-2xl font-extrabold text-primary">{{ $auditStats['terbuka'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1 font-medium">Temuan terbuka</div>
                </div>
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100 text-center">
                    <div class="text-2xl font-extrabold text-primary">{{ $auditStats['menunggu'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1 font-medium">Menunggu tanggapan</div>
                </div>
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100 text-center">
                    <div class="text-2xl font-extrabold text-primary">{{ $auditStats['selesai'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1 font-medium">Selesai</div>
                </div>
            </div>

            <div class="space-y-3">
                @if(!empty($spmiAuditList))
                    @foreach($spmiAuditList as $audit)
                        <div class="bg-gray-50 p-4 rounded-xl border border-gray-100 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                            <div class="flex-1">
                                <div class="text-xs font-bold text-additional">{{ $audit['kode_standar'] ?? 'STD-SPMI' }} <span class="font-medium text-gray-700">{{ $audit['deskripsi_temuan'] ?? 'Temuan audit SPMI' }}</span></div>
                                <div class="text-[11px] text-gray-400 mt-1">Tenggat {{ $audit['tenggat_waktu'] ?? 'Segera' }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-2 py-1 bg-amber-50 text-amber-600 text-[10px] font-bold rounded border border-amber-100 whitespace-nowrap">{{ $audit['status'] ?? 'Menunggu tanggapan' }}</span>
                                <button type="button" class="px-4 py-1.5 bg-additional hover:bg-primary text-white text-xs font-bold rounded-lg transition-colors cursor-pointer shadow-xs">Tanggapi</button>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="bg-gray-50 p-5 rounded-xl border border-gray-100 text-sm text-gray-500 text-center">
                        Tidak ada temuan audit SPMI yang tercatat di server.
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- Card: Monitoring Progres Pengisian Borang Prodi -->
    <div class="bg-white rounded-2xl border border-[#EAEAEA] p-6 shadow-xs">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-base font-extrabold text-primary tracking-tight">Monitoring progres pengisian borang prodi</h2>
                <p class="text-xs text-gray-500 mt-1">Indikator yang sudah diisi tim, per kriteria dari API</p>
            </div>
            <div class="text-right">
                <div class="text-3xl font-extrabold text-additional">{{ $persentase }}%</div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ $indikatorTerisi }} dari {{ $totalIndikator }} indikator berbukti</div>
            </div>
        </div>

        <x-table>
            <x-slot:header>
                <x-table.th class="w-1/3">Kriteria</x-table.th>
                <x-table.th class="w-1/2">Progres</x-table.th>
                <x-table.th class="text-center">Terisi</x-table.th>
                <x-table.th class="text-right">Status</x-table.th>
            </x-slot:header>

            @forelse($kriteriaProgress as $row)
                <x-table.row>
                    <x-table.cell class="font-semibold text-gray-800 text-xs">
                        {{ $row['kriteria'] }}
                    </x-table.cell>
                    <x-table.cell class="pr-4">
                        <div class="flex items-center gap-3">
                            <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full {{ $row['bar_color'] }} rounded-full" style="width: {{ $row['persen'] }}%"></div>
                            </div>
                            <span class="text-xs font-bold text-gray-700 min-w-8">{{ $row['persen'] }}%</span>
                        </div>
                    </x-table.cell>
                    <x-table.cell class="text-xs text-gray-500 text-center font-medium">
                        {{ $row['terisi'] }}
                    </x-table.cell>
                    <x-table.cell class="text-right">
                        <span class="inline-block px-2.5 py-1 {{ $row['badge'] }} text-[10px] font-bold rounded-md border">
                            {{ $row['status'] }}
                        </span>
                    </x-table.cell>
                </x-table.row>
            @empty
                <x-table.row>
                    <x-table.cell colspan="4" class="text-center text-xs text-gray-500 py-6">
                        Progres pengisian tidak tersedia. Pastikan project dan instrumen akreditasi tersinkron dari server.
                    </x-table.cell>
                </x-table.row>
            @endforelse
        </x-table>
    </div>
</div>
@endsection