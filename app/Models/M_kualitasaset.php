<?php

namespace App\Models;

/**
 * Kualitas Aset Produktif & Rasio Keuangan (laporan tahunan).
 * SATU baris per BPR + periode tahunan: sel tabel kualitas aset ({baris}_{kolom}, rupiah penuh) + rasio (r{sandi}, %) + penjelasan.
 * Baris "Kredit yang Diberikan", "Jumlah Aset Produktif" dan kolom "Jumlah" dihitung (tidak disimpan).
 */
class M_kualitasaset extends M_tahunansingle
{
    protected $table = 'kualitasaset';

    /** Baris isian => label. Urutan = urutan tampil (Kredit yang Diberikan disisipkan sebelum 'kbpr'). */
    public const ROWS = [
        'sb' => 'Surat Berharga',
        'pm' => 'Penyertaan Modal',
        'pbl' => 'Penempatan pada Bank Lain',
        'kbpr' => 'a. Kepada BPR',
        'kbu' => 'b. Kepada Bank Umum',
        'knt' => 'c. Kepada Nonbank - Pihak Terkait',
        'kntt' => 'd. Kepada Nonbank - Pihak Tidak Terkait',
    ];
    /** Baris rincian Kredit yang Diberikan. */
    public const KREDIT = ['kbpr', 'kbu', 'knt', 'kntt'];

    /** Kolom kualitas => label */
    public const COLS = ['l' => 'Lancar', 'dpk' => 'DPK', 'kl' => 'Kurang Lancar', 'd' => 'Diragukan', 'm' => 'Macet'];

    /** Rasio keuangan: sandi => keterangan (kolom r{sandi}) */
    public const RATIOS = [
        '0101' => 'Kewajiban Penyediaan Modal Minimum (KPMM)',
        '0202' => 'Rasio Cadangan terhadap PPKA',
        '0203' => 'NPL Neto',
        '0204' => 'NPL Gross',
        '0401' => 'Return on Assets (ROA)',
        '0402' => 'Biaya Operasional terhadap Pendapatan Operasional (BOPO)',
        '0403' => 'Net Interest Margin (NIM)',
        '0501' => 'Loan to Deposit Ratio (LDR)',
        '0502' => 'Cash Ratio',
    ];

    public const MAX_PENJELASAN = 2000;
    /** Batas nilai rasio (DECIMAL(9,2)). */
    public const RATIO_MAX = 9999999.99;

    /** Seluruh kolom sel aset: ['sb_l', ...] */
    public static function assetFields(): array
    {
        $out = [];
        foreach (array_keys(self::ROWS) as $r) {
            foreach (array_keys(self::COLS) as $c) {
                $out[] = "{$r}_{$c}";
            }
        }
        return $out;
    }

    public static function ratioFields(): array
    {
        return array_map(static fn($s) => 'r' . $s, array_keys(self::RATIOS));
    }

    public static function dataFields(): array
    {
        return array_merge(self::assetFields(), self::ratioFields(), ['penjelasan']);
    }
}
