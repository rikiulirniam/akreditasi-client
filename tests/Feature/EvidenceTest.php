<?php

namespace Tests\Feature;

use App\Services\TridharmaService;
use App\Support\EvidenceUrl;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EvidenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function authenticate(?string $role = 'KAPRODI'): static
    {
        return $this->withSession([
            'access_token' => 'test-token',
            'user' => [
                'id' => 1,
                'nama' => 'Test User',
                'role' => $role,
            ],
        ]);
    }

    public function test_evidence_uses_its_scoped_api_url_without_changing_other_tridharma_requests(): void
    {
        config([
            'services.tridharma.base_url' => 'https://tridharma.fayra.my.id/api',
            'services.evidence.base_url' => 'http://localhost:8000/api',
        ]);

        Http::fake([
            '*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->authenticate()->get(route('evidence.index'))->assertOk();

        $tridharmaService = app(TridharmaService::class);
        $tridharmaService->getEvidenceById(10);
        $tridharmaService->createEvidence([
            'nama_file' => 'Proposal Penelitian 2026',
            'url_drive' => 'https://drive.google.com/file/d/evidence-10/view',
            'jenis_dokumen' => 'Proposal',
            'tanggal_upload' => '2026-11-20',
        ]);
        $tridharmaService->updateEvidence(10, [
            'nama_file' => 'Proposal Penelitian 2026 Revisi',
            'jenis_dokumen' => 'Proposal',
        ]);
        $tridharmaService->deleteEvidence(10);
        $tridharmaService->changeEvidenceLink(10, [
            'url_drive_baru' => 'https://onedrive.live.com/edit.aspx?cid=newlink',
            'alasan_perubahan' => 'Pindah ke OneDrive.',
        ]);
        $tridharmaService->validateEvidence(10, [
            'status_validasi' => 'Valid',
            'catatan_validasi' => 'Dokumen sesuai.',
        ]);
        $tridharmaService->getDosenList();

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
            && str_starts_with($request->url(), 'http://localhost:8000/api/evidence'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
            && str_ends_with($request->url(), '/api/evidence/10')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/api/evidence/10')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/api/evidence/10')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence/10/ganti-link')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence/10/validasi')
            && str_starts_with($request->url(), 'http://localhost:8000/'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://tridharma.fayra.my.id/api/dosen'));
    }

    public function test_create_sends_fields_supported_by_the_latest_api(): void
    {
        Http::fake([
            '*/api/evidence' => Http::response([
                'success' => true,
                'message' => 'Evidence berhasil disimpan dan menunggu validasi.',
                'data' => [
                    'id_evidence' => 10,
                    'nama_file' => 'Proposal Kegiatan 2026',
                    'jenis_dokumen' => 'Proposal',
                    'tanggal_upload' => '2026-11-13',
                    'url_drive' => 'https://example.com/dokumen/proposal.pdf',
                    'status_validasi' => 'Menunggu Validasi',
                ],
            ], 201),
        ]);

        $response = $this->authenticate()->from(route('evidence.index'))->post(route('evidence.store'), [
            'nama_file' => 'Proposal Kegiatan 2026',
            'jenis_dokumen' => 'Proposal',
            'tanggal_upload' => '2026-11-13',
            'url_drive' => 'https://example.com/dokumen/proposal.pdf',
        ]);

        $response->assertRedirect(route('evidence.index'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence')
            && str_contains(implode(' ', $request->header('Content-Type')), 'application/json')
            && $request->data() === [
                'nama_file' => 'Proposal Kegiatan 2026',
                'url_drive' => 'https://example.com/dokumen/proposal.pdf',
                'jenis_dokumen' => 'Proposal',
                'tanggal_upload' => '2026-11-13',
            ]);
        $response->assertSessionHas('toast.title', 'Evidence Berhasil Ditambahkan');
    }

    public function test_search_toolbar_and_table_render_cleanly(): void
    {
        Http::fake([
            '*/api/evidence*' => Http::response([
                'success' => true,
                'data' => [
                    'current_page' => 1,
                    'data' => [[
                        'id_evidence' => 10,
                        'nama_file' => 'Proposal Penelitian 2026',
                        'url_drive' => 'https://example.com/proposal.pdf',
                        'jenis_dokumen' => 'Proposal',
                        'tanggal_upload' => '2026-11-13',
                        'status_validasi' => 'Menunggu Validasi',
                    ]],
                    'total' => 1,
                    'per_page' => 10,
                    'last_page' => 1,
                ],
            ]),
        ]);

        $response = $this->authenticate()->get(route('evidence.index'));

        $response->assertOk()
            ->assertSeeInOrder(['name="search"', 'name="status_validasi"', 'name="jenis_dokumen"'])
            ->assertSee('Cari nama file atau jenis dokumen...')
            ->assertSee('Proposal Penelitian 2026')
            ->assertSee('Proposal')
            ->assertSee('13/11/2026')
            ->assertSee('Menunggu Validasi');
    }

    public function test_detail_displays_metadata_and_universal_link(): void
    {
        Http::fake([
            '*/api/evidence/10' => Http::response([
                'success' => true,
                'data' => [
                    'id_evidence' => 10,
                    'nama_file' => 'Laporan Kerjasama PT Maju 2026',
                    'url_drive' => 'https://dropbox.com/s/12345/laporan.pdf',
                    'jenis_dokumen' => 'Laporan',
                    'tanggal_upload' => '2026-11-13',
                    'status_validasi' => 'Valid',
                    'catatan_validasi' => 'Dokumen sah dan terverifikasi.',
                    'history' => [],
                ],
            ]),
        ]);

        $response = $this->authenticate()->get(route('evidence.show', 10));

        $response->assertOk()
            ->assertSee('Laporan Kerjasama PT Maju 2026')
            ->assertSee('Laporan')
            ->assertSee('13/11/2026')
            ->assertSee('https://dropbox.com/s/12345/laporan.pdf')
            ->assertSee('Dokumen sah dan terverifikasi.')
            ->assertDontSee('Edit Evidence')
            ->assertDontSee('Pilih Keputusan Validasi')
            ->assertDontSee('Simpan Hasil Validasi');
    }

    public function test_delete_and_link_change_call_api(): void
    {
        Http::fake([
            '*/api/evidence/10' => Http::response(['success' => true, 'message' => 'Evidence dihapus.'], 200),
            '*/api/evidence/10/ganti-link' => Http::response(['success' => true, 'message' => 'Tautan diganti.'], 200),
        ]);

        $this->authenticate()->delete(route('evidence.destroy', 10))
            ->assertRedirect(route('evidence.index'));

        $this->authenticate()->post(route('evidence.update-link', 10), [
            'url_drive_baru' => 'https://github.com/org/repo/blob/main/doc.pdf',
            'alasan_perubahan' => 'Pindah repositori ke GitHub.',
        ])->assertRedirect(route('evidence.show', 10));

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/api/evidence/10'));
        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence/10/ganti-link')
            && $request->data() === [
                'url_drive_baru' => 'https://github.com/org/repo/blob/main/doc.pdf',
                'alasan_perubahan' => 'Pindah repositori ke GitHub.',
            ]);
    }

    public function test_update_metadata_calls_api(): void
    {
        Http::fake([
            '*/api/evidence/10' => Http::response(['success' => true, 'message' => 'Metadata diperbarui.'], 200),
        ]);

        $response = $this->authenticate()->put(route('evidence.update', 10), [
            'nama_file' => 'Proposal Revisi 2026',
            'jenis_dokumen' => 'Proposal',
            'tanggal_upload' => '2026-11-25',
        ]);

        $response->assertRedirect(route('evidence.index'));
        $response->assertSessionHas('toast.type', 'update');
        $response->assertSessionHas('toast.title', 'Evidence Berhasil Diperbarui');

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/api/evidence/10')
            && $request->data() === [
                'nama_file' => 'Proposal Revisi 2026',
                'jenis_dokumen' => 'Proposal',
                'tanggal_upload' => '2026-11-25',
            ]);
    }

    public function test_validasi_action_by_authorized_role(): void
    {
        Http::fake([
            '*/api/evidence/10/validasi' => Http::response(['success' => true, 'message' => 'Validasi berhasil.'], 200),
        ]);

        $this->authenticate('KAPRODI')->post(route('evidence.validasi', 10), [
            'status_validasi' => 'Valid',
        ])->assertRedirect();

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/evidence/10/validasi')
            && $request->data() === [
                'status_validasi' => 'Valid',
                'catatan_validasi' => null,
            ]);
    }

    public function test_open_proxies_kelompok_2_evidence_url_with_bearer_token(): void
    {
        $targetUrl = 'https://tridharma.fayra.my.id/api/evidence/99/download';

        Http::fake([
            $targetUrl => Http::response('%PDF-1.4 fake pdf content', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="bukti-99.pdf"',
            ]),
        ]);

        $response = $this->authenticate()->get(route('evidence.open', ['url' => $targetUrl]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="bukti-99.pdf"');
        $this->assertSame('%PDF-1.4 fake pdf content', $response->getContent());

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === $targetUrl
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_open_follows_kelompok_2_redirect_to_external_drive_url(): void
    {
        $targetUrl = 'https://tridharma.fayra.my.id/api/evidence/55/download';
        $driveUrl = 'https://drive.google.com/file/d/abc123/view';

        Http::fake([
            $targetUrl => Http::response('', 302, ['Location' => $driveUrl]),
        ]);

        $response = $this->authenticate()->get(route('evidence.open', ['url' => $targetUrl]));

        $response->assertRedirect($driveUrl);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === $targetUrl
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_open_rejects_non_kelompok_2_urls(): void
    {
        $response = $this->authenticate()->get(route('evidence.open', [
            'url' => 'https://evil.example.com/secret',
        ]));

        $response->assertForbidden();
    }

    public function test_download_proxies_kelompok_2_drive_url_with_bearer_token(): void
    {
        $k2FileUrl = 'https://tridharma.fayra.my.id/api/evidence/77/file';

        Http::fake([
            '*/api/evidence/77' => Http::response([
                'success' => true,
                'data' => [
                    'id_evidence' => 77,
                    'nama_file' => 'Sertifikat K2',
                    'url_drive' => $k2FileUrl,
                ],
            ], 200),
            $k2FileUrl => Http::response('binary-content', 200, [
                'Content-Type' => 'application/pdf',
            ]),
        ]);

        $response = $this->authenticate()->get(route('evidence.download', 77));

        $response->assertOk();
        $this->assertSame('binary-content', $response->getContent());

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === $k2FileUrl
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_evidence_url_helper_only_proxies_kelompok_2_urls(): void
    {
        $k2Url = 'https://tridharma.fayra.my.id/api/evidence/12/download';
        $driveUrl = 'https://drive.google.com/file/d/xyz/view';

        $this->assertSame(route('evidence.open', ['url' => $k2Url]), EvidenceUrl::resolve($k2Url));
        $this->assertSame($driveUrl, EvidenceUrl::resolve($driveUrl));
        $this->assertNull(EvidenceUrl::resolve(null));
    }

    public function test_open_redirects_directly_when_kelompok_2_returns_json_with_drive_link(): void
    {
        $targetUrl = 'https://tridharma.fayra.my.id/api/evidence/88';
        $driveUrl = 'https://drive.google.com/file/d/drive88/view';

        Http::fake([
            $targetUrl => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 88,
                        'link_dokumen' => $driveUrl,
                    ],
                ],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->authenticate()->get(route('evidence.open', ['url' => $targetUrl]));

        $response->assertRedirect($driveUrl);
    }

    public function test_open_extracts_tridharma_luaran_and_ignores_pagination_urls(): void
    {
        $targetUrl = 'https://tridharma.fayra.my.id/api/luaran';
        $luaranUrl = 'https://journal.example.org/paper/123';

        Http::fake([
            $targetUrl => Http::response([
                'success' => true,
                'data' => [
                    'data' => [
                        ['id' => 1, 'url_luaran' => $luaranUrl],
                    ],
                    'first_page_url' => 'https://tridharma.fayra.my.id/api/luaran?page=1',
                    'next_page_url' => 'https://tridharma.fayra.my.id/api/luaran?page=2',
                ],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->authenticate()->get(route('evidence.open', ['url' => $targetUrl]));

        $response->assertRedirect($luaranUrl);
    }

    public function test_open_proxies_akreditasi_api_evidence_url_with_bearer_token(): void
    {
        $akreditasiUrl = 'https://akreditasi.fayra.my.id/api/v1/evidence-spmi/15';
        $driveUrl = 'https://drive.google.com/file/d/spmi15/view';

        Http::fake([
            $akreditasiUrl => Http::response([
                'success' => true,
                'data' => [
                    'id' => 15,
                    'link_dokumen' => $driveUrl,
                ],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $this->assertSame(route('evidence.open', ['url' => $akreditasiUrl]), EvidenceUrl::resolve($akreditasiUrl));

        $response = $this->authenticate()->get(route('evidence.open', ['url' => $akreditasiUrl]));

        $response->assertRedirect($driveUrl);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === $akreditasiUrl
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }
}
