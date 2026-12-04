<?php

namespace App\Models;

/**
 * Kata Pengantar Laporan Tahunan — satu baris per BPR + periode tahunan: isi (HTML terbatas, dibersihkan di server).
 * Draf otomatis disusun dari data laporan (App\Libraries\KataPengantarDraft) dan tetap dapat diubah manual.
 */
class M_katapengantar extends M_tahunansingle
{
    protected $table = 'katapengantar';

    /** Batas panjang teks (tanpa tag) & HTML tersimpan. */
    public const MAX_TEKS = 12000;
    public const MAX_HTML = 40000;

    public static function dataFields(): array
    {
        return ['isi'];
    }
}
