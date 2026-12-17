@extends('layouts.app')

@section('title', 'Penilaian Indikator')

@section('content')
    @php
        $isDemo = $isDemo ?? false;
        $projectId = $project['id'] ?? $project['project_id'];
        $projectName = $project['nama_project'] ?? $project['name'] ?? 'Project akreditasi';
        $program = $project['program_studi'] ?? $project['prodi'] ?? null;
        $programName = is_array($program) ? ($program['nama'] ?? $program['name'] ?? 'Program studi') : ($program ?? 'Program studi');
        $totalIndicators = count($indicators);
        $savedCount = count(array_filter($savedAssessments, fn (array $assessment): bool => isset($assessment['score'])));
        $selectedScoreValue = old('score', $savedAssessment['score'] ?? null);
        $selectedScore = is_numeric($selectedScoreValue) ? (int) $selectedScoreValue : null;
        $apiScore = $savedAssessment['score'] ?? null;
        $apiWeight = $savedAssessment['bobot'] ?? ($indicator['weight'] ?? null);
        $apiWeightedScore = $savedAssessment['skor_terbobot'] ?? null;
        $assessmentId = $savedAssessment['id'] ?? $indicator['self_assessment_id'] ?? null;
        $existingPenjelasan = (string) ($savedAssessment['tanggapan_kaprodi'] ?? $savedAssessment['penjelasan_prodi'] ?? $indicator['penjelasan_prodi'] ?? '');
        $sidebarUser = $user ?? session('user', []);
        $userRole = strtolower((string) (($sidebarUser['role'] ?? null) ?: ($sidebarUser['role_name'] ?? ($sidebarUser['roles'][0]['name'] ?? ''))));
        $isKaprodi = str_contains($userRole, 'kaprodi');
        $evidence = $indicator['evidence'] ?? [];
        $rawEvidenceStatus = $savedAssessment['evidence_status'] ?? [];
        $evidenceStatuses = is_array($rawEvidenceStatus) ? $rawEvidenceStatus : [];
        $assessmentEvidenceStatus = is_string($rawEvidenceStatus) && $rawEvidenceStatus !== '' ? $rawEvidenceStatus : null;
        $evidenceStatusByIndex = array_map(
            fn (int $index, array $item): string => $evidenceStatuses[$index] ?? $assessmentEvidenceStatus ?? $item['status'] ?? 'Pending',
            array_keys($evidence),
            $evidence,
        );
        $pendingEvidenceCount = count(array_filter($evidenceStatusByIndex, fn (string $status): bool => $status === 'Pending'));
        $parameter = trim($indicator['parameter'] ?? '');
        $syaratUnggul = trim($indicator['syarat_unggul'] ?? '');
        $showParameter = filled($parameter)
            && ! in_array($parameter, [trim($indicator['title'] ?? ''), $syaratUnggul, 'Parameter penilaian belum tersedia.'], true);
    @endphp

    <div class="reviewer-page @container space-y-4" id="reviewer-assessment">
        <x-toast />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('reviewer.assessments') }}" class="text-xs font-semibold text-additional hover:text-primary">
                    &larr; Kembali ke daftar penilaian
                </a>
                <h2 class="mt-1 truncate text-lg font-extrabold tracking-tight text-primary sm:text-xl">{{ $projectName }}</h2>
                <p class="text-xs text-slate-500">{{ $programName }} · {{ $project['jenis_instrumen'] ?? $project['instrumen'] ?? 'Instrumen akreditasi' }}</p>
            </div>
            @if ($isDemo)
                <span class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700">Data dummy</span>
            @endif
        </div>

        @if ($apiError)
            <div role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-800">
                <span>{{ $apiError }}</span>
                <button type="button" class="reviewer-indicator-retry rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100">Coba muat ulang</button>
            </div>
        @endif

        <p id="reviewer-indicator-loading" class="hidden rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-semibold text-sky-800" role="status" aria-live="polite">
            Memuat daftar indikator dari server...
        </p>

        @if ($indicator)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-3">
                <details id="assessment-indicator-picker" class="min-w-0 max-w-full sm:relative">
                    <summary class="cursor-pointer rounded-lg px-2 py-2 text-sm font-semibold text-primary">
                        Daftar indikator <span class="ml-1 font-normal text-slate-500">{{ $savedCount }}/{{ $totalIndicators }} dinilai</span>
                    </summary>
                    <nav class="z-10 mt-1 max-h-64 w-72 max-w-full space-y-3 overflow-y-auto rounded-lg border border-slate-200 bg-white p-3 shadow-sm sm:absolute" aria-label="Daftar indikator">
                        @foreach (collect($indicators)->groupBy('criterion') as $criterion => $criterionIndicators)
                            <div>
                                <p class="mb-1 px-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">{{ $criterion }}</p>
                                @foreach ($criterionIndicators as $item)
                                    @php
                                        $isCurrentIndicator = (string) $item['id'] === (string) $indicator['id'];
                                        $isIndicatorSaved = isset($savedAssessments[(string) $item['id']]['score']);
                                    @endphp
                                    <a href="{{ route('reviewer.assessment-detail', ['projectId' => $projectId, 'indikator' => $item['id']]) }}"
                                        @if ($isCurrentIndicator) aria-current="page" @endif
                                        @class([
                                            'mb-1 flex items-start gap-2 rounded-lg px-2 py-2 text-sm transition',
                                            'bg-blue-50 font-bold text-primary ring-1 ring-inset ring-blue-200' => $isCurrentIndicator,
                                            'text-slate-600 hover:bg-slate-50' => ! $isCurrentIndicator,
                                        ])>
                                        <span class="shrink-0 font-mono">{{ $item['code'] }}</span>
                                        <span class="sr-only">{{ $isIndicatorSaved ? 'Sudah dinilai' : 'Belum dinilai' }}</span>
                                        @if ($isIndicatorSaved)
                                            <svg class="ml-auto h-3.5 w-3.5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                            </svg>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </nav>
                </details>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($indicatorIndex > 0)
                        <a href="{{ route('reviewer.assessment-detail', ['projectId' => $projectId, 'indikator' => $indicators[$indicatorIndex - 1]['id']]) }}"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-2 text-center text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            &larr; Sebelumnya
                        </a>
                    @else
                        <span class="rounded-lg border border-slate-100 bg-slate-50 px-2 py-2 text-center text-xs text-slate-300">&larr; Sebelumnya</span>
                    @endif
                    @if ($indicatorIndex < $totalIndicators - 1)
                        <a href="{{ route('reviewer.assessment-detail', ['projectId' => $projectId, 'indikator' => $indicators[$indicatorIndex + 1]['id']]) }}"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-2 text-center text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Berikutnya &rarr;
                        </a>
                    @else
                        <span class="rounded-lg border border-slate-100 bg-slate-50 px-2 py-2 text-center text-xs text-slate-300">Berikutnya &rarr;</span>
                    @endif
                </div>
            </div>

            <div class="grid items-start gap-4 @min-[690px]:grid-cols-[minmax(0,1fr)_minmax(17rem,20rem)]">
                <div class="min-w-0 space-y-3">
                    <section class="reviewer-panel rounded-xl bg-white p-4 sm:p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <span class="rounded-md bg-blue-50 px-2 py-1 font-mono text-[10px] font-bold text-additional">{{ $indicator['code'] }}</span>
                            <span class="text-xs text-slate-600">{{ isset($savedAssessment['score']) ? 'Sudah dinilai' : 'Belum dinilai' }} · {{ $indicatorIndex + 1 }}/{{ $totalIndicators }}</span>
                        </div>
                        <h3 class="text-sm font-bold leading-relaxed text-slate-800 sm:text-base">{{ $indicator['title'] }}</h3>
                        @if (filled($syaratUnggul) || $showParameter)
                            <div class="mt-3 space-y-2 rounded-lg border border-sky-100 bg-sky-50 px-3 py-2.5 text-sm text-slate-700">
                                @if (filled($syaratUnggul))
                                    <p><strong class="text-sky-900">Syarat Unggul</strong><br>{{ $syaratUnggul }}</p>
                                @endif
                                @if ($showParameter)
                                    <p><strong class="text-slate-800">Parameter penilaian</strong><br>{{ $parameter }}</p>
                                @endif
                            </div>
                        @endif
                    </section>

                    <section class="reviewer-panel rounded-xl bg-white p-4 sm:p-5">
                        <h3 class="text-sm font-bold text-slate-800">Narasi program studi</h3>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-slate-700">{{ filled($indicator['narrative'] ?? null) ? $indicator['narrative'] : 'Belum ada narasi untuk indikator ini.' }}</p>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
                            <h3 class="text-sm font-bold text-slate-800">Bukti pendukung</h3>
                            <span class="text-xs text-slate-600">
                                {{ count($evidence) }} bukti
                                @if ($pendingEvidenceCount > 0)
                                    · <span class="font-semibold text-amber-800">{{ $pendingEvidenceCount }} belum diperiksa</span>
                                @endif
                            </span>
                        </div>

                        @if ($evidence !== [] && $isKaprodi)
                            <a href="{{ route('validasi-monitoring.index', ['project_id' => $projectId]) }}" class="mt-2 inline-block text-xs font-semibold text-additional underline underline-offset-2 hover:text-primary">
                                Buka Validasi &amp; Monitoring
                            </a>
                        @endif

                        @forelse ($evidence as $evidenceIndex => $item)
                            @php
                                $evidenceStatus = $evidenceStatusByIndex[$evidenceIndex];
                                $statusClasses = match ($evidenceStatus) {
                                    'Disetujui' => 'bg-emerald-100 text-emerald-700',
                                    'Perlu revisi' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-amber-100 text-amber-700',
                                };
                            @endphp
                            <article class="{{ $evidenceIndex > 0 ? 'border-t border-slate-100' : '' }} py-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1 basis-44">
                                        @php $resolvedEvidenceUrl = \App\Support\EvidenceUrl::resolve($item['url'] ?? null) ?? ($item['url'] ?? null); @endphp
                                        @if (filled($resolvedEvidenceUrl))
                                            <a href="{{ $resolvedEvidenceUrl }}" target="_blank" rel="noopener noreferrer" class="break-words text-sm font-semibold text-additional underline underline-offset-2 hover:text-primary">{{ $item['name'] }}</a>
                                        @else
                                            <span class="break-words text-sm font-semibold text-slate-800">{{ $item['name'] }}</span>
                                        @endif
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $item['type'] ?? 'Dokumen' }}</p>
                                    </div>
                                    <span class="rounded px-2 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $evidenceStatus === 'Pending' ? 'Belum diperiksa' : $evidenceStatus }}</span>
                                </div>
                            </article>
                        @empty
                            <p class="py-5 text-center text-xs text-slate-400">Belum ada bukti pendukung.</p>
                        @endforelse
                    </section>

                    @if (($isKaprodi && $assessmentId) || filled($existingPenjelasan))
                        <details class="rounded-xl border border-slate-200 bg-white" @if ($errors->has('tanggapan_kaprodi')) open @endif>
                            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-primary">Klarifikasi Prodi</summary>
                            <div class="border-t border-slate-100 p-4">
                                @if ($isKaprodi && $assessmentId)
                                    <form id="penjelasan-prodi-form" method="POST" action="{{ route('reviewer.penjelasan-prodi', ['assessmentId' => $assessmentId]) }}" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label for="penjelasan-prodi" class="mb-1.5 block text-xs font-bold text-slate-700">
                                                Tanggapan atas hasil penilaian
                                            </label>
                                            <textarea
                                                id="penjelasan-prodi"
                                                name="tanggapan_kaprodi"
                                                rows="4"
                                                minlength="5"
                                                maxlength="5000"
                                                required
                                                placeholder="Tulis klarifikasi prodi atas hasil penilaian..."
                                                class="w-full resize-y rounded-xl border border-[#CAD5DE] bg-white px-3 py-2.5 text-sm leading-relaxed text-slate-700 placeholder:text-slate-400 focus:border-[#183A5F] focus:outline-none focus:ring-2 focus:ring-[#D6DEE5]"
                                            >{{ old('tanggapan_kaprodi', $existingPenjelasan) }}</textarea>
                                            @error('tanggapan_kaprodi')
                                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                            <p class="mt-1 text-right text-xs text-slate-400"><span id="penjelasan-count">0</span>/5000 karakter</p>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit" id="penjelasan-submit-btn"
                                                class="inline-flex items-center gap-2 rounded-xl bg-[#183A5F] px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-additional cursor-pointer disabled:cursor-not-allowed disabled:opacity-60">
                                                Simpan klarifikasi
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $existingPenjelasan }}</p>
                                @endif
                            </div>
                        </details>
                    @endif
                </div>

                <aside class="space-y-3 @min-[690px]:sticky @min-[690px]:top-4">
                    <form id="assessment-form" method="POST" action="{{ route('reviewer.assessment-save', ['projectId' => $projectId, 'indicatorId' => $indicator['id']]) }}"
                        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        @csrf
                        <div class="border-b border-slate-100 px-4 py-3">
                            <h3 class="text-sm font-extrabold text-primary">Panel penilaian</h3>
                        </div>

                        <fieldset class="space-y-1.5 p-3">
                            <legend class="sr-only">Pilih skor indikator</legend>
                            @php
                                $apiRubriks = $indicator['rubriks'] ?? [];
                                $rubricOptions = [];
                                if (!empty($apiRubriks)) {
                                    foreach ($apiRubriks as $r) {
                                        $s = (int) ($r['skor'] ?? 0);
                                        $title = match ($s) {
                                            4 => 'Sangat baik',
                                            3 => 'Baik',
                                            2 => 'Cukup',
                                            1 => 'Kurang',
                                            default => 'Tidak memenuhi',
                                        };
                                        $rubricOptions[$s] = [
                                            'id' => $r['id'] ?? null,
                                            'title' => $title,
                                            'description' => trim($r['deskripsi_rubrik'] ?? ''),
                                        ];
                                    }
                                    krsort($rubricOptions);
                                } else {
                                    $rubricOptions = [
                                        4 => ['id' => null, 'title' => 'Sangat baik'],
                                        3 => ['id' => null, 'title' => 'Baik'],
                                        2 => ['id' => null, 'title' => 'Cukup'],
                                        1 => ['id' => null, 'title' => 'Kurang'],
                                        0 => ['id' => null, 'title' => 'Tidak memenuhi'],
                                    ];
                                }
                                $rubricDetails = array_filter($rubricOptions, fn (array $rubric): bool => filled($rubric['description'] ?? null)
                                    && ! in_array($rubric['description'], [$parameter, $syaratUnggul, $rubric['title']], true));
                            @endphp
                            @foreach ($rubricOptions as $score => $rubric)
                                <label data-score-option="{{ $score }}"
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-1.5 transition {{ $selectedScore === $score ? 'border-additional bg-blue-50 ring-1 ring-inset ring-additional' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[10px] font-extrabold text-slate-700">{{ $score }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-bold text-slate-800">{{ $rubric['title'] }}</span>
                                    </span>
                                    <input class="h-4 w-4 shrink-0 accent-[#01568D]" type="radio" name="score" value="{{ $score }}" required @checked($selectedScore === $score)>
                                    @if (!empty($rubric['id']))
                                        <input type="hidden" name="rubrik_ids[{{ $score }}]" value="{{ $rubric['id'] }}">
                                    @endif
                                </label>
                            @endforeach
                        </fieldset>

                        <div class="px-3 pb-3">
                            <label for="kaprodi-notes" class="mb-1.5 block text-sm font-bold text-slate-800">Alasan skor / catatan penilaian <span class="text-xs font-normal text-slate-500">(opsional)</span></label>
                            <textarea id="kaprodi-notes" name="notes" rows="2" maxlength="1000" placeholder="Contoh: aspek X belum didukung bukti yang memadai..."
                                class="w-full resize-y rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm leading-relaxed text-slate-700 placeholder:text-slate-400 focus:border-additional focus:ring-2 focus:ring-blue-100">{{ old('notes', $savedAssessment['notes'] ?? '') }}</textarea>
                            @error('score')
                                <p class="mt-1 text-[9px] text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('notes')
                                <p class="mt-1 text-[9px] text-rose-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-right text-[8px] text-slate-400"><span id="notes-count">0</span>/1000 karakter</p>
                        </div>

                        @if ($rubricDetails !== [])
                            <details class="mx-3 rounded-lg border border-slate-200 bg-slate-50">
                                <summary class="cursor-pointer px-3 py-2 text-xs font-semibold text-primary">Rincian rubrik</summary>
                                <ul class="space-y-1.5 px-3 pb-2 text-xs text-slate-700">
                                    @foreach ($rubricDetails as $score => $rubric)
                                        <li class="break-words"><strong>Skor {{ $score }}</strong> · {{ $rubric['description'] }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        <div class="space-y-2 p-3">
                            <div id="assessment-score-preview" role="status"
                                data-weight="{{ is_numeric($apiWeight) ? $apiWeight : '' }}"
                                data-saved-score="{{ $apiScore }}"
                                data-saved-weighted-score="{{ is_numeric($apiWeightedScore) ? $apiWeightedScore : '' }}"
                                class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                <span>Skor <strong id="assessment-preview-score">{{ $selectedScore ?? '—' }}</strong></span>
                                <span>Bobot <strong>{{ is_numeric($apiWeight) ? (float) $apiWeight : '—' }}</strong></span>
                                <span>Terbobot <strong id="assessment-preview-weighted">{{ is_numeric($apiWeightedScore) && $selectedScore === (int) $apiScore ? number_format((float) $apiWeightedScore, 2, '.', '') : '—' }}</strong></span>
                                <span id="assessment-preview-unsaved" class="hidden font-semibold text-amber-800">Belum disimpan</span>
                            </div>
                            <button type="submit" name="save_assessment" value="1"
                                class="w-full rounded-lg bg-additional px-3 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-primary focus:outline-none focus:ring-2 focus:ring-additional focus:ring-offset-2">
                                {{ $indicatorIndex < $totalIndicators - 1 ? 'Simpan penilaian & lanjut' : 'Simpan penilaian' }}
                            </button>
                        </div>
                    </form>

                </aside>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                <p class="text-lg font-semibold text-slate-700">Belum ada indikator untuk project ini</p>
                <p class="mt-1 text-base text-slate-500">Daftar indikator diambil dari endpoint project_id. Tambahkan indikator pada instrumen project lalu muat ulang halaman.</p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <button type="button" class="reviewer-indicator-retry inline-flex rounded-lg border border-slate-200 px-4 py-2 text-base font-bold text-slate-600 hover:bg-slate-50">Coba muat ulang</button>
                    <a href="{{ route('reviewer.assessments') }}" class="inline-flex rounded-lg bg-additional px-4 py-2 text-base font-bold text-white">Kembali ke daftar penilaian</a>
                </div>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const loading = document.getElementById('reviewer-indicator-loading');
            document.querySelectorAll('.reviewer-indicator-retry').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (loading) loading.classList.remove('hidden');
                    button.disabled = true;
                    window.location.reload();
                });
            });
        })();
    </script>

    @if ($indicator)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const indicatorPicker = document.getElementById('assessment-indicator-picker');
                const indicatorTrigger = indicatorPicker.querySelector('summary');
                const scoreInputs = document.querySelectorAll('input[name="score"]');
                const scorePreview = document.getElementById('assessment-score-preview');
                const previewScore = document.getElementById('assessment-preview-score');
                const previewWeighted = document.getElementById('assessment-preview-weighted');
                const previewUnsaved = document.getElementById('assessment-preview-unsaved');
                const weight = scorePreview.dataset.weight === '' ? null : Number(scorePreview.dataset.weight);
                const savedScore = scorePreview.dataset.savedScore === '' ? null : Number(scorePreview.dataset.savedScore);
                const savedWeighted = scorePreview.dataset.savedWeightedScore === '' ? null : Number(scorePreview.dataset.savedWeightedScore);
                const weightedFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: false });
                const notes = document.getElementById('kaprodi-notes');
                const notesCount = document.getElementById('notes-count');
                const penjelasan = document.getElementById('penjelasan-prodi');
                const penjelasanCount = document.getElementById('penjelasan-count');
                const penjelasanForm = document.getElementById('penjelasan-prodi-form');
                const penjelasanSubmitBtn = document.getElementById('penjelasan-submit-btn');

                document.addEventListener('click', function (event) {
                    if (indicatorPicker.open && !indicatorPicker.contains(event.target)) {
                        indicatorPicker.open = false;
                    }
                }, true);

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && indicatorPicker.open && !event.defaultPrevented) {
                        event.preventDefault();
                        indicatorPicker.open = false;
                        indicatorTrigger.focus();
                    }
                });

                function syncSelectedScore() {
                    const selected = document.querySelector('input[name="score"]:checked');
                    const score = selected ? Number(selected.value) : null;
                    const isDraft = score !== null && score !== savedScore;
                    // Samakan rumus pratinjau dengan perhitungan API akreditasi.
                    let weighted = score === null || weight === null ? null : weight * (score / 4);
                    if (score !== null && score === savedScore && savedWeighted !== null) weighted = savedWeighted;
                    previewScore.textContent = score ?? '—';
                    previewWeighted.textContent = weighted === null ? '—' : weightedFormat.format(weighted);
                    previewUnsaved.classList.toggle('hidden', !isDraft);

                    document.querySelectorAll('[data-score-option]').forEach(function (option) {
                        const isSelected = score !== null && Number(option.dataset.scoreOption) === score;

                        option.classList.toggle('border-additional', isSelected);
                        option.classList.toggle('bg-blue-50', isSelected);
                        option.classList.toggle('ring-1', isSelected);
                        option.classList.toggle('ring-inset', isSelected);
                        option.classList.toggle('ring-additional', isSelected);
                        option.classList.toggle('border-slate-200', !isSelected);
                    });
                }

                scoreInputs.forEach(function (input) {
                    input.addEventListener('change', syncSelectedScore);
                });

                if (notes && notesCount) {
                    notes.addEventListener('input', function () {
                        notesCount.textContent = String(notes.value.length);
                    });
                    notesCount.textContent = String(notes.value.length);
                }

                if (penjelasan && penjelasanCount) {
                    penjelasan.addEventListener('input', function () {
                        penjelasanCount.textContent = String(penjelasan.value.length);
                    });
                    penjelasanCount.textContent = String(penjelasan.value.length);
                }

                if (penjelasanForm && penjelasanSubmitBtn) {
                    penjelasanForm.addEventListener('submit', function () {
                        penjelasanSubmitBtn.disabled = true;
                        penjelasanSubmitBtn.textContent = 'Menyimpan...';
                    });
                }

                syncSelectedScore();
            });
        </script>
    @endif
@endsection
