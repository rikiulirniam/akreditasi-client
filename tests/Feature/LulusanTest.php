<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LulusanTest extends TestCase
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
                'nama' => 'Admin Test',
                'role' => 'Admin',
                'email' => 'admin@example.com',
            ],
        ]));
        $signature = base64_encode('fake_signature');

        return "{$header}.{$payload}.{$signature}";
    }

    protected function authSession(): array
    {
        return [
            'access_token' => $this->getFakeToken(),
            'user' => ['nama' => 'Admin Test', 'role' => 'Admin'],
        ];
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get(route('lulusan.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_lulusan_index_with_summary_cards_and_badges(): void
    {
        Http::fake([
            '*/api/mahasiswa/tren*' => Http::response([
                'success' => true,
                'data' => [
                    'years' => [2022, 2023, 2024],
                    'jumlah_mahasiswa_baru' => [120, 130, 140],
                    'rata_ipk_lulusan' => [3.45, 3.50, 3.55],
                    'rata_masa_studi_bulan' => [46.0, 45.2, 44.5],
                    'persen_lulus_tepat_waktu' => [82.0, 85.0, 88.0],
                    'rata_masa_tunggu_bulan' => [4.2, 3.8, 3.5],
                ],
            ], 200),
            '*/api/lulusan/ringkasan*' => Http::response([
                'success' => true,
                'data' => [
                    'total_lulusan' => 120,
                    'rata_rata_masa_studi_bulan' => 44.5,
                    'rata_rata_ipk' => 3.54,
                    'persen_lulus_tepat_waktu' => 87.5,
                    'jumlah_lulus_tepat_waktu' => 105,
                    'rata_rata_masa_tunggu_bulan' => 3.8,
                    'distribusi_ipk' => [
                        '< 2.75' => 5,
                        '2.75 - 3.00' => 15,
                        '3.01 - 3.50' => 60,
                        '> 3.50' => 40,
                    ],
                ],
            ], 200),
            '*/api/lulusan*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 12,
                        'nim' => 33420005,
                        'nim_display' => '3.34.20.0.05',
                        'nama_mahasiswa' => 'Budi Santoso',
                        'tahun_masuk' => 2020,
                        'jenis_pendaftaran' => 'baru',
                        'tanggal_kelulusan' => '2024-08-25',
                        'jenjang_prodi' => 'D4',
                        'batas_masa_studi_bulan' => 48,
                        'masa_studi_bulan' => 48,
                        'masa_tunggu_bulan' => 3.5,
                        'ipk_riil' => 3.78,
                        'total_sks' => 144,
                        'lulus_tepat_waktu' => true,
                    ],
                    [
                        'id' => 13,
                        'nim' => 33420006,
                        'nim_display' => '3.34.20.0.06',
                        'nama_mahasiswa' => 'Siti Aminah',
                        'tahun_masuk' => 2019,
                        'jenis_pendaftaran' => 'transfer',
                        'tanggal_kelulusan' => '2024-08-25',
                        'jenjang_prodi' => 'D4',
                        'batas_masa_studi_bulan' => 48,
                        'masa_studi_bulan' => 54,
                        'masa_tunggu_bulan' => 4.0,
                        'ipk_riil' => 3.45,
                        'total_sks' => 144,
                        'lulus_tepat_waktu' => false,
                    ],
                ],
                'pagination' => [
                    'total' => 2,
                    'per_page' => 25,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
            '*/api/prodi*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'nama_prodi' => 'Teknologi Rekayasa Komputer', 'jenjang' => 'D4'],
                ],
            ], 200),
            '*/api/angkatan*' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'angkatan' => 2020],
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.index'));

        $response->assertStatus(200);
        $response->assertSee('Lulusan');
        $response->assertSee('Tren Kelulusan Tepat Waktu');
        $response->assertSee('Tren Masa Studi Lulusan');
        $response->assertSee('Tren Masa Tunggu Lulusan');
        $response->assertSee('Distribusi IPK Lulusan');
        $response->assertSee('Rata-Rata Masa Tunggu');
        $response->assertSee('120'); // Total lulusan
        $response->assertSee('87.5%'); // Persen tepat waktu
        $response->assertSee('3.54'); // Rata-rata IPK
        $response->assertSee('3.8'); // Rata-rata masa tunggu
        $response->assertSee('Budi Santoso');
        $response->assertSee('3.34.20.0.05');
        $response->assertSee('Tepat Waktu');
        $response->assertSee('Siti Aminah');
        $response->assertSee('Terlambat');
        $response->assertSee('48 bln');
        $response->assertDontSee('/ 48 bln');
        $response->assertDontSee('Total SKS');
        $response->assertDontSee('IPK Riil');
    }

    public function test_authenticated_user_can_view_lulusan_show_detail(): void
    {
        Http::fake([
            '*/api/lulusan*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 12,
                        'nim' => '33420005',
                        'nim_display' => '3.34.20.0.05',
                        'nama_mahasiswa' => 'Budi Santoso',
                        'tahun_masuk' => 2020,
                        'jenis_pendaftaran' => 'baru',
                        'tanggal_kelulusan' => '2024-08-25',
                        'jenjang_prodi' => 'D4',
                        'batas_masa_studi_bulan' => 48,
                        'masa_studi_bulan' => 48,
                        'masa_tunggu_bulan' => 3,
                        'tempat_kerja' => 'PT Bank Mandiri',
                        'ipk_riil' => 3.78,
                        'total_sks' => 144,
                        'lulus_tepat_waktu' => true,
                    ],
                ],
                'pagination' => [
                    'total' => 1,
                    'per_page' => 10,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.show', '33420005'));

        $response->assertStatus(200);
        $response->assertSee('Detail Lulusan');
        $response->assertSee('Budi Santoso');
        $response->assertSee('3.34.20.0.05');
        $response->assertSee('Tepat Waktu');
        $response->assertSee('PT Bank Mandiri');
        $response->assertSee('Masa Tunggu Kerja');
        $response->assertSee('Kembali ke Daftar Lulusan');
        $response->assertSee('Edit Data');
    }

    public function test_detail_matches_correct_student_by_query_params_and_not_first_item(): void
    {
        Http::fake([
            '*/api/lulusan*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'nim' => '4.33.22.0.01',
                        'nim_display' => '4.33.22.0.01',
                        'nama_mahasiswa' => 'Ahmad Pratama Mahendra',
                        'tahun_masuk' => 2022,
                        'tanggal_kelulusan' => '2026-08-25',
                        'jenjang_prodi' => 'D4',
                        'masa_studi_bulan' => 48,
                    ],
                    [
                        'id' => 99,
                        'nim' => '3.34.19.0.20',
                        'nim_display' => '3.34.19.0.20',
                        'nama_mahasiswa' => 'Lulusan 2023 Spesifik',
                        'tahun_masuk' => 2019,
                        'tanggal_kelulusan' => '2023-08-20',
                        'jenjang_prodi' => 'D4',
                        'masa_studi_bulan' => 48,
                    ],
                ],
                'pagination' => [
                    'total' => 2,
                    'per_page' => 200,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.show', [
                'nim' => '3.34.19.0.20',
                'id' => 99,
                'tahun_lulus' => 2023,
                'angkatan' => 2019,
            ]));

        $response->assertStatus(200);
        $response->assertSee('Lulusan 2023 Spesifik');
        $response->assertDontSee('Ahmad Pratama Mahendra');
    }

    public function test_lulusan_show_redirects_with_error_when_student_not_found(): void
    {
        Http::fake([
            '*/api/lulusan*' => Http::response([
                'success' => true,
                'data' => [],
                'pagination' => ['total' => 0],
            ], 200),
            '*/api/mahasiswa/*' => Http::response([
                'success' => false,
                'message' => 'Not found',
            ], 404),
        ]);

        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.show', '999999999'));

        $response->assertRedirect(route('lulusan.index'));
        $response->assertSessionHas('toast.type', 'error');
        $response->assertSessionHas('toast.message', 'Data lulusan dengan NIM 999999999 tidak ditemukan.');
    }

    public function test_authenticated_user_can_view_lulusan_edit_page(): void
    {
        Http::fake([
            '*/api/mahasiswa/12' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 12,
                    'nim' => '33420005',
                    'nim_display' => '3.34.20.0.05',
                    'nama_mahasiswa' => 'Budi Santoso',
                    'tahun_masuk' => 2020,
                    'tanggal_kelulusan' => '2024-08-25',
                    'masa_tunggu_bulan' => 3,
                    'tempat_kerja' => 'PT Bank Mandiri',
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.edit', 12));

        $response->assertStatus(200);
        $response->assertSee('Edit Data Lulusan');
        $response->assertSee('Budi Santoso');
        $response->assertSee('3.34.20.0.05');
        $response->assertSee('2024-08-25');
        $response->assertSee('PT Bank Mandiri');
    }

    public function test_authenticated_user_can_update_lulusan_data(): void
    {
        Http::fake([
            '*/api/mahasiswa/12' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 12,
                    'nim' => '33420005',
                    'nim_display' => '3.34.20.0.05',
                    'nama_mahasiswa' => 'Budi Santoso',
                    'tahun_masuk' => 2020,
                    'tanggal_kelulusan' => '2024-09-01',
                    'masa_studi_bulan' => 48,
                    'masa_tunggu_bulan' => 2,
                    'tempat_kerja' => 'PT Telkom Indonesia',
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->authSession())
            ->put(route('lulusan.update', 12), [
                'nama_mahasiswa' => 'Budi Santoso',
                'nim' => '33420005',
                'tahun_masuk' => 2020,
                'jenis_pendaftaran' => 'baru',
                'tanggal_kelulusan' => '2024-09-01',
                'masa_studi_bulan' => 48,
                'masa_tunggu_bulan' => 2,
                'tempat_kerja' => 'PT Telkom Indonesia',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('toast.type', 'success');
    }

    public function test_dashboard_route_redirects_to_lulusan_index(): void
    {
        $response = $this->withSession($this->authSession())
            ->get(route('lulusan.dashboard'));

        $response->assertRedirect(route('lulusan.index'));
    }
}
