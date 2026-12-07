<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KaprodiPagesDynamicTest extends TestCase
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

    public function test_plotting_uses_api_master_data_instead_of_hardcoded_indicators(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Dinamis Plotting', 'status_project' => 'In Progress']],
            ]),
            '*/api/v1/master/kriteria' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 3,
                    'kode_kriteria' => 'C',
                    'nama_kriteria' => 'Kriteria Dinamis C',
                    'subkriteria' => [['id' => 30, 'kode_subkriteria' => 'C.1', 'nama_subkriteria' => 'Sub C.1']],
                ]],
            ]),
            '*/api/v1/master/indikator' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 11,
                    'kode_indikator' => '2.1.C.1',
                    'deskripsi_indikator' => 'Butir dinamis dari database.',
                    'id_subkriteria' => 30,
                    'subkriteria' => ['kriteria' => ['kode_kriteria' => 'C', 'nama_kriteria' => 'Kriteria Dinamis C']],
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 77,
                    'id_project' => 9,
                    'id_indikator' => 11,
                    'id_user' => 41,
                    'role' => 'PIC',
                    'indikator' => ['kode_indikator' => '2.1.C.1'],
                ]],
            ]),
            '*/api/v1/external/dosen*' => Http::response([
                'success' => true,
                'data' => [['id_dosen' => 41, 'nama' => 'Dosen Dari API', 'nidn' => '041']],
            ]),
            '*/api/users*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 41, 'nama' => 'Dosen Dari API', 'email' => 'dosen@example.test', 'role' => 'DOSEN'],
                    ['id' => 9, 'nama' => 'Kaprodi Bukan Dosen', 'email' => 'kaprodi@example.test', 'role' => 'KAPRODI'],
                ],
            ]),
            '*/api/v1/projects/9/placeholder-modules' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/plotting?project_id=9')
            ->assertOk()
            ->assertSee('2.1.C.1')
            ->assertSee('Butir dinamis dari database.')
            ->assertSee('Dosen Dari API')
            ->assertDontSee('Kaprodi Bukan Dosen', false)
            ->assertDontSee('K1.1', false)
            ->assertDontSee('K2.1', false)
            ->assertDontSee('K5.1', false)
            ->assertDontSee('9 Kriteria LAM-INFOKOM', false)
            ->assertDontSee('Prof. Dr. Ir. KURNIANINGSIH', false)
            ->assertDontSee('disimpan ke sesi lokal', false);

        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/v1/master/indikator'));
        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users')
            && ! str_contains($request->url(), 'role=')
            && ! str_contains($request->url(), 'per_page='));
        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/dosen')
            || str_contains($request->url(), '/external/dosen'));
    }

    public function test_plotting_only_assigns_users_with_dosen_role(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Filter Role', 'status_project' => 'In Progress']],
            ]),
            '*/api/v1/master/kriteria' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 3,
                    'kode_kriteria' => 'C',
                    'nama_kriteria' => 'Kriteria Dinamis C',
                    'subkriteria' => [['id' => 30, 'kode_subkriteria' => 'C.1', 'nama_subkriteria' => 'Sub C.1']],
                ]],
            ]),
            '*/api/v1/master/indikator' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 11,
                    'kode_indikator' => '2.1.C.1',
                    'deskripsi_indikator' => 'Butir dinamis dari database.',
                    'id_subkriteria' => 30,
                    'subkriteria' => ['kriteria' => ['kode_kriteria' => 'C', 'nama_kriteria' => 'Kriteria Dinamis C']],
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response(['success' => true, 'data' => []]),
            '*/api/users*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 51, 'nama' => 'Dosen Role Satu', 'email' => 'dosen1@example.test', 'roles' => [['name' => 'DOSEN']]],
                    ['id' => 52, 'nama' => 'Dosen Role Dua', 'email' => 'dosen2@example.test', 'role' => 'dosen'],
                    ['id' => 53, 'nama' => 'Operator Bukan Dosen', 'email' => 'operator@example.test', 'role' => 'OPERATOR'],
                    ['id' => 54, 'nama' => 'Tanpa Role Dosen', 'email' => 'tanpa@example.test', 'roles' => [['name' => 'KAPRODI']]],
                ],
            ]),
            '*/api/v1/external/dosen*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/projects/9/placeholder-modules' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/plotting?project_id=9')
            ->assertOk()
            ->assertSee('Dosen Role Satu')
            ->assertSee('Dosen Role Dua')
            ->assertDontSee('Operator Bukan Dosen', false)
            ->assertDontSee('Tanpa Role Dosen', false);

        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users')
            && ! str_contains($request->url(), 'role=')
            && ! str_contains($request->url(), 'per_page='));
    }

    public function test_plotting_follows_api_users_pagination_without_unsupported_filters(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Pagination', 'status_project' => 'In Progress']],
            ]),
            '*/api/v1/master/kriteria' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/master/indikator' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/mapping-tim*' => Http::response(['success' => true, 'data' => []]),
            '*/api/users*' => function (HttpRequest $request) {
                $query = [];
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                if ((int) ($query['page'] ?? 1) === 2) {
                    return Http::response([
                        'success' => true,
                        'data' => [
                            ['id' => 61, 'nama' => 'Dosen Halaman Dua', 'email' => 'dosen2@example.test', 'role' => 'DOSEN'],
                        ],
                    ]);
                }

                return Http::response([
                    'success' => true,
                    'data' => [
                        'data' => [
                            ['id' => 60, 'nama' => 'Reviewer Halaman Satu', 'email' => 'reviewer@example.test', 'role' => 'REVIEWER'],
                        ],
                        'last_page' => 2,
                    ],
                ]);
            },
            '*/api/v1/external/dosen*' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/projects/9/placeholder-modules' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/plotting?project_id=9')
            ->assertOk()
            ->assertSee('Dosen Halaman Dua')
            ->assertDontSee('Reviewer Halaman Satu', false);

        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users')
            && str_contains($request->url(), 'page=2'));
    }

    public function test_plotting_shows_login_error_when_users_api_returns_401(): void
    {
        Http::fake([
            '*/api/users*' => Http::response(['message' => 'Unauthenticated.'], 401),
            '*/api/auth/refresh' => Http::response(['success' => false], 401),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/plotting')
            ->assertOk()
            ->assertSee('Sesi login akademik tidak valid atau telah berakhir');
    }

    public function test_plotting_does_not_use_local_dev_token_placeholder_for_api_users(): void
    {
        Http::fake([
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession([
            'access_token' => 'local-dev-token',
            'user' => ['id' => 9, 'nama' => 'Kuwat', 'role' => 'KAPRODI'],
        ])
            ->get('/kaprodi/plotting')
            ->assertOk()
            ->assertSee('Sesi login akademik belum tersedia atau tidak valid');

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users'));
    }

    public function test_plotting_shows_clear_empty_state_when_api_is_unavailable(): void
    {
        Http::fake(fn () => Http::response(['message' => 'Server tidak tersedia'], 503));

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/plotting')
            ->assertOk()
            ->assertSee('Project akreditasi belum tersedia')
            ->assertSee('Daftar indikator dari instrumen akreditasi belum tersedia')
            ->assertDontSee('Prof. Dr. Ir. KURNIANINGSIH', false)
            ->assertDontSee('disimpan ke sesi lokal', false)
            ->assertDontSee('K1.1', false)
            ->assertDontSee('K2.1', false)
            ->assertDontSee('K5.1', false)
            ->assertSee('Tidak ada modul kriteria tambahan yang diterima dari server.');
    }

    public function test_plotting_save_writes_to_database_api_and_rejects_missing_ids(): void
    {
        Http::fake([
            '*/api/users*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 41, 'nama' => 'Dosen Dari API', 'email' => 'dosen@example.test', 'role' => 'DOSEN'],
                ],
            ]),
            '*/api/v1/projects/9/mapping-tim' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->postJson('/kaprodi/plotting', [
                'project_id' => '9',
                'role' => 'pic',
                'assignments' => [[
                    'id_indikator' => 11,
                    'id_user' => 41,
                    'user_name' => 'Dosen Dari API',
                ]],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_contains($request->url(), '/api/v1/projects/9/mapping-tim')
            && $request['assignments'][0]['id_indikator'] === 11
            && $request['assignments'][0]['id_user'] === 41);

        $this->withSession($this->kaprodiSession())
            ->postJson('/kaprodi/plotting', [
                'project_id' => '9',
                'role' => 'pic',
                'assignments' => [['code' => 'K1.1']],
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_plotting_save_rejects_user_without_dosen_role(): void
    {
        Http::fake([
            '*/api/users*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 41, 'nama' => 'Dosen Dari API', 'role' => 'DOSEN'],
                    ['id' => 99, 'nama' => 'Reviewer Bukan DOSEN', 'role' => 'REVIEWER'],
                ],
            ]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->postJson('/kaprodi/plotting', [
                'project_id' => '9',
                'role' => 'pic',
                'assignments' => [['id_indikator' => 11, 'id_user' => 99]],
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'User yang ditugaskan harus berrole DOSEN.',
            ]);

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/v1/projects/9/mapping-tim'));
    }

    public function test_plotting_remove_does_not_depend_on_user_list_endpoint(): void
    {
        Http::fake([
            '*/api/v1/mapping-tim/77' => Http::response(['success' => true]),
            '*/api/v1/mapping-tim*' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 77,
                    'id_project' => 9,
                    'id_indikator' => 11,
                    'role' => 'PIC',
                ]],
            ]),
            '*/api/users*' => Http::response(['success' => false, 'message' => 'Layanan users sedang bermasalah'], 503),
        ]);

        $this->withSession($this->kaprodiSession())
            ->postJson('/kaprodi/plotting', [
                'project_id' => '9',
                'role' => 'pic',
                'assignments' => [['id_indikator' => 11, 'remove' => true]],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), '/api/v1/mapping-tim/77'));
        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users'));
    }

    public function test_login_token_is_used_for_user_list_and_plotting_by_user_id(): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'success' => true,
                'message' => 'Login Berhasil',
                'data' => [
                    'user' => [
                        'id' => 9,
                        'nama' => 'Kuwat',
                        'email' => 'kaprodi@example.test',
                        'role' => 'KAPRODI',
                    ],
                    'authorization' => [
                        'access_token' => 'login-kaprodi-token',
                        'token_type' => 'Bearer',
                    ],
                ],
            ]),
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Dinamis Plotting']],
            ]),
            '*/api/v1/master/kriteria' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 3,
                    'kode_kriteria' => 'C',
                    'nama_kriteria' => 'Kriteria Dinamis C',
                    'subkriteria' => [['id' => 30, 'kode_subkriteria' => 'C.1']],
                ]],
            ]),
            '*/api/v1/master/indikator' => Http::response([
                'success' => true,
                'data' => [[
                    'id' => 11,
                    'kode_indikator' => '2.1.C.1',
                    'deskripsi_indikator' => 'Butir dinamis dari database.',
                    'id_subkriteria' => 30,
                ]],
            ]),
            '*/api/v1/mapping-tim*' => Http::response(['success' => true, 'data' => []]),
            '*/api/users*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 41, 'nama' => 'Dosen Dari API', 'email' => 'dosen@example.test', 'role' => 'DOSEN'],
                    ['id' => 99, 'nama' => 'Reviewer Bukan DOSEN', 'email' => 'reviewer@example.test', 'role' => 'REVIEWER'],
                ],
            ]),
            '*/api/v1/projects/9/placeholder-modules' => Http::response(['success' => true, 'data' => []]),
            '*/api/v1/projects/9/mapping-tim' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->post('/login', [
            'email' => 'kaprodi@example.test',
            'password' => 'secret',
        ])->assertRedirect();

        $this->assertSame('login-kaprodi-token', session('access_token'));

        $this->get('/kaprodi/plotting?project_id=9')
            ->assertOk()
            ->assertSee('Dosen Dari API')
            ->assertDontSee('Reviewer Bukan DOSEN', false);

        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users')
            && $request->hasHeader('Authorization', 'Bearer login-kaprodi-token')
            && ! str_contains($request->url(), 'role=')
            && ! str_contains($request->url(), 'per_page='));

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/users')
            && $request->hasHeader('Authorization', 'Bearer local-dev-token'));

        $this->postJson('/kaprodi/plotting', [
            'project_id' => '9',
            'role' => 'pic',
            'assignments' => [[
                'id_indikator' => 11,
                'id_user' => 41,
                'user_name' => 'Dosen Dari API',
            ]],
        ])->assertOk()->assertJson(['success' => true]);

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_contains($request->url(), '/api/v1/projects/9/mapping-tim')
            && $request->hasHeader('Authorization', 'Bearer login-kaprodi-token')
            && $request['assignments'][0]['id_user'] === 41);

        Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/dosen')
            || str_contains($request->url(), '/external/dosen'));
    }

    public function test_kaprodi_dashboard_uses_api_scores_and_progress(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Dinamis Dashboard', 'status_project' => 'In Progress']],
            ]),
            '*/api/v1/projects/9/dashboard-progress' => Http::response([
                'success' => true,
                'data' => [
                    'project_id' => 9,
                    'kriteria' => [[
                        'kode_kriteria' => 'C',
                        'nama_kriteria' => 'Kriteria Dinamis Dashboard',
                        'total_indikator' => 4,
                        'indikator_terisi_bukti' => 3,
                        'progres_persen' => 75,
                    ]],
                    'total_indikator' => 4,
                    'indikator_terisi_bukti' => 3,
                    'progres_total_persen' => 75,
                ],
            ]),
            '*/api/v1/projects/9/scoring-result' => Http::response([
                'success' => true,
                'data' => [
                    'total_skor' => 375,
                    'predikat' => 'Sangat Baik',
                    'rincian_kriteria' => [[
                        'kode_kriteria' => 'C',
                        'nama_kriteria' => 'Kriteria Dinamis Dashboard',
                        'total_skor_terbobot' => 375,
                        'total_bobot' => 400,
                    ]],
                ],
            ]),
            '*/api/v1/spmi-audit' => Http::response([
                'success' => true,
                'data' => [[
                    'kode_standar' => 'STD-DINAMIS',
                    'deskripsi_temuan' => 'Temuan dari database.',
                    'status' => 'Menunggu tanggapan',
                ]],
            ]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/dashboard?project_id=9')
            ->assertOk()
            ->assertSee('375,00')
            ->assertSee('Sangat Baik')
            ->assertSee('Kriteria Dinamis Dashboard')
            ->assertSee('Kriteria C - Kriteria Dinamis Dashboard')
            ->assertSee('3 dari 4 indikator berbukti')
            ->assertSee('STD-DINAMIS')
            ->assertDontSee('3,08', false)
            ->assertDontSee('61%', false)
            ->assertDontSee('Gerald Manunggal Fauzi', false)
            ->assertDontSee('STD-04', false);
    }

    public function test_kaprodi_dashboard_shows_empty_state_when_api_is_unavailable(): void
    {
        Http::fake(fn () => Http::response(['message' => 'Server tidak tersedia'], 503));

        $this->withSession($this->kaprodiSession())
            ->get('/kaprodi/dashboard')
            ->assertOk()
            ->assertSee('Skor self-assessment belum tersedia untuk project ini.')
            ->assertSee('Progres pengisian tidak tersedia')
            ->assertSee('Tidak ada temuan audit SPMI yang tercatat di server.')
            ->assertDontSee('3,08', false)
            ->assertDontSee('Gerald Manunggal Fauzi', false);
    }

    public function test_validation_monitoring_uses_database_api_and_persists_decision(): void
    {
        Http::fake([
            '*/api/v1/projects' => Http::response([
                'success' => true,
                'data' => [['id' => 9, 'nama_project' => 'Project Validasi', 'status_project' => 'In Progress']],
            ]),
            '*/api/v1/projects/9/validation-overview' => Http::response([
                'success' => true,
                'data' => [
                    'project_id' => 9,
                    'nama_project' => 'Project Validasi',
                    'items' => [[
                        'id_indikator' => 11,
                        'kode' => '2.1.C.1',
                        'nama' => 'Butir validasi dari database.',
                        'pic' => 'Dosen Dari API',
                        'status' => 'menunggu_validasi',
                        'narasi' => 'Narasi otomatis.',
                        'narasi_pic' => 'Narasi PIC tersimpan.',
                        'kalimat_otomatis' => 'Kalimat otomatis.',
                        'bukti' => [['nama' => 'Bukti PIC', 'url' => 'https://drive.example.test/bukti', 'sumber' => 'pic']],
                        'catatan_revisi' => '',
                    ]],
                    'summary' => [
                        'siap_ditinjau' => 0,
                        'menunggu_validasi' => 1,
                        'perlu_revisi' => 0,
                        'belum_lengkap' => 0,
                    ],
                    'total' => 1,
                ],
            ]),
            '*/api/v1/projects/9/indicators/11/validasi' => Http::response([
                'success' => true,
                'message' => 'Indikator berhasil disetujui.',
                'data' => ['status_verifikasi_bukti' => 'disetujui'],
            ]),
        ]);

        $this->withSession($this->kaprodiSession())
            ->get('/validasi-monitoring?project_id=9')
            ->assertOk()
            ->assertSee('2.1.C.1')
            ->assertSee('Butir validasi dari database.')
            ->assertSee('Narasi PIC tersimpan.')
            ->assertDontSee('K1.1', false)
            ->assertDontSee('K3.2', false);

        $this->withSession($this->kaprodiSession())
            ->postJson('/validasi-monitoring/status', [
                'project_id' => '9',
                'id_indikator' => 11,
                'status' => 'siap_ditinjau',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PUT'
            && str_contains($request->url(), '/api/v1/projects/9/indicators/11/validasi')
            && $request['status'] === 'siap_ditinjau');

        $this->withSession($this->kaprodiSession())
            ->postJson('/validasi-monitoring/status', [
                'project_id' => '9',
                'id_indikator' => 11,
                'status' => 'perlu_revisi',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_validation_monitoring_shows_empty_state_when_api_is_unavailable(): void
    {
        Http::fake(fn () => Http::response(['message' => 'Server tidak tersedia'], 503));

        $this->withSession($this->kaprodiSession())
            ->get('/validasi-monitoring?project_id=9')
            ->assertOk()
            ->assertSee('Data tidak ditampilkan sampai server akreditasi dapat dihubungi.')
            ->assertDontSee('K1.1', false)
            ->assertDontSee('K3.2', false);
    }
}
