<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewerProjectIndicatorsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.akreditasi.base_url' => 'https://akreditasi.example.test']);
    }

    public function test_detail_loads_indicators_from_project_id_endpoint_with_session_token(): void
    {
        $this->fakeProjectAndAssignment();
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/4/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 4,
                    'id_instrumen' => 7,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 61,
                        'id_indikator' => 61,
                        'kode_butir' => 'C.4.1.1',
                        'kode_indikator' => 'C.4.1.1',
                        'deskripsi_indikator' => 'Indikator dinamis dari endpoint project',
                        'elemen_penilaian' => 'Indikator dinamis dari endpoint project',
                        'parameter_penilaian' => 'Parameter dinamis dari endpoint project',
                        'kode_kriteria' => 'C4',
                        'nama_kriteria' => 'Kriteria Empat',
                    ]],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/projects/4/indicators/61/narasi-template' => Http::response([
                'success' => true,
                'data' => ['narasi_lengkap' => '', 'evidence' => ['api' => [], 'pic' => []]],
            ]),
        ]);

        $this->withSession($this->reviewerSession())
            ->get(route('reviewer.assessment-detail', ['projectId' => 4]))
            ->assertOk()
            ->assertSee('C.4.1.1')
            ->assertSee('Indikator dinamis dari endpoint project')
            ->assertSee('Parameter dinamis dari endpoint project')
            ->assertSee('reviewer-indicator-loading', false);

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://akreditasi.example.test/api/v1/projects/4/indicators'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer reviewer-token'));

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/v1/master/indikator'));
    }

    public function test_detail_shows_error_and_retry_button_when_indicators_endpoint_fails(): void
    {
        $this->fakeProjectAndAssignment();
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/4/indicators' => Http::response([
                'message' => 'Server indikator sedang gangguan.',
            ], 500),
            'https://akreditasi.example.test/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->reviewerSession())
            ->get(route('reviewer.assessment-detail', ['projectId' => 4]))
            ->assertOk()
            ->assertSee('Server indikator sedang gangguan.')
            ->assertSee('Coba muat ulang');
    }

    public function test_detail_shows_empty_state_when_project_has_no_indicators(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 4,
                    'nama_project' => 'Project tanpa indikator',
                    'status_project' => 'review',
                    'completed_indicators' => 0,
                    'total_indicators' => 0,
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/mapping-tim' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->reviewerSession())
            ->get(route('reviewer.assessment-detail', ['projectId' => 4]))
            ->assertOk()
            ->assertSee('Belum ada indikator untuk project ini')
            ->assertSee('Coba muat ulang')
            ->assertDontSee('Indikator penilaian', false);
    }

    public function test_detail_shows_error_state_when_indicators_endpoint_is_unreachable(): void
    {
        $this->fakeProjectAndAssignment();
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects/4/indicators' => Http::failedConnection(),
            'https://akreditasi.example.test/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->reviewerSession())
            ->get(route('reviewer.assessment-detail', ['projectId' => 4]))
            ->assertOk()
            ->assertSee('Tidak dapat terhubung ke server akreditasi saat memuat daftar indikator.')
            ->assertSee('Coba muat ulang');
    }

    public function test_detail_shows_all_project_indicators_even_when_mapping_is_partial(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 4,
                    'nama_project' => 'Project dengan mapping sebagian',
                    'status_project' => 'review',
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/mapping-tim' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 4,
                    'id_indikator' => 61,
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/projects/4/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 4,
                    'id_instrumen' => 7,
                    'total' => 3,
                    'indikator' => [
                        [
                            'id' => 61,
                            'kode_butir' => '1.1.A',
                            'deskripsi_indikator' => 'Indikator pertama dari project',
                            'nama_kriteria' => 'Kriteria Satu',
                        ],
                        [
                            'id' => 62,
                            'kode_butir' => '1.1.B',
                            'deskripsi_indikator' => 'Indikator kedua dari project',
                            'nama_kriteria' => 'Kriteria Satu',
                        ],
                        [
                            'id' => 63,
                            'kode_butir' => '1.1.C',
                            'deskripsi_indikator' => 'Indikator ketiga dari project',
                            'nama_kriteria' => 'Kriteria Satu',
                        ],
                    ],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/projects/4/indicators/*/narasi-template' => Http::response([
                'success' => true,
                'data' => ['narasi_lengkap' => '', 'evidence' => ['api' => [], 'pic' => []]],
            ]),
        ]);

        $this->withSession($this->reviewerSession())
            ->get(route('reviewer.assessment-detail', ['projectId' => 4]))
            ->assertOk()
            ->assertSee('Belum dinilai · 1/3')
            ->assertSee('1.1.A')
            ->assertSee('1.1.B')
            ->assertSee('1.1.C')
            ->assertSee(route('reviewer.assessment-detail', ['projectId' => 4, 'indikator' => 63]), false);
    }

    public function test_save_assessment_accepts_indicator_from_project_endpoint_not_in_mapping(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 4,
                    'nama_project' => 'Project dengan mapping sebagian',
                    'status_project' => 'review',
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/mapping-tim' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 4,
                    'id_indikator' => 61,
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/projects/4/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 4,
                    'total' => 3,
                    'indikator' => [
                        ['id' => 61, 'kode_butir' => '1.1.A', 'deskripsi_indikator' => 'Pertama'],
                        ['id' => 62, 'kode_butir' => '1.1.B', 'deskripsi_indikator' => 'Kedua'],
                        ['id' => 63, 'kode_butir' => '1.1.C', 'deskripsi_indikator' => 'Ketiga'],
                    ],
                ],
            ]),
            'https://akreditasi.example.test/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment' => static fn (HttpRequest $request) => $request['catatan_reviewer'] === 'Draf saat API gagal.'
                ? Http::response(['success' => false, 'message' => 'Gagal menyimpan penilaian.'], 503)
                : Http::response(['success' => true, 'data' => []]),
            'https://akreditasi.example.test/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->reviewerSession())
            ->post(route('reviewer.assessment-save', ['projectId' => 4, 'indicatorId' => 62]), [
                'score' => 3,
                'notes' => 'Penilaian indikator di luar mapping.',
            ])
            ->assertRedirect(route('reviewer.assessment-detail', ['projectId' => 4, 'indikator' => 63]));

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://akreditasi.example.test/api/v1/self-assessment'
            && $request->method() === 'POST'
            && $request['id_project'] === 4
            && $request['id_indikator'] === 62
            && $request['catatan_reviewer'] === 'Penilaian indikator di luar mapping.');

        $this->withSession($this->reviewerSession())
            ->post(route('reviewer.assessment-save', ['projectId' => 4, 'indicatorId' => 62]), [
                'score' => 2,
                'notes' => 'Draf saat API gagal.',
            ])
            ->assertRedirect(route('reviewer.assessment-detail', ['projectId' => 4, 'indikator' => 62]))
            ->assertSessionHasInput('score', 2)
            ->assertSessionHasInput('notes', 'Draf saat API gagal.');
    }

    public function test_penjelasan_prodi_posts_tanggapan_kaprodi_api_contract(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/self-assessment/9/penjelasan-prodi' => Http::response([
                'success' => true,
                'message' => 'Penjelasan program studi tersimpan.',
                'data' => ['id' => 9],
            ]),
        ]);

        $this->withSession($this->reviewerSession())
            ->post(route('reviewer.penjelasan-prodi', ['assessmentId' => 9]), [
                'tanggapan_kaprodi' => 'SK Kurikulum OBE 2024 dan Berita Acara DUDIKA sudah disematkan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'success');

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://akreditasi.example.test/api/v1/self-assessment/9/penjelasan-prodi'
            && $request->method() === 'PUT'
            && $request['tanggapan_kaprodi'] === 'SK Kurikulum OBE 2024 dan Berita Acara DUDIKA sudah disematkan.'
            && ! array_key_exists('penjelasan_prodi', $request->data()));
    }

    /** @return array<string, mixed> */
    private function reviewerSession(): array
    {
        return [
            'access_token' => 'reviewer-token',
            'user' => ['id' => 77, 'nama' => 'Reviewer', 'role' => 'REVIEWER'],
        ];
    }

    private function fakeProjectAndAssignment(): void
    {
        Http::fake([
            'https://akreditasi.example.test/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 4,
                    'nama_project' => 'Project Penilaian Endpoint',
                    'status_project' => 'review',
                    'completed_indicators' => 0,
                    'total_indicators' => 1,
                ]],
            ]),
            'https://akreditasi.example.test/api/v1/mapping-tim' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 4,
                    'id_user' => 77,
                    'id_indikator' => 61,
                    'indikator' => ['id' => 61, 'kode_indikator' => 'C.4.1.1'],
                ]],
            ]),
        ]);
    }
}
