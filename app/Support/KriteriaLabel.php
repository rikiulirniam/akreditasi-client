<?php

namespace App\Support;

/**
 * Pembaca dan pemformat label kriteria dari data API.
 *
 * API dapat mengirim kode dan nama kriteria dalam bentuk skalar maupun
 * array/objek bersarang. Semua view memakai helper ini agar tidak ada
 * array/JSON mentah yang tercetak dan format label tetap konsisten.
 */
class KriteriaLabel
{
    /**
     * Ambil teks skalar pertama yang masuk akal dari sebuah nilai API.
     */
    public static function scalar(mixed $value): ?string
    {
        if (is_string($value) || is_numeric($value)) {
            $text = trim((string) $value);

            return $text !== '' ? $text : null;
        }

        if (is_array($value)) {
            foreach (['nama_kriteria', 'nama', 'label', 'name', 'value', 'kode_kriteria', 'kode'] as $key) {
                if (! isset($value[$key])) {
                    continue;
                }

                $nested = self::scalar($value[$key]);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    /**
     * Nama kriteria tanpa kode.
     */
    public static function name(mixed $value): ?string
    {
        return self::scalar($value);
    }

    /**
     * Format ringkas "Kriteria 1 - Budaya Mutu".
     *
     * Bila nama kosong atau masih berupa pengulangan kode lama
     * ("Kriteria 1"), label cukup menampilkan kodenya.
     */
    public static function format(mixed $kode, mixed $nama = null): string
    {
        $kodeText = self::scalar($kode);
        $namaText = self::name($nama);

        if ($kodeText === null) {
            return $namaText ?? 'Kriteria';
        }

        $kodeCore = preg_replace('/^kriteria\s+/i', '', $kodeText) ?? $kodeText;
        $kodeCore = trim($kodeCore);
        $prefix = 'Kriteria'.($kodeCore !== '' ? ' '.$kodeCore : '');

        if ($namaText === null) {
            return $prefix;
        }

        $normalizedNama = mb_strtolower($namaText);
        $normalizedKode = mb_strtolower($kodeText);
        $normalizedCore = mb_strtolower($kodeCore);

        // Nama lama dari seeder masih berupa "Kriteria 1"; jangan diulang.
        if ($normalizedNama === $normalizedKode
            || $normalizedNama === $normalizedCore
            || $normalizedNama === 'kriteria '.$normalizedCore
            || $normalizedNama === 'kriteria'.$normalizedCore) {
            return $prefix;
        }

        return $prefix.' - '.$namaText;
    }

    /**
     * Format langsung dari baris API (kode_kriteria + nama_kriteria).
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row, string $kodeKey = 'kode_kriteria', string $namaKey = 'nama_kriteria'): string
    {
        return self::format($row[$kodeKey] ?? $row['kode'] ?? null, $row[$namaKey] ?? $row['nama'] ?? null);
    }
}
