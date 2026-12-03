<?php

namespace App\Models;

/**
 * Komposisi Sumber Daya Manusia (laporan tahunan, A.05.07.1) — satu baris per BPR + periode.
 * Jumlah pegawai (orang) per kelompok: fungsi, status, pendidikan, jenis kelamin, usia.
 */
class M_komposisisdm extends M_tahunansingle
{
    protected $table = 'komposisisdm';

    /** kelompok => [judul, ikon, [kolom => label]] — total setiap kelompok seharusnya sama (= jumlah pegawai). */
    public const GROUPS = [
        'fungsi' => ['Berdasarkan Fungsi', 'fa-briefcase', [
            'f_pemasaran' => 'Pemasaran', 'f_pelayanan' => 'Pelayanan', 'f_lainnya' => 'Lainnya',
        ]],
        'status' => ['Berdasarkan Status Kepegawaian', 'fa-id-card', [
            's_tetap' => 'Pegawai Tetap', 's_tidaktetap' => 'Pegawai Tidak Tetap',
        ]],
        'pendidikan' => ['Berdasarkan Pendidikan', 'fa-graduation-cap', [
            'p_s3' => 'S3', 'p_s2' => 'S2', 'p_s1' => 'S1/D4', 'p_d3' => 'D3', 'p_sma' => 'SMA', 'p_lainnya' => 'Lainnya',
        ]],
        'gender' => ['Berdasarkan Jenis Kelamin', 'fa-venus-mars', [
            'g_laki' => 'Laki-laki', 'g_perempuan' => 'Perempuan',
        ]],
        'usia' => ['Berdasarkan Usia', 'fa-birthday-cake', [
            'u_25' => '≤ 25 tahun', 'u_35' => '> 25 – 35 tahun', 'u_45' => '> 35 – 45 tahun', 'u_55' => '> 45 – 55 tahun', 'u_lebih' => '> 55 tahun',
        ]],
    ];

    public const MAX = 99999;

    public static function countFields(): array
    {
        $out = [];
        foreach (self::GROUPS as [, , $fields]) {
            $out = array_merge($out, array_keys($fields));
        }
        return $out;
    }

    public static function dataFields(): array
    {
        return self::countFields();
    }
}
