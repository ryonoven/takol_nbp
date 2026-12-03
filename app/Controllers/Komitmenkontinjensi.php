<?php

namespace App\Controllers;

use App\Libraries\KeuanganTahunanController;
use App\Models\M_komitmenkontinjensi as M;

/**
 * Laporan Komitmen dan Kontinjensi (laporan tahunan, B.03.00). Logika & tampilan bersama: KeuanganTahunanController + _keuangan.
 */
class Komitmenkontinjensi extends KeuanganTahunanController
{
    protected const MODEL = M::class;
    protected const JUDUL = 'Laporan Komitmen dan Kontinjensi';
    protected const KODE = 'B.03.00';
    protected const SUMBER = 'Form Kode 01.01 Laporan Bulanan periode akhir tahun';
    protected const KOLOM = 'Posisi';
    protected const SUMMARY = [
        ['Tagihan Komitmen', '6101000000'],
        ['Kewajiban Komitmen', '6102000000'],
        ['Tagihan Kontinjensi', '6201000000'],
        ['Kewajiban Kontinjensi', '6202000000'],
        ['Rekening Administratif Lainnya', '6900000000'],
    ];
    protected const CHECKS = [
        ['Tagihan komitmen = jumlah rinciannya', '6101000000', ['6101010000' => 1, '6101990000' => 1]],
        ['Kewajiban komitmen = jumlah rinciannya', '6102000000', ['6102010000' => 1, '6102020000' => 1, '6102990000' => 1]],
        ['Pendapatan bunga dalam penyelesaian = jumlah 1) s.d. 4)', '6201010000',
            ['6201010100' => 1, '6201010200' => 1, '6201010300' => 1, '6201010900' => 1]],
        ['Aset produktif yang dihapusbuku = jumlah 1) s.d. 4)', '6201020000',
            ['6201020100' => 1, '6201020200' => 1, '6201020300' => 1, '6201020400' => 1]],
        ['Tagihan kontinjensi = a + b + c + d', '6201000000', ['6201010000' => 1, '6201020000' => 1, '6201030000' => 1, '6201990000' => 1]],
    ];
}
