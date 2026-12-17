<!-- MODAL SIMULASI KUANTITATIF SDM DOSEN LAM-INFOKOM -->
<div id="modal-scoring-simulation" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-5 backdrop-blur-xs select-none">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden relative">
        
        <!-- Header -->
        <div class="px-6 sm:px-8 py-5 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 tracking-tight leading-tight">
                            Simulasi Skor Kuantitatif SDM Dosen
                        </h2>
                        <span id="scoringSimulationLiveBadge" class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">
                            LAM-INFOKOM
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Project: <span id="scoringModalProjectName" class="font-bold text-primary">—</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button 
                    type="button" 
                    onclick="reloadScoringSimulation()" 
                    title="Muat Ulang Simulasi" 
                    class="p-2 text-gray-400 hover:text-primary hover:bg-gray-100 rounded-xl transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
                <button type="button" onclick="closeScoringSimulationModal()" class="text-gray-400 hover:text-gray-600 text-2xl font-normal transition-colors cursor-pointer leading-none">&times;</button>
            </div>
        </div>

        <!-- Loading State -->
        <div id="scoringLoading" class="py-16 px-6 text-center flex flex-col items-center justify-center">
            <svg class="animate-spin w-10 h-10 text-primary mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="text-sm font-bold text-primary">Menghitung Simulasi Skor SDM Dosen...</p>
            <p class="text-xs text-gray-400 mt-1">Mengambil data rasio mahasiswa, kualifikasi S3, dan jabatan akademik dosen dari modul Kelompok 2.</p>
        </div>

        <!-- Content Area (Scrollable) -->
        <p id="scoringError" role="alert" class="mx-6 my-6 hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"></p>

        <div id="scoringContent" class="hidden flex-1 overflow-y-auto px-6 sm:px-8 py-6 space-y-6">
            
            <!-- ALERT BANNER: BATAS MINIMUM SDM (minimum_not_met === true) -->
            <div id="scoringMinimumAlert" class="hidden p-4 rounded-2xl bg-rose-50 border-2 border-rose-300 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-rose-200 text-rose-800">Peringatan Kritis</span>
                            <h3 class="text-sm font-black text-rose-900">Batas Minimum SDM Dosen Belum Terpenuhi!</h3>
                        </div>
                        <p class="text-xs text-rose-800 mt-1 leading-relaxed">
                            Syarat minimum adalah <strong>5 dosen tetap homebase</strong>.<span id="scoringCurrentDosenCount"></span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- HERO METRIC: TOTAL NILAI AKHIR (TOTAL NA) & STATUS SIMULASI -->
            <div class="p-5 sm:p-6 rounded-3xl bg-gradient-to-br from-[#012650] to-[#014182] text-white shadow-md relative overflow-hidden">
                <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-white/80 uppercase tracking-wider">Total Nilai Akhir Kuantitatif SDM</span>
                            <span id="badgeIsSimulated" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-white/15 text-white">
                                —
                            </span>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span id="scoringTotalNa" class="text-4xl sm:text-5xl font-black tracking-tight text-white">—</span>
                            <span class="text-base text-white/70 font-semibold">/ 4.00</span>
                        </div>
                        <p class="text-xs text-white/80 mt-1 leading-relaxed">
                            Ringkasan skor rasio mahasiswa per dosen, kualifikasi S3, dan jabatan akademik.
                        </p>
                    </div>

                    <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 min-w-[200px] text-right sm:text-right">
                        <div class="text-[10px] font-bold text-white/70 uppercase tracking-wider">Kategori skor SDM</div>
                        <div id="scoringPredikatText" class="text-base font-extrabold text-white mt-1">—</div>
                        <div id="scoringUnggulStatus" class="text-[11px] text-blue-100 font-semibold mt-0.5"></div>
                    </div>
                </div>

                <!-- Abstract Decorative Shapes -->
                <div class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full bg-white/5 pointer-events-none"></div>
                <div class="absolute right-32 -top-10 w-32 h-32 rounded-full bg-white/5 pointer-events-none"></div>
            </div>

            <!-- 3 METRIC CARDS: RMD, PDS3, PJLK -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                
                <!-- 1. RMD (Rasio Mahasiswa : Dosen) -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 hover:border-indigo-300 transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-100 text-indigo-700">
                                RMD
                            </span>
                            <span id="rmdSkorBadge" class="text-xs font-black text-indigo-900 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-200">
                                Skor: 3.85
                            </span>
                        </div>
                        <h4 class="text-xs font-bold text-gray-800 leading-tight">Rasio Mahasiswa : Dosen</h4>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span id="rmdNilai" class="text-2xl font-black text-primary">1 : 18.5</span>
                            <span class="text-[11px] text-gray-400 font-semibold">rasio</span>
                        </div>
                        <div class="w-full bg-gray-200 h-2 rounded-full mt-3 overflow-hidden">
                            <div id="rmdProgressBar" class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: 95%;"></div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/80 text-[11px] text-gray-500 leading-relaxed">
                        <span id="rmdKeterangan">Standar ideal LAM-INFOKOM: 1:15 s.d. 1:25 untuk sains & teknologi.</span>
                    </div>
                </div>

                <!-- 2. PDS3 (Persentase Dosen S3) -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 hover:border-emerald-300 transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                PDS3
                            </span>
                            <span id="pds3SkorBadge" class="text-xs font-black text-emerald-900 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200">
                                Skor: 3.50
                            </span>
                        </div>
                        <h4 class="text-xs font-bold text-gray-800 leading-tight">Persentase Dosen S3 (Doktor)</h4>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span id="pds3Nilai" class="text-2xl font-black text-emerald-700">41.7%</span>
                            <span class="text-[11px] text-gray-400 font-semibold">doktor</span>
                        </div>
                        <div class="w-full bg-gray-200 h-2 rounded-full mt-3 overflow-hidden">
                            <div id="pds3ProgressBar" class="h-full bg-emerald-600 rounded-full transition-all duration-500" style="width: 87%;"></div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/80 text-[11px] text-gray-500 leading-relaxed">
                        <span id="pds3Keterangan">Syarat skor maksimal 4.0 jika &ge; 50% dosen berkualifikasi Doktor (S3).</span>
                    </div>
                </div>

                <!-- 3. PJLK (Jabatan Lektor Kepala & Guru Besar) -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 hover:border-amber-300 transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-800">
                                PJLK
                            </span>
                            <span id="pjlkSkorBadge" class="text-xs font-black text-amber-900 bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-200">
                                Skor: 3.40
                            </span>
                        </div>
                        <h4 class="text-xs font-bold text-gray-800 leading-tight">Lektor Kepala & Guru Besar</h4>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span id="pjlkNilai" class="text-2xl font-black text-amber-700">33.3%</span>
                            <span class="text-[11px] text-gray-400 font-semibold">LK/GB</span>
                        </div>
                        <div class="w-full bg-gray-200 h-2 rounded-full mt-3 overflow-hidden">
                            <div id="pjlkProgressBar" class="h-full bg-amber-500 rounded-full transition-all duration-500" style="width: 85%;"></div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/80 text-[11px] text-gray-500 leading-relaxed">
                        <span id="pjlkKeterangan">Persentase dosen dengan jabatan Lektor Kepala atau Guru Besar.</span>
                    </div>
                </div>

            </div>

            <!-- TABEL DETAIL PARAMETER SIMULASI -->
            <div class="rounded-2xl border border-gray-200 overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Detail Komponen Kuantitatif Dosen LAM-INFOKOM</span>
                    <span class="text-[11px] text-gray-400 font-medium">Berdasarkan Matriks Penilaian Kriteria 4</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead class="bg-white border-b border-gray-200 text-gray-500 font-bold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Subkriteria</th>
                                <th class="py-3 px-3">Standar Acuan</th>
                                <th class="py-3 px-3 text-center">Nilai Riil</th>
                                <th class="py-3 px-3 text-center">Skor (0–4)</th>
                                <th class="py-3 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white font-medium">
                            <tr>
                                <td class="py-3 px-4 font-bold text-primary">RMD (Rasio Mahasiswa : Dosen)</td>
                                <td class="py-3 px-3 text-gray-600">Ideal 1 : 15 s.d. 1 : 25</td>
                                <td id="tblRmdNilai" class="py-3 px-3 text-center font-extrabold text-gray-800">1 : 18.5</td>
                                <td id="tblRmdSkor" class="py-3 px-3 text-center font-extrabold text-indigo-700">3.85</td>
                                <td class="py-3 px-3 text-center">
                                    <span id="tblRmdStatus" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Sangat Baik
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="py-3 px-4 font-bold text-primary">PDS3 (Kualifikasi S3 Doktor)</td>
                                <td class="py-3 px-3 text-gray-600">&ge; 50% (Skor 4)</td>
                                <td id="tblPds3Nilai" class="py-3 px-3 text-center font-extrabold text-gray-800">41.7%</td>
                                <td id="tblPds3Skor" class="py-3 px-3 text-center font-extrabold text-emerald-700">3.50</td>
                                <td class="py-3 px-3 text-center">
                                    <span id="tblPds3Status" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Memenuhi Syarat
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="py-3 px-4 font-bold text-primary">PJLK (Lektor Kepala & Guru Besar)</td>
                                <td class="py-3 px-3 text-gray-600">Jabatan Lektor Kepala atau Guru Besar</td>
                                <td id="tblPjlkNilai" class="py-3 px-3 text-center font-extrabold text-gray-800">33.3%</td>
                                <td id="tblPjlkSkor" class="py-3 px-3 text-center font-extrabold text-amber-700">3.40</td>
                                <td class="py-3 px-3 text-center">
                                    <span id="tblPjlkStatus" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Memenuhi Syarat
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Footer -->
        <div class="px-6 sm:px-8 py-4 border-t border-gray-100 bg-gray-50/70 flex items-center justify-between shrink-0">
            <span class="text-[11px] text-gray-400">
                Skor mengikuti data yang tersedia di API Akreditasi.
            </span>
            <button 
                type="button" 
                onclick="closeScoringSimulationModal()" 
                class="px-5 py-2.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-bold transition cursor-pointer shadow-2xs"
            >
                Tutup
            </button>
        </div>

    </div>
</div>

<script>
    let currentScoringProjectId = null;
    let currentScoringProjectName = '';
    let scoringRequestVersion = 0;

    // Buka dialog modal simulasi skor SDM
    async function openScoringSimulationModal(projectId, projectName) {
        currentScoringProjectId = projectId;
        currentScoringProjectName = projectName || 'Project #' + projectId;

        const modal = document.getElementById('modal-scoring-simulation');
        const loading = document.getElementById('scoringLoading');
        const content = document.getElementById('scoringContent');
        const projNameEl = document.getElementById('scoringModalProjectName');

        if (!modal) return;
        modal.classList.remove('hidden');

        if (projNameEl) projNameEl.textContent = currentScoringProjectName;
        if (loading) loading.classList.remove('hidden');
        if (content) content.classList.add('hidden');

        await fetchScoringSimulation(projectId);
    }

    async function reloadScoringSimulation() {
        if (!currentScoringProjectId) return;
        const loading = document.getElementById('scoringLoading');
        const content = document.getElementById('scoringContent');
        if (loading) loading.classList.remove('hidden');
        if (content) content.classList.add('hidden');
        await fetchScoringSimulation(currentScoringProjectId);
    }

    function closeScoringSimulationModal() {
        const modal = document.getElementById('modal-scoring-simulation');
        if (modal) modal.classList.add('hidden');
    }

    // Panggil endpoint backend GET /api/v1/projects/{id}/scoring-simulation
    async function fetchScoringSimulation(projectId) {
        const requestVersion = ++scoringRequestVersion;
        const loading = document.getElementById('scoringLoading');
        const content = document.getElementById('scoringContent');
        const errorBox = document.getElementById('scoringError');
        errorBox.classList.add('hidden');

        try {
            const response = await fetch("{{ url('kaprodi/project') }}/" + encodeURIComponent(projectId) + "/scoring-simulation", {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok || body.success === false || !body.data) {
                throw new Error(body.message || 'Skor SDM belum dapat dimuat. Coba muat ulang.');
            }
            if (requestVersion !== scoringRequestVersion) return;

            renderScoringSimulationData(body.data);
            content.classList.remove('hidden');
        } catch (error) {
            if (requestVersion !== scoringRequestVersion) return;
            errorBox.textContent = error.message || 'Skor SDM belum dapat dimuat. Coba muat ulang.';
            errorBox.classList.remove('hidden');
        } finally {
            if (requestVersion === scoringRequestVersion) loading.classList.add('hidden');
        }
    }

    function scoringNumber(value) {
        if (typeof value !== 'number' && (typeof value !== 'string' || value.trim() === '')) return null;
        const number = Number(value);
        return Number.isFinite(number) ? number : null;
    }

    function renderScoringSimulationData(data) {
        const total = scoringNumber(data.total_na);
        const homebaseUnavailable = data.status_data?.status_homebase_eksplisit === false;
        const belowMinimum = data.minimum_not_met === true;
        const noScore = total === null || homebaseUnavailable;
        const sub = data.skor_per_subkriteria ?? {};
        const text = (id, value) => { document.getElementById(id).textContent = value; };

        document.getElementById('scoringMinimumAlert').classList.toggle('hidden', !belowMinimum || homebaseUnavailable);
        const dosenCount = scoringNumber(data.jumlah_dosen_homebase);
        text('scoringCurrentDosenCount', dosenCount === null ? '' : ' Terdata ' + dosenCount + ' dosen.');
        text('scoringTotalNa', noScore ? '—' : total.toFixed(2));
        text('badgeIsSimulated', noScore ? 'Data belum lengkap' : data.status_data?.nilai_final === true ? 'Terverifikasi' : 'Simulasi');
        text('scoringPredikatText', noScore ? 'Belum dapat dinilai'
            : belowMinimum ? 'Di bawah batas minimum dosen'
            : total >= 3.5 ? 'Sangat Baik'
            : total >= 3 ? 'Baik'
            : total >= 2 ? 'Cukup'
            : 'Perlu peningkatan');

        const unggul = data.ringkasan_kuantitatif?.threshold_syarat_unggul?.terpenuhi;
        text('scoringUnggulStatus', homebaseUnavailable
            ? 'Status dosen homebase belum tersedia.'
            : noScore || typeof unggul !== 'boolean' ? ''
            : unggul ? 'Syarat unggul terpenuhi dalam simulasi' : 'Syarat unggul belum terpenuhi');

        for (const [key, title, description] of [
            ['rmd', 'Rmd', 'Rasio mahasiswa per dosen tetap homebase.'],
            ['pds3', 'Pds3', 'Persentase dosen tetap dengan kualifikasi S3.'],
            ['pjlk', 'Pjlk', 'Persentase dosen tetap dengan jabatan Lektor Kepala atau Guru Besar.'],
        ]) {
            const component = sub[key] ?? {};
            const score = homebaseUnavailable ? null : scoringNumber(component.skor);
            const value = key === 'rmd'
                ? scoringNumber(component.rasio_angka ?? component.nilai)
                : scoringNumber(component.persentase ?? component.persen_angka ?? component.nilai);
            const formattedValue = homebaseUnavailable ? '—'
                : value === null ? (typeof component.nilai === 'string' && component.nilai.trim() !== '' ? component.nilai : '—')
                : key === 'rmd' ? '1 : ' + value : value + '%';
            const formattedScore = score === null ? '—' : score.toFixed(2);
            text(key + 'Nilai', formattedValue);
            text(key + 'SkorBadge', 'Skor: ' + formattedScore);
            text('tbl' + title + 'Nilai', formattedValue);
            text('tbl' + title + 'Skor', formattedScore);
            text('tbl' + title + 'Status', score === null ? 'Belum tersedia' : component.status ?? 'Skor simulasi');
            text(key + 'Keterangan', component.keterangan || description);
            document.getElementById(key + 'ProgressBar').style.width = Math.max(0, Math.min(100, (score ?? 0) * 25)) + '%';
        }
    }
</script>
