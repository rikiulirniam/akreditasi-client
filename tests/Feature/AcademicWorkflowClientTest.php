<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AcademicWorkflowClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config()->set('services.akademik.base_url', 'https://akademik.fayra.my.id/api');
    }

    protected function adminSession(): array
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'sub' => 1,
            'exp' => time() + 3600,
            'role' => 'ADMINISTRATOR',
            'permissions' => ['*'],
        ]));
        $token = "{$header}.{$payload}.".base64_encode('sig');

        return [
            'access_token' => $token,
            'user' => [
                'id' => 1,
                'nama' => 'Administrator',
                'role' => 'ADMINISTRATOR',
                'permissions' => ['*'],
            ],
        ];
    }

    protected function dosenSession(int $id = 9): array
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'sub' => $id,
            'exp' => time() + 3600,
            'role' => 'DOSEN',
            'permissions' => ['nilai_mahasiswa.read', 'nilai_mahasiswa.create', 'nilai_mahasiswa.update'],
        ]));
        $token = "{$header}.{$payload}.".base64_encode('sig');

        return [
            'access_token' => $token,
            'user' => [
                'id' => $id,
                'nama' => 'Dosen Pengampu',
                'role' => 'DOSEN',
                'permissions' => ['nilai_mahasiswa.read', 'nilai_mahasiswa.create', 'nilai_mahasiswa.update'],
            ],
        ];
    }

    public function test_kurikulum_show_renders_semesters_and_can_create_semester_and_course(): void
    {
        Http::fake([
            '*/api/kurikulum/1/semester/10/mata-kuliah*' => Http::response([
                'success' => true,
                'message' => 'Data Mata Kuliah berhasil ditambahkan',
                'data' => ['id' => 99, 'kode_mata_kuliah' => 'TRK-101'],
            ], 201),
            '*/api/kurikulum/1/semester' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        [
                            'id' => 10,
                            'nomor_semester' => 1,
                            'nama_semester' => 'Semester 1',
                            'jumlah_mata_kuliah' => 1,
                            'total_sks' => 3,
                            'mata_kuliah' => [
                                ['id' => 99, 'kode_mata_kuliah' => 'TRK-101', 'nama_mata_kuliah' => 'Algoritma', 'sks' => 3],
                            ],
                        ],
                    ],
                ], 200)
                ->push(['success' => true, 'message' => 'Semester berhasil dibuat', 'data' => ['id' => 11]], 201),
            '*/api/kurikulum/1/mata-kuliah*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 99, 'id_kurikulum' => 1, 'kode_mata_kuliah' => 'TRK-101', 'nama_mata_kuliah' => 'Algoritma', 'sks' => 3, 'semester' => 1],
                ],
            ], 200),
            '*/api/kurikulum/1' => Http::response([
                'success' => true,
                'data' => ['id' => 1, 'id_prodi' => 1, 'nama_kurikulum' => 'Kurikulum 2026', 'tahun_mulai' => 2026, 'berlaku_sampai' => 2030, 'sk_kurikulum' => 'SK-26'],
            ], 200),
            '*/api/cpl*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/prodi/1*' => Http::response(['success' => true, 'data' => ['id' => 1, 'nama_prodi' => 'TRK']], 200),
        ]);

        $this->withSession($this->adminSession())
            ->get(route('kurikulum.show', 1))
            ->assertOk()
            ->assertSee('Struktur Semester')
            ->assertSee('Semester 1')
            ->assertSee('TRK-101');

        $this->withSession($this->adminSession())
            ->post(route('kurikulum.semester.store', 1), ['nomor_semester' => 2, 'nama_semester' => 'Semester 2'])
            ->assertRedirect(route('kurikulum.show', 1));

        $this->withSession($this->adminSession())
            ->post(route('kurikulum.semester.mata-kuliah.store', [1, 10]), [
                'kode_mata_kuliah' => 'TRK-101',
                'nama_mata_kuliah' => 'Algoritma',
                'sks' => 3,
                'jenis' => 'Wajib',
            ])
            ->assertRedirect(route('kurikulum.show', 1));
    }

    public function test_angkatan_can_be_assigned_to_kurikulum(): void
    {
        Http::fake([
            '*/api/angkatan/5/kurikulum' => Http::response([
                'success' => true,
                'message' => 'Kurikulum angkatan berhasil diperbarui',
                'data' => [
                    'angkatan' => ['id' => 5, 'angkatan' => 2026, 'id_kurikulum' => 2, 'kurikulum' => ['id' => 2, 'nama_kurikulum' => 'Kurikulum 2026']],
                    'synced_angkatan_kelas_count' => 3,
                ],
            ], 200),
        ]);

        $this->withSession($this->adminSession())
            ->put(route('angkatan.kurikulum.update', 5), [
                'id_kurikulum' => 2,
                'sync_angkatan_kelas' => 1,
            ])
            ->assertRedirect();

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/angkatan/5/kurikulum')
            && $req->method() === 'PUT'
            && $req['id_kurikulum'] === 2);
    }

    public function test_update_mata_kuliah_dosen_only_patches_per_class_offering(): void
    {
        Http::fake([
            '*/api/mata-kuliah-angkatan-kelas/77/dosen' => Http::response([
                'success' => true,
                'message' => 'Dosen pengampu kelas berhasil diperbarui',
                'data' => ['id' => 77, 'dosen_id' => 12],
            ], 200),
        ]);

        $this->withSession($this->adminSession())
            ->put(route('kelas.mata-kuliah.update', [3, 44]), [
                'mata_kuliah_id' => 10,
                'tahun_akademik_id' => 2,
                'mata_kuliah_angkatan_kelas_id' => 77,
                'dosen_id' => 12,
                'redirect_tahun_akademik_id' => 2,
            ])
            ->assertRedirect(route('kelas.show', ['kela' => 3, 'tahun_akademik_id' => 2]));

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/mata-kuliah-angkatan-kelas/77/dosen')
            && $req->method() === 'PATCH'
            && $req['dosen_id'] === 12);

        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/enrollment-mata-kuliah/44'));
    }

    public function test_dosen_can_view_and_submit_batch_grades_per_class(): void
    {
        Http::fake([
            '*/api/mata-kuliah-angkatan-kelas/77/nilai' => Http::response([
                'success' => true,
                'data' => [
                    'mata_kuliah_angkatan_kelas_id' => 77,
                    'mata_kuliah' => ['id' => 10, 'kode_mata_kuliah' => 'TRK-101', 'nama_mata_kuliah' => 'Algoritma', 'sks' => 3],
                    'kelas' => ['id' => 1, 'kelas' => 'TI-1A'],
                    'angkatan' => ['id' => 1, 'angkatan' => 2026],
                    'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                    'tahun_akademik' => ['id' => 2, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'nama_tahun_akademik' => '2026/2027 Ganjil'],
                    'nama_dosen' => 'Dosen Pengampu',
                    'total_mahasiswa' => 1,
                    'total_nilai_terisi' => 0,
                    'mahasiswa' => [
                        ['mahasiswa_id' => 101, 'nim' => 43326001, 'nim_display' => '4.33.26.0.01', 'nama_mahasiswa' => 'Budi', 'nilai_id' => null, 'nilai_angka' => null, 'nilai_huruf' => null, 'bobot' => null, 'link_nilai' => null, 'link_evidence' => null],
                    ],
                ],
            ], 200),
            '*/api/nilai-mahasiswa/batch' => Http::response([
                'success' => true,
                'message' => 'Batch nilai mahasiswa berhasil disimpan',
                'data' => [['id' => 1]],
            ], 201),
        ]);

        $this->withSession($this->dosenSession(9))
            ->get(route('nilai-mahasiswa.batch-form', 77))
            ->assertOk()
            ->assertSee('Input Nilai Per Kelas')
            ->assertSee('TI-1A')
            ->assertSee('Budi');

        $this->withSession($this->dosenSession(9))
            ->post(route('nilai-mahasiswa.batch-store', 77), [
                'tahun_akademik_id' => 2,
                'nilai' => [
                    ['mahasiswa_id' => 101, 'nilai_angka' => 88],
                ],
            ])
            ->assertRedirect(route('nilai-mahasiswa.batch-form', 77));

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/nilai-mahasiswa/batch')
            && $req['mata_kuliah_angkatan_kelas_id'] === 77
            && $req['nilai'][0]['nilai_huruf'] === 'A');
    }

    public function test_tahun_akademik_preview_and_trigger_naik_tingkat_with_auto_lulus(): void
    {
        Http::fake([
            '*/api/tahun-akademik/9/preview-naik-tingkat*' => Http::response([
                'success' => true,
                'data' => [
                    'dry_run' => true,
                    'kelas_diproses' => 2,
                    'mahasiswa_dipromosikan' => 30,
                    'mahasiswa_diluluskan' => 25,
                    'mata_kuliah_ditawarkan' => 14,
                    'detail' => [
                        ['angkatan' => 2026, 'kelas_asal' => 'TI-1A', 'kelas_tujuan' => 'TI-2A', 'semester_asal' => 2, 'semester_tujuan' => 3, 'mahasiswa_dipromosikan' => 30, 'mata_kuliah_ditawarkan' => 7],
                    ],
                    'kelas_diluluskan' => [
                        ['angkatan' => 2023, 'kelas' => 'TI-4A', 'mahasiswa_diluluskan' => 25, 'tanggal_kelulusan' => '2027-08-25'],
                    ],
                ],
            ], 200),
            '*/api/tahun-akademik/9/naik-tingkat' => Http::response([
                'success' => true,
                'data' => [
                    'kelas_dibuat' => 2,
                    'mahasiswa_dipromosikan' => 30,
                    'mahasiswa_diluluskan' => 25,
                    'mata_kuliah_ditawarkan' => 14,
                ],
            ], 200),
        ]);

        $this->withSession($this->adminSession())
            ->getJson(route('tahun-akademik.preview-naik-tingkat', 9))
            ->assertOk()
            ->assertJsonPath('data.mahasiswa_diluluskan', 25)
            ->assertJsonPath('data.detail.0.kelas_tujuan', 'TI-2A');

        $this->withSession($this->adminSession())
            ->post(route('tahun-akademik.naik-tingkat', 9), [
                'activate_target' => 1,
                'enroll_mata_kuliah' => 1,
                'auto_lulus' => 1,
            ])
            ->assertRedirect(route('tahun-akademik.index'));

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/tahun-akademik/9/naik-tingkat')
            && $req['auto_lulus'] === true
            && $req['activate_target'] === true);
    }

    public function test_kurikulum_store_redirects_to_show_on_success_and_surfaces_api_errors(): void
    {
        Http::fake([
            '*/api/kurikulum' => Http::sequence()
                ->push([
                    'success' => true,
                    'message' => 'Data Kurikulum berhasil ditambahkan',
                    'data' => ['id' => 2, 'nama_kurikulum' => 'Kurikulum 2026', 'status' => 'Aktif'],
                ], 201)
                ->push([
                    'success' => false,
                    'message' => 'Validasi input gagal',
                    'errors' => ['nama_kurikulum' => ['Nama kurikulum tidak valid.']],
                ], 422),
        ]);

        $this->withSession($this->adminSession())
            ->post(route('kurikulum.store'), [
                'nama_kurikulum' => 'Kurikulum 2026',
                'sk_kurikulum' => 'SK/2026/01',
                'tahun_mulai' => 2026,
                'berlaku_sampai' => 2030,
                'id_prodi' => 1,
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('kurikulum.show', 2));

        $this->withSession($this->adminSession())
            ->from(route('kurikulum.create'))
            ->post(route('kurikulum.store'), [
                'nama_kurikulum' => 'Kurikulum Gagal',
                'sk_kurikulum' => 'SK/2026/02',
                'tahun_mulai' => 2026,
                'berlaku_sampai' => 2030,
                'id_prodi' => 1,
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('kurikulum.create'))
            ->assertSessionMissing('custom_kurikulum_list');
    }

    public function test_angkatan_show_displays_only_latest_classes_by_default_and_restricts_add_kelas_to_newest_cohort(): void
    {
        Http::fake([
            '*/api/angkatan/8' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 8,
                    'angkatan' => 2025,
                    'semester_aktif' => 3,
                    'tingkat_aktif' => 2,
                    'is_angkatan_terbaru' => false,
                    'can_add_kelas' => false,
                    'kurikulum' => ['id' => 2, 'nama_kurikulum' => 'Kurikulum 2025'],
                ],
            ], 200),
            '*/api/angkatan/9' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 9,
                    'angkatan' => 2026,
                    'semester_aktif' => 1,
                    'tingkat_aktif' => 1,
                    'is_angkatan_terbaru' => true,
                    'can_add_kelas' => true,
                    'kurikulum' => ['id' => 2, 'nama_kurikulum' => 'Kurikulum 2026'],
                ],
            ], 200),
            '*/api/angkatan-kelas*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'angkatan_id' => 8,
                        'kelas_id' => 1,
                        'prodi_id' => 1,
                        'tahun_akademik_id' => 15,
                        'kelas' => ['id' => 1, 'kelas' => 'TI-1A'],
                        'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                        'tahun_akademik' => ['id' => 15, 'tahun' => '2025/2026', 'semester' => 'Ganjil', 'is_active' => false],
                    ],
                    [
                        'id' => 2,
                        'angkatan_id' => 8,
                        'kelas_id' => 2,
                        'prodi_id' => 1,
                        'tahun_akademik_id' => 17,
                        'kelas' => ['id' => 2, 'kelas' => 'TI-2A'],
                        'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                        'tahun_akademik' => ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
                    ],
                    [
                        'id' => 3,
                        'angkatan_id' => 9,
                        'kelas_id' => 1,
                        'prodi_id' => 1,
                        'tahun_akademik_id' => 17,
                        'kelas' => ['id' => 1, 'kelas' => 'TI-1A'],
                        'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                        'tahun_akademik' => ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
                    ],
                ],
            ], 200),
            '*/api/prodi*' => Http::response(['success' => true, 'data' => [['id' => 1, 'nama_prodi' => 'TRK']]], 200),
            '*/api/kelas*' => Http::response(['success' => true, 'data' => [['id' => 1, 'kelas' => 'TI-1A'], ['id' => 2, 'kelas' => 'TI-2A']]], 200),
            '*/api/tahun-akademik*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 15, 'tahun' => '2025/2026', 'semester' => 'Ganjil', 'is_active' => false],
                    ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
                ],
            ], 200),
            '*/api/kurikulum*' => Http::response(['success' => true, 'data' => [['id' => 2, 'nama_kurikulum' => 'Kurikulum 2026']]], 200),
        ]);

        // Angkatan 2025 (sudah naik tingkat): hanya tampil TI-2A, tidak tampil TI-1A & tidak ada tombol Tambah Kelas
        $this->withSession($this->adminSession())
            ->get(route('angkatan.show', 8))
            ->assertOk()
            ->assertViewHas('canAddKelas', false)
            ->assertViewHas('angkatanKelasList', fn (array $list): bool => count($list) === 1 && ($list[0]['kelas']['kelas'] ?? '') === 'TI-2A')
            ->assertSee('TI-2A')
            ->assertDontSee('id="openCreateAngkatanKelasModalBtn"', false);

        // Angkatan 2026 (terbaru & tingkat 1): tombol Tambah Kelas tampil
        $this->withSession($this->adminSession())
            ->get(route('angkatan.show', 9))
            ->assertOk()
            ->assertViewHas('canAddKelas', true)
            ->assertViewHas('angkatanKelasList', fn (array $list): bool => count($list) === 1 && ($list[0]['kelas']['kelas'] ?? '') === 'TI-1A')
            ->assertSee('TI-1A')
            ->assertSee('id="openCreateAngkatanKelasModalBtn"', false);

        // POST langsung tambah kelas pada angkatan 2025 ditolak
        $this->withSession($this->adminSession())
            ->from(route('angkatan.show', 8))
            ->post(route('angkatan-kelas.store'), [
                'angkatan_id' => 8,
                'kelas_id' => 2,
                'prodi_id' => 1,
                'tahun_akademik_id' => 17,
            ])
            ->assertRedirect(route('angkatan.show', 8))
            ->assertSessionHas('toast.type', 'error');

        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/angkatan-kelas')
            && $req->method() === 'POST');
    }

    public function test_kelas_show_hides_manual_add_course_button_and_supports_sync_curriculum_courses(): void
    {
        Http::fake([
            '*/api/kelas/1/mahasiswa*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/kelas/1/mata-kuliah*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/kelas/1*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'kelas' => 'TI-1A',
                    'angkatan_kelas_id' => 181,
                    'tahun_akademik_id' => 17,
                    'tahun_akademik' => ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'nama_tahun_akademik' => '2026/2027 Ganjil', 'is_active' => true],
                    'angkatan' => ['id' => 10, 'angkatan' => 2026],
                    'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                ],
            ], 200),
            '*/api/tahun-akademik*' => Http::response([
                'success' => true,
                'data' => [['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]],
            ], 200),
            '*/api/mata-kuliah*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/users*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/angkatan-kelas/181/sync-mata-kuliah' => Http::response([
                'success' => true,
                'message' => 'Berhasil menyinkronkan 2 mata kuliah dari kurikulum ke kelas.',
                'data' => ['angkatan_kelas_id' => 181, 'mata_kuliah_ditambahkan' => 2, 'total_mata_kuliah' => 2],
            ], 200),
        ]);

        $this->withSession($this->adminSession())
            ->get(route('kelas.show', 1))
            ->assertOk()
            ->assertDontSee('Tambah Mata Kuliah')
            ->assertSee('Sinkronkan MK Kurikulum');

        $this->withSession($this->adminSession())
            ->post(route('kelas.mata-kuliah.sync', 1), [
                'angkatan_kelas_id' => 181,
                'tahun_akademik_id' => 17,
            ])
            ->assertRedirect(route('kelas.show', ['kela' => 1, 'tahun_akademik_id' => 17]))
            ->assertSessionHas('toast.type', 'success');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/angkatan-kelas/181/sync-mata-kuliah')
            && $req->method() === 'POST');
    }

    public function test_kelas_show_can_add_students_single_bulk_import_and_remove(): void
    {
        Http::fake([
            '*/api/kelas/1/mahasiswa*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/kelas/1/mata-kuliah*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/kelas/1*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'kelas' => 'TI-1A',
                    'angkatan_kelas_id' => 181,
                    'tahun_akademik_id' => 17,
                    'tahun_akademik' => ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'nama_tahun_akademik' => '2026/2027 Ganjil', 'is_active' => true],
                    'angkatan' => ['id' => 10, 'angkatan' => 2026],
                    'prodi' => ['id' => 1, 'nama_prodi' => 'TRK'],
                ],
            ], 200),
            '*/api/tahun-akademik*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/mata-kuliah*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/users*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/mahasiswa*' => Http::response(['success' => true, 'data' => [['id' => 50, 'nim' => 43326050, 'nama_mahasiswa' => 'Raka Existing', 'tahun_masuk' => 2026]]], 200),
            '*/api/angkatan-kelas/181/mahasiswa/import' => Http::response([
                'success' => true,
                'message' => 'Import selesai: 2 mahasiswa ditambahkan ke kelas.',
                'data' => ['added_count' => 2],
            ], 201),
            '*/api/angkatan-kelas/181/mahasiswa/999' => Http::response([
                'success' => true,
                'message' => 'Mahasiswa berhasil dikeluarkan dari kelas',
            ], 200),
            '*/api/angkatan-kelas/181/mahasiswa' => Http::response([
                'success' => true,
                'message' => 'Berhasil menambahkan mahasiswa ke kelas.',
                'data' => ['added_count' => 2],
            ], 201),
        ]);

        // View shows both Tambah Mahasiswa & Tambah Bulk buttons
        $this->withSession($this->adminSession())
            ->get(route('kelas.show', 1))
            ->assertOk()
            ->assertSee('Tambah Mahasiswa')
            ->assertSee('Tambah Bulk')
            ->assertSee('Raka Existing');

        // 1. Satuan
        $this->withSession($this->adminSession())
            ->post(route('kelas.mahasiswa.store', 1), [
                'mode' => 'single_new',
                'angkatan_kelas_id' => 181,
                'tahun_akademik_id' => 17,
                'nim' => '43326001',
                'nama_mahasiswa' => 'Budi Satuan',
            ])
            ->assertRedirect(route('kelas.show', ['kela' => 1, 'tahun_akademik_id' => 17]))
            ->assertSessionHas('toast.type', 'success');

        // 2. Bulk paste massal (termasuk baris header + tab-separated Excel)
        $this->withSession($this->adminSession())
            ->post(route('kelas.mahasiswa.store', 1), [
                'mode' => 'bulk_text',
                'angkatan_kelas_id' => 181,
                'tahun_akademik_id' => 17,
                'bulk_lines' => "NIM, Nama Mahasiswa\n43326002, Siti Aminah\n43326003\tAndi Excel",
            ])
            ->assertRedirect(route('kelas.show', ['kela' => 1, 'tahun_akademik_id' => 17]))
            ->assertSessionHas('toast.type', 'success');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/angkatan-kelas/181/mahasiswa')
            && is_array($req['mahasiswa'] ?? null)
            && count($req['mahasiswa']) === 2);

        // 3. Bulk import CSV
        $csvFile = UploadedFile::fake()->createWithContent('mhs.csv', "nim,nama_mahasiswa\n43326004,Dina CSV\n");
        $this->withSession($this->adminSession())
            ->post(route('kelas.mahasiswa.import', 1), [
                'angkatan_kelas_id' => 181,
                'tahun_akademik_id' => 17,
                'file' => $csvFile,
            ])
            ->assertRedirect(route('kelas.show', ['kela' => 1, 'tahun_akademik_id' => 17]))
            ->assertSessionHas('toast.type', 'success');

        // 4. Download template CSV
        $this->withSession($this->adminSession())
            ->get(route('kelas.mahasiswa.template', 1))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 5. Keluarkan mahasiswa dari kelas
        $this->withSession($this->adminSession())
            ->delete(route('kelas.mahasiswa.destroy', ['id' => 1, 'enrollmentId' => 999, 'angkatan_kelas_id' => 181, 'tahun_akademik_id' => 17]))
            ->assertRedirect(route('kelas.show', ['kela' => 1, 'tahun_akademik_id' => 17]))
            ->assertSessionHas('toast.type', 'success');
    }

    public function test_mahasiswa_show_auto_fills_history_and_modal_tahun_akademik_from_current_class(): void
    {
        Http::fake([
            '*/api/mahasiswa/88*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 88,
                    'nim' => 43326001,
                    'nim_display' => '4.33.26.0.01',
                    'nama_mahasiswa' => 'Budi TI1A',
                    'tahun_masuk' => 2026,
                    'jenis_pendaftaran' => 'baru',
                    'id_prodi' => 1,
                ],
            ], 200),
            '*/api/enrollment-kelas*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 501,
                        'id_mahasiswa' => 88,
                        'angkatan_kelas_id' => 181,
                        'angkatan_kelas' => [
                            'id' => 181,
                            'tahun_akademik_id' => 17,
                            'kelas' => ['id' => 1, 'kelas' => 'TI-1A'],
                            'angkatan' => ['id' => 10, 'angkatan' => 2026],
                            'tahun_akademik' => ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
                        ],
                    ],
                ],
            ], 200),
            '*/api/status-mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 701,
                        'id_enrollment_mahasiswa_angkatan_kelas' => 501,
                        'status' => 'Aktif',
                        'created_at' => '2026-09-01T08:00:00Z',
                    ],
                ],
            ], 200),
            '*/api/tahun-akademik*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 17, 'tahun' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
                ],
            ], 200),
            '*/api/prodi*' => Http::response(['success' => true, 'data' => [['id' => 1, 'nama_prodi' => 'TRK']]], 200),
            '*/api/angkatan*' => Http::response(['success' => true, 'data' => [['id' => 10, 'angkatan' => 2026]]], 200),
        ]);

        $this->withSession($this->adminSession())
            ->get(route('mahasiswa.show', 88))
            ->assertOk()
            ->assertViewHas('defaultTahunAkademikOption', '17_Gasal')
            ->assertViewHas('defaultTahunAkademikLabel', '2026/2027 Ganjil')
            ->assertSee('2026/2027')
            ->assertSee('Ganjil')
            ->assertSee('TI-1A')
            ->assertSee('Otomatis terisi sesuai kelas saat ini');
    }

    public function test_mahasiswa_show_displays_prestasi_and_can_add_and_delete_prestasi(): void
    {
        Http::fake([
            '*/api/mahasiswa/88*' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 88,
                    'nim' => 43326001,
                    'nim_display' => '4.33.26.0.01',
                    'nama_mahasiswa' => 'Budi Berprestasi',
                    'tahun_masuk' => 2026,
                    'jenis_pendaftaran' => 'baru',
                ],
            ], 200),
            '*/api/enrollment-kelas*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/status-mahasiswa*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/tahun-akademik*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/prodi*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/angkatan*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/jenis-prestasi*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama' => 'Juara 1 Pemrograman Nasional', 'kategori' => 'Akademik', 'tingkat' => 'Nasional'],
                ],
            ], 200),
            '*/api/prestasi-mahasiswa/301*' => Http::response([
                'success' => true,
                'message' => 'Data berhasil dihapus',
            ], 200),
            '*/api/prestasi-mahasiswa*' => function (HttpClientRequest $request) {
                if ($request->method() === 'POST') {
                    return Http::response([
                        'success' => true,
                        'message' => 'Data Prestasi Mahasiswa berhasil ditambahkan',
                        'data' => ['id' => 302, 'id_mahasiswa' => 88, 'nama_aktivitas' => 'Juara 2 Hackathon'],
                    ], 201);
                }

                return Http::response([
                    'success' => true,
                    'data' => [
                        [
                            'id' => 301,
                            'id_mahasiswa' => 88,
                            'nama_aktivitas' => 'Juara 1 Gemastik 2026',
                            'tahun' => 2026,
                            'jenis_prestasi' => ['id' => 1, 'nama' => 'Juara 1 Pemrograman Nasional', 'kategori' => 'Akademik', 'tingkat' => 'Nasional'],
                            'evidence' => [
                                ['id' => 1, 'judul' => 'Sertifikat Gemastik', 'url' => 'https://example.com/gemastik.pdf'],
                            ],
                        ],
                    ],
                ], 200);
            },
        ]);

        // 1. Detail mahasiswa menampilkan prestasi yang sudah diperoleh & tombol Tambah Prestasi
        $this->withSession($this->adminSession())
            ->get(route('mahasiswa.show', 88))
            ->assertOk()
            ->assertSee('Prestasi Mahasiswa')
            ->assertSee('Juara 1 Gemastik 2026')
            ->assertSee('Sertifikat Gemastik')
            ->assertSee('Tambah Prestasi');

        // 2. Tambah prestasi langsung dari detail mahasiswa
        $this->withSession($this->adminSession())
            ->post(route('mahasiswa.prestasi.store', 88), [
                'nama_aktivitas' => 'Juara 2 Hackathon',
                'jenis' => 'Akademik',
                'tahun' => 2026,
                'evidence_url' => 'https://example.com/hackathon.pdf',
                'evidence_judul' => 'Sertifikat Hackathon',
            ])
            ->assertRedirect(route('mahasiswa.show', 88))
            ->assertSessionHas('toast.type', 'success');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/api/prestasi-mahasiswa')
            && $req->method() === 'POST'
            && $req['id_mahasiswa'] === 88
            && $req['id_jenis_prestasi'] === 1
            && $req['nama_aktivitas'] === 'Juara 2 Hackathon'
            && ($req['evidence'][0]['url'] ?? null) === 'https://example.com/hackathon.pdf');

        // 3. Hapus prestasi dari detail mahasiswa
        $this->withSession($this->adminSession())
            ->delete(route('mahasiswa.prestasi.destroy', [88, 301]))
            ->assertRedirect(route('mahasiswa.show', 88))
            ->assertSessionHas('toast.type', 'success');
    }
}
