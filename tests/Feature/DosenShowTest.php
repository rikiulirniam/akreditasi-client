<?php

namespace Tests\Feature;

use App\Services\TridharmaService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DosenShowTest extends TestCase
{
    public function test_dosen_detail_page_loads_successfully_with_mockup_data(): void
    {
        // Mock remote Tridharma API call with relations data
        Http::fake([
            '*/dosen/1*' => Http::response([
                'success' => true,
                'data' => [
                    'id_dosen' => 1,
                    'nama_dosen' => 'Dr. Budi Santoso, M. Kom.',
                    'nidn' => '0015088501',
                    'status_dosen' => 'Aktif',
                    'status_keaktifan' => 'Aktif',
                    'email' => 'Budisantoso@gmail.com',
                    'sertifikasi' => 'https://drive.google.com/test-cert',
                    'jabatan' => ['nama_jabatan' => 'Lektor Kepala'],
                    'jurusan' => 'Teknik Elektro',
                    'prodi' => 'D4 - Teknologi Rekayasa Komputer',
                    'penelitian' => [
                        [
                            'judul' => 'Sistem Prediksi Harga Komoditas Pangan Jawa Tengah dengan LSTM',
                            'tahun' => 2024,
                            'peran' => 'Ketua Pengusul',
                            'skema' => 'Penelitian Terapan Unggulan Perguruan Tinggi',
                            'anggota' => 'Ahmad Dahlan, Siti Nurhaliza',
                            'link' => 'https://drive.google.com/penelitian-1',
                        ],
                    ],
                    'pkm' => [
                        [
                            'judul' => 'SISTEM KEAMANAN LINGKUNGAN BERBASIS INTERNET OF THING (IOT)',
                            'tahun' => 2023,
                            'peran' => 'Ketua Pengusul',
                            'skema' => 'Pemberdayaan Kemitraan Masyarakat',
                            'anggota' => 'Riko Kurniawan',
                            'link' => 'https://drive.google.com/pkm-1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.show', 1));

        $response->assertStatus(200);
        $response->assertSee('<title>Detail Dosen - Portal Akreditasi</title>', false);
        $response->assertDontSee('<title><a href', false);
        $response->assertSee('Dosen');
        $response->assertSee('Detail dosen');
        $response->assertSee('Tambah Pendidikan');
        $response->assertSee(route('pendidikan.index', ['id_dosen' => 1]), false);
        $response->assertSee('Dr. Budi Santoso, M. Kom.');
        $response->assertSee('Lektor Kepala');
        $response->assertSee('Teknik Elektro');
        $response->assertSee('D4 - Teknologi Rekayasa Komputer');
        $response->assertSee('Budisantoso@gmail.com');
        $response->assertSee('Aktif');
        $response->assertSee('Lihat sertifikasi');
        $response->assertSee(e(route('sertifikasi.index', ['tipe_pemilik' => 'dosen', 'id_dosen' => 1])), false);
        $response->assertSee('Penelitian');
        $response->assertSee('HaKI');
        $response->assertSee('Riwayat Pendidikan');
        $response->assertSee('Pengabdian Kepada Masyarakat');
        $response->assertSee('Sistem Prediksi Harga Komoditas Pangan Jawa Tengah dengan LSTM');
        $response->assertSee('SISTEM KEAMANAN LINGKUNGAN BERBASIS INTERNET OF THING (IOT)');
    }

    public function test_dosen_detail_page_renders_empty_states_when_no_relations_exist(): void
    {
        Http::fake([
            '*/dosen/99*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 99,
                    'nama_dosen' => 'Dosen Tanpa Relasi',
                    'nidn' => '1234567890',
                    'status_dosen' => 'Aktif',
                    'status_keaktifan' => 'Aktif',
                    'email' => 'tanpa.relasi@example.com',
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.show', 99));

        $response->assertStatus(200);
        $response->assertSee('Belum ada data penelitian.');
        $response->assertSee('Belum ada data pengabdian kepada masyarakat.');
        $response->assertSee('Belum ada riwayat pendidikan.');
        $response->assertSee('Belum ada data luaran.');
    }

    public function test_dosen_detail_page_handles_array_relations_without_htmlspecialchars_error(): void
    {
        // Mock API response where relational fields are returned as nested arrays/objects
        Http::fake([
            '*/dosen/2*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 2,
                    'nama_dosen' => 'Prof. Dr. Ir. Siti Aminah, M.T.',
                    'nidn' => '0023098102',
                    'status_dosen' => ['nama' => 'Aktif'],
                    'status_keaktifan' => 'Aktif',
                    'email' => 'siti.aminah@polines.ac.id',
                    'sertifikasi' => ['url' => 'https://drive.google.com/siti-cert'],
                    'jabatan' => ['id_jabatan' => 2, 'nama_jabatan' => 'Guru Besar'],
                    'bidang_keahlian' => [
                        ['id_bidang_keahlian' => 5, 'nama_bidang' => 'Teknik Elektro Industri'],
                    ],
                    'jurusan' => ['id_jurusan' => 3, 'nama_jurusan' => 'Teknik Elektro'],
                    'prodi' => ['id_prodi' => 1, 'nama_prodi' => 'D4 - Teknologi Rekayasa Komputer'],
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.show', 2));

        $response->assertStatus(200);
        $response->assertSee('Prof. Dr. Ir. Siti Aminah, M.T.');
        $response->assertSee('Guru Besar');
        $response->assertSee('Teknik Elektro');
        $response->assertSee('D4 - Teknologi Rekayasa Komputer');
    }

    public function test_dosen_index_page_handles_array_fields_without_error(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [
                        [
                            'id_dosen' => 1,
                            'nama_dosen' => 'Dr. Budi Santoso, M. Kom.',
                            'nidn' => '0015088501',
                            'status_dosen' => ['status' => 'DTPS'],
                            'status_keaktifan' => 'Aktif',
                            'email' => 'Budisantoso@gmail.com',
                            'sertifikasi' => ['url' => 'https://drive.google.com'],
                        ],
                    ],
                    'total' => 1,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.index'));

        $response->assertStatus(200);
        $response->assertSee('Dr. Budi Santoso, M. Kom.');
        $response->assertSee('0015088501');
    }

    public function test_dosen_create_form_offers_unique_higher_education_options_without_edit_form(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response([
                'data' => [
                    ['id_pendidikan' => 1, 'nama_pendidikan' => 'S2'],
                    ['id_pendidikan' => 2, 'nama_pendidikan' => 'S2'],
                    ['id_pendidikan' => 3, 'nama_pendidikan' => 'S3'],
                    ['id_pendidikan' => 4, 'nama_pendidikan' => 'S1'],
                ],
            ], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'id="createPendidikanSelect"'));
        $this->assertSame(1, substr_count($html, '>S2</option>'));
        $this->assertSame(1, substr_count($html, '>S3</option>'));
        $this->assertSame(1, substr_count($html, '>S1</option>'));
        $this->assertStringNotContainsString('editPendidikanSelect', $html);
        $this->assertStringNotContainsString('editDosenModal', $html);
    }

    public function test_dosen_index_shows_empty_state_inside_the_table_and_keeps_page_actions_available(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.index'));

        $response->assertOk()
            ->assertSee('Belum ada data dosen')
            ->assertSee('id="dosen-table" class="w-full min-w-262.5 table-fixed text-left border-collapse"', false)
            ->assertSee('mt-7 min-w-0 overflow-x-auto', false)
            ->assertSee('openImportModalBtnTable')
            ->assertSee('openCreateModalBtnTable')
            ->assertSee('name="jurusan"', false)
            ->assertSee('name="prodi"', false)
            ->assertSee('stroke="currentColor"', false)
            ->assertSee('style="background-color: #0F294A; color: #FFFFFF;"', false)
            ->assertSee('lg:flex-nowrap', false)
            ->assertSee('Download Template Excel');

        $html = $response->getContent();
        $toolbar = substr($html, 0, strpos($html, '<div class="mt-7 min-w-0 overflow-x-auto"'));
        $this->assertStringNotContainsString('Download Template Excel', $toolbar);
        $this->assertStringContainsString('bg-amber-400', $html);
        $this->assertStringContainsString('hover:bg-amber-500', $html);
    }

    public function test_dosen_index_passes_search_status_and_status_keaktifan_to_remote_api(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => [
                'nama' => 'Kuwat',
                'role' => 'Kaprodi',
                'email' => 'kuwat@example.com',
            ],
        ])->get(route('dosen.index', [
            'search' => 'Budi',
            'status' => 'DTPS',
            'status_keaktifan' => 'Cuti',
        ]));

        $response->assertStatus(200);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/dosen')) {
                return false;
            }
            $query = [];
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['search'] ?? null) === 'Budi'
                && ($query['status'] ?? null) === 'DTPS'
                && ($query['status_keaktifan'] ?? null) === 'Cuti';
        });
    }

    public function test_dosen_index_ignores_invalid_status_keaktifan_filter(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index', ['status_keaktifan' => 'Pensiun']))->assertOk();

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), '/dosen')) {
                return false;
            }
            $query = [];
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ! array_key_exists('status_keaktifan', $query);
        });
    }

    public function test_jabatan_and_education_controls_are_available_in_create_form_only(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [[
                        'id_dosen' => 10,
                        'nama_dosen' => 'Dosen Uji',
                        'nidn' => '0012345678',
                        'status_dosen' => 'DTPS',
                        'status_keaktifan' => 'Aktif',
                        'email' => 'dosen@example.com',
                        'id_jabatan' => 4,
                        'id_pendidikan' => 6,
                    ]],
                    'total' => 1,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ]),
            '*/jabatan-akademik*' => Http::response([
                'data' => [['id_jabatan' => 4, 'nama_jabatan' => 'Lektor']],
            ]),
            '*/pendidikan*' => Http::response(['data' => []]),
            '*/bidang-keahlian*' => Http::response(['data' => []]),
        ]);

        foreach (['Admin', 'Administrator', 'reviewer', 'Kaprodi'] as $role) {
            $response = $this->withSession([
                'access_token' => 'dummy-token',
                'user' => ['nama' => 'Pengguna', 'role' => $role],
            ])->get(route('dosen.index'));

            $response->assertOk()
                ->assertSee('Jabatan Akademik')
                ->assertSee('id="createJabatanSelect"', false)
                ->assertSee('Lektor');
        }

        $dosenResponse = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Dosen', 'id_dosen' => 10, 'role' => 'Dosen'],
        ])->get(route('dosen.index'));

        $dosenResponse->assertRedirect(route('dosen.show', 10));

        $response->assertSee('id="createPendidikanSelect"', false)
            ->assertDontSee('editDosenModal')
            ->assertDontSee('edit-dosen-btn');
    }

    public function test_dosen_index_maps_nested_jabatan_and_serdos_records_from_api(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [[
                        'id_dosen' => 12,
                        'nama_dosen' => 'Dosen Jabatan Baru',
                        'nidn' => '0012001200',
                        'status_dosen' => 'DTPS',
                        'status_keaktifan' => 'Cuti',
                        'email' => 'dosen@example.com',
                        'jabatan_akademik' => [
                            'id_jabatan' => 8,
                            'nama_jabatan' => 'Guru Besar',
                        ],
                        'pendidikan_terakhir' => 'S3',
                        'sertifikasi_dosen' => [[
                            'jenis_sertifikasi' => 'Sertifikat Pendidik (Serdos)',
                            'status_sertifikasi' => 'Aktif',
                        ]],
                    ], [
                        'id_dosen' => 14,
                        'nama_dosen' => 'Dosen Serdos Nonaktif',
                        'nidn' => '0014001400',
                        'status_dosen' => 'DTPS',
                        'status_keaktifan' => 'Aktif',
                        'email' => 'nonaktif@example.com',
                        'sertifikasi_dosen' => [[
                            'jenis_sertifikasi' => 'Sertifikat Pendidik (Serdos)',
                            'status_sertifikasi' => 'Nonaktif',
                        ]],
                    ]],
                    'total' => 2,
                    'per_page' => 100,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ]),
            '*/jabatan-akademik*' => Http::response([
                'data' => [['id_jabatan' => 8, 'nama_jabatan' => 'Guru Besar']],
            ]),
            '*/pendidikan*' => Http::response(['data' => []]),
            '*/bidang-keahlian*' => Http::response(['data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Pengguna', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index', ['serdos' => 'tersertifikasi']));

        $response->assertOk()
            ->assertSee('Guru Besar')
            ->assertSee('S3')
            ->assertSee('bg-amber-100 text-amber-800', false)
            ->assertSee('Ubah Status')
            ->assertSee('data-status-keaktifan="Cuti"', false)
            ->assertSee('id="statusKeaktifanSelect"', false)
            ->assertSee('Tersertifikasi')
            ->assertDontSee('Dosen Serdos Nonaktif')
            ->assertDontSee('edit-dosen-btn')
            ->assertDontSee('title="Hapus Dosen"', false)
            ->assertSee('data-open-status-modal', false)
            ->assertSee('data-test="dosen-detail-link"', false);
    }

    public function test_dosen_detail_displays_latest_education_jabatan_and_serdos_from_api(): void
    {
        Http::fake([
            '*/dosen/13*' => Http::response([
                'success' => true,
                'data' => [
                    'id_dosen' => 13,
                    'nama_dosen' => 'Dosen Detail',
                    'nidn' => '0013001300',
                    'status_dosen' => 'DTPS',
                    'status_keaktifan' => 'Cuti',
                    'jabatan_akademik' => [
                        'id_jabatan' => 9,
                        'nama_jabatan' => 'Lektor Kepala',
                    ],
                    'pendidikan_terakhir' => 'S3',
                    'sertifikasi_dosen' => [[
                        'jenis_sertifikasi' => 'Sertifikat Pendidik (Serdos)',
                        'status_sertifikasi' => 'Aktif',
                    ]],
                ],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Pengguna', 'role' => 'Kaprodi'],
        ])->get(route('dosen.show', 13));

        $response->assertOk()
            ->assertSee('Lektor Kepala')
            ->assertSee('Cuti')
            ->assertDontSee('Pendidikan Terakhir:')
            ->assertDontSee('Sertifikasi Dosen (Serdos):');
    }

    public function test_dosen_store_passes_dynamic_jabatan_and_pendidikan(): void
    {
        Http::fake([
            '*/dosen' => Http::response([
                'success' => true,
                'data' => ['id' => 10],
            ], 201),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->post(route('dosen.store'), [
            'nama_dosen' => 'Dr. Hendra Gunawan',
            'nidn' => '0029088401',
            'status_dosen' => 'DTPS',
            'email' => 'hendra@example.com',
            'jurusan' => 'Teknik Elektro',
            'prodi' => 'D4 - Teknologi Rekayasa Komputer',
            'id_jabatan' => 4,
            'id_pendidikan' => 3,
        ]);

        $response->assertRedirect(route('dosen.index'));

        Http::assertSent(function ($request) {
            if ($request->method() !== 'POST' || ! str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/dosen')) {
                return false;
            }
            $data = $request->data();

            return ($data['id_jabatan'] ?? null) === 4
                && ($data['id_pendidikan'] ?? null) === 3
                && ($data['jurusan'] ?? null) === 'Teknik Elektro'
                && ($data['prodi'] ?? null) === 'D4 - Teknologi Rekayasa Komputer'
                && ! array_key_exists('sertifikasi', $data)
                && ($data['nama_dosen'] ?? null) === 'Dr. Hendra Gunawan';
        });
    }

    public function test_dosen_index_status_filter_submits_dtt_for_tidak_tetap_and_drops_non_active(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index'));

        $response->assertOk()
            ->assertSee('data-value="DTT"', false)
            ->assertSee('data-label="Tidak tetap"', false)
            ->assertDontSee('data-value="Non-aktif"', false);
    }

    public function test_dosen_index_shows_friendly_label_for_selected_tidak_tetap_filter(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index', ['status' => 'DTT']));

        $response->assertOk();
        $html = preg_replace('/\s+/', ' ', $response->getContent());
        $this->assertStringContainsString(
            '<span id="filterStatusLabel" class="truncate pr-2"> Tidak tetap </span>',
            $html
        );
        $this->assertStringContainsString('name="status" id="filterStatusSelect" value="DTT"', $html);
    }

    public function test_dosen_index_normalizes_tidak_tetap_status_query_to_dtt(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index', ['status' => 'Tidak Tetap']))->assertOk();

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/dosen')) {
                return false;
            }
            $query = [];
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'DTT';
        });
    }

    public function test_dosen_template_download_serves_xlsx_workbook(): void
    {
        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.template'));

        $response->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $this->assertStringContainsString('template_data_dosen.xlsx', (string) $response->headers->get('content-disposition'));
        $this->assertSame('PK', substr($response->streamedContent(), 0, 2));
    }

    public function test_dosen_export_proxies_authenticated_xlsx_response(): void
    {
        Http::fake([
            '*/dosen/export' => Http::response('xlsx-bytes', 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=dosen.xlsx',
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'test-export-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.export'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('Content-Disposition', 'attachment; filename=dosen.xlsx')
            ->assertContent('xlsx-bytes');

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/dosen/export')
            && $request->hasHeader('Authorization', 'Bearer test-export-token'));
    }

    public function test_dosen_ajax_store_returns_success_and_sends_relation_ids_and_manual_fields(): void
    {
        Http::fake([
            '*/dosen' => Http::response([
                'success' => true,
                'message' => 'Data dosen berhasil ditambahkan.',
                'data' => ['id_dosen' => 10],
            ], 201),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->postJson(route('dosen.store'), [
            'nama_dosen' => 'Dr. Hendra Gunawan',
            'nidn' => '0029088401',
            'nuptk' => '9912345678000001',
            'status_dosen' => 'DTT',
            'email' => 'hendra@example.com',
            'sertifikasi_dosen' => 'Tersertifikasi',
            'id_jabatan' => '4',
            'id_pendidikan' => '3',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        Http::assertSent(fn ($request): bool => $request->method() === 'POST'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/dosen')
            && $request->data()['nuptk'] === '9912345678000001'
            && $request->data()['id_jabatan'] === 4
            && $request->data()['id_pendidikan'] === 3
            && $request->data()['sertifikasi_dosen'] === 'Tersertifikasi');
    }

    public function test_dosen_status_update_sends_cuti_to_the_status_endpoint(): void
    {
        Http::fake([
            '*/dosen/10/status' => Http::response(['success' => true], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->patch(route('dosen.updateStatus', 10), ['status_keaktifan' => 'Cuti']);

        $response->assertRedirect()
            ->assertSessionHas('toast.message', 'Status keaktifan dosen berhasil diperbarui.');

        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/dosen/10/status')
            && $request->data()['status_keaktifan'] === 'Cuti');
    }

    public function test_dosen_status_update_sends_nonaktif_to_the_status_endpoint(): void
    {
        Http::fake([
            '*/dosen/10/status' => Http::response(['success' => true], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->patch(route('dosen.updateStatus', 10), ['status_keaktifan' => 'Non-Aktif']);

        $response->assertRedirect()
            ->assertSessionHas('toast.message', 'Status keaktifan dosen berhasil diperbarui.');

        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/dosen/10/status')
            && $request->data()['status_keaktifan'] === 'Non-Aktif');
    }

    public function test_dosen_status_update_rejects_invalid_status_before_calling_api(): void
    {
        Http::fake();

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->patch(route('dosen.updateStatus', 10), ['status_keaktifan' => 'Pensiun']);

        $response->assertSessionHasErrors('status_keaktifan');
        Http::assertNothingSent();
    }

    public function test_dosen_status_update_redirects_to_login_when_api_session_expires(): void
    {
        Http::fake([
            '*/dosen/10/status' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->patch(route('dosen.updateStatus', 10), ['status_keaktifan' => 'Cuti']);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('toast.title', 'Sesi Berakhir');
    }

    public function test_dosen_status_update_displays_api_error_message(): void
    {
        Http::fake([
            '*/dosen/10/status' => Http::response(['success' => false, 'message' => 'Dosen tidak ditemukan.'], 404),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->patch(route('dosen.updateStatus', 10), ['status_keaktifan' => 'Cuti']);

        $response->assertRedirect()
            ->assertSessionHas('toast.type', 'error')
            ->assertSessionHas('toast.message', 'Dosen tidak ditemukan.');
    }

    public function test_dosen_resource_has_no_biodata_update_or_delete_routes(): void
    {
        $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->put('/dosen/10')->assertStatus(405);

        $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->delete('/dosen/10')->assertStatus(405);
    }

    public function test_dosen_pagination_keeps_status_keaktifan_filter(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [],
                    'total' => 20,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 2,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index', ['status_keaktifan' => 'Cuti']));

        $response->assertOk()
            ->assertSee('status_keaktifan=Cuti', false)
            ->assertSee('page=2', false);
    }

    public function test_dosen_sertifikasi_route_redirects_and_filters_certifications_by_id_dosen(): void
    {
        $redirectResponse = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.sertifikasi.index', 1));

        $redirectResponse->assertRedirect(route('sertifikasi.index', ['tipe_pemilik' => 'dosen', 'id_dosen' => 1]));

        Http::fake([
            '*/dosen/1*' => Http::response([
                'success' => true,
                'data' => [
                    'id_dosen' => 1,
                    'nama_dosen' => 'Dr. Budi Santoso',
                    'status_keaktifan' => 'Aktif',
                ],
            ], 200),
            '*/sertifikasi*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [
                        [
                            'id' => 10,
                            'id_dosen' => 1,
                            'jenis_sertifikasi' => 'Sertifikasi Pendidik Dosen 1',
                            'nomor_sertifikat' => 'CERT-DOSEN-1',
                            'status_sertifikasi' => 'Aktif',
                            'tahun_sertifikasi' => '2024',
                        ],
                        [
                            'id' => 20,
                            'id_dosen' => 2,
                            'jenis_sertifikasi' => 'Sertifikasi Dosen Lain',
                            'nomor_sertifikat' => 'CERT-DOSEN-2',
                            'status_sertifikasi' => 'Aktif',
                            'tahun_sertifikasi' => '2024',
                        ],
                    ],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 2,
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('sertifikasi.index', ['tipe_pemilik' => 'dosen', 'id_dosen' => 1]));

        $response->assertOk();
        $response->assertSee('Sertifikasi Pendidik');
        $response->assertSee('CERT-DOSEN-1');
        $response->assertDontSee('CERT-DOSEN-2');
        $response->assertSee(route('dosen.show', 1));
    }

    public function test_dosen_detail_maps_api_contract_and_single_education_relation(): void
    {
        Http::fake([
            '*/dosen/777' => Http::response([
                'success' => true,
                'data' => [
                    'id_dosen' => 777,
                    'nama_dosen' => 'Dosen API',
                    'nidn' => '1234567890',
                    'nuptk' => '9988776655',
                    'jabatan_akademik' => ['nama_jabatan' => 'Lektor'],
                    'jurusan' => null,
                    'prodi' => null,
                    'email' => 'dosen@example.test',
                    'status_dosen' => 'DTPS',
                    'status_keaktifan' => 'Cuti',
                    'sertifikasi_dosen' => 'Sertifikasi Pendidik',
                    'pendidikan' => [
                        'id_pendidikan' => 44,
                        'jenjang' => 'S2',
                        'universitas' => 'Universitas Contoh',
                        'program_studi' => 'Ilmu Komputer',
                        'tahun_lulus' => 2020,
                    ],
                    'penelitian' => ['judul_kegiatan' => 'Penelitian API'],
                    'pkm' => ['judul_kegiatan' => 'Pengabdian API'],
                    'luaran' => ['judul' => 'Luaran API'],
                    'buku' => [['judul_buku' => 'Buku API']],
                    'hki' => [['judul_hak_cipta' => 'HKI API']],
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'contract-test-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.show', 777));

        $response->assertOk()
            ->assertSee('Dosen API')
            ->assertSee('1234567890')
            ->assertSee('9988776655')
            ->assertSee('Lektor')
            ->assertSee('dosen@example.test')
            ->assertSee('DTPS')
            ->assertSee('Cuti')
            ->assertSee('Universitas Contoh')
            ->assertSee('Ilmu Komputer')
            ->assertSee('2020')
            ->assertSee('Penelitian API')
            ->assertSee('Pengabdian API')
            ->assertSee('Luaran API')
            ->assertSee('Buku API')
            ->assertSee('HKI API')
            ->assertSee(route('pendidikan.index', ['id_dosen' => 777]))
            ->assertDontSee('Teknik Elektro')
            ->assertDontSee('Teknologi Rekayasa Komputer');

        Http::assertSent(fn ($request): bool => str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/api/dosen/777')
            && $request->hasHeader('Authorization', 'Bearer contract-test-token'));
    }

    public function test_dosen_detail_redirects_for_api_errors_and_empty_data(): void
    {
        Log::spy();

        Http::fake([
            '*/dosen/401' => Http::response(['message' => 'Unauthorized'], 401),
            '*/dosen/404' => Http::response(['message' => 'Not found'], 404),
            '*/dosen/403' => Http::response(['message' => 'Forbidden'], 403),
            '*/dosen/500' => Http::response(['message' => 'Server error'], 500),
            '*/dosen/200' => Http::response(['success' => true, 'data' => []], 200),
            '*/dosen*' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $expectedMessages = [
            404 => 'Data dosen dengan ID 404 tidak ditemukan di server API.',
            403 => 'Gagal memuat detail dosen (HTTP 403): Forbidden',
            500 => 'Gagal memuat detail dosen (HTTP 500): Server error',
            200 => 'Data dosen dengan ID 200 tidak ditemukan di server API.',
        ];

        foreach ($expectedMessages as $id => $expectedMessage) {
            $this->withSession([
                'access_token' => 'dummy-token',
                'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
            ])->get(route('dosen.show', $id))
                ->assertRedirect(route('dosen.index'))
                ->assertSessionHas('toast.type', 'error')
                ->assertSessionHas('toast.message', $expectedMessage);
        }

        $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.show', 401))
            ->assertRedirect(route('login'))
            ->assertSessionHas('toast.title', 'Sesi Berakhir');

        $baseUrl = app(TridharmaService::class)->getBaseUrl();

        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'Gagal mengambil detail dosen dari API Tri Dharma'
            && $context['base_url'] === $baseUrl
            && (string) $context['id'] === '404'
            && $context['status'] === 404
            && str_contains($context['body'], 'Not found'));
        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'Gagal mengambil detail dosen dari API Tri Dharma'
            && $context['base_url'] === $baseUrl
            && (string) $context['id'] === '403'
            && $context['status'] === 403
            && str_contains($context['body'], 'Forbidden'));
        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => $message === 'Gagal mengambil detail dosen dari API Tri Dharma'
            && $context['base_url'] === $baseUrl
            && (string) $context['id'] === '500'
            && $context['status'] === 500
            && str_contains($context['body'], 'Server error'));
    }

    public function test_dosen_detail_uses_the_list_api_when_detail_endpoint_returns_server_error(): void
    {
        Http::fake([
            '*/dosen/98764' => Http::response(['message' => 'Relasi tambahan gagal dimuat'], 500),
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id_dosen' => 98764,
                        'nama_dosen' => 'Dosen dari daftar API',
                        'nidn' => '1234098764',
                        'nuptk' => '9988776655',
                        'status_dosen' => 'DTPS',
                        'status_keaktifan' => 'Aktif',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'fallback-test-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.show', 98764));

        $response->assertOk()
            ->assertSee('Dosen dari daftar API')
            ->assertSee('1234098764')
            ->assertSee('9988776655');

        Http::assertSent(fn ($request): bool => $request->method() === 'GET'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/api/dosen')
            && $request->hasHeader('Authorization', 'Bearer fallback-test-token')
            && str_contains($request->url(), 'per_page=100'));
    }

    public function test_dosen_pendidikan_does_not_use_cached_records_without_valid_api_data(): void
    {
        $emptyRecordDosenId = 98761;
        $failedRequestDosenId = 98762;
        Cache::put("dosen_kualifikasi_{$emptyRecordDosenId}", [11]);
        Cache::put("dosen_kualifikasi_{$failedRequestDosenId}", [12]);

        Http::fake([
            "*/dosen/{$failedRequestDosenId}" => Http::response(['message' => 'Forbidden'], 403),
        ]);

        $service = app(TridharmaService::class)->withToken('cache-test-token');

        $this->assertSame([], $service->getDosenPendidikanList($emptyRecordDosenId, []));
        $this->assertSame([], $service->getDosenPendidikanList($failedRequestDosenId));

        Cache::forget("dosen_kualifikasi_{$emptyRecordDosenId}");
        Cache::forget("dosen_kualifikasi_{$failedRequestDosenId}");
    }

    public function test_dosen_index_keeps_null_api_fields_and_uses_dynamic_dosen_id(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [[
                        'id_dosen' => 0,
                        'id' => 98763,
                        'nama_dosen' => 'Dosen Tanpa Status',
                        'nidn' => null,
                        'nuptk' => null,
                        'jabatan_akademik' => ['nama_jabatan' => null],
                        'jurusan' => null,
                        'prodi' => null,
                        'status_dosen' => null,
                        'status_keaktifan' => null,
                    ], [
                        'nama_dosen' => 'Dosen Tanpa ID',
                        'status_dosen' => null,
                        'status_keaktifan' => null,
                    ]],
                    'total' => 1,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/jabatan-akademik*' => Http::response(['data' => []], 200),
            '*/pendidikan*' => Http::response(['data' => []], 200),
            '*/bidang-keahlian*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'access_token' => 'dummy-token',
            'user' => ['nama' => 'Kuwat', 'role' => 'Kaprodi'],
        ])->get(route('dosen.index'));

        $response->assertOk()
            ->assertSee(route('dosen.show', 98763))
            ->assertSee('NIDN: - · NUPTK: -')
            ->assertDontSee('DTPS</span>')
            ->assertDontSee('Aktif</span>')
            ->assertDontSee('href="'.e(route('dosen.show', 0)).'"', false)
            ->assertDontSee('href="'.e(route('dosen.show', 2)).'"', false);
    }
}
