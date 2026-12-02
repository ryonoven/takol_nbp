<?php

namespace App\Models;

/**
 * Ikhtisar Data Keuangan Penting (laporan tahunan, A.03.02) — satu baris per BPR + periode.
 * Nilai pos (n{sandi}, rupiah penuh) dari Form 02.00 Laporan Bulanan periode akhir tahun,
 * pos tertentu lainnya (JSON, opsional) dan penjelasan.
 */
class M_ikhtisarkeuangan extends M_tahunansingle
{
    protected $table = 'ikhtisarkeuangan';

    /** sandi => [keterangan, boleh negatif] (urutan = urutan tampil) */
    public const ITEMS = [
        '4100000000' => ['Pendapatan Operasional', false],
        '5100000000' => ['Beban Operasional', false],
        '4200000000' => ['Pendapatan Non Operasional', false],
        '5200000000' => ['Beban Non Operasional', false],
        '3104040300' => ['Laba (Rugi) Tahun Berjalan Sebelum Pajak', true],
        '5300000000' => ['Taksiran Pajak Penghasilan', true],
        '3104040400' => ['Jumlah Laba (Rugi) Tahun Berjalan', true],
    ];

    public const MAX_PENJELASAN = 2000;
    public const MAX_POSLAIN = 15;
    public const MAX_POSLAIN_LABEL = 200;

    public static function itemFields(): array
    {
        return array_map(static fn($s) => 'n' . $s, array_keys(self::ITEMS));
    }

    public static function dataFields(): array
    {
        return array_merge(self::itemFields(), ['tampilkanlain', 'poslain', 'penjelasan']);
    }
}
