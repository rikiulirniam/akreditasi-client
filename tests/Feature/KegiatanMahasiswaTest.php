<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KegiatanMahasiswaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function authSession(): array
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'sub' => 1,
            'exp' => time() + 3600,
            'user' => ['nama' => 'Admin Test', 'role' => 'Admin', 'email' => 'admin@example.com'],
        ]));

        return [
            'access_token' => "{$header}.{$payload}.".base64_encode('fake_signature'),
            'user' => ['nama' => 'Admin Test', 'role' => 'Admin'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function kegiatanPayload(): array
    {
        return [
            'mahasiswa_id' => 1,
            'tahun_akademik_id' => 2,
            'nama_kegiatan' => 'Kompetisi Kampus',
            'jenis_kegiatan' => 'Lomba',
            'peran' => 'Peserta',
            'tingkat' => 'Polines',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-02',
            'penyelenggara' => 'BEM',
            'status_validasi' => 'Pending',
        ];
    }

    public function test_failed_create_shows_the_api_error_without_creating_a_session_copy(): void
    {
        Http::fake([
            '*/api/kegiatan-mahasiswa' => Http::response([
                'success' => false,
                'message' => 'Kegiatan tidak dapat disimpan.',
            ], 422),
        ]);

        $response = $this->withSession($this->authSession())
            ->from(route('kegiatan-mahasiswa.create'))
            ->post(route('kegiatan-mahasiswa.store'), $this->kegiatanPayload());

        $response->assertRedirect(route('kegiatan-mahasiswa.create'));
        $response->assertSessionHas('toast.message', 'Kegiatan tidak dapat disimpan.');
        $response->assertSessionMissing('custom_kegiatan_mahasiswa_list');
    }

    public function test_create_sends_multiple_evidence_links_to_the_api(): void
    {
        Http::fake([
            '*/api/kegiatan-mahasiswa' => Http::response([
                'success' => true,
                'message' => 'Kegiatan berhasil ditambahkan.',
                'data' => ['id' => 10],
            ], 201),
        ]);

        $response = $this->withSession($this->authSession())
            ->post(route('kegiatan-mahasiswa.store'), array_merge($this->kegiatanPayload(), [
                'link_evidence' => [
                    'https://example.com/evidence-1',
                    '',
                    'https://example.com/evidence-2',
                ],
            ]));

        $response->assertRedirect(route('kegiatan-mahasiswa.index'));
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/api/kegiatan-mahasiswa')
            && $request->data()['link_evidence'] === [
                'https://example.com/evidence-1',
                'https://example.com/evidence-2',
            ]);
        $response->assertSessionMissing('custom_kegiatan_mahasiswa_list');
    }

    public function test_create_and_edit_forms_render_repeater_evidence_fields(): void
    {
        Http::fake([
            '*/api/kegiatan-mahasiswa/10' => Http::response([
                'success' => true,
                'data' => array_merge($this->kegiatanPayload(), [
                    'id' => 10,
                    'link_evidence' => [
                        'https://example.com/evidence-1',
                        'https://example.com/evidence-2',
                    ],
                ]),
            ], 200),
            '*' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $createResponse = $this->withSession($this->authSession())
            ->get(route('kegiatan-mahasiswa.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('name="link_evidence[]"', false);
        $createResponse->assertSee('addLinkEvidence', false);

        $editResponse = $this->withSession($this->authSession())
            ->get(route('kegiatan-mahasiswa.edit', 10));
        $editResponse->assertOk();
        $editResponse->assertSee('https://example.com/evidence-1');
        $editResponse->assertSee('https://example.com/evidence-2');
    }

    public function test_failed_update_shows_the_api_error_and_does_not_save_a_session_copy(): void
    {
        Http::fake([
            '*/api/kegiatan-mahasiswa/10' => Http::response([
                'success' => false,
                'message' => 'Perubahan kegiatan ditolak.',
            ], 422),
        ]);

        $response = $this->withSession($this->authSession())
            ->from(route('kegiatan-mahasiswa.edit', 10))
            ->put(route('kegiatan-mahasiswa.update', 10), $this->kegiatanPayload());

        $response->assertRedirect(route('kegiatan-mahasiswa.edit', 10));
        $response->assertSessionHas('toast.message', 'Perubahan kegiatan ditolak.');
        $response->assertSessionMissing('custom_kegiatan_mahasiswa_list');
        $response->assertSessionMissing('deleted_kegiatan_mahasiswa_ids');
    }
}
