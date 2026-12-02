<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Basis daftar pengurus laporan tahunan (Data Direksi & Dewan Komisaris, Data Pejabat Eksekutif).
 * Satu baris per orang, per BPR + periode tahunan; persetujuan Direktur Utama berlaku untuk seluruh baris periode.
 * Turunan cukup mengisi $table, TEXTS, DATES, (NUMBERS, OPTIONS), JABATAN, FOTO_SUBDIR / HAS_FOTO.
 */
abstract class M_pengurusbase extends Model
{
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    /** kolom teks => [label, maks karakter, wajib] */
    public const TEXTS = [];
    /** kolom tanggal => label */
    public const DATES = [];
    /** Saran isian jabatan (tetap boleh diketik bebas). */
    public const JABATAN = [];
    /** Folder foto di writable/uploads/ */
    public const FOTO_SUBDIR = '';
    /** false = halaman tanpa foto (tabel tanpa kolom foto). */
    public const HAS_FOTO = true;
    /** Kolom teks berupa pilihan: kolom => [nilai, ...] (nilai disimpan apa adanya). */
    public const OPTIONS = [];
    /** Kolom teks dengan format khusus: kolom => [regex, pesan galat] */
    public const PATTERNS = [];
    /** Kolom angka: kolom => [label, rupiah|count|percent, wajib] */
    public const NUMBERS = [];

    public const MAX_FOTO_KB = 1024;
    public const FOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    protected function initialize()
    {
        $this->allowedFields = array_merge(
            ['user_id', 'kodebpr', 'periode_id', 'urutan', 'is_approved', 'approved_by', 'approved_at'],
            static::HAS_FOTO ? ['foto'] : [],
            array_keys(static::TEXTS),
            array_keys(static::DATES),
            array_keys(static::NUMBERS)
        );
    }

    public static function fotoDir(string $kodebpr): string
    {
        return WRITEPATH . 'uploads/' . static::FOTO_SUBDIR . '/' . preg_replace('/[^A-Za-z0-9_-]/', '', $kodebpr) . '/';
    }

    private function scope(int $periodeId, string $kodebpr)
    {
        return $this->where('periode_id', $periodeId)->where('kodebpr', $kodebpr);
    }

    public function getByPeriode(int $periodeId, string $kodebpr): array
    {
        return $this->scope($periodeId, $kodebpr)->orderBy('urutan')->orderBy('id')->findAll();
    }

    public function findOwned(int $id, int $periodeId, string $kodebpr): ?array
    {
        return $this->scope($periodeId, $kodebpr)->where('id', $id)->first();
    }

    /** Urutan untuk baris baru: tepat di bawah $afterId (baris di bawahnya digeser), atau paling akhir. */
    public function makeRoom(int $periodeId, string $kodebpr, int $afterId): int
    {
        $after = $afterId ? $this->findOwned($afterId, $periodeId, $kodebpr) : null;
        if (!$after) {
            $max = $this->builder()->selectMax('urutan')->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr])->get()->getRowArray();
            return (int) ($max['urutan'] ?? 0) + 1;
        }
        $pos = (int) $after['urutan'] + 1;
        $this->builder()->set('urutan', 'urutan + 1', false)
            ->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr])->where('urutan >=', $pos)->update();
        return $pos;
    }

    /** Disetujui bila ada data dan semua baris is_approved = 1. */
    public static function approvalOf(array $rows): array
    {
        $approved = $rows !== [] && !in_array(0, array_map(static fn($r) => (int) $r['is_approved'], $rows), true);
        return [
            'approved' => $approved,
            'by' => $approved ? (int) $rows[0]['approved_by'] : 0,
            'at' => $approved ? $rows[0]['approved_at'] : null,
        ];
    }

    /** Hapus seluruh baris periode (Kosongkan Daftar). */
    public function clearPeriode(int $periodeId, string $kodebpr): bool
    {
        return (bool) $this->builder()->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr])->delete();
    }

    public function setApproval(int $periodeId, string $kodebpr, bool $approve, int $userId): bool
    {
        $data = $approve
            ? ['is_approved' => 1, 'approved_by' => $userId, 'approved_at' => date('Y-m-d H:i:s')]
            : ['is_approved' => 0, 'approved_by' => null, 'approved_at' => null];
        return (bool) $this->builder()->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr])->update($data);
    }

    /** Periode tahunan terakhir sebelum $tahun yang berisi data BPR ini: [periode_id, tahun] atau null. */
    public function previousPeriode(string $kodebpr, int $tahun): ?array
    {
        return $this->db->table($this->table . ' d')->select('d.periode_id, p.tahun')
            ->join('periode_tahunan p', 'p.id = d.periode_id')
            ->where('d.kodebpr', $kodebpr)->where('p.tahun <', $tahun)
            ->groupBy('d.periode_id, p.tahun')->orderBy('p.tahun', 'DESC')->orderBy('d.periode_id', 'DESC')
            ->get(1)->getRowArray() ?: null;
    }
}
