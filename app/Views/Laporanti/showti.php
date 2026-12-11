<?php
/**
 * Ringkasan Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS (periode aktif).
 * Variabel: $judul, $judulLengkap, $periode, $namabpr
 */
$isK = ($periode['jenispelaporan'] ?? 'R') === 'K';
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">

<div class="container-fluid pu ti">
    <a href="<?= base_url('Periodeti') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Halaman periode</a>

    <?php if ($m = session()->getFlashdata('message')): ?>
        <div class="alert alert-success mt-3"><?= esc($m) ?></div>
    <?php endif; ?>
    <?php if ($m = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mt-3"><?= esc($m) ?></div>
    <?php endif; ?>

    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Laporan Teknologi Informasi</span>
            <h1 class="pu-title ti-title"><?= esc($judulLengkap) ?></h1>
            <div class="pu-meta">
                <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
                <span class="pu-year"><i class="fas <?= $isK ? 'fa-edit' : 'fa-sync-alt' ?>"></i> <?= $isK ? 'Koreksi' . ($periode['nomorsurat'] !== '' ? ' · ' . esc($periode['nomorsurat']) : '') : 'Rutin' ?></span>
            </div>
        </div>
    </header>

    <?php if (empty($namabpr)): ?>
        <div class="pu-note warn"><i class="fas fa-exclamation-triangle"></i> Informasi BPR belum lengkap. <a href="<?= base_url('infobpr') ?>">Lengkapi nama dan sandi BPR</a>.</div>
    <?php endif; ?>

    <section class="pu-card">
        <div class="pu-card-head"><h2><i class="fas fa-laptop"></i> Formulir Laporan</h2></div>
        <div class="pu-card-body">
            <div class="pu-empty"><i class="fas fa-tools"></i>Periode <b>Tahun <?= esc($periode['tahun']) ?></b> sudah aktif.<br>Formulir laporan penyelenggaraan TI akan tersedia di halaman ini.</div>
        </div>
    </section>
</div>

<style>
    .ti-title { font-size: clamp(1.1rem, 2.6vw, 1.55rem); line-height: 1.3; }
</style>
