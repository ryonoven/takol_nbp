<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jaringan Kantor BPR (bagian Informasi BPR): daftar Kantor Cabang & Kantor Kas (nama, alamat, telepon).
 * Tidak per periode. Flag "tidak memiliki" disimpan di infobpr (tanpa_cabang, tanpa_kas).
 * Dipakai: Informasi BPR, peringatan Home, Laporan Berkelanjutan (3.B).
 */
class M_infobprkantor extends Model
{
    protected $table = 'infobpr_kantor';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['kodebpr', 'jenis', 'nama', 'alamat', 'telepon', 'urutan'];

    /** jenis => [label, flag tanpa di infobpr] */
    public const JENIS = [
        'cabang' => ['Kantor Cabang', 'tanpa_cabang'],
        'kas' => ['Kantor Kas', 'tanpa_kas'],
    ];
    public const MAX_ROWS = 50;
    public const MAX = ['nama' => 100, 'alamat' => 250, 'telepon' => 50];

    /** ['cabang' => [...baris], 'kas' => [...baris]] */
    public function byBpr(string $kodebpr): array
    {
        $out = array_fill_keys(array_keys(self::JENIS), []);
        foreach ($this->where('kodebpr', $kodebpr)->orderBy('jenis')->orderBy('urutan')->orderBy('id')->findAll() as $r) {
            $out[$r['jenis']][] = $r;
        }
        return $out;
    }

    /** Ganti seluruh daftar milik BPR (transaksi). $rows = ['cabang' => [[nama, alamat, telepon], ...], 'kas' => [...]] */
    public function replaceFor(string $kodebpr, array $rows): bool
    {
        $db = $this->db;
        $db->transStart();
        $this->builder()->where('kodebpr', $kodebpr)->delete();
        $now = date('Y-m-d H:i:s');
        $batch = [];
        foreach ($rows as $jenis => $list) {
            foreach (array_values($list) as $i => $r) {
                $batch[] = ['kodebpr' => $kodebpr, 'jenis' => $jenis, 'nama' => $r['nama'] !== '' ? $r['nama'] : null, 'alamat' => $r['alamat'],
                    'telepon' => $r['telepon'], 'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        if ($batch) {
            $this->builder()->insertBatch($batch);
        }
        $db->transComplete();
        return $db->transStatus();
    }

    /**
     * Bagian Jaringan Kantor yang belum diisi (label), mis. ['Kantor Cabang'].
     * Lengkap bila ada minimal 1 kantor ATAU ditandai "tidak memiliki".
     */
    public function missing(string $kodebpr, array $bpr): array
    {
        if ($kodebpr === '') {
            return [];
        }
        $n = array_column($this->select('jenis, COUNT(*) AS n')->where('kodebpr', $kodebpr)->groupBy('jenis')->findAll(), 'n', 'jenis');
        $out = [];
        foreach (self::JENIS as $j => [$label, $flag]) {
            if (empty($n[$j]) && empty($bpr[$flag])) {
                $out[] = $label;
            }
        }
        return $out;
    }
}
