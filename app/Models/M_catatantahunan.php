<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Catatan / "Penjelasan Lebih Lanjut" per halaman daftar laporan tahunan (mis. Jaringan Kantor).
 * Satu baris per BPR + periode + halaman (key halaman = nama controller).
 */
class M_catatantahunan extends Model
{
    protected $table = 'tahunan_catatan';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['user_id', 'kodebpr', 'periode_id', 'halaman', 'teks'];

    public const MAX = 2000;

    public function get(int $periodeId, string $kodebpr, string $halaman): string
    {
        $r = $this->select('teks')->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr, 'halaman' => $halaman])->first();
        return (string) ($r['teks'] ?? '');
    }

    /** Simpan (buat / ubah / hapus bila kosong). */
    public function put(int $periodeId, string $kodebpr, string $halaman, string $teks, int $userId): bool
    {
        $w = ['periode_id' => $periodeId, 'kodebpr' => $kodebpr, 'halaman' => $halaman];
        $row = $this->select('id')->where($w)->first();
        if ($teks === '') {
            return $row ? (bool) $this->delete($row['id']) : true;
        }
        return $row
            ? (bool) $this->update($row['id'], ['teks' => $teks, 'user_id' => $userId])
            : (bool) $this->insert($w + ['teks' => $teks, 'user_id' => $userId]);
    }
}
