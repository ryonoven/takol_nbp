<?php

namespace App\Models;

/**
 * Laporan Perubahan Ekuitas (laporan tahunan, B.04.00 / Form 00.17 Laporan Bulanan periode akhir tahun)
 * — satu baris per BPR + periode tahunan.
 * Matriks baris (saldo & pos perubahan) × kolom komponen ekuitas; kolom tabel: {komponen}_{sandi} (DECIMAL 20,0, boleh negatif).
 *   Blok 1: Saldo 31 Des tahun T-2 (10000000) + perubahan tahun T-1 (1xx00000)
 *   Blok 2: Saldo 31 Des tahun T-1 (20000000) + perubahan tahun T   (2xx00000)
 *   Saldo akhir 31 Des tahun T (30000000)
 */
class M_perubahanekuitas extends M_tahunansingle
{
    protected $table = 'perubahanekuitas';

    /** Komponen ekuitas (kolom) — 'jm' = Jumlah. */
    public const COLS = [
        'md' => 'Modal Disetor',
        'tm' => 'Tambahan Modal',
        'ms' => 'Modal Sumbangan',
        'ek' => 'Ekuitas',
        'lb' => 'Laba/Rugi yang Belum Direalisasi',
        'sr' => 'Surplus Revaluasi Aset Tetap',
        'ct' => 'Cadangan Tujuan',
        'cu' => 'Cadangan Umum',
        'sl' => 'Saldo Laba Belum Ditentukan Penggunaannya',
        'jm' => 'Jumlah',
    ];

    /** Pos perubahan (kode 2 digit pada sandi). */
    public const MOVES = [
        '01' => 'Dividen',
        '02' => 'Pembentukan Cadangan',
        '03' => 'Dana Setoran Modal - Ekuitas',
        '04' => 'Laba/Rugi yang Belum Direalisasi',
        '05' => 'Revaluasi Aset Tetap',
        '06' => 'Laba/Rugi Periode Berjalan',
        '99' => 'Pos Penambah/Pengurang Lainnya',
    ];

    public const SALDO_AKHIR = '30000000';
    public const MAX_PENJELASAN = 2000;

    /** Blok => [sandi saldo awal, [sandi pos perubahan, ...]] */
    public static function blocks(): array
    {
        $out = [];
        foreach ([1, 2] as $b) {
            $out[$b] = [$b . '0000000', array_map(static fn($k) => $b . $k . '00000', array_keys(self::MOVES))];
        }
        return $out;
    }

    /** Seluruh sandi baris sesuai urutan tampil. */
    public static function rows(): array
    {
        $out = [];
        foreach (self::blocks() as [$saldo, $moves]) {
            array_push($out, $saldo, ...$moves);
        }
        $out[] = self::SALDO_AKHIR;
        return $out;
    }

    public static function field(string $col, string $sandi): string
    {
        return $col . '_' . $sandi;
    }

    public static function valueFields(): array
    {
        $out = [];
        foreach (self::rows() as $s) {
            foreach (array_keys(self::COLS) as $c) {
                $out[] = self::field($c, $s);
            }
        }
        return $out;
    }

    public static function dataFields(): array
    {
        return array_merge(self::valueFields(), ['penjelasan']);
    }
}
