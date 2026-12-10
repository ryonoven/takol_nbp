<?php

namespace App\Models;

/**
 * Cover PDF laporan tahunan — satu baris per BPR + periode tahunan.
 * cover / cover_lb (Laporan Berkelanjutan, null = ikut cover): "tpl:<kunci>" (template vektor) atau "custom:<kodebpr>/<file>" (desain unggahan BPR, lihat CoverDesign).
 */
class M_tahunancover extends M_tahunansingle
{
    protected $table = 'tahunancover';

    public static function dataFields(): array
    {
        return ['cover', 'cover_lb'];
    }
}
