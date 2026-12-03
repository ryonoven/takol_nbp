<?php

namespace App\Controllers;

use App\Libraries\KeuanganTahunanController;
use App\Models\M_aruskas as M;

/**
 * Laporan Arus Kas (laporan tahunan, B.05.00). Logika & tampilan bersama: KeuanganTahunanController + _keuangan.
 */
class Aruskas extends KeuanganTahunanController
{
    protected const MODEL = M::class;
    protected const JUDUL = 'Laporan Arus Kas';
    protected const KODE = 'B.05.00';
    protected const SUMBER = 'Form Kode 00.18 Laporan Bulanan periode akhir tahun';
    protected const KOLOM = 'Saldo';
    protected const SUMMARY = [
        ['Arus kas neto aktivitas operasi', '10000000'],
        ['Arus kas neto aktivitas investasi', '20000000'],
        ['Arus kas neto aktivitas pendanaan', '30000000'],
        ['Peningkatan (penurunan) arus kas', '40000000'],
        ['Kas dan setara kas awal periode', '50000000'],
        ['Kas dan setara kas akhir periode', '60000000'],
    ];

    /** Pemeriksaan: tiap arus kas neto = jumlah rinciannya; kenaikan = operasi + investasi + pendanaan; akhir = kenaikan + awal. */
    protected const CHECKS = [
        ['Arus kas neto operasi = jumlah rincian aktivitas operasi', '10000000', [
            '14010000' => 1, '14020000' => 1, '14030000' => 1, '14040000' => 1, '14050000' => 1, '14060000' => 1, '14070000' => 1,
            '14080000' => 1, '14090000' => 1, '14100000' => 1, '14110000' => 1, '14120000' => 1, '14130000' => 1, '14140000' => 1,
            '14150000' => 1, '14160000' => 1, '14170000' => 1, '14180000' => 1, '14190000' => 1, '14200000' => 1, '14210000' => 1,
            '14220000' => 1, '14230000' => 1, '14240000' => 1, '14250000' => 1, '14260000' => 1,
        ]],
        ['Arus kas neto investasi = jumlah rincian aktivitas investasi', '20000000',
            ['21010000' => 1, '21020000' => 1, '21030000' => 1, '21040000' => 1, '21990000' => 1]],
        ['Arus kas neto pendanaan = jumlah rincian aktivitas pendanaan', '30000000',
            ['31010000' => 1, '31020000' => 1, '31030000' => 1, '31990000' => 1]],
        ['Peningkatan arus kas = operasi + investasi + pendanaan', '40000000', ['10000000' => 1, '20000000' => 1, '30000000' => 1]],
        ['Kas akhir periode = peningkatan arus kas + kas awal periode', '60000000', ['40000000' => 1, '50000000' => 1]],
    ];
}
