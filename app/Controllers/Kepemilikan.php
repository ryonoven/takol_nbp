<?php

namespace App\Controllers;

use App\Libraries\PengurusController;
use App\Models\M_kepemilikan;

/** Kepemilikan / Daftar Pemegang Saham (laporan tahunan, A.02.00). Logika di App\Libraries\PengurusController. */
class Kepemilikan extends PengurusController
{
    protected const MODEL = M_kepemilikan::class;
    protected const ROUTE = 'kepemilikan';
    protected const PAGE = 'Kepemilikan';
    protected const JUDUL = 'Kepemilikan';
    protected const KICKER = 'Laporan Tahunan · Kepengurusan dan Kepemilikan';
    protected const LIST = ['Daftar Kepemilikan', 'fa-chart-pie', 'Pemilik', ''];
    protected const TAGS = ['statuspemegang', 'jenispemilik'];
    protected const TOTAL_PCT = 'persentase';
    protected const CLEARABLE = true;

    protected const SECTIONS = [
        'Pemilik' => ['nama' => 6, 'alamat' => 6, 'jenispemilik' => 6, 'statuspemegang' => 6],
        'Kepemilikan Saham' => ['nominal' => 6, 'persentase' => 6],
    ];

    protected const PLACEHOLDERS = ['nama' => 'Nama pemilik / badan hukum', 'alamat' => 'Alamat pemilik'];

    protected const CARD = [
        ['Kepemilikan', 'pct', ['persentase']],
        ['Jumlah nominal', 'rp', ['nominal']],
        ['Alamat', 'join', ['alamat']],
    ];
}
