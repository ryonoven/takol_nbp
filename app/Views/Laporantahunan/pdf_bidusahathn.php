<?php
/**
 * PDF Bidang Usaha (Dompdf, A4 portrait).
 * Variabel: $rows, $bpr, $tahun, $logo, $kategori, $jenis
 */
$namabpr = (string) ($bpr['namabpr'] ?? '');
$cell = static fn($s) => trim((string) $s) === '' ? '-' : nl2br(esc(trim((string) $s)));
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title><?= esc('Bidang Usaha - ' . $namabpr . ' - Tahun ' . $tahun) ?></title>
    <style>
        @page { margin: 2cm 1.6cm; }
        body { margin: 0; font-family: Helvetica, sans-serif; font-size: 9.5pt; line-height: 1.4; color: #000; }
        .header-bpr { margin-top: -1.1cm; margin-bottom: 8pt; }
        .jdl { text-align: center; font-weight: bold; margin: 0; }
        .c { text-align: center; }
        .rec { border: 0.75pt solid #999; margin-top: 10pt; page-break-inside: avoid; }
        .rec-head { background: #dfe6ee; padding: 4pt 7pt; font-weight: bold; font-size: 10pt; }
        .rec-head small { font-weight: normal; color: #333; }
        table.kv { width: 100%; border-collapse: collapse; }
        table.kv td { border-top: 0.5pt solid #ccc; padding: 4pt 7pt; vertical-align: top; }
        table.kv td.k { width: 36%; background: #f1f4f8; font-weight: bold; font-size: 9pt; }
    </style>
</head>

<body>
    <table class="header-bpr" style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="width:22%; vertical-align:middle;">
                <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height:18mm; max-width:90%;"><?php endif; ?>
            </td>
            <td style="width:78%; text-align:right; vertical-align:middle;">
                <div style="font-size:9.5pt; font-weight:bold;"><?= esc(mb_strtoupper($namabpr)) ?></div>
                <?php if (!empty($bpr['alamat'])): ?><div style="font-size:8pt;"><?= esc($bpr['alamat']) ?></div><?php endif; ?>
                <?php $kontak = array_filter([
                    !empty($bpr['webbpr']) ? 'Web: ' . $bpr['webbpr'] : null,
                    !empty($bpr['email']) ? 'Email: ' . $bpr['email'] : null,
                    $bpr['nomor'] ?? null,
                ]); ?>
                <?php if ($kontak): ?><div style="font-size:8pt;"><?= esc(implode(' | ', $kontak)) ?></div><?php endif; ?>
            </td>
        </tr>
    </table>
    <hr style="border:none; border-top:1.5pt solid #000; margin:0 0 10pt;">

    <p class="jdl" style="font-size:12pt;">BIDANG USAHA</p>
    <p class="jdl"><?= esc(mb_strtoupper($namabpr)) ?></p>
    <p class="jdl">TAHUN <?= esc((string) $tahun) ?></p>

    <?php foreach ($rows as $i => $r): ?>
        <div class="rec">
            <div class="rec-head"><?= $i + 1 ?>. <?= $cell($r['namaproduk']) ?> <small>— <?= esc($kategori[$r['kategoriusaha']] ?? '') ?></small></div>
            <table class="kv">
                <tr><td class="k">Kategori Kegiatan Usaha</td><td><?= esc($r['kategoriusaha'] . ' - ' . ($kategori[$r['kategoriusaha']] ?? '')) ?></td></tr>
                <tr><td class="k">Jenis Produk</td><td><?= esc($r['jenisproduk'] . ' - ' . ($jenis[$r['jenisproduk']] ?? '')) ?></td></tr>
                <tr><td class="k">Nama Produk</td><td><?= $cell($r['namaproduk']) ?></td></tr>
                <tr><td class="k">Uraian</td><td><?= $cell($r['uraian']) ?></td></tr>
            </table>
        </div>
    <?php endforeach; ?>

    <?php if (trim((string) $keterangan) !== ''): ?>
        <p style="margin-top:10pt;"><b>Keterangan:</b><br><?= $cell($keterangan) ?></p>
    <?php endif; ?>

</body>

</html>
