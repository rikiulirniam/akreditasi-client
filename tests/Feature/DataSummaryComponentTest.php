<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DataSummaryComponentTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function kaprodiSession(array $extra = []): array
    {
        return array_merge([
            'access_token' => 'kaprodi-token',
            'user' => ['id' => 9, 'nama' => 'Kuwat', 'role' => 'KAPRODI'],
        ], $extra);
    }

    public function test_loading_state_is_rendered_on_dashboard(): void
    {
        Http::fake(fn () => Http::response(['success' => true, 'data' => []]));

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/dashboard?project_id=9')
            ->assertOk()
            ->assertSee('data-data-summary-root', false)
            ->assertSee('Memuat ringkasan data...', false)
            ->assertSee('data-role="loading"', false)
            ->assertSee('data-role="content" class="hidden space-y-5"', false)
            ->assertSee('/kaprodi/project/9/data-summary"', false)
            ->assertSee('data-field="mahasiswa.total_aktif"', false)
            ->assertSee('data-field="mahasiswa.source"', false)
            ->assertSee('data-field="dosen.total_dosen"', false)
            ->assertSee('data-field="dosen.dosen_tersertifikasi"', false)
            ->assertSee('data-field="dosen.total_s3_doktor"', false)
            ->assertSee('data-field="dosen.persentase_s3"', false)
            ->assertSee('data-field="tridharma.kerjasama_dudika_aktif"', false)
            ->assertSee('data-role="kpi-grid"', false)
            ->assertSee('data-card-field="mahasiswa.total_aktif"', false)
            ->assertSee('data-card-field="tridharma.kerjasama_dudika_aktif"', false)
            ->assertSee('data-detail-section', false)
            ->assertSee('data-role="empty"', false)
            ->assertSee('data-role="pending-message"', false)
            ->assertSee('data-role="error-message"', false)
            ->assertSee('Selengkapnya', false);
    }

    public function test_data_summary_is_not_rendered_on_project_detail(): void
    {
        Http::fake(fn () => Http::response(['success' => true, 'data' => []]));

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/project/detail/9')
            ->assertOk()
            ->assertDontSee('data-data-summary-root', false)
            ->assertDontSee('/kaprodi/project/9/data-summary"', false)
            ->assertDontSee('Memuat ringkasan data...', false);
    }

    public function test_component_uses_dom_api_and_only_contract_fields(): void
    {
        $source = (string) file_get_contents(resource_path('views/components/data-summary.blade.php'));

        $this->assertStringNotContainsString('innerHTML', $source);
        $this->assertStringContainsString('textContent', $source);
        $this->assertStringContainsString('hasValue', $source);
        $this->assertStringContainsString('data-card-field', $source);
        $this->assertStringContainsString('data-detail-section', $source);
        $this->assertStringContainsString('data-role="empty"', $source);
        $this->assertStringContainsString('fetch(', $source);
        $this->assertStringContainsString('Memuat ringkasan data...', $source);
        $this->assertStringContainsString('Menunggu integrasi:', $source);
        $this->assertStringContainsString('Ringkasan data tidak dapat dimuat.', $source);
        $this->assertStringContainsString('payload.success !== true', $source);
        $this->assertStringContainsString('toggleButton.addEventListener', $source);
        $this->assertStringContainsString('Ringkas', $source);
        $this->assertStringContainsString('Data tersedia', $source);
        $this->assertStringContainsString('Simulasi', $source);
        $this->assertStringContainsString('Data tidak tersedia', $source);

        foreach ([
            'guru_besar',
            'lektor_kepala',
            'lektor',
            'asisten_ahli',
            'dosen_tersertifikasi',
            'penelitian.total_kegiatan',
            'penelitian.melibatkan_mahasiswa',
            'penelitian.hibah_nasional_bima',
            'penelitian.hibah_internal_polines',
            'penelitian.hibah_internasional',
            'penelitian.mandiri',
            'pkm.total_kegiatan',
            'pkm.melibatkan_mahasiswa',
            'pkm.hibah_pkm_nasional',
            'pkm.hibah_internal',
            'pkm.hibah_internasional',
            'publikasi.jurnal_internasional_scopus',
            'publikasi.jurnal_nasional_sinta',
            'publikasi.prosiding_seminar_ieee',
            'publikasi.buku_isbn',
            'hki.paten_terdaftar',
            'hki.hak_cipta_program_komputer',
        ] as $field) {
            $this->assertStringContainsString($field, $source);
        }

        foreach (['lulusan', 'prestasi', 'sumber_data', 'project.tahun', 'daftar_dosen'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $source);
        }
    }

    public function test_proxy_forwards_success_payload_and_normalizes_pending_from_meta(): void
    {
        Http::fake([
            '*/api/v1/projects/9/data-summary' => Http::response([
                'success' => true,
                'message' => 'Ringkasan data akreditasi berhasil diambil',
                'data' => [
                    'project' => ['id' => 9, 'id_prodi' => 202, 'tahun' => 2026],
                    'prodi' => ['id' => 202, 'nama_prodi' => 'Teknik Informatika'],
                    'mahasiswa' => ['total_aktif' => 345, 'source' => 'akademik:/api/mahasiswa'],
                    'dosen' => [
                        'total_dosen' => 23,
                        'total_s3_doktor' => 5,
                        'persentase_s3' => '21.74%',
                        'dosen_tersertifikasi' => 19,
                        'jabatan_fungsional' => [
                            'guru_besar' => 1,
                            'lektor_kepala' => 6,
                            'lektor' => 11,
                            'asisten_ahli' => 5,
                        ],
                    ],
                    'tridharma' => [
                        'penelitian' => ['total_kegiatan' => 42, 'melibatkan_mahasiswa' => 35],
                        'pkm' => ['total_kegiatan' => 28, 'melibatkan_mahasiswa' => 24],
                        'publikasi' => ['jurnal_internasional_scopus' => 18],
                        'hki' => ['paten_terdaftar' => 3],
                        'kerjasama_dudika_aktif' => 15,
                    ],
                    'meta' => [
                        'is_simulation' => false,
                        'pending' => ['akademik:/api/tracer-study'],
                    ],
                ],
            ]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/project/9/data-summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.project.id', 9)
            ->assertJsonPath('data.project.id_prodi', 202)
            ->assertJsonPath('data.mahasiswa.total_aktif', 345)
            ->assertJsonPath('data.mahasiswa.source', 'akademik:/api/mahasiswa')
            ->assertJsonPath('data.dosen.total_dosen', 23)
            ->assertJsonPath('data.dosen.dosen_tersertifikasi', 19)
            ->assertJsonPath('data.tridharma.kerjasama_dudika_aktif', 15)
            ->assertJsonPath('data.meta.is_simulation', false)
            ->assertJsonPath('data.pending.0', 'akademik:/api/tracer-study');

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
            && str_contains($request->url(), '/api/v1/projects/9/data-summary'));
    }

    public function test_proxy_keeps_pending_string_from_contract(): void
    {
        Http::fake([
            '*/api/v1/projects/9/data-summary' => Http::response([
                'success' => true,
                'data' => [
                    'project' => ['id' => 9, 'id_prodi' => 202],
                    'mahasiswa' => ['total_aktif' => 0, 'source' => 'akademik:/api/mahasiswa'],
                    'dosen' => ['total_dosen' => 0],
                    'tridharma' => ['kerjasama_dudika_aktif' => 0],
                    'pending' => 'akademik:/api/prestasi',
                    'meta' => ['is_simulation' => true],
                ],
            ]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/project/9/data-summary')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pending', 'akademik:/api/prestasi')
            ->assertJsonPath('data.mahasiswa.total_aktif', 0)
            ->assertJsonPath('data.meta.is_simulation', true);
    }

    public function test_proxy_returns_backend_error_message(): void
    {
        Http::fake([
            '*/api/v1/projects/9/data-summary' => Http::response([
                'success' => false,
                'message' => 'Server akreditasi sedang gangguan.',
            ], 503),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/project/9/data-summary')
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Server akreditasi sedang gangguan.');
    }

    public function test_proxy_uses_default_error_message_when_backend_has_none(): void
    {
        Http::fake([
            '*/api/v1/projects/9/data-summary' => Http::response([], 500),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/project/9/data-summary')
            ->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Ringkasan data tidak dapat dimuat.')
            ->assertJsonPath('data', null);
    }

    public function test_proxy_rejects_non_kaprodi_session(): void
    {
        Http::fake();

        $this->withSession([
            'access_token' => 'dosen-token',
            'user' => ['id' => 3, 'nama' => 'Dosen', 'role' => 'DOSEN'],
        ])->get('/kaprodi/project/9/data-summary')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        Http::assertNothingSent();
    }
}
