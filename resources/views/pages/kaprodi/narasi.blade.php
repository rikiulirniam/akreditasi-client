@extends('layouts.app')

@section('title', 'Pengaturan Narasi')

@section('content')
<div class="space-y-6 pb-10">
    <x-toast />

    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    <section class="rounded-2xl border border-primary/20 bg-gradient-to-br from-primary via-additional to-sky-700 p-5 text-white shadow-sm" aria-label="Pengaturan narasi project">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-xl font-extrabold">{{ $namaProject }}</h2>
                <p class="mt-1 text-sm text-blue-100">{{ $namaProgramStudi !== '' ? $namaProgramStudi : 'Program studi belum tersedia dari API.' }}</p>
            </div>
            <a
                href="{{ route('kaprodi.project') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-white/25"
            >
                &larr; Daftar Project
            </a>
        </div>
        <div class="mt-4 border-t border-white/20 pt-4">
            <label for="narasi-project" class="block text-xs font-bold text-sky-200">Project Akreditasi</label>
            <select id="narasi-project" class="mt-1.5 w-full rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm text-white focus:border-white focus:outline-none focus:ring-1 focus:ring-white">
                @forelse ($projects as $projectOption)
                    @php
                        $optionLabel = trim(($projectOption['nama_project'] ?? 'Project Akreditasi').' — '.($projectOption['id'] ?? '-'));
                    @endphp
                    <option value="{{ $projectOption['id'] }}" @selected((string) ($projectOption['id'] ?? '') === (string) $projectId) class="text-slate-800">{{ $optionLabel }}</option>
                @empty
                    <option value="" class="text-slate-800">Belum ada project dari API</option>
                @endforelse
            </select>
            <p class="mt-2 text-[11px] text-blue-100">Memilih project memuat ulang halaman ini dengan daftar butir milik project tersebut.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5" aria-label="Konteks dinamis narasi">
        <div>
            <h2 class="text-base font-extrabold text-primary">Konteks Dinamis dari API</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Field seperti <code class="rounded bg-slate-100 px-1">{nama_subkriteria}</code> dan
                <code class="rounded bg-slate-100 px-1">{nama_program_studi}</code> berasal dari daftar indikator project dan profil project.
                Kalimat otomatis tetap dibekukan dari API dan tidak disusun ulang di frontend.
            </p>
        </div>
        <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3">
            <div><dt class="text-xs text-slate-400">nama_subkriteria</dt><dd id="narasi-context-subkriteria" class="mt-0.5 text-sm font-bold text-slate-700">-</dd></div>
            <div><dt class="text-xs text-slate-400">nama_program_studi</dt><dd class="mt-0.5 text-sm font-bold text-slate-700">{{ $namaProgramStudi !== '' ? $namaProgramStudi : 'Belum tersedia dari API.' }}</dd></div>
            <div><dt class="text-xs text-slate-400">nama_kriteria</dt><dd id="narasi-context-kriteria" class="mt-0.5 text-sm font-bold text-slate-700">-</dd></div>
        </dl>
    </section>

    <script type="application/json" id="narasi-perhitungan-data">@json($narrativePerhitungan)</script>

    <section class="rounded-2xl border border-slate-200 bg-white p-5" aria-labelledby="narrative-calculation-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="narrative-calculation-title" class="text-base font-extrabold text-primary">Perhitungan per Indikator</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Aturan berasal dari API dan berbeda menurut butir, elemen, serta deskripsi indikator. Frontend tidak menyusun rumus generik.
                </p>
            </div>
            <span id="narrative-calculation-status" class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">Pilih indikator</span>
        </div>
        <p id="narrative-calculation-empty" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
            Perhitungan belum tersedia dari API untuk indikator ini.
        </p>
        <dl id="narrative-calculation-detail" class="mt-4 hidden grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2"></dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="narrative-template-title">
        <h2 id="narrative-template-title" class="text-lg font-extrabold text-primary">Narasi per Indikator</h2>
        <p class="mt-1 text-sm text-slate-600">Pilih indikator, lalu lengkapi narasi PIC dan tautan bukti.</p>

        @if ($narrativeIndicators === [])
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                {{ $narrativeIndicatorsError }}
            </p>
        @else
            <div class="@container mt-5 space-y-4">
                <div>
                    <label for="narrative-indicator" class="mb-1.5 block text-sm font-bold text-slate-700">Indikator</label>
                    <select id="narrative-indicator" class="block w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" title="Pilih indikator atau butir untuk mengisi narasi PIC">
                        @foreach ($narrativeIndicators as $indicator)
                            @php
                                $code = trim($indicator['kode']);
                                $name = trim($indicator['nama']);
                                $label = $code === '' || $name === $code || preg_match('/^'.preg_quote($code, '/').'\s*[-–—]/u', $name)
                                    ? $name
                                    : ($name === '' ? $code : $code.' — '.$name);
                            @endphp
                            <option
                                value="{{ $indicator['id'] }}"
                                data-nama-subkriteria="{{ $indicator['nama_subkriteria'] }}"
                                data-nama-kriteria="{{ $indicator['nama_kriteria'] }}"
                                title="{{ $label }}"
                            >{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="narrative-status" class="hidden rounded-lg border px-3 py-2 text-sm" role="status" aria-live="polite"></div>
                <button type="button" id="narrative-retry" class="hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-primary hover:bg-slate-50">Muat ulang narasi</button>

                <div class="grid items-start gap-5 @min-[850px]:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div class="min-w-0 space-y-4">
                        <div class="space-y-2">
                            <label for="narrative-text" class="block text-sm font-bold text-slate-700">Narasi PIC</label>
                            <textarea id="narrative-text" rows="5" disabled class="block w-full resize-y rounded-xl border border-slate-200 bg-white px-3 disabled:bg-slate-100 py-3 text-sm leading-relaxed text-slate-700 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" placeholder="Jelaskan kondisi prodi dan bukti yang mendukung indikator ini."></textarea>
                        </div>
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-bold text-slate-700">Tautan bukti PIC</p>
                                <button type="button" id="narrative-evidence-add" disabled class="rounded-lg border border-sky-200 px-2.5 py-1 text-[11px] font-bold text-sky-700 hover:bg-sky-50">+ Tambah tautan</button>
                            </div>
                            <div id="narrative-evidence-list" class="mt-1 space-y-2"></div>
                        </div>

                        <details class="text-sm">
                            <summary class="cursor-pointer font-semibold text-primary">Catatan revisi <span class="font-normal text-slate-500">(opsional)</span></summary>
                            <label for="narrative-revisi" class="sr-only">Catatan revisi</label>
                            <input type="text" id="narrative-revisi" disabled class="mt-2 block w-full rounded-lg border border-slate-200 bg-white px-3 disabled:bg-slate-100 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" placeholder="Ringkas perubahan yang dilakukan.">
                        </details>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                            <p id="narrative-hint" class="text-xs text-slate-500" aria-live="polite">Pilih indikator untuk memuat narasi.</p>
                            <div class="flex items-center gap-2">
                                <button type="button" id="narrative-cancel" disabled class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                                <button type="button" id="narrative-save" disabled class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60">Simpan Narasi PIC</button>
                            </div>
                        </div>
                    </div>
                    <div class="min-w-0 space-y-3">
                        <details class="rounded-xl border border-slate-200 bg-slate-50">
                            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-primary">Panduan indikator</summary>
                            <div class="border-t border-slate-200 p-4">
                                <div class="grid gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-700">Aspek yang perlu dipenuhi</p>
                                        <ol id="narrative-aspects" class="mt-2 space-y-1.5 text-xs text-slate-600"></ol>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-700">Syarat Unggul</p>
                                        <p id="narrative-unggul" class="mt-2 text-xs leading-relaxed text-slate-600">-</p>
                                    </div>
                                </div>
                            </div>
                        </details>
                        <details class="rounded-xl border border-slate-200 bg-slate-50">
                            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-primary">Kalimat dan bukti otomatis</summary>
                            <div class="space-y-4 border-t border-slate-200 p-4">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label for="narrative-auto" class="text-xs font-extrabold text-slate-700">Kalimat otomatis (baca saja)</label>
                                        <span id="narrative-auto-status" class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">-</span>
                                    </div>
                                    <textarea id="narrative-auto" rows="3" readonly class="mt-2 block w-full resize-y rounded-lg border border-slate-200 bg-slate-100 px-3 py-2.5 text-sm leading-relaxed text-slate-600"></textarea>
                                    <p id="narrative-auto-empty" class="mt-1 hidden text-[10px] leading-relaxed text-amber-700">Kalimat otomatis belum tersedia untuk indikator ini.</p>
                                </div>
                                <div class="border-t border-slate-200 pt-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="text-sm font-semibold text-slate-700">Bukti yang tercatat</h3>
                                        @if ($canManageAutoEvidence)
                                            <button type="button" id="narrative-refresh" disabled class="shrink-0 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] font-bold text-sky-800 hover:bg-sky-100 disabled:cursor-not-allowed disabled:opacity-60">
                                                Segarkan bukti otomatis
                                            </button>
                                        @endif
                                    </div>
                                    <div id="narrative-auto-evidence" class="mt-2 flex flex-wrap gap-2 text-sm text-slate-600">Belum dimuat.</div>
                                </div>
                                <details id="narasi-auto-template-panel" class="border-t border-slate-200 pt-3">
                                    <summary class="cursor-pointer text-sm font-semibold text-primary">
                                        Rincian template
                                        <span id="narasi-auto-template-status" class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">Memuat…</span>
                                    </summary>
                                    <p id="narasi-auto-template-empty" class="mt-2 hidden rounded-lg border border-amber-200 bg-white px-3 py-2 text-[11px] leading-relaxed text-amber-800"></p>
                                    <div id="narasi-auto-template-detail" class="mt-2 hidden space-y-2"></div>
                                </details>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
        @endif
    </section>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const narasiProjectId = @json($projectId !== null ? (string) $projectId : null);
        const projectSelect = document.getElementById('narasi-project');
        if (projectSelect) {
            projectSelect.addEventListener('change', () => {
                if (!projectSelect.value) return;
                const url = new URL(window.location.href);
                url.searchParams.set('project_id', projectSelect.value);
                window.location.assign(url.toString());
            });
        }

        const narrativeSelect = document.getElementById('narrative-indicator');
        const contextSubkriteria = document.getElementById('narasi-context-subkriteria');
        const contextKriteria = document.getElementById('narasi-context-kriteria');
        const narrativeAuto = document.getElementById('narrative-auto');
        const narrativeAutoStatus = document.getElementById('narrative-auto-status');
        const narrativeAutoEmpty = document.getElementById('narrative-auto-empty');
        const narrativeAspects = document.getElementById('narrative-aspects');
        const narrativeUnggul = document.getElementById('narrative-unggul');
        const narrativeEvidence = document.getElementById('narrative-auto-evidence');
        const evidenceOpenRoute = @json(route('evidence.open'));
        const internalApiPrefixes = @json(\App\Support\EvidenceUrl::internalPrefixes());
        function resolveEvidenceUrl(rawUrl) {
            if (typeof rawUrl !== 'string' || rawUrl.trim() === '') return '';
            const trimmed = rawUrl.trim();
            try {
                const parsed = new URL(trimmed);
                const host = parsed.hostname.toLowerCase();
                const isInternalHost = host === 'tridharma.fayra.my.id' || host === 'akreditasi.fayra.my.id';
                const matchesPrefix = internalApiPrefixes.some((prefix) => trimmed.toLowerCase().startsWith(prefix.toLowerCase()));
                if (isInternalHost || matchesPrefix) {
                    return `${evidenceOpenRoute}?url=${encodeURIComponent(trimmed)}`;
                }
            } catch (e) {
                return trimmed;
            }
            return trimmed;
        }
        const narrativeText = document.getElementById('narrative-text');
        const narrativeEvidenceList = document.getElementById('narrative-evidence-list');
        const narrativeEvidenceAdd = document.getElementById('narrative-evidence-add');
        const narrativeRevisi = document.getElementById('narrative-revisi');
        const narrativeStatus = document.getElementById('narrative-status');
        const narrativeRetry = document.getElementById('narrative-retry');
        const narrativeHint = document.getElementById('narrative-hint');
        const narrativeSave = document.getElementById('narrative-save');
        const narrativeCancel = document.getElementById('narrative-cancel');
        const narrativeRefresh = document.getElementById('narrative-refresh');
        const narasiAutoTemplateStatus = document.getElementById('narasi-auto-template-status');
        const narasiAutoTemplateEmpty = document.getElementById('narasi-auto-template-empty');
        const narasiAutoTemplateDetail = document.getElementById('narasi-auto-template-detail');
        const calculationStatus = document.getElementById('narrative-calculation-status');
        const calculationEmpty = document.getElementById('narrative-calculation-empty');
        const calculationDetail = document.getElementById('narrative-calculation-detail');
        const perhitunganMap = (() => {
            const node = document.getElementById('narasi-perhitungan-data');
            if (!node) return {};
            try {
                const parsed = JSON.parse(node.textContent || '{}');
                return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
            } catch (error) {
                return {};
            }
        })();
        const apiBase = `{{ url('/akreditasi/projects') }}`;
        let narrativeSnapshot = null;
        let narrativeDirty = false;
        let narrativeIndicatorId = '';
        let narrativeBusy = false;
        let canEditNarasi = false;
        let canEditLink = false;

        function setNarrativeBusy(busy) {
            narrativeBusy = busy;
            const ready = !busy && narrativeSnapshot !== null && narrativeIndicatorId === narrativeSelect.value;
            const editable = canEditNarasi || canEditLink;
            narrativeSelect.disabled = busy;
            narrativeText.disabled = !ready || !canEditNarasi;
            narrativeEvidenceList.querySelectorAll('input, button').forEach((control) => {
                control.disabled = !ready || !canEditLink;
            });
            narrativeEvidenceAdd.disabled = !ready || !canEditLink;
            narrativeRevisi.disabled = !ready || !editable;
            narrativeCancel.disabled = !ready || !editable;
            narrativeSave.disabled = !ready || !editable;
            if (narrativeRefresh) narrativeRefresh.disabled = !ready;
        }

        function showNarrativeStatus(message, ok = true) {
            if (!narrativeStatus) return;
            if (!message) {
                narrativeStatus.classList.add('hidden');
                narrativeStatus.textContent = '';
                return;
            }
            narrativeStatus.classList.remove('hidden');
            narrativeStatus.classList.toggle('border-rose-200', !ok);
            narrativeStatus.classList.toggle('bg-rose-50', !ok);
            narrativeStatus.classList.toggle('text-rose-800', !ok);
            narrativeStatus.classList.toggle('border-emerald-200', ok);
            narrativeStatus.classList.toggle('bg-emerald-50', ok);
            narrativeStatus.classList.toggle('text-emerald-800', ok);
            narrativeStatus.textContent = message;
        }

        function markNarrativeDirty() {
            narrativeDirty = true;
            if (narrativeHint) narrativeHint.textContent = 'Perubahan narasi PIC belum disimpan.';
        }

        function updateDynamicContext() {
            const option = narrativeSelect?.selectedOptions[0];
            if (contextSubkriteria) {
                const value = option?.dataset.namaSubkriteria ?? '';
                contextSubkriteria.textContent = value !== '' ? value : 'Belum tersedia dari API.';
            }
            if (contextKriteria) {
                const value = option?.dataset.namaKriteria ?? '';
                contextKriteria.textContent = value !== '' ? value : 'Belum tersedia dari API.';
            }
            renderNarasiPerhitungan(selectedPerhitungan(null));
        }

        function narasiAspectValue(aspect, keys) {
            if (aspect === null || typeof aspect !== 'object') return null;
            for (const key of keys) {
                const value = aspect[key];
                if (value !== undefined && value !== null && value !== '') return value;
            }
            return null;
        }

        function narasiAspectText(aspect, keys) {
            const value = narasiAspectValue(aspect, keys);
            return value === null ? '' : narasiTemplateText(value).trim();
        }

        function narasiAspectStatus(aspect) {
            const raw = narasiAspectText(aspect, ['status', 'status_aspek']);
            const terpenuhi = narasiAspectValue(aspect, ['terpenuhi', 'aspek_terpenuhi']);
            const labels = {
                terpenuhi: 'Terpenuhi',
                penuh: 'Terpenuhi',
                available: 'Tersedia',
                tersedia: 'Tersedia',
                sebagian: 'Sebagian terpenuhi',
                sebagian_terpenuhi: 'Sebagian terpenuhi',
                belum_terpenuhi: 'Belum terpenuhi',
                tidak_terpenuhi: 'Belum terpenuhi',
                tidak_tersedia: 'Tidak tersedia',
                belum_tersedia: 'Tidak tersedia',
                simulasi: 'Simulasi',
            };
            if (raw !== '') {
                return labels[raw.toLowerCase().replace(/\s+/g, '_')] ?? raw;
            }
            if (terpenuhi === true) return 'Terpenuhi';
            if (terpenuhi === false) return 'Belum terpenuhi';
            return '';
        }

        function narasiAspectStatusTone(status) {
            const value = status.toLowerCase();
            if (value === 'terpenuhi' || value === 'tersedia') return 'bg-emerald-50 text-emerald-700';
            if (value === 'sebagian terpenuhi' || value === 'simulasi') return 'bg-amber-50 text-amber-700';
            if (value === 'belum terpenuhi' || value === 'tidak tersedia') return 'bg-rose-50 text-rose-700';
            return 'bg-slate-100 text-slate-600';
        }

        function renderAspects(aspects) {
            if (!narrativeAspects) return;
            narrativeAspects.replaceChildren();
            const list = Array.isArray(aspects) ? aspects : [];
            if (list.length === 0) {
                narrativeAspects.appendChild(narasiTemplateElement(
                    'li',
                    'text-xs leading-relaxed text-slate-400',
                    'Belum ada aspek yang dikirim API untuk butir ini.'
                ));
                return;
            }

            list.forEach((aspect, index) => {
                const isObject = aspect !== null && typeof aspect === 'object';
                const nomorTeks = narasiTemplateText(isObject
                    ? (aspect.nomor ?? aspect.nomor_aspek ?? index + 1)
                    : index + 1).trim();
                const nomor = nomorTeks !== '' ? nomorTeks : String(index + 1);
                const rawTeks = isObject
                    ? (aspect.teks ?? aspect.teks_aspek ?? aspect.nama_aspek ?? aspect.nama ?? aspect.deskripsi ?? aspect.aspek)
                    : aspect;
                const teks = narasiTemplateText(rawTeks).trim();
                const judul = narasiTemplateElement('p', 'text-xs font-bold leading-relaxed text-slate-700');
                judul.appendChild(narasiTemplateElement('span', 'mr-1.5 text-slate-500', `${nomor}.`));
                judul.appendChild(document.createTextNode(teks !== '' ? teks : `Aspek ${nomor}`));

                const baris = narasiTemplateElement('li', 'rounded-lg border border-slate-200 bg-white p-2.5');
                baris.appendChild(judul);

                const detail = narasiTemplateElement('div', 'mt-1 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500');
                const status = narasiAspectStatus(aspect);
                const skor = narasiAspectText(aspect, ['skor', 'nilai', 'skor_aspek']);
                const bobot = narasiAspectText(aspect, ['bobot', 'bobot_aspek']);
                const mode = narasiAspectText(aspect, ['mode', 'mode_pemenuhan']);
                const field = narasiAspectText(aspect, ['field_api', 'field']);
                const chips = [];
                if (status !== '') chips.push(['Status', status, narasiAspectStatusTone(status)]);
                if (skor !== '') chips.push(['Skor', skor, 'bg-slate-100 text-slate-700']);
                if (bobot !== '') chips.push(['Bobot', bobot, 'bg-slate-100 text-slate-700']);
                if (mode !== '') chips.push(['Mode', mode, 'bg-slate-100 text-slate-700']);
                if (field !== '') chips.push(['Field', field, 'bg-slate-100 text-slate-700']);

                if (chips.length === 0) {
                    detail.appendChild(narasiTemplateElement('span', '', 'Detail aspek belum dikirim API.'));
                } else {
                    chips.forEach(([label, value, tone]) => {
                        detail.appendChild(narasiTemplateElement(
                            'span',
                            `rounded-full px-2 py-0.5 font-bold ${tone}`,
                            `${label}: ${value}`
                        ));
                    });
                }
                baris.appendChild(detail);
                narrativeAspects.appendChild(baris);
            });
        }

        function narrativeEvidenceInputs() {
            if (!narrativeEvidenceList) return [];
            return Array.from(narrativeEvidenceList.querySelectorAll('input[data-narrative-evidence]'));
        }

        function narrativeEvidenceLink(item) {
            if (typeof item === 'string') return item.trim();
            if (item === null || typeof item !== 'object') return '';
            const value = item.link_evidence ?? item.url ?? item.link ?? item.file_url ?? '';
            return narasiTemplateText(value).trim();
        }

        function narrativeEvidenceLinksFrom(data) {
            const rows = [];
            const seen = new Set();
            const push = (value) => {
                const link = narasiTemplateText(value).trim();
                if (link !== '' && !seen.has(link)) {
                    seen.add(link);
                    rows.push(link);
                }
            };
            [data?.pic_evidences, data?.evidence?.pic].forEach((group) => {
                if (!Array.isArray(group)) return;
                group.forEach((item) => push(narrativeEvidenceLink(item)));
            });
            if (Array.isArray(data?.evidences)) {
                data.evidences.forEach((item) => {
                    const sumber = item && typeof item === 'object'
                        ? narasiTemplateText(item.sumber ?? item.source ?? '').toLowerCase()
                        : '';
                    if (sumber === 'pic') push(narrativeEvidenceLink(item));
                });
            }
            push(data?.link_evidence_pic);
            return rows;
        }

        function createNarrativeEvidenceRow(value = '', removable = true) {
            const row = narasiTemplateElement('div', 'flex items-center gap-2');
            const input = narasiTemplateElement(
                'input',
                'block w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm disabled:bg-slate-100 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary'
            );
            input.type = 'url';
            input.value = value;
            input.placeholder = 'https://drive.google.com/...';
            input.dataset.narrativeEvidence = 'true';
            input.disabled = !canEditLink;
            input.addEventListener('input', markNarrativeDirty);
            row.appendChild(input);

            if (removable && canEditLink) {
                const remove = narasiTemplateElement(
                    'button',
                    'shrink-0 rounded-lg border border-rose-200 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-50',
                    'Hapus'
                );
                remove.type = 'button';
                remove.addEventListener('click', () => {
                    row.remove();
                    markNarrativeDirty();
                });
                row.appendChild(remove);
            }

            return row;
        }

        function renderNarrativeEvidenceInputs(links) {
            if (!narrativeEvidenceList) return;
            narrativeEvidenceList.replaceChildren();
            const values = Array.isArray(links) && links.length > 0 ? links : [''];
            values.forEach((link, index) => {
                narrativeEvidenceList.appendChild(createNarrativeEvidenceRow(link, values.length > 1 || index > 0));
            });
            if (narrativeEvidenceAdd) narrativeEvidenceAdd.classList.toggle('hidden', !canEditLink);
        }

        function collectNarrativeEvidenceLinks() {
            const links = [];
            const invalid = [];
            narrativeEvidenceInputs().forEach((input) => {
                const value = input.value.trim();
                if (value === '') return;
                try {
                    const parsed = new URL(value);
                    if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error('Skema tidak didukung');
                    if (!links.includes(value)) links.push(value);
                } catch (error) {
                    invalid.push(value);
                }
            });
            return { links, invalid };
        }

        function renderEvidence(evidence, evidences) {
            if (!narrativeEvidence) return;
            narrativeEvidence.replaceChildren();
            const groups = [evidence?.auto, evidence?.api, evidence?.pic, evidence?.evidence, evidences];
            const items = groups.flatMap((group) => (Array.isArray(group) ? group : []));
            const seen = new Set();
            let validCount = 0;
            items.forEach((item) => {
                const url = narrativeEvidenceLink(item);
                if (url === '' || seen.has(url)) return;
                seen.add(url);
                const sumber = narasiTemplateText(
                    item && typeof item === 'object' ? (item.sumber ?? item.source ?? '') : ''
                ).toLowerCase();
                const sourceLabel = sumber.includes('pic') ? 'PIC' : (sumber.includes('api') ? 'API' : 'Buka bukti');
                const name = item && typeof item === 'object'
                    ? (item.nama_bukti ?? item.jenis ?? item.nama ?? null)
                    : null;
                const link = document.createElement('a');
                link.href = resolveEvidenceUrl(url);
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-sky-800 underline';
                link.textContent = name ? `${sourceLabel}: ${narasiTemplateText(name)}` : `${sourceLabel} ${++validCount}`;
                narrativeEvidence.appendChild(link);
            });
            if (narrativeEvidence.childElementCount === 0) {
                narrativeEvidence.textContent = 'Belum ada bukti dari API maupun bukti PIC untuk indikator ini.';
            }
        }

        function narasiTemplateElement(tag, className, text) {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text !== undefined && text !== null) element.textContent = text;
            return element;
        }

        function narasiTemplateText(value) {
            if (Array.isArray(value)) {
                return value.map(narasiTemplateText).filter((item) => item !== '').join(', ');
            }
            if (value !== null && typeof value === 'object') {
                const candidate = value.nama ?? value.nama_bukti ?? value.jenis ?? value.url
                    ?? value.link_evidence ?? value.value ?? value.kode ?? value.teks ?? value.label ?? null;
                if (candidate !== null && candidate !== undefined && candidate !== '') {
                    return narasiTemplateText(candidate);
                }
                // Objek mapping/endpoint dirender sebagai pasangan kunci: nilai, bukan JSON mentah.
                const parts = [];
                Object.keys(value).forEach((key) => {
                    const item = value[key];
                    if (item === null || item === undefined || item === '') return;
                    if (Array.isArray(item) && item.length === 0) return;
                    const text = narasiTemplateText(item);
                    if (text !== '') parts.push(`${key}: ${text}`);
                });
                return parts.join(', ');
            }
            return value === null || value === undefined ? '' : String(value);
        }

        function narasiTemplateSentence(value) {
            if (typeof value === 'string') return value.trim();
            if (Array.isArray(value)) {
                return value.map(narasiTemplateSentence).filter((item) => item !== '').join(' ').replace(/\s+/g, ' ').trim();
            }
            if (value !== null && typeof value === 'object') {
                return narasiTemplateSentence(value.teks ?? value.text ?? value.kalimat ?? value.kalimat_otomatis ?? '');
            }
            return '';
        }

        function narasiTemplateRow(label, value) {
            const text = narasiTemplateText(value).trim();
            if (text === '') return null;
            const row = narasiTemplateElement('p', 'text-[11px] leading-relaxed text-slate-600');
            row.appendChild(narasiTemplateElement('span', 'font-bold text-slate-700', `${label}: `));
            row.appendChild(document.createTextNode(text));
            return row;
        }

        function setNarasiAutoTemplateStatus(message, ok = true) {
            if (!narasiAutoTemplateStatus) return;
            const neutral = ok === null;
            narasiAutoTemplateStatus.textContent = message;
            narasiAutoTemplateStatus.classList.toggle('bg-emerald-50', ok === true);
            narasiAutoTemplateStatus.classList.toggle('text-emerald-700', ok === true);
            narasiAutoTemplateStatus.classList.toggle('bg-amber-50', ok === false);
            narasiAutoTemplateStatus.classList.toggle('text-amber-800', ok === false);
            narasiAutoTemplateStatus.classList.toggle('bg-slate-200', neutral);
            narasiAutoTemplateStatus.classList.toggle('text-slate-600', neutral);
        }

        function narasiCalculationText(value) {
            return narasiTemplateText(value);
        }

        function setCalculationStatus(label, tone = 'neutral') {
            if (!calculationStatus) return;
            calculationStatus.textContent = label;
            calculationStatus.classList.toggle('bg-slate-200', tone === 'neutral');
            calculationStatus.classList.toggle('text-slate-600', tone === 'neutral');
            calculationStatus.classList.toggle('bg-emerald-50', tone === 'auto');
            calculationStatus.classList.toggle('text-emerald-700', tone === 'auto');
            calculationStatus.classList.toggle('bg-amber-50', tone === 'manual');
            calculationStatus.classList.toggle('text-amber-800', tone === 'manual');
        }

        function selectedPerhitungan(data) {
            const candidates = [
                data?.perhitungan,
                data?.template?.indikator?.perhitungan,
                perhitunganMap[narrativeSelect?.value],
            ];
            for (const candidate of candidates) {
                if (candidate && typeof candidate === 'object' && !Array.isArray(candidate)
                    && Object.keys(candidate).length > 0) {
                    return candidate;
                }
            }

            return null;
        }

        function renderNarasiPerhitungan(data) {
            if (!calculationDetail || !calculationEmpty) return;
            calculationDetail.replaceChildren();

            if (!data) {
                calculationDetail.classList.add('hidden');
                calculationEmpty.textContent = 'Perhitungan belum tersedia dari API untuk indikator ini.';
                calculationEmpty.classList.remove('hidden');
                setCalculationStatus('Tidak tersedia', 'manual');
                return;
            }

            calculationEmpty.classList.add('hidden');
            const mode = narasiCalculationText(data.mode).trim();
            const labelMode = mode === 'auto' ? 'Otomatis' : (mode === 'manual' ? 'Manual' : mode);
            setCalculationStatus(labelMode !== '' ? labelMode : 'Tersedia', mode === 'manual' ? 'manual' : 'auto');

            const booleanText = (value) => (typeof value === 'boolean' ? (value ? 'Ya' : 'Tidak') : '');
            const rows = [
                ['Mode', labelMode],
                ['Kategori', narasiCalculationText(data.kategori)],
                ['Status', narasiCalculationText(data.status)],
                ['Kode rule', narasiCalculationText(data.kode_rule)],
                ['Rule', narasiCalculationText(data.rule)],
                ['Formula', narasiCalculationText(data.formula)],
                ['Sumber data', narasiCalculationText(data.sumber_data)],
                ['Field input', narasiCalculationText(data.field_input)],
                ['Threshold', narasiCalculationText(data.threshold)],
                ['Alasan', narasiCalculationText(data.alasan)],
                ['Catatan', narasiCalculationText(data.catatan)],
                ['Perlu verifikasi manual', booleanText(data.butuh_verifikasi_manual)],
                ['Dapat disimulasi', booleanText(data.dapat_disimulasi)],
            ];

            rows.forEach(([label, rawValue]) => {
                const value = narasiCalculationText(rawValue).trim();
                const wrapper = document.createElement('div');
                wrapper.className = 'rounded-xl border border-slate-100 bg-slate-50/60 p-3';
                const dt = document.createElement('dt');
                dt.className = 'text-[11px] font-bold uppercase tracking-wide text-slate-400';
                dt.textContent = label;
                const dd = document.createElement('dd');
                dd.className = value === ''
                    ? 'mt-1 text-xs italic text-amber-700'
                    : 'mt-1 whitespace-pre-wrap text-xs leading-relaxed text-slate-700';
                dd.textContent = value === '' ? 'Belum tersedia dari API.' : value;
                wrapper.appendChild(dt);
                wrapper.appendChild(dd);
                calculationDetail.appendChild(wrapper);
            });
            calculationDetail.classList.remove('hidden');
        }

        function renderNarasiAutoTemplate(data) {
            if (!narasiAutoTemplateDetail) return;
            const template = data && typeof data.template === 'object' && data.template !== null ? data.template : null;
            const fallback = data?.template_fallback === true || data?.fallback === true || template === null;
            setNarasiAutoTemplateStatus(fallback ? 'Fallback' : 'Otomatis', !fallback);
            narasiAutoTemplateDetail.replaceChildren();

            if (narasiAutoTemplateEmpty) {
                const alasan = narasiTemplateText(data?.alasan_fallback).trim();
                const message = template === null
                    ? (alasan || 'Template narasi untuk indikator ini belum tersedia dari API. Narasi PIC dapat diisi manual.')
                    : (fallback ? alasan : '');
                narasiAutoTemplateEmpty.textContent = message;
                narasiAutoTemplateEmpty.classList.toggle('hidden', message === '');
            }

            if (template === null) {
                narasiAutoTemplateDetail.classList.add('hidden');
                return;
            }

            const activeStatus = template.is_active === true ? 'Aktif' : (template.is_active === false ? 'Nonaktif' : null);
            const autoSentence = narasiTemplateSentence(data?.kalimat_otomatis);
            const rows = [
                narasiTemplateRow('Nama template', template.nama_template),
                narasiTemplateRow('Butir', template.kode_butir ?? template.kode_indikator),
                narasiTemplateRow('Kategori data', template.kategori_data),
                narasiTemplateRow('Teks tersedia', template.template_tersedia),
                narasiTemplateRow('Teks tidak tersedia', template.template_tidak_tersedia),
                narasiTemplateRow(
                    'Template kalimat otomatis',
                    autoSentence !== '' ? autoSentence : template.template_kalimat_otomatis
                ),
                narasiTemplateRow('Sumber data', template.sumber_data),
                narasiTemplateRow('Field mapping', template.field_mapping),
                narasiTemplateRow('Aspek mapping', template.aspek_mapping),
                narasiTemplateRow('Endpoint', template.endpoint),
                narasiTemplateRow('Prioritas', template.prioritas),
                narasiTemplateRow('Status', activeStatus),
            ].filter((row) => row !== null);

            if (rows.length === 0) {
                rows.push(narasiTemplateElement('p', 'text-[11px] text-slate-400', 'Template diterima dari API tetapi fieldnya kosong.'));
            }
            rows.forEach((row) => narasiAutoTemplateDetail.appendChild(row));
            narasiAutoTemplateDetail.classList.remove('hidden');
        }

        async function loadNarrativeTemplate() {
            updateDynamicContext();
            if (!narrativeSelect || !narrativeText || !narasiProjectId || !narrativeSelect.value) return;
            const indicatorId = narrativeSelect.value;
            narrativeIndicatorId = indicatorId;
            narrativeSnapshot = null;
            setNarrativeBusy(true);
            narrativeRetry.classList.add('hidden');
            showNarrativeStatus('Memuat template narasi...');
            setNarasiAutoTemplateStatus('Memuat...', null);
            if (narasiAutoTemplateEmpty) narasiAutoTemplateEmpty.classList.add('hidden');
            try {
                const templateUrl = `${apiBase}/${encodeURIComponent(narasiProjectId)}/indicators/${encodeURIComponent(indicatorId)}/narasi-template`;
                const response = await fetch(templateUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const body = await response.json();
                if (!response.ok || body.success === false) throw new Error(body.message || 'Template narasi tidak dapat dimuat.');
                const data = body.data && typeof body.data === 'object' ? body.data : body;
                narrativeSnapshot = data;
                renderNarasiPerhitungan(selectedPerhitungan(data));
                renderNarasiAutoTemplate(data);
                canEditNarasi = data.can_edit?.narasi_pic !== false;
                canEditLink = data.can_edit?.link_evidence_pic !== false;

                const kalimat = narasiTemplateSentence(data.kalimat_otomatis);
                narrativeAuto.value = kalimat;
                const statusKalimat = data.status_kalimat ?? (kalimat !== '' ? 'otomatis' : 'belum_dibuat');
                const statusLabels = {
                    belum_dibuat: 'Belum dibuat',
                    tidak_tersedia: 'Tidak tersedia',
                    otomatis: 'Dibekukan',
                };
                narrativeAutoStatus.textContent = statusLabels[statusKalimat] ?? statusKalimat;
                if (narrativeAutoEmpty) narrativeAutoEmpty.classList.toggle('hidden', kalimat !== '');
                renderAspects(data.aspek ?? data.kelengkapan_aspek ?? []);
                narrativeUnggul.textContent = data.syarat_unggul ?? 'Belum tersedia dari API.';
                renderEvidence(data.evidence ?? {}, data.evidences ?? []);

                narrativeText.value = data.narasi_pic ?? '';
                renderNarrativeEvidenceInputs(narrativeEvidenceLinksFrom(data));
                narrativeRevisi.value = '';
                narrativeDirty = false;
                if (!canEditNarasi && !canEditLink) {
                    narrativeHint.textContent = 'Narasi dan tautan bukti tersedia dalam mode baca saja.';
                } else if (!canEditNarasi) {
                    narrativeHint.textContent = 'Anda dapat memperbarui tautan bukti PIC.';
                } else if (narrativeText.value.trim() === '' && data.narasi_lengkap) {
                    narrativeHint.textContent = 'Narasi lengkap tersedia dari API, tetapi narasi PIC belum tersimpan.';
                } else if (narrativeText.value.trim() === '') {
                    narrativeHint.textContent = 'Belum ada narasi PIC tersimpan. Tulis narasi PIC lalu klik Simpan Narasi PIC.';
                } else {
                    narrativeHint.textContent = `${narrativeText.value.length} karakter · Narasi PIC tersimpan dari API.`;
                }
                showNarrativeStatus(data.is_simulation
                    ? 'Data berstatus simulasi (is_simulation=true). Angka ini bukan data resmi.'
                    : '', !data.is_simulation);
                return true;
            } catch (error) {
                narrativeSnapshot = null;
                canEditNarasi = false;
                canEditLink = false;
                narrativeAuto.value = '';
                narrativeAutoStatus.textContent = '-';
                narrativeText.value = '';
                narrativeRevisi.value = '';
                narrativeHint.textContent = 'Muat ulang narasi untuk melanjutkan pengisian.';
                renderAspects([]);
                narrativeUnggul.textContent = '-';
                renderNarrativeEvidenceInputs([]);
                renderEvidence({}, []);
                if (narrativeAutoEmpty) narrativeAutoEmpty.classList.add('hidden');
                setNarasiAutoTemplateStatus('Gagal', false);
                if (narasiAutoTemplateEmpty) {
                    narasiAutoTemplateEmpty.textContent = error.message || 'Template narasi tidak dapat dimuat dari API.';
                    narasiAutoTemplateEmpty.classList.remove('hidden');
                }
                if (narasiAutoTemplateDetail) {
                    narasiAutoTemplateDetail.replaceChildren();
                    narasiAutoTemplateDetail.classList.add('hidden');
                }
                renderNarasiPerhitungan(selectedPerhitungan(null));
                showNarrativeStatus(error.message || 'Template narasi tidak dapat dimuat.', false);
                narrativeRetry.classList.remove('hidden');
                return false;
            } finally {
                setNarrativeBusy(false);
            }
        }

        if (narrativeSelect) {
            renderNarrativeEvidenceInputs([]);
            narrativeSelect.addEventListener('change', () => {
                if (narrativeBusy || (narrativeDirty && !window.confirm('Pindah indikator dan buang perubahan yang belum disimpan?'))) {
                    narrativeSelect.value = narrativeIndicatorId;
                    return;
                }
                narrativeDirty = false;
                loadNarrativeTemplate();
            });
            narrativeRetry.addEventListener('click', () => {
                if (!narrativeBusy) loadNarrativeTemplate();
            });
            narrativeText.addEventListener('input', markNarrativeDirty);
            narrativeRevisi.addEventListener('input', markNarrativeDirty);
            if (narrativeEvidenceAdd) {
                narrativeEvidenceAdd.addEventListener('click', () => {
                    if (!canEditLink || !narrativeEvidenceList) return;
                    narrativeEvidenceList.appendChild(createNarrativeEvidenceRow('', true));
                    markNarrativeDirty();
                });
            }
            narrativeCancel.addEventListener('click', () => {
                if (!narrativeSnapshot) return;
                if (narrativeDirty && !window.confirm('Batalkan perubahan narasi yang belum disimpan?')) return;
                narrativeText.value = narrativeSnapshot.narasi_pic ?? '';
                renderNarrativeEvidenceInputs(narrativeEvidenceLinksFrom(narrativeSnapshot));
                narrativeRevisi.value = '';
                narrativeDirty = false;
                narrativeHint.textContent = 'Perubahan dibatalkan.';
            });
            narrativeSave.addEventListener('click', async () => {
                if (narrativeSave.disabled) return;
                const payload = {};
                if (canEditNarasi) payload.narasi_pic = narrativeText.value;
                if (canEditLink) {
                    const collected = collectNarrativeEvidenceLinks();
                    if (collected.invalid.length > 0) {
                        showNarrativeStatus(`Tautan bukti tidak valid: ${collected.invalid.join(', ')}`, false);
                        return;
                    }
                    payload.link_evidence = collected.links[0] ?? '';
                    payload.evidences = collected.links;
                }
                setNarrativeBusy(true);
                showNarrativeStatus('Menyimpan narasi PIC...');
                if (narrativeRevisi.value.trim() !== '') payload.catatan_revisi = narrativeRevisi.value.trim();
                try {
                    const saveUrl = `${apiBase}/${encodeURIComponent(narasiProjectId)}/indicators/${encodeURIComponent(narrativeSelect.value)}/narasi`;
                    const response = await fetch(saveUrl, {
                        method: 'PUT',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify(payload),
                    });
                    const body = await response.json();
                    if (!response.ok || body.success === false) throw new Error(body.message || 'Narasi PIC gagal disimpan.');
                    narrativeDirty = false;
                    if (await loadNarrativeTemplate()) {
                        narrativeHint.textContent = body.message || 'Narasi PIC berhasil disimpan.';
                    } else {
                        narrativeHint.textContent = 'Narasi PIC tersimpan. Muat ulang untuk melihat hasilnya.';
                    }
                } catch (error) {
                    showNarrativeStatus(error.message || 'Narasi PIC gagal disimpan.', false);
                } finally {
                    setNarrativeBusy(false);
                }
            });
            if (narrativeRefresh) {
                narrativeRefresh.addEventListener('click', async () => {
                    if (narrativeRefresh.disabled) return;
                    if (narrativeDirty && !window.confirm('Segarkan bukti otomatis dan buang perubahan yang belum disimpan?')) return;
                    setNarrativeBusy(true);
                    showNarrativeStatus('Menyegarkan bukti otomatis...');
                    try {
                        const refreshUrl = `${apiBase}/${encodeURIComponent(narasiProjectId)}/auto-evidence/refresh`;
                        const response = await fetch(refreshUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ id_indikator: narrativeSelect.value }),
                        });
                        const body = await response.json();
                        if (!response.ok || body.success === false) throw new Error(body.message || 'Bukti otomatis gagal disegarkan.');
                        narrativeDirty = false;
                        if (await loadNarrativeTemplate()) {
                            narrativeHint.textContent = body.message || 'Bukti otomatis berhasil disegarkan.';
                        }
                    } catch (error) {
                        showNarrativeStatus(error.message || 'Bukti otomatis gagal disegarkan.', false);
                    } finally {
                        setNarrativeBusy(false);
                    }
                });
            }
            window.addEventListener('beforeunload', (event) => {
                if (!narrativeDirty) return;
                event.preventDefault();
                event.returnValue = '';
            });

            // Tautan dari detail project dapat langsung memilih indikator terkait.
            const requestedIndicator = new URLSearchParams(window.location.search).get('indikator');
            if (requestedIndicator) {
                const hasRequested = Array.from(narrativeSelect.options).some((option) => option.value === requestedIndicator);
                if (hasRequested) narrativeSelect.value = requestedIndicator;
            }

            loadNarrativeTemplate();
        } else {
            renderNarasiPerhitungan(null);
        }
    });
</script>
@endpush
@endsection
