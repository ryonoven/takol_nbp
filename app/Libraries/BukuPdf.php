<?php

namespace App\Libraries;

use setasign\Fpdi\Fpdi;

/** FPDI + garis putus-putus (daftar isi PDF Laporan Tahunan). */
class BukuPdf extends Fpdi
{
    public function SetDash(float $black = 0, float $white = 0): void
    {
        $this->_out($black > 0 ? sprintf('[%.3F %.3F] 0 d', $black * $this->k, $white * $this->k) : '[] 0 d');
    }
}
