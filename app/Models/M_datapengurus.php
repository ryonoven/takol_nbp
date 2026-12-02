<?php

namespace App\Models;

/** Data Direksi dan Dewan Komisaris (laporan tahunan). Logika di M_pengurusbase. */
class M_datapengurus extends M_pengurusbase
{
    protected $table = 'datapengurus';

    public const TEXTS = [
        'nama' => ['Nama', 150, true],
        'alamat' => ['Alamat', 500, false],
        'nik' => ['NIK', 25, false],
        'jabatan' => ['Jabatan', 150, true],
        'nosk' => ['Nomor SK Persetujuan Otoritas', 150, false],
        'pendidikan' => ['Pendidikan Terakhir', 150, false],
        'lembagapendidikan' => ['Nama Lembaga Pendidikan', 255, false],
        'sertifikat' => ['Memiliki Sertifikat Kompetensi Kerja yang Berlaku', 255, false],
    ];

    public const DATES = [
        'tglmulai' => 'Tanggal Mulai Menjabat',
        'tgljatuhtempo' => 'Tanggal Jatuh Tempo Masa Periodeisasi',
        'tglsk' => 'Tanggal SK Persetujuan Otoritas',
        'tglsertifikat' => 'Tanggal Berakhir Masa Berlakunya Sertifikat Kompetensi Kerja',
    ];

    public const JABATAN = ['Direktur Utama', 'Direktur', 'Direktur yang Membawahkan Fungsi Kepatuhan',
        'Komisaris Utama', 'Komisaris', 'Komisaris Independen'];

    public const FOTO_SUBDIR = 'datapengurus';
}
