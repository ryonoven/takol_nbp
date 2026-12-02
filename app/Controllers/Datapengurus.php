<?php

namespace App\Controllers;

use App\Libraries\PengurusController;
use App\Models\M_datapengurus;

/** Data Direksi dan Dewan Komisaris (laporan tahunan). Logika di App\Libraries\PengurusController. */
class Datapengurus extends PengurusController
{
    protected const MODEL = M_datapengurus::class;
    protected const ROUTE = 'datapengurus';
    protected const PAGE = 'Datapengurus';
    protected const JUDUL = 'Data Direksi dan Dewan Komisaris';
    protected const KICKER = 'Laporan Tahunan · Pengurus BPR';
    protected const LIST = ['Anggota Direksi & Dewan Komisaris', 'fa-user-tie', 'Anggota', 'Foto Pengurus'];

    protected const SECTIONS = [
        'Identitas' => ['nama' => 6, 'jabatan' => 6, 'nik' => 6, 'alamat' => 12],
        'Masa Jabatan & Persetujuan Otoritas' => ['tglmulai' => 6, 'tgljatuhtempo' => 6, 'nosk' => 6, 'tglsk' => 6],
        'Pendidikan' => ['pendidikan' => 6, 'lembagapendidikan' => 6],
        'Sertifikasi Kompetensi Kerja' => ['sertifikat' => 6, 'tglsertifikat' => 6],
    ];

    protected const PLACEHOLDERS = [
        'nama' => 'Nama lengkap', 'jabatan' => 'mis. Direktur Utama', 'nik' => '16 digit', 'alamat' => 'Alamat tempat tinggal',
        'nosk' => 'Nomor SK dari OJK', 'pendidikan' => 'mis. S1 Manajemen', 'lembagapendidikan' => 'mis. Universitas Indonesia',
        'sertifikat' => 'Nama sertifikat yang masih berlaku',
    ];

    protected const CARD = [
        ['Masa jabatan', 'range', ['tglmulai', 'tgljatuhtempo']],
        ['SK Otoritas', 'join', ['nosk', 'tglsk']],
        ['Pendidikan', 'join', ['pendidikan', 'lembagapendidikan']],
        ['Sertifikat', 'until', ['sertifikat', 'tglsertifikat']],
        ['Alamat', 'join', ['alamat']],
    ];
}
