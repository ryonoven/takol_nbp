<?php

use App\Models\M_showtahunan;

$roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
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

    <?php
    $cv = $cover;
    $cvCur = $cv['current'] ?: \App\Controllers\Covertahunan::DEFAULT;
    $cvCustom = null;
    foreach ($cv['custom'] as $cc) {
        if ($cc['value'] === $cvCur) {
            $cvCustom = $cc;
        }
    }
    $cvName = $cvCustom['name'] ?? ($cv['templates'][$cvCur] ?? '');
    ?>
    <section class="pu-card cv-card" id="cover">
        <div class="pu-card-head">
            <h2><i class="far fa-image"></i> Cover PDF Laporan Tahunan</h2>
            <span class="st-gcount <?= $cv['current'] ? 'ok' : '' ?>"><i class="fas <?= $cv['current'] ? 'fa-check-circle' : 'fa-info-circle' ?>"></i>
                <span id="cvState"><?= $cv['current'] ? 'Dipilih: ' . esc($cvName) : 'Belum dipilih (bawaan: Biru Korporat)' ?></span></span>
        </div>
        <div class="pu-card-body">
            <p class="cv-hint">Judul <b>LAPORAN TAHUNAN</b>, tahun buku <?= esc($periode_tahun) ?>, nama BPR, logo, dan kontak otomatis ditempatkan sesuai desain.</p>

            <h3 class="cv-h3">Template</h3>
            <div class="cv-grid" role="radiogroup" aria-label="Pilih template cover">
                <?php foreach ($cv['templates'] as $val => $name): ?>
                    <label class="cv-item">
                        <input type="radio" name="cvPick" value="<?= esc($val) ?>" <?= $cvCur === $val ? 'checked' : '' ?> <?= $cv['canEdit'] ? '' : 'disabled' ?>>
                        <img src="<?= \App\Libraries\CoverDesign::tahunanThumbUrl($val) ?>" alt="" loading="lazy" width="120" height="170">
                        <span><?= esc($name) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <h3 class="cv-h3">Desain Sendiri</h3>
            <div class="cv-grid">
                <?php foreach ($cv['custom'] as $cc): ?>
                    <label class="cv-item">
                        <input type="radio" name="cvPick" value="<?= esc($cc['value']) ?>" <?= $cvCur === $cc['value'] ? 'checked' : '' ?> <?= $cv['canEdit'] ? '' : 'disabled' ?>
                            data-custom='<?= esc(json_encode(array_intersect_key($cc, \App\Libraries\CoverDesign::CUSTOM_DEFAULT)), 'attr') ?>'>
                        <img src="<?= site_url('ShowFaktor/coverImage/' . $cc['file']) ?>" alt="" loading="lazy" width="120" height="170">
                        <span title="<?= esc($cc['name'], 'attr') ?>"><?= esc($cc['name']) ?></span>
                    </label>
                <?php endforeach; ?>
                <?php if ($cv['canEdit']): ?>
                    <label class="cv-item cv-up" id="cvZone">
                        <input type="file" id="cvFile" accept="image/jpeg,image/png" hidden>
                        <span class="cv-add"><i class="fas fa-cloud-upload-alt"></i><b>Unggah desain</b><small>JPG/PNG · A4 tegak · maks. <?= \App\Libraries\CoverDesign::MAX_UPLOAD_KB / 1024 ?> MB</small></span>
                        <span class="cv-prog" hidden><span class="cv-bar"><i></i></span><small>0%</small></span>
                    </label>
                <?php elseif (!$cv['custom']): ?>
                    <p class="cv-hint mb-0">Belum ada desain sendiri.</p>
                <?php endif; ?>
            </div>

            <?php if ($cv['canEdit']): ?>
                <div class="cv-set" id="cvSet" <?= $cvCustom ? '' : 'hidden' ?>>
                    <div class="cv-set-head"><b><i class="fas fa-sliders-h"></i> Pengaturan desain sendiri</b>
                        <small>Pengaturan tersimpan pada desain, sehingga juga berlaku bila desain ini dipakai di laporan Self Assessment.</small></div>
                    <div class="cv-set-grid">
                        <?php foreach (\App\Libraries\CoverDesign::CUSTOM_OPTS as $k => [$lbl, $opts]): ?>
                            <div class="cv-seg" data-k="<?= $k ?>">
                                <span><?= esc($lbl) ?></span>
                                <div role="radiogroup" aria-label="<?= esc($lbl, 'attr') ?>">
                                    <?php foreach ($opts as $ov => $ol): ?>
                                        <label><input type="radio" name="cs_<?= $k ?>" value="<?= esc($ov, 'attr') ?>" <?= (string) ($cvCustom[$k] ?? \App\Libraries\CoverDesign::CUSTOM_DEFAULT[$k]) === (string) $ov ? 'checked' : '' ?>><span><?= esc($ol) ?></span></label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="cv-set-act">
                        <button type="button" class="pu-btn pu-btn-danger" id="cvDel"><i class="fas fa-trash"></i> Hapus desain</button>
                        <button type="button" class="pu-btn pu-btn-primary" id="cvSave"><i class="fas fa-save"></i> Simpan pengaturan</button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="cv-actions">
                <a class="pu-btn pu-btn-light" id="cvPreview" href="<?= site_url('Covertahunan/preview') ?>?cover=<?= rawurlencode($cvCur) ?>" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Pratinjau</a>
                <a class="pu-btn pu-btn-primary" id="cvDownload" href="<?= site_url('Covertahunan/preview') ?>?download=1"><i class="fas fa-file-pdf"></i> Unduh Cover PDF</a>
            </div>
        </div>
    </section>

    <section class="pu-card st-export">
        <div class="pu-card-body">
            <?php foreach ([
                ['zip', 'fa-file-archive', 'Export APOLO OJK (.ZIP)', 'formulir APOLO (A0301, A0304, A0305, A0400, A0502–A0504, A0506, A05072, C0100, D0000, E0100–E1100, F0000)', $zipPending],
                ['pdf', 'fa-file-pdf', 'PDF Laporan Tahunan', 'bagian lainnya (Kata Pengantar, A0101, A0102, A0200, A0302, A0303, A0501, A0505, A05071, B0100–B0500)', $pdfPending],
            ] as [$k, $ic, $lbl, $rule, $pend]): ?>
                <div class="pu-note st-req <?= $pend ? 'warn' : 'ok' ?>">
                    <i class="fas <?= $pend ? 'fa-lock' : 'fa-check-circle' ?>"></i>
                    <span><b><?= $lbl ?>:</b> syarat <?= $rule ?> terisi dan disetujui Direktur Utama.
                        <?php if ($pend): ?>
                            <span class="st-pend">Belum lengkap (<?= count($pend) ?>): <?= esc(implode(', ', $pend)) ?>.</span>
                        <?php else: ?>
                            Siap dibuat.
                        <?php endif; ?></span>
                </div>
            <?php endforeach; ?>
            <p class="st-hint">Cek kembali seluruh data, pastikan informasi BPR dan data yang diperlukan telah terisi dengan benar.</p>
            <div class="st-exp-btns">
                <?php if (!$zipPending): ?>
                    <a href="<?= base_url('Showtahunan/exportAllToZip') ?>" class="pu-btn pu-btn-primary st-zip" data-export-zip data-box="#stExpProg"
                        data-stages='[[0,"Memeriksa persetujuan Direktur Utama…"],[12,"Membuat TXT laporan tahunan…"],[30,"Membuat PDF laporan tahunan…"],[62,"Membuat TXT Laporan Transparansi…"],[82,"Mengemas file ZIP…"]]'>
                        <i class="fas fa-file-archive"></i> Export Pelaporan APOLO OJK (.ZIP)
                    </a>
                <?php else: ?>
                    <span class="pu-btn st-zip disabled" aria-disabled="true" title="Lengkapi formulir APOLO"><i class="fas fa-lock"></i> Export Pelaporan APOLO OJK (.ZIP)</span>
                <?php endif; ?>
                <?php if (!$pdfPending): ?>
                    <a href="<?= base_url('Showtahunan/exportPdf') ?>" class="pu-btn st-zip st-pdf" data-export-zip data-box="#stExpProg" data-mime="application/pdf" data-kind="PDF"
                        title="Cover + kata pengantar + daftar isi + Kepengurusan dan Kepemilikan s.d. Dokumen Pendukung (tanpa Transparansi Tata Kelola)"
                        data-stages='[[0,"Menyiapkan cover & data…"],[10,"Membuat halaman Kepengurusan & Perkembangan Usaha…"],[35,"Membuat halaman Kegiatan Usaha & SDM…"],[55,"Membuat Laporan Keuangan Tahunan…"],[72,"Menambahkan Laporan Akuntan, Surat Pernyataan & Dokumen Pendukung…"],[86,"Menyusun daftar isi & menggabungkan PDF…"]]'>
                        <i class="fas fa-file-pdf"></i> Generate PDF Laporan Tahunan
                    </a>
                <?php else: ?>
                    <span class="pu-btn st-zip disabled" aria-disabled="true" title="Lengkapi bagian lainnya"><i class="fas fa-lock"></i> Generate PDF Laporan Tahunan</span>
                <?php endif; ?>
            </div>
            <div id="stExpProg"></div>
            <p class="st-hint st-pdf-note"><i class="fas fa-info-circle"></i> PDF Laporan Tahunan berisi cover terpilih, kata pengantar, daftar isi, dan seluruh bagian dari Kepengurusan dan Kepemilikan s.d. Dokumen Pendukung (tanpa Transparansi Tata Kelola). Bagian yang belum diisi ditandai pada daftar isi.</p>
        </div>
    </section>
</div>

<div id="pu-toast" class="pu-toast" aria-live="polite"></div>
<input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
<script>
    (function () {
        'use strict';
        var root = document.getElementById('cover'); if (!root || !window.fetch) return;
        var BASE = <?= json_encode(rtrim(site_url('Covertahunan'), '/')) ?>, csrf = document.getElementById('puCsrf');
        var set = document.getElementById('cvSet'), prev = document.getElementById('cvPreview'), state = document.getElementById('cvState'), busy = false;
        var MAXKB = <?= \App\Libraries\CoverDesign::MAX_UPLOAD_KB ?>;
        function toast(msg, err) { var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; document.getElementById('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
        function post(path, fd) {
            fd.set(csrf.name, csrf.value);
            return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); })
                .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
        }
        function done(j) { toast(j.message || 'Selesai.', !j.ok); if (j.ok && j.reload) setTimeout(function () { location.hash = 'cover'; location.reload(); }, 700); return j.ok; }
        function picked() { return root.querySelector('input[name="cvPick"]:checked'); }
        function settings() { var s = {}; if (set) set.querySelectorAll('.cv-seg').forEach(function (g) { var c = g.querySelector('input:checked'); if (c) s[g.dataset.k] = c.value; }); return s; }
        function previewUrl(withSettings) {
            var r = picked(), p = new URLSearchParams(); p.set('cover', r ? r.value : '');
            if (withSettings) { var s = settings(); Object.keys(s).forEach(function (k) { p.set('settings[' + k + ']', s[k]); }); }
            return BASE + '/preview?' + p.toString();
        }
        function show(r) {
            var data = r && r.dataset.custom ? JSON.parse(r.dataset.custom) : null;
            if (set) { set.hidden = !data; if (data) Object.keys(data).forEach(function (k) { var o = set.querySelector('input[name="cs_' + k + '"][value="' + data[k] + '"]'); if (o) o.checked = true; }); }
            prev.href = previewUrl(false);
        }
        root.querySelectorAll('input[name="cvPick"]').forEach(function (r) {
            r.addEventListener('change', function () {
                show(r);
                var fd = new FormData(); fd.set('cover', r.value);
                post('save', fd).then(function (j) {
                    if (done(j)) { state.textContent = 'Dipilih: ' + r.parentNode.querySelector('span').textContent; state.parentNode.classList.add('ok'); }
                }).catch(function () { toast('Koneksi bermasalah.', true); });
            });
        });
        show(picked());
        if (!set) return;

        set.addEventListener('change', function () { prev.href = previewUrl(true); });
        document.getElementById('cvSave').addEventListener('click', function () {
            var b = this, r = picked(), s = settings(), fd = new FormData(); if (!r) return;
            fd.set('cover', r.value); Object.keys(s).forEach(function (k) { fd.set('settings[' + k + ']', s[k]); });
            b.disabled = true;
            post('save', fd).then(function (j) {
                if (done(j)) { var d = JSON.parse(r.dataset.custom || '{}'); Object.keys(s).forEach(function (k) { d[k] = s[k]; }); r.dataset.custom = JSON.stringify(d); }
                b.disabled = false;
            }).catch(function () { toast('Koneksi bermasalah.', true); b.disabled = false; });
        });
        document.getElementById('cvDel').addEventListener('click', function () {
            var b = this, r = picked(); if (busy || !r || !confirm('Hapus desain ini? File akan dihapus permanen.')) return;
            busy = true; b.disabled = true; var fd = new FormData(); fd.set('cover', r.value);
            post('delete', fd).then(function (j) { if (!done(j)) { busy = false; b.disabled = false; } }).catch(function () { toast('Koneksi bermasalah.', true); busy = false; b.disabled = false; });
        });

        var file = document.getElementById('cvFile'), zone = document.getElementById('cvZone');
        function upload(f) {
            if (!f || busy) return;
            if (!/\.(jpe?g|png)$/i.test(f.name)) return toast('File harus berupa gambar JPG atau PNG.', true);
            if (f.size > MAXKB * 1024) return toast('Ukuran file maksimal ' + (MAXKB / 1024) + ' MB.', true);
            busy = true; zone.classList.add('busy');
            var up = zone.querySelector('.cv-prog'), bar = up.querySelector('i'), pct = up.querySelector('small'); up.hidden = false;
            var fd = new FormData(); fd.set(csrf.name, csrf.value); fd.set('img', f);
            var x = new XMLHttpRequest(); x.open('POST', BASE + '/upload');
            x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            x.upload.onprogress = function (e) { if (e.lengthComputable) { var p = Math.round(e.loaded / e.total * 100); bar.style.width = p + '%'; pct.textContent = p < 100 ? p + '%' : 'Memproses…'; } };
            var fail = function () { busy = false; zone.classList.remove('busy'); up.hidden = true; file.value = ''; };
            x.onload = function () { var j; try { j = JSON.parse(x.responseText); } catch (e) { j = { ok: false, message: 'Respons server tidak valid (' + x.status + ').' }; } if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } if (!done(j)) fail(); };
            x.onerror = function () { toast('Koneksi bermasalah, desain belum terunggah.', true); fail(); };
            x.send(fd);
        }
        file.addEventListener('change', function () { upload(file.files[0]); });
        ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('over'); }); });
        zone.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files.length) upload(e.dataTransfer.files[0]); });
    })();
</script>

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
    .st-exp-btns { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
    .st-pdf { background: #fff; color: #b91c1c; border: 1.5px solid #fca5a5; }
    .st-pdf:hover { background: #fef2f2; color: #991b1b; text-decoration: none; }
    .st-pdf-note { text-align: center; font-size: .78rem; margin: 10px 0 0; }
    .st-req { margin-bottom: 8px; align-items: flex-start; }
    .st-req.ok { background: var(--okbg); color: #065f46; border-color: #a7f3d0; }
    .st-pend { display: block; margin-top: 2px; font-size: .78rem; }

    /* Cover PDF */
    .cv-card { scroll-margin-top: 80px; }
    .cv-hint { font-size: .8rem; color: var(--mut); margin: 0 0 14px; }
    .cv-h3 { font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--mut); margin: 4px 0 10px; }
    .cv-grid + .cv-h3 { margin-top: 22px; }
    .cv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); gap: 12px; }
    .cv-item { margin: 0; cursor: pointer; text-align: center; font-size: .76rem; font-weight: 700; color: var(--mut); min-width: 0; position: relative; }
    .cv-item input[type=radio] { position: absolute; opacity: 0; }
    .cv-item img { display: block; width: 100%; height: auto; aspect-ratio: 12 / 17; object-fit: cover; border-radius: 10px; border: 3px solid transparent; box-shadow: 0 2px 8px rgba(15,23,42,.1); background: #f1f5f9; margin-bottom: 4px; transition: border-color .15s, transform .15s; }
    .cv-item:hover img { transform: translateY(-2px); }
    .cv-item input:checked + img { border-color: var(--c2); }
    .cv-item input:checked ~ span { color: var(--c2); }
    .cv-item input:focus-visible + img { outline: 3px solid #a5b4fc; }
    .cv-item input:disabled + img { cursor: default; }
    .cv-item > span { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cv-up { display: flex; flex-direction: column; }
    .cv-add { aspect-ratio: 12 / 17; display: flex !important; flex-direction: column; align-items: center; justify-content: center; gap: 4px; white-space: normal !important; border: 2px dashed #c7d2fe; border-radius: 10px; background: #f8faff; color: #312e81; padding: 8px; }
    .cv-add i { font-size: 1.5rem; color: #6366f1; } .cv-add small { font-weight: 600; font-size: .64rem; color: var(--mut); }
    .cv-up:hover .cv-add, .cv-up.over .cv-add { background: #eef2ff; border-color: #818cf8; }
    .cv-up.busy { pointer-events: none; opacity: .7; }
    .cv-prog { display: flex !important; align-items: center; gap: 6px; margin-top: 6px; } .cv-prog[hidden] { display: none !important; }
    .cv-bar { flex: 1; display: block; height: 6px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
    .cv-bar > i { display: block; height: 100%; width: 0; background: linear-gradient(90deg, #34d399, #10b981); }
    .cv-set { margin-top: 16px; border: 1.5px solid #c7d2fe; background: #f8faff; border-radius: 14px; padding: 14px; }
    .cv-set[hidden] { display: none; }
    .cv-set-head { display: flex; flex-direction: column; gap: 2px; margin-bottom: 12px; } .cv-set-head small { color: var(--mut); font-size: .76rem; }
    .cv-set-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; }
    .cv-seg > span { display: block; font-size: .74rem; font-weight: 700; color: var(--mut); margin-bottom: 5px; }
    .cv-seg [role=radiogroup] { display: flex; flex-wrap: wrap; gap: 4px; }
    .cv-seg label { margin: 0; cursor: pointer; }
    .cv-seg input { position: absolute; opacity: 0; }
    .cv-seg label span { display: inline-block; padding: 5px 10px; border: 1.5px solid var(--bd); border-radius: 999px; background: #fff; font-size: .76rem; font-weight: 600; color: #334155; }
    .cv-seg input:checked + span { background: var(--c2); border-color: var(--c2); color: #fff; }
    .cv-seg input:focus-visible + span { outline: 3px solid #a5b4fc; }
    .cv-set-act { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 14px; } .cv-set-act #cvDel { margin-right: auto; }
    .cv-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--bd); }

    @media (max-width: 767px) {
        .cv-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .cv-set-grid { grid-template-columns: minmax(0, 1fr); }
        .cv-actions .pu-btn { flex: 1 1 100%; justify-content: center; }
        .st-items { grid-template-columns: 1fr; }
        .st-item:nth-child(odd) { border-right: 0; }
        .st-item { padding: 12px 14px; }
        .st-progress { width: 100%; }
        .st-zip { width: 100%; padding: 12px 16px; }
    }
    @media (prefers-reduced-motion: reduce) { .st-item, .st-go { transition: none; } }
</style>
