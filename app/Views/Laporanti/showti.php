<?php
/**
 * Ringkasan Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS (periode aktif).
 * Variabel: $judul, $judulLengkap, $periode, $namabpr, $ms (MaturitasSiber::data), $msReady, $st (MaturitasSiber::status),
 *           $ttd (MaturitasSiber::ttd), $ttdReady, $canEdit, $pengurus [[nama, jabatan]] (usulan Direksi)
 */
use App\Libraries\MaturitasSiber as MS;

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

    <?php
    $pr = $ms['peringkat'];
    $pct = $st['total'] ? (int) round($st['rated'] / $st['total'] * 100) : 0;
    ?>
    <section class="pu-card" id="maturitas">
        <div class="pu-card-head">
            <h2><i class="fas fa-shield-alt"></i> Self Assessment Penilaian Maturitas Keamanan Siber
                <span class="ms-prog <?= $st['complete'] ? 'ok' : '' ?>"><?= $st['rated'] ?>/<?= $st['total'] ?> parameter dinilai</span></h2>
            <?php if (!$ms['error'] && $msReady): ?>
                <div class="pu-card-tools"><a class="pu-btn pu-btn-primary" href="<?= base_url('Maturitassiber/domain/' . (array_key_first(array_filter($st['domains'], static fn($d) => $d['rated'] < $d['total'])) ?? 1)) ?>"><i class="fas <?= $st['rated'] ? 'fa-pen' : 'fa-play' ?>"></i> <?= $st['complete'] ? 'Lihat penilaian' : ($st['rated'] ? 'Lanjutkan penilaian' : 'Mulai penilaian') ?></a></div>
            <?php endif; ?>
        </div>
        <div class="pu-card-body">
            <?php if ($ms['error'] || !$msReady): ?>
                <div class="pu-note warn mt-0"><i class="fas fa-exclamation-triangle"></i> <?= esc($ms['error'] ?: 'Tabel penilaian maturitas belum dibuat. Jalankan sql_maturitas_siber_hostinger.sql.') ?></div>
            <?php else: ?>
                <div class="ms-bar" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?= $pct ?>%"></span></div>
                <div class="ms-table-wrap">
                    <table class="ms-table">
                        <thead><tr><th>No</th><th>Domain</th><th class="c">Bobot</th><th class="c">Dinilai</th><th class="c">Rata-rata</th><th class="c">Peringkat Domain</th><th class="c">Nilai Komposit</th><th class="c">Persetujuan Dirut</th></tr></thead>
                        <tbody>
                        <?php foreach ($st['domains'] as $d): ?>
                            <tr>
                                <td class="c ms-no"><?= $d['no'] ?></td>
                                <td class="ms-dn"><a href="<?= base_url('Maturitassiber/domain/' . $d['no']) ?>"><?= esc($d['name']) ?></a></td>
                                <td class="c" data-l="Bobot"><?= (int) round($d['bobot'] * 100) ?>%</td>
                                <td class="c" data-l="Dinilai"><span class="ms-cnt <?= $d['rated'] === $d['total'] ? 'ok' : '' ?>"><?= $d['rated'] ?>/<?= $d['total'] ?></span></td>
                                <td class="c" data-l="Rerata"><?= $d['rated'] ? MS::num($d['avg']) : '–' ?></td>
                                <td class="c" data-l="Peringkat"><?php if ($d['peringkat']): ?><span class="ms-n r<?= $d['peringkat'] ?>" title="<?= esc($pr[$d['peringkat']]) ?>"><?= $d['peringkat'] ?></span><?php else: ?>–<?php endif; ?></td>
                                <td class="c" data-l="Nilai"><?= $d['peringkat'] ? MS::num($d['nilai']) : '–' ?></td>
                                <td class="c" data-l="Dirut"><?= $d['approved'] ? '<span class="ms-ap ok" title="Disetujui' . esc($d['approved_name'] ? ' oleh ' . $d['approved_name'] : '') . '"><i class="fas fa-check-circle"></i></span>'
                                    : ($d['complete'] ? '<span class="ms-ap wait" title="Menunggu persetujuan Direktur Utama"><i class="fas fa-hourglass-half"></i></span>' : '<span class="ms-ap">–</span>') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="6">Nilai Komposit</th><th class="c"><?= MS::num($st['komposit']) ?></th><th></th></tr>
                            <tr><th colspan="6">Peringkat Komposit</th><th class="c"><?php if ($st['peringkat']): ?><span class="ms-n r<?= $st['peringkat'] ?>"><?= $st['peringkat'] ?></span><?php else: ?>–<?php endif; ?></th></tr>
                        </tfoot>
                    </table>
                </div>
                <?php if ($st['peringkat']): ?>
                    <div class="ms-result r<?= $st['peringkat'] ?>"><b><?= $st['peringkat'] ?></b><div><small>Tingkat maturitas keamanan siber</small><strong><?= esc($pr[$st['peringkat']]) ?></strong><span>Nilai komposit <?= MS::num($st['komposit']) ?></span></div></div>
                <?php else: ?>
                    <p class="ms-hint"><i class="fas fa-info-circle"></i> Peringkat domain muncul setelah seluruh parameter domain dinilai; nilai &amp; peringkat komposit setelah seluruh <?= $st['total'] ?> parameter dinilai.</p>
                <?php endif; ?>
                <p class="ms-hint">Peringkat domain = rata-rata nilai parameter (dibulatkan) · Nilai komposit = Σ bobot × peringkat domain · Peringkat: <?= esc(implode(' · ', array_map(static fn($n, $l) => "$n $l", array_keys($pr), $pr))) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!$ms['error'] && $msReady): ?>
        <?php
        $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $tglTxt = $ttd['tanggal'] !== '' && ($ts = strtotime($ttd['tanggal'])) ? date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts) : '';
        $rowsT = $ttd['signers'] ?: [['', 'Direktur Utama']];
        ?>
        <section class="pu-card" id="ttd">
            <div class="pu-card-head">
                <h2><i class="fas fa-signature"></i> Lembar Persetujuan &amp; Penandatanganan
                    <span class="ms-prog <?= $ttdReady ? 'ok' : '' ?>"><?= $ttdReady ? 'Lengkap' : 'Belum lengkap' ?></span></h2>
                <?php if ($canEdit && $pengurus): ?>
                    <div class="pu-card-tools"><button type="button" class="pu-btn pu-btn-ghost pu-btn-icon" id="ttFill"><i class="fas fa-user-tie"></i> Isi dari Data Pengurus</button></div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <?php if ($canEdit): ?>
                    <form id="ttForm" novalidate>
                        <div class="tt-place">
                            <div class="pu-field" data-f="tempat"><label for="ttTempat">Tempat</label>
                                <input class="pu-input" id="ttTempat" name="tempat" maxlength="100" value="<?= esc($ttd['tempat'], 'attr') ?>" placeholder="mis. Sidikalang">
                                <div class="pu-foot"><span class="pu-err" data-msg="tempat"></span></div></div>
                            <div class="pu-field" data-f="tanggal"><label for="ttTanggal">Tanggal</label>
                                <input class="pu-input" type="date" id="ttTanggal" name="tanggal" min="2000-01-01" max="2100-12-31" value="<?= esc($ttd['tanggal'], 'attr') ?>">
                                <div class="pu-foot"><span class="pu-err" data-msg="tanggal"></span></div></div>
                        </div>
                        <div class="pu-field" data-f="signers">
                            <label>Penandatangan <small class="tt-hint">(nama &amp; jabatan, maks. <?= \App\Libraries\MaturitasSiber::MAX_SIGNERS ?>)</small></label>
                            <ol class="tt-list" id="ttList">
                                <?php foreach ($rowsT as [$n, $j]): ?>
                                    <li class="tt-row">
                                        <input class="pu-input" name="nama[]" maxlength="150" value="<?= esc($n, 'attr') ?>" placeholder="Nama lengkap" aria-label="Nama penandatangan">
                                        <input class="pu-input" name="jabatan[]" maxlength="100" value="<?= esc($j, 'attr') ?>" placeholder="Jabatan, mis. Direktur Utama" aria-label="Jabatan" list="ttJab">
                                        <button type="button" class="pu-btn pu-btn-light tt-del" aria-label="Hapus penandatangan"><i class="fas fa-times"></i></button>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                            <datalist id="ttJab"><option value="Direktur Utama"><option value="Direktur"><option value="Direktur yang Membawahkan Fungsi Kepatuhan"><option value="Komisaris Utama"><option value="Komisaris"></datalist>
                            <button type="button" class="pu-btn pu-btn-light pu-btn-icon tt-add" id="ttAdd"><i class="fas fa-plus"></i> Tambah penandatangan</button>
                            <div class="pu-foot"><span class="pu-err" data-msg="signers"></span></div>
                        </div>
                    </form>
                <?php elseif ($ttd['signers'] || $ttd['tempat'] !== ''): ?>
                    <p class="tt-ro"><i class="fas fa-map-marker-alt"></i> <?= esc($ttd['tempat'] ?: '-') ?>, <?= esc($tglTxt ?: '-') ?></p>
                    <ul class="tt-ro-list"><?php foreach ($ttd['signers'] as [$n, $j]): ?><li><b><?= esc($n) ?></b><span><?= esc($j) ?></span></li><?php endforeach; ?></ul>
                <?php else: ?>
                    <p class="tt-ro muted">Belum diisi oleh Pejabat Eksekutif.</p>
                <?php endif; ?>
            </div>
            <?php if ($canEdit): ?>
                <div class="pu-savebar">
                    <span class="tt-dirty" id="ttDirty">Tempat, tanggal, nama, dan jabatan tampil di lembar persetujuan PDF.</span>
                    <button type="button" class="pu-btn pu-btn-primary" id="ttSave"><i class="fas fa-save"></i> Simpan lembar persetujuan</button>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if (!$ms['error'] && $msReady): ?>
        <?php $pdfOk = $st['complete'] && $st['dirut'] && $ttdReady; ?>
        <section class="pu-card ms-pdf" id="pdf">
            <div class="pu-card-head"><h2><i class="fas fa-file-pdf"></i> PDF Laporan Penilaian Maturitas Keamanan Siber</h2></div>
            <div class="pu-card-body">
                <?php if ($pdfOk): ?>
                    <p class="ms-pdf-t"><i class="fas fa-check-circle"></i> Penilaian lengkap, seluruh domain disetujui Direktur Utama, dan lembar persetujuan sudah diisi. PDF berisi cover, ringkasan nilai komposit, kertas kerja seluruh parameter, dan lembar persetujuan.</p>
                    <div class="ms-pdf-b">
                        <a class="pu-btn pu-btn-light" href="<?= site_url('Maturitassiber/pdf') ?>" target="_blank" rel="noopener" data-pdf><i class="fas fa-eye"></i> Pratinjau</a>
                        <a class="pu-btn pu-btn-primary" href="<?= site_url('Maturitassiber/pdf?unduh=1') ?>" data-pdf><i class="fas fa-download"></i> Unduh PDF</a>
                    </div>
                <?php else: ?>
                    <ul class="ms-pdf-l">
                        <li class="<?= $st['complete'] ? 'ok' : '' ?>"><i class="fas <?= $st['complete'] ? 'fa-check-circle' : 'fa-circle' ?>"></i> Seluruh parameter dinilai (<?= $st['rated'] ?>/<?= $st['total'] ?>)</li>
                        <li class="<?= $st['dirut'] ? 'ok' : '' ?>"><i class="fas <?= $st['dirut'] ? 'fa-check-circle' : 'fa-circle' ?>"></i> Seluruh domain disetujui Direktur Utama (<?= $st['approved'] ?>/<?= count($st['domains']) ?>)</li>
                        <li class="<?= $ttdReady ? 'ok' : '' ?>"><i class="fas <?= $ttdReady ? 'fa-check-circle' : 'fa-circle' ?>"></i> <a href="#ttd">Lembar persetujuan diisi</a> (tempat, tanggal, penandatangan)</li>
                    </ul>
                    <div class="ms-pdf-b"><button type="button" class="pu-btn pu-btn-primary" disabled><i class="fas fa-lock"></i> PDF belum tersedia</button></div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>
<input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">

<style>
    .ti-title { font-size: clamp(1.1rem, 2.6vw, 1.55rem); line-height: 1.3; }
    .r1 { --rc: #059669; } .r2 { --rc: #0284c7; } .r3 { --rc: #d97706; } .r4 { --rc: #dc2626; } .r5 { --rc: #7f1d1d; }
    .ms-prog { display: inline-block; margin-left: 8px; padding: 2px 10px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .72rem; font-weight: 700; vertical-align: middle; }
    .ms-prog.ok { background: #d1fae5; color: #065f46; }
    .ms-bar { height: 8px; border-radius: 999px; background: #eef2ff; overflow: hidden; margin-bottom: 14px; }
    .ms-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #1f2aa8, #141863); }
    .ms-table-wrap { overflow-x: auto; border: 1.5px solid var(--bd); border-radius: 14px; }
    .ms-table { width: 100%; border-collapse: collapse; font-size: .84rem; min-width: 620px; }
    .ms-table th, .ms-table td { padding: 9px 12px; border-bottom: 1px solid var(--bd); vertical-align: middle; }
    .ms-table thead th { background: #f8fafc; font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: var(--mut); font-weight: 800; }
    .ms-table tbody a { font-weight: 700; color: var(--c2); }
    .ms-table tfoot th { background: #f8fafc; font-weight: 800; color: var(--txt); text-align: right; }
    .ms-table tfoot tr:last-child th { border-bottom: none; }
    .ms-table .c { text-align: center; }
    .ms-cnt { display: inline-block; padding: 2px 9px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .74rem; font-weight: 700; }
    .ms-cnt.ok { background: #d1fae5; color: #065f46; }
    .ms-n { display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; border-radius: 8px; background: var(--rc); color: #fff; font-weight: 800; }
    .ms-result { display: flex; align-items: center; gap: 14px; margin-top: 14px; padding: 12px 16px; border-radius: 14px; border: 1.5px solid var(--rc); background: #fff; }
    .ms-result > b { flex: none; width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; border-radius: 12px; background: var(--rc); color: #fff; font-size: 1.4rem; }
    .ms-result small { display: block; font-size: .72rem; color: var(--mut); font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
    .ms-result strong { display: block; font-size: 1.05rem; color: var(--rc); }
    .ms-result span { font-size: .8rem; color: #475569; }
    .ms-hint { margin: 10px 0 0; font-size: .76rem; color: var(--mut); }
    .ms-ap { color: #94a3b8; font-weight: 700; } .ms-ap.ok { color: #10b981; font-size: 1.05rem; } .ms-ap.wait { color: #f59e0b; }
    .ms-pdf-t { margin: 0 0 12px; font-size: .86rem; color: #065f46; } .ms-pdf-t i { color: #10b981; }
    .ms-pdf-l { list-style: none; padding: 0; margin: 0 0 12px; display: flex; flex-wrap: wrap; gap: 8px 18px; font-size: .84rem; color: var(--mut); }
    .tt-place { display: grid; grid-template-columns: repeat(2, minmax(0, 260px)); gap: 0 14px; }
    .tt-hint { font-weight: 400; color: var(--mut); }
    .tt-list { list-style: none; counter-reset: tt; padding: 0; margin: 0 0 8px; display: flex; flex-direction: column; gap: 8px; }
    .tt-row { display: grid; grid-template-columns: 26px minmax(0, 1.2fr) minmax(0, 1fr) auto; gap: 8px; align-items: center; counter-increment: tt; }
    .tt-row::before { content: counter(tt); width: 26px; height: 26px; border-radius: 8px; background: #eef2ff; color: var(--c2); font-weight: 800; font-size: .78rem; display: inline-flex; align-items: center; justify-content: center; }
    .tt-del { padding: 8px 11px; } .tt-del:hover { color: #b91c1c; border-color: #fca5a5; }
    .tt-dirty { margin-right: auto; font-size: .78rem; color: var(--mut); } .tt-dirty.on { color: #b45309; font-weight: 700; }
    .tt-ro { margin: 0 0 8px; font-size: .88rem; color: #334155; } .tt-ro.muted { color: var(--mut); font-style: italic; } .tt-ro i { color: var(--c2); margin-right: 4px; }
    .tt-ro-list { list-style: none; padding: 0; margin: 0; display: flex; flex-wrap: wrap; gap: 8px; }
    .tt-ro-list li { border: 1.5px solid var(--bd); border-radius: 12px; padding: 8px 12px; font-size: .84rem; } .tt-ro-list b { display: block; } .tt-ro-list span { color: var(--mut); font-size: .78rem; }
    @media (max-width: 576px) {
        .tt-place { grid-template-columns: minmax(0, 1fr); }
        .tt-row { grid-template-columns: 26px minmax(0, 1fr) auto; } .tt-row input[name="jabatan[]"] { grid-column: 2; } .tt-row .tt-del { grid-row: 1; grid-column: 3; }
    }
    .ms-pdf-l i { color: #cbd5e1; margin-right: 4px; } .ms-pdf-l .ok { color: #065f46; } .ms-pdf-l .ok i { color: #10b981; }
    .ms-pdf-b { display: flex; flex-wrap: wrap; gap: 8px; }
    .ms-pdf-b .pu-btn.is-busy { pointer-events: none; opacity: .75; }
    @media (max-width: 576px) { .ms-pdf-b .pu-btn { flex: 1 1 140px; justify-content: center; } .ms-pdf-l { flex-direction: column; } }
    /* Ponsel: baris tabel menjadi kartu (tanpa geser horizontal) */
    @media (max-width: 600px) {
        .ms-table-wrap { border: none; overflow: visible; border-radius: 0; }
        .ms-table { min-width: 0; display: block; }
        .ms-table thead { display: none; }
        .ms-table tbody, .ms-table tfoot { display: block; }
        .ms-table tbody tr { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px 4px; border: 1.5px solid var(--bd); border-radius: 12px; padding: 10px; margin-bottom: 8px; }
        .ms-table td { border: none; padding: 0; text-align: center; font-size: .82rem; }
        .ms-table td.ms-no { display: none; }
        .ms-table td.ms-dn { grid-column: 1 / -1; text-align: left; padding-bottom: 2px; }
        .ms-table td[data-l]::before { content: attr(data-l); display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; color: var(--mut); margin-bottom: 3px; }
        .ms-table tfoot tr { display: flex; justify-content: space-between; align-items: center; background: #f8fafc; border-radius: 10px; padding: 8px 12px; margin-bottom: 6px; }
        .ms-table tfoot th { background: none; border: none; padding: 0; }
        .ms-result { gap: 10px; padding: 10px 12px; }
    }
</style>

<script>
    (function () {
        'use strict';
        // Lembar persetujuan & penandatanganan
        var tf = document.getElementById('ttForm');
        if (tf) {
            var list = document.getElementById('ttList'), MAX = <?= \App\Libraries\MaturitasSiber::MAX_SIGNERS ?>, csrf = document.getElementById('puCsrf'), dirty = document.getElementById('ttDirty'), saveB = document.getElementById('ttSave');
            var PG = <?= json_encode($pengurus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
            var snap = new URLSearchParams(new FormData(tf)).toString();
            var isDirty = function () { return new URLSearchParams(new FormData(tf)).toString() !== snap; };
            var mark = function () { var d = isDirty(); dirty.classList.toggle('on', d); dirty.textContent = d ? 'Ada perubahan belum disimpan' : 'Tempat, tanggal, nama, dan jabatan tampil di lembar persetujuan PDF.'; document.getElementById('ttAdd').disabled = list.children.length >= MAX; };
            var row = function (n, j) {
                var li = list.firstElementChild.cloneNode(true); li.querySelectorAll('input')[0].value = n || ''; li.querySelectorAll('input')[1].value = j || ''; list.appendChild(li); return li;
            };
            tf.addEventListener('input', mark);
            document.getElementById('ttAdd').addEventListener('click', function () { if (list.children.length < MAX) { row('', '').querySelector('input').focus(); mark(); } });
            list.addEventListener('click', function (e) {
                var b = e.target.closest('.tt-del'); if (!b) return;
                if (list.children.length > 1) b.closest('li').remove(); else b.closest('li').querySelectorAll('input').forEach(function (i) { i.value = ''; });
                mark();
            });
            var fill = document.getElementById('ttFill');
            if (fill) fill.addEventListener('click', function () {
                if (isDirty() || list.querySelector('input').value) { if (!confirm('Ganti daftar penandatangan dengan Direksi dari Data Pengurus?')) return; }
                var first = list.firstElementChild; while (list.children.length > 1) list.lastElementChild.remove();
                PG.slice(0, MAX).forEach(function (p, i) { if (i === 0) { first.querySelectorAll('input')[0].value = p[0]; first.querySelectorAll('input')[1].value = p[1]; } else row(p[0], p[1]); });
                mark();
            });
            window.addEventListener('beforeunload', function (e) { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });
            saveB.addEventListener('click', function () {
                if (saveB.disabled) return; var ori = saveB.innerHTML; saveB.disabled = true; saveB.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan…';
                var fd = new FormData(tf); fd.set(csrf.name, csrf.value);
                fetch('<?= site_url('Maturitassiber/saveTtd') ?>', { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; }
                        tf.querySelectorAll('.pu-field').forEach(function (w) { w.classList.remove('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = ''; });
                        Object.keys(j.errors || {}).forEach(function (k) { var w = tf.querySelector('[data-f="' + k + '"]'); if (w) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = j.errors[k]; } });
                        toast(j.message || (j.ok ? 'Tersimpan.' : 'Gagal menyimpan.'), !j.ok);
                        if (j.ok) { snap = new URLSearchParams(new FormData(tf)).toString(); setTimeout(function () { location.reload(); }, 650); return; }
                        saveB.disabled = false; saveB.innerHTML = ori;
                    }).catch(function () { toast('Koneksi bermasalah.', true); saveB.disabled = false; saveB.innerHTML = ori; });
            });
            mark();
        }
        function toast(m, e) { var d = document.createElement('div'); if (e) d.className = 'e'; d.textContent = m; document.getElementById('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 3800); }

        // PDF: pembuatan pertama perlu beberapa detik — cegah klik ganda (permintaan berikutnya memakai cache)
        document.querySelectorAll('[data-pdf]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (b.classList.contains('is-busy')) return;
                var h = b.innerHTML; b.classList.add('is-busy'); b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyiapkan PDF…';
                setTimeout(function () { b.classList.remove('is-busy'); b.innerHTML = h; }, 5000);
            });
        });
    })();
</script>
