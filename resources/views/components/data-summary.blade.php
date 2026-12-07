@props([
    'projectId' => null,
    'endpoint' => null,
])

@php
    $summaryEndpoint = $endpoint;

    if ($summaryEndpoint === null) {
        $summaryEndpoint = ($projectId !== null && (string) $projectId !== '')
            ? route('kaprodi.project.data-summary', ['project_id' => $projectId])
            : '';
    }
@endphp

<div
    data-data-summary-root
    data-endpoint="{{ $summaryEndpoint }}"
    class="rounded-2xl border border-[#EAEAEA] bg-white p-5 shadow-xs sm:p-6"
>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-base font-extrabold tracking-tight text-primary">Data Summary</h2>
            <p class="mt-1 text-xs text-gray-500">Ringkasan data akreditasi yang diterima dari backend.</p>
        </div>

        <div data-role="badge-wrap" class="hidden flex flex-wrap items-center gap-2">
            <span data-role="badge-available" class="hidden rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700">
                Data tersedia
            </span>
            <span data-role="badge-simulation" class="hidden rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700">
                Simulasi
            </span>
            <span data-role="badge-unavailable" class="hidden rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-700">
                Data tidak tersedia
            </span>
        </div>
    </div>

    <!-- Loading state: KPI belum ditampilkan sampai data berhasil dimuat. -->
    <div data-role="loading" class="flex flex-col items-center justify-center rounded-xl bg-gray-50 px-6 py-10 text-center" aria-live="polite">
        <svg class="mb-3 h-8 w-8 animate-spin text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <p class="text-sm font-bold text-primary">Memuat ringkasan data...</p>
    </div>

    <!-- Error state: tidak menampilkan angka 0 rekaan. -->
    <div data-role="error" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-4" role="alert">
        <p class="text-sm font-bold text-rose-900">Ringkasan data tidak tersedia</p>
        <p data-role="error-message" class="mt-1 text-xs leading-relaxed text-rose-800"></p>
    </div>

    <div data-role="empty" class="hidden rounded-xl border border-gray-200 bg-gray-50 p-4 text-center" role="status">
        <p class="text-sm font-bold text-gray-700">Data tidak tersedia</p>
        <p class="mt-1 text-xs text-gray-500">Ringkasan diterima, tetapi tidak ada angka resmi yang dapat ditampilkan.</p>
    </div>

    <!-- Pending integrations are informational, not official zero values. -->
    {{-- <div data-role="pending" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3.5" role="status">
        <p data-role="pending-message" class="text-xs font-semibold leading-relaxed text-amber-800"></p>
    </div> --}}

    <div data-role="content" class="hidden space-y-5">
        <div data-role="kpi-grid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- 1. Mahasiswa Aktif -->
            <div data-card-field="mahasiswa.total_aktif" class="rounded-2xl border border-t-4 border-emerald-200 border-t-emerald-500 bg-gradient-to-br from-emerald-50 via-white to-emerald-50/40 p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Mahasiswa Aktif</p>
                        <p data-field="mahasiswa.total_aktif" class="mt-2 text-3xl font-extrabold tracking-tight text-emerald-900 sm:text-4xl">-</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 truncate text-[10px] font-medium text-emerald-700/80">
                    Sumber: <span data-field="mahasiswa.source">-</span>
                </p>
            </div>

            <!-- 2. Total Dosen -->
            <div data-card-field="dosen.total_dosen" class="rounded-2xl border border-t-4 border-sky-200 border-t-sky-500 bg-gradient-to-br from-sky-50 via-white to-sky-50/40 p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Total Dosen</p>
                        <p data-field="dosen.total_dosen" class="mt-2 text-3xl font-extrabold tracking-tight text-sky-900 sm:text-4xl">-</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14.25c-2.42 0-4.75 1.166-4.75 3.75v.25h9.5V18c0-2.584-2.33-3.75-4.75-3.75zM12 10.5a3.75 3.75 0 100-7.5 3.75 3.75 0 000 7.5z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[10px] font-medium text-sky-700/80">
                    Tersertifikasi: <span data-field="dosen.dosen_tersertifikasi">-</span>
                </p>
            </div>

            <!-- 3. Dosen S3 -->
            <div data-card-field="dosen.total_s3_doktor" class="rounded-2xl border border-t-4 border-violet-200 border-t-violet-500 bg-gradient-to-br from-violet-50 via-white to-violet-50/40 p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-violet-700">Dosen S3</p>
                        <p data-field="dosen.total_s3_doktor" class="mt-2 text-3xl font-extrabold tracking-tight text-violet-900 sm:text-4xl">-</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.91 4.03 4.44.64-3.21 3.13.76 4.42L12 13.23l-3.9 2.05.76-4.42-3.21-3.13 4.44-.64L12 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 20h14" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[10px] font-medium text-violet-700/80">
                    Persentase: <span data-field="dosen.persentase_s3">-</span>
                </p>
            </div>

            <!-- 4. Kerja Sama Aktif -->
            <div data-card-field="tridharma.kerjasama_dudika_aktif" class="rounded-2xl border border-t-4 border-amber-200 border-t-amber-500 bg-gradient-to-br from-amber-50 via-white to-amber-50/40 p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Kerja Sama Aktif</p>
                        <p data-field="tridharma.kerjasama_dudika_aktif" class="mt-2 text-3xl font-extrabold tracking-tight text-amber-900 sm:text-4xl">-</p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-[10px] font-medium text-amber-700/80">Kerja sama dengan DUDIKA.</p>
            </div>
        </div>

        <div data-role="toggle-wrap" class="flex justify-center border-t border-gray-100 pt-4">
            <button
                type="button"
                data-role="toggle"
                aria-expanded="false"
                class="rounded-xl border border-primary/20 bg-primary/5 px-5 py-2 text-xs font-bold text-primary transition hover:bg-primary/10 focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
                Selengkapnya
            </button>
        </div>

        <div data-role="details" class="hidden space-y-5 border-t border-gray-100 pt-5">
            <div data-detail-section class="rounded-xl border border-gray-100 bg-gray-50/70 p-4">
                <h3 class="text-xs font-extrabold text-primary">Identitas ringkasan</h3>
                <p class="mt-2 text-xs text-gray-600">
                    Project: <span data-field="project.id" class="font-bold text-gray-900">-</span>
                    <span class="mx-2 text-gray-300">|</span>
                    ID prodi: <span data-field="project.id_prodi" class="font-bold text-gray-900">-</span>
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <section data-detail-section class="rounded-xl border border-gray-100 bg-white p-4">
                    <h3 class="text-xs font-extrabold text-primary">Jabatan fungsional dosen</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Guru besar</dt><dd data-field="dosen.jabatan_fungsional.guru_besar" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Lektor kepala</dt><dd data-field="dosen.jabatan_fungsional.lektor_kepala" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Lektor</dt><dd data-field="dosen.jabatan_fungsional.lektor" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Asisten ahli</dt><dd data-field="dosen.jabatan_fungsional.asisten_ahli" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3 border-t border-gray-100 pt-2"><dt class="text-gray-500">Dosen tersertifikasi</dt><dd data-field="dosen.dosen_tersertifikasi" class="font-bold text-gray-900">-</dd></div>
                    </dl>
                </section>

                <section data-detail-section class="rounded-xl border border-gray-100 bg-white p-4">
                    <h3 class="text-xs font-extrabold text-sky-700">Penelitian</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Total kegiatan</dt><dd data-field="tridharma.penelitian.total_kegiatan" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Melibatkan mahasiswa</dt><dd data-field="tridharma.penelitian.melibatkan_mahasiswa" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah nasional BIMA</dt><dd data-field="tridharma.penelitian.hibah_nasional_bima" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah internal Polines</dt><dd data-field="tridharma.penelitian.hibah_internal_polines" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah internasional</dt><dd data-field="tridharma.penelitian.hibah_internasional" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Mandiri</dt><dd data-field="tridharma.penelitian.mandiri" class="font-bold text-gray-900">-</dd></div>
                    </dl>
                </section>

                <section data-detail-section class="rounded-xl border border-gray-100 bg-white p-4">
                    <h3 class="text-xs font-extrabold text-emerald-700">PKM</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Total kegiatan</dt><dd data-field="tridharma.pkm.total_kegiatan" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Melibatkan mahasiswa</dt><dd data-field="tridharma.pkm.melibatkan_mahasiswa" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah PKM nasional</dt><dd data-field="tridharma.pkm.hibah_pkm_nasional" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah internal</dt><dd data-field="tridharma.pkm.hibah_internal" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hibah internasional</dt><dd data-field="tridharma.pkm.hibah_internasional" class="font-bold text-gray-900">-</dd></div>
                    </dl>
                </section>

                <section data-detail-section class="rounded-xl border border-gray-100 bg-white p-4">
                    <h3 class="text-xs font-extrabold text-violet-700">Publikasi & HKI</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Jurnal Scopus</dt><dd data-field="tridharma.publikasi.jurnal_internasional_scopus" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Jurnal Sinta</dt><dd data-field="tridharma.publikasi.jurnal_nasional_sinta" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Prosiding IEEE</dt><dd data-field="tridharma.publikasi.prosiding_seminar_ieee" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Buku ISBN</dt><dd data-field="tridharma.publikasi.buku_isbn" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3 border-t border-gray-100 pt-2"><dt class="text-gray-500">Paten terdaftar</dt><dd data-field="tridharma.hki.paten_terdaftar" class="font-bold text-gray-900">-</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Hak cipta program komputer</dt><dd data-field="tridharma.hki.hak_cipta_program_komputer" class="font-bold text-gray-900">-</dd></div>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const root = document.currentScript && document.currentScript.previousElementSibling;
        if (!root || root.dataset.dataSummaryBound === '1') {
            return;
        }
        root.dataset.dataSummaryBound = '1';

        const endpoint = root.dataset.endpoint || '';
        const loadingEl = root.querySelector('[data-role="loading"]');
        const errorEl = root.querySelector('[data-role="error"]');
        const errorMessageEl = root.querySelector('[data-role="error-message"]');
        const emptyEl = root.querySelector('[data-role="empty"]');
        const pendingEl = root.querySelector('[data-role="pending"]');
        const pendingMessageEl = root.querySelector('[data-role="pending-message"]');
        const contentEl = root.querySelector('[data-role="content"]');
        const gridEl = root.querySelector('[data-role="kpi-grid"]');
        const detailsEl = root.querySelector('[data-role="details"]');
        const toggleWrap = root.querySelector('[data-role="toggle-wrap"]');
        const toggleButton = root.querySelector('[data-role="toggle"]');
        const badgeWrap = root.querySelector('[data-role="badge-wrap"]');
        const availableBadge = root.querySelector('[data-role="badge-available"]');
        const simulationBadge = root.querySelector('[data-role="badge-simulation"]');
        const unavailableBadge = root.querySelector('[data-role="badge-unavailable"]');

        function isObject(value) {
            return value !== null && typeof value === 'object' && !Array.isArray(value);
        }

        function show(element) {
            if (element) {
                element.classList.remove('hidden');
            }
        }

        function hide(element) {
            if (element) {
                element.classList.add('hidden');
            }
        }

        function displayValue(value) {
            if (typeof value === 'number' && Number.isFinite(value)) {
                return String(value);
            }
            if (typeof value === 'string') {
                const trimmed = value.trim();
                return trimmed === '' ? '-' : trimmed;
            }
            return '-';
        }

        function hasValue(value) {
            if (typeof value === 'number') {
                return Number.isFinite(value);
            }
            if (typeof value === 'string') {
                return value.trim() !== '';
            }
            return false;
        }

        function getPath(source, path) {
            return path.split('.').reduce(function (carry, key) {
                return isObject(carry) ? carry[key] : undefined;
            }, source);
        }

        function resetToggle() {
            if (!toggleButton) {
                return;
            }
            toggleButton.textContent = 'Selengkapnya';
            toggleButton.setAttribute('aria-expanded', 'false');
        }

        function fillFields(data) {
            root.querySelectorAll('[data-field]').forEach(function (element) {
                const value = getPath(data, element.dataset.field);
                element.textContent = displayValue(value);

                const detailRow = element.closest('[data-detail-section] div.flex');
                if (detailRow) {
                    if (hasValue(value)) {
                        show(detailRow);
                    } else {
                        hide(detailRow);
                    }
                }
            });

            root.querySelectorAll('[data-detail-section]').forEach(function (section) {
                const fields = Array.from(section.querySelectorAll('[data-field]'));
                const hasAnyValue = fields.some(function (field) {
                    return hasValue(getPath(data, field.dataset.field));
                });
                if (hasAnyValue) {
                    show(section);
                } else {
                    hide(section);
                }
            });
        }

        function clearFields() {
            root.querySelectorAll('[data-field]').forEach(function (element) {
                element.textContent = '-';
            });
        }

        function setBadges(state, isSimulation) {
            hide(availableBadge);
            hide(simulationBadge);
            hide(unavailableBadge);

            if (state === 'loading') {
                hide(badgeWrap);
                return;
            }

            show(badgeWrap);
            if (state === 'error') {
                show(unavailableBadge);
                return;
            }

            show(availableBadge);
            if (isSimulation) {
                show(simulationBadge);
            }
        }

        function showError(message) {
            hide(loadingEl);
            hide(contentEl);
            hide(emptyEl);
            hide(pendingEl);
            hide(detailsEl);
            resetToggle();
            clearFields();
            if (errorMessageEl) {
                errorMessageEl.textContent = message;
            }
            show(errorEl);
            setBadges('error', false);
        }

        function pendingText(data) {
            const raw = data.pending !== undefined
                ? data.pending
                : (isObject(data.meta) ? data.meta.pending : undefined);

            if (Array.isArray(raw)) {
                return raw.map(displayValue).filter(function (item) {
                    return item !== '-';
                }).join(', ');
            }
            if (typeof raw === 'string' && raw.trim() !== '') {
                return raw.trim();
            }
            return '';
        }

        function renderSuccess(data, meta) {
            fillFields(data);

            let visibleCards = 0;
            root.querySelectorAll('[data-card-field]').forEach(function (card) {
                if (hasValue(getPath(data, card.dataset.cardField))) {
                    show(card);
                    visibleCards += 1;
                } else {
                    hide(card);
                }
            });

            hide(loadingEl);
            hide(errorEl);
            hide(emptyEl);

            if (visibleCards === 0) {
                hide(gridEl);
                hide(toggleWrap);
                hide(detailsEl);
                show(emptyEl);
            } else {
                show(gridEl);
                show(toggleWrap);
            }

            show(contentEl);
            resetToggle();

            const isSimulation = isObject(meta) && meta.is_simulation === true;
            setBadges('success', isSimulation);

            const text = pendingText(data);
            if (text !== '' && pendingMessageEl) {
                pendingMessageEl.textContent = 'Menunggu integrasi: ' + text;
                show(pendingEl);
            } else {
                hide(pendingEl);
            }
        }

        async function loadSummary() {
            hide(errorEl);
            hide(contentEl);
            hide(emptyEl);
            hide(pendingEl);
            resetToggle();
            show(loadingEl);
            setBadges('loading', false);

            if (endpoint === '') {
                showError('Project akreditasi belum tersedia.');
                return;
            }

            try {
                const response = await fetch(endpoint, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                let payload = null;
                try {
                    payload = await response.json();
                } catch (parseError) {
                    payload = null;
                }

                if (!response.ok || !isObject(payload) || payload.success !== true || !isObject(payload.data)) {
                    const message = isObject(payload)
                        && typeof payload.message === 'string'
                        && payload.message.trim() !== ''
                        ? payload.message.trim()
                        : 'Ringkasan data tidak dapat dimuat.';
                    showError(message);
                    return;
                }

                const meta = isObject(payload.data.meta)
                    ? payload.data.meta
                    : (isObject(payload.meta) ? payload.meta : null);
                renderSuccess(payload.data, meta);
            } catch (requestError) {
                showError('Ringkasan data tidak dapat dimuat.');
            }
        }

        if (toggleButton) {
            toggleButton.addEventListener('click', function () {
                const expanded = toggleButton.getAttribute('aria-expanded') === 'true';
                if (expanded) {
                    hide(detailsEl);
                    toggleButton.textContent = 'Selengkapnya';
                    toggleButton.setAttribute('aria-expanded', 'false');
                } else {
                    show(detailsEl);
                    toggleButton.textContent = 'Ringkas';
                    toggleButton.setAttribute('aria-expanded', 'true');
                }
            });
        }

        loadSummary();
    })();
</script>
