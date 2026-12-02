<?php

namespace App\Models;

/** Jumlah, Jenis, dan Lokasi Kantor (laporan tahunan, A.05.05). Logika di M_pengurusbase. */
class M_jaringankantor extends M_pengurusbase
{
    protected $table = 'jaringankantor';

    public const HAS_FOTO = false;

    public const TEXTS = [
        'jeniskantor' => ['Jenis Kantor', 30, true],
        'sandikantor' => ['Sandi Kantor', 20, false],
        'nama' => ['Nama Kantor', 150, true],
        'alamat' => ['Alamat', 500, true],
        'desa' => ['Desa/Kecamatan', 150, false],
        'kabkota' => ['Kabupaten/Kota', 150, false],
        'kodepos' => ['Kode Pos', 5, false],
        'pimpinan' => ['Nama Pimpinan', 150, false],
        'telepon' => ['Nomor Telepon', 30, false],
    ];

    public const OPTIONS = [
        'jeniskantor' => ['Kantor Pusat', 'Kantor Cabang'],
    ];

    public const PATTERNS = [
        'sandikantor' => ['/^[0-9A-Za-z.\-]{1,20}$/', 'Sandi kantor hanya berisi angka/huruf.'],
        'kodepos' => ['/^\d{5}$/', 'Kode pos 5 digit angka.'],
        'telepon' => ['/^[0-9+()\-\s]{5,30}$/', 'Nomor telepon hanya berisi angka, spasi, +, -, ( ).'],
    ];

    public const NUMBERS = [
        'jumlahkas' => ['Jumlah Kantor Kas', 'count', false],
    ];
}
