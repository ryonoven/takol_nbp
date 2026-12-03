<?php

namespace App\Models;

/**
 * Basis laporan keuangan tahunan dua kolom (Posisi Keuangan B.01.00, Laba Rugi B.02.00, ...)
 * — satu baris per BPR + periode tahunan.
 * Kolom: c{sandi} = tahun laporan, p{sandi} = tahun sebelumnya (DECIMAL 20,0, rupiah penuh, boleh negatif), penjelasan.
 */
abstract class M_keuangantahunan extends M_tahunansingle
{
    /** Jenis baris: pos biasa, sub-jumlah/kelompok, total utama. */
    public const POS = 0;
    public const SUB = 1;
    public const TOTAL = 2;

    /**
     * Kelompok => [judul, ikon, [sandi => [keterangan, indentasi 0-2, jenis POS|SUB|TOTAL]]] (urutan = urutan tampil).
     * Didefinisikan turunan.
     */
    public const SECTIONS = [];

    public const MAX_PENJELASAN = 2000;

    /** Seluruh sandi sesuai urutan tampil. */
    public static function sandis(): array
    {
        $out = [];
        foreach (static::SECTIONS as [, , $items]) {
            array_push($out, ...array_map('strval', array_keys($items)));
        }
        return $out;
    }

    /** Kolom nilai: c{sandi} (tahun laporan) lalu p{sandi} (tahun sebelumnya). */
    public static function valueFields(): array
    {
        $s = static::sandis();
        return array_merge(array_map(static fn($x) => 'c' . $x, $s), array_map(static fn($x) => 'p' . $x, $s));
    }

    public static function dataFields(): array
    {
        return array_merge(static::valueFields(), ['penjelasan']);
    }
}
