<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AkreditasiIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.akreditasi.base_url' => 'https://akreditasi.fayra.my.id']);
    }

    public function test_superadmin_dashboard_renders_live_data_successfully(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama_project' => 'Project Akreditasi RPL 2026', 'status_project' => 'draft'],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/lembaga-akreditasi*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama_lembaga' => 'LAM-INFOKOM'],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/versi-instrumen*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nomor_versi' => '2.1', 'status_aktif' => true],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/kriteria*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'kode_kriteria' => 'K-1', 'nama_kriteria' => 'Visi, Misi, Tujuan, dan Strategi'],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/indikator*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'kode_indikator' => 'IND-1.1.1',
                        'deskripsi_indikator' => 'Kesesuaian VMTS',
                        'subkriteria' => ['kode_subkriteria' => 'SK-1.1'],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/standar-mutu*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'kode_standar' => 'STD-01', 'nama_standar' => 'Standar VMTS'],
                ],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'admin-token',
            'user' => ['nama' => 'Superadmin', 'role' => 'SUPERADMIN'],
        ])->get(route('akreditasi.superadmin.dashboard'));

        $response->assertOk()
            ->assertSee('Selamat datang, Superadmin')
            ->assertSee('Lembaga Akreditasi')
            ->assertSee('Total Kriteria')
            ->assertSee('Project Akreditasi')
            ->assertSee(route('akreditasi.superadmin.instrumen_aktif'), false)
            ->assertSee(route('akreditasi.superadmin.bukti_dokumen'), false)
            ->assertSee('IND-1.1.1');
    }

    public function test_superadmin_lembaga_akreditasi_displays_live_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/master/lembaga-akreditasi*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'nama_lembaga' => 'LAM-INFOKOM',
                        'keterangan' => 'Lembaga Akreditasi Mandiri Informatika',
                        'versi_instrumen' => [
                            ['id' => 1, 'nomor_versi' => '2.1'],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'admin-token',
            'user' => ['nama' => 'Superadmin', 'role' => 'SUPERADMIN'],
        ])->get(route('akreditasi.superadmin.lembaga_akreditasi'));

        $response->assertOk()
            ->assertSee('LAM-INFOKOM')
            ->assertSee('Lembaga Akreditasi Mandiri Informatika')
            ->assertSee('v2.1');
    }

    public function test_superadmin_versi_instrumen_and_instrumen_hierarchy_displays_live_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/master/lembaga-akreditasi*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'nama_lembaga' => 'LAM-INFOKOM',
                    'keterangan' => 'Lembaga Akreditasi Mandiri Informatika',
                    'versi_instrumen' => [
                        ['id' => 1, 'nomor_versi' => '2.1', 'status_aktif' => true, 'keterangan' => 'Standar 2026'],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/versi-instrumen*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'id_lembaga' => 1, 'nomor_versi' => '2.1', 'status_aktif' => true],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/instrumen*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 'INS-001',
                        'id_versi_instrumen' => 1,
                        'jenis_instrumen' => ['nama_jenis' => 'Unggul'],
                        'jenjang' => ['nama_jenjang' => 'Sarjana'],
                        'versi_instrumen' => [
                            'id' => 1,
                            'nomor_versi' => '2.1',
                            'lembaga' => ['id' => 1, 'nama_lembaga' => 'LAM-INFOKOM'],
                        ],
                    ],
                ],
            ]),
        ]);

        // Level 2: Versi Instrumen
        $responseVersi = $this->withSession([
            'access_token' => 'admin-token',
            'user' => ['nama' => 'Superadmin', 'role' => 'SUPERADMIN'],
        ])->get(route('akreditasi.superadmin.versi_instrumen', 1));

        $responseVersi->assertOk()
            ->assertSee('LAM-INFOKOM')
            ->assertSee('v2.1')
            ->assertSee('Daftar Versi Instrumen');

        // Level 3: Instrumen untuk versi tertentu
        $responseInstrumen = $this->withSession([
            'access_token' => 'admin-token',
            'user' => ['nama' => 'Superadmin', 'role' => 'SUPERADMIN'],
        ])->get(route('akreditasi.superadmin.instrumen', ['lembagaId' => 1, 'versiId' => 1]));

        $responseInstrumen->assertOk()
            ->assertSee('LAM-INFOKOM')
            ->assertSee('v2.1')
            ->assertSee('Daftar Instrumen')
            ->assertSee('Unggul');
    }

    public function test_superadmin_kriteria_displays_live_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/master/kriteria*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'kode_kriteria' => 'K-1',
                        'nama_kriteria' => 'Visi, Misi, Tujuan, dan Strategi',
                        'subkriteria' => [
                            ['id' => 1, 'kode_subkriteria' => 'SK-1.1'],
                        ],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/versi-instrumen*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/instrumen*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 'INS-001',
                    'jenis_instrumen' => ['nama_jenis' => 'Unggul'],
                    'jenjang' => ['nama_jenjang' => 'Sarjana'],
                    'versi_instrumen' => [
                        'lembaga' => ['id' => 1, 'nama_lembaga' => 'LAM-INFOKOM'],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/lembaga-akreditasi*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'nama_lembaga' => 'LAM-INFOKOM',
                    'keterangan' => 'Lembaga Akreditasi Mandiri Informatika',
                ],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'admin-token',
            'user' => ['nama' => 'Superadmin', 'role' => 'SUPERADMIN'],
        ])->get(route('akreditasi.superadmin.kriteria', ['lembagaId' => 1, 'instrumenId' => 'INS-001']));

        $response->assertOk()
            ->assertSee('K-1')
            ->assertSee('Visi, Misi, Tujuan, dan Strategi')
            ->assertSee('1 Subkriteria');
    }

    public function test_kaprodi_project_page_renders_and_handles_creation(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'nama_project' => 'Project Akreditasi RPL 2026',
                        'tahun_target_submit' => 2026,
                        'status_project' => 'draft',
                        'jenjang' => ['nama_jenjang' => 'S1'],
                        'jenis_instrumen' => ['nama_jenis' => 'APS'],
                        'versi_instrumen' => [
                            'nomor_versi' => '2.1',
                            'lembaga' => ['nama_lembaga' => 'LAM INFOKOM'],
                        ],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/lembaga-akreditasi*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/versi-instrumen*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'Kaprodi', 'id_prodi' => 1],
        ])->get(route('kaprodi.project'));

        $response->assertOk()
            ->assertSee('Dashboard Project Akreditasi')
            ->assertSee('Project Akreditasi RPL 2026')
            ->assertSee('v2.1')
            ->assertSee('Kesiapan')
            ->assertSee('openReadinessModal(1')
            ->assertSee('modal-readiness-check')
            ->assertSee('Simulasi SDM')
            ->assertSee('openScoringSimulationModal(1')
            ->assertSee('modal-scoring-simulation');
    }

    public function test_kaprodi_project_stats_calculates_draft_and_selesai_accurately(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama_project' => 'Project 1', 'status_project' => 'Draft', 'tahun_target_submit' => 2026],
                    ['id' => 2, 'nama_project' => 'Project 2', 'status_project' => 'On Progress', 'tahun_target_submit' => 2026],
                    ['id' => 3, 'nama_project' => 'Project 3', 'status_project' => 'Selesai', 'tahun_target_submit' => 2026],
                    ['id' => 4, 'nama_project' => 'Project 4', 'status_project' => 'Draft', 'tahun_target_submit' => 2026],
                    ['id' => 5, 'nama_project' => 'Project 5', 'status_project' => 'On Progress', 'tahun_target_submit' => 2026],
                    ['id' => 6, 'nama_project' => 'Project 6', 'status_project' => 'Draft', 'tahun_target_submit' => 2026],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'Kaprodi', 'id_prodi' => 1],
        ])->get(route('kaprodi.project'));

        $response->assertOk();
        $stats = $response->viewData('stats');
        $this->assertEquals(6, $stats['total']);
        $this->assertEquals(3, $stats['draft']);
        $this->assertEquals(2, $stats['in_progress']);
        $this->assertEquals(1, $stats['selesai']);
        $response->assertSee('1 Selesai');
    }

    public function test_kaprodi_project_detail_loads_chosen_project_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects/5' => Http::response([
                'success' => false,
                'message' => 'Not found',
            ], 404),
            'https://akreditasi.fayra.my.id/api/v1/projects*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'nama_project' => 'Akreditasi TRK 2026',
                        'status_project' => 'Draft',
                        'tahun_target_submit' => 2026,
                        'jenjang' => ['nama_jenjang' => 'D4'],
                        'jenis_instrumen' => ['nama_jenis' => 'APS'],
                        'versi_instrumen' => ['nomor_versi' => '2.1', 'lembaga' => ['nama_lembaga' => 'LAM INFOKOM']],
                    ],
                    [
                        'id' => 5,
                        'nama_project' => 'Akreditasi Sarjana Terapan Rekayasa Perangkat Lunak 2026',
                        'status_project' => 'On Progress',
                        'tahun_target_submit' => 2026,
                        'jenjang' => ['nama_jenjang' => 'Sarjana Terapan'],
                        'jenis_instrumen' => ['nama_jenis' => 'APS Unggul'],
                        'versi_instrumen' => ['nomor_versi' => '2.1', 'lembaga' => ['nama_lembaga' => 'LAM INFOKOM']],
                    ],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/master/*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'Kaprodi', 'id_prodi' => 1],
        ])->get(route('kaprodi.project.detail', 5));

        $response->assertOk();
        $project = $response->viewData('project');
        $this->assertEquals(5, $project['id']);
        $this->assertEquals('Akreditasi Sarjana Terapan Rekayasa Perangkat Lunak 2026', $project['nama_project']);
        $this->assertEquals('On Progress', $project['status_project']);
        $response->assertSee('Akreditasi Sarjana Terapan Rekayasa Perangkat Lunak 2026')
            ->assertSee('On Progress');
    }
}
