<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NarasiTemplateProxyTest extends TestCase
{
    public function test_proxy_forwards_automatic_template_for_selected_indicator(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => true,
                'message' => 'Template narasi berhasil dimuat.',
                'data' => [
                    'id_project' => 9,
                    'id_indikator' => 11,
                    'kode_butir' => '2.1.C.1',
                    'template' => [
                        'id' => 4,
                        'id_indikator' => 11,
                        'kategori_data' => 'dosen',
                        'nama_template' => 'Template indikator dosen',
                        'template_tersedia' => 'Terdapat {jumlah_dosen_homebase} dosen.',
                        'template_tidak_tersedia' => 'Data dosen belum tersedia.',
                        'template_kalimat_otomatis' => 'Dosen homebase berjumlah {jumlah_dosen_homebase}.',
                        'field_mapping' => ['jumlah_dosen_homebase'],
                        'aspek_mapping' => [['id_aspek' => 3, 'field' => 'jumlah_dosen_homebase']],
                        'sumber_data' => ['akreditasi', 'pddikti'],
                        'endpoint' => [['method' => 'GET', 'url' => 'https://api.example.test/dosen']],
                        'prioritas' => 1,
                        'is_active' => true,
                    ],
                    'template_fallback' => false,
                    'alasan_fallback' => null,
                    'kalimat_otomatis' => 'Kalimat otomatis dari API.',
                    'aspek' => [
                        [
                            'nomor' => 1,
                            'teks' => 'Sarana dan prasarana pendidikan,',
                            'mode' => 'wajib',
                            'field_api' => 'dosen.nidn',
                            'status' => 'terpenuhi',
                            'skor' => 1,
                            'terpenuhi' => true,
                            'bobot' => 1,
                        ],
                        [
                            'nomor' => 2,
                            'teks' => 'Kegiatan terkait standar dan indikator tentang:',
                            'mode' => 'wajib',
                            'field_api' => 'rasio.total_mahasiswa_k1',
                            'status' => 'sebagian',
                            'skor' => 0.5,
                            'terpenuhi' => false,
                            'bobot' => 1,
                        ],
                        [
                            'nomor' => 3,
                            'teks' => 'Pembiayaan pendidikan,',
                            'mode' => 'sebagian',
                            'field_api' => 'mahasiswa.total',
                            'status' => 'tidak_tersedia',
                            'skor' => 0,
                            'terpenuhi' => false,
                            'bobot' => 0.5,
                        ],
                    ],
                    'narasi_pic' => '',
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('akreditasi.indikator.narrative-template', [9, 11]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.template.id_indikator', 11)
            ->assertJsonPath('data.template.nama_template', 'Template indikator dosen')
            ->assertJsonPath('data.template.template_kalimat_otomatis', 'Dosen homebase berjumlah {jumlah_dosen_homebase}.')
            ->assertJsonPath('data.template.field_mapping.0', 'jumlah_dosen_homebase')
            ->assertJsonPath('data.template.aspek_mapping.0.id_aspek', 3)
            ->assertJsonPath('data.template.sumber_data.0', 'akreditasi')
            ->assertJsonPath('data.template.endpoint.0.url', 'https://api.example.test/dosen')
            ->assertJsonPath('data.template_fallback', false)
            ->assertJsonPath('data.kalimat_otomatis', 'Kalimat otomatis dari API.')
            ->assertJsonPath('data.aspek.0.nomor', 1)
            ->assertJsonPath('data.aspek.0.teks', 'Sarana dan prasarana pendidikan,')
            ->assertJsonPath('data.aspek.0.status', 'terpenuhi')
            ->assertJsonPath('data.aspek.0.skor', 1)
            ->assertJsonPath('data.aspek.0.terpenuhi', true)
            ->assertJsonPath('data.aspek.0.bobot', 1)
            ->assertJsonPath('data.aspek.1.mode', 'wajib')
            ->assertJsonPath('data.aspek.1.field_api', 'rasio.total_mahasiswa_k1')
            ->assertJsonPath('data.aspek.2.status', 'tidak_tersedia')
            ->assertJsonPath('data.aspek.2.skor', 0)
            ->assertJsonPath('data.narasi_pic', '');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/v1/projects/9/indicators/11/narasi-template')
            && $request->hasHeader('Authorization', 'Bearer kaprodi-token'));
    }

    public function test_proxy_keeps_fallback_and_empty_fields_explicit(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => true,
                'data' => [
                    'id_indikator' => 11,
                    'template' => null,
                    'fallback' => true,
                    'alasan_fallback' => 'Template narasi untuk indikator ini belum tersedia.',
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
            ->assertJsonPath('data.template', null)
            ->assertJsonPath('data.template_fallback', true)
            ->assertJsonPath('data.alasan_fallback', 'Template narasi untuk indikator ini belum tersedia.')
            ->assertJsonPath('data.narasi_pic', '')
            ->assertJsonPath('data.kalimat_otomatis', null)
            ->assertJsonPath('data.evidence', ['api' => [], 'pic' => []]);
    }

    public function test_proxy_does_not_invent_template_when_api_fails(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => false,
                'message' => 'Bearer token tidak valid.',
            ], 401),
        ]);

        $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('akreditasi.indikator.narrative-template', [9, 11]))
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('data');
    }

    public function test_proxy_forwards_per_indicator_calculation_without_inventing_values(): void
    {
        Http::fake([
            '*/api/v1/projects/9/indicators/11/narasi-template' => Http::response([
                'success' => true,
                'data' => [
                    'id_indikator' => 11,
                    'kode_butir' => '3.2.C',
                    'template' => [
                        'id' => 4,
                        'nama_template' => 'Template 3.2.C',
                        'indikator' => [
                            'perhitungan' => [
                                'mode' => 'nested',
                                'formula' => 'Formula lama',
                            ],
                        ],
                    ],
                    'perhitungan' => [
                        'mode' => 'auto',
                        'kategori' => 'rumus_khusus',
                        'status' => 'tersedia',
                        'rule' => 'Mahasiswa aktif',
                        'kode_rule' => '3.2.C',
                        'kode_butir' => '3.2.C',
                        'sumber_kode' => 'kode_butir',
                        'elemen_penilaian' => 'Mahasiswa',
                        'formula' => 'Jumlah mahasiswa aktif dibagi target',
                        'sumber_data' => ['akreditasi', 'siakad'],
                        'field_input' => ['jumlah_mahasiswa_aktif'],
                        'threshold' => ['minimal' => 30],
                        'alasan' => null,
                        'catatan' => 'Verifikasi regulator',
                        'butuh_verifikasi_manual' => true,
                        'dapat_disimulasi' => false,
                    ],
                ],
            ]),
        ]);

        $this->withSession([
            'access_token' => 'kaprodi-token',
            'user' => ['nama' => 'Kaprodi', 'role' => 'KAPRODI'],
        ])->get(route('akreditasi.indikator.narrative-template', [9, 11]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.perhitungan.mode', 'auto')
            ->assertJsonPath('data.perhitungan.kode_rule', '3.2.C')
            ->assertJsonPath('data.perhitungan.formula', 'Jumlah mahasiswa aktif dibagi target')
            ->assertJsonPath('data.perhitungan.sumber_data.1', 'siakad')
            ->assertJsonPath('data.perhitungan.field_input.0', 'jumlah_mahasiswa_aktif')
            ->assertJsonPath('data.perhitungan.threshold.minimal', 30)
            ->assertJsonPath('data.perhitungan.alasan', null)
            ->assertJsonPath('data.perhitungan.butuh_verifikasi_manual', true)
            ->assertJsonPath('data.perhitungan.dapat_disimulasi', false);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/v1/projects/9/indicators/11/narasi-template')
            && $request->hasHeader('Authorization', 'Bearer kaprodi-token'));
    }
}
