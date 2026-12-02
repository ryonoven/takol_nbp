<?php

namespace App\Models;

/** Data Pejabat Eksekutif (laporan tahunan). Logika di M_pengurusbase. */
class M_datapejabat extends M_pengurusbase
{
    protected $table = 'datapejabat';

    public const TEXTS = [
        'nama' => ['Nama', 150, true],
        'alamat' => ['Alamat', 500, false],
        'nik' => ['NIK', 25, false],
        'jabatan' => ['Jabatan', 150, true],
        'nosurat' => ['Surat Pengangkatan No.', 150, false],
    ];

    public const DATES = [
        'tglmulai' => 'Tanggal Mulai Menjabat',
        'tglsurat' => 'Surat Pengangkatan Tanggal',
    ];

    public const JABATAN = ['Kepala Bagian Operasional', 'Kepala Bagian Kredit', 'Kepala Bagian Pendanaan',
        'Kepala Bagian Akuntansi', 'Pejabat Eksekutif Kepatuhan', 'Pejabat Eksekutif Manajemen Risiko',
        'Kepala Satuan Kerja Audit Intern', 'Kepala Kantor Cabang', 'Kepala Bagian Teknologi Informasi'];

    public const FOTO_SUBDIR = 'datapejabat';
}
