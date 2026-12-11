<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Periode Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS — satu periode per BPR per tahun.
 * jenispelaporan/kategori: R = Rutin, K = Koreksi (wajib nomor surat).
 */
class M_periodeti extends Model
{
    public const JUDUL = 'Laporan Penyelenggaraan Teknologi Informasi Oleh Bank Perekonomian Rakyat Dan Bank Perekonomian Rakyat Syariah';
    public const JUDUL_PENDEK = 'Laporan Penyelenggaraan TI';

    protected $table = 'periode_ti';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id', 'kodebpr', 'tahun', 'jenispelaporan', 'kategori', 'modalinti', 'totalaset', 'nomorsurat'];
    protected $useTimestamps = true;
}
