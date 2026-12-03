<?php

namespace App\Models;

/**
 * Laporan Komitmen dan Kontinjensi / Rekening Administratif (laporan tahunan, B.03.00 / Form 01.01 Laporan Bulanan
 * periode akhir tahun) — satu baris per BPR + periode tahunan. Kolom c{sandi} / p{sandi} (lihat M_keuangantahunan).
 */
class M_komitmenkontinjensi extends M_keuangantahunan
{
    protected $table = 'komitmenkontinjensi';

    /** Kelompok => [judul, ikon, [sandi => [keterangan, indentasi, jenis]]] (urutan = urutan tampil). */
    public const SECTIONS = [
        'komitmen' => ['Komitmen', 'fa-handshake', [
            '6101000000' => ['Tagihan Komitmen', 0, self::SUB],
            '6101010000' => ['Fasilitas Pinjaman yang Diterima yang Belum Ditarik', 1, self::POS],
            '6101990000' => ['Tagihan Komitmen Lainnya', 1, self::POS],
            '6102000000' => ['Kewajiban Komitmen', 0, self::SUB],
            '6102010000' => ['Fasilitas Kredit kepada Nasabah yang Belum Ditarik', 1, self::POS],
            '6102020000' => ['Penerusan Kredit (Channeling)', 1, self::POS],
            '6102990000' => ['Kewajiban Komitmen Lainnya', 1, self::POS],
        ]],
        'kontinjensi' => ['Kontinjensi', 'fa-shield-alt', [
            '6201000000' => ['Tagihan Kontinjensi', 0, self::SUB],
            '6201010000' => ['a. Pendapatan Bunga dalam Penyelesaian', 1, self::SUB],
            '6201010100' => ['1) Bunga Kredit yang Diberikan', 2, self::POS],
            '6201010200' => ['2) Bunga Penempatan pada Bank Lain', 2, self::POS],
            '6201010300' => ['3) Surat Berharga', 2, self::POS],
            '6201010900' => ['4) Lainnya', 2, self::POS],
            '6201020000' => ['b. Aset Produktif yang Dihapusbuku', 1, self::SUB],
            '6201020100' => ['1) Kredit yang Diberikan', 2, self::POS],
            '6201020200' => ['2) Penempatan pada Bank Lain', 2, self::POS],
            '6201020300' => ['3) Pendapatan Bunga atas Kredit yang Dihapusbuku', 2, self::POS],
            '6201020400' => ['4) Pendapatan Bunga atas Penempatan Dana pada Bank Lain yang Dihapusbuku', 2, self::POS],
            '6201030000' => ['c. Agunan dalam Proses Penyelesaian Kredit', 1, self::POS],
            '6201990000' => ['d. Tagihan Kontinjensi Lainnya', 1, self::POS],
            '6202000000' => ['Kewajiban Kontinjensi', 0, self::SUB],
        ]],
        'lainnya' => ['Rekening Administratif Lainnya', 'fa-folder-open', [
            '6900000000' => ['Rekening Administratif Lainnya', 0, self::POS],
        ]],
    ];
}
