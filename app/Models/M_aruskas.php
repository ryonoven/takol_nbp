<?php

namespace App\Models;

/**
 * Laporan Arus Kas (laporan tahunan, B.05.00 / Form 00.18 Laporan Bulanan periode akhir tahun)
 * — satu baris per BPR + periode tahunan. Kolom c{sandi} / p{sandi} (lihat M_keuangantahunan).
 */
class M_aruskas extends M_keuangantahunan
{
    protected $table = 'aruskas';

    /** Kelompok => [judul, ikon, [sandi => [keterangan, indentasi, jenis]]] (urutan = urutan tampil). */
    public const SECTIONS = [
        'operasi' => ['Arus Kas dari Aktivitas Operasi', 'fa-cogs', [
            '14010000' => ['Penerimaan pendapatan bunga', 0, self::POS],
            '14020000' => ['Penerimaan pendapatan provisi dan jasa transaksi', 0, self::POS],
            '14030000' => ['Penerimaan beban klaim asuransi', 0, self::POS],
            '14040000' => ['Penerimaan atas aset keuangan yang telah dihapusbukukan', 0, self::POS],
            '14050000' => ['Pendapatan operasional lainnya', 0, self::POS],
            '14060000' => ['Pembayaran beban bunga', 0, self::POS],
            '14070000' => ['Beban gaji dan tunjangan', 0, self::POS],
            '14080000' => ['Beban umum dan administrasi', 0, self::POS],
            '14090000' => ['Beban operasional lainnya', 0, self::POS],
            '14100000' => ['Pendapatan non operasional lainnya', 0, self::POS],
            '14110000' => ['Beban non operasional lainnya', 0, self::POS],
            '14120000' => ['Pembayaran pajak penghasilan', 0, self::POS],
            '14130000' => ['Penyesuaian lainnya atas pendapatan dan beban', 0, self::POS],
            '14140000' => ['Penempatan pada bank lain', 0, self::POS],
            '14150000' => ['Kredit yang diberikan', 0, self::POS],
            '14160000' => ['Agunan yang diambil alih', 0, self::POS],
            '14170000' => ['Aset lain-lain', 0, self::POS],
            '14180000' => ['Penyesuaian lainnya atas aset operasional', 0, self::POS],
            '14190000' => ['Liabilitas segera', 0, self::POS],
            '14200000' => ['Tabungan', 0, self::POS],
            '14210000' => ['Deposito', 0, self::POS],
            '14220000' => ['Simpanan dari bank lain', 0, self::POS],
            '14230000' => ['Pinjaman yang diterima', 0, self::POS],
            '14240000' => ['Liabilitas imbalan kerja', 0, self::POS],
            '14250000' => ['Liabilitas lain-lain', 0, self::POS],
            '14260000' => ['Penyesuaian lainnya atas liabilitas operasional', 0, self::POS],
            '10000000' => ['Arus Kas Neto dari Aktivitas Operasi', 0, self::TOTAL],
        ]],
        'investasi' => ['Arus Kas dari Aktivitas Investasi', 'fa-seedling', [
            '21010000' => ['Pembelian/penjualan aset tetap dan inventaris', 0, self::POS],
            '21020000' => ['Pembelian/penjualan aset tidak berwujud', 0, self::POS],
            '21030000' => ['Pembelian/penjualan surat berharga', 0, self::POS],
            '21040000' => ['Pembelian/penjualan penyertaan modal', 0, self::POS],
            '21990000' => ['Penyesuaian lainnya', 0, self::POS],
            '20000000' => ['Arus Kas Neto dari Aktivitas Investasi', 0, self::TOTAL],
        ]],
        'pendanaan' => ['Arus Kas dari Aktivitas Pendanaan', 'fa-university', [
            '31010000' => ['Penerimaan/pembayaran pinjaman yang diterima sebagai modal pelengkap', 0, self::POS],
            '31020000' => ['Penerimaan/pembayaran pinjaman yang diterima sebagai modal inti tambahan', 0, self::POS],
            '31030000' => ['Pembayaran dividen', 0, self::POS],
            '31990000' => ['Penyesuaian lainnya', 0, self::POS],
            '30000000' => ['Arus Kas Neto dari Aktivitas Pendanaan', 0, self::TOTAL],
        ]],
        'kas' => ['Kas dan Setara Kas', 'fa-wallet', [
            '40000000' => ['Peningkatan (Penurunan) Arus Kas', 0, self::SUB],
            '50000000' => ['Kas dan Setara Kas Awal Periode', 0, self::SUB],
            '60000000' => ['Kas dan Setara Kas Akhir Periode', 0, self::TOTAL],
        ]],
    ];
}
