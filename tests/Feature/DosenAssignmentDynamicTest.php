<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DosenAssignmentDynamicTest extends TestCase
{
    public function test_my_assignments_uses_database_api_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/dosen/my-assignments' => Http::response([
                'success' => true,
                'message' => 'Daftar penugasan dosen berhasil diambil.',
                'data' => [
                    [
                        'id_mapping' => 17,
                        'role' => 'PIC',
                        'id_project' => 2,
                        'nama_project' => 'Akreditasi Sarjana Teknik Informatika',
                        'id_indikator' => 9,
                        'kode_butir' => '2.1.B',
                        'deskripsi' => 'Butir dari database backend.',
                        'bobot' => 3,
                        'kalimat_otomatis' => [
                            'teks' => 'Kalimat otomatis dari database.',
                            'is_locked' => true,
                            'status' => 'otomatis',
                        ],
                        'narasi_pic' => 'Narasi PIC tersimpan.',
                        'can_edit' => ['narasi_pic' => true, 'link_evidence_pic' => true],
                        'has_bukti' => true,
                        'evidence' => [
                            'auto' => [],
                            'pic' => [
                                ['link' => 'https://drive.google.com/drive/folders/from-database'],
                                ['link_evidence' => 'https://drive.google.com/file/d/from-database-2'],
                            ],
                        ],
                    ],
                ],
                'meta' => ['total' => 1, 'id_user' => '55'],
            ], 200),
        ]);

        $response = $this->withSession([
            'user' => ['id' => 55, 'nama' => 'Dosen PIC', 'role' => 'DOSEN'],
            'access_token' => 'test-token',
        ])->get('/dosen/my-assignments');

        $response->assertOk()
            ->assertSee('2.1.B')
            ->assertSee('Butir dari database backend.')
            ->assertSee('https://drive.google.com/drive/folders/from-database')
            ->assertSee('id="tab-belum" aria-pressed="true"', false)
            ->assertSee('id="tab-semua" aria-pressed="false"', false)
            ->assertSee('style="display: none;"', false)
            ->assertSee('Narasi PIC tersimpan.')
            ->assertDontSee('sample-k11-vision')
            ->assertDontSee('Akreditasi LAM INFOKOM 2.1 Sarjana 2026', false)
            ->assertDontSee('disimpan ke sesi lokal', false);

        $content = $response->getContent();
        $this->assertStringContainsString('data-evidence-links=', (string) $content);
        $this->assertStringContainsString('https:\/\/drive.google.com\/file\/d\/from-database-2', (string) $content);
        $this->assertStringContainsString('function collectNarasiPicLinks', (string) $content);
        $this->assertStringContainsString('payload.evidences = collected.links', (string) $content);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/v1/dosen/my-assignments'));
    }

    public function test_my_assignments_renders_source_metadata_array_as_text(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/dosen/my-assignments' => Http::response([
                'success' => true,
                'message' => 'Daftar penugasan dosen berhasil diambil.',
                'data' => [
                    [
                        'id_mapping' => 18,
                        'role' => 'PIC',
                        'id_project' => 2,
                        'id_indikator' => 10,
                        'kode_butir' => '2.2.A',
                        'deskripsi' => 'Butir dengan sumber array.',
                        'kalimat_otomatis' => [
                            'teks' => 'Kalimat otomatis dengan sumber array.',
                            'is_locked' => true,
                            'status' => 'otomatis',
                            'sumber' => [
                                'penelitian' => ['available' => true, 'is_simulation' => false],
                                'pkm' => ['available' => false, 'is_simulation' => true],
                                'Akademik (K1)',
                            ],
                        ],
                        'narasi_pic' => '',
                        'can_edit' => ['narasi_pic' => true, 'link_evidence_pic' => true],
                        'has_bukti' => false,
                        'evidence' => ['auto' => [], 'pic' => []],
                    ],
                ],
                'meta' => ['total' => 1, 'id_user' => '55'],
            ], 200),
        ]);

        $this->withSession([
            'user' => ['id' => 55, 'nama' => 'Dosen PIC', 'role' => 'DOSEN'],
            'access_token' => 'test-token',
        ])->get('/dosen/my-assignments')
            ->assertOk()
            ->assertSee('Kalimat otomatis dengan sumber array.')
            ->assertSee('Sumber: penelitian, pkm, Akademik (K1)', false);
    }

    public function test_my_assignments_shows_empty_state_without_dummy_data(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/dosen/my-assignments' => Http::response([
                'success' => true,
                'message' => 'Daftar penugasan dosen berhasil diambil.',
                'data' => [],
                'meta' => ['total' => 0, 'id_user' => '77'],
            ], 200),
        ]);

        $this->withSession([
            'user' => ['id' => 77, 'nama' => 'Dosen Tanpa Tugas', 'role' => 'DOSEN'],
            'access_token' => 'test-token',
        ])->get('/dosen/my-assignments')
            ->assertOk()
            ->assertSee('Belum ada butir penugasan untuk Anda')
            ->assertDontSee('sample-k11-vision')
            ->assertDontSee('data-code="K1.1"', false)
            ->assertDontSee('disimpan ke sesi lokal', false);
    }

    public function test_my_assignments_displays_revision_notes_from_api_or_validation_overview(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/dosen/my-assignments' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id_mapping' => 21,
                        'role' => 'PIC',
                        'id_project' => 9,
                        'id_indikator' => 11,
                        'kode_butir' => '1.1.A',
                        'deskripsi' => 'Indikator dengan revisi langsung.',
                        'has_bukti' => true,
                        'status_validasi' => 'perlu_revisi',
                        'catatan_revisi' => 'Lengkapi SK tim penyusun visi misi.',
                        'evidence' => ['auto' => [], 'pic' => [['link' => 'https://drive.google.com/file/d/1']]],
                    ],
                    [
                        'id_mapping' => 22,
                        'role' => 'PIC',
                        'id_project' => 9,
                        'id_indikator' => 12,
                        'kode_butir' => '1.2.A',
                        'deskripsi' => 'Indikator revisi dari validation overview.',
                        'has_bukti' => true,
                        'evidence' => ['auto' => [], 'pic' => [['link' => 'https://drive.google.com/file/d/2']]],
                    ],
                ],
            ], 200),
            'https://akreditasi.fayra.my.id/api/v1/projects/9/validation-overview' => Http::response([
                'success' => true,
                'data' => [
                    'items' => [
                        [
                            'id_indikator' => 12,
                            'status' => 'perlu_revisi',
                            'catatan_revisi' => 'Tambahkan bukti notulensi rapat sosialisasi.',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->withSession([
            'user' => ['id' => 55, 'nama' => 'Dosen PIC', 'role' => 'DOSEN'],
            'access_token' => 'test-token',
        ])->get('/dosen/my-assignments')
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Catatan Revisi')
            ->assertSee('Lengkapi SK tim penyusun visi misi.')
            ->assertSee('Tambahkan bukti notulensi rapat sosialisasi.');
    }
}
