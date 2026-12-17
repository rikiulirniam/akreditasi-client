<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewerDetailDynamicTest extends TestCase
{
    public function test_detail_uses_database_narrative_and_evidence(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 9,
                    'nama_project' => 'Project Penilaian Dinamis',
                    'status_project' => 'review',
                    'completed_indicators' => 0,
                    'total_indicators' => 1,
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 9,
                    'id_indikator' => 51,
                    'indikator' => ['id' => 51, 'kode_indikator' => '2.1.C.1'],
                ]],
            ]),
            '*/api/v1/projects/9/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 9,
                    'id_instrumen' => 1,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 51,
                        'id_indikator' => 51,
                        'kode_butir' => '2.1.C.1',
                        'kode_indikator' => '2.1.C.1',
                        'deskripsi_indikator' => 'Deskripsi indikator dari database.',
                        'kode_kriteria' => 'C',
                        'nama_kriteria' => 'Kriteria C',
                    ]],
                ],
            ]),
            '*/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/self-assessment*' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 88,
                    'id_indikator' => 51,
                    'id_rubrik' => 3,
                    'catatan_reviewer' => 'Catatan dari database.',
                    'status_verifikasi_bukti' => 'disetujui',
                ]],
            ]),
            '*/api/v1/projects/9/indicators/51/narasi-template' => Http::response([
                'success' => true,
                'data' => [
                    'narasi_lengkap' => 'Narasi lengkap dari database backend.',
                    'evidence' => [
                        'api' => [[
                            'link_evidence' => 'https://api.example.test/laporan-tahunan.pdf',
                            'created_at' => '2026-11-01',
                        ]],
                        'pic' => [[
                            'link_evidence' => 'https://drive.example.test/bukti-pic',
                            'created_at' => '2026-11-02',
                        ]],
                    ],
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'reviewer-token',
            'user' => ['id' => 77, 'nama' => 'Reviewer', 'role' => 'REVIEWER'],
        ])->get('/reviewer/penilaian/9')
            ->assertOk()
            ->assertSee('Deskripsi indikator dari database.')
            ->assertSee('Narasi lengkap dari database backend.')
            ->assertSee('https://api.example.test/laporan-tahunan.pdf')
            ->assertSee('https://drive.example.test/bukti-pic')
            ->assertSee('Catatan dari database.')
            ->assertDontSee('Dokumen contoh', false)
            ->assertDontSee('Indikator penilaian', false);
    }

    public function test_detail_shows_empty_state_when_narrative_api_has_no_data(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 9,
                    'nama_project' => 'Project Penilaian Dinamis',
                    'status_project' => 'review',
                    'completed_indicators' => 0,
                    'total_indicators' => 1,
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 9,
                    'id_indikator' => 51,
                    'indikator' => ['id' => 51, 'kode_indikator' => '2.1.C.1'],
                ]],
            ]),
            '*/api/v1/projects/9/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 9,
                    'id_instrumen' => 1,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 51,
                        'kode_butir' => '2.1.C.1',
                        'deskripsi_indikator' => 'Indikator tanpa narasi',
                    ]],
                ],
            ]),
            '*/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/self-assessment*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/projects/9/indicators/51/narasi-template' => Http::response([
                'success' => true,
                'data' => ['narasi_lengkap' => '', 'evidence' => ['api' => [], 'pic' => []]],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'reviewer-token',
            'user' => ['id' => 77, 'nama' => 'Reviewer', 'role' => 'REVIEWER'],
        ])->get('/reviewer/penilaian/9')
            ->assertOk()
            ->assertSee('Belum ada narasi untuk indikator ini.')
            ->assertSee('Belum ada bukti pendukung.')
            ->assertDontSee('Dokumen contoh', false);
    }

    public function test_detail_maps_tanggapan_kaprodi_and_assessment_level_evidence_status(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 9,
                    'nama_project' => 'Project Penilaian Dinamis',
                    'status_project' => 'review',
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [[
                    'id_project' => 9,
                    'id_indikator' => 51,
                ]],
            ]),
            '*/api/v1/projects/9/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 9,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 51,
                        'kode_butir' => '2.1.C.1',
                        'deskripsi_indikator' => 'Indikator dengan bukti tersimpan',
                    ]],
                ],
            ]),
            '*/api/v1/master/rubrik*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/self-assessment*' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 88,
                    'id_project' => 9,
                    'id_indikator' => 51,
                    'tanggapan_kaprodi' => 'Penjelasan prodi dari database backend.',
                    'status_verifikasi_bukti' => 'disetujui',
                ]],
            ]),
            '*/api/v1/projects/9/indicators/51/narasi-template' => Http::response([
                'success' => true,
                'data' => [
                    'narasi_lengkap' => 'Narasi dari database backend.',
                    'evidence' => [
                        'api' => [
                            ['link_evidence' => 'https://api.example.test/bukti-1.pdf', 'created_at' => '2026-11-01'],
                            ['link_evidence' => 'https://api.example.test/bukti-2.pdf', 'created_at' => '2026-11-02'],
                        ],
                        'pic' => [],
                    ],
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'reviewer-token',
            'user' => ['id' => 77, 'nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get('/reviewer/penilaian/9')
            ->assertOk()
            ->assertSee('Penjelasan prodi dari database backend.')
            ->assertSee('name="evidence_status[0]" value="Disetujui"', false)
            ->assertSee('name="evidence_status[1]" value="Disetujui"', false)
            ->assertDontSee('Masih ada bukti berstatus pending.');
    }
}
