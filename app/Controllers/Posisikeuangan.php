<?php

namespace App\Controllers;

use App\Libraries\KeuanganTahunanController;
use App\Models\M_posisikeuangan as M;

/**
 * Laporan Posisi Keuangan (laporan tahunan, B.01.00). Logika & tampilan bersama: KeuanganTahunanController + _keuangan.
 */
class Posisikeuangan extends KeuanganTahunanController
{
    protected const MODEL = M::class;
    protected const JUDUL = 'Laporan Posisi Keuangan';
    protected const KODE = 'B.01.00';
    protected const SUMBER = 'Form Kode 01.00 Laporan Bulanan periode akhir tahun';
    protected const KOLOM = 'Posisi';
    protected const SUMMARY = [['Total Aset', '1000000000'], ['Total Liabilitas', '2000000000'], ['Total Ekuitas', '3000000000']];
    protected const CHECKS = [['Aset = Liabilitas + Ekuitas', '1000000000', ['2000000000' => 1, '3000000000' => 1]]];
}
