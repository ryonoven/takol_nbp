<?php
/**
 * Laporan Berkelanjutan (bukan RAKB / Realisasi RAKB) — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $texts, $kantor, $tables, $saham, $produk, $target, $tk, $kb, $ttd, $lampiran, $canUpload, $prefill, $bpr, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Tabel: baris dapat ditambah/dihapus; angka format Indonesia (titik ribuan, koma desimal); baris Jumlah dihitung di browser.
 * "Ambil dari Data Laporan": 1 GET kecil, hanya mengisi sel yang masih kosong (belum tersimpan sampai klik Simpan).
 */
use App\Models\M_laporanberkelanjutan as M;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
$th = (int) ($periode['tahun'] ?? date('Y'));
$years = [$th, $th - 1, $th - 2];
$nama = $namabpr ?: 'BPR';
$fmt = static function (string $v): string {
    if ($v === '') {
        return '';
    }
    $dec = str_contains($v, '.') ? strlen(substr(strrchr($v, '.'), 1)) : 0;
    return number_format((float) $v, $dec, ',', '.');
};

$rowHtml = static function (string $t, int $i, array $r, bool $satuan) use ($ro, $canEdit, $fmt, $years): string {
    $h = '<div class="lb-row" data-row>';
    $h .= '<div class="lb-cell lb-k" data-c="k"><input class="pu-input" name="' . $t . '[' . $i . '][k]" value="' . esc($r['k'], 'attr') . '" maxlength="' . M::MAX_KET . '" placeholder="Keterangan" aria-label="Keterangan" ' . $ro . '><small class="lb-err"></small></div>';
    if ($satuan) {
        $h .= '<div class="lb-cell lb-s" data-c="s"><input class="pu-input" name="' . $t . '[' . $i . '][s]" value="' . esc($r['s'], 'attr') . '" maxlength="' . M::MAX_SATUAN . '" placeholder="Satuan" aria-label="Satuan" ' . $ro . '><small class="lb-err"></small></div>';
    }
    foreach ([0, 1, 2] as $c) {
        $h .= '<div class="lb-cell lb-v" data-c="' . $c . '"><span class="lb-yr">' . $years[$c] . '</span><input class="pu-input lb-num" name="' . $t . '[' . $i . '][v][' . $c . ']" value="' . esc($fmt($r['v'][$c]), 'attr')
            . '" inputmode="decimal" maxlength="22" placeholder="-" aria-label="Tahun ' . $years[$c] . '" ' . $ro . '><small class="lb-err"></small></div>';
    }
    $h .= $canEdit ? '<div class="lb-cell lb-x"><button type="button" class="pu-btn pu-btn-danger pu-btn-icon lb-del" title="Hapus baris" aria-label="Hapus baris"><i class="fas fa-trash-alt"></i><span>Hapus</span></button></div>' : '';
    return $h . '</div>';
};

$tableHtml = static function (string $t, bool $sub = false) use ($tables, $rowHtml, $years, $canEdit): string {
    [$no, $title] = M::TABLES[$t];
    $o = M::opts($t);
    $rows = $tables[$t];
    ob_start(); ?>
    <div class="lb-tbl" data-tbl="<?= $t ?>" data-scope="<?= $o['scope'] ?>">
        <h4 class="lb-h <?= $sub ? 'sub' : '' ?>"><?php if ($no !== ''): ?><span><?= esc($no) ?></span> <?php endif; ?><?= esc($title) ?></h4>
        <?php if ($o['note']): ?><div class="lb-note"><?= esc($o['note']) ?></div><?php endif; ?>
        <div class="lb-grid <?= $o['satuan'] ? '' : 'nos' ?>">
            <div class="lb-row lb-headrow" aria-hidden="true">
                <div><?= esc($o['label']) ?></div><?php if ($o['satuan']): ?><div>Satuan</div><?php endif; ?>
                <?php foreach ($years as $y): ?><div class="r"><?= $y ?></div><?php endforeach; ?><?php if ($canEdit): ?><div></div><?php endif; ?>
            </div>
            <div class="lb-body"><?php foreach ($rows as $i => $r): ?><?= $rowHtml($t, $i, $r, $o['satuan']) ?><?php endforeach; ?></div>
            <?php if (!$rows && !$canEdit): ?><div class="lb-empty">Belum diisi</div><?php endif; ?>
            <?php if ($o['total']): ?>
                <div class="lb-row lb-totrow" data-suffix="<?= esc($o['suffix'], 'attr') ?>">
                    <div class="lb-cell lb-k">Jumlah</div>
                    <?php foreach ([0, 1, 2] as $c): ?><div class="lb-cell lb-v" data-c="<?= $c ?>"><span class="lb-yr"><?= $years[$c] ?></span><b data-tot="<?= $c ?>">-</b></div><?php endforeach; ?>
                    <?php if ($canEdit): ?><div class="lb-cell lb-x"></div><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="lb-tblerr pu-err" data-msg="<?= $t ?>"></div>
        <?php if ($canEdit): ?>
            <button type="button" class="pu-btn pu-btn-light lb-add"><i class="fas fa-plus"></i> Tambah baris</button>
            <template class="lb-tpl"><?= $rowHtml($t, 0, ['k' => '', 's' => '', 'v' => ['', '', '']], $o['satuan']) ?></template>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();
};

$textHtml = static function (string $f, int $rows, string $ph, bool $label = true) use ($texts, $canEdit): string {
    [$lbl, $max] = M::TEXTS[$f];
    $v = $texts[$f];
    ob_start(); ?>
    <div class="pu-field" data-f="<?= $f ?>">
        <?php if ($label): ?><label for="lb_<?= $f ?>"><?= esc($lbl) ?></label><?php endif; ?>
        <?php if ($canEdit): ?>
            <textarea class="pu-input pu-area lb-ta" id="lb_<?= $f ?>" name="<?= $f ?>" rows="<?= $rows ?>" maxlength="<?= $max ?>" data-max="<?= $max ?>" placeholder="<?= esc($ph, 'attr') ?>"><?= esc($v) ?></textarea>
            <div class="pu-foot"><span class="pu-err" data-msg="<?= $f ?>"></span><span class="pu-count"></span></div>
        <?php else: ?>
            <div class="lb-read <?= $v === '' ? 'empty' : '' ?>"><?= $v === '' ? 'Belum diisi' : nl2br(esc($v)) ?></div>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();
};

// Pohon isian (3.D Produk dan Layanan, 4.C Strategi Pencapaian Target): judul + deskripsi opsional + sub-butir
$treeNode = static function (array $n, int $depth, int $i, int $max, array $ph) use (&$treeNode): string {
    $kids = '';
    foreach ($n['c'] as $j => $c) {
        $kids .= $treeNode($c, $depth + 1, $j, $max, $ph);
    }
    $hasD = trim($n['d']) !== '';
    return '<li class="pd-node" data-depth="' . $depth . '"><div class="pd-head">'
        . '<span class="pd-no">' . M::produkNo($depth, $i) . '</span>'
        . '<input class="pu-input pd-t" value="' . esc($n['t'], 'attr') . '" maxlength="' . M::PRODUK_MAX_JUDUL . '" placeholder="' . esc($ph[$depth] ?? 'Nama butir', 'attr') . '" aria-label="Nama">'
        . '<div class="pd-tools">'
        . '<button type="button" class="pd-btn pd-desc' . ($hasD ? ' on' : '') . '" title="Deskripsi"><i class="fas fa-align-left"></i><span>Deskripsi</span></button>'
        . ($depth < $max ? '<button type="button" class="pd-btn pd-sub" title="Tambah sub"><i class="fas fa-level-down-alt"></i><span>Sub</span></button>' : '')
        . '<button type="button" class="pd-btn pd-up" title="Naik" aria-label="Naik"><i class="fas fa-arrow-up"></i></button>'
        . '<button type="button" class="pd-btn pd-down" title="Turun" aria-label="Turun"><i class="fas fa-arrow-down"></i></button>'
        . '<button type="button" class="pd-btn pd-del" title="Hapus" aria-label="Hapus"><i class="fas fa-trash-alt"></i></button>'
        . '</div></div>'
        . '<textarea class="pu-input pd-d" rows="3" maxlength="' . M::PRODUK_MAX_DESK . '" placeholder="Deskripsi (opsional)"' . ($hasD ? '' : ' hidden') . '>' . esc($n['d']) . '</textarea>'
        . ($depth < $max ? '<ol class="pd-list" data-depth="' . ($depth + 1) . '">' . $kids . '</ol>' : '')
        . '</li>';
};
$treeRead = static function (array $nodes, int $depth) use (&$treeRead): string {
    if (!$nodes) {
        return '';
    }
    $h = '<ol class="pd-rl" data-depth="' . $depth . '">';
    foreach ($nodes as $i => $n) {
        $h .= '<li><span class="pd-no">' . M::produkNo($depth, $i) . '</span><div><b>' . esc($n['t']) . '</b>'
            . (trim($n['d']) !== '' ? '<p>' . nl2br(esc($n['d'])) . '</p>' : '') . $treeRead($n['c'], $depth + 1) . '</div></li>';
    }
    return $h . '</ol>';
};
$treeHtml = static function (string $col, array $nodes, array $ph, string $addLabel, string $hint) use ($treeNode, $treeRead, $canEdit): string {
    $max = M::TREES[$col][1];
    if (!$canEdit) {
        $rd = $treeRead(array_values(array_filter($nodes, static fn($n) => $n['t'] !== '' || $n['c'])), 1);
        return '<div class="pu-field pd"><div class="lb-read ' . ($rd === '' ? 'empty' : '') . '">' . ($rd === '' ? 'Belum diisi' : $rd) . '</div></div>';
    }
    $h = '<div class="pu-field pd tr" data-f="' . $col . '" data-max="' . $max . '">'
        . '<p class="lb-hint"><i class="fas fa-lightbulb"></i> ' . $hint . '</p>'
        . '<ol class="pd-list pd-root" data-depth="1">';
    foreach ($nodes as $i => $n) {
        $h .= $treeNode($n, 1, $i, $max, $ph);
    }
    $h .= '</ol><input type="hidden" name="' . $col . '" class="tr-data" value="' . esc(json_encode($nodes, JSON_UNESCAPED_UNICODE), 'attr') . '">'
        . '<button type="button" class="pu-btn pu-btn-light lb-add tr-add"><i class="fas fa-plus"></i> ' . esc($addLabel) . '</button>';
    for ($d = 1; $d <= $max; $d++) {
        $h .= '<template class="tr-tpl" data-depth="' . $d . '">' . $treeNode(['t' => '', 'd' => '', 'c' => []], $d, 0, $max, $ph) . '</template>';
    }
    return $h . '<div class="pu-foot"><span class="pu-err" data-msg="' . $col . '"></span></div></div>';
};

// Daftar sederhana bernomor (5. Anggota "1." / Tugas "a."): input tk_x[] + naik/turun/hapus
$listHtml = static function (string $col, array $items, string $ph, string $addLabel) use ($canEdit): string {
    [$label, $maxItems, $maxLen, $style] = M::LISTS[$col];
    if (!$canEdit) {
        if (!$items) {
            return '<div class="lb-read empty">Belum diisi</div>';
        }
        $h = '<ol class="ls-read">';
        foreach ($items as $i => $x) {
            $h .= '<li><span class="ls-no">' . M::listNo($style, $i) . '</span>' . esc($x) . '</li>';
        }
        return $h . '</ol>';
    }
    $row = static fn(int $i, string $v) => '<li class="ls-row"><span class="ls-no">' . M::listNo($style, $i) . '</span>'
        . '<input class="pu-input" name="' . $col . '[]" value="' . esc($v, 'attr') . '" maxlength="' . $maxLen . '" placeholder="' . esc($ph, 'attr') . '" aria-label="' . esc($label, 'attr') . '">'
        . '<button type="button" class="pd-btn ls-up" title="Naik" aria-label="Naik"><i class="fas fa-arrow-up"></i></button>'
        . '<button type="button" class="pd-btn ls-down" title="Turun" aria-label="Turun"><i class="fas fa-arrow-down"></i></button>'
        . '<button type="button" class="pd-btn pd-del ls-del" title="Hapus" aria-label="Hapus"><i class="fas fa-trash-alt"></i></button></li>';
    $h = '<div class="pu-field ls" data-f="' . $col . '" data-style="' . $style . '" data-max="' . $maxItems . '"><ol class="ls-list">';
    foreach ($items as $i => $x) {
        $h .= $row($i, $x);
    }
    return $h . '</ol><button type="button" class="pu-btn pu-btn-light lb-add ls-add"><i class="fas fa-plus"></i> ' . esc($addLabel) . '</button>'
        . '<template class="ls-tpl">' . $row(0, '') . '</template><div class="pu-foot"><span class="pu-err" data-msg="' . $col . '"></span></div></div>';
};

// Tombol Simpan per bagian + indikator perubahan
$saveBar = static fn(int $n) => '<div class="pu-savebar"><button type="button" class="pu-btn pu-btn-primary lb-save" data-bagian="' . $n . '"><i class="fas fa-save"></i> Simpan Bagian ' . $n . '</button>'
    . '<span class="pu-dirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span></div>';

$srcBtn = static fn(string $id, string $title) => '<div class="pu-card-tools"><button type="button" class="pu-btn lb-src" id="' . $id . '" title="' . esc($title, 'attr') . '"><i class="fas fa-magic"></i> Ambil dari Data Laporan</button></div>';
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu">
    <a href="<?= base_url('Showtahunan') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Kembali</a>

    <?php if ($m = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mt-3"><?= esc($m) ?></div>
    <?php endif; ?>

    <?php if (!$periode): ?>
        <div class="alert alert-warning mt-3">Periode tahunan aktif tidak ditemukan. Pilih periode tahunan terlebih dahulu.</div>
    <?php else: ?>

        <header class="pu-head">
            <div class="pu-head-main">
                <span class="pu-kicker">Laporan Tahunan · Bukan RAKB / Realisasi RAKB</span>
                <h1 class="pu-title"><?= esc($judul) ?></h1>
                <div class="pu-meta">
                    <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                    <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
                </div>
            </div>
            <div class="pu-status">
                <div class="pu-chip <?= $approved ? 'ok' : '' ?>">
                    <i class="fas <?= $approved ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <div><b>Direktur Utama</b><small><?= $approved ? 'Disetujui · ' . esc(date('d/m/Y H:i', strtotime($approval['at']))) : ($filled ? 'Menunggu persetujuan' : 'Belum diisi') ?></small></div>
                </div>
            </div>
        </header>

        <?php if ($lampiran): ?>
            <?php if ($approved && $canUpload): ?><div class="pu-note warn"><i class="fas fa-info-circle"></i> Sudah disetujui. Mengganti atau menghapus PDF akan me-reset persetujuan.</div><?php endif; ?>
        <?php elseif (!$canEdit): ?>
            <div class="pu-note"><i class="fas fa-eye"></i> Mode baca — hanya Pengelola (PE) atau Admin yang dapat mengubah data.</div>
        <?php elseif ($approved): ?>
            <div class="pu-note warn"><i class="fas fa-info-circle"></i> Data sudah disetujui. Perubahan akan me-reset persetujuan.</div>
        <?php endif; ?>
        <?php if ($prefill && !$lampiran): ?>
            <div class="pu-note warn"><i class="fas fa-history"></i> Isian diambil dari Laporan Berkelanjutan tahun <?= $prefill ?> (nilai tabel digeser satu tahun). Periksa, lengkapi kolom <?= $th ?>, lalu klik <b>Simpan</b>.</div>
        <?php endif; ?>

        <!-- Lampiran PDF: bila sudah memiliki Laporan Berkelanjutan dalam bentuk PDF -->
        <section class="pu-card lb-att <?= $lampiran ? 'on' : '' ?>">
            <div class="pu-card-head"><h2><i class="fas fa-file-pdf"></i> Lampiran PDF Laporan Berkelanjutan</h2></div>
            <div class="pu-card-body">
                <?php if ($lampiran): ?>
                    <div class="lb-att-file">
                        <i class="fas fa-file-pdf"></i>
                        <div><b>PDF Laporan Berkelanjutan terlampir</b>
                            <small><?= number_format($lampiran['size'] / 1048576, 2, ',', '.') ?> MB · diunggah <?= esc($lampiran['at']) ?></small></div>
                        <a class="pu-btn pu-btn-ghost" href="<?= site_url('laporanberkelanjutan/lampiran') ?>" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Lihat</a>
                    </div>
                    <p class="lb-att-note"><i class="fas fa-check-circle"></i> Formulir 1–7 tidak perlu diisi. PDF ini digabung ke <a href="<?= site_url('dokumenpendukung') ?>">Dokumen Pendukung (F0000)</a>; di PDF Laporan Tahunan tercantum "Terlampir pada Dokumen Pendukung".</p>
                <?php else: ?>
                    <p class="lb-att-note">Sudah memiliki Laporan Berkelanjutan dalam bentuk PDF? Unggah di sini — formulir 1–7 <b>tidak perlu diisi</b>, dan PDF akan digabung ke <b>Dokumen Pendukung</b>. Bila tidak, <b>semua isian formulir 1–7 wajib dilengkapi</b> agar PDF Laporan Berkelanjutan dapat dibuat.</p>
                <?php endif; ?>
                <?php if ($canUpload): ?>
                    <div class="lb-att-up">
                        <label class="pu-btn pu-btn-light lb-att-pick"><i class="fas fa-paperclip"></i> <span id="lbAttName"><?= $lampiran ? 'Pilih PDF pengganti' : 'Pilih file PDF' ?></span>
                            <input type="file" id="lbAttFile" accept="application/pdf,.pdf" hidden></label>
                        <button type="button" class="pu-btn pu-btn-primary" id="lbAttUp" disabled><i class="fas fa-upload"></i> <?= $lampiran ? 'Ganti PDF' : 'Unggah PDF' ?></button>
                        <?php if ($lampiran): ?><button type="button" class="pu-btn pu-btn-danger" id="lbAttDel"><i class="fas fa-trash-alt"></i> Hapus PDF</button><?php endif; ?>
                        <small class="lb-att-max">Maks. <?= M::PDF_MAX_KB / 1024 ?> MB</small>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!$lampiran): ?>
            <?php $lbDone = $filled && !$missing; ?>
            <!-- PDF hasil formulir: kelengkapan per bagian + pratinjau / unduh -->
            <section class="pu-card lb-gen <?= $lbDone ? 'ok' : '' ?>" id="lbGen">
                <div class="pu-card-head"><h2><i class="fas fa-file-alt"></i> PDF Laporan Berkelanjutan (dari formulir)</h2>
                    <span class="lb-gen-badge"><?= $filled ? (count(M::BAGIAN_TITLE) - count($missing)) . '/' . count(M::BAGIAN_TITLE) . ' bagian lengkap' : 'Belum diisi' ?></span></div>
                <div class="pu-card-body">
                    <p class="lb-att-note">
                        <?php if ($lbDone): ?><i class="fas fa-check-circle"></i> Semua isian lengkap. PDF ini otomatis digabung ke <a href="<?= site_url('dokumenpendukung') ?>">Dokumen Pendukung (F0000)</a>.
                        <?php else: ?><i class="fas fa-exclamation-circle lb-warn-i"></i> Lengkapi <b>semua isian</b> bagian 1–7 (lalu Simpan) agar PDF digabung ke Dokumen Pendukung (F0000). Sebelum lengkap, pratinjau berstatus <b>draf</b>.<?php endif; ?>
                    </p>
                    <ul class="lb-chk">
                        <?php foreach (M::BAGIAN_TITLE as $b => $title): $miss = $filled ? ($missing[$b] ?? []) : ['Belum diisi']; ?>
                            <li class="<?= $miss ? '' : 'ok' ?>"><a href="#lb<?= $b ?>" class="lb-chk-go"><span><?= $miss ? $b : '<i class="fas fa-check"></i>' ?></span><b><?= esc($title) ?></b></a>
                                <?php if ($miss): ?><small><?= esc(count($miss) > 4 ? implode(', ', array_slice($miss, 0, 4)) . ', +' . (count($miss) - 4) . ' lainnya' : implode(', ', $miss)) ?></small><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="lb-att-up">
                        <?php if ($filled): ?>
                            <a class="pu-btn pu-btn-primary lb-gen-btn" href="<?= site_url('laporanberkelanjutan/pdf') ?>" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Pratinjau PDF</a>
                            <a class="pu-btn pu-btn-light lb-gen-btn" href="<?= site_url('laporanberkelanjutan/pdf?unduh=1') ?>" download><i class="fas fa-download"></i> Unduh PDF</a>
                            <small class="lb-att-max">Berdasarkan data yang sudah disimpan.</small>
                        <?php else: ?>
                            <small class="lb-att-max">Pratinjau tersedia setelah ada bagian yang disimpan.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <?php if ($cover): ?><?= view('Laporantahunan/_cover_card', ['cover' => $cover, 'tahun' => $periode['tahun']]) ?><?php endif; ?>
        <?php endif; ?>

        <?php if ($lampiran): ?>
            <button type="button" class="pu-btn pu-btn-light lb-att-toggle" id="lbFormToggle" aria-expanded="false"><i class="fas fa-chevron-down"></i> Tampilkan isian formulir (tidak aktif karena PDF terlampir)</button>
        <?php endif; ?>
        <div id="lbFormWrap" <?= $lampiran ? 'hidden' : '' ?>>
        <nav class="lb-nav" aria-label="Bagian">
            <a href="#lb1"><span>1</span> Strategi</a><a href="#lb2"><span>2</span> Ikhtisar Kinerja</a><a href="#lb3"><span>3</span> Profil Perusahaan</a><a href="#lb4"><span>4</span> Penjelasan Direksi</a><a href="#lb5"><span>5</span> Tata Kelola</a><a href="#lb6"><span>6</span> Kinerja</a><a href="#lb7"><span>7</span> Persetujuan</a>
        </nav>

        <form id="lbForm" autocomplete="off" novalidate>
            <!-- 1 -->
            <section class="pu-card lb-sec" id="lb1" data-bagian="1">
                <div class="pu-card-head"><h2><i class="fas fa-seedling"></i> 1. Strategi Berkelanjutan</h2></div>
                <div class="pu-card-body">
                    <?= $textHtml('strategi', 7, 'Uraikan strategi keuangan berkelanjutan BPR: arah kebijakan, prioritas, dan langkah yang ditempuh…', false) ?>
                </div>
                <?= $canEdit ? $saveBar(1) : '' ?>
            </section>

            <!-- 2 -->
            <section class="pu-card lb-sec" id="lb2" data-bagian="2">
                <div class="pu-card-head">
                    <h2><i class="fas fa-chart-bar"></i> 2. Ikhtisar Kinerja Keberlanjutan</h2>
                    <?= $canEdit ? $srcBtn('lbSrc', 'Isi sel kosong dari Posisi Keuangan, Laba Rugi dan Komposisi SDM') : '' ?>
                </div>
                <div class="pu-card-body">
                    <?php if ($canEdit): ?>
                        <p class="lb-hint"><i class="fas fa-lightbulb"></i> Angka ditulis format Indonesia (contoh <b>5.787</b> atau <b>12,5</b>). Keterangan & satuan dapat diubah, baris dapat ditambah.
                            Tombol <b>Ambil dari Data Laporan</b> hanya mengisi sel yang masih kosong.</p>
                    <?php endif; ?>
                    <?= $tableHtml('ekonomi') ?>
                    <?= $tableHtml('sosial') ?>
                    <?= $tableHtml('lingkungan') ?>
                    <div class="lb-ket"><?= $textHtml('lingkungan_ket', 4, 'Contoh: langkah penghematan kertas, listrik, air, dan upaya pelestarian lingkungan lainnya…') ?></div>
                </div>
                <?= $canEdit ? $saveBar(2) : '' ?>
            </section>

            <!-- 3 -->
            <section class="pu-card lb-sec" id="lb3" data-bagian="3">
                <div class="pu-card-head">
                    <h2><i class="fas fa-building"></i> 3. Profil Perusahaan</h2>
                    <?= $canEdit ? $srcBtn('lbSrc3', 'Isi sel kosong dari Posisi Keuangan dan Komposisi SDM') : '' ?>
                </div>
                <div class="pu-card-body">
                    <!-- A -->
                    <h3 class="lb-part"><span>A</span> Visi, Misi dan Nilai Budaya Berkelanjutan <?= esc($nama) ?></h3>
                    <div class="lb-cols">
                        <?= $textHtml('visi', 3, 'Visi ' . $nama . '…') ?>
                        <?= $textHtml('misi', 5, 'Misi ' . $nama . ' (satu poin per baris)…') ?>
                    </div>
                    <?= $textHtml('nilai_budaya', 4, 'Nilai budaya berkelanjutan yang dianut seluruh insan ' . $nama . '…') ?>

                    <!-- B -->
                    <h3 class="lb-part"><span>B</span> Informasi Perusahaan</h3>
                    <div class="lb-info">
                        <?php foreach ([['Nama Perusahaan', 'namabpr', 'fa-building'], ['Alamat', 'alamat', 'fa-map-marker-alt'], ['Telepon', 'nomor', 'fa-phone'], ['Email', 'email', 'fa-envelope'], ['Website', 'webbpr', 'fa-globe']] as [$l, $k, $ic]):
                            $v = trim((string) ($bpr[$k] ?? '')); ?>
                            <div class="lb-info-i <?= $k === 'alamat' ? 'wide' : '' ?>">
                                <i class="fas <?= $ic ?>"></i>
                                <div><small><?= $l ?></small><b class="<?= $v === '' ? 'empty' : '' ?>"><?= $v === '' ? 'Belum diisi' : esc($v) ?></b></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <h4 class="lb-h sub" style="margin-top:14px;"><span><i class="fas fa-sitemap"></i></span> Jaringan Kantor</h4>
                    <div class="lb-kantor">
                        <?php foreach (\App\Models\M_infobprkantor::JENIS as $j => [$lbl, $flag]): $list = $kantor[$j] ?? []; ?>
                            <div class="lb-kt">
                                <div class="lb-kt-head"><b><?= $lbl ?></b><span class="lb-kt-n"><?= count($list) ?> kantor</span></div>
                                <?php if ($list): ?>
                                    <ol class="lb-kt-list">
                                        <?php foreach ($list as $k): ?>
                                            <li><?php if (!empty($k['nama'])): ?><b><?= esc($k['nama']) ?></b><?php endif; ?>
                                                <span><i class="fas fa-map-marker-alt"></i> <?= esc($k['alamat']) ?></span>
                                                <span><i class="fas fa-phone"></i> <?= esc($k['telepon']) ?></span></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php elseif (!empty($bpr[$flag])): ?>
                                    <div class="lb-kt-empty">Tidak memiliki <?= strtolower($lbl) ?>.</div>
                                <?php else: ?>
                                    <div class="lb-kt-empty warn"><i class="fas fa-exclamation-triangle"></i> Belum diisi di Informasi BPR.</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="lb-src-note"><i class="fas fa-info-circle"></i> Diambil dari <a href="<?= base_url('infobpr') ?>">Informasi BPR</a> (termasuk Jaringan Kantor). Ubah di halaman tersebut bila ada yang tidak sesuai.</p>

                    <!-- C -->
                    <h3 class="lb-part"><span>C</span> Skala Usaha</h3>
                    <?= $tableHtml('skala') ?>
                    <h4 class="lb-h"><span>2)</span> Jumlah Karyawan</h4>
                    <?= $textHtml('karyawan_ket', 4, 'Contoh: ' . $nama . ' melakukan optimalisasi pengelolaan sumber daya manusia dengan tetap memperhatikan kepentingan karyawan…', false) ?>
                    <?= $tableHtml('kar_gender', true) ?>
                    <?= $tableHtml('kar_pendidikan', true) ?>
                    <?= $tableHtml('kar_status', true) ?>

                    <!-- C.3 Persentase Kepemilikan Saham -->
                    <?php
                    $shTotal = array_sum(array_map(static fn($r) => (float) ($r['v'] === '' ? 0 : $r['v']), $saham));
                    $shRow = static function (int $i, array $r) use ($fmt, $ro, $canEdit, $shTotal): string {
                        $pct = $r['v'] !== '' && $shTotal > 0 ? number_format((float) $r['v'] / $shTotal * 100, 2, ',', '.') . '%' : '-';
                        return '<div class="lb-row" data-row><div class="lb-cell lb-no">' . ($i + 1) . '</div>'
                            . '<div class="lb-cell lb-k" data-c="n"><input class="pu-input" name="saham[' . $i . '][n]" value="' . esc($r['n'], 'attr') . '" maxlength="' . M::MAX_SAHAM_NAMA . '" placeholder="Nama pemegang saham" aria-label="Pemegang saham" ' . $ro . '><small class="lb-err"></small></div>'
                            . '<div class="lb-cell lb-v" data-c="v"><span class="lb-yr">Kepemilikan</span><input class="pu-input lb-num" name="saham[' . $i . '][v]" value="' . esc($fmt($r['v']), 'attr') . '" inputmode="decimal" maxlength="22" placeholder="-" aria-label="Kepemilikan" ' . $ro . '><small class="lb-err"></small></div>'
                            . '<div class="lb-cell lb-pct"><span class="lb-yr">%</span><b data-pct>' . $pct . '</b></div>'
                            . ($canEdit ? '<div class="lb-cell lb-x"><button type="button" class="pu-btn pu-btn-danger pu-btn-icon lb-del" title="Hapus baris" aria-label="Hapus baris"><i class="fas fa-trash-alt"></i><span>Hapus</span></button></div>' : '')
                            . '</div>';
                    };
                    ?>
                    <div class="lb-shbox" data-tbl="saham">
                        <h4 class="lb-h"><span>3)</span> Persentase Kepemilikan Saham</h4>
                        <div class="lb-note">(dalam ribuan rp)</div>
                        <div class="lb-grid lb-sh">
                            <div class="lb-row lb-headrow" aria-hidden="true"><div>No</div><div>Pemegang Saham</div><div class="r">Kepemilikan</div><div class="r">%</div><?php if ($canEdit): ?><div></div><?php endif; ?></div>
                            <div class="lb-body"><?php foreach ($saham as $i => $r): ?><?= $shRow($i, $r) ?><?php endforeach; ?></div>
                            <?php if (!$saham && !$canEdit): ?><div class="lb-empty">Belum diisi</div><?php endif; ?>
                            <div class="lb-row lb-totrow">
                                <div class="lb-cell lb-no"></div><div class="lb-cell lb-k">Jumlah</div>
                                <div class="lb-cell lb-v"><span class="lb-yr">Kepemilikan</span><b id="shTot"><?= $shTotal > 0 ? $fmt(rtrim(rtrim(number_format($shTotal, 2, '.', ''), '0'), '.')) : '-' ?></b></div>
                                <div class="lb-cell lb-pct"><span class="lb-yr">%</span><b id="shPct"><?= $shTotal > 0 ? '100,00%' : '-' ?></b></div>
                                <?php if ($canEdit): ?><div class="lb-cell lb-x"></div><?php endif; ?>
                            </div>
                        </div>
                        <div class="lb-tblerr pu-err" data-msg="saham"></div>
                        <?php if ($canEdit): ?>
                            <button type="button" class="pu-btn pu-btn-light lb-add" id="shAdd"><i class="fas fa-plus"></i> Tambah pemegang saham</button>
                            <template id="shTpl"><?= $shRow(0, ['n' => '', 'v' => '']) ?></template>
                            <p class="lb-src-note" style="margin-top:6px;"><i class="fas fa-info-circle"></i> Persentase dihitung otomatis dari kepemilikan. <b>Ambil dari Data Laporan</b> mengisi dari formulir Kepemilikan bila tabel masih kosong.</p>
                        <?php endif; ?>
                    </div>

                    <!-- D -->
                    <h3 class="lb-part"><span>D</span> Produk dan Layanan Kegiatan Usaha</h3>
                    <?= $treeHtml('produk', $produk, [1 => 'Nama kelompok (mis. Simpanan, Kredit)', 2 => 'Nama produk (mis. Tabungan, Deposito)', 3 => 'Nama produk turunan (mis. Tabungan Kasih)'],
                        'Tambah kelompok', 'Susun bertingkat: <b>1.</b> kelompok (Simpanan, Kredit) → <b>a)</b> produk (Tabungan) → <b>1)</b> produk turunan (Tabungan Kasih). Klik <b>Sub</b> untuk menambah butir di bawahnya, <b>Deskripsi</b> untuk menambah keterangan (opsional).') ?>

                    <!-- E & F -->
                    <h3 class="lb-part"><span>E</span> Keanggotaan pada Asosiasi</h3>
                    <?= $textHtml('asosiasi', 4, 'Contoh: ' . $nama . ' merupakan anggota Perhimpunan Bank Perkreditan Rakyat Indonesia (PERBARINDO)…', false) ?>
                    <h3 class="lb-part"><span>F</span> Perubahan Perusahaan yang Bersifat Signifikan</h3>
                    <?= $textHtml('perubahan', 4, 'Uraikan perubahan signifikan selama tahun berjalan (kepemilikan, pengurus, kantor, produk, dll.), atau tulis "Tidak terdapat perubahan yang bersifat signifikan."', false) ?>
                </div>
                <?= $canEdit ? $saveBar(3) : '' ?>
            </section>

            <!-- 4 -->
            <section class="pu-card lb-sec" id="lb4" data-bagian="4">
                <div class="pu-card-head"><h2><i class="fas fa-user-tie"></i> 4. Penjelasan Direksi</h2></div>
                <div class="pu-card-body">
                    <h3 class="lb-part"><span>A</span> Kebijakan Merespon Tantangan</h3>
                    <?= $textHtml('kebijakan', 5, 'Uraikan kebijakan Direksi dalam merespon tantangan pemenuhan strategi keberlanjutan…', false) ?>
                    <h3 class="lb-part"><span>B</span> Penerapan Keuangan Berkelanjutan</h3>
                    <?= $textHtml('penerapan', 5, 'Uraikan penerapan keuangan berkelanjutan selama tahun berjalan…', false) ?>
                    <h3 class="lb-part"><span>C</span> Strategi Pencapaian Target</h3>
                    <?= $treeHtml('target', $target, [1 => 'Strategi / target (mis. Peningkatan penyaluran kredit UMKM)', 2 => 'Langkah / rincian'],
                        'Tambah strategi', 'Tambahkan butir strategi pencapaian target. <b>Deskripsi</b> bersifat opsional; klik <b>Sub</b> untuk menambah rincian di bawahnya.') ?>
                </div>
                <?= $canEdit ? $saveBar(4) : '' ?>
            </section>

            <!-- 5 -->
            <section class="pu-card lb-sec" id="lb5" data-bagian="5">
                <div class="pu-card-head"><h2><i class="fas fa-sitemap"></i> 5. Tata Kelola Keberlanjutan</h2></div>
                <div class="pu-card-body">
                    <?php if ($canEdit && $tk['default']): ?>
                        <div class="pu-note"><i class="fas fa-lightbulb"></i> Isian awal berupa contoh. Sesuaikan dengan susunan di <?= esc($nama) ?>, lalu klik <b>Simpan Bagian 5</b>.</div>
                    <?php endif; ?>
                    <?= $textHtml('tk_pengantar', 3, 'Dalam pelaksanaan penerapan Keuangan Berkelanjutan ' . $nama . ', pihak yang bertanggung jawab adalah sebagai berikut:', false) ?>
                    <div class="tk-grid">
                        <div class="tk-lbl">Ketua</div>
                        <div class="pu-field" data-f="tk_ketua">
                            <?php if ($canEdit): ?>
                                <input class="pu-input" name="tk_ketua" value="<?= esc($tk['tk_ketua'], 'attr') ?>" maxlength="<?= M::LINES['tk_ketua'][1] ?>" placeholder="Jabatan ketua (mis. Direktur Utama)" aria-label="Ketua">
                                <div class="pu-foot"><span class="pu-err" data-msg="tk_ketua"></span></div>
                            <?php else: ?>
                                <div class="tk-val"><?= $tk['tk_ketua'] === '' ? '-' : esc($tk['tk_ketua']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="tk-lbl">Anggota</div>
                        <?= $listHtml('tk_anggota', $tk['tk_anggota'], 'Jabatan anggota (mis. Direktur Kepatuhan)', 'Tambah anggota') ?>
                    </div>
                    <h4 class="lb-h" style="margin-top:18px;">Tugas yang bertanggung jawab pada Aksi Keuangan Berkelanjutan</h4>
                    <?= $listHtml('tk_tugas', $tk['tk_tugas'], 'Uraian tugas', 'Tambah tugas') ?>
                </div>
                <?= $canEdit ? $saveBar(5) : '' ?>
            </section>

            <!-- 6 -->
            <?php
            // Tabel 6.A: baris kegiatan (Capaian / Strategi / Target) per bidang
            $kbCols = ['c' => 'Capaian Tahun ' . $th, 's' => 'Strategi', 't' => 'Target Tahun ' . ($th + 1)];
            $kbRow = static function (int $i, array $r) use ($kbCols): string {
                $h = '<div class="kb-r"><span class="kb-no">' . ($i + 1) . '</span>';
                foreach ($kbCols as $k => $lbl) {
                    $h .= '<label class="kb-c"><span class="kb-lbl">' . esc($lbl) . '</span><textarea class="pu-input" data-k="' . $k . '" rows="2" maxlength="' . M::KB_MAX_CELL . '" placeholder="' . esc($lbl, 'attr') . '">' . esc($r[$k] ?? '') . '</textarea></label>';
                }
                return $h . '<button type="button" class="pd-btn pd-del kb-rdel" title="Hapus baris" aria-label="Hapus baris"><i class="fas fa-trash-alt"></i></button></div>';
            };
            $kbGroup = static function (array $g) use ($kbRow): string {
                $rows = '';
                if (!$g['r']) {
                    $g['r'] = [['c' => '', 's' => '', 't' => '']]; // bidang kosong: satu baris siap isi
                }
                foreach ($g['r'] as $i => $r) {
                    $rows .= $kbRow($i, $r);
                }
                return '<div class="kb-g"><div class="kb-gh"><input class="pu-input kb-b" value="' . esc($g['b'], 'attr') . '" maxlength="' . M::KB_MAX_BIDANG . '" placeholder="Nama bidang (mis. Bidang Pendidikan)" aria-label="Nama bidang">'
                    . '<button type="button" class="pd-btn kb-up" title="Naik" aria-label="Naik"><i class="fas fa-arrow-up"></i></button>'
                    . '<button type="button" class="pd-btn kb-down" title="Turun" aria-label="Turun"><i class="fas fa-arrow-down"></i></button>'
                    . '<button type="button" class="pd-btn pd-del kb-gdel" title="Hapus bidang" aria-label="Hapus bidang"><i class="fas fa-trash-alt"></i></button></div>'
                    . '<div class="kb-rows">' . $rows . '</div>'
                    . '<button type="button" class="pd-btn kb-radd"><i class="fas fa-plus"></i><span>Tambah baris</span></button></div>';
            };
            ?>
            <section class="pu-card lb-sec" id="lb6" data-bagian="6">
                <div class="pu-card-head">
                    <h2><i class="fas fa-chart-line"></i> 6. Kinerja Keberlanjutan</h2>
                    <?= $canEdit ? $srcBtn('lbSrc6', 'Isi sel kosong Kinerja Ekonomi dari Posisi Keuangan, Laba Rugi dan Kualitas Aset') : '' ?>
                </div>
                <div class="pu-card-body">
                    <h3 class="lb-part"><span>A</span> Kegiatan Membangun Budaya Keberlanjutan</h3>
                    <?= $textHtml('kb_ket', 4, 'Uraikan kegiatan yang dilakukan untuk membangun budaya keberlanjutan di lingkungan ' . $nama . '…', false) ?>
                    <?php if ($canEdit): ?>
                        <div class="pu-field kb" data-f="kb_tabel">
                            <div class="kb-head" aria-hidden="true"><span>No</span><?php foreach ($kbCols as $lbl): ?><span><?= esc($lbl) ?></span><?php endforeach; ?><span></span></div>
                            <div class="kb-groups"><?php foreach ($kb as $g): ?><?= $kbGroup($g) ?><?php endforeach; ?></div>
                            <input type="hidden" name="kb_tabel" class="kb-data" value="<?= esc(json_encode($kb, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                            <button type="button" class="pu-btn pu-btn-light lb-add kb-gadd"><i class="fas fa-plus"></i> Tambah bidang</button>
                            <template class="kb-tpl-g"><?= $kbGroup(['b' => '', 'r' => [['c' => '', 's' => '', 't' => '']]]) ?></template>
                            <template class="kb-tpl-r"><?= $kbRow(0, []) ?></template>
                            <div class="pu-foot"><span class="pu-err" data-msg="kb_tabel"></span></div>
                        </div>
                    <?php else: ?>
                        <?php $kbAny = array_filter($kb, static fn($g) => $g['r']); ?>
                        <?php if (!$kbAny): ?><div class="lb-read empty">Belum diisi</div><?php else: ?>
                            <div class="kb-ro">
                                <?php foreach ($kbAny as $g): ?>
                                    <div class="kb-ro-b"><?= esc($g['b']) ?></div>
                                    <?php foreach ($g['r'] as $i => $r): ?>
                                        <div class="kb-ro-r"><span class="kb-no"><?= $i + 1 ?></span><?php foreach ($kbCols as $k => $lbl): ?><div><small><?= esc($lbl) ?></small><?= nl2br(esc($r[$k])) ?: '-' ?></div><?php endforeach; ?></div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <h3 class="lb-part"><span>B</span> Kinerja Ekonomi</h3>
                    <?= $tableHtml('ke_keuangan') ?>
                    <?= $tableHtml('ke_rasio') ?>

                    <h3 class="lb-part"><span>C</span> Kinerja Sosial</h3>
                    <?= $treeHtml('ks_kinerja', $ksKinerja, [1 => 'Kegiatan / kinerja sosial (mis. Literasi dan inklusi keuangan)', 2 => 'Rincian'],
                        'Tambah kinerja sosial', 'Tambahkan butir kinerja sosial. <b>Deskripsi</b> bersifat opsional; klik <b>Sub</b> untuk menambah rincian di bawahnya.') ?>
                </div>
                <?= $canEdit ? $saveBar(6) : '' ?>
            </section>

            <!-- 7 -->
            <section class="pu-card lb-sec" id="lb7" data-bagian="7">
                <div class="pu-card-head">
                    <h2><i class="fas fa-file-signature"></i> 7. Lembar Persetujuan &amp; Penandatanganan Laporan Keberlanjutan</h2>
                    <?php if ($canEdit): ?>
                        <div class="pu-card-tools"><button type="button" class="pu-btn lb-src" id="lbSrc7" title="Isi nama yang masih kosong dari Data Direksi dan Dewan Komisaris"><i class="fas fa-magic"></i> Ambil dari Data Pengurus</button></div>
                    <?php endif; ?>
                </div>
                <div class="pu-card-body">
                    <div class="ttd-place">
                        <?php foreach (['ttd_tempat' => ['Tempat', 'text', 'mis. Sidikalang'], 'ttd_tanggal' => ['Tanggal Pelaporan', 'date', '']] as $f => [$lbl, $type, $ph]): ?>
                            <div class="pu-field" data-f="<?= $f ?>">
                                <label for="lb_<?= $f ?>"><?= $lbl ?></label>
                                <?php if ($canEdit): ?>
                                    <input class="pu-input" type="<?= $type ?>" id="lb_<?= $f ?>" name="<?= $f ?>" value="<?= esc($ttd[$f], 'attr') ?>" <?= $type === 'text' ? 'maxlength="' . M::LINES[$f][1] . '"' : 'min="2000-01-01" max="2100-12-31"' ?> placeholder="<?= esc($ph, 'attr') ?>">
                                    <div class="pu-foot"><span class="pu-err" data-msg="<?= $f ?>"></span></div>
                                <?php else: ?>
                                    <div class="tk-val"><?= $ttd[$f] === '' ? '-' : esc($f === 'ttd_tanggal' ? date('d/m/Y', strtotime($ttd[$f])) : $ttd[$f]) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="ttd-grid">
                        <?php foreach ([['Direksi', 'ttd_dirut', 'Direktur Utama', 'ttd_direktur', 'Tambah direktur'], ['Dewan Komisaris', 'ttd_komut', 'Komisaris Utama', 'ttd_komisaris', 'Tambah komisaris']] as [$grp, $one, $oneLbl, $many, $addLbl]): ?>
                            <div class="ttd-box">
                                <h4 class="lb-h"><span><i class="fas <?= $one === 'ttd_dirut' ? 'fa-user-tie' : 'fa-user-shield' ?>"></i></span> <?= $grp ?></h4>
                                <div class="pu-field" data-f="<?= $one ?>">
                                    <label for="lb_<?= $one ?>"><?= $oneLbl ?></label>
                                    <?php if ($canEdit): ?>
                                        <input class="pu-input" id="lb_<?= $one ?>" name="<?= $one ?>" value="<?= esc($ttd[$one], 'attr') ?>" maxlength="<?= M::LINES[$one][1] ?>" placeholder="Nama <?= strtolower($oneLbl) ?>">
                                        <div class="pu-foot"><span class="pu-err" data-msg="<?= $one ?>"></span></div>
                                    <?php else: ?>
                                        <div class="tk-val"><?= $ttd[$one] === '' ? '-' : esc($ttd[$one]) ?></div>
                                    <?php endif; ?>
                                </div>
                                <label class="ttd-lbl"><?= M::LISTS[$many][0] ?></label>
                                <?= $listHtml($many, $ttd[$many], 'Nama ' . strtolower(M::LISTS[$many][0]), $addLbl) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="lb-src-note"><i class="fas fa-info-circle"></i> Nama dicetak pada lembar persetujuan & penandatanganan di akhir Laporan Berkelanjutan (PDF), dengan ruang tanda tangan.</p>
                </div>
                <?= $canEdit ? $saveBar(7) : '' ?>
            </section>
        </form>
        </div>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <?php if ($lampiran || ($filled && !$missing)): ?>
                            <button type="button" class="pu-btn pu-btn-primary lb-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                        <?php else: ?>
                            <span class="lb-att-max"><i class="fas fa-lock"></i> Dapat disetujui setelah semua isian lengkap</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger lb-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .lb-nav { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 16px; position: sticky; top: 8px; z-index: 5; }
    .lb-nav a { display: inline-flex; align-items: center; gap: 7px; padding: 7px 14px 7px 8px; border-radius: 999px; background: #fff; border: 1.5px solid var(--bd); color: #334155; font-size: .82rem; font-weight: 700; text-decoration: none; box-shadow: 0 2px 8px rgba(15, 23, 42, .05); }
    .lb-nav a:hover { border-color: #a5b4fc; color: var(--c2); }
    .lb-nav span { display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; background: #eef2ff; color: var(--c2); font-size: .74rem; }
    .pu-card[id^="lb"] { scroll-margin-top: 64px; }
    .lb-hint { font-size: .82rem; color: var(--mut); margin: 0 0 14px; line-height: 1.5; }
    .lb-hint i { color: #f59e0b; }
    .lb-src { background: #fff; color: var(--c2); border: 1.5px solid #a5b4fc; }
    .lb-src:hover { background: #e0e7ff; color: var(--c1); }
    .lb-part { font-size: .95rem; font-weight: 800; color: var(--txt); margin: 26px 0 12px; padding-bottom: 8px; border-bottom: 1.5px dashed var(--bd); display: flex; align-items: center; gap: 9px; }
    .lb-part:first-child { margin-top: 0; }
    .lb-part span { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 8px; background: linear-gradient(135deg, var(--c2), var(--c1)); color: #fff; font-size: .8rem; flex: none; }
    .lb-tbl { margin-bottom: 22px; }
    .lb-h { font-size: .9rem; font-weight: 800; color: var(--txt); margin: 0 0 8px; display: flex; align-items: center; gap: 8px; }
    .lb-h.sub { font-size: .85rem; font-weight: 700; }
    .lb-h span { display: inline-grid; place-items: center; min-width: 24px; height: 24px; padding: 0 5px; border-radius: 7px; background: #eef2ff; color: var(--c2); font-size: .76rem; flex: none; }
    .lb-note { font-size: .74rem; color: var(--mut); font-style: italic; text-align: right; margin: -4px 0 4px; }
    .lb-grid { border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; }
    .lb-row { display: grid; grid-template-columns: minmax(0, 2.6fr) minmax(0, 1fr) repeat(3, minmax(0, 1.1fr)) 40px; gap: 6px; align-items: start; padding: 6px 8px; border-top: 1px solid var(--bd); }
    .lb-grid.nos .lb-row { grid-template-columns: minmax(0, 2.6fr) repeat(3, minmax(0, 1.1fr)) 40px; }
    .lb-headrow { background: #f8fafc; font-size: .74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; padding: 8px; border-top: 0; }
    .lb-headrow .r { text-align: right; padding-right: 12px; }
    .lb-totrow { background: #f5f7ff; align-items: center; font-weight: 800; color: var(--c1); font-size: .86rem; }
    .lb-totrow .lb-k { padding-left: 10px; }
    .lb-totrow .lb-v { text-align: right; padding-right: 11px; font-variant-numeric: tabular-nums; }
    .lb-cell { min-width: 0; }
    .lb-cell .pu-input { padding: 7px 10px; font-size: .86rem; }
    .lb-cell .pu-input[readonly] { background: #f8fafc; }
    .lb-num { text-align: right; font-variant-numeric: tabular-nums; }
    .lb-yr { display: none; }
    .lb-x { display: flex; justify-content: center; }
    .lb-del { width: 36px; height: 36px; padding: 0; border-radius: 9px; }
    .lb-del span { display: none; }
    .lb-del:hover:not(:disabled) { background: #fef2f2; border-color: var(--err); box-shadow: 0 3px 10px rgba(220, 38, 38, .15); }
    .lb-del:focus-visible { outline: 0; box-shadow: 0 0 0 3px rgba(220, 38, 38, .2); }
    .lb-row:hover .lb-del { border-color: #f87171; }
    .lb-err { display: block; color: var(--err); font-size: .7rem; margin-top: 2px; }
    .lb-err:empty { display: none; }
    .lb-cell.err .pu-input { border-color: var(--err); background: #fef2f2; }
    .lb-empty { padding: 12px; color: var(--mut); font-style: italic; font-size: .85rem; }
    .lb-tblerr:empty { display: none; }
    .lb-add { margin-top: 8px; }
    .lb-ket { margin-top: -4px; }
    .lb-read { border: 1.5px solid var(--bd); border-radius: 12px; background: #f8fafc; padding: 12px 16px; font-size: .9rem; line-height: 1.65; overflow-wrap: anywhere; }
    .lb-read.empty { color: var(--mut); font-style: italic; }
    .lb-cols { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: 0 16px; }
    .lb-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .lb-info-i { display: flex; gap: 11px; align-items: flex-start; padding: 11px 14px; border: 1.5px solid var(--bd); border-radius: 12px; background: #f8fafc; min-width: 0; }
    .lb-info-i.wide { grid-column: 1 / -1; }
    .lb-info-i > i { color: var(--c2); margin-top: 3px; width: 16px; text-align: center; }
    .lb-info-i small { display: block; font-size: .72rem; color: var(--mut); font-weight: 600; }
    .lb-info-i b { display: block; font-size: .88rem; color: var(--txt); overflow-wrap: anywhere; }
    .lb-info-i b.empty { color: var(--mut); font-style: italic; font-weight: 500; }
    .lb-src-note { font-size: .76rem; color: var(--mut); margin: 8px 0 16px; }
    .lb-kantor { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .lb-kt { border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; min-width: 0; }
    .lb-kt-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 9px 14px; background: #f8fafc; border-bottom: 1px solid var(--bd); font-size: .86rem; }
    .lb-kt-n { font-size: .74rem; font-weight: 700; color: var(--c2); background: #eef2ff; border-radius: 999px; padding: 2px 10px; white-space: nowrap; }
    .lb-kt-list { margin: 0; padding: 4px 14px 4px 34px; max-height: 260px; overflow-y: auto; }
    .lb-kt-list li { padding: 8px 0; border-bottom: 1px dashed var(--bd); font-size: .84rem; overflow-wrap: anywhere; }
    .lb-kt-list li:last-child { border-bottom: 0; }
    .lb-kt-list li b { display: block; color: var(--txt); }
    .lb-kt-list li span { display: block; color: #475569; }
    .lb-kt-list li i { width: 14px; color: var(--c2); font-size: .75rem; }
    .lb-kt-empty { padding: 12px 14px; font-size: .84rem; color: var(--mut); font-style: italic; }
    .lb-kt-empty.warn { color: #b45309; font-style: normal; font-weight: 600; }
    .lb-row.lb-new { animation: lbIn .25s ease; }
    @keyframes lbIn { from { background: #eef2ff; } to { background: transparent; } }
    .lb-shbox { margin-top: 4px; }
    .lb-sh .lb-row { grid-template-columns: 34px minmax(0, 2.6fr) minmax(0, 1.3fr) minmax(0, .8fr) 40px; }
    .lb-no { text-align: center; padding-top: 9px; font-weight: 700; color: var(--mut); font-size: .82rem; }
    .lb-headrow .lb-no, .lb-sh .lb-headrow > div:first-child { text-align: center; }
    .lb-pct { text-align: right; padding: 9px 11px 0 0; font-variant-numeric: tabular-nums; font-size: .86rem; color: #334155; }
    .lb-sh .lb-totrow .lb-v, .lb-sh .lb-totrow .lb-pct { padding-top: 0; text-align: right; padding-right: 11px; }
    .pd-list { list-style: none; margin: 0; padding: 0; }
    .pd-list .pd-list { margin: 8px 0 0 18px; padding-left: 14px; border-left: 2px dashed #c7d2fe; }
    .pd-list .pd-list:empty { display: none; }
    .pd-node { margin: 0 0 8px; }
    .pd-head { display: flex; align-items: center; gap: 8px; }
    .pd-no { flex: none; min-width: 28px; font-weight: 800; color: var(--c2); text-align: right; font-size: .88rem; }
    .pd-t { flex: 1 1 auto; min-width: 0; padding: 7px 10px; font-size: .88rem; }
    .pd-node[data-depth="1"] > .pd-head .pd-t { font-weight: 700; }
    .pd-tools { display: flex; gap: 4px; flex: none; }
    .pd-btn { height: 34px; min-width: 34px; padding: 0 9px; border: 1.5px solid var(--bd); border-radius: 8px; background: #fff; color: #475569; font-size: .76rem; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 5px; cursor: pointer; transition: background .15s, border-color .15s; }
    .pd-btn:hover { background: #f1f5f9; }
    .pd-btn.on { background: #eef2ff; color: var(--c2); border-color: #a5b4fc; }
    .pd-del { color: var(--err); border-color: #fca5a5; }
    .pd-del:hover { background: #fef2f2; border-color: var(--err); }
    .pd-node:first-child > .pd-head .pd-up, .pd-node:last-child > .pd-head .pd-down { opacity: .35; pointer-events: none; }
    .pd-d { display: block; margin: 6px 0 0 36px; width: calc(100% - 36px); min-height: 70px; resize: vertical; font-size: .86rem; line-height: 1.55; }
    .pd-d[hidden] { display: none; }
    .pd-node.pd-new > .pd-head { animation: lbIn .3s ease; }
    .pd .lb-add { margin-top: 2px; }
    .pd-rl { list-style: none; margin: 0; padding: 0; }
    .pd-rl li { display: flex; gap: 8px; margin: 4px 0; }
    .pd-rl .pd-rl { margin-top: 4px; }
    .pd-rl p { margin: 2px 0 6px; color: #475569; text-align: justify; }
    .tk-grid { display: grid; grid-template-columns: 110px minmax(0, 1fr); gap: 4px 14px; align-items: start; margin-top: 4px; }
    .tk-lbl { font-weight: 700; font-size: .86rem; color: #334155; padding-top: 9px; }
    .tk-lbl::after { content: ' :'; color: var(--mut); }
    .tk-val { padding-top: 9px; font-size: .9rem; }
    .ls { margin-bottom: 6px; }
    .ls-list { list-style: none; margin: 0; padding: 0; }
    .ls-row { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; }
    .ls-row .pu-input { flex: 1 1 auto; min-width: 0; padding: 7px 10px; font-size: .88rem; }
    .ls-no { flex: none; min-width: 24px; font-weight: 800; color: var(--c2); text-align: right; font-size: .86rem; }
    .ls-row:first-child .ls-up, .ls-row:last-child .ls-down { opacity: .35; pointer-events: none; }
    .ls-row.lb-new { animation: lbIn .3s ease; }
    .ls-read { list-style: none; margin: 0; padding: 4px 0 0; font-size: .9rem; }
    .ls-read li { display: flex; gap: 8px; margin-bottom: 4px; }
    .kb { margin-top: 4px; }
    .kb-head, .kb-r { display: grid; grid-template-columns: 30px repeat(3, minmax(0, 1fr)) 34px; gap: 6px; align-items: start; }
    .kb-head { padding: 8px; background: #f8fafc; border: 1.5px solid var(--bd); border-radius: 12px 12px 0 0; font-size: .74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; }
    .kb-groups { border: 1.5px solid var(--bd); border-top: 0; border-radius: 0 0 12px 12px; overflow: hidden; }
    .kb-g { border-top: 1px solid var(--bd); padding: 8px; }
    .kb-g:first-child { border-top: 0; }
    .kb-gh { display: flex; gap: 6px; align-items: center; margin-bottom: 6px; padding: 6px; background: #f5f7ff; border-radius: 9px; }
    .kb-b { flex: 1 1 auto; min-width: 0; font-weight: 700; padding: 7px 10px; font-size: .88rem; }
    .kb-g:first-child .kb-up, .kb-g:last-child .kb-down { opacity: .35; pointer-events: none; }
    .kb-r { padding: 4px 0; }
    .kb-no { text-align: center; padding-top: 9px; font-weight: 700; color: var(--mut); font-size: .84rem; }
    .kb-c { margin: 0; min-width: 0; }
    .kb-c textarea { width: 100%; min-height: 64px; resize: vertical; font-size: .86rem; line-height: 1.5; padding: 7px 10px; }
    .kb-lbl { display: none; }
    .kb-radd { margin: 4px 0 0 36px; }
    .kb-ro-b { font-weight: 700; padding: 8px 10px; background: #f5f7ff; border-radius: 8px; margin: 8px 0 4px; }
    .kb-ro-r { display: grid; grid-template-columns: 30px repeat(3, minmax(0, 1fr)); gap: 10px; padding: 6px 0; border-bottom: 1px dashed var(--bd); font-size: .88rem; }
    .kb-ro-r small { display: block; font-size: .7rem; color: var(--mut); font-weight: 700; }
    .ttd-place { display: grid; grid-template-columns: repeat(2, minmax(0, 260px)); gap: 0 14px; }
    .ttd-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 6px; }
    .ttd-box { border: 1.5px solid var(--bd); border-radius: 12px; padding: 14px; min-width: 0; }
    .ttd-lbl { font-size: .82rem; font-weight: 700; color: #334155; margin-bottom: 5px; display: block; }
    .lb-att.on { border-color: #c7d2fe; background: linear-gradient(180deg, #f5f7ff, #fff 60%); }
    .lb-att-file { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1.5px solid #c7d2fe; border-radius: 12px; background: #fff; }
    .lb-att-file > i { font-size: 1.8rem; color: #dc2626; }
    .lb-att-file > div { flex: 1; min-width: 0; }
    .lb-att-file b { display: block; color: var(--txt); }
    .lb-att-file small { color: var(--mut); }
    .lb-att-note { font-size: .84rem; color: #475569; margin: 10px 0 0; line-height: 1.5; }
    .lb-att-note i { color: var(--ok); }
    .lb-att-up { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; }
    .lb-att-pick { cursor: pointer; max-width: 100%; }
    .lb-att-pick span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 260px; }
    .lb-att-max { color: var(--mut); font-size: .76rem; }
    .lb-att-toggle { margin: 0 0 16px; }
    .lb-gen .pu-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .lb-gen-badge { padding: 4px 12px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .76rem; font-weight: 700; }
    .lb-gen.ok .lb-gen-badge { background: #dbeafe; color: var(--c2); }
    .lb-warn-i { color: #d97706 !important; }
    .lb-chk { list-style: none; margin: 12px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); align-items: start; gap: 8px; }
    .lb-chk li { padding: 9px 12px; border: 1.5px solid #fde68a; border-radius: 12px; background: #fffbeb; min-width: 0; }
    .lb-chk li.ok { border-color: #c7d2fe; background: #f5f7ff; }
    .lb-chk-go { display: flex; align-items: center; gap: 8px; color: var(--txt); text-decoration: none; font-size: .84rem; }
    .lb-chk-go:hover { color: var(--c2); text-decoration: none; }
    .lb-chk-go span { flex: none; display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; background: #fde68a; color: #92400e; font-size: .72rem; font-weight: 700; }
    .lb-chk li.ok .lb-chk-go span { background: var(--c2); color: #fff; }
    .lb-chk small { display: block; margin: 4px 0 0 30px; color: #92400e; font-size: .74rem; line-height: 1.4; overflow-wrap: anywhere; }
    .lb-att-toggle[aria-expanded="true"] i { transform: rotate(180deg); }
    @media (max-width: 767px) {
        .kb-head { display: none; }
        .kb-groups { border-top: 1.5px solid var(--bd); border-radius: 12px; }
        .kb-r { grid-template-columns: 24px minmax(0, 1fr) 34px; padding: 8px 0; border-bottom: 1px dashed var(--bd); }
        .kb-r .kb-no { grid-row: 1 / 4; }
        .kb-c { grid-column: 2; }
        .kb-r .kb-rdel { grid-column: 3; grid-row: 1; }
        .kb-lbl { display: block; font-size: .7rem; font-weight: 700; color: var(--mut); margin-bottom: 2px; }
        .kb-radd { margin-left: 0; }
        .kb-ro-r { grid-template-columns: 24px minmax(0, 1fr); }
        .kb-ro-r > div { grid-column: 2; }
        .ttd-place, .ttd-grid { grid-template-columns: minmax(0, 1fr); }
        .tk-grid { grid-template-columns: minmax(0, 1fr); gap: 2px; }
        .tk-lbl { padding-top: 4px; }
        .ls-row .pd-btn.ls-up, .ls-row .pd-btn.ls-down { display: none; }
        .lb-sh .lb-row { grid-template-columns: 26px minmax(0, 1fr) minmax(0, 1fr) 36px; }
        .lb-sh .lb-no { grid-column: 1; grid-row: 1 / 3; }
        .lb-sh .lb-k, .lb-sh .lb-totrow .lb-k { grid-column: 2 / 4; grid-row: 1; }
        .lb-sh .lb-x { grid-column: 4; grid-row: 1; }
        .lb-sh .lb-v { grid-column: 2; grid-row: 2; }
        .lb-sh .lb-pct { grid-column: 3; grid-row: 2; padding-top: 0; }
        .lb-sh .lb-totrow .lb-v, .lb-sh .lb-totrow .lb-pct { padding-right: 0; }
        .pd-head { flex-wrap: wrap; }
        .pd-t { flex: 1 1 calc(100% - 40px); }
        .pd-tools { width: 100%; padding-left: 36px; flex-wrap: wrap; }
        .pd-list .pd-list { margin-left: 8px; padding-left: 10px; }
        .pd-d { margin-left: 0; width: 100%; }
        .lb-headrow { display: none; }
        .lb-row, .lb-grid.nos .lb-row { grid-template-columns: repeat(3, minmax(0, 1fr)) 36px; padding: 10px; gap: 6px 8px; }
        .lb-k { grid-column: 1 / 3; } .lb-s { grid-column: 3 / 4; } .lb-x { grid-column: 4; grid-row: 1; }
        .lb-grid.nos .lb-k, .lb-totrow .lb-k { grid-column: 1 / 4; }
        .lb-v { grid-row: 2; } .lb-v[data-c="0"] { grid-column: 1; } .lb-v[data-c="1"] { grid-column: 2; } .lb-v[data-c="2"] { grid-column: 3; }
        .lb-yr { display: block; font-size: .68rem; font-weight: 700; color: var(--mut); margin: 0 0 2px; text-align: right; }
        .lb-src, .pu-card-head .pu-card-tools { width: 100%; }
        .lb-cols, .lb-info, .lb-kantor { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 400px) {
        .lb-sh .lb-row { grid-template-columns: 22px minmax(0, 1fr) minmax(0, 1fr); }
        .lb-sh .lb-k, .lb-sh .lb-totrow .lb-k { grid-column: 2 / 4; grid-row: 1; }
        .lb-sh .lb-v { grid-column: 2; grid-row: 2; }
        .lb-sh .lb-pct { grid-column: 3; grid-row: 2; }
        .lb-sh .lb-x { grid-column: 2 / 4; grid-row: 3; }
        .pd-tools { padding-left: 0; }
        .lb-row, .lb-grid.nos .lb-row { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .lb-k { grid-column: 1 / 4; } .lb-s { grid-column: 1 / 3; grid-row: 2; } .lb-x { grid-column: 3; grid-row: 2; justify-content: stretch; }
        .lb-v { grid-row: 3; }
        .lb-grid.nos .lb-k { grid-column: 1 / 3; } .lb-grid.nos .lb-x { grid-row: 1; }
        .lb-grid.nos .lb-v, .lb-totrow .lb-v { grid-row: 2; }
        .lb-totrow .lb-x { display: none; }
        .lb-x .lb-del { width: 100%; padding: 0 10px; gap: 6px; font-size: .8rem; }
        .lb-x .lb-del span { display: inline; }
    }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('laporanberkelanjutan'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, MAX_ROWS = <?= M::MAX_ROWS ?>, PREFILL = <?= $prefill ? 'true' : 'false' ?>, leaving = false;
            var $ = function (id) { return document.getElementById(id); };
            var form = $('lbForm');

            function toast(msg, err) { var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
            function json(r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); }
            function post(path, fd) {
                fd.set(csrf.name, csrf.value);
                return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(json).then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
            }
            function reloadSoon() { leaving = true; setTimeout(function () { location.reload(); }, 700); }
            function busy(btn) { var o = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; return function () { btn.disabled = false; btn.innerHTML = o; }; }

            // ---------------- angka format Indonesia + baris Jumlah
            function parse(s) { // "5.787,5" -> 5787.5 | NaN | null (kosong)
                s = String(s).replace(/\s/g, ''); if (s === '' || s === '-') return null;
                if (!/^-?[\d.]*(,\d*)?$/.test(s)) return NaN;
                return parseFloat(s.replace(/\./g, '').replace(',', '.'));
            }
            function fmt(n) { return n === null || isNaN(n) ? '' : n.toLocaleString('id-ID', { maximumFractionDigits: 2 }); }
            function totals(box) {
                var tr = box && box.querySelector('.lb-totrow'); if (!tr) return;
                [0, 1, 2].forEach(function (c) {
                    var sum = 0, any = false;
                    box.querySelectorAll('.lb-body [data-c="' + c + '"] input').forEach(function (el) { var n = parse(el.value); if (n !== null && !isNaN(n)) { sum += n; any = true; } });
                    tr.querySelector('[data-tot="' + c + '"]').textContent = any ? fmt(sum) + (tr.dataset.suffix || '') : '-';
                });
            }
            document.querySelectorAll('.lb-tbl').forEach(totals);

            document.querySelectorAll('.lb-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Laporan Berkelanjutan?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            // ---------------- Lampiran PDF (unggah / ganti / hapus) & tampil-sembunyi formulir
            var tg = $('lbFormToggle');
            if (tg) tg.addEventListener('click', function () {
                var w = $('lbFormWrap'), open = w.hidden; w.hidden = !open; tg.setAttribute('aria-expanded', open ? 'true' : 'false');
                tg.lastChild.textContent = open ? ' Sembunyikan isian formulir' : ' Tampilkan isian formulir (tidak aktif karena PDF terlampir)';
            });
            var attFile = $('lbAttFile'), attUp = $('lbAttUp'), attDel = $('lbAttDel'), MAXKB = <?= M::PDF_MAX_KB ?>;
            if (attFile) {
                attFile.addEventListener('change', function () {
                    var f = attFile.files[0];
                    if (f && f.size > MAXKB * 1024) { toast('Ukuran file maksimal ' + (MAXKB / 1024) + ' MB.', true); attFile.value = ''; f = null; }
                    if (f && !/\.pdf$/i.test(f.name)) { toast('File harus berformat PDF.', true); attFile.value = ''; f = null; }
                    $('lbAttName').textContent = f ? f.name : 'Pilih file PDF';
                    attUp.disabled = !f;
                });
                attUp.addEventListener('click', function () {
                    var f = attFile.files[0]; if (!f) return;
                    if (!confirm('Unggah PDF Laporan Berkelanjutan?\n\nFormulir 1–7 tidak lagi diisi (isian lama tetap tersimpan) dan PDF digabung ke Dokumen Pendukung.')) return;
                    var done = busy(attUp), fd = new FormData(); fd.set('pdf', f);
                    post('uploadpdf', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah, file belum terunggah.', true); done(); });
                });
            }
            if (attDel) attDel.addEventListener('click', function () {
                if (!confirm('Hapus PDF Laporan Berkelanjutan?\n\nFormulir 1–7 dapat diisi kembali dan PDF tidak lagi digabung ke Dokumen Pendukung.')) return;
                var done = busy(attDel);
                post('hapuspdf', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            if (!CAN_EDIT) return;

            var timer, SECS = [].slice.call(form.querySelectorAll('.lb-sec[data-bagian]'));

            // ---------------- baris
            function renumber(box) {
                var t = box.dataset.tbl;
                box.querySelectorAll('.lb-body [data-row]').forEach(function (row, i) {
                    row.querySelectorAll('input').forEach(function (el) { el.name = el.name.replace(/^[^[]+\[\d+\]/, t + '[' + i + ']'); });
                });
                box.querySelector('.lb-add').disabled = box.querySelectorAll('.lb-body [data-row]').length >= MAX_ROWS;
            }
            document.querySelectorAll('.lb-tbl').forEach(function (box) {
                renumber(box);
                box.querySelector('.lb-add').addEventListener('click', function () {
                    var body = box.querySelector('.lb-body');
                    if (body.children.length >= MAX_ROWS) return toast('Maksimal ' + MAX_ROWS + ' baris.', true);
                    body.insertAdjacentHTML('beforeend', box.querySelector('.lb-tpl').innerHTML);
                    var row = body.lastElementChild; row.classList.add('lb-new');
                    renumber(box); setDirty(); row.querySelector('input').focus();
                });
                box.addEventListener('click', function (e) {
                    var b = e.target.closest('.lb-del'); if (!b) return;
                    var row = b.closest('[data-row]'), filled = Array.prototype.some.call(row.querySelectorAll('input'), function (el) { return el.value.trim() !== ''; });
                    if (filled && !confirm('Hapus baris ini?')) return;
                    row.remove(); renumber(box); totals(box); setDirty();
                });
            });

            // ---------------- penghitung karakter
            form.querySelectorAll('textarea[data-max]').forEach(function (ta) {
                var cnt = ta.parentNode.querySelector('.pu-count'), max = +ta.dataset.max;
                function upd() { var n = ta.value.length; cnt.textContent = n.toLocaleString('id-ID') + ' / ' + max.toLocaleString('id-ID'); cnt.className = 'pu-count' + (n >= max ? ' max' : n > max * .9 ? ' warn' : ''); }
                ta.addEventListener('input', upd); upd();
            });

            // ---------------- C.3 Persentase Kepemilikan Saham
            var shBox = form.querySelector('.lb-shbox'), shBody = shBox.querySelector('.lb-body');
            function shFilled() { return [].some.call(shBody.querySelectorAll('input'), function (el) { return el.value.trim() !== ''; }); }
            function shTotals() {
                var vals = [], sum = 0;
                shBody.querySelectorAll('[data-row]').forEach(function (row) { var n = parse(row.querySelector('[data-c="v"] input').value); n = n === null || isNaN(n) ? null : n; vals.push(n); if (n !== null) sum += n; });
                shBody.querySelectorAll('[data-pct]').forEach(function (b, i) { b.textContent = vals[i] !== null && sum > 0 ? (vals[i] / sum * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%' : '-'; });
                $('shTot').textContent = sum > 0 ? fmt(sum) : '-';
                $('shPct').textContent = sum > 0 ? '100,00%' : '-';
            }
            function shSync() {
                var rows = shBody.querySelectorAll('[data-row]');
                rows.forEach(function (row, i) {
                    row.querySelector('.lb-no').textContent = i + 1;
                    row.querySelectorAll('input').forEach(function (el) { el.name = el.name.replace(/^saham\[\d+\]/, 'saham[' + i + ']'); });
                });
                $('shAdd').disabled = rows.length >= <?= M::MAX_SAHAM ?>;
                shTotals();
            }
            $('shAdd').addEventListener('click', function () {
                shBody.insertAdjacentHTML('beforeend', $('shTpl').innerHTML);
                var row = shBody.lastElementChild; row.classList.add('lb-new'); shSync(); setDirty(); row.querySelector('input').focus();
            });
            shBody.addEventListener('click', function (e) {
                var b = e.target.closest('.lb-del'); if (!b) return;
                var row = b.closest('[data-row]');
                if ([].some.call(row.querySelectorAll('input'), function (el) { return el.value.trim() !== ''; }) && !confirm('Hapus pemegang saham ini?')) return;
                row.remove(); shSync(); setDirty();
            });
            shSync();

            // ---------------- Pohon isian (3.D Produk dan Layanan, 4.C Strategi Pencapaian Target) -> JSON di input tersembunyi
            function alpha(i) { var s = ''; for (i++; i > 0; i = Math.floor((i - 1) / 26)) s = String.fromCharCode(97 + (i - 1) % 26) + s; return s; }
            function treeNo(depth, i) { return depth === 1 ? (i + 1) + '.' : depth === 2 ? alpha(i) + ')' : (i + 1) + ')'; }
            form.querySelectorAll('.tr').forEach(function (box) {
                var root = box.querySelector('.pd-root'), data = box.querySelector('.tr-data'), MAXD = +box.dataset.max;
                function read(list) {
                    return [].filter.call(list.children, function (li) { return li.classList.contains('pd-node'); }).map(function (li, i) {
                        var depth = +li.dataset.depth, sub = li.querySelector(':scope > .pd-list');
                        li.querySelector(':scope > .pd-head .pd-no').textContent = treeNo(depth, i);
                        return { t: li.querySelector(':scope > .pd-head .pd-t').value, d: li.querySelector(':scope > .pd-d').value, c: sub ? read(sub) : [] };
                    });
                }
                function sync() { data.value = JSON.stringify(read(root)); }
                function append(list, depth) {
                    list.insertAdjacentHTML('beforeend', box.querySelector('.tr-tpl[data-depth="' + depth + '"]').innerHTML);
                    var li = list.lastElementChild; li.classList.add('pd-new'); sync(); setDirty(); li.querySelector('.pd-t').focus();
                }
                box.querySelector('.tr-add').addEventListener('click', function () { append(root, 1); });
                root.addEventListener('input', sync);
                root.addEventListener('click', function (e) {
                    var b = e.target.closest('.pd-btn'); if (!b) return;
                    var li = b.closest('.pd-node'), depth = +li.dataset.depth;
                    if (b.classList.contains('pd-desc')) {
                        var ta = li.querySelector(':scope > .pd-d');
                        if (ta.hidden) { ta.hidden = false; b.classList.add('on'); ta.focus(); return; }
                        if (ta.value.trim() !== '' && !confirm('Sembunyikan dan hapus deskripsi ini?')) return;
                        ta.value = ''; ta.hidden = true; b.classList.remove('on');
                    } else if (b.classList.contains('pd-sub') && depth < MAXD) {
                        return append(li.querySelector(':scope > .pd-list'), depth + 1);
                    } else if (b.classList.contains('pd-up') && li.previousElementSibling) {
                        li.parentNode.insertBefore(li, li.previousElementSibling);
                    } else if (b.classList.contains('pd-down') && li.nextElementSibling) {
                        li.parentNode.insertBefore(li.nextElementSibling, li);
                    } else if (b.classList.contains('pd-del')) {
                        var filled = [].some.call(li.querySelectorAll('.pd-t, .pd-d'), function (el) { return el.value.trim() !== ''; });
                        if (filled && !confirm('Hapus "' + (li.querySelector('.pd-t').value || 'butir ini') + '"' + (li.querySelector('.pd-node') ? ' beserta sub-butirnya' : '') + '?')) return;
                        li.remove();
                    } else return;
                    sync(); setDirty();
                });
                sync();
            });

            // ---------------- 5. Daftar Anggota / Tugas (tk_x[])
            function lsNo(style, i) { return style === 'alpha' ? alpha(i) + '.' : (i + 1) + '.'; }
            form.querySelectorAll('.ls').forEach(function (box) {
                var list = box.querySelector('.ls-list'), add = box.querySelector('.ls-add'), MAXI = +box.dataset.max;
                function sync() {
                    var rows = list.querySelectorAll('.ls-row');
                    rows.forEach(function (r, i) { r.querySelector('.ls-no').textContent = lsNo(box.dataset.style, i); });
                    add.disabled = rows.length >= MAXI;
                }
                add.addEventListener('click', function () {
                    list.insertAdjacentHTML('beforeend', box.querySelector('.ls-tpl').innerHTML);
                    var r = list.lastElementChild; r.classList.add('lb-new'); sync(); setDirty(); r.querySelector('input').focus();
                });
                list.addEventListener('click', function (e) {
                    var b = e.target.closest('.pd-btn'); if (!b) return;
                    var r = b.closest('.ls-row');
                    if (b.classList.contains('ls-up') && r.previousElementSibling) list.insertBefore(r, r.previousElementSibling);
                    else if (b.classList.contains('ls-down') && r.nextElementSibling) list.insertBefore(r.nextElementSibling, r);
                    else if (b.classList.contains('ls-del')) { if (r.querySelector('input').value.trim() !== '' && !confirm('Hapus butir ini?')) return; r.remove(); }
                    else return;
                    sync(); setDirty();
                });
                list.addEventListener('keydown', function (e) { // Enter = tambah butir berikutnya
                    if (e.key === 'Enter' && e.target.matches('.ls-row input')) { e.preventDefault(); if (!add.disabled) add.click(); }
                });
                sync();
            });

            // ---------------- 6.A Tabel Kegiatan Membangun Budaya Keberlanjutan (per bidang) -> JSON
            var kbBox = form.querySelector('.kb');
            if (kbBox) {
                var kbGroups = kbBox.querySelector('.kb-groups'), kbData = kbBox.querySelector('.kb-data');
                var kbSync = function () {
                    kbData.value = JSON.stringify([].map.call(kbGroups.querySelectorAll('.kb-g'), function (g) {
                        return {
                            b: g.querySelector('.kb-b').value,
                            r: [].map.call(g.querySelectorAll('.kb-r'), function (r, i) {
                                r.querySelector('.kb-no').textContent = i + 1;
                                return { c: r.querySelector('[data-k="c"]').value, s: r.querySelector('[data-k="s"]').value, t: r.querySelector('[data-k="t"]').value };
                            })
                        };
                    }));
                };
                kbBox.querySelector('.kb-gadd').addEventListener('click', function () {
                    kbGroups.insertAdjacentHTML('beforeend', kbBox.querySelector('.kb-tpl-g').innerHTML);
                    kbSync(); setDirty(); kbGroups.lastElementChild.querySelector('.kb-b').focus();
                });
                kbGroups.addEventListener('input', kbSync);
                kbGroups.addEventListener('click', function (e) {
                    var b = e.target.closest('.pd-btn'); if (!b) return;
                    var g = b.closest('.kb-g'), filled = function (el) { return [].some.call(el.querySelectorAll('input, textarea'), function (x) { return x.value.trim() !== ''; }); };
                    if (b.classList.contains('kb-radd')) {
                        g.querySelector('.kb-rows').insertAdjacentHTML('beforeend', kbBox.querySelector('.kb-tpl-r').innerHTML);
                        kbSync(); setDirty(); g.querySelector('.kb-rows').lastElementChild.querySelector('textarea').focus(); return;
                    } else if (b.classList.contains('kb-rdel')) {
                        var r = b.closest('.kb-r'); if (filled(r) && !confirm('Hapus baris kegiatan ini?')) return; r.remove();
                    } else if (b.classList.contains('kb-gdel')) {
                        if (filled(g) && !confirm('Hapus bidang "' + (g.querySelector('.kb-b').value || 'ini') + '" beserta seluruh barisnya?')) return; g.remove();
                    } else if (b.classList.contains('kb-up') && g.previousElementSibling) {
                        kbGroups.insertBefore(g, g.previousElementSibling);
                    } else if (b.classList.contains('kb-down') && g.nextElementSibling) {
                        kbGroups.insertBefore(g.nextElementSibling, g);
                    } else return;
                    kbSync(); setDirty();
                });
                kbSync();
            }

            // ---------------- perubahan per bagian
            function fields(sec) { // isian bernama milik satu bagian (yang aktif)
                var fd = new FormData();
                sec.querySelectorAll('[name]').forEach(function (el) { if (!el.disabled && el.name) fd.append(el.name, el.value); });
                return fd;
            }
            function ser(sec) { return new URLSearchParams(fields(sec)).toString(); }
            SECS.forEach(function (sec) { sec._snap = PREFILL ? '' : ser(sec); });
            function isDirty(sec) { return ser(sec) !== sec._snap; }
            function setDirty() {
                SECS.forEach(function (sec) {
                    var el = sec.querySelector('.pu-dirty'); if (!el) return;
                    var d = isDirty(sec);
                    el.classList.toggle('on', d);
                    el.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan';
                });
            }
            setDirty();
            function clearErr(w) { if (w && w.classList.contains('err')) { w.classList.remove('err'); var m = w.querySelector('.lb-err, [data-msg]'); if (m) m.textContent = ''; } }
            form.addEventListener('input', function (e) {
                var el = e.target;
                if (el.classList.contains('lb-num')) { el.value = el.value.replace(/[^\d.,-]/g, ''); totals(el.closest('.lb-tbl')); if (el.closest('.lb-shbox')) shTotals(); }
                if (el.closest('.lb-count')) el.value = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 4);
                clearErr(el.closest('.lb-cell')); clearErr(el.closest('.pu-field'));
                clearTimeout(timer); timer = setTimeout(setDirty, 150);
            });
            form.addEventListener('focusout', function (e) {
                var el = e.target; if (!el.classList.contains('lb-num')) return;
                var n = parse(el.value); if (n !== null && !isNaN(n)) { el.value = fmt(n); setDirty(); }
            });

            // ---------------- ambil dari data laporan (hanya sel kosong, dalam kartu tombol)
            function fill(card, items) {
                var n = 0;
                card.querySelectorAll('.lb-tbl').forEach(function (box) {
                    var list = items[box.dataset.scope] || {};
                    box.querySelectorAll('.lb-body [data-row]').forEach(function (row) {
                        var ket = row.querySelector('[data-c="k"] input').value.toLowerCase(), s = row.querySelector('[data-c="s"] input'), sat = s ? s.value.toLowerCase() : '';
                        Object.keys(list).some(function (key) {
                            if (ket.indexOf(key) < 0) return false;
                            var it = list[key], div = 1;
                            if (it.type === 'rp') div = /miliar/.test(sat) ? 1e9 : /juta/.test(sat) ? 1e6 : /ribu/.test(sat) ? 1e3 : 1;
                            [0, 1, 2].forEach(function (c) {
                                var el = row.querySelector('[data-c="' + c + '"] input');
                                if (el.value.trim() !== '' || it.v[c] === null) return;
                                el.value = fmt(it.type === 'pct' ? parseFloat(it.v[c]) : Math.round(parseFloat(it.v[c]) / div)); n++;
                            });
                            return true;
                        });
                    });
                    totals(box);
                });
                // 7. Lembar penandatanganan: nama dari Data Pengurus (hanya isian kosong)
                if (items.pengurus && card.querySelector('[name="ttd_dirut"]')) {
                    var P = items.pengurus, low = function (s) { return String(s || '').toLowerCase(); };
                    var one = function (name, test) { var el = card.querySelector('[name="' + name + '"]'), p = P.filter(function (x) { return test(low(x.jabatan)); })[0]; if (el && el.value.trim() === '' && p) { el.value = p.nama; n++; } };
                    var many = function (col, test) {
                        var box = card.querySelector('.ls[data-f="' + col + '"]'); if (!box) return;
                        if ([].some.call(box.querySelectorAll('.ls-row input'), function (el) { return el.value.trim() !== ''; })) return;
                        box.querySelector('.ls-list').innerHTML = '';
                        P.filter(function (x) { return test(low(x.jabatan)); }).forEach(function (x) {
                            box.querySelector('.ls-add').click(); var ins = box.querySelectorAll('.ls-row input'); ins[ins.length - 1].value = x.nama; n++;
                        });
                    };
                    one('ttd_dirut', function (j) { return /direktur utama|presiden direktur/.test(j); });
                    one('ttd_komut', function (j) { return /komisaris utama|presiden komisaris/.test(j); });
                    many('ttd_direktur', function (j) { return /direktur/.test(j) && !/utama|presiden/.test(j); });
                    many('ttd_komisaris', function (j) { return /komisaris/.test(j) && !/utama|presiden/.test(j); });
                }
                // Pemegang saham: hanya bila tabel masih kosong
                var sh = card.querySelector('.lb-shbox');
                if (sh && items.saham && items.saham.length && !shFilled()) {
                    var body = sh.querySelector('.lb-body'); body.innerHTML = '';
                    items.saham.forEach(function (r) {
                        body.insertAdjacentHTML('beforeend', $('shTpl').innerHTML);
                        var row = body.lastElementChild;
                        row.querySelector('[data-c="n"] input').value = r.n;
                        row.querySelector('[data-c="v"] input').value = r.v === '' ? '' : fmt(parseFloat(r.v));
                        n++;
                    });
                    shSync();
                }
                return n;
            }
            form.querySelectorAll('.lb-src').forEach(function (b) {
                b.addEventListener('click', function () {
                    var done = busy(b), card = b.closest('.lb-sec');
                    fetch(BASE + '/sumber', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(json).then(function (j) {
                        if (!j.ok) return toast(j.message || 'Data gagal diambil.', true);
                        var n = fill(card, j.items || {});
                        setDirty();
                        toast(n ? n + ' nilai diisi dari data laporan. Periksa lalu klik Simpan.' : 'Tidak ada sel kosong yang dapat diisi dari data laporan.', !n);
                    }).catch(function () { toast('Koneksi bermasalah.', true); }).then(done);
                });
            });

            // ---------------- simpan (per bagian; Ctrl+S = semua bagian yang berubah)
            function save(secs, btn) {
                if (!secs.length) return toast('Tidak ada perubahan.');
                var done = btn ? busy(btn) : function () { }, scope = secs.length === 1 ? secs[0] : form;
                scope.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); });
                scope.querySelectorAll('.lb-err, [data-msg]').forEach(function (n) { n.textContent = ''; });
                var fd = new FormData();
                secs.forEach(function (sec) { fields(sec).forEach(function (v, k) { fd.append(k, v); }); });
                fd.set('bagian', secs.length === 1 ? secs[0].dataset.bagian : 'all');
                post('save', fd).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) {
                        var first = null;
                        Object.keys(j.errors || {}).forEach(function (k) {
                            var p = k.split('.'), w;
                            if (p.length === 3) {
                                var row = form.querySelectorAll('[data-tbl="' + p[0] + '"] .lb-body [data-row]')[+p[1]];
                                w = row && row.querySelector('[data-c="' + p[2] + '"]');
                                if (w) { w.classList.add('err'); w.querySelector('.lb-err').textContent = j.errors[k]; }
                            } else {
                                w = form.querySelector('[data-f="' + k + '"]') || form.querySelector('[data-msg="' + k + '"]');
                                if (w) { w.classList.add('err'); (w.querySelector('[data-msg]') || w).textContent = j.errors[k]; }
                            }
                            first = first || w;
                        });
                        if (first) first.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        return;
                    }
                    secs.forEach(function (sec) { sec._snap = ser(sec); }); setDirty();
                    if (j.reload) {
                        // Muat ulang untuk memperbarui status persetujuan — kecuali masih ada bagian lain yang belum disimpan
                        if (SECS.some(isDirty)) toast('Bagian lain masih ada perubahan. Simpan bagian tersebut; status persetujuan diperbarui saat halaman dimuat ulang.');
                        else reloadSoon();
                    }
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            }
            form.querySelectorAll('.lb-save').forEach(function (b) {
                b.addEventListener('click', function () { save([b.closest('.lb-sec')], b); });
            });
            form.addEventListener('submit', function (e) { e.preventDefault(); });
            document.querySelectorAll('.lb-gen-btn').forEach(function (a) {
                a.addEventListener('click', function (e) { if (SECS.some(isDirty) && !confirm('Ada perubahan yang belum disimpan. PDF dibuat dari data tersimpan. Lanjutkan?')) e.preventDefault(); });
            });
            document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(SECS.filter(isDirty), null); } });
            window.addEventListener('beforeunload', function (e) { if (!leaving && SECS.some(isDirty)) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => 'Laporanberkelanjutan']) ?>
<?php endif; ?>
