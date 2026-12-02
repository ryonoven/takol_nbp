<?php

namespace App\Models;

/** Kepemilikan / pemegang saham BPR (laporan tahunan, A.02.00). Logika di M_pengurusbase. */
class M_kepemilikan extends M_pengurusbase
{
    protected $table = 'kepemilikan';

    public const HAS_FOTO = false;

    public const TEXTS = [
        'nama' => ['Nama', 255, true],
        'alamat' => ['Alamat', 500, false],
        'jenispemilik' => ['Jenis Pemilik', 30, true],
        'statuspemegang' => ['Status Pemegang Saham', 60, true],
    ];

    public const OPTIONS = [
        'jenispemilik' => ['Perorangan', 'Badan Hukum', 'Pemerintah Daerah', 'Pemerintah Pusat', 'Publik'],
        'statuspemegang' => ['Pemegang Saham Pengendali (PSP)', 'Bukan Pemegang Saham Pengendali (Non-PSP)'],
    ];

    public const NUMBERS = [
        'nominal' => ['Jumlah Nominal', 'rupiah', true],
        'persentase' => ['Persentase Kepemilikan', 'percent', true],
    ];
}
