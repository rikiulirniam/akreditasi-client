<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AkreditasiService
{
    protected string $baseUrl;

    protected ?string $token = null;

    public function __construct(?string $baseUrl = null, ?string $token = null)
    {
        $url = rtrim($baseUrl ?? (string) config('services.akreditasi.base_url', 'https://akreditasi.fayra.my.id/api/v1'), '/');

        // Normalisasi URL untuk memastikan endpoint mengarah ke /api/v1
        if (! str_contains($url, '/api/v1')) {
            $url .= '/api/v1';
        }

        $this->baseUrl = $url;
        $this->token = $token;
    }

    public function withToken(?string $token = null): static
    {
        $clone = clone $this;
        $clone->token = $token ?? (string) session('access_token');

        return $clone;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    protected function http(?string $token = null): PendingRequest
    {
        $resolvedToken = $token ?? $this->token ?? (string) session('access_token');

        $client = Http::acceptJson()
            ->asJson()
            ->withoutVerifying()
            ->timeout(20);

        if (! empty($resolvedToken)) {
            $client = $client->withToken($resolvedToken);
        }

        return $client;
    }

    protected function buildUrl(string $endpoint): string
    {
        $trimmed = ltrim($endpoint, '/');

        if (str_starts_with($trimmed, 'api/v1/')) {
            $trimmed = substr($trimmed, 7);
        } elseif (str_starts_with($trimmed, 'api/')) {
            $trimmed = substr($trimmed, 4);
        }

        return "{$this->baseUrl}/{$trimmed}";
    }

    /*
    |--------------------------------------------------------------------------
    | Generic HTTP Request Helpers
    |--------------------------------------------------------------------------
    */

    public function get(string $endpoint, array $query = [], ?string $token = null): Response
    {
        return $this->sendRequest('get', $endpoint, $query, $token);
    }

    public function post(string $endpoint, array $data = [], ?string $token = null): Response
    {
        return $this->sendRequest('post', $endpoint, $data, $token);
    }

    public function put(string $endpoint, array $data = [], ?string $token = null): Response
    {
        return $this->sendRequest('put', $endpoint, $data, $token);
    }

    public function patch(string $endpoint, array $data = [], ?string $token = null): Response
    {
        return $this->sendRequest('patch', $endpoint, $data, $token);
    }

    public function delete(string $endpoint, array $data = [], ?string $token = null): Response
    {
        return $this->sendRequest('delete', $endpoint, $data, $token);
    }

    protected function sendRequest(string $method, string $endpoint, array $params = [], ?string $token = null): Response
    {
        $resolvedToken = $token ?? $this->token ?? (string) session('access_token');
        $url = $this->buildUrl($endpoint);

        $client = $this->http($resolvedToken);

        try {
            $response = match (strtolower($method)) {
                'post' => $client->post($url, $params),
                'put' => $client->put($url, $params),
                'patch' => $client->patch($url, $params),
                'delete' => $client->delete($url, $params),
                default => $client->get($url, $params),
            };

            return $response;
        } catch (\Throwable $e) {
            Log::warning('Akreditasi API Request Failed: '.$e->getMessage(), [
                'method' => $method,
                'url' => $url,
            ]);

            throw $e;
        }
    }

    protected function sanitizeDiagnosticValue(mixed $value, ?string $key = null, int $depth = 0): mixed
    {
        if ($key !== null && preg_match('/token|authorization|password|cookie|secret|email|nama|name|nidn|nip|phone|alamat|address|username|user/i', $key) === 1) {
            return '[REDACTED]';
        }

        if ($depth >= 8) {
            return '[TRUNCATED]';
        }

        if (is_array($value)) {
            $sanitized = [];
            foreach (array_slice($value, 0, 30, true) as $childKey => $childValue) {
                $sanitized[$childKey] = $this->sanitizeDiagnosticValue($childValue, (string) $childKey, $depth + 1);
            }

            if (count($value) > 30) {
                $sanitized['__truncated_items'] = count($value) - 30;
            }

            return $sanitized;
        }

        if (is_string($value)) {
            $value = preg_replace('/Bearer\s+\S+/i', 'Bearer [REDACTED]', $value);
            $value = preg_replace('/\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/', '[REDACTED_JWT]', (string) $value);
            $value = preg_replace("/(access_token|token|password|authorization|cookie)\\s*[:=]\\s*[\"']?[^,\\s\"'}]+/i", '$1=[REDACTED]', (string) $value);
            $value = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[REDACTED_EMAIL]', (string) $value);

            return Str::limit((string) $value, 500, '[TRUNCATED]');
        }

        return is_scalar($value) || $value === null ? $value : '[UNSUPPORTED_VALUE]';
    }

    /*
    |--------------------------------------------------------------------------
    | Master Data Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar master indikator akreditasi.
     */
    public function getIndikators(array $query = []): Response
    {
        return $this->get('/master/indikator', $query);
    }

    /**
     * Mengambil detail indikator berdasarkan ID atau daftar indikator jika param array.
     */
    public function getIndikator(int|string|array $idOrQuery = []): Response
    {
        if (is_array($idOrQuery)) {
            return $this->getIndikators($idOrQuery);
        }

        return $this->get("/master/indikator/{$idOrQuery}");
    }

    /**
     * Menambahkan indikator baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createIndikator(array $data): Response
    {
        return $this->post('/master/indikator', $data);
    }

    /**
     * Memperbarui data indikator.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateIndikator(int|string $id, array $data): Response
    {
        return $this->put("/master/indikator/{$id}", $data);
    }

    /**
     * Menghapus indikator.
     */
    public function deleteIndikator(int|string $id): Response
    {
        return $this->delete("/master/indikator/{$id}");
    }

    /**
     * Mengambil daftar master kriteria.
     */
    public function getKriteria(array $query = []): Response
    {
        return $this->get('/master/kriteria', $query);
    }

    /**
     * Mengambil detail kriteria berdasarkan ID.
     */
    public function getKriteriaDetail(int|string $id): Response
    {
        return $this->get("/master/kriteria/{$id}");
    }

    /**
     * Menambahkan kriteria baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createKriteria(array $data): Response
    {
        return $this->post('/master/kriteria', $data);
    }

    /**
     * Memperbarui data kriteria.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateKriteria(int|string $id, array $data): Response
    {
        return $this->put("/master/kriteria/{$id}", $data);
    }

    /**
     * Menghapus kriteria.
     */
    public function deleteKriteria(int|string $id): Response
    {
        return $this->delete("/master/kriteria/{$id}");
    }

    /**
     * Mengambil daftar master subkriteria.
     *
     * @param  array<string, mixed>  $query
     */
    public function getSubkriterias(array $query = []): Response
    {
        return $this->get('/master/subkriteria', $query);
    }

    /**
     * Mengambil detail subkriteria berdasarkan ID atau daftar subkriteria jika param array.
     */
    public function getSubkriteria(int|string|array $idOrQuery = []): Response
    {
        if (is_array($idOrQuery)) {
            return $this->getSubkriterias($idOrQuery);
        }

        return $this->get("/master/subkriteria/{$idOrQuery}");
    }

    /**
     * Menambahkan subkriteria baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSubkriteria(array $data): Response
    {
        return $this->post('/master/subkriteria', $data);
    }

    /**
     * Memperbarui data subkriteria.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSubkriteria(int|string $id, array $data): Response
    {
        return $this->put("/master/subkriteria/{$id}", $data);
    }

    /**
     * Menghapus subkriteria.
     */
    public function deleteSubkriteria(int|string $id): Response
    {
        return $this->delete("/master/subkriteria/{$id}");
    }

    /**
     * Mengambil master versi instrumen akreditasi.
     */
    public function getVersiInstrumen(array $query = []): Response
    {
        return $this->get('/master/versi-instrumen', $query);
    }

    /**
     * Mengambil detail versi instrumen.
     */
    public function getVersiInstrumenDetail(int|string $id): Response
    {
        return $this->get("/master/versi-instrumen/{$id}");
    }

    /**
     * Menambahkan versi instrumen baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createVersiInstrumen(array $data): Response
    {
        return $this->post('/master/versi-instrumen', $data);
    }

    /**
     * Memperbarui versi instrumen.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVersiInstrumen(int|string $id, array $data): Response
    {
        return $this->put("/master/versi-instrumen/{$id}", $data);
    }

    /**
     * Mengaktifkan versi instrumen untuk jenjang tertentu.
     */
    public function activateVersiInstrumen(
        int|string $id,
        int|string|array $payload
    ): Response {
        return $this->patch(
            "/master/versi-instrumen/{$id}/aktifkan",
            is_array($payload) ? $payload : ['id_jenjang' => $payload]
        );
    }

    /**
     * Menghapus versi instrumen.
     */
    public function deleteVersiInstrumen(int|string $id): Response
    {
        return $this->delete("/master/versi-instrumen/{$id}");
    }

    /**
     * Mengambil daftar master instrumen akreditasi.
     *
     * @param  array<string, mixed>  $query
     */
    public function getInstrumens(array $query = []): Response
    {
        return $this->get('/master/instrumen', $query);
    }

    /**
     * Mengambil detail instrumen akreditasi.
     */
    public function getInstrumen(int|string $id): Response
    {
        return $this->get("/master/instrumen/{$id}");
    }

    /**
     * Mengambil hierarki instrumen aktif LAM-INFOKOM 2.1 Sarjana.
     */
    public function getActiveStaticInstrumen(): Response
    {
        return $this->get('/instrumen/active-static');
    }

    /**
     * Mengambil struktur hierarki instrumen akreditasi berdasarkan ID.
     */
    public function getInstrumenHierarchy(int|string $id): Response
    {
        return $this->get("/instrumen/{$id}/hierarchy");
    }

    /**
     * Menambahkan master instrumen baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createInstrumen(array $data): Response
    {
        return $this->post('/master/instrumen', $data);
    }

    /**
     * Memperbarui data instrumen.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateInstrumen(int|string $id, array $data): Response
    {
        return $this->put("/master/instrumen/{$id}", $data);
    }

    /**
     * Menghapus instrumen.
     */
    public function deleteInstrumen(int|string $id): Response
    {
        return $this->delete("/master/instrumen/{$id}");
    }

    /**
     * Mengambil master lembaga akreditasi (LAM INFOKOM, BAN-PT, dll).
     */
    public function getLembagaAkreditasi(array $query = []): Response
    {
        return $this->get('/master/lembaga-akreditasi', $query);
    }

    /**
     * Alias untuk getLembagaAkreditasi.
     *
     * @param  array<string, mixed>  $query
     */
    public function getLembaga(array $query = []): Response
    {
        return $this->getLembagaAkreditasi($query);
    }

    /**
     * Mengambil detail lembaga akreditasi.
     */
    public function getLembagaAkreditasiDetail(int|string $id): Response
    {
        return $this->get("/master/lembaga-akreditasi/{$id}");
    }

    /**
     * Menambahkan lembaga akreditasi baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLembagaAkreditasi(array $data): Response
    {
        return $this->post('/master/lembaga-akreditasi', $data);
    }

    /**
     * Memperbarui lembaga akreditasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateLembagaAkreditasi(int|string $id, array $data): Response
    {
        return $this->put("/master/lembaga-akreditasi/{$id}", $data);
    }

    /**
     * Menghapus lembaga akreditasi.
     */
    public function deleteLembagaAkreditasi(int|string $id): Response
    {
        return $this->delete("/master/lembaga-akreditasi/{$id}");
    }

    /**
     * Mengambil master rubrik penilaian.
     */
    public function getRubriks(array $query = []): Response
    {
        return $this->get('/master/rubrik', $query);
    }

    /**
     * Mengambil detail rubrik berdasarkan ID.
     */
    public function getRubrik(int|string $id): Response
    {
        return $this->get("/master/rubrik/{$id}");
    }

    /**
     * Menambahkan rubrik baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRubrik(array $data): Response
    {
        return $this->post('/master/rubrik', $data);
    }

    /**
     * Memperbarui rubrik penilaian.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRubrik(int|string $id, array $data): Response
    {
        return $this->put("/master/rubrik/{$id}", $data);
    }

    /**
     * Menghapus rubrik penilaian.
     */
    public function deleteRubrik(int|string $id): Response
    {
        return $this->delete("/master/rubrik/{$id}");
    }

    /**
     * Mengambil master standar mutu.
     */
    public function getStandarMutu(array $query = []): Response
    {
        return $this->get('/master/standar-mutu', $query);
    }

    /**
     * Mengambil detail standar mutu berdasarkan ID.
     */
    public function getStandarMutuDetail(int|string $id): Response
    {
        return $this->get("/master/standar-mutu/{$id}");
    }

    /**
     * Menambahkan standar mutu baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStandarMutu(array $data): Response
    {
        return $this->post('/master/standar-mutu', $data);
    }

    /**
     * Memperbarui standar mutu.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStandarMutu(int|string $id, array $data): Response
    {
        return $this->put("/master/standar-mutu/{$id}", $data);
    }

    /**
     * Menghapus standar mutu.
     */
    public function deleteStandarMutu(int|string $id): Response
    {
        return $this->delete("/master/standar-mutu/{$id}");
    }

    /**
     * Mengambil master jenis pembiayaan.
     *
     * @param  array<string, mixed>  $query
     */
    public function getJenisPembiayaan(array $query = []): Response
    {
        return $this->get('/master/jenis-pembiayaan', $query);
    }

    /**
     * Mengambil detail jenis pembiayaan.
     */
    public function getJenisPembiayaanDetail(int|string $id): Response
    {
        return $this->get("/master/jenis-pembiayaan/{$id}");
    }

    /**
     * Menambahkan jenis pembiayaan baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createJenisPembiayaan(array $data): Response
    {
        return $this->post('/master/jenis-pembiayaan', $data);
    }

    /**
     * Memperbarui jenis pembiayaan.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateJenisPembiayaan(int|string $id, array $data): Response
    {
        return $this->put("/master/jenis-pembiayaan/{$id}", $data);
    }

    /**
     * Menghapus jenis pembiayaan.
     */
    public function deleteJenisPembiayaan(int|string $id): Response
    {
        return $this->delete("/master/jenis-pembiayaan/{$id}");
    }

    /*
    |--------------------------------------------------------------------------
    | Project Akreditasi Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar project akreditasi.
     */
    public function getProjects(array $query = []): Response
    {
        return $this->get('/projects', $query);
    }

    /**
     * Mengambil detail project akreditasi.
     */
    public function getProject(int|string $id): Response
    {
        return $this->get("/projects/{$id}");
    }

    /**
     * Mengambil daftar indikator milik instrumen project (bukan master indikator global).
     */
    public function getProjectIndicators(int|string $projectId): Response
    {
        return $this->get("/projects/{$projectId}/indicators");
    }

    /**
     * Mengambil ringkasan komposit project akreditasi dalam satu request.
     */
    public function getProjectCompositeOverview(int|string $id): Response
    {
        return $this->get("/projects/{$id}/composite-overview");
    }

    /**
     * Mengambil ringkasan data akreditasi (mahasiswa, dosen, dan tridharma).
     */
    public function getDataSummary(int|string $projectId): Response
    {
        return $this->get("/projects/{$projectId}/data-summary");
    }

    /**
     * Mengambil template narasi subkriteria dari data live backend.
     *
     * @deprecated: gunakan getIndikatorNarrativeTemplate() untuk kontrak per indikator.
     */
    public function getSubkriteriaNarrativeTemplate(int|string $projectId, int|string $subkriteriaId): Response
    {
        return $this->get("/projects/{$projectId}/subkriteria/{$subkriteriaId}/narasi-template");
    }

    /**
     * Menyimpan narasi subkriteria. Payload diteruskan tanpa mengubah struktur API.
     *
     * @deprecated: gunakan updateIndikatorNarrative() dengan payload narasi PIC saja.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSubkriteriaNarrative(int|string $projectId, int|string $subkriteriaId, array $data): Response
    {
        return $this->put("/projects/{$projectId}/subkriteria/{$subkriteriaId}/narasi", $data);
    }

    /**
     * Mengambil template narasi per indikator (kalimat otomatis bersifat read-only).
     */
    public function getIndikatorNarrativeTemplate(int|string $projectId, int|string $indicatorId): Response
    {
        return $this->get("/projects/{$projectId}/indicators/{$indicatorId}/narasi-template");
    }

    /**
     * Menyimpan narasi PIC per indikator.
     *
     * Payload boleh berisi narasi_pic, link_evidence (kompatibilitas lama),
     * evidences (array tautan bukti PIC), dan catatan_revisi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateIndikatorNarrative(int|string $projectId, int|string $indicatorId, array $data): Response
    {
        return $this->put("/projects/{$projectId}/indicators/{$indicatorId}/narasi", $data);
    }

    /**
     * Mengambil bukti otomatis (sumber API) dan bukti PIC untuk satu indikator.
     */
    public function getAutoEvidence(int|string $projectId, int|string $indicatorId): Response
    {
        return $this->get("/projects/{$projectId}/indicators/{$indicatorId}/auto-evidence");
    }

    /**
     * Menjalankan auto-attach bukti API secara idempoten untuk sebuah project.
     *
     * @param  array<string, mixed>  $data
     */
    public function attachAutoEvidence(int|string $projectId, array $data = []): Response
    {
        return $this->post("/projects/{$projectId}/auto-evidence/attach", $data);
    }

    /**
     * Menyegarkan snapshot bukti API tanpa menyentuh narasi PIC.
     *
     * @param  array<string, mixed>  $data
     */
    public function refreshAutoEvidence(int|string $projectId, array $data = []): Response
    {
        return $this->post("/projects/{$projectId}/auto-evidence/refresh", $data);
    }

    /**
     * Membuat project akreditasi baru.
     */
    public function createProject(array $data): Response
    {
        return $this->post('/projects', $data);
    }

    /**
     * Membuat cepat project Sarjana 2.1 ke endpoint /projects/quick-create.
     *
     * @param  array<string, mixed>  $data
     */
    public function quickCreateProject(array $data = ['id_prodi' => 101]): Response
    {
        return $this->post('/projects/quick-create', $data);
    }

    /**
     * Mengambil metrik dasbor keterisian 9 kriteria akreditasi.
     */
    public function getDashboardProgress(int|string $id): Response
    {
        return $this->get("/projects/{$id}/dashboard-progress");
    }

    /**
     * Ringkasan validasi narasi/bukti per indikator (sumber data: database backend).
     */
    public function getValidationOverview(int|string $id): Response
    {
        return $this->get("/projects/{$id}/validation-overview");
    }

    /**
     * Simpan keputusan validasi Kaprodi untuk satu indikator.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateValidation(int|string $projectId, int|string $indicatorId, array $data): Response
    {
        return $this->put("/projects/{$projectId}/indicators/{$indicatorId}/validasi", $data);
    }

    /**
     * Mengambil data kesiapan submit (readiness check) project akreditasi.
     */
    public function getProjectReadiness(int|string $id): Response
    {
        return $this->get("/projects/{$id}/readiness");
    }

    /**
     * Mengambil data simulasi kuantitatif skor SDM dosen LAM-INFOKOM untuk project akreditasi.
     */
    public function getScoringSimulation(int|string $id): Response
    {
        return $this->get("/projects/{$id}/scoring-simulation");
    }

    /**
     * Memperbarui status lifecycle project akreditasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProjectStatus(int|string $id, array $data): Response
    {
        $response = $this->patch("/projects/{$id}/status", $data);
        if ($response->status() === 404 || $response->status() === 405) {
            return $this->put("/projects/{$id}", $data);
        }

        return $response;
    }

    /**
     * Memperbarui project akreditasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProject(int|string $id, array $data): Response
    {
        return $this->put("/projects/{$id}", $data);
    }

    /**
     * Menghapus project akreditasi.
     */
    public function deleteProject(int|string $id): Response
    {
        return $this->delete("/projects/{$id}");
    }

    /**
     * Menyimpan pembagian tugas tim per indikator untuk project.
     */
    public function saveMappingTim(int|string $projectId, array $data): Response
    {
        return $this->post("/projects/{$projectId}/mapping-tim", $data);
    }

    /**
     * Mengambil daftar mapping tim.
     */
    public function getMappingTim(array $query = []): Response
    {
        return $this->get('/mapping-tim', $query);
    }

    /**
     * Menghapus data mapping tim.
     */
    public function deleteMappingTim(int|string $id): Response
    {
        return $this->delete("/mapping-tim/{$id}");
    }

    /**
     * Mengambil daftar penugasan indikator untuk dosen yang sedang login.
     *
     * @param  array<string, mixed>  $query
     */
    public function getMyAssignments(array $query = []): Response
    {
        return $this->get('/dosen/my-assignments', $query);
    }

    /**
     * Memperbarui tautan bukti dukung (Google Drive) untuk indikator tertentu pada project.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateIndicatorEvidence(int|string $projectId, int|string $indicatorId, array $data): Response
    {
        return $this->put("/projects/{$projectId}/indicators/{$indicatorId}/evidence", $data);
    }

    /**
     * Mengambil modul-modul placeholder (Kriteria C.2 & C.5) yang dikelola institusi/UPPS.
     * Endpoint: GET /api/v1/projects/{id}/placeholder-modules
     */
    public function getPlaceholderModules(int|string $projectId): Response
    {
        return $this->get("/projects/{$projectId}/placeholder-modules");
    }

    /**
     * Mengambil daftar dosen dari API Kelompok 2 (Tridharma / Akademik eksternal).
     * Endpoint: GET /api/v1/external/dosen
     *
     * @param  array<string, mixed>  $query
     */
    public function getExternalDosen(array $query = []): Response
    {
        return $this->get('/external/dosen', $query);
    }

    /**
     * Mengambil data mapping tim untuk project berdasarkan project ID.
     * Endpoint: GET /api/v1/projects/{id}/mapping-tim
     *
     * @param  array<string, mixed>  $query
     */
    public function getMappingTimByProject(int|string $projectId, array $query = []): Response
    {
        return $this->get("/projects/{$projectId}/mapping-tim", $query);
    }

    /*
    |--------------------------------------------------------------------------
    | Self Assessment Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar penilaian mandiri (Self Assessment).
     */
    public function getSelfAssessments(array $query = []): Response
    {
        return $this->get('/self-assessment', $query);
    }

    /**
     * Mengambil detail atau daftar penilaian mandiri.
     */
    public function getSelfAssessment(int|string|array $idOrQuery = []): Response
    {
        if (is_array($idOrQuery)) {
            return $this->getSelfAssessments($idOrQuery);
        }

        return $this->get("/self-assessment/{$idOrQuery}");
    }

    /**
     * Menyimpan atau memperbarui penilaian mandiri (Self Assessment).
     */
    public function saveSelfAssessment(array $data): Response
    {
        return $this->post('/self-assessment', $data);
    }

    /**
     * Perbarui status verifikasi bukti pada self-assessment.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVerifikasiBukti(int|string $assessmentId, array $data): Response
    {
        return $this->put("/self-assessment/{$assessmentId}/verifikasi-bukti", $data);
    }

    /**
     * Menghapus penilaian mandiri.
     */
    public function deleteSelfAssessment(int|string $id): Response
    {
        return $this->delete("/self-assessment/{$id}");
    }

    /*
    |--------------------------------------------------------------------------
    | SPMI - Audit Mutu Internal Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar temuan audit SPMI.
     */
    public function getSpmiAudits(array $query = []): Response
    {
        return $this->get('/spmi-audit', $query);
    }

    /**
     * Mengambil detail temuan audit SPMI atau daftar jika parameter array.
     */
    public function getSpmiAudit(int|string|array $idOrQuery = []): Response
    {
        if (is_array($idOrQuery)) {
            return $this->getSpmiAudits($idOrQuery);
        }

        return $this->get("/spmi-audit/{$idOrQuery}");
    }

    /**
     * Membuat temuan audit SPMI baru.
     */
    public function createSpmiAudit(array $data): Response
    {
        return $this->post('/spmi-audit', $data);
    }

    /**
     * Memperbarui data audit SPMI.
     */
    public function updateSpmiAudit(int|string $id, array $data): Response
    {
        return $this->put("/spmi-audit/{$id}", $data);
    }

    /**
     * Menghapus temuan audit SPMI.
     */
    public function deleteSpmiAudit(int|string $id): Response
    {
        return $this->delete("/spmi-audit/{$id}");
    }

    /**
     * Memperbarui tindak lanjut temuan audit SPMI.
     */
    public function updateTindakLanjutSpmi(int|string $id, array $data): Response
    {
        return $this->put("/spmi-audit/{$id}/tindak-lanjut", $data);
    }

    /*
    |--------------------------------------------------------------------------
    | Evidence SPMI Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar evidence SPMI (mendukung query project_id).
     *
     * @param  array<string, mixed>  $query
     */
    public function getEvidenceSpmi(array $query = []): Response
    {
        $res = $this->get('/evidence-spmi', $query);
        if ($res->status() === 404) {
            return $this->get('/spmi-evidence', $query);
        }

        return $res;
    }

    /**
     * Mengambil detail evidence SPMI berdasarkan ID.
     */
    public function getEvidenceSpmiDetail(int|string $id): Response
    {
        $res = $this->get("/evidence-spmi/{$id}");
        if ($res->status() === 404) {
            return $this->get("/spmi-evidence/{$id}");
        }

        return $res;
    }

    /**
     * Mengambil rekapitulasi evidence overview per project akreditasi (4 pilar + mapping tim + audit).
     */
    public function getEvidenceOverview(int|string $projectId): Response
    {
        return $this->get("/projects/{$projectId}/evidence-overview");
    }

    /**
     * Menyimpan atau memperbarui data evidence SPMI project (One-to-One updateOrCreate).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveEvidenceSpmi(array $data): Response
    {
        $res = $this->post('/evidence-spmi', $data);
        if ($res->status() === 404) {
            return $this->post('/spmi-evidence', $data);
        }

        return $res;
    }

    /**
     * Menyimpan evidence SPMI baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvidenceSpmi(array $data): Response
    {
        return $this->saveEvidenceSpmi($data);
    }

    /**
     * Memperbarui evidence SPMI.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEvidenceSpmi(int|string $id, array $data): Response
    {
        $res = $this->put("/evidence-spmi/{$id}", $data);
        if ($res->status() === 404 || $res->status() === 405) {
            return $this->saveEvidenceSpmi($data);
        }

        return $res;
    }

    /**
     * Menghapus evidence SPMI.
     */
    public function deleteEvidenceSpmi(int|string $id): Response
    {
        $res = $this->delete("/evidence-spmi/{$id}");
        if ($res->status() === 404) {
            return $this->delete("/spmi-evidence/{$id}");
        }

        return $res;
    }

    /*
    |--------------------------------------------------------------------------
    | Sarana & Prasarana Prodi Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar prasarana prodi.
     *
     * @param  array<string, mixed>  $query
     */
    public function getSarprasProdi(array $query = []): Response
    {
        return $this->get('/sarpras-prodi', $query);
    }

    /**
     * Mengambil detail prasarana prodi.
     */
    public function getSarprasProdiDetail(int|string $id): Response
    {
        return $this->get("/sarpras-prodi/{$id}");
    }

    /**
     * Menambahkan prasarana prodi.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSarprasProdi(array $data): Response
    {
        return $this->post('/sarpras-prodi', $data);
    }

    /**
     * Memperbarui data prasarana prodi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSarprasProdi(int|string $id, array $data): Response
    {
        return $this->put("/sarpras-prodi/{$id}", $data);
    }

    /**
     * Menghapus data prasarana prodi.
     */
    public function deleteSarprasProdi(int|string $id): Response
    {
        return $this->delete("/sarpras-prodi/{$id}");
    }

    /**
     * Mengambil daftar sarana prodi.
     *
     * @param  array<string, mixed>  $query
     */
    public function getSaranaProdi(array $query = []): Response
    {
        return $this->get('/sarana-prodi', $query);
    }

    /**
     * Mengambil detail sarana prodi.
     */
    public function getSaranaProdiDetail(int|string $id): Response
    {
        return $this->get("/sarana-prodi/{$id}");
    }

    /**
     * Menambahkan sarana prodi.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSaranaProdi(array $data): Response
    {
        return $this->post('/sarana-prodi', $data);
    }

    /**
     * Memperbarui data sarana prodi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSaranaProdi(int|string $id, array $data): Response
    {
        return $this->put("/sarana-prodi/{$id}", $data);
    }

    /**
     * Menghapus data sarana prodi.
     */
    public function deleteSaranaProdi(int|string $id): Response
    {
        return $this->delete("/sarana-prodi/{$id}");
    }

    /**
     * Menjalankan request API dan menormalkan respons menjadi array berpola success + data.
     *
     * @param  callable(): Response  $request
     * @return array<string, mixed>
     */
    protected function requestNormalizedArray(callable $request, string $fallbackMessage): array
    {
        try {
            $response = $request();
            $body = $response->json();

            if ($response->successful()) {
                if (is_array($body)) {
                    return [
                        'success' => (bool) ($body['success'] ?? true),
                        'data' => $body['data'] ?? $body,
                        'message' => $body['message'] ?? null,
                    ];
                }

                return [
                    'success' => true,
                    'data' => [],
                    'message' => null,
                ];
            }

            $message = is_array($body) && ! empty($body['message'])
                ? (string) $body['message']
                : $fallbackMessage;

            Log::warning('Akreditasi API request returned an unsuccessful response.', [
                'status' => $response->status(),
                'message' => $message,
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $message,
                'data' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Akreditasi API request failed: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'message' => $fallbackMessage,
                'data' => null,
            ];
        }
    }

    /**
     * Mengambil hasil perhitungan skor akhir project akreditasi.
     *
     * @return array<string, mixed>
     */
    public function getScoringResult(string|int $projectId): array
    {
        return $this->requestNormalizedArray(
            fn (): Response => $this->get("/projects/{$projectId}/scoring-result"),
            'Data hasil skor gagal dimuat dari server akreditasi.',
        );
    }

    /**
     * Mengambil ringkasan review project akreditasi.
     *
     * @return array<string, mixed>
     */
    public function getReviewSummary(string|int $projectId): array
    {
        return $this->requestNormalizedArray(
            fn (): Response => $this->get("/projects/{$projectId}/review-summary"),
            'Data ringkasan review gagal dimuat dari server akreditasi.',
        );
    }

    /**
     * Mengambil ringkasan komposit project akreditasi sebagai array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function getCompositeOverview(string|int $projectId): array
    {
        return $this->requestNormalizedArray(
            fn (): Response => $this->get("/projects/{$projectId}/composite-overview"),
            'Data composite overview gagal dimuat dari server akreditasi.',
        );
    }

    /**
     * Memperbarui penjelasan program studi pada self-assessment.
     *
     * Kontrak API memakai field `tanggapan_kaprodi`.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function updatePenjelasanProdi(string|int $assessmentId, array $payload): array
    {
        return $this->requestNormalizedArray(
            fn (): Response => $this->put("/self-assessment/{$assessmentId}/penjelasan-prodi", $payload),
            'Penjelasan program studi gagal disimpan ke server akreditasi.',
        );
    }

    /**
     * Fetch an arbitrary Kelompok 3 (Akreditasi) API URL with authenticated headers.
     */
    public function fetchExternalUrl(string $url, ?string $token = null): Response
    {
        return $this->http($token)->withoutRedirecting()->get($url);
    }
}
