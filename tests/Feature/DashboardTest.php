<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function getFakeToken(): string
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'sub' => 1,
            'exp' => time() + 3600,
            'user' => [
                'nama' => 'Superadmin',
                'role' => 'SUPERADMIN',
                'email' => 'superadmin@example.com',
            ],
        ]));
        $signature = base64_encode('fake_signature');

        return "{$header}.{$payload}.{$signature}";
    }

    protected function authSession(): array
    {
        return [
            'access_token' => $this->getFakeToken(),
            'user' => [
                'nama' => 'Superadmin',
                'role' => 'SUPERADMIN',
                'email' => 'superadmin@example.com',
            ],
        ];
    }

    public function test_dashboard_redirects_unauthenticated_user_to_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_dashboard_redirects_kaprodi_role_to_kaprodi_dashboard(): void
    {
        $response = $this->withSession([
            'access_token' => $this->getFakeToken(),
            'user' => [
                'nama' => 'Kaprodi TRPL',
                'role' => 'KAPRODI',
                'email' => 'kaprodi@example.com',
            ],
        ])->get(route('dashboard'));

        $response->assertRedirect(route('kaprodi.dashboard'));
    }

    public function test_root_redirects_kaprodi_role_to_kaprodi_dashboard(): void
    {
        $response = $this->withSession([
            'access_token' => $this->getFakeToken(),
            'user' => [
                'nama' => 'Kaprodi TRPL',
                'role' => 'KAPRODI',
                'email' => 'kaprodi@example.com',
            ],
        ])->get('/');

        $response->assertRedirect(route('kaprodi.dashboard'));
    }

    public function test_kaprodi_dashboard_renders_async_data_summary(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects*' => Http::response([
                'success' => true,
                'data' => [['id' => 42, 'nama_project' => 'Akreditasi Informatika']],
            ]),
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $response = $this->withSession([
            'access_token' => $this->getFakeToken(),
            'user' => [
                'nama' => 'Kaprodi TRPL',
                'role' => 'KAPRODI',
                'email' => 'kaprodi@example.com',
            ],
        ])->get(route('kaprodi.dashboard'));

        $response->assertOk();
        $response->assertSee('Rekap skor sementara');
        $response->assertSee('Status audit SPMI');
        $response->assertSee('Monitoring progres pengisian borang prodi');
        $response->assertSee('Ringkasan data project');
        $response->assertSee('Mahasiswa Aktif');
        $response->assertSee('Jabatan Fungsional Dosen');
        $response->assertSee('Pengabdian kepada Masyarakat');
        $response->assertSee('Selengkapnya');
        $response->assertSee('Memuat ringkasan data...');
        $response->assertSee('data-summary');
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/data-summary'));

        // Memastikan urutan posisi: Rekap skor sementara muncul sebelum Monitoring progres
        $content = $response->getContent();
        $rekapPos = strpos($content, 'Rekap skor sementara');
        $auditPos = strpos($content, 'Status audit SPMI');
        $monitoringPos = strpos($content, 'Monitoring progres pengisian borang prodi');

        $this->assertNotFalse($rekapPos);
        $this->assertNotFalse($auditPos);
        $this->assertNotFalse($monitoringPos);
        $this->assertTrue($rekapPos < $monitoringPos, 'Rekap skor harus berada di atas Monitoring progres');
        $this->assertTrue($auditPos < $monitoringPos, 'Status audit SPMI harus berada di atas Monitoring progres');
    }

    public function test_project_data_summary_proxy_preserves_backend_groups_without_invented_fields(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects/42/data-summary' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        'project' => ['id' => 1, 'id_prodi' => 101, 'tahun' => 2026],
                        'prodi' => null,
                        'mahasiswa' => ['total_aktif' => 675, 'source' => 'akademik:/api/mahasiswa'],
                        'dosen' => [
                            'total_dosen' => 10,
                            'total_s3_doktor' => 3,
                            'persentase_s3' => '30.00%',
                            'jabatan_fungsional' => [
                                'guru_besar' => 0,
                                'lektor_kepala' => 0,
                                'lektor' => 0,
                                'asisten_ahli' => 10,
                            ],
                            'dosen_tersertifikasi' => 10,
                            'daftar_dosen' => [
                                [
                                    'nidn' => '0026047903',
                                    'nama' => '-',
                                    'pendidikan_terakhir' => 'S3',
                                    'jabatan_akademik' => 'Asisten Ahli',
                                    'status_dosen' => 'DTPS',
                                ],
                            ],
                        ],
                        'tridharma' => [
                            'penelitian' => [
                                'total_kegiatan' => 4,
                                'melibatkan_mahasiswa' => 3,
                                'hibah_nasional_bima' => 0,
                                'hibah_internal_polines' => 0,
                                'hibah_internasional' => 0,
                                'mandiri' => 0,
                            ],
                            'pkm' => [
                                'total_kegiatan' => 2,
                                'melibatkan_mahasiswa' => 1,
                                'hibah_pkm_nasional' => 0,
                                'hibah_internal' => 0,
                                'hibah_internasional' => 0,
                            ],
                            'publikasi' => [
                                'jurnal_internasional_scopus' => 6,
                                'jurnal_nasional_sinta' => 10,
                                'prosiding_seminar_ieee' => 0,
                                'buku_isbn' => 0,
                            ],
                            'hki' => [
                                'paten_terdaftar' => 0,
                                'hak_cipta_program_komputer' => 0,
                            ],
                            'kerjasama_dudika_aktif' => 2,
                            '_meta' => [
                                'source' => 'api',
                                'available' => true,
                                'endpoints' => ['/kegiatan', '/luaran', '/kerja-sama'],
                            ],
                        ],
                        'meta' => [
                            'is_simulation' => false,
                            'pending' => [
                                'akademik:/api/tracer-study',
                                'tridharma:pendanaan kegiatan',
                            ],
                        ],
                    ],
                ])
                ->push([
                    'success' => true,
                    'data' => null,
                    'is_simulation' => false,
                ]),
            '*' => Http::response([
                'success' => true,
                'data' => [],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => $this->getFakeToken(),
            'user' => [
                'nama' => 'Kaprodi TRPL',
                'role' => 'KAPRODI',
                'email' => 'kaprodi@example.com',
            ],
        ])->getJson(route('kaprodi.project.data-summary', 42));

        $response->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.project.id', 1)
            ->assertJsonPath('data.project.id_prodi', 101)
            ->assertJsonPath('data.prodi', null)
            ->assertJsonPath('data.mahasiswa.total_aktif', 675)
            ->assertJsonPath('data.mahasiswa.source', 'akademik:/api/mahasiswa')
            ->assertJsonPath('data.dosen.total_s3_doktor', 3)
            ->assertJsonPath('data.dosen.jabatan_fungsional.asisten_ahli', 10)
            ->assertJsonPath('data.dosen.daftar_dosen.0.nidn', '0026047903')
            ->assertJsonPath('data.tridharma.penelitian.total_kegiatan', 4)
            ->assertJsonPath('data.tridharma.publikasi.jurnal_internasional_scopus', 6)
            ->assertJsonPath('data.tridharma._meta.endpoints.2', '/kerja-sama')
            ->assertJsonPath('data.meta.is_simulation', false)
            ->assertJsonPath('data.pending.1', 'tridharma:pendanaan kegiatan');

        $summaryData = $response->json('data');
        $this->assertArrayNotHasKey('mahasiswa_aktif', $summaryData);
        $this->assertArrayNotHasKey('lulusan', $summaryData);

        $emptyResponse = $this->getJson(route('kaprodi.project.data-summary', 42));
        $emptyResponse->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.is_simulation', false);
    }

    public function test_project_data_summary_proxy_surfaces_upstream_errors(): void
    {
        Http::fake([
            'https://akreditasi.fayra.my.id/api/v1/projects/42/data-summary' => Http::response([
                'success' => false,
                'message' => 'Upstream unavailable',
            ], 503),
        ]);

        $response = $this->withSession([
            'access_token' => $this->getFakeToken(),
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->getJson(route('kaprodi.project.data-summary', 42));

        $response->assertStatus(503)
            ->assertJsonPath('message', 'Upstream unavailable');
    }

    public function test_dashboard_renders_successfully_with_figma_layout_and_data(): void
    {
        Http::fake([
            'https://akademik.fayra.my.id/api/*' => Http::response([], 500),
            'https://tridharma.fayra.my.id/api/*' => Http::response([], 500),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('PUSAT KENDALI SISTEM');
        $response->assertSee('Selamat datang', false);
        $response->assertSee('STATUS SISTEM');
        $response->assertSee('Semua layanan normal');
        $response->assertSee('Pantau indikator kerja utama dan kesiapan data akreditasi Program Studi dari satu tempat');

        // 6 Top KPI Clean State
        $response->assertSee('Mahasiswa Aktif');
        $response->assertSee('SEMESTER BERJALAN');
        $response->assertSee('Mahasiswa Baru');
        $response->assertSee('Lulus Tepat Waktu');
        $response->assertSee('TARGET MINIMUM : 85%');
        $response->assertSee('Rata-Rata IPK');
        $response->assertSee('SKALA 4.00');
        $response->assertSee('Prestasi Nasional');
        $response->assertSee('Prestasi Internasional');

        // Ringkasan Tri Dharma
        $response->assertSee('RINGKASAN TRI DHARMA');
        $response->assertSee('DTPS');
        $response->assertSee('Dosen S3');
        $response->assertSee('Lektor Kepala');
        $response->assertSee('Penelitian');
        $response->assertSee('Publikasi Scopus');
        $response->assertSee('HKI');
        $response->assertSee('PKM');
        $response->assertSee('Kerja Sama Aktif');

        // Tren Charts & Prestasi Table
        $response->assertSee('TREN RATA-RATA IPK & KELULUSAN', false);
        $response->assertSee('TREN PENERIMAAN MAHASISWA BARU & PRESTASI', false);
        $response->assertSee('PRESTASI MAHASISWA TERBARU');
        $response->assertSee('Belum ada data prestasi mahasiswa.');
        $response->assertDontSee('Gerald Manunggal Fauzi');
        $response->assertDontSee('UI/UX Miaw Miaw');
    }

    public function test_dashboard_displays_live_tridharma_metrics_from_api(): void
    {
        Http::fake([
            'https://tridharma.fayra.my.id/api/v1/dosen/statistik' => Http::response([
                'success' => true,
                'data' => [
                    'total_aktif' => 28,
                    'sebaran_pendidikan' => [
                        ['jenjang' => 'S2', 'total_dosen' => 12],
                        ['jenjang' => 'S3', 'total_dosen' => 11],
                    ],
                    'sebaran_jabatan' => [
                        ['nama_jabatan' => 'Asisten Ahli', 'total_dosen' => 6],
                        ['nama_jabatan' => 'Lektor Kepala', 'total_dosen' => 7],
                    ],
                ],
            ]),
            'https://tridharma.fayra.my.id/api/v1/tridharma/summary*' => Http::response([
                'success' => true,
                'data' => [
                    'kegiatan' => [
                        'penelitian' => ['total' => 48],
                        'pkm' => ['total' => 31],
                    ],
                    'luaran' => [
                        'by_jenis' => [
                            'HKI' => 19,
                            'Jurnal Internasional' => 25,
                        ],
                    ],
                ],
            ]),
            'https://tridharma.fayra.my.id/api/v1/kerjasama/aktif*' => Http::response([
                'success' => true,
                'data' => [
                    'total_aktif' => 24,
                ],
            ]),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('28'); // DTPS
        $response->assertSee('11'); // Dosen S3
        $response->assertSee('7');  // Lektor Kepala
        $response->assertSee('48'); // Penelitian
        $response->assertSee('25'); // Publikasi Scopus / Internasional
        $response->assertSee('19'); // HKI
        $response->assertSee('31'); // PKM
        $response->assertSee('24'); // Kerja Sama Aktif
    }

    public function test_dashboard_displays_live_akademik_metrics_and_prestasi_from_api(): void
    {
        Http::fake([
            'https://akademik.fayra.my.id/api/mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nim' => 101, 'nama_mahasiswa' => 'Mhs 1', 'tahun_masuk' => 2026, 'tanggal_kelulusan' => null, 'masa_studi_bulan' => 0],
                    ['id' => 2, 'nim' => 102, 'nama_mahasiswa' => 'Mhs 2', 'tahun_masuk' => 2026, 'tanggal_kelulusan' => null, 'masa_studi_bulan' => 0],
                    ['id' => 3, 'nim' => 103, 'nama_mahasiswa' => 'Mhs 3', 'tahun_masuk' => 2025, 'tanggal_kelulusan' => null, 'masa_studi_bulan' => 0],
                    ['id' => 4, 'nim' => 104, 'nama_mahasiswa' => 'Mhs 4', 'tahun_masuk' => 2020, 'tanggal_kelulusan' => '2024-08-01', 'masa_studi_bulan' => 48],
                    ['id' => 5, 'nim' => 105, 'nama_mahasiswa' => 'Mhs 5', 'tahun_masuk' => 2020, 'tanggal_kelulusan' => '2024-08-01', 'masa_studi_bulan' => 60],
                ],
            ]),
            'https://akademik.fayra.my.id/api/nilai-mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'bobot' => 3.80],
                    ['id' => 2, 'bobot' => 3.90],
                ],
            ]),
            'https://akademik.fayra.my.id/api/prestasi-mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'nama_aktivitas' => 'Juara 1 Hackathon Nasional IoT',
                        'tahun' => 2026,
                        'mahasiswa' => ['id' => 1, 'nama_mahasiswa' => 'Dasi Hayu Permana'],
                    ],
                    [
                        'id' => 2,
                        'nama_aktivitas' => 'Finalis Huawei ICT Competition Regional Asia Pacific',
                        'tahun' => 2026,
                        'mahasiswa' => ['id' => 2, 'nama_mahasiswa' => 'Pranaja Luthfi Belian'],
                    ],
                ],
            ]),
            'https://tridharma.fayra.my.id/api/*' => Http::response([], 500),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        // Mahasiswa Aktif = 3 (Mhs 1, 2, 3)
        $response->assertSee('3');
        // Mahasiswa Baru (Angkatan 2026) = 2 (Mhs 1, 2)
        $response->assertSee('2');
        // Lulus Tepat Waktu = 50% (1 dari 2 lulus masa_studi_bulan <= 48)
        $response->assertSee('50 %');
        // Rata-Rata IPK = 3.85
        $response->assertSee('3.85');
        // Prestasi
        $response->assertSee('Dasi Hayu Permana');
        $response->assertSee('Juara 1 Hackathon Nasional IoT');
        $response->assertSee('Pranaja Luthfi Belian');
        $response->assertSee('Finalis Huawei ICT Competition Regional Asia Pacific');
    }

    public function test_dashboard_displays_dynamic_tren_ipk_and_kelulusan_from_api(): void
    {
        Http::fake([
            'https://akademik.fayra.my.id/api/mahasiswa/tren*' => Http::response([
                'success' => true,
                'data' => [
                    'years' => ['2022', '2023', '2024', '2025', '2026'],
                    'ipk' => [3.25, 3.45, 3.60, 3.65, 3.70],
                    'kelulusan' => [70, 85, 80, 90, 88],
                ],
            ]),
            'https://akademik.fayra.my.id/api/*' => Http::response([], 500),
            'https://tridharma.fayra.my.id/api/*' => Http::response([], 500),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('3.25');
        $response->assertSee('3.45');
        $response->assertSee('3.60');
        $response->assertSee('3.65');
        $response->assertSee('3.70');
        $response->assertSee('70%');
        $response->assertSee('85%');
        $response->assertSee('80%');
        $response->assertSee('90%');
        $response->assertSee('88%');
    }

    public function test_dashboard_displays_real_kpi_from_dashboard_pendidikan_api(): void
    {
        Http::fake([
            'https://akademik.fayra.my.id/api/dashboard/pendidikan*' => Http::response([
                'success' => true,
                'data' => [
                    'mahasiswa_aktif_riil' => 520,
                    'mahasiswa_baru' => 140,
                    'total_lulusan' => 95,
                    'jumlah_lulus_tepat_waktu' => 85,
                    'persen_lulus_tepat_waktu' => 89.47,
                    'ipk_rata_rata_tertimbang' => 3.65,
                    'rekap_prestasi_per_tingkat' => [
                        'Nasional' => 42,
                        'Internasional' => 18,
                        'Provinsi' => 15,
                    ],
                ],
            ]),
            'https://akademik.fayra.my.id/api/prestasi-mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 10,
                        'nama_aktivitas' => 'Juara 1 Lomba Programming Nasional',
                        'tahun' => 2026,
                        'mahasiswa' => ['id' => 1, 'nama_mahasiswa' => 'Dasi Hayu Permana'],
                    ],
                ],
            ]),
            'https://akademik.fayra.my.id/api/*' => Http::response([], 500),
            'https://tridharma.fayra.my.id/api/*' => Http::response([], 500),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        // Lian's A-2 endpoint KPI metrics
        $response->assertSee('520'); // Mahasiswa Aktif
        $response->assertSee('140'); // Mahasiswa Baru
        $response->assertSee('89 %'); // Persen Lulus Tepat Waktu
        $response->assertSee('3.65'); // Rata-Rata IPK
        $response->assertSee('42');   // Prestasi Nasional
        $response->assertSee('18');   // Prestasi Internasional
        $response->assertSee('Dasi Hayu Permana');
        $response->assertSee('Juara 1 Lomba Programming Nasional');
    }

    public function test_dashboard_displays_tren_penerimaan_mahasiswa_baru_dan_prestasi(): void
    {
        Http::fake([
            'https://akademik.fayra.my.id/api/mahasiswa/tren*' => Http::response([
                'success' => true,
                'data' => [
                    'years' => ['2023', '2024', '2025', '2026'],
                    'jumlah_mahasiswa_baru' => [80, 95, 110, 130],
                    'ipk' => [3.20, 3.35, 3.50, 3.65],
                    'kelulusan' => [75, 80, 85, 90],
                ],
            ]),
            'https://akademik.fayra.my.id/api/prestasi-mahasiswa*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama_aktivitas' => 'Prestasi 1', 'tahun' => 2023, 'mahasiswa' => ['nama_mahasiswa' => 'Mhs 1']],
                    ['id' => 2, 'nama_aktivitas' => 'Prestasi 2', 'tahun' => 2024, 'mahasiswa' => ['nama_mahasiswa' => 'Mhs 2']],
                    ['id' => 3, 'nama_aktivitas' => 'Prestasi 3', 'tahun' => 2024, 'mahasiswa' => ['nama_mahasiswa' => 'Mhs 3']],
                    ['id' => 4, 'nama_aktivitas' => 'Prestasi 4', 'tahun' => 2026, 'mahasiswa' => ['nama_mahasiswa' => 'Mhs 4']],
                ],
            ]),
            'https://akademik.fayra.my.id/api/*' => Http::response([], 500),
            'https://tridharma.fayra.my.id/api/*' => Http::response([], 500),
        ]);

        $response = $this->withSession($this->authSession())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('TREN PENERIMAAN MAHASISWA BARU & PRESTASI', false);
        $response->assertSee('Mahasiswa Baru (Orang)');
        $response->assertSee('Prestasi Mahasiswa');
        // Years & data points
        $response->assertSee('130');
        $response->assertSee('110');
    }
}
