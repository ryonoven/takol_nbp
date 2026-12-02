<?php
/**
 * Pelaporan Tahunan — daftar bagian per kelompok (gaya transparansi.css, pu-*).
 * Variabel: $judul, $namabpr, $periode_tahun, $sections, $canGenerate, $warnings, $unreadComments
 */
use App\Models\M_showtahunan;

$roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
$groups = [];
foreach ($sections as $s) {
    $groups[$s['group'] ?? 'lain'][] = $s;
}
$total = count($sections);
$done = count(array_filter($sections, static fn($s) => $s['approved']));
$pct = $total ? (int) round($done / $total * 100) : 0;
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = static function (?string $at) use ($bulan): string {
    if (!$at || !($t = strtotime($at))) {
        return '';
    }
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y H:i', $t);
};
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">

<div class="container-fluid pu st">
    <a href="<?= base_url('Periodetahunan') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Halaman periode</a>

    <?php if ($m = session()->getFlashdata('message')): ?>
        <div class="alert alert-success mt-3"><?= esc($m) ?></div>
    <?php endif; ?>
    <?php foreach (['err', 'error'] as $k): ?>
        <?php if ($m = session()->getFlashdata($k)): ?>
            <div class="alert alert-danger mt-3"><?= esc($m) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Laporan Tahunan BPR</span>
            <h1 class="pu-title"><?= esc($judul) ?></h1>
            <div class="pu-meta">
                <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode_tahun) ?></span>
            </div>
        </div>
        <div class="st-progress" aria-label="Progres persetujuan">
            <svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="15.9" class="bg"/><circle cx="18" cy="18" r="15.9" class="fg" stroke-dasharray="<?= $pct ?> 100"/></svg>
            <div><b><?= $done ?>/<?= $total ?></b><small>bagian selesai</small></div>
        </div>
    </header>

    <?php if (empty($namabpr)): ?>
        <div class="pu-note warn"><i class="fas fa-exclamation-triangle"></i> Informasi BPR belum lengkap. <a href="<?= base_url('infobpr') ?>">Lengkapi nama dan sandi BPR</a>.</div>
    <?php endif; ?>

    <?php $gi = 0; foreach (M_showtahunan::GROUPS as $gkey => [$gtitle, $gicon, $gcolor]):
        if (empty($groups[$gkey])) {
            continue;
        }
        $items = $groups[$gkey];
        $gdone = count(array_filter($items, static fn($s) => $s['approved'])); ?>
        <section class="pu-card st-group" style="--g: <?= $gcolor ?>;">
            <div class="pu-card-head">
                <h2><span class="st-roman"><?= $roman[$gi++] ?>.</span> <?= esc($gtitle) ?></h2>
                <span class="st-gcount <?= $gdone === count($items) ? 'ok' : '' ?>"><i class="fas <?= $gdone === count($items) ? 'fa-check-circle' : $gicon ?>"></i> <?= $gdone ?>/<?= count($items) ?> selesai</span>
            </div>
            <div class="st-items">
                <?php foreach ($items as $s):
                    $n = (int) ($unreadComments[$s['link']] ?? 0);
                    if ($s['approved']) {
                        [$cls, $icon, $text] = ['ok', 'fa-check-circle', esc($s['statusLabel'] ?? 'Disetujui Direktur Utama') . ($s['at'] ? ' pada <b>' . esc($tgl($s['at'])) . '</b>' : '')];
                    } elseif ($s['progress']) {
                        [$cls, $icon, $text] = ['wait', 'fa-hourglass-half', '<b>' . (int) $s['progress'][0] . '/' . (int) $s['progress'][1] . '</b> bagian selesai'];
                    } elseif ($s['filled']) {
                        [$cls, $icon, $text] = ['wait', 'fa-clock', 'Menunggu persetujuan Direktur Utama'];
                    } else {
                        [$cls, $icon, $text] = ['none', 'fa-circle', ($s['via'] ?? '') === 'dokumenpendukung' ? 'Dokumen belum lengkap' : 'Belum diisi'];
                    } ?>
                    <a class="st-item" href="<?= base_url($s['link']) ?>">
                        <span class="st-code"><?= esc($s['code']) ?></span>
                        <span class="st-body">
                            <span class="st-name"><?= esc($s['name']) ?></span>
                            <span class="st-status <?= $cls ?>"><i class="fas <?= $icon ?>"></i> <span><?= $text ?></span></span>
                        </span>
                        <?php if ($n): ?><span class="st-new" title="Komentar belum dibaca"><i class="fas fa-comment-dots"></i> <?= $n ?></span><?php endif; ?>
                        <i class="fas fa-chevron-right st-go" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="pu-card st-export">
        <div class="pu-card-body">
            <?php if ($warnings): ?>
                <div class="pu-note warn"><i class="fas fa-lock"></i> <span><b><?= $canGenerate ? 'Perhatian:' : 'Export terkunci.' ?></b>
                    <?php foreach ($warnings as $w): ?> <?= esc($w) ?><?php endforeach; ?></span></div>
            <?php else: ?>
                <div class="pu-note ok"><i class="fas fa-check-circle"></i> Seluruh bagian wajib telah disetujui Direktur Utama. File siap di-export.</div>
            <?php endif; ?>
            <p class="st-hint">Cek kembali seluruh data, pastikan informasi BPR dan data yang diperlukan telah terisi dengan benar.</p>
            <div class="text-center">
                <?php if ($canGenerate): ?>
                    <a href="<?= base_url('Showtahunan/exportAllToZip') ?>" class="pu-btn pu-btn-primary st-zip" data-export-zip
                        data-stages='[[0,"Memeriksa persetujuan Direktur Utama…"],[12,"Membuat TXT laporan tahunan…"],[30,"Membuat PDF laporan tahunan…"],[62,"Membuat TXT Laporan Transparansi…"],[82,"Mengemas file ZIP…"]]'>
                        <i class="fas fa-file-archive"></i> Export Pelaporan APOLO OJK (.ZIP)
                    </a>
                <?php else: ?>
                    <span class="pu-btn st-zip disabled" aria-disabled="true"><i class="fas fa-lock"></i> Export Pelaporan APOLO OJK (.ZIP)</span>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url('asset/js/export-zip.js') ?>?v=<?= @filemtime(FCPATH . 'asset/js/export-zip.js') ?>" defer></script>

<style>
    .st-progress { display: flex; align-items: center; gap: 12px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.25); border-radius: 14px; padding: 10px 16px; color: #fff; }
    .st-progress svg { width: 52px; height: 52px; transform: rotate(-90deg); }
    .st-progress circle { fill: none; stroke-width: 3.6; }
    .st-progress .bg { stroke: rgba(255,255,255,.22); }
    .st-progress .fg { stroke: #34d399; stroke-linecap: round; }
    .st-progress b { display: block; font-size: 1.25rem; line-height: 1.1; }
    .st-progress small { font-size: .74rem; opacity: .85; }

    .st-group { border-top: 4px solid var(--g); overflow: hidden; }
    .st-roman { color: var(--g); font-weight: 800; }
    .st-gcount { font-size: .76rem; font-weight: 700; color: var(--mut); background: #f1f5f9; border-radius: 999px; padding: 4px 10px; white-space: nowrap; }
    .st-gcount.ok { color: var(--ok); background: var(--okbg); }
    .st-gcount i { color: var(--g); } .st-gcount.ok i { color: var(--ok); }

    .st-items { display: grid; grid-template-columns: 1fr 1fr; }
    .st-item { display: flex; align-items: center; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--bd); color: var(--txt); text-decoration: none !important; transition: background .15s; min-width: 0; }
    .st-item:nth-child(odd) { border-right: 1px solid var(--bd); }
    .st-item:hover { background: color-mix(in srgb, var(--g) 6%, white); color: var(--txt); }
    .st-item:hover .st-go { transform: translateX(3px); color: var(--g); }
    .st-code { flex: 0 0 auto; font-size: .7rem; font-weight: 800; letter-spacing: .02em; color: #fff; background: var(--g); border-radius: 6px; padding: 3px 7px; font-variant-numeric: tabular-nums; }
    .st-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
    .st-name { font-size: .9rem; font-weight: 600; line-height: 1.35; }
    .st-status { font-size: .76rem; display: flex; gap: 5px; align-items: baseline; }
    .st-status.ok { color: var(--ok); } .st-status.wait { color: #b45309; } .st-status.none { color: var(--mut); }
    .st-status.none i { font-size: .5rem; position: relative; top: -1px; }
    .st-new { flex: 0 0 auto; font-size: .72rem; font-weight: 700; color: #fff; background: #ef4444; border-radius: 999px; padding: 3px 8px; }
    .st-go { color: #cbd5e1; transition: transform .15s, color .15s; }

    .st-export .pu-note.ok { background: var(--okbg); color: #065f46; border-color: #a7f3d0; }
    .st-hint { font-size: .8rem; color: var(--mut); text-align: center; margin: 12px 0 14px; }
    .st-zip { padding: 12px 30px; font-size: .95rem; border-radius: 999px; }
    .st-zip.disabled { background: #94a3b8; color: #fff; cursor: not-allowed; }

    @media (max-width: 767px) {
        .st-items { grid-template-columns: 1fr; }
        .st-item:nth-child(odd) { border-right: 0; }
        .st-item { padding: 12px 14px; }
        .st-progress { width: 100%; }
        .st-zip { width: 100%; padding: 12px 16px; }
    }
    @media (prefers-reduced-motion: reduce) { .st-item, .st-go { transition: none; } }
</style>
