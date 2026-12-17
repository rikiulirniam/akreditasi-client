<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DosenSelfDataTest extends TestCase
{
    public function test_dosen_is_redirected_to_their_own_detail_by_email(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => [
                    'data' => [
                        [
                            'id_dosen' => 1,
                            'nama_dosen' => 'Prof. Dr. Ir. KURNIANINGSIH S.T., M.T.',
                            'email' => 'kurnianingsih@polines.ac.id',
                        ],
                    ],
                    'last_page' => 1,
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'test-token',
            'user' => [
                'id' => 15,
                'role' => 'DOSEN',
                'nama' => 'Prof. Dr. Ir. Kurnianingsih S.T., M.T.',
                'email' => 'kurnianingsih@polines.ac.id',
            ],
        ])->get(route('dosen.index'))
            ->assertRedirect(route('dosen.show', 1));
    }

    public function test_dosen_sidebar_puts_data_saya_first_and_lists_all_self_service_menus(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => []])]);

        $response = $this->withSession([
            'access_token' => 'test-token',
            'user' => ['id' => 15, 'role' => 'DOSEN', 'nama' => 'Dosen Uji', 'email' => 'dosen@polines.ac.id'],
        ])->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Data Saya')
            ->assertSee('Tugas Saya')
            ->assertSee('Luaran Saya')
            ->assertSee('Evidence');

        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'Tugas Saya'), strpos($content, 'Data Saya'));
    }

    public function test_dosen_can_open_luaran_and_evidence_pages(): void
    {
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'data' => ['data' => [], 'total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1],
            ]),
        ]);

        $session = [
            'access_token' => 'test-token',
            'user' => ['id' => 15, 'role' => 'DOSEN', 'nama' => 'Dosen Uji', 'email' => 'dosen@polines.ac.id'],
        ];

        $this->withSession($session)->get(route('luaran.index'))->assertOk();
        $this->withSession($session)->get(route('evidence.index'))->assertOk();
    }

    public function test_unmatched_email_does_not_use_the_sso_user_id(): void
    {
        Http::fake([
            '*/dosen*' => Http::response([
                'success' => true,
                'data' => ['data' => [], 'last_page' => 1],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'test-token',
            'user' => [
                'id' => 15,
                'role' => 'DOSEN',
                'nama' => 'Dosen Tidak Terdaftar',
                'email' => 'tidak.terdaftar@polines.ac.id',
            ],
        ])->get(route('dosen.index'))
            ->assertForbidden();
    }
}
