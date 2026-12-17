<?php

namespace Tests\Unit;

use App\Support\KriteriaLabel;
use PHPUnit\Framework\TestCase;

class KriteriaLabelTest extends TestCase
{
    public function test_formats_code_and_official_name(): void
    {
        $this->assertSame('Kriteria 1 - Budaya Mutu', KriteriaLabel::format('1', 'Budaya Mutu'));
        $this->assertSame('Kriteria 2 - Relevansi Pendidikan', KriteriaLabel::format('2', 'Relevansi Pendidikan'));
    }

    public function test_never_prints_array_or_json_but_reads_scalar_inside(): void
    {
        $this->assertSame('Kriteria 1 - Budaya Mutu', KriteriaLabel::format('1', ['nama_kriteria' => 'Budaya Mutu']));
        $this->assertSame('Budaya Mutu', KriteriaLabel::name(['nama' => 'Budaya Mutu']));
        $this->assertSame('Kriteria 1', KriteriaLabel::format('1', ['nama_kriteria' => ['']]));
        $this->assertSame('Kriteria 1', KriteriaLabel::format('1', null));
    }

    public function test_does_not_repeat_legacy_code_as_name(): void
    {
        $this->assertSame('Kriteria 1', KriteriaLabel::format('1', 'Kriteria 1'));
        $this->assertSame('Kriteria 1', KriteriaLabel::format('Kriteria 1', 'Kriteria 1'));
        $this->assertSame('Kriteria 1', KriteriaLabel::format('Kriteria 1', null));
    }

    public function test_reads_row_payload_without_hardcoding_names(): void
    {
        $this->assertSame(
            'Kriteria 6 - Diferensiasi Misi',
            KriteriaLabel::fromRow([
                'kode_kriteria' => '6',
                'nama_kriteria' => 'Diferensiasi Misi',
            ])
        );
    }
}
