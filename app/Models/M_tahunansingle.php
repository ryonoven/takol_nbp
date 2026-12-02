<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Basis tabel laporan tahunan berbentuk SATU baris per BPR + periode (mis. Kualitas Aset, Ikhtisar Keuangan).
 * Kolom wajib: id, user_id, kodebpr, periode_id, is_approved, approved_by, approved_at, created_at, updated_at.
 */
abstract class M_tahunansingle extends Model
{
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    /** Kolom data milik turunan (selain kolom wajib). */
    abstract public static function dataFields(): array;

    protected function initialize()
    {
        $this->allowedFields = array_merge(['user_id', 'kodebpr', 'periode_id', 'is_approved', 'approved_by', 'approved_at'], static::dataFields());
    }

    public function findFor(int $periodeId, string $kodebpr): ?array
    {
        return $this->where(['periode_id' => $periodeId, 'kodebpr' => $kodebpr])->orderBy('id')->first();
    }

    public function setApproval(int $id, bool $approve, int $userId): bool
    {
        return (bool) $this->builder()->where('id', $id)->update($approve
            ? ['is_approved' => 1, 'approved_by' => $userId, 'approved_at' => date('Y-m-d H:i:s')]
            : ['is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
    }
}
