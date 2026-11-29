@extends('layouts.app')

@section('title', 'Ringkasan Skor & Review')

@section('content')
    @php
        $scoringOk = (bool) ($scoring['success'] ?? false);
        $reviewOk = (bool) ($review['success'] ?? false);
        $compositeOk = (bool) ($composite['success'] ?? false);

        $scoringData = is_array($scoring['data'] ?? null) ? $scoring['data'] : [];
        $reviewData = is_array($review['data'] ?? null) ? $review['data'] : [];
        $compositeData = is_array($composite['data'] ?? null) ? $composite['data'] : [];

        $hasApiError = ! $scoringOk || ! $reviewOk || ! $compositeOk;
        $errorMessages = array_values(array_filter([
            ! $scoringOk ? ($scoring['message'] ?? 'Gagal memuat hasil skor.') : null,
            ! $reviewOk ? ($review['message'] ?? 'Gagal memuat ringkasan review.') : null,
            ! $compositeOk ? ($composite['message'] ?? 'Gagal memuat composite overview.') : null,
        ]));

        $projectName = $scoringData['nama_project']
            ?? ($compositeData['profil_project']['nama_project'] ?? null)
            ?? 'Data tidak tersedia';

        $totalNa = $scoringData['total_na'] ?? null;
        $predikat = $scoringData['predikat'] ?? null;
        $isSimulated = (bool) ($scoringData['is_simulated'] ?? $scoringData['is_simulation'] ?? false);
        $minimumNotMet = (bool) ($scoringData['minimum_not_met'] ?? false);

        $subkriteriaScores = is_array($scoringData['skor_per_subkriteria'] ?? null)
            ? array_values(array_filter($scoringData['skor_per_subkriteria'], 'is_array'))
            : [];

        $detailSimulasi = is_array($scoringData['detail_simulasi'] ?? null)
            ? array_values(array_filter($scoringData['detail_simulasi'], 'is_array'))
            : [];

        $hasIncompleteSubkriteria = collect($subkriteriaScores)->contains(function (array $item): bool {
            $dinilai = $item['jumlah_dinilai'] ?? null;
            $total = $item['jumlah_indikator'] ?? null;

            return is_numeric($dinilai) && is_numeric($total) && (int) $dinilai < (int) $total;
        });

        $isDataIncomplete = $isSimulated || $hasIncompleteSubkriteria || $detailSimulasi !== [];

        $rawReviewItems = $reviewData['riwayat']
            ?? $reviewData['catatan_riwayat']
            ?? $reviewData['catatan']
            ?? $reviewData['history']
            ?? $reviewData['reviews']
            ?? $reviewData['items']
            ?? (array_is_list($reviewData) ? $reviewData : []);

        $reviewHistory = is_array($rawReviewItems)
            ? array_values(array_filter($rawReviewItems, 'is_array'))
            : [];
    @endphp

    <div class="space-y-5 pb-10">
        <x-toast />

        <!-- Top Navigation & Refresh -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                @if (Route::has('kaprodi.project.detail'))
                    <a href="{{ route('kaprodi.project.detail', ['id' => $projectId]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#CAD5DE] bg-white px-3.5 py-2 text-[#183A5F] transition hover:bg-[#D6DEE5]/40">
                        &larr; Kembali ke Detail Project
                    </a>
                @endif
                @if (Route::has('kaprodi.assessment-detail'))
                    <a href="{{ route('kaprodi.assessment-detail', ['projectId' => $projectId]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#CAD5DE] bg-white px-3.5 py-2 text-[#183A5F] transition hover:bg-[#D6DEE5]/40">
                        Buka Penilaian Indikator
                    </a>
                @endif
            </div>

            <button type="button" id="refresh-review-summary-btn"
                class="inline-flex items-center gap-2 rounded-xl border border-[#CAD5DE] bg-[#D6DEE5]/60 px-4 py-2 text-xs font-bold text-[#183A5F] transition hover:bg-[#D6DEE5] cursor-pointer">
                <span>Muat Ulang Data</span>
            </button>
        </div>

        <!-- Loading State -->
        <div id="review-summary-loading" class="hidden rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-white p-8 text-center" aria-busy="true">
            <div class="mx-auto mb-3 h-8 w-8 animate-spin rounded-full border-4 border-[#CAD5DE] border-t-[#183A5F]"></div>
            <p class="text-sm font-bold text-[#183A5F]">Memuat ringkasan skor dan catatan review...</p>
            <p class="mt-1 text-xs text-slate-500">Mengambil data terbaru dari server akreditasi.</p>
        </div>

        <div id="review-summary-content" class="space-y-5">
            <!-- Error State -->
            @if ($hasApiError)
                <div role="alert" class="rounded-2xl border border-rose-300 border-b-[3px] bg-rose-50 p-4 text-rose-900">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-extrabold">Sebagian atau seluruh data API gagal dimuat</p>
                            <ul class="mt-1 list-disc pl-5 text-xs text-rose-800 space-y-0.5">
                                @foreach ($errorMessages as $errMsg)
                                    <li>{{ $errMsg }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Hero Card Navy -->
            <section class="rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-[#183A5F] p-6 sm:p-8 text-white shadow-sm">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white/90">
                                Ringkasan Skor Akhir
                            </span>
                            @if ($isSimulated)
                                <span class="rounded-lg bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#183A5F]">
                                    SIMULASI
                                </span>
                            @endif
                        </div>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                            {{ $projectName }}
                        </h2>
                        <p class="text-xs text-white/75">
                            Project ID: {{ $projectId }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 shrink-0">
                        <div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-white/75">Total Nilai Akhir (NA)</p>
                            <p class="mt-1 text-3xl sm:text-4xl font-black tracking-tight text-white">
                                {{ is_numeric($totalNa) ? number_format((float) $totalNa, 2) : 'Data tidak tersedia' }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-white/75">Predikat</p>
                            <p class="mt-1 text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                {{ is_string($predikat) && trim($predikat) !== '' ? $predikat : 'Data tidak tersedia' }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Warning Banner Amber (minimum_not_met) -->
            @if ($minimumNotMet)
                <div role="alert" class="rounded-2xl border border-amber-300 border-b-[3px] bg-amber-50 p-4 text-amber-900">
                    <p class="text-sm font-bold">
                        Peringatan: ada kriteria dengan skor di bawah ambang minimum
                    </p>
                </div>
            @endif

            <!-- Warning Banner Abu (data belum lengkap / simulasi) -->
            @if ($isDataIncomplete)
                <div role="status" class="rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-[#D6DEE5] p-4 text-[#183A5F]">
                    <p class="text-sm font-bold">
                        Skor belum final, beberapa indikator menggunakan data simulasi
                    </p>
                </div>
            @endif

            <!-- Empty State Global jika scoringData kosong -->
            @if ($scoringData === [] && $reviewData === [])
                <section class="rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-white p-10 text-center">
                    <p class="text-base font-extrabold text-[#183A5F]">Data tidak tersedia</p>
                    <p class="mt-1 text-xs text-slate-500">Belum ada data hasil skor maupun ringkasan review untuk project ini.</p>
                </section>
            @endif

            <!-- Tabel Skor per Subkriteria -->
            <section class="overflow-hidden rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-white">
                <div class="border-b border-[#CAD5DE] bg-[#D6DEE5]/55 px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-[#183A5F]">Skor per Subkriteria</h3>
                        <p class="text-xs text-slate-600">Rekapitulasi skor terbobot langsung dari server akreditasi.</p>
                    </div>
                    @if ($isSimulated)
                        <span class="rounded-lg bg-amber-100 border border-amber-300 px-2.5 py-1 text-[11px] font-bold text-amber-800">
                            Simulasi
                        </span>
                    @endif
                </div>

                @if ($subkriteriaScores !== [])
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#CAD5DE] text-sm">
                            <thead class="bg-[#D6DEE5]/35 text-left text-xs font-extrabold uppercase tracking-wider text-[#183A5F]">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Nama Subkriteria</th>
                                    <th class="px-5 py-3 text-right">Skor Terbobot</th>
                                    <th class="px-5 py-3 text-right">Dinilai / Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($subkriteriaScores as $row)
                                    @php
                                        $kode = $row['kode_subkriteria'] ?? $row['kode'] ?? null;
                                        $nama = $row['nama_subkriteria'] ?? $row['nama'] ?? null;
                                        $skorTerbobot = $row['total_skor_terbobot'] ?? $row['skor_terbobot'] ?? null;
                                        $dinilai = $row['jumlah_dinilai'] ?? null;
                                        $total = $row['jumlah_indikator'] ?? null;
                                    @endphp
                                    <tr class="hover:bg-[#D6DEE5]/20">
                                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#183A5F]">
                                            {{ is_scalar($kode) && (string) $kode !== '' ? $kode : 'Data tidak tersedia' }}
                                        </td>
                                        <td class="px-5 py-3.5 text-sm font-semibold text-slate-800">
                                            {{ is_scalar($nama) && (string) $nama !== '' ? $nama : 'Data tidak tersedia' }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-bold text-[#183A5F]">
                                            {{ is_numeric($skorTerbobot) ? number_format((float) $skorTerbobot, 2) : 'Data tidak tersedia' }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right text-xs font-bold text-slate-600">
                                            @if (is_numeric($dinilai) && is_numeric($total))
                                                {{ (int) $dinilai }} / {{ (int) $total }}
                                            @else
                                                Data tidak tersedia
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-8 text-center">
                        <p class="text-sm font-bold text-[#183A5F]">Data tidak tersedia</p>
                        <p class="mt-1 text-xs text-slate-500">Belum ada rincian skor per subkriteria.</p>
                    </div>
                @endif
            </section>

            <!-- Section Indikator di Bawah Target -->
            <section class="overflow-hidden rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-white">
                <div class="border-b border-[#CAD5DE] bg-[#D6DEE5]/55 px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-[#183A5F]">Indikator di Bawah Target</h3>
                        <p class="text-xs text-slate-600">Daftar indikator yang masih menggunakan nilai default atau memerlukan pemenuhan data.</p>
                    </div>
                    <span class="rounded-lg bg-white border border-[#CAD5DE] px-2.5 py-1 text-xs font-bold text-[#183A5F]">
                        {{ count($detailSimulasi) }} indikator
                    </span>
                </div>

                @if ($detailSimulasi !== [])
                    <div class="divide-y divide-[#CAD5DE]/60">
                        @foreach ($detailSimulasi as $item)
                            @php
                                $kodeInd = $item['kode_indikator'] ?? null;
                                $namaInd = $item['nama_indikator'] ?? null;
                                $keterangan = $item['keterangan'] ?? null;
                                $skorDefault = $item['skor_default'] ?? null;
                                $itemIsSimulasi = (bool) ($item['is_simulation'] ?? $item['is_simulated'] ?? true);
                            @endphp
                            <article class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-[#D6DEE5]/70 px-2 py-0.5 font-mono text-xs font-extrabold text-[#183A5F]">
                                            {{ is_scalar($kodeInd) && (string) $kodeInd !== '' ? $kodeInd : 'Data tidak tersedia' }}
                                        </span>
                                        @if ($itemIsSimulasi)
                                            <span class="rounded bg-amber-100 border border-amber-300 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                                Simulasi
                                            </span>
                                        @endif
                                    </div>
                                    @if (is_scalar($namaInd) && (string) $namaInd !== '')
                                        <p class="text-sm font-bold text-slate-800">{{ $namaInd }}</p>
                                    @endif
                                    <p class="text-xs text-slate-600">
                                        {{ is_scalar($keterangan) && (string) $keterangan !== '' ? $keterangan : 'Data tidak tersedia' }}
                                    </p>
                                </div>
                                <div class="shrink-0 text-left sm:text-right">
                                    <span class="block text-[11px] font-bold uppercase text-slate-400">Skor Default</span>
                                    <span class="text-sm font-extrabold text-[#183A5F]">
                                        {{ is_numeric($skorDefault) ? $skorDefault : 'Data tidak tersedia' }}
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="p-8 text-center">
                        <p class="text-sm font-bold text-[#183A5F]">Data tidak tersedia</p>
                        <p class="mt-1 text-xs text-slate-500">Tidak ada indikator dalam daftar simulasi atau di bawah target.</p>
                    </div>
                @endif
            </section>

            <!-- Section Catatan Reviewer Riwayat -->
            <section class="overflow-hidden rounded-2xl border border-[#CAD5DE] border-b-[3px] bg-white">
                <div class="border-b border-[#CAD5DE] bg-[#D6DEE5]/55 px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-[#183A5F]">Catatan Reviewer Riwayat</h3>
                        <p class="text-xs text-slate-600">Riwayat catatan penilaian dan penjelasan program studi.</p>
                    </div>
                    <span class="rounded-lg bg-white border border-[#CAD5DE] px-2.5 py-1 text-xs font-bold text-[#183A5F]">
                        {{ count($reviewHistory) }} catatan
                    </span>
                </div>

                @if ($reviewHistory !== [])
                    <div class="divide-y divide-[#CAD5DE]/60">
                        @foreach ($reviewHistory as $entry)
                            @php
                                $kodeInd = $entry['kode_indikator'] ?? $entry['indikator']['kode_indikator'] ?? null;
                                $catatan = $entry['catatan'] ?? $entry['catatan_reviewer'] ?? $entry['notes'] ?? $entry['komentar'] ?? null;
                                $penjelasan = $entry['penjelasan_prodi'] ?? null;
                                $penulis = $entry['penilai'] ?? $entry['nama_penilai'] ?? $entry['kaprodi'] ?? $entry['user']['nama'] ?? $entry['user']['name'] ?? null;
                                $tanggal = $entry['updated_at'] ?? $entry['created_at'] ?? $entry['tanggal'] ?? null;
                                $driveLink = $entry['link_evidence'] ?? $entry['evidence_url'] ?? $entry['url'] ?? null;
                                $entryIsSimulasi = (bool) ($entry['is_simulation'] ?? $entry['is_simulated'] ?? false);
                            @endphp
                            <article class="p-4 sm:px-5 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (is_scalar($kodeInd) && (string) $kodeInd !== '')
                                            <span class="rounded-md bg-[#D6DEE5]/70 px-2 py-0.5 font-mono text-xs font-extrabold text-[#183A5F]">
                                                {{ $kodeInd }}
                                            </span>
                                        @endif
                                        <span class="text-xs font-bold text-[#183A5F]">
                                            {{ is_scalar($penulis) && (string) $penulis !== '' ? $penulis : 'Data tidak tersedia' }}
                                        </span>
                                        @if ($entryIsSimulasi)
                                            <span class="rounded bg-amber-100 border border-amber-300 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                                Simulasi
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-slate-400">
                                        {{ is_scalar($tanggal) && (string) $tanggal !== '' ? $tanggal : 'Data tidak tersedia' }}
                                    </span>
                                </div>

                                <p class="text-sm leading-relaxed text-slate-700">
                                    {{ is_scalar($catatan) && (string) $catatan !== '' ? $catatan : 'Data tidak tersedia' }}
                                </p>

                                @if (is_scalar($penjelasan) && (string) $penjelasan !== '')
                                    <div class="rounded-xl border border-[#CAD5DE] bg-[#D6DEE5]/30 p-3">
                                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#183A5F]">Penjelasan Prodi</p>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $penjelasan }}</p>
                                    </div>
                                @endif

                                @if (is_string($driveLink) && trim($driveLink) !== '')
                                    <div>
                                        <a href="{{ $driveLink }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#CAD5DE] bg-[#D6DEE5]/40 px-3 py-1.5 text-xs font-bold text-[#183A5F] hover:bg-[#D6DEE5]">
                                            <span>Buka Tautan Bukti</span>
                                            <span>↗</span>
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="p-8 text-center">
                        <p class="text-sm font-bold text-[#183A5F]">Data tidak tersedia</p>
                        <p class="mt-1 text-xs text-slate-500">Belum ada riwayat catatan penilaian pada project ini.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const refreshBtn = document.getElementById('refresh-review-summary-btn');
            const loadingEl = document.getElementById('review-summary-loading');
            const contentEl = document.getElementById('review-summary-content');

            if (refreshBtn && loadingEl && contentEl) {
                refreshBtn.addEventListener('click', function () {
                    refreshBtn.disabled = true;
                    loadingEl.classList.remove('hidden');
                    contentEl.classList.add('opacity-50');
                    window.location.reload();
                });
            }
        });
    </script>
@endsection
