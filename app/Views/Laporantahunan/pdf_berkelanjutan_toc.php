<?php
/**
 * Daftar Isi PDF Laporan Berkelanjutan (Dompdf; tanpa header & nomor halaman).
 * Variabel: $toc [[judul, tingkat 1|2, halaman isi]], $nama, $tahun
 */
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 2.4cm 2.2cm 2cm; }
        body { margin: 0; font-family: Helvetica, sans-serif; font-size: 10pt; color: #000; }
        h1 { text-align: center; font-size: 15pt; letter-spacing: 2pt; margin: 0 0 4pt; }
        .sub { text-align: center; font-size: 9.5pt; margin: 0 0 2pt; }
        hr { border: none; border-top: 1.5pt solid #000; margin: 10pt 0 14pt; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4pt 0 2pt; vertical-align: bottom; }
        td.t { border-bottom: .75pt dotted #888; }
        td.p { width: 34pt; text-align: right; }
        tr.l1 td { font-weight: bold; padding-top: 9pt; }
        tr.l2 td.t { padding-left: 16pt; font-size: 9pt; }
        tr.l2 td.p { font-size: 9pt; }
        .hd td { font-size: 8pt; font-weight: bold; color: #555; border-bottom: none; padding-bottom: 4pt; }
    </style>
</head>

<body>
    <h1>DAFTAR ISI</h1>
    <p class="sub"><b>LAPORAN BERKELANJUTAN</b></p>
    <p class="sub"><?= esc(mb_strtoupper($nama)) ?> · TAHUN <?= esc($tahun) ?></p>
    <hr>
    <table>
        <tr class="hd"><td></td><td class="p">Halaman</td></tr>
        <?php foreach ($toc as [$judul, $lv, $hal]): ?>
            <tr class="l<?= $lv === 2 ? 2 : 1 ?>">
                <td class="t"><?= esc($lv === 2 ? $judul : mb_strtoupper($judul)) ?></td>
                <td class="p"><?= (int) $hal ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>

</html>
