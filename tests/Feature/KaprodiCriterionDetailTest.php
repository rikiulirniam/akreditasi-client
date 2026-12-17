<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KaprodiCriterionDetailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.akreditasi.base_url' => 'https://akreditasi.example.test']);
    }

    private function kaprodiSession(): array
    {
        return [
            'access_token' => 'kaprodi-token',
            'user' => ['id' => 9, 'nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ];
    }

    public function test_project_detail_shows_criterion_name_and_clickable_cards(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/42/composite-overview' => Http::response([
                'success' => true,
                'data' => [
                    'profil_project' => [
                        'id' => 42,
                        'id_instrumen' => 7,
                        'nama_project' => 'Akreditasi Informatika 2026',
                        'program_studi' => ['nama_prodi' => 'Teknik Informatika'],
                        'status_project' => 'in_progress',
                        'tahun_target_submit' => 2026,
                        'versi_instrumen' => ['nomor_versi' => '2.1'],
                        'jenjang' => ['nama_jenjang' => 'Sarjana'],
                        'jenis_instrumen' => ['nama_jenis' => 'APS'],
                    ],
                    'progress' => [
                        'kriteria' => 1,
                        'total_indikator' => 2,
                        'indikator_terisi_bukti' => 1,
                        'progres_total_persen' => 50,
                    ],
                    'progress_9_kriteria' => [[
                        'id' => 1,
                        'kode_kriteria' => '1',
                        'nama_kriteria' => 'Budaya Mutu',
                        'total_indikator' => 2,
                        'indikator_terisi_bukti' => 1,
                        'progres_persen' => 50,
                    ]],
                    'ringkasan_evidence_per_kriteria' => [[
                        'id_kriteria' => 1,
                        'kode_kriteria' => '1',
                        'nama_kriteria' => 'Budaya Mutu',
                        'jumlah_evidence' => 1,
                        'total_indikator' => 2,
                    ]],
                    'simulasi_skor' => ['total_skor' => 1.5, 'predikat' => 'Baik'],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession($this->kaprodiSession())
            ->get(route('kaprodi.project.detail', 42));

        $response->assertOk()
            ->assertSee('Kriteria 1 - Budaya Mutu')
            ->assertSee('data-criterion-code="1"', false)
            ->assertSee('aria-label="Lihat daftar indikator Kriteria 1 - Budaya Mutu"', false)
            ->assertSee('Lihat indikator', false)
            ->assertDontSee('&quot;nama_kriteria&quot;', false)
            ->assertDontSee('[&quot;Budaya Mutu&quot;]', false);
    }

    public function test_project_indicators_endpoint_returns_indicator_rows_with_evidence_status(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'id_instrumen' => 7,
                    'total' => 2,
                    'indikator' => [
                        [
                            'id' => 101,
                            'kode_butir' => '1.1.A',
                            'elemen_penilaian' => 'Dokumen kebijakan budaya mutu',
                            'kode_kriteria' => '1',
                            'nama_kriteria' => 'Budaya Mutu',
                        ],
                        [
                            'id' => 202,
                            'kode_butir' => '2.1.A',
                            'elemen_penilaian' => 'Dokumen relevansi pendidikan',
                            'kode_kriteria' => '2',
                            'nama_kriteria' => 'Relevansi Pendidikan',
                        ],
                    ],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/projects/42/validation-overview' => Http::response([
                'success' => true,
                'data' => [
                    'project_id' => 42,
                    'items' => [
                        [
                            'id_indikator' => 101,
                            'bukti' => [
                                ['nama' => 'Bukti API', 'url' => 'https://api.example.test/a', 'sumber' => 'api'],
                                ['nama' => 'Bukti PIC', 'url' => 'https://drive.example.test/b', 'sumber' => 'pic'],
                                ['nama' => 'Bukti PIC', 'url' => 'https://drive.example.test/c', 'sumber' => 'pic'],
                            ],
                        ],
                        ['id_indikator' => 202, 'bukti' => []],
                    ],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession($this->kaprodiSession())
            ->getJson(route('kaprodi.project.indicators', ['id' => 42, 'kriteria' => '1']));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.kriteria', '1')
            ->assertJsonPath('data.evidence_error', false)
            ->assertJsonPath('data.indikator.0.id', '101')
            ->assertJsonPath('data.indikator.0.kode', '1.1.A')
            ->assertJsonPath('data.indikator.0.judul', 'Dokumen kebijakan budaya mutu')
            ->assertJsonPath('data.indikator.0.jumlah_bukti', 3)
            ->assertJsonPath('data.indikator.0.status_terisi', true)
            ->assertJsonPath('data.indikator.0.kriteria_label', 'Kriteria 1 - Budaya Mutu');

        $indicator = $response->json('data.indikator.0');
        $this->assertStringContainsString('indikator=101', $indicator['narasi_url']);
        $this->assertStringContainsString('project_id=42', $indicator['narasi_url']);
        $this->assertStringContainsString('indikator=101', $indicator['penilaian_url']);

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/indicators/101/evidence'));
    }

    public function test_project_indicators_endpoint_returns_clear_empty_state_for_unknown_criterion(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => ['id_project' => 42, 'total' => 0, 'indikator' => []],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->getJson(route('kaprodi.project.indicators', ['id' => 42, 'kriteria' => '9']))
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.indikator', []);
    }

    public function test_project_indicators_endpoint_marks_unavailable_evidence_instead_of_guessing(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 101,
                        'kode_butir' => '1.1.A',
                        'deskripsi_indikator' => 'Dokumen kebijakan budaya mutu',
                        'kode_kriteria' => '1',
                        'nama_kriteria' => 'Budaya Mutu',
                    ]],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/projects/42/validation-overview' => Http::response([
                'message' => 'Gangguan server bukti',
            ], 500),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->getJson(route('kaprodi.project.indicators', ['id' => 42, 'kriteria' => '1']))
            ->assertOk()
            ->assertJsonPath('data.evidence_error', true)
            ->assertJsonPath('data.indikator.0.jumlah_bukti', null)
            ->assertJsonPath('data.indikator.0.status_terisi', null);
    }

    public function test_project_indicators_endpoint_reports_upstream_failure(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/42/indicators' => Http::response([
                'message' => 'Server indikator sedang gangguan.',
            ], 500),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->getJson(route('kaprodi.project.indicators', ['id' => 42, 'kriteria' => '1']))
            ->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Server akreditasi sedang bermasalah. Silakan coba kembali.');
    }

    public function test_reviewer_navigation_shows_criterion_name_from_api(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 9,
                    'nama_project' => 'Akreditasi Teknik Informatika',
                    'status_project' => 'review',
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
            'https://akreditasi.example.test/api/v1/projects/9/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 9,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 51,
                        'kode_butir' => '1.1.A',
                        'deskripsi_indikator' => 'Dokumen budaya mutu',
                        'kode_kriteria' => '1',
                        'nama_kriteria' => 'Budaya Mutu',
                    ]],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/projects/9/indicators/51/narasi-template' => Http::response([
                'success' => true,
                'data' => ['narasi_lengkap' => '', 'evidence' => ['api' => [], 'pic' => []]],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession([
            'access_token' => 'reviewer-token',
            'user' => ['id' => 77, 'nama' => 'Reviewer', 'role' => 'REVIEWER'],
        ])->get(route('reviewer.assessment-detail', ['projectId' => 9]))
            ->assertOk()
            ->assertSee('Kriteria 1 - Budaya Mutu')
            ->assertDontSee('Kriteria 1 - Kriteria 1');
    }
}
