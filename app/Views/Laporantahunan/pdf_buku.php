<?php
/**
 * PDF bagian Laporan Tahunan yang belum punya export sendiri (dipakai App\Libraries\BukuTahunan, Dompdf).
 * Variabel: $kind, $d (data bagian), $sec (M_showtahunan::SECTIONS item), $bpr, $logo, $tahun, $landscape
 */
use App\Models\M_kualitasaset as KA;
use App\Models\M_ikhtisarkeuangan as IK;
use App\Models\M_komposisisdm as SDM;
use App\Models\M_perubahanekuitas as PE;
use App\Models\M_keuangantahunan as K;

$namabpr = (string) ($bpr['namabpr'] ?? '');
$rp = static function ($v): string {
    if ($v === null || $v === '') {
        return '-';
    }
    $v = (string) $v;
    return (str_starts_with($v, '-') ? '-' : '') . number_format(abs((float) $v), 0, ',', '.');
};
$pct = static fn($v): string => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%';
$num = static fn($v): string => $v === null || $v === '' ? '-' : number_format((float) $v, 0, ',', '.');
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = static function ($v) use ($bulan): string {
    $v = (string) $v;
    if ($v === '' || str_starts_with($v, '0000') || !($t = strtotime($v))) {
        return '-';
    }
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
};
$para = static function ($s): string {
    $s = trim((string) $s);
    return $s === '' ? '-' : nl2br(esc($s));
};
$val = static function (array $row, string $k, string $type) use ($rp, $pct, $num, $tgl): string {
    $v = $row[$k] ?? null;
    return match ($type) {
        'date' => $tgl($v),
        'rupiah' => $v === null || $v === '' ? '-' : 'Rp ' . $rp($v),
        'percent' => $pct($v),
        'count' => $num($v),
        default => trim((string) $v) === '' ? '-' : esc((string) $v),
    };
};
$penjelasan = static function ($s, string $title = 'Penjelasan Lebih Lanjut / Informasi Lainnya') use ($para): string {
    if (trim((string) $s) === '') {
        return '';
    }
    return '<p class="sec">' . esc($title) . '</p><div class="box">' . $para($s) . '</div>';
};
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title><?= esc($sec['name'] . ' - ' . $namabpr . ' - Tahun ' . $tahun) ?></title>
    <style>
        @page { margin: 2cm 1.8cm 1.8cm; }
        body { margin: 0; font-family: Helvetica, sans-serif; font-size: 9.5pt; line-height: 1.4; color: #000; }
        .header-bpr { margin-top: -1.1cm; margin-bottom: 8pt; width: 100%; border-collapse: collapse; }
        p { margin: 0 0 5pt; }
        .jdl { text-align: center; font-weight: bold; margin: 0; }
        .kode { text-align: center; font-size: 8pt; color: #555; margin: 2pt 0 10pt; }
        .sec { font-weight: bold; font-size: 10pt; margin: 12pt 0 4pt; padding-bottom: 2pt; border-bottom: 1pt solid #333; page-break-after: avoid; }
        .box { border: .75pt solid #999; padding: 6pt 9pt; margin: 0 0 8pt; background: #fafafa; text-align: justify; }
        table.t { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
        table.t th, table.t td { border: .5pt solid #888; padding: 3pt 4pt; vertical-align: top; }
        table.t th { background: #e8edf3; font-size: 8pt; text-align: center; }
        table.t td.r { text-align: right; white-space: nowrap; }
        table.t th.r { text-align: right; }
        table.fx { table-layout: fixed; }
        table.t td.c { text-align: center; }
        table.t tr.sub td { font-weight: bold; background: #f3f5f8; }
        table.t tr.total td { font-weight: bold; background: #e8edf3; }
        table.t tr.head td { font-weight: bold; background: #dfe6ee; }
        table.kv { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
        table.kv td { border: .5pt solid #aaa; padding: 3.5pt 6pt; vertical-align: top; }
        table.kv td.k { width: 36%; background: #f3f5f8; font-weight: bold; font-size: 8.5pt; }
        .person { border: .75pt solid #999; margin-bottom: 9pt; page-break-inside: avoid; }
        .person-head { background: #e8edf3; padding: 4pt 7pt; font-weight: bold; }
        .person-head small { font-weight: normal; color: #333; }
        .person table.kv { margin: 0; }
        .person table.kv td { border: none; border-top: .5pt solid #ccc; }
        .muted { color: #666; }
        .small { font-size: 7.5pt; }
        .struktur { text-align: center; margin: 4pt 0 10pt; }
        .struktur img { max-width: 100%; max-height: 17cm; }
        .html-body p { margin: 0 0 5pt; text-align: justify; }
        .html-body ul, .html-body ol { margin: 0 0 5pt 14pt; padding: 0; }
        .pengantar { font-size: 10.5pt; line-height: 1.5; }
        .pengantar p { margin: 0 0 7pt; text-align: justify; }
        <?php if (!empty($standalone)): ?>
            @page { margin: 3.3cm 1.8cm 2cm; }
            .hdr-fixed { position: fixed; top: -2.6cm; left: 0; right: 0; }
            .hdr-fixed .header-bpr { margin: 0 0 4pt; }
            .hdr-fixed hr { margin: 0 !important; }
        <?php endif; ?>
        <?php if ($landscape): ?>
            body { font-size: 8pt; }
            table.t th { font-size: 7pt; }
            table.t th, table.t td { padding: 2.5pt 3pt; }
        <?php endif; ?>
    </style>
</head>

<body>
    <?php if (!empty($standalone)): ?><div class="hdr-fixed"><?php endif; ?>
    <table class="header-bpr">
        <tr>
            <td style="width:22%; vertical-align:middle;">
                <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height:17mm; max-width:90%;"><?php endif; ?>
            </td>
            <td style="width:78%; text-align:right; vertical-align:middle;">
                <div style="font-size:9.5pt; font-weight:bold;"><?= esc(mb_strtoupper($namabpr)) ?></div>
                <?php if (!empty($bpr['alamat'])): ?><div style="font-size:8pt;"><?= esc($bpr['alamat']) ?></div><?php endif; ?>
                <?php $kontak = array_filter([
                    !empty($bpr['webbpr']) ? 'Web: ' . $bpr['webbpr'] : null,
                    !empty($bpr['email']) ? 'Email: ' . $bpr['email'] : null,
                    !empty($bpr['nomor']) ? $bpr['nomor'] : null,
                ]); ?>
                <?php if ($kontak): ?><div style="font-size:8pt;"><?= esc(implode(' | ', $kontak)) ?></div><?php endif; ?>
            </td>
        </tr>
    </table>
    <hr style="border:none; border-top:1.5pt solid #000; margin:0 0 10pt;">
    <?php if (!empty($standalone)): ?></div><?php endif; ?>

    <?php if ($kind === 'pengantar'): ?>
        <p class="jdl" style="font-size:14pt; margin:6pt 0 16pt; letter-spacing:1pt;">KATA PENGANTAR</p>
    <?php else: ?>
        <p class="jdl" style="font-size:12pt;"><?= esc(mb_strtoupper($sec['name'])) ?></p>
        <p class="jdl"><?= esc(mb_strtoupper($namabpr)) ?></p>
        <p class="jdl">TAHUN <?= esc((string) $tahun) ?></p>
        <?php if (empty($standalone)): ?><p class="kode">Form <?= esc($sec['code']) ?></p><?php else: ?><div style="height:10pt;"></div><?php endif; ?>
    <?php endif; ?>

    <?php switch ($kind):
        case 'pengantar': ?>
            <div class="html-body pengantar"><?= $d['html'] ?></div>
            <?php break;

        case 'people':
        case 'cards':
            // cards = daftar non-orang (mis. Jaringan Kantor): label kepala dari kolom jenis, tanpa foto, + total & catatan
            $tag = $kind === 'cards' ? 'jeniskantor' : 'jabatan'; ?>
            <?php foreach ($d['rows'] as $i => $r): ?>
                <div class="person">
                    <div class="person-head"><?= ($i + 1) ?>. <?= esc((string) ($r['nama'] ?? '-')) ?>
                        <?php if (trim((string) ($r[$tag] ?? '')) !== ''): ?><small> — <?= esc($r[$tag]) ?></small><?php endif; ?></div>
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <?php if ($d['m']::HAS_FOTO): ?>
                                <td style="width:24mm; vertical-align:top; padding:5pt;">
                                    <?php if ($r['_foto']): ?><img src="<?= $r['_foto'] ?>" style="width:22mm; max-height:30mm;"><?php else: ?><div class="muted small" style="width:22mm; height:28mm; border:.5pt dashed #aaa; text-align:center; padding-top:11mm;">Tanpa foto</div><?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td style="vertical-align:top; padding:0;">
                                <table class="kv">
                                    <?php foreach ($d['cfg']['fields'] as $f): if (in_array($f, ['nama', $tag], true) || !isset($d['labels'][$f])) continue; ?>
                                        <tr><td class="k"><?= esc($d['labels'][$f][0]) ?></td><td><?= $val($r, $f, $d['labels'][$f][1]) ?></td></tr>
                                    <?php endforeach; ?>
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if ($kind === 'cards'): ?>
                <?php if ($sum = $d['cfg']['totalSum']): ?>
                    <table class="kv" style="border:.75pt solid #999; margin-top:10pt;"><tr><td class="k">Jumlah <?= esc($sum[1]) ?></td><td><b><?= $num(array_sum(array_map(static fn($r) => (float) ($r[$sum[0]] ?? 0), $d['rows']))) ?></b> (<?= count($d['rows']) ?> kantor)</td></tr></table>
                <?php endif; ?>
                <?php if (($d['noteText'] ?? '') !== ''): ?><?= $penjelasan($d['noteText'], $d['cfg']['note']) ?><?php endif; ?>
            <?php endif; ?>
            <?php break;

        case 'list':
            $fields = array_values(array_filter($d['cfg']['fields'], static fn($f) => isset($d['labels'][$f]))); ?>
            <table class="t">
                <thead>
                    <tr><th style="width:18pt;">No</th><?php foreach ($fields as $f): ?><th><?= esc($d['labels'][$f][0]) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($d['rows'] as $i => $r): ?>
                        <tr>
                            <td class="c"><?= $i + 1 ?></td>
                            <?php foreach ($fields as $f): $t = $d['labels'][$f][1]; ?>
                                <td class="<?= in_array($t, ['rupiah', 'percent', 'count'], true) ? 'r' : '' ?>"><?= $val($r, $f, $t) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php $tot = $d['cfg']['totalPct'] ?: ($d['cfg']['totalSum'][0] ?? '');
                    if ($tot !== ''): $sum = array_sum(array_map(static fn($r) => (float) ($r[$tot] ?? 0), $d['rows'])); ?>
                        <tr class="total">
                            <?php foreach (array_merge(['#'], $fields) as $f): ?>
                                <?php if ($f === '#'): ?><td></td>
                                <?php elseif ($f === $tot): ?><td class="r"><?= $d['cfg']['totalPct'] ? $pct($sum) : $num($sum) ?></td>
                                <?php elseif ($f === ($d['cfg']['totalPct'] ? 'nominal' : '')): ?><td class="r">Rp <?= $rp(array_sum(array_map(static fn($r) => (float) ($r['nominal'] ?? 0), $d['rows']))) ?></td>
                                <?php elseif ($f === $fields[0]): ?><td>Jumlah</td>
                                <?php else: ?><td></td><?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php if (($d['noteText'] ?? '') !== ''): ?><?= $penjelasan($d['noteText'], $d['cfg']['note']) ?><?php endif; ?>
            <?php break;

        case 'riwayat':
            $r = $d['row'];
            $opini = \App\Models\M_riwayatbpr::OPINI[(string) ($r['opinipublik'] ?? '')] ?? null; ?>
            <table class="kv">
                <?php foreach ([
                    ['Nomor Akta Pendirian', esc((string) ($r['nomorakta'] ?? '')) ?: '-'], ['Tanggal Akta Pendirian', $tgl($r['tglakta'] ?? '')],
                    ['Nomor Anggaran Dasar', esc((string) ($r['noanggaran'] ?? '')) ?: '-'], ['Tanggal Anggaran Dasar', $tgl($r['tglanggaran'] ?? '')],
                    ['Nomor Pengesahan', esc((string) ($r['nopengesahan'] ?? '')) ?: '-'], ['Tanggal Pengesahan', $tgl($r['tglpengesahan'] ?? '')],
                    ['Tanggal Mulai Operasi', $tgl($r['tgloperasi'] ?? '')],
                    ['Bidang Usaha', $para($r['bidangusaha'] ?? '')], ['Tempat Kedudukan', $para($r['tempatkedudukan'] ?? '')],
                    ['Opini Akuntan Publik', $opini ? esc($opini) : '-'], ['Nama Akuntan Publik', $para($r['namaakuntan'] ?? '')],
                ] as [$k, $v]): ?>
                    <tr><td class="k"><?= $k ?></td><td><?= $v ?></td></tr>
                <?php endforeach; ?>
            </table>
            <?= $penjelasan($r['keterangan'] ?? '', 'Keterangan') ?>
            <?php break;

        case 'npl':
            $r = $d['row']; ?>
            <table class="t" style="width:60%;">
                <thead><tr><th>Rasio</th><th class="r">Nilai</th></tr></thead>
                <tbody>
                    <tr><td>NPL Gross</td><td class="r"><?= $pct($r['nplgross'] ?? null) ?></td></tr>
                    <tr><td>NPL Netto</td><td class="r"><?= $pct($r['nplnetto'] ?? null) ?></td></tr>
                </tbody>
            </table>
            <p class="sec">Uraian</p>
            <div class="box"><?= $para($r['uraian'] ?? '') ?></div>
            <?= $penjelasan($r['keterangan'] ?? '', 'Keterangan') ?>
            <?php break;

        case 'ikhtisar':
            $r = $d['row']; ?>
            <table class="t">
                <thead><tr><th style="width:18pt;">No</th><th>Keterangan</th><th class="r" style="width:38%;">Jumlah (Rp)</th></tr></thead>
                <tbody>
                    <?php $i = 0; foreach (IK::ITEMS as $s => [$label]): ?>
                        <tr class="<?= str_starts_with($s, '3104') ? 'sub' : '' ?>"><td class="c"><?= ++$i ?></td><td><?= esc($label) ?></td><td class="r"><?= $rp($r['n' . $s] ?? null) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?= $penjelasan($r['penjelasan'] ?? '') ?>
            <?php break;

        case 'kualitas':
            $r = $d['row'];
            $cols = array_keys(KA::COLS);
            $cell = static fn(string $row, string $c) => (float) ($r["{$row}_{$c}"] ?? 0);
            $line = static function (string $label, array $vals, string $cls = '', bool $indent = false) use ($rp): string {
                $h = '<tr class="' . $cls . '"><td' . ($indent ? ' style="padding-left:14pt;"' : '') . '>' . esc($label) . '</td>';
                foreach ($vals as $v) {
                    $h .= '<td class="r">' . $rp($v) . '</td>';
                }
                return $h . '<td class="r">' . $rp(array_sum($vals)) . '</td></tr>';
            };
            $sumRows = static function (array $rows) use ($cols, $cell): array {
                $o = [];
                foreach ($cols as $c) {
                    $o[] = array_sum(array_map(static fn($x) => $cell($x, $c), $rows));
                }
                return $o;
            }; ?>
            <p class="sec">Kualitas Aset Produktif (Rp)</p>
            <table class="t">
                <thead><tr><th>Keterangan</th><?php foreach (KA::COLS as $l): ?><th class="r"><?= esc($l) ?></th><?php endforeach; ?><th class="r">Jumlah</th></tr></thead>
                <tbody>
                    <?php foreach (KA::ROWS as $k => $label): ?>
                        <?php if ($k === 'kbpr'): ?><?= $line('Kredit yang Diberikan', $sumRows(KA::KREDIT), 'sub') ?><?php endif; ?>
                        <?= $line($label, array_map(static fn($c) => $cell($k, $c), $cols), '', in_array($k, KA::KREDIT, true)) ?>
                    <?php endforeach; ?>
                    <?= $line('Jumlah Aset Produktif', $sumRows(array_keys(KA::ROWS)), 'total') ?>
                </tbody>
            </table>
            <p class="sec">Rasio Keuangan</p>
            <table class="t">
                <thead><tr><th style="width:18pt;">No</th><th>Rasio</th><th class="r" style="width:25%;">Nilai</th></tr></thead>
                <tbody>
                    <?php $i = 0; foreach (KA::RATIOS as $s => $label): ?>
                        <tr><td class="c"><?= ++$i ?></td><td><?= esc($label) ?></td><td class="r"><?= $pct($r['r' . $s] ?? null) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?= $penjelasan($r['penjelasan'] ?? '') ?>
            <?php break;

        case 'struktur': ?>
            <?php if ($d['img']): ?><div class="struktur"><img src="<?= $d['img'] ?>"></div><?php endif; ?>
            <?php if (trim(strip_tags($d['html'])) !== ''): ?>
                <p class="sec">Penjelasan</p>
                <div class="html-body"><?= $d['html'] ?></div>
            <?php endif; ?>
            <?php break;

        case 'sdm':
            $r = $d['row']; ?>
            <table class="t" style="width:75%; margin:0 auto 8pt;">
                <thead><tr><th>Keterangan</th><th class="r" style="width:30%;">Jumlah (orang)</th></tr></thead>
                <tbody>
                    <?php foreach (SDM::GROUPS as [$title, , $fields]): $sum = 0; ?>
                        <tr class="head"><td colspan="2"><?= esc($title) ?></td></tr>
                        <?php foreach ($fields as $f => $label): $sum += (int) ($r[$f] ?? 0); ?>
                            <tr><td style="padding-left:12pt;"><?= esc(str_replace('≤ ', 'Sampai dengan ', $label)) ?></td><td class="r"><?= $num($r[$f] ?? null) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="sub"><td style="padding-left:12pt;">Jumlah</td><td class="r"><?= $num($sum) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php break;

        case 'keuangan':
            $r = $d['row'];
            $kol = $d['cfg']['kolom']; ?>
            <table class="t">
                <thead><tr><th>Keterangan</th><th class="r" style="width:24%;"><?= esc($kol) ?> <?= $tahun ?><br>(Rp)</th><th class="r" style="width:24%;"><?= esc($kol) ?> <?= $tahun - 1 ?><br>(Rp)</th></tr></thead>
                <tbody>
                    <?php foreach ($d['sections'] as [$title, , $items]): ?>
                        <tr class="head"><td colspan="3"><?= esc(mb_strtoupper($title)) ?></td></tr>
                        <?php foreach ($items as $s => [$label, $lvl, $type]): ?>
                            <tr class="<?= $type === K::TOTAL ? 'total' : ($type === K::SUB ? 'sub' : '') ?>">
                                <td style="padding-left:<?= 4 + 10 * (int) $lvl ?>pt;"><?= esc($label) ?></td>
                                <td class="r"><?= $rp($r['c' . $s] ?? null) ?></td>
                                <td class="r"><?= $rp($r['p' . $s] ?? null) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?= $penjelasan($r['penjelasan'] ?? '') ?>
            <?php break;

        case 'berkelanjutan':
            $dec = static function (string $v, string $suffix = ''): string {
                if ($v === '') {
                    return '-';
                }
                $n = str_contains($v, '.') ? strlen(substr(strrchr($v, '.'), 1)) : 0;
                return number_format((float) $v, $n, ',', '.') . $suffix;
            };
            $tbl = static function (string $t, bool $sub = false, bool $upper = true) use ($d, $dec, $tahun): string {
                $tb = $d['tables'][$t];
                $o = $tb['o'];
                $cols = $o['satuan'] ? 5 : 4;
                $h = '<p style="font-weight:bold; margin:8pt 0 3pt;' . ($sub ? ' margin-left:10pt; font-size:9pt;' : '') . ' page-break-after:avoid;">'
                    . esc($tb['huruf'] . ' ' . ($sub || !$upper ? $tb['title'] : mb_strtoupper($tb['title']))) . '</p>';
                if ($o['note']) {
                    $h .= '<p class="small muted" style="text-align:right; font-style:italic; margin:0 0 2pt; page-break-after:avoid;">' . esc($o['note']) . '</p>';
                }
                $h .= '<table class="t fx" style="page-break-inside:avoid;"><thead><tr><th style="width:' . ($o['satuan'] ? 40 : 46) . '%;">' . esc($o['label']) . '</th>'
                    . ($o['satuan'] ? '<th style="width:15%;">Satuan</th>' : '');
                foreach ([$tahun, $tahun - 1, $tahun - 2] as $y) {
                    $h .= '<th style="width:' . ($o['satuan'] ? 15 : 18) . '%;">' . $y . '</th>';
                }
                $h .= '</tr></thead><tbody>';
                if (!$tb['rows']) {
                    $h .= '<tr><td colspan="' . $cols . '" class="c muted">Belum diisi</td></tr>';
                }
                foreach ($tb['rows'] as $r) {
                    $h .= '<tr><td>' . esc($r['k']) . '</td>' . ($o['satuan'] ? '<td class="c">' . esc($r['s'] === '' ? '-' : $r['s']) . '</td>' : '');
                    foreach ($r['v'] as $v) {
                        $h .= '<td class="r">' . $dec($v, $o['suffix']) . '</td>';
                    }
                    $h .= '</tr>';
                }
                if ($o['total'] && $tb['rows']) {
                    $h .= '<tr class="total"><td class="c">Jumlah</td>';
                    foreach ($tb['tot'] as $v) {
                        $h .= '<td class="r">' . $dec($v, $o['suffix']) . '</td>';
                    }
                    $h .= '</tr>';
                }
                return $h . '</tbody></table>';
            };
            $t = $d['t'];
            $sub = static fn(string $title) => '<p style="font-weight:bold; margin:8pt 0 3pt; page-break-after:avoid;" data-toc="' . esc($title) . '" data-lv="2">' . esc($title) . '</p>'; ?>
            <p class="sec" data-toc="1. Strategi Berkelanjutan" data-lv="1">1. Strategi Berkelanjutan</p>
            <div class="box"><?= $para($t['strategi']) ?></div>

            <p class="sec" data-toc="2. Ikhtisar Kinerja Keberlanjutan" data-lv="1">2. Ikhtisar Kinerja Keberlanjutan</p>
            <?= $tbl('ekonomi') ?>
            <?= $tbl('sosial') ?>
            <?= $tbl('lingkungan') ?>
            <?php if (trim($t['lingkungan_ket']) !== ''): ?><div class="box"><?= $para($t['lingkungan_ket']) ?></div><?php endif; ?>

            <p class="sec" data-toc="3. Profil Perusahaan" data-lv="1">3. Profil Perusahaan</p>
            <?= $sub('A. VISI, MISI DAN NILAI BUDAYA BERKELANJUTAN ' . mb_strtoupper($namabpr)) ?>
            <table class="kv">
                <tr><td class="k">Visi</td><td><?= $para($t['visi']) ?></td></tr>
                <tr><td class="k">Misi</td><td><?= $para($t['misi']) ?></td></tr>
                <tr><td class="k">Nilai Budaya Berkelanjutan</td><td><?= $para($t['nilai_budaya']) ?></td></tr>
            </table>
            <?= $sub('B. INFORMASI PERUSAHAAN') ?>
            <table class="kv">
                <?php foreach (['Nama Perusahaan' => 'namabpr', 'Alamat' => 'alamat', 'Telepon' => 'nomor', 'Email' => 'email', 'Website' => 'webbpr'] as $l => $k): ?>
                    <tr><td class="k"><?= $l ?></td><td><?= trim((string) ($bpr[$k] ?? '')) === '' ? '-' : esc($bpr[$k]) ?></td></tr>
                <?php endforeach; ?>
                <tr><td class="k">Jaringan Kantor</td><td>
                    <?php foreach (\App\Models\M_infobprkantor::JENIS as $j => [$lbl, $flag]): $nk = count($d['kantor'][$j] ?? []); ?>
                        <?= $lbl ?>: <?= $nk ? $nk . ' kantor' : (!empty($bpr[$flag]) ? 'Tidak ada' : '-') ?><br>
                    <?php endforeach; ?>
                </td></tr>
            </table>
            <?php foreach (\App\Models\M_infobprkantor::JENIS as $j => [$lbl]): if (empty($d['kantor'][$j])) { continue; } ?>
                <table class="t fx" style="page-break-inside:auto;">
                    <thead><tr><th style="width:6%;">No</th><th style="width:28%;"><?= $lbl ?></th><th style="width:44%;">Alamat</th><th style="width:22%;">Telepon</th></tr></thead>
                    <tbody>
                        <?php foreach ($d['kantor'][$j] as $i => $k): ?>
                            <tr><td class="c"><?= $i + 1 ?></td><td><?= esc((string) ($k['nama'] ?: '-')) ?></td><td><?= esc($k['alamat']) ?></td><td><?= esc($k['telepon']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
            <?= $sub('C. SKALA USAHA') ?>
            <?= $tbl('skala', false, false) ?>
            <p style="font-weight:bold; margin:8pt 0 3pt; page-break-after:avoid;">2) Jumlah Karyawan</p>
            <?php if (trim($t['karyawan_ket']) !== ''): ?><p style="text-align:justify; margin:0 0 4pt;"><?= $para($t['karyawan_ket']) ?></p><?php endif; ?>
            <?= $tbl('kar_gender', true) ?>
            <?= $tbl('kar_pendidikan', true) ?>
            <?= $tbl('kar_status', true) ?>

            <?php // C.3 Persentase Kepemilikan Saham
            $sh = $d['saham'];
            $shSum = array_sum(array_map(static fn($r) => (float) ($r['v'] === '' ? 0 : $r['v']), $sh)); ?>
            <p style="font-weight:bold; margin:8pt 0 3pt; page-break-after:avoid;">3) Persentase Kepemilikan Saham</p>
            <p class="small muted" style="text-align:right; font-style:italic; margin:0 0 2pt;">(dalam ribuan rp)</p>
            <table class="t fx" style="page-break-inside:avoid;">
                <thead><tr><th style="width:7%;">No</th><th style="width:51%;">Pemegang Saham</th><th style="width:24%;">Kepemilikan</th><th style="width:18%;">%</th></tr></thead>
                <tbody>
                    <?php if (!$sh): ?><tr><td colspan="4" class="c muted">Belum diisi</td></tr><?php endif; ?>
                    <?php foreach ($sh as $i => $r): ?>
                        <tr><td class="c"><?= $i + 1 ?></td><td><?= esc($r['n']) ?></td><td class="r"><?= $dec($r['v']) ?></td>
                            <td class="r"><?= $r['v'] !== '' && $shSum > 0 ? number_format((float) $r['v'] / $shSum * 100, 2, ',', '.') . '%' : '-' ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ($sh): ?>
                        <tr class="total"><td colspan="2" class="c">JUMLAH</td><td class="r"><?= $shSum > 0 ? number_format($shSum, 0, ',', '.') : '-' ?></td><td class="r"><?= $shSum > 0 ? '100,00%' : '-' ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php // D. Produk dan Layanan (pohon bertingkat)
            $pdTree = static function (array $nodes, int $depth) use (&$pdTree, $para): string {
                $h = '';
                foreach ($nodes as $i => $n) {
                    $h .= '<table style="width:100%; border-collapse:collapse; margin:' . ($depth === 1 ? '5pt' : '2pt') . ' 0 0 ' . ($depth === 1 ? 0 : 16) . 'pt;"><tr>'
                        . '<td style="width:' . ($depth === 1 ? 16 : 20) . 'pt; vertical-align:top; padding:0;">' . \App\Models\M_laporanberkelanjutan::produkNo($depth, $i) . '</td>'
                        . '<td style="vertical-align:top; padding:0;">' . ($depth === 1 ? '<b>' . esc($n['t']) . '</b>' : esc($n['t']))
                        . (trim($n['d']) !== '' ? '<div style="text-align:justify; margin:1pt 0 2pt;">' . $para($n['d']) . '</div>' : '')
                        . $pdTree($n['c'], $depth + 1) . '</td></tr></table>';
                }
                return $h;
            };
            $prod = array_values(array_filter($d['produk'], static fn($n) => $n['t'] !== '' || $n['c'])); ?>
            <?= $sub('D. PRODUK DAN LAYANAN KEGIATAN USAHA') ?>
            <?= $prod ? '<div style="margin-left:4pt;">' . $pdTree($prod, 1) . '</div>' : '<p class="muted">-</p>' ?>

            <?= $sub('E. KEANGGOTAAN PADA ASOSIASI') ?>
            <div class="box"><?= $para($t['asosiasi']) ?></div>
            <?= $sub('F. PERUBAHAN PERUSAHAAN YANG BERSIFAT SIGNIFIKAN') ?>
            <div class="box"><?= $para($t['perubahan']) ?></div>

            <?php $tgt = array_values(array_filter($d['target'], static fn($n) => $n['t'] !== '' || $n['c'])); ?>
            <p class="sec" data-toc="4. Penjelasan Direksi" data-lv="1">4. Penjelasan Direksi</p>
            <?= $sub('A. KEBIJAKAN MERESPON TANTANGAN') ?>
            <div class="box"><?= $para($t['kebijakan']) ?></div>
            <?= $sub('B. PENERAPAN KEUANGAN BERKELANJUTAN') ?>
            <div class="box"><?= $para($t['penerapan']) ?></div>
            <?= $sub('C. STRATEGI PENCAPAIAN TARGET') ?>
            <?= $tgt ? '<div style="margin-left:4pt;">' . $pdTree($tgt, 1) . '</div>' : '<p class="muted">-</p>' ?>

            <?php $tk = $d['tk']; $LBK = \App\Models\M_laporanberkelanjutan::class; ?>
            <p class="sec" data-toc="5. Tata Kelola Keberlanjutan" data-lv="1">5. Tata Kelola Keberlanjutan</p>
            <?php if ($tk['default']): ?>
                <p class="muted">-</p>
            <?php else: ?>
                <?php if (trim($tk['tk_pengantar']) !== ''): ?><p style="text-align:justify;"><?= $para($tk['tk_pengantar']) ?></p><?php endif; ?>
                <table style="border-collapse:collapse; margin:4pt 0 8pt 18pt;">
                    <tr><td style="width:55pt; padding:1.5pt 0; vertical-align:top;">Ketua</td><td style="width:10pt; vertical-align:top;">:</td>
                        <td colspan="2" style="padding:1.5pt 0;"><?= $tk['tk_ketua'] === '' ? '-' : esc($tk['tk_ketua']) ?></td></tr>
                    <?php if (!$tk['tk_anggota']): ?>
                        <tr><td style="padding:1.5pt 0;">Anggota</td><td>:</td><td colspan="2">-</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tk['tk_anggota'] as $i => $a): ?>
                        <tr><td style="padding:1.5pt 0; vertical-align:top;"><?= $i === 0 ? 'Anggota' : '' ?></td><td style="vertical-align:top;"><?= $i === 0 ? ':' : '' ?></td>
                            <td style="width:16pt; padding:1.5pt 0; vertical-align:top;"><?= $LBK::listNo('num', $i) ?></td><td style="padding:1.5pt 0;"><?= esc($a) ?></td></tr>
                    <?php endforeach; ?>
                </table>
                <?php if ($tk['tk_tugas']): ?>
                    <p style="margin:6pt 0 3pt;">Tugas yang bertanggung jawab pada Aksi Keuangan Berkelanjutan, yaitu:</p>
                    <table style="border-collapse:collapse; width:100%;">
                        <?php foreach ($tk['tk_tugas'] as $i => $x): ?>
                            <tr><td style="width:16pt; padding:1.5pt 0; vertical-align:top;"><?= $LBK::listNo('alpha', $i) ?></td><td style="padding:1.5pt 0; text-align:justify;"><?= esc($x) ?></td></tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            <?php endif; ?>

            <?php // 6. Kinerja Keberlanjutan
            $kb = array_values(array_filter($d['kb'], static fn($g) => $g['r']));
            $ks = array_values(array_filter($d['ks'], static fn($n) => $n['t'] !== '' || $n['c'])); ?>
            <p class="sec" data-toc="6. Kinerja Keberlanjutan" data-lv="1">6. Kinerja Keberlanjutan</p>
            <?= $sub('A. KEGIATAN MEMBANGUN BUDAYA KEBERLANJUTAN') ?>
            <?php if (trim($t['kb_ket']) !== ''): ?><p style="text-align:justify;"><?= $para($t['kb_ket']) ?></p><?php endif; ?>
            <?php if ($kb): ?>
                <table class="t fx">
                    <thead><tr><th style="width:6%;">No</th><th style="width:31%;">Capaian<br>Tahun <?= $tahun ?></th><th style="width:32%;">Strategi</th><th style="width:31%;">Target<br>Tahun <?= $tahun + 1 ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($kb as $g): ?>
                            <tr class="sub"><td colspan="4" style="font-weight:normal;"><?= esc($g['b']) ?></td></tr>
                            <?php foreach ($g['r'] as $i => $r): ?>
                                <tr style="page-break-inside:avoid;"><td class="c"><?= $i + 1 ?></td><td style="text-align:justify;"><?= $para($r['c']) ?></td><td style="text-align:justify;"><?= $para($r['s']) ?></td><td style="text-align:justify;"><?= $para($r['t']) ?></td></tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif (trim($t['kb_ket']) === ''): ?>
                <p class="muted">-</p>
            <?php endif; ?>
            <?= $sub('B. KINERJA EKONOMI') ?>
            <?= $tbl('ke_keuangan', false, false) ?>
            <?= $tbl('ke_rasio', false, false) ?>
            <?= $sub('C. KINERJA SOSIAL') ?>
            <?= $ks ? '<div style="margin-left:4pt;">' . $pdTree($ks, 1) . '</div>' : '<p class="muted">-</p>' ?>

            <?php // Lembar Persetujuan & Penandatanganan (halaman baru)
            $ttd = $d['ttd'];
            $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $tgl = $ttd['ttd_tanggal'] !== '' && ($ts = strtotime($ttd['ttd_tanggal'])) ? date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '';
            $sign = static function (array $people) : string {
                // people: [[nama, jabatan], ...] -> baris 2 kolom kotak tanda tangan
                if (!$people) {
                    return '';
                }
                $h = '<table style="width:100%; border-collapse:collapse; margin-bottom:6pt;">';
                foreach (array_chunk($people, 2) as $pair) {
                    $h .= '<tr>';
                    foreach ([0, 1] as $k) {
                        $p = $pair[$k] ?? null;
                        $h .= '<td style="width:50%; text-align:center; vertical-align:bottom; padding:4pt 6pt 10pt;">'
                            . ($p ? '<div style="height:52pt;"></div><div style="font-weight:bold; text-decoration:underline;">' . esc($p[0] !== '' ? $p[0] : '....................................') . '</div><div>' . esc($p[1]) . '</div>' : '') . '</td>';
                    }
                    $h .= '</tr>';
                }
                return $h . '</table>';
            };
            $dir = array_merge($ttd['ttd_dirut'] !== '' ? [[$ttd['ttd_dirut'], 'Direktur Utama']] : [], array_map(static fn($n) => [$n, 'Direktur'], $ttd['ttd_direktur']));
            $kom = array_merge($ttd['ttd_komut'] !== '' ? [[$ttd['ttd_komut'], 'Komisaris Utama']] : [], array_map(static fn($n) => [$n, 'Komisaris'], $ttd['ttd_komisaris'])); ?>
            <div style="page-break-before:always;"></div>
            <p class="jdl" style="font-size:12pt; margin:4pt 0 2pt;" data-toc="Lembar Persetujuan &amp; Penandatanganan" data-lv="1">LEMBAR PERSETUJUAN &amp; PENANDATANGANAN</p>
            <p class="jdl" style="font-size:12pt; margin:0 0 4pt;">LAPORAN KEBERLANJUTAN</p>
            <p class="jdl"><?= esc(mb_strtoupper($namabpr)) ?></p>
            <p class="jdl" style="margin-bottom:14pt;">TAHUN <?= esc((string) $tahun) ?></p>
            <p style="text-align:justify;">Laporan Keberlanjutan <?= esc($namabpr) ?> Tahun <?= esc((string) $tahun) ?> ini telah disetujui dan ditandatangani oleh Direksi dan Dewan Komisaris.</p>
            <p style="text-align:center; margin:14pt 0 4pt;"><?= esc(trim(($ttd['ttd_tempat'] !== '' ? $ttd['ttd_tempat'] : '..................') . ', ' . ($tgl !== '' ? $tgl : '..............................'))) ?></p>
            <?php if (!$dir && !$kom): ?>
                <p class="muted">Penandatangan belum diisi.</p>
            <?php endif; ?>
            <?php if ($dir): ?>
                <p style="font-weight:bold; text-align:center; margin:10pt 0 0;">DIREKSI</p>
                <?= $sign($dir) ?>
            <?php endif; ?>
            <?php if ($kom): ?>
                <p style="font-weight:bold; text-align:center; margin:<?= $dir ? '34pt' : '10pt' ?> 0 0;">DEWAN KOMISARIS</p>
                <?= $sign($kom) ?>
            <?php endif; ?>
            <?php break;


        case 'ekuitas':
            $r = $d['row']; ?>
            <table class="t fx">
                <thead><tr><th style="width:15%;">Keterangan</th><?php foreach (PE::COLS as $l): ?><th class="r"><?= esc($l) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                    <?php foreach (PE::blocks() as $b => [$saldo, $moves]): $y = $tahun - 2 + $b; ?>
                        <tr class="head"><td colspan="<?= count(PE::COLS) + 1 ?>">Perubahan Ekuitas Tahun <?= $y ?></td></tr>
                        <?php foreach (array_merge([[$saldo, 'Saldo per 31 Desember ' . ($y - 1), 'sub']], array_map(static fn($s, $l) => [$s, $l, ''], $moves, array_values(PE::MOVES)),
                            $b === 2 ? [[PE::SALDO_AKHIR, 'Saldo Akhir per 31 Desember ' . $tahun, 'total']] : []) as [$s, $label, $cls]): ?>
                            <tr class="<?= $cls ?>">
                                <td><?= esc($label) ?></td>
                                <?php foreach (array_keys(PE::COLS) as $c): ?><td class="r"><?= $rp($r[PE::field($c, $s)] ?? null) ?></td><?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?= $penjelasan($r['penjelasan'] ?? '') ?>
            <?php break;
    endswitch; ?>
</body>

</html>
