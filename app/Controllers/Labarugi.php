<?php

namespace App\Controllers;

use App\Libraries\KeuanganTahunanController;
use App\Models\M_labarugi as M;

/**
 * Laporan Laba Rugi (laporan tahunan, B.02.00). Logika & tampilan bersama: KeuanganTahunanController + _keuangan.
 */
class Labarugi extends KeuanganTahunanController
{
    protected const MODEL = M::class;
    protected const JUDUL = 'Laporan Laba Rugi';
    protected const KODE = 'B.02.00';
    protected const SUMBER = 'Form Kode 02.00 Laporan Bulanan periode akhir tahun';
    protected const KOLOM = 'Tahun';
    protected const SUMMARY = [
        ['Pendapatan Operasional', '4100000000'],
        ['Beban Operasional', '5100000000'],
        ['Laba (Rugi) Operasional', '3104040100'],
        ['Laba (Rugi) Sebelum Pajak', '3104040300'],
        ['Jumlah Laba (Rugi) Tahun Berjalan', '3104040400'],
        ['Total Laba (Rugi) Komprehensif', '3104040600'],
    ];
    protected const CHECKS = [
        ['Laba operasional = pendapatan − beban operasional', '3104040100', ['4100000000' => 1, '5100000000' => -1]],
        ['Laba non operasional = pendapatan − beban non operasional', '3104040200', ['4200000000' => 1, '5200000000' => -1]],
        ['Laba sebelum pajak = laba operasional + non operasional', '3104040300', ['3104040100' => 1, '3104040200' => 1]],
        ['Jumlah laba = sebelum pajak − pajak + pendapatan pajak tangguhan − beban pajak tangguhan', '3104040400',
            ['3104040300' => 1, '5300000000' => -1, '4400000000' => 1, '5400000000' => -1]],
        ['Total komprehensif = jumlah laba + komprehensif lain setelah pajak', '3104040600', ['3104040400' => 1, '3104040500' => 1]],
    ];
}
