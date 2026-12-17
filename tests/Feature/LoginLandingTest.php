<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginLandingTest extends TestCase
{
    private function fakeLogin(string $role): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'success' => true,
                'message' => 'Login Berhasil',
                'data' => [
                    'user' => [
                        'id' => 15,
                        'nama' => 'Pengguna Uji',
                        'email' => 'user@polines.ac.id',
                        'role' => $role,
                    ],
                    'authorization' => [
                        'access_token' => 'login-token',
                        'token_type' => 'Bearer',
                    ],
                ],
            ]),
        ]);
    }

    public function test_dosen_lands_on_data_saya_after_login(): void
    {
        $this->fakeLogin('DOSEN');

        $this->post('/login', [
            'email' => 'dosen@polines.ac.id',
            'password' => 'secret',
        ])->assertRedirect(route('dosen.index'));
    }

    public function test_non_dosen_still_lands_on_dashboard_after_login(): void
    {
        $this->fakeLogin('KAPRODI');

        $this->post('/login', [
            'email' => 'kaprodi@polines.ac.id',
            'password' => 'secret',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_logged_in_dosen_visiting_the_login_page_is_sent_to_data_saya(): void
    {
        $this->withSession([
            'access_token' => 'token',
            'user' => ['role' => 'DOSEN'],
        ])->get(route('login'))
            ->assertRedirect(route('dosen.index'));
    }
}
