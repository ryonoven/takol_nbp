<?php

namespace App\Controllers;

use App\Libraries\PengurusController;
use App\Models\M_datapejabat;

/** Data Pejabat Eksekutif (laporan tahunan). Logika di App\Libraries\PengurusController. */
class Datapejabat extends PengurusController
{
    protected const MODEL = M_datapejabat::class;
    protected const ROUTE = 'datapejabat';
    protected const PAGE = 'Datapejabat';
    protected const JUDUL = 'Data Pejabat Eksekutif';
    protected const KICKER = 'Laporan Tahunan · Pejabat Eksekutif';
    protected const LIST = ['Pejabat Eksekutif', 'fa-id-badge', 'Pejabat Eksekutif', 'Foto Pejabat Eksekutif'];

    protected const SECTIONS = [
        'Identitas' => ['nama' => 6, 'jabatan' => 6, 'nik' => 6, 'alamat' => 12],
        'Pengangkatan' => ['tglmulai' => 4, 'nosurat' => 4, 'tglsurat' => 4],
    ];

    protected const PLACEHOLDERS = [
        'nama' => 'Nama lengkap', 'jabatan' => 'mis. Kepala Bagian Operasional', 'nik' => '16 digit',
        'alamat' => 'Alamat tempat tinggal', 'nosurat' => 'Nomor surat pengangkatan',
    ];

    protected const CARD = [
        ['Mulai menjabat', 'join', ['tglmulai']],
        ['Pengangkatan', 'join', ['nosurat', 'tglsurat']],
        ['Alamat', 'join', ['alamat']],
    ];
}
