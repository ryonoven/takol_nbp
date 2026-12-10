<?php
/**
 * Kartu pilihan cover PDF (Laporan Tahunan di Showtahunan, Laporan Berkelanjutan di halaman Laporan Berkelanjutan).
 * Variabel: $cover (Covertahunan::cardData, berisi kind 'tahunan'|'lb'), $tahun
 * Memerlukan #puCsrf (dan #pu-toast) di halaman.
 */
?>
    <?php
    $cv = $cover;
    $cvKind = $cv['kind'] ?? 'tahunan';
    $cvLb = $cvKind === 'lb';
    $cvCur = $cv['current'] ?: ($cv['default'] ?? \App\Controllers\Covertahunan::DEFAULT);
    $cvCustom = null;
    foreach ($cv['custom'] as $cc) {
        if ($cc['value'] === $cvCur) {
            $cvCustom = $cc;
        }
    }
    $cvName = $cvCustom['name'] ?? ($cv['templates'][$cvCur] ?? '');
    $cvLabel = \App\Controllers\Covertahunan::label($cvKind);
    ?>
    <section class="pu-card cv-card" id="cover" data-kind="<?= $cvKind ?>">
        <div class="pu-card-head">
            <h2><i class="far fa-image"></i> Cover PDF <?= esc($cvLabel) ?></h2>
            <span class="cv-state <?= $cv['current'] ? 'ok' : '' ?>"><i class="fas <?= $cv['current'] ? 'fa-check-circle' : 'fa-info-circle' ?>"></i>
                <span id="cvState"><?= $cv['current'] ? 'Dipilih: ' . esc($cvName) : ($cvLb ? 'Mengikuti cover Laporan Tahunan' . ($cvName !== '' ? ': ' . esc($cvName) : '') : 'Belum dipilih (bawaan: Biru Korporat)') ?></span></span>
        </div>
        <div class="pu-card-body">
            <p class="cv-hint">Judul <b><?= esc(mb_strtoupper($cvLabel)) ?></b>, tahun buku <?= esc($tahun) ?>, nama BPR, logo, dan kontak otomatis ditempatkan sesuai desain.</p>

            <h3 class="cv-h3">Template</h3>
            <div class="cv-grid" role="radiogroup" aria-label="Pilih template cover">
                <?php foreach ($cv['templates'] as $val => $name): ?>
                    <label class="cv-item">
                        <input type="radio" name="cvPick" value="<?= esc($val) ?>" <?= $cvCur === $val ? 'checked' : '' ?> <?= $cv['canEdit'] ? '' : 'disabled' ?>>
                        <img src="<?= \App\Libraries\CoverDesign::tahunanThumbUrl($val, $cvKind) ?>" alt="" loading="lazy" width="120" height="170">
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
                        <small>Pengaturan tersimpan pada desain, sehingga juga berlaku bila desain ini dipakai di cover laporan lain (Laporan Tahunan, Laporan Berkelanjutan, Self Assessment).</small></div>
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
                <a class="pu-btn pu-btn-light" id="cvPreview" href="<?= site_url('Covertahunan/preview') ?>?kind=<?= $cvKind ?>&amp;cover=<?= rawurlencode($cvCur) ?>" target="_blank" rel="noopener"><i class="fas fa-eye"></i> Pratinjau</a>
                <a class="pu-btn pu-btn-primary" id="cvDownload" href="<?= site_url('Covertahunan/preview') ?>?kind=<?= $cvKind ?>&amp;download=1"><i class="fas fa-file-pdf"></i> Unduh Cover PDF</a>
            </div>
        </div>
    </section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        'use strict';
        var root = document.getElementById('cover'); if (!root || !window.fetch) return;
        var KIND = root.dataset.kind || 'tahunan';
        var BASE = <?= json_encode(rtrim(site_url('Covertahunan'), '/')) ?>, csrf = document.getElementById('puCsrf');
        var set = document.getElementById('cvSet'), prev = document.getElementById('cvPreview'), state = document.getElementById('cvState'), busy = false;
        var MAXKB = <?= \App\Libraries\CoverDesign::MAX_UPLOAD_KB ?>;
        function toast(msg, err) { var box = document.getElementById('pu-toast'); if (!box) return alert(msg); var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; box.appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
        function post(path, fd) {
            fd.set(csrf.name, csrf.value); fd.set('kind', KIND);
            return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); })
                .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
        }
        function done(j) { toast(j.message || 'Selesai.', !j.ok); if (j.ok && j.reload) setTimeout(function () { location.hash = 'cover'; location.reload(); }, 700); return j.ok; }
        function picked() { return root.querySelector('input[name="cvPick"]:checked'); }
        function settings() { var s = {}; if (set) set.querySelectorAll('.cv-seg').forEach(function (g) { var c = g.querySelector('input:checked'); if (c) s[g.dataset.k] = c.value; }); return s; }
        function previewUrl(withSettings) {
            var r = picked(), p = new URLSearchParams(); p.set('kind', KIND); p.set('cover', r ? r.value : '');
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
            var fd = new FormData(); fd.set(csrf.name, csrf.value); fd.set('kind', KIND); fd.set('img', f);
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
    });
</script>

<style>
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
    .cv-state { font-size: .76rem; font-weight: 700; color: var(--mut); background: #f1f5f9; border-radius: 999px; padding: 4px 10px; white-space: nowrap; max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
    .cv-state.ok { color: var(--ok); background: var(--okbg); }
    .cv-state i { color: var(--c2); } .cv-state.ok i { color: var(--ok); }
    .cv-card .pu-card-head { flex-wrap: wrap; gap: 8px; }
    @media (max-width: 767px) {
        .cv-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .cv-set-grid { grid-template-columns: minmax(0, 1fr); }
        .cv-actions .pu-btn { flex: 1 1 100%; justify-content: center; }
    }
</style>
