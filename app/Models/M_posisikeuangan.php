<?php

namespace App\Models;

/**
 * Laporan Posisi Keuangan (laporan tahunan, B.01.00 / Form 01.00 Laporan Bulanan periode akhir tahun)
 * — satu baris per BPR + periode tahunan.
 * Kolom: c{sandi} = posisi tahun laporan, p{sandi} = posisi tahun sebelumnya (rupiah penuh, boleh negatif), penjelasan.
 */
class M_posisikeuangan extends M_keuangantahunan
{
    protected $table = 'posisikeuangan';

    /**
     * Kelompok => [judul, ikon, [sandi => [keterangan, indentasi, jenis]]] (urutan = urutan tampil).
     */
    public const SECTIONS = [
        'aset' => ['Aset', 'fa-coins', [
            '1101010000' => ['Kas dalam Rupiah', 0, self::POS],
            '1101020000' => ['Kas dalam Valuta Asing', 0, self::POS],
            '1102000000' => ['Surat Berharga', 0, self::POS],
            '1102010000' => ['Cadangan Kerugian Penurunan Nilai Surat Berharga', 1, self::POS],
            '1103010000' => ['Penempatan pada Bank Lain', 0, self::POS],
            '1103020000' => ['Cadangan Kerugian Penurunan Nilai Penempatan pada Bank Lain', 1, self::POS],
            '1104010100' => ['Kredit yang Diberikan (Baki Debet)', 0, self::POS],
            '1104010200' => ['Provisi yang Belum Diamortisasi', 1, self::POS],
            '1104010300' => ['Biaya Transaksi Belum Diamortisasi', 1, self::POS],
            '1104010400' => ['Pendapatan Bunga yang Ditangguhkan dalam rangka Restrukturisasi', 1, self::POS],
            '1104010500' => ['Cadangan Kerugian Restrukturisasi', 1, self::POS],
            '1104020000' => ['Cadangan Kerugian Penurunan Nilai Kredit yang Diberikan', 1, self::POS],
            '1105000000' => ['Penyertaan Modal', 0, self::POS],
            '1105010000' => ['Cadangan Kerugian Penurunan Nilai Penyertaan Modal', 1, self::POS],
            '1201000000' => ['Agunan yang Diambil Alih', 0, self::POS],
            '1205000000' => ['Properti Terbengkalai', 0, self::POS],
            '1202010000' => ['Aset Tetap dan Inventaris', 0, self::POS],
            '1202020000' => ['Akumulasi Penyusutan dan Penurunan Nilai Aset Tetap dan Inventaris', 1, self::POS],
            '1203010000' => ['Aset Tidak Berwujud', 0, self::POS],
            '1203020000' => ['Akumulasi Amortisasi dan Penurunan Nilai Aset Tidak Berwujud', 1, self::POS],
            '1204000000' => ['Aset Antarkantor', 0, self::POS],
            '1206000000' => ['Aset Keuangan Lainnya', 0, self::POS],
            '1206010000' => ['Cadangan Kerugian Penurunan Nilai Aset Keuangan Lainnya', 1, self::POS],
            '1299000000' => ['Aset Lainnya', 0, self::POS],
            '1000000000' => ['TOTAL ASET', 0, self::TOTAL],
        ]],
        'liabilitas' => ['Liabilitas', 'fa-hand-holding-usd', [
            '2101000000' => ['Liabilitas Segera', 0, self::POS],
            '2102010100' => ['Tabungan', 0, self::POS],
            '2102010200' => ['Biaya Transaksi Tabungan Belum Diamortisasi', 1, self::POS],
            '2102020100' => ['Deposito', 0, self::POS],
            '2102020200' => ['Biaya Transaksi Deposito Belum Diamortisasi', 1, self::POS],
            '2103010000' => ['Simpanan dari Bank Lain', 0, self::POS],
            '2103020000' => ['Biaya Transaksi Belum Diamortisasi', 1, self::POS],
            '2201010000' => ['Pinjaman yang Diterima', 0, self::POS],
            '2201020000' => ['Biaya Transaksi Belum Diamortisasi', 1, self::POS],
            '2201030000' => ['Diskonto Belum Diamortisasi', 1, self::POS],
            '2202000000' => ['Dana Setoran Modal - Kewajiban', 0, self::POS],
            '2203000000' => ['Liabilitas Antarkantor', 0, self::POS],
            '2299000000' => ['Liabilitas Lainnya', 0, self::POS],
            '2000000000' => ['TOTAL LIABILITAS', 0, self::TOTAL],
        ]],
        'ekuitas' => ['Ekuitas', 'fa-landmark', [
            '3101010000' => ['Modal Dasar', 0, self::POS],
            '3101020000' => ['Modal yang Belum Disetor -/-', 0, self::POS],
            '3102000000' => ['Tambahan Modal Disetor', 0, self::POS],
            '3102010000' => ['Agio', 1, self::POS],
            '3102020000' => ['Modal Sumbangan', 1, self::POS],
            '3102030000' => ['Dana Setoran Modal - Ekuitas', 1, self::POS],
            '3102990000' => ['Tambahan Modal Disetor Lainnya', 1, self::POS],
            '3103010000' => ['Keuntungan (Kerugian) dari Perubahan Nilai Aset Keuangan dalam Kelompok Tersedia untuk Dijual', 0, self::POS],
            '3103020000' => ['Keuntungan Revaluasi Aset Tetap', 0, self::POS],
            '3103990000' => ['Ekuitas Lainnya', 0, self::POS],
            '3103980000' => ['Pajak Penghasilan terkait dengan Ekuitas Lain', 0, self::POS],
            '3104000000' => ['Cadangan', 0, self::POS],
            '3104010000' => ['Umum', 1, self::POS],
            '3104020000' => ['Tujuan', 1, self::POS],
            '3105000000' => ['Laba (Rugi)', 0, self::POS],
            '3105010000' => ['Laba (Rugi) Tahun-Tahun Lalu', 1, self::POS],
            '3105020000' => ['Laba (Rugi) Tahun Berjalan', 1, self::POS],
            '3000000000' => ['TOTAL EKUITAS', 0, self::TOTAL],
        ]],
    ];
}
