<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KaprodiNarasiPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.akreditasi.base_url' => 'https://akreditasi.fayra.my.id']);
    }

    public function test_narasi_page_has_its_own_navbar_page_and_uses_project_indicators(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026', 'program_studi' => ['nama_prodi' => 'Teknik Informatika']],
                    ['id' => 43, 'nama_project' => 'Akreditasi Sistem Informasi 2026', 'program_studi' => ['nama_prodi' => 'Sistem Informasi']],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 11,
                        'id_indikator' => 11,
                        'kode_butir' => 'B',
                        'kode_indikator' => 'B',
                        'label' => 'Profil Unit Pengelola Program Studi / Analisis Internal',
                        'elemen_penilaian' => 'Profil Unit Pengelola Program Studi / Analisis Internal',
                        'nama_subkriteria' => 'Visi, Misi, Tujuan, dan Strategi',
                        'nama_kriteria' => 'Tata Kelola',
                        'perhitungan' => [
                            'mode' => 'auto',
                            'kategori' => 'rumus_khusus',
                            'status' => 'tersedia',
                            'rule' => 'Analisis Internal UPPS',
                            'kode_rule' => 'B',
                            'kode_butir' => 'B',
                            'sumber_kode' => 'kode_butir',
                            'elemen_penilaian' => 'Profil Unit Pengelola Program Studi / Analisis Internal',
                            'formula' => 'Skor = aspek terpenuhi / total aspek × bobot butir',
                            'sumber_data' => ['akreditasi'],
                            'field_input' => ['visi', 'misi'],
                            'threshold' => ['minimal' => 80],
                            'alasan' => null,
                            'catatan' => null,
                            'butuh_verifikasi_manual' => false,
                            'dapat_disimulasi' => false,
                        ],
                    ]],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk()
            ->assertSee('Pengaturan Narasi')
            ->assertSee('Akreditasi Informatika 2026')
            ->assertSee('Teknik Informatika')
            ->assertSee('Visi, Misi, Tujuan, dan Strategi')
            ->assertSee('Tata Kelola')
            ->assertSee('B — Profil Unit Pengelola Program Studi / Analisis Internal')
            ->assertSee('id="narasi-project"', false)
            ->assertSee('id="narrative-indicator"', false)
            ->assertSee('id="narasi-auto-template-panel"', false)
            ->assertSee('Kalimat otomatis (baca saja)')
            ->assertSee('Narasi PIC')
            ->assertSee('Bukti yang tercatat')
            ->assertSee('Tautan bukti PIC')
            ->assertSee('id="narrative-evidence-list"', false)
            ->assertSee('id="narrative-evidence-add"', false)
            ->assertSee('Kalimat dan bukti otomatis')
            ->assertSee('Muat ulang narasi')
            ->assertSee('Perhitungan per Indikator')
            ->assertSee('id="narrative-calculation-detail"', false)
            ->assertSee('id="narasi-perhitungan-data"', false);

        $content = $response->getContent();
        $this->assertStringContainsString('const narasiProjectId = "42";', $content);
        $this->assertStringContainsString('data-nama-subkriteria="Visi, Misi, Tujuan, dan Strategi"', $content);
        $this->assertStringContainsString('"mode":"auto"', $content);
        $this->assertStringContainsString('"kode_rule":"B"', $content);
        $this->assertStringContainsString('"formula":"Skor = aspek terpenuhi', $content);
        $this->assertStringContainsString('"sumber_data":["akreditasi"]', $content);
        $this->assertStringContainsString('"field_input":["visi","misi"]', $content);
        $this->assertStringNotContainsString('const compositeProjectId', $content);
        $this->assertStringNotContainsString('<option value="43" selected', $content);
        $this->assertStringContainsString('dd.textContent = value', $content);
        $this->assertStringContainsString('calculationDetail.appendChild(wrapper)', $content);
        $this->assertStringContainsString('function renderNarrativeEvidenceInputs', $content);
        $this->assertStringContainsString('function collectNarrativeEvidenceLinks', $content);
        $this->assertStringContainsString('data?.pic_evidences', $content);
        $this->assertStringContainsString('payload.evidences = collected.links', $content);
        $this->assertStringContainsString('+ Tambah tautan', $content);
        $this->assertStringContainsString('function narasiTemplateSentence', $content);
        $this->assertStringContainsString("autoSentence !== '' ? autoSentence : template.template_kalimat_otomatis", $content);
        $this->assertStringNotContainsString('return candidate === null ? JSON.stringify(value)', $content);
        $this->assertStringNotContainsString('return JSON.stringify(value);', $content);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/v1/projects/42/indicators')
            && $request->hasHeader('Authorization', 'Bearer kaprodi-token'));
    }

    public function test_narasi_page_renders_aspect_fields_from_api_without_placeholder(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026'],
                ],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 11,
                        'kode_butir' => '2.2.A',
                        'deskripsi_indikator' => 'Efektifitas pelaksanaan kegiatan',
                    ]],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $content = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]))
            ->assertOk()
            ->assertSee('id="narrative-aspects"', false)
            ->getContent();

        $this->assertStringContainsString('aspect.teks ?? aspect.teks_aspek', $content);
        $this->assertStringContainsString('aspect.nomor ?? aspect.nomor_aspek', $content);
        $this->assertStringContainsString("chips.push(['Status', status, narasiAspectStatusTone(status)])", $content);
        $this->assertStringContainsString("chips.push(['Skor', skor,", $content);
        $this->assertStringContainsString("chips.push(['Bobot', bobot,", $content);
        $this->assertStringContainsString('Belum ada aspek yang dikirim API untuk butir ini.', $content);
        $this->assertStringNotContainsString("?? aspect.aspek ?? '-'", $content);
    }

    public function test_narasi_page_shows_error_state_when_project_indicators_fail(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026']],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => false,
                'message' => 'Server error',
            ], 500),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/composite-overview' => Http::response([
                'success' => false,
                'message' => 'Server error',
            ], 500),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk()
            ->assertSee('Daftar indikator project tidak dapat dimuat (HTTP 500).')
            ->assertDontSee('id="narrative-indicator"', false)
            ->assertDontSee('id="narrative-text"', false);
    }

    public function test_narasi_page_shows_empty_state_without_invented_indicators(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026']],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => ['id_project' => 42, 'total' => 0, 'indikator' => []],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk()
            ->assertSee('Butir indikator pada project ini belum tersedia dari API.')
            ->assertDontSee('id="narrative-indicator"', false);

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/projects/42/composite-overview'));
    }

    public function test_narasi_page_falls_back_to_instrument_hierarchy_when_indicator_endpoint_missing(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026', 'id_instrumen' => 77]],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => false,
                'message' => 'Not found',
            ], 404),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/composite-overview' => Http::response([
                'success' => true,
                'data' => ['profil_project' => ['id' => 42, 'id_instrumen' => 77]],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/instrumen/77/hierarchy' => Http::response([
                'success' => true,
                'data' => [
                    'id_instrumen' => 77,
                    'kriteria' => [[
                        'kode' => 'K1',
                        'subkriteria' => [[
                            'kode_subkriteria' => 'SK-1.1',
                            'indikator' => [[
                                'id' => 11,
                                'kode_butir' => 'B',
                                'deskripsi_indikator' => 'Profil Unit Pengelola Program Studi',
                            ]],
                        ]],
                    ]],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk()
            ->assertSee('B — Profil Unit Pengelola Program Studi')
            ->assertDontSee('Daftar indikator project tidak dapat dimuat', false);
    }

    public function test_narasi_page_keeps_distinct_calculation_rules_per_indicator(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026']],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'total' => 3,
                    'indikator' => [
                        [
                            'id' => 11,
                            'kode_butir' => '2.2.A',
                            'label' => 'Dosen',
                            'perhitungan' => [
                                'mode' => 'auto',
                                'kategori' => 'rumus_khusus',
                                'status' => 'tersedia',
                                'rule' => 'Dosen homebase',
                                'kode_rule' => '2.2.A',
                                'formula' => 'Rumus 2.2.A',
                                'sumber_data' => ['pddikti'],
                                'field_input' => ['jumlah_dosen_homebase'],
                                'threshold' => 12,
                                'alasan' => null,
                                'butuh_verifikasi_manual' => false,
                                'dapat_disimulasi' => false,
                            ],
                        ],
                        [
                            'id' => 12,
                            'kode_butir' => '3.2.C',
                            'label' => 'Mahasiswa',
                            'perhitungan' => [
                                'mode' => 'auto',
                                'kategori' => 'rumus_khusus',
                                'status' => 'tersedia',
                                'rule' => 'Mahasiswa aktif',
                                'kode_rule' => '3.2.C',
                                'formula' => 'Rumus 3.2.C',
                                'sumber_data' => ['akreditasi', 'siakad'],
                                'field_input' => ['jumlah_mahasiswa_aktif'],
                                'threshold' => ['minimal' => 30],
                                'alasan' => null,
                                'butuh_verifikasi_manual' => true,
                                'dapat_disimulasi' => false,
                            ],
                        ],
                        [
                            'id' => 13,
                            'kode_butir' => '4.2.B',
                            'label' => 'Manual',
                            'perhitungan' => [
                                'mode' => 'manual',
                                'kategori' => null,
                                'status' => 'rule_tidak_cocok',
                                'rule' => null,
                                'kode_rule' => null,
                                'formula' => null,
                                'sumber_data' => [],
                                'field_input' => [],
                                'threshold' => null,
                                'alasan' => 'Deskripsi butir tidak cocok dengan rule otomatis.',
                                'butuh_verifikasi_manual' => true,
                                'dapat_disimulasi' => false,
                            ],
                        ],
                    ],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('"11":{"mode":"auto"', $content);
        $this->assertStringContainsString('"formula":"Rumus 2.2.A"', $content);
        $this->assertStringContainsString('"formula":"Rumus 3.2.C"', $content);
        $this->assertStringContainsString('"mode":"manual"', $content);
        $this->assertStringContainsString('"alasan":"Deskripsi butir tidak cocok dengan rule otomatis."', $content);
        $this->assertStringContainsString('"formula":null', $content);
        $this->assertStringNotContainsString('Rumus generik', $content);
        $this->assertStringContainsString('dd.textContent = value', $content);
    }

    public function test_narasi_page_shows_empty_state_when_calculation_is_missing(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika 2026']],
            ]),
            'https://akreditasi.fayra.my.id/api/v1/projects/42/indicators' => Http::response([
                'success' => true,
                'data' => [
                    'id_project' => 42,
                    'total' => 1,
                    'indikator' => [[
                        'id' => 11,
                        'kode_butir' => 'B',
                        'label' => 'Tanpa perhitungan',
                    ]],
                ],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('kaprodi.narasi', ['project_id' => 42]));

        $response->assertOk()
            ->assertSee('Perhitungan belum tersedia dari API untuk indikator ini.', false)
            ->assertSee('id="narasi-perhitungan-data">[]', false);

        $content = $response->getContent();
        $this->assertStringNotContainsString('"formula"', $content);
        $this->assertStringNotContainsString('"threshold"', $content);
    }
}
