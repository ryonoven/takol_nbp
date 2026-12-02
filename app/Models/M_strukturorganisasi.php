<?php

namespace App\Models;

/**
 * Struktur Organisasi (laporan tahunan, A.05.01) — satu baris per BPR + periode:
 * gambar bagan struktur (file di writable/uploads/strukturorganisasi/{kodebpr}/) + penjelasan (HTML terbatas).
 */
class M_strukturorganisasi extends M_tahunansingle
{
    protected $table = 'strukturorganisasi';

    public const MAX_GAMBAR_KB = 3072;
    public const GAMBAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    /** Batas panjang teks penjelasan (tanpa tag) & HTML tersimpan. */
    public const MAX_TEKS = 10000;
    public const MAX_HTML = 30000;

    public static function dataFields(): array
    {
        return ['gambar', 'penjelasan'];
    }

    public static function dir(string $kodebpr): string
    {
        return WRITEPATH . 'uploads/strukturorganisasi/' . preg_replace('/[^A-Za-z0-9_-]/', '', $kodebpr) . '/';
    }
}
