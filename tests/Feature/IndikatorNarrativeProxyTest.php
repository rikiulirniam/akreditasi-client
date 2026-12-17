<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndikatorNarrativeProxyTest extends TestCase
{
    public function test_proxy_forwards_narasi_and_evidence_from_api(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => true,
                'message' => 'Template narasi berhasil dimuat.',
                'data' => [
                    'id_indikator' => 11,
                    'kode_butir' => '2.1.C.1',
                    'kalimat_otomatis' => [['teks' => 'Kalimat otomatis dari API.']],
                    'narasi_pic' => 'Narasi PIC dari API.',
                    'can_edit' => ['narasi_pic' => true, 'link_evidence_pic' => true],
                    'evidence' => [
                        'api' => [['link_evidence' => 'https://api.example.test/laporan.pdf']],
                        'pic' => [
                            ['id' => 1, 'sumber' => 'pic', 'link_evidence' => 'https://drive.example.test/bukti-pic-1'],
                            ['id' => 2, 'sumber' => 'pic', 'link_evidence' => 'https://drive.example.test/bukti-pic-2'],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('akreditasi.indikator.narrative-template', [9, 11]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.narasi_pic', 'Narasi PIC dari API.')
            ->assertJsonPath('data.kalimat_otomatis', 'Kalimat otomatis dari API.')
            ->assertJsonPath('data.link_evidence_pic', 'https://drive.example.test/bukti-pic-1')
            ->assertJsonPath('data.evidence.api.0.link_evidence', 'https://api.example.test/laporan.pdf')
            ->assertJsonPath('data.evidence.pic.0.link_evidence', 'https://drive.example.test/bukti-pic-1')
            ->assertJsonPath('data.evidence.pic.1.link_evidence', 'https://drive.example.test/bukti-pic-2')
            ->assertJsonPath('data.evidences.0.link_evidence', 'https://api.example.test/laporan.pdf')
            ->assertJsonPath('data.evidences.1.link_evidence', 'https://drive.example.test/bukti-pic-1')
            ->assertJsonPath('data.evidences.2.link_evidence', 'https://drive.example.test/bukti-pic-2')
            ->assertJsonPath('data.pic_evidences.0.link_evidence', 'https://drive.example.test/bukti-pic-1')
            ->assertJsonPath('data.pic_evidences.1.link_evidence', 'https://drive.example.test/bukti-pic-2');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/v1/projects/9/indicators/11/narasi-template'));
    }

    public function test_proxy_forwards_multiple_pic_evidence_links_on_save(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi' => Http::response([
                'success' => true,
                'message' => 'Narasi PIC berhasil disimpan.',
            ]),
        ]);

        $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->putJson(route('akreditasi.indikator.narrative.update', [9, 11]), [
            'narasi_pic' => 'Narasi PIC dengan banyak bukti.',
            'link_evidence' => 'https://drive.example.test/bukti-1',
            'evidences' => [
                'https://drive.example.test/bukti-1',
                'https://drive.example.test/bukti-2',
                'https://drive.example.test/bukti-2',
                'bukan-url',
            ],
        ])->assertOk()
            ->assertJsonPath('success', true);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/v1/projects/9/indicators/11/narasi')
            && $request->method() === 'PUT'
            && ($request->data()['narasi_pic'] ?? null) === 'Narasi PIC dengan banyak bukti.'
            && ($request->data()['evidences'] ?? null) === [
                'https://drive.example.test/bukti-1',
                'https://drive.example.test/bukti-2',
            ]
            && ($request->data()['link_evidence'] ?? null) === 'https://drive.example.test/bukti-1');
    }

    public function test_proxy_keeps_empty_api_fields_empty(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => true,
                'data' => [
                    'id_indikator' => 11,
                    'narasi_pic' => '',
                    'evidence' => ['api' => [], 'pic' => []],
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('akreditasi.indikator.narrative-template', [9, 11]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.narasi_pic', '')
            ->assertJsonPath('data.kalimat_otomatis', null)
            ->assertJsonPath('data.syarat_unggul', null)
            ->assertJsonPath('data.template', null)
            ->assertJsonPath('data.template_fallback', true)
            ->assertJsonPath('data.evidence', ['api' => [], 'pic' => []]);
    }
}
