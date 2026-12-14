<?php
/**
 * PDF Laporan Penilaian Maturitas Keamanan Siber (App\Libraries\MaturitasSiberPdf).
 * Variabel: $d (MaturitasSiber::data), $rows, $st (MaturitasSiber::status), $bpr, $tahun, $logo (data URI|null), $ttd (MaturitasSiber::ttd)
 * Halaman 1 = cover; header BPR & footer halaman 2 dst. digambar oleh MaturitasSiberPdf.
 */
use App\Libraries\MaturitasSiber as MS;

$pr = $d['peringkat'];
$nama = (string) ($bpr['namabpr'] ?? '');
$num = static fn(?float $v): string => $v === null ? '-' : number_format($v, 2, ',', '.');
$tgl = static function (string $at): string {
    $t = strtotime($at);
    if (!$t || $t < 0) {
        return '-';
    }
    $bln = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('j', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t);
};
$col = [1 => '#059669', 2 => '#0284c7', 3 => '#d97706', 4 => '#dc2626', 5 => '#7f1d1d'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= esc(MS::JUDUL . ' ' . $tahun) ?></title>
    <style>
        @page { margin: 3.3cm 1.8cm 2cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9pt; color: #1e293b; line-height: 1.4; }
        h1 { font-size: 13pt; text-align: center; margin: 0 0 3pt; color: #141863; }
        h2 { font-size: 10.5pt; margin: 14pt 0 6pt; color: #141863; border-bottom: 1pt solid #c7d2fe; padding-bottom: 3pt; }
        .sub { text-align: center; font-size: 9.5pt; margin: 0 0 12pt; color: #334155; }
        table { border-collapse: collapse; width: 100%; }
        table.info td { padding: 2pt 4pt; font-size: 9pt; }
        table.info td.k { width: 26%; color: #475569; }
        table.t th, table.t td { border: 0.6pt solid #94a3b8; padding: 4pt 5pt; vertical-align: top; }
        table.t th { background: #e0e7ff; color: #141863; font-size: 8pt; text-transform: uppercase; }
        table.t td.c, table.t th.c { text-align: center; }
        table.t tr.tot td { background: #f1f5f9; font-weight: bold; }
        table.kk td { font-size: 8pt; }
        table.kk thead { display: table-header-group; }
        table.kk tr { page-break-inside: avoid; }
        .sd { font-size: 6.8pt; font-weight: bold; color: #4f46e5; text-transform: uppercase; }
        .kr { font-size: 7.4pt; color: #475569; margin-top: 2pt; font-style: italic; }
        .badge { display: inline-block; width: 15pt; padding: 2pt 0; text-align: center; color: #fff; font-weight: bold; border-radius: 3pt; }
        .res { border: 1.2pt solid #141863; border-radius: 4pt; padding: 8pt 10pt; margin-top: 10pt; }
        .res td { vertical-align: middle; }
        .note { font-size: 7.5pt; color: #64748b; margin-top: 6pt; }
        .dom { background: #141863; color: #fff; padding: 4pt 7pt; font-weight: bold; font-size: 9pt; margin: 12pt 0 0; }
        .pb { page-break-before: always; }
        /* Cover */
        .cv { text-align: center; padding-top: 0; }
        .cv .band { background: #141863; color: #fff; padding: 22pt 16pt; margin: 34pt 0 26pt; }
        .cv .k { font-size: 10pt; letter-spacing: 2pt; color: #c7d2fe; }
        .cv .t { font-size: 21pt; font-weight: bold; line-height: 1.25; margin: 8pt 0 0; }
        .cv .n { font-size: 14pt; font-weight: bold; color: #141863; margin: 0 0 4pt; }
        .cv .y { font-size: 12pt; color: #334155; }
        .cv .line { width: 60pt; height: 3pt; background: #1f2aa8; margin: 16pt auto; }
    </style>
</head>
<body>

<!-- Cover -->
<div class="cv">
    <div style="height:40pt;"></div>
    <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height:30mm; max-width:60mm;"><?php endif; ?>
    <div class="band">
        <div class="k">LAPORAN</div>
        <div class="t">PENILAIAN MATURITAS<br>KEAMANAN SIBER</div>
    </div>
    <div class="n"><?= esc(mb_strtoupper($nama)) ?></div>
    <?php if (!empty($bpr['sandibpr'])): ?><div class="y">Sandi BPR <?= esc($bpr['sandibpr']) ?></div><?php endif; ?>
    <div class="line"></div>
    <div class="y">TAHUN <?= esc($tahun) ?></div>
</div>

<!-- Header BPR halaman 2 dst. digambar di MaturitasSiberPdf (page_script) -->
<!-- Ringkasan -->
<div class="pb">
    <h1>RINGKASAN PENILAIAN TINGKAT MATURITAS KEAMANAN SIBER</h1>
    <p class="sub"><?= esc(mb_strtoupper($nama)) ?> · TAHUN <?= esc($tahun) ?></p>

    <table class="info">
        <tr><td class="k">Periode Penilaian</td><td>: Tahun <?= esc($tahun) ?></td></tr>
        <tr><td class="k">Nama BPR</td><td>: <?= esc($nama) ?></td></tr>
        <?php if (!empty($bpr['sandibpr'])): ?><tr><td class="k">Sandi BPR</td><td>: <?= esc($bpr['sandibpr']) ?></td></tr><?php endif; ?>
        <?php if (!empty($bpr['jenis'])): ?><tr><td class="k">Jenis BPR</td><td>: <?= esc($bpr['jenis']) ?></td></tr><?php endif; ?>
    </table>

    <h2>Nilai Komposit per Domain</h2>
    <table class="t">
        <thead><tr><th class="c" style="width:7%;">No</th><th>Domain</th><th class="c" style="width:12%;">Bobot</th><th class="c" style="width:13%;">Jumlah Parameter</th><th class="c" style="width:13%;">Rata-rata</th><th class="c" style="width:14%;">Peringkat Domain</th><th class="c" style="width:14%;">Nilai Komposit</th></tr></thead>
        <tbody>
        <?php foreach ($st['domains'] as $x): ?>
            <tr>
                <td class="c"><?= $x['no'] ?></td>
                <td><?= esc($x['name']) ?></td>
                <td class="c"><?= rtrim(rtrim(number_format($x['bobot'] * 100, 2, ',', ''), '0'), ',') ?>%</td>
                <td class="c"><?= $x['total'] ?></td>
                <td class="c"><?= $num($x['avg']) ?></td>
                <td class="c"><span class="badge" style="background:<?= $col[$x['peringkat']] ?? '#64748b' ?>;"><?= $x['peringkat'] ?></span></td>
                <td class="c"><?= $num($x['nilai']) ?></td>
            </tr>
        <?php endforeach; ?>
            <tr class="tot"><td colspan="6" style="text-align:right;">Nilai Komposit</td><td class="c"><?= $num($st['komposit']) ?></td></tr>
            <tr class="tot"><td colspan="6" style="text-align:right;">Peringkat Komposit</td><td class="c"><span class="badge" style="background:<?= $col[$st['peringkat']] ?? '#64748b' ?>;"><?= $st['peringkat'] ?></span></td></tr>
        </tbody>
    </table>

    <div class="res">
        <table><tr>
            <td style="width:16%; text-align:center;"><span class="badge" style="width:30pt; padding:6pt 0; font-size:16pt; background:<?= $col[$st['peringkat']] ?? '#64748b' ?>;"><?= $st['peringkat'] ?></span></td>
            <td>
                <div style="font-size:7.5pt; color:#64748b; text-transform:uppercase; letter-spacing:.5pt;">Tingkat Maturitas Keamanan Siber</div>
                <div style="font-size:13pt; font-weight:bold; color:<?= $col[$st['peringkat']] ?? '#141863' ?>;"><?= esc($pr[$st['peringkat']] ?? '-') ?></div>
                <div>Nilai komposit <?= $num($st['komposit']) ?> dari <?= count($d['params']) ?> parameter penilaian</div>
            </td>
        </tr></table>
    </div>
    <p class="note">Peringkat domain = rata-rata nilai parameter domain (dibulatkan). Nilai komposit = jumlah (bobot domain x peringkat domain).
        Peringkat: <?= esc(implode(' · ', array_map(static fn($n, $l) => "$n $l", array_keys($pr), $pr))) ?>.</p>
</div>

<!-- Kertas kerja -->
<div class="pb">
    <h1>KERTAS KERJA PENILAIAN MATURITAS KEAMANAN SIBER</h1>
    <p class="sub"><?= esc(mb_strtoupper($nama)) ?> · TAHUN <?= esc($tahun) ?></p>
    <?php foreach ($d['domains'] as $dm): $x = $st['domains'][$dm['no']]; ?>
        <div class="dom">Domain <?= $dm['no'] ?> · <?= esc($dm['name']) ?> — Bobot <?= rtrim(rtrim(number_format($dm['bobot'] * 100, 2, ',', ''), '0'), ',') ?>% · Peringkat Domain <?= $x['peringkat'] ?> (<?= esc($pr[$x['peringkat']] ?? '-') ?>)</div>
        <table class="t kk">
            <thead><tr><th class="c" style="width:6%;">No</th><th style="width:46%;">Parameter Penilaian</th><th class="c" style="width:11%;">Peringkat</th><th style="width:37%;">Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($dm['params'] as $pn): $p = $d['params'][$pn]; $r = $rows[$pn] ?? []; $v = MS::nv($r); ?>
                <tr>
                    <td class="c"><?= $p['label'] ?></td>
                    <td>
                        <?php if ($p['sub'] !== ''): ?><div class="sd"><?= esc($p['sub']) ?></div><?php endif; ?>
                        <?= esc($p['text']) ?>
                        <?php if ($v): ?><div class="kr"><?= $v ?> · <?= esc($pr[$v]) ?>: <?= esc($p['kriteria'][$v]) ?></div><?php endif; ?>
                    </td>
                    <td class="c"><span class="badge" style="background:<?= $col[$v] ?? '#64748b' ?>;"><?= $v ?: '-' ?></span><div style="font-size:6.8pt; margin-top:2pt;"><?= esc($pr[$v] ?? '') ?></div></td>
                    <td><?= nl2br(esc((string) ($r['keterangan'] ?? ''))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
</div>

<!-- Lembar Persetujuan & Penandatanganan -->
<?php
$tglTtd = $ttd['tanggal'] !== '' ? $tgl($ttd['tanggal']) : '';
$signers = $ttd['signers'];
?>
<div class="pb">
    <h1 style="font-size:12pt;">LEMBAR PERSETUJUAN &amp; PENANDATANGANAN</h1>
    <h1 style="font-size:12pt;">LAPORAN PENILAIAN MATURITAS KEAMANAN SIBER</h1>
    <p class="sub" style="margin-bottom:2pt; font-weight:bold; color:#1e293b;"><?= esc(mb_strtoupper($nama)) ?></p>
    <p class="sub" style="font-weight:bold; color:#1e293b; margin-bottom:16pt;">TAHUN <?= esc($tahun) ?></p>
    <p style="text-align:justify;">Laporan Penilaian Maturitas Keamanan Siber <?= esc($nama) ?> Tahun <?= esc($tahun) ?> dengan nilai komposit
        <?= $num($st['komposit']) ?> dan peringkat komposit <?= $st['peringkat'] ?> (<?= esc($pr[$st['peringkat']] ?? '-') ?>) ini telah disetujui dan ditandatangani oleh:</p>
    <p style="text-align:center; margin:16pt 0 6pt;"><?= esc(($ttd['tempat'] !== '' ? $ttd['tempat'] : '..................') . ', ' . ($tglTtd !== '' ? $tglTtd : '..............................')) ?></p>
    <?php foreach (array_chunk($signers, 2) as $pair): // satu tabel per baris agar penandatangan tunggal tetap di tengah ?>
        <table style="width:100%; border-collapse:collapse; page-break-inside:avoid;">
            <tr>
                <?php if (count($pair) === 1): ?><td style="width:25%;"></td><?php endif; ?>
                <?php foreach ($pair as [$n, $j]): ?>
                    <td style="width:50%; text-align:center; vertical-align:bottom; padding:6pt 6pt 14pt;">
                        <div style="height:58pt;"></div>
                        <div style="font-weight:bold; text-decoration:underline;"><?= esc($n) ?></div>
                        <div><?= esc($j) ?></div>
                    </td>
                <?php endforeach; ?>
                <?php if (count($pair) === 1): ?><td style="width:25%;"></td><?php endif; ?>
            </tr>
        </table>
    <?php endforeach; ?>
</div>

</body>
</html>
