<?php
namespace App\Models;

use CodeIgniter\Model;

class M_infobpr extends Model
{
    protected $table = 'infobpr';
    protected $primaryKey = 'id';
    protected $allowedFields = ['logo', 'namabpr', 'kodebpr', 'alamat', 'nomor', 'sandibpr', 'jenis', 'kodejenis', 'kategori', 'email', 'webbpr', 'peringkatkomposit', 'penjelasankomposit', 'tanpa_cabang', 'tanpa_kas'];

    /** Isian Informasi BPR yang dihitung untuk kelengkapan profil: kolom => label. */
    public const PROFIL_FIELDS = [
        'logo' => 'Logo', 'namabpr' => 'Nama BPR', 'alamat' => 'Alamat', 'nomor' => 'Telepon', 'sandibpr' => 'Sandi BPR',
        'jenis' => 'Jenis lembaga', 'kategori' => 'Kategori BPR', 'email' => 'Email', 'webbpr' => 'Website',
    ];

    /**
     * Kelengkapan profil BPR (sumber tunggal untuk Home & halaman Informasi BPR).
     * Dihitung dari PROFIL_FIELDS + Jaringan Kantor (Kantor Cabang, Kantor Kas: terisi atau ditandai "tidak memiliki").
     * @return array{pct:int, done:int, total:int, missing:string[], kantor:string[]}
     *         missing = isian infobpr yang kosong; kantor = bagian Jaringan Kantor yang belum lengkap
     */
    public static function completeness(?array $bpr, string $kodebpr): array
    {
        $bpr = $bpr ?? [];
        $missing = [];
        foreach (self::PROFIL_FIELDS as $f => $label) {
            if (trim((string) ($bpr[$f] ?? '')) === '') {
                $missing[] = $label;
            }
        }
        $kantor = $bpr ? (new M_infobprkantor())->missing($kodebpr, $bpr) : array_column(M_infobprkantor::JENIS, 0);
        $total = count(self::PROFIL_FIELDS) + count(M_infobprkantor::JENIS);
        $done = $total - count($missing) - count($kantor);
        return ['pct' => (int) floor($done / $total * 100), 'done' => $done, 'total' => $total, 'missing' => $missing, 'kantor' => $kantor];
    }

    public function getAllData()
    {
        return $this->findAll();
    }

    public function getBprByKode($kodebpr)
    {
        return $this->where('kodebpr', $kodebpr)->first();
    }

    public function getDataByKodebpr($kodebpr)
    {
        return $this->builder()
            ->where('kodebpr', $kodebpr)
            ->get()
            ->getResultArray();
    }

    public function tambahinfo($data)
    {
        return $this->insert($data);
    }

    public function ubah($data, $id)
    {
        return $this->update($id, $data);
    }

    public function hapus($id)
    {
        return $this->delete($id);
    }

    public function getKodeBprByUserId($userId)
    {
        return $this->where('user_id', $userId)->first(); // Mengambil data berdasarkan user_id
    }
}