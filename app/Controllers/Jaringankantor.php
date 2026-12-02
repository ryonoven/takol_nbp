<?php

namespace App\Controllers;

use App\Libraries\PengurusController;
use App\Models\M_jaringankantor;

/** Jumlah, Jenis, dan Lokasi Kantor (laporan tahunan, A.05.05). Logika di App\Libraries\PengurusController. */
class Jaringankantor extends PengurusController
{
    protected const MODEL = M_jaringankantor::class;
    protected const ROUTE = 'jaringankantor';
    protected const PAGE = 'Jaringankantor';
    protected const JUDUL = 'Jumlah, Jenis, dan Lokasi Kantor';
    protected const KICKER = 'Laporan Tahunan · Kegiatan Usaha dan Perkembangan BPR · A.05.05';
    protected const LIST = ['Daftar Jaringan Kantor', 'fa-store-alt', 'Kantor', ''];
    protected const TAGS = ['jeniskantor'];
    protected const TOTAL_SUM = ['jumlahkas', 'Kantor Kas'];
    protected const NOTE = 'Penjelasan Lebih Lanjut / Informasi Lainnya';

    protected const SECTIONS = [
        'Identitas Kantor' => ['jeniskantor' => 6, 'sandikantor' => 6, 'nama' => 12],
        'Lokasi' => ['alamat' => 12, 'desa' => 5, 'kabkota' => 5, 'kodepos' => 2],
        'Pimpinan & Kontak' => ['pimpinan' => 5, 'telepon' => 4, 'jumlahkas' => 3],
    ];

    protected const PLACEHOLDERS = [
        'sandikantor' => 'Sandi kantor', 'nama' => 'mis. Kantor Cabang Medan', 'alamat' => 'Jalan, nomor, RT/RW',
        'desa' => 'Desa / kecamatan', 'kabkota' => 'Kabupaten / kota', 'kodepos' => '5 digit',
        'pimpinan' => 'Nama pimpinan kantor', 'telepon' => 'mis. (061) 1234567',
    ];

    protected const CARD = [
        ['Sandi kantor', 'join', ['sandikantor']],
        ['Alamat', 'join', ['alamat', 'desa', 'kabkota', 'kodepos']],
        ['Pimpinan', 'join', ['pimpinan']],
        ['Telepon', 'join', ['telepon']],
        ['Kantor kas', 'join', ['jumlahkas']],
    ];
}
