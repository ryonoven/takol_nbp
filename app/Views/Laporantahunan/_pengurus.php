<?php
/**
 * Tampilan bersama daftar pengurus laporan tahunan (Data Direksi & Dewan Komisaris, Data Pejabat Eksekutif).
 * Gaya Laporan Transparansi (transparansi.css, pu-*). Daftar kartu + dialog tambah/ubah; data dirender di browser dari JSON.
 * Dirender oleh App\Libraries\PengurusController. Variabel: $judul, $cfg, $periode, $rows, $approval, $canEdit, $canApprove, $prev, $namabpr
 */
$approved = $approval['approved'];
$fmt = static fn($at): string => $at ? ' · ' . esc(date('d/m/Y H:i', strtotime($at))) : '';
$entity = $cfg['entity'];
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu">
    <a href="<?= base_url('Showtahunan') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Kembali</a>

    <?php foreach (['message' => 'success', 'error' => 'danger'] as $k => $cls): ?>
        <?php if ($msg = session()->getFlashdata($k)): ?>
            <div class="alert alert-<?= $cls ?> mt-3"><?= esc($msg) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (!$periode): ?>
        <div class="alert alert-warning mt-3">Periode tahunan aktif tidak ditemukan. Pilih periode tahunan terlebih dahulu.</div>
    <?php else: ?>

        <header class="pu-head">
            <div class="pu-head-main">
                <span class="pu-kicker"><?= esc($cfg['kicker']) ?></span>
                <h1 class="pu-title"><?= esc($judul) ?></h1>
                <div class="pu-meta">
                    <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                    <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
                </div>
            </div>
            <div class="pu-status">
                <div class="pu-chip <?= $approved ? 'ok' : '' ?>">
                    <i class="fas <?= $approved ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <div><b>Direktur Utama</b><small><?= $approved ? 'Disetujui' . $fmt($approval['at']) : ($rows ? 'Menunggu persetujuan' : 'Data belum diisi') ?></small></div>
                </div>
            </div>
        </header>

        <section class="pu-card">
            <div class="pu-card-head">
                <h2><i class="fas <?= esc($cfg['icon']) ?>"></i> <?= esc($cfg['listTitle']) ?> <span class="pu-count-badge" id="dpCount"><?= count($rows) ?></span></h2>
                <?php if ($cfg['totalPct']): ?>
                    <span class="dp-total" id="dpTotal" hidden></span>
                <?php endif; ?>
                <?php if ($cfg['totalSum']): ?>
                    <span class="dp-total" id="dpSum" hidden></span>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <div class="pu-card-tools">
                        <?php if ($cfg['clearable'] && $rows): ?>
                            <button type="button" class="pu-btn pu-btn-light dp-clear" id="dpClear"><i class="fas fa-times-circle"></i> Kosongkan Daftar</button>
                        <?php endif; ?>
                        <?php if ($prev): ?>
                            <button type="button" class="pu-btn pu-btn-ghost" id="dpSalin" data-tahun="<?= (int) $prev['tahun'] ?>"><i class="fas fa-copy"></i> Salin dari <?= (int) $prev['tahun'] ?></button>
                        <?php endif; ?>
                        <button type="button" class="pu-btn pu-btn-primary" id="dpAdd"><i class="fas fa-plus"></i> Tambah <?= esc($entity) ?></button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <?php if (!$canEdit): ?>
                    <div class="pu-note"><i class="fas fa-eye"></i> Mode baca — hanya Pengelola (PE) atau Admin yang dapat mengubah data.</div>
                <?php elseif ($approved): ?>
                    <div class="pu-note warn"><i class="fas fa-info-circle"></i> Data sudah disetujui. Perubahan data akan me-reset persetujuan.</div>
                <?php endif; ?>
                <div class="pu-list" id="dpList" aria-live="polite"></div>
            </div>
        </section>

        <?php if ($cfg['noteTitle'] !== ''): ?>
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> <?= esc($cfg['noteTitle']) ?></h2></div>
                <form id="dpNote" class="pu-card-body" autocomplete="off" novalidate>
                    <div class="pu-field" data-f="note">
                        <label for="dpNoteTxt"><?= esc($cfg['noteTitle']) ?> <small class="text-muted">(opsional)</small></label>
                        <?php if ($canEdit): ?>
                            <textarea id="dpNoteTxt" name="note" class="pu-input pu-area" rows="4" maxlength="<?= (int) $cfg['noteMax'] ?>"
                                placeholder="Tidak wajib, dapat dikosongkan"><?= esc($note) ?></textarea>
                            <div class="pu-foot"><span class="pu-err" data-msg="note"></span><span class="pu-count" id="dpNoteCnt"></span></div>
                        <?php else: ?>
                            <div class="pu-read <?= $note === '' ? 'empty' : '' ?>"><?= $note === '' ? 'Belum diisi' : esc($note) ?></div>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($canEdit): ?>
                    <div class="pu-savebar">
                        <button type="submit" form="dpNote" class="pu-btn pu-btn-primary" id="dpNoteSave"><i class="fas fa-save"></i> Simpan Penjelasan</button>
                        <span class="pu-dirty" id="dpNoteDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary pu-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui Semua</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger pu-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($canEdit): ?>
            <dialog class="pu-dialog dp-dialog" id="dpDialog" aria-labelledby="dpDialogTitle">
                <form id="dpForm" autocomplete="off" novalidate>
                    <div class="pu-dialog-head">
                        <h3 id="dpDialogTitle">Tambah <?= esc($entity) ?></h3>
                        <button type="button" class="pu-dialog-x" data-close aria-label="Tutup"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="pu-dialog-body row">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="hapusfoto" value="0">

                        <?php if ($cfg['hasFoto']): ?>
                        <div class="col-12 pu-field" data-f="foto">
                            <label><?= esc($cfg['fotoLabel']) ?> <small class="text-muted">(opsional · JPG, PNG, WebP · maks. <?= $cfg['maxFotoKb'] / 1024 ?> MB)</small></label>
                            <div class="dp-photo-row">
                                <div class="dp-photo-box" id="dpPhotoBox"><img alt="" id="dpPhotoImg" hidden><i class="fas fa-user"></i></div>
                                <div class="dp-photo-act">
                                    <label class="pu-btn pu-btn-light"><i class="fas fa-upload"></i> Pilih Foto
                                        <input type="file" name="foto" id="dpFoto" accept="image/jpeg,image/png,image/webp" hidden></label>
                                    <button type="button" class="pu-btn pu-btn-light" id="dpUnfoto" hidden><i class="fas fa-times"></i> Hapus Foto</button>
                                </div>
                            </div>
                            <div class="pu-foot"><span class="pu-err" data-msg="foto"></span></div>
                        </div>
                        <?php endif; ?>

                        <?php foreach ($cfg['sections'] as $title => $fields): ?>
                            <div class="col-12 pu-section"><?= esc($title) ?></div>
                            <?php foreach ($fields as $k => $col):
                                $isDate = isset($cfg['dates'][$k]);
                                $num = $cfg['numbers'][$k] ?? null;
                                $label = $isDate ? $cfg['dates'][$k] : ($num ? $num[0] : $cfg['texts'][$k][0]);
                                $req = $num ? $num[2] : (!$isDate && $cfg['texts'][$k][2]); ?>
                                <div class="col-md-<?= $col ?> pu-field" data-f="<?= $k ?>">
                                    <label for="dp_<?= $k ?>"><?= esc($label) ?><?= $req ? ' <span class="text-danger">*</span>' : '' ?></label>
                                    <?php if ($isDate): ?>
                                        <input type="date" id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input">
                                    <?php elseif ($num && $num[1] === 'rupiah'): ?>
                                        <div class="dp-affix"><span>Rp</span><input type="text" id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input" data-rp inputmode="numeric" placeholder="0" <?= $req ? 'required' : '' ?>></div>
                                    <?php elseif ($num && $num[1] === 'count'): ?>
                                        <input type="number" id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input" min="0" max="9999" step="1" inputmode="numeric" placeholder="0" <?= $req ? 'required' : '' ?>>
                                    <?php elseif ($num): ?>
                                        <div class="dp-affix dp-affix-r"><input type="text" id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input" data-pct inputmode="decimal" placeholder="0,00" <?= $req ? 'required' : '' ?>><span>%</span></div>
                                    <?php elseif (isset($cfg['options'][$k])): ?>
                                        <select id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input" <?= $req ? 'required' : '' ?>>
                                            <option value="">— Pilih <?= esc(strtolower($label)) ?> —</option>
                                            <?php foreach ($cfg['options'][$k] as $o): ?><option value="<?= esc($o, 'attr') ?>"><?= esc($o) ?></option><?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="text" id="dp_<?= $k ?>" name="<?= $k ?>" class="pu-input" maxlength="<?= $cfg['texts'][$k][1] ?>"
                                            placeholder="<?= esc($cfg['placeholders'][$k] ?? '', 'attr') ?>" <?= $k === 'jabatan' ? 'list="dpJabatan"' : '' ?>
                                            <?= $k === 'nik' ? 'inputmode="numeric"' : '' ?> <?= $req ? 'required' : '' ?>>
                                    <?php endif; ?>
                                    <div class="pu-foot"><span class="pu-err" data-msg="<?= $k ?>"></span><?php if ($k === 'nik'): ?><span class="pu-count" data-cnt="nik"></span><?php endif; ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                    <div class="pu-dialog-foot">
                        <button type="button" class="pu-btn pu-btn-light" data-close>Batal</button>
                        <button type="submit" class="pu-btn pu-btn-primary" id="dpSave"><i class="fas fa-save"></i> Simpan</button>
                    </div>
                </form>
            </dialog>
            <?php if ($cfg['jabatan']): ?><datalist id="dpJabatan"><?php foreach ($cfg['jabatan'] as $j): ?><option value="<?= esc($j, 'attr') ?>"><?php endforeach; ?></datalist><?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .pu-avatar.dp-av { flex-basis: 52px; height: 52px; border-radius: 14px; overflow: hidden; }
    .pu-avatar.dp-av img { width: 100%; height: 100%; object-fit: cover; }
    .dp-grid { display: grid; grid-template-columns: auto 1fr; gap: 3px 10px; font-size: .8rem; margin: 2px 0 0; }
    .dp-grid dt { color: var(--mut); font-weight: 600; white-space: nowrap; }
    .dp-grid dd { margin: 0; color: var(--txt); min-width: 0; overflow-wrap: anywhere; }
    .dp-warn { color: #b45309; font-weight: 700; } .dp-bad { color: var(--err); font-weight: 700; }
    .dp-photo-row { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
    .dp-photo-box { width: 84px; height: 84px; border-radius: 16px; background: #eef2ff; color: #a5b4fc; display: flex; align-items: center; justify-content: center; font-size: 2rem; overflow: hidden; border: 1.5px dashed #c7d2fe; }
    .dp-photo-box img { width: 100%; height: 100%; object-fit: cover; }
    .dp-photo-box.has { border-style: solid; } .dp-photo-box.has i { display: none; }
    .dp-photo-act { display: flex; gap: 8px; flex-wrap: wrap; }
    .dp-photo-act label.pu-btn { margin: 0; }
    .dp-dialog { width: 720px; }
    .dp-affix { display: flex; align-items: stretch; }
    .dp-affix span { display: flex; align-items: center; padding: 0 12px; background: #f1f5f9; border: 1.5px solid var(--bd); border-right: 0; border-radius: 10px 0 0 10px; color: var(--mut); font-weight: 700; font-size: .85rem; }
    .dp-affix .pu-input { border-radius: 0 10px 10px 0; text-align: right; font-variant-numeric: tabular-nums; }
    .dp-affix-r span { border: 1.5px solid var(--bd); border-left: 0; border-radius: 0 10px 10px 0; }
    .dp-affix-r .pu-input { border-radius: 10px 0 0 10px; }
    .dp-total { font-size: .76rem; font-weight: 700; border-radius: 999px; padding: 4px 10px; background: var(--okbg); color: var(--ok); white-space: nowrap; }
    .dp-total.warn { background: #fffbeb; color: #b45309; }
    .dp-clear { color: #b45309 !important; }
    .pu-item-top .pu-tag + .pu-tag { margin-left: 4px; }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url($cfg['route']), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, MAXKB = <?= (int) $cfg['maxFotoKb'] ?>, ENTITY = <?= json_encode($entity) ?>;
            var CARD = <?= json_encode($cfg['card'], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>, TAGS = <?= json_encode($cfg['tags']) ?>,
                TOTAL = <?= json_encode($cfg['totalPct']) ?>, SUM = <?= json_encode($cfg['totalSum'], JSON_UNESCAPED_UNICODE) ?>, HAS_FOTO = <?= $cfg['hasFoto'] ? 'true' : 'false' ?>;
            var rows = <?= json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
            var $ = function (id) { return document.getElementById(id); }, leaving = false;

            function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
            function toast(msg, err) {
                var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg;
                $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 3800);
            }
            function post(path, fd) {
                fd.set(csrf.name, csrf.value);
                return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }).then(function (j) { j._s = r.status; return j; }); })
                    .then(function (j) {
                        if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; }
                        if (j._s === 401) setTimeout(function () { location.href = '<?= base_url('login') ?>'; }, 1500);
                        return j;
                    });
            }
            function reloadSoon() { leaving = true; setTimeout(function () { location.reload(); }, 700); }
            function busyBtn(btn, text) {
                var ori = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + text;
                return function () { btn.disabled = false; btn.innerHTML = ori; };
            }
            function confirmPost(btn, path, data, q) {
                if (!confirm(q)) return;
                var done = busyBtn(btn, ''), fd = new FormData();
                Object.keys(data).forEach(function (k) { fd.set(k, data[k]); });
                post(path, fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            }

            // ---------------- kartu
            var TODAY = new Date(); TODAY.setHours(0, 0, 0, 0);
            var isDate = function (v) { return /^\d{4}-\d{2}-\d{2}$/.test(v || ''); };
            function tgl(v) { if (!isDate(v)) return v || ''; var d = new Date(v + 'T00:00:00'); return isNaN(d) ? v : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); }
            // Penanda jatuh tempo / masa berlaku: lewat = merah, ≤ 90 hari = kuning
            function due(v) {
                if (!isDate(v)) return '';
                var days = Math.round((new Date(v + 'T00:00:00') - TODAY) / 864e5);
                if (days < 0) return ' <span class="dp-bad">· sudah lewat</span>';
                if (days <= 90) return ' <span class="dp-warn">· ' + days + ' hari lagi</span>';
                return '';
            }
            function lineHtml(type, keys, r) {
                var v = keys.map(function (k) { return r[k] || ''; });
                if (!v.some(Boolean)) return '';
                if (type === 'range') return esc(tgl(v[0]) || '—') + ' s.d. ' + esc(tgl(v[1]) || '—') + due(v[1]);
                if (type === 'until') return v[0] ? esc(v[0]) + (v[1] ? ' · berlaku s.d. ' + esc(tgl(v[1])) + due(v[1]) : '') : '';
                if (type === 'rp') return 'Rp ' + rp(v[0]);
                if (type === 'pct') return '<b>' + pct(v[0]) + '%</b>';
                return v.filter(Boolean).map(function (x) { return esc(tgl(x)); }).join(' · ');
            }
            // Rupiah: titik ribuan (string digit, aman untuk angka besar); persen: koma desimal tanpa nol berlebih
            function rp(v) { var d = String(v || '').replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') || '0'; }
            function pct(v) { var n = parseFloat(String(v || '0').replace(',', '.')); return isNaN(n) ? '0' : n.toLocaleString('id-ID', { maximumFractionDigits: 4 }); }
            function initials(n) { return esc(String(n || '?').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase()); }
            var list = $('dpList');
            function render() {
                $('dpCount').textContent = rows.length;
                if (SUM.length && $('dpSum')) {
                    var tot = rows.reduce(function (a, r) { return a + (parseInt(r[SUM[0]], 10) || 0); }, 0), su = $('dpSum');
                    su.hidden = !rows.length;
                    su.innerHTML = '<i class="fas fa-store-alt"></i> ' + tot.toLocaleString('id-ID') + ' ' + esc(SUM[1]);
                }
                if (TOTAL && $('dpTotal')) {
                    var sum = rows.reduce(function (a, r) { return a + (parseFloat(r[TOTAL]) || 0); }, 0), t = $('dpTotal');
                    sum = Math.round(sum * 10000) / 10000;
                    t.hidden = !rows.length;
                    t.className = 'dp-total' + (Math.abs(sum - 100) < 0.0001 ? '' : ' warn');
                    t.innerHTML = '<i class="fas ' + (t.className.indexOf('warn') < 0 ? 'fa-check-circle' : 'fa-exclamation-triangle') + '"></i> Total ' + pct(sum) + '%';
                    t.title = t.className.indexOf('warn') < 0 ? 'Total kepemilikan 100%' : 'Total kepemilikan belum 100%';
                }
                if (!rows.length) {
                    list.innerHTML = '<div class="pu-empty" style="grid-column:1/-1"><i class="fas fa-users"></i>Belum ada data ' + esc(ENTITY) + ' untuk periode ini.'
                        + (CAN_EDIT ? '<br><small>Klik <b>Tambah ' + esc(ENTITY) + '</b>' + ($('dpSalin') ? ' atau <b>Salin</b> dari tahun sebelumnya' : '') + '.</small>' : '') + '</div>';
                    return;
                }
                list.innerHTML = rows.map(function (r) {
                    var lines = CARD.map(function (c) { var h = lineHtml(c[1], c[2], r); return h ? '<dt>' + esc(c[0]) + '</dt><dd>' + h + '</dd>' : ''; }).join('');
                    return '<article class="pu-item">'
                        + '<div class="pu-item-top"><div class="pu-avatar dp-av" aria-hidden="true">'
                        + (r.foto ? '<img src="' + esc(r.foto) + '" alt="" loading="lazy">' : initials(r.nama)) + '</div><div>'
                        + '<div class="pu-item-name">' + esc(r.nama) + '</div>'
                        + TAGS.filter(function (k) { return r[k]; }).map(function (k, i) {
                            return '<span class="pu-tag' + (i === 0 && /utama|pengendali/i.test(r[k]) && !/bukan/i.test(r[k]) ? ' utama' : '') + '">' + esc(r[k]) + '</span>';
                        }).join('')
                        + (r.nik ? '<div class="pu-item-nik">NIK ' + esc(r.nik) + '</div>' : '') + '</div></div>'
                        + (lines ? '<dl class="dp-grid">' + lines + '</dl>' : '')
                        + (CAN_EDIT ? '<div class="pu-item-actions">'
                            + '<button type="button" class="pu-btn pu-btn-light pu-btn-icon" data-edit="' + r.id + '"><i class="fas fa-pen"></i> Ubah</button>'
                            + '<button type="button" class="pu-btn pu-btn-danger pu-btn-icon" data-del="' + r.id + '"><i class="fas fa-trash"></i> Hapus</button></div>' : '')
                        + '</article>';
                }).join('');
            }
            render();

            document.querySelectorAll('.pu-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    confirmPost(b, 'approve', { act: b.dataset.act }, b.dataset.act === 'cancel' ? 'Batalkan persetujuan ini?' : 'Setujui seluruh data ' + ENTITY + ' tahun ini?');
                });
            });

            if (!CAN_EDIT) return;

            var clear = $('dpClear');
            if (clear) clear.addEventListener('click', function () {
                confirmPost(clear, 'kosongkan', {}, 'Kosongkan seluruh daftar ' + ENTITY + ' tahun ini?\n\nSemua data pada daftar ini akan dihapus dan tidak dapat dikembalikan.');
            });

            // ---------------- penjelasan lebih lanjut (catatan halaman)
            var nf = $('dpNote'), nt = $('dpNoteTxt');
            if (nf && nt) {
                var nSnap = nt.value, nDirty = $('dpNoteDirty'), nCnt = $('dpNoteCnt');
                var nRefresh = function () {
                    nCnt.textContent = nt.value.length + ' / ' + nt.maxLength;
                    var d = nt.value !== nSnap; nDirty.classList.toggle('on', d);
                    nDirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan';
                };
                nRefresh();
                nt.addEventListener('input', nRefresh);
                nf.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var done = busyBtn($('dpNoteSave'), 'Menyimpan…'), w = nf.querySelector('[data-f="note"]'), fd = new FormData(); fd.set('note', nt.value);
                    w.classList.remove('err'); w.querySelector('[data-msg]').textContent = '';
                    post('savenote', fd).then(function (j) {
                        toast(j.message || 'Selesai.', !j.ok);
                        if (!j.ok) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = (j.errors || {}).note || ''; return; }
                        nSnap = nt.value; nRefresh();
                        if (j.reset) reloadSoon();
                    }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
                });
                window.addEventListener('beforeunload', function (e) { if (!leaving && nt.value !== nSnap) { e.preventDefault(); e.returnValue = ''; } });
            }

            var salin = $('dpSalin');
            if (salin) salin.addEventListener('click', function () {
                confirmPost(salin, 'salin', {}, 'Salin seluruh data ' + ENTITY + ' tahun ' + salin.dataset.tahun + ' ke tahun ini?\n\nData langsung tersimpan; periksa dan perbarui bila ada perubahan.');
            });

            function findRow(id) { return rows.filter(function (r) { return r.id === +id; })[0]; }
            list.addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return;
                if (b.dataset.edit) return openDialog(findRow(b.dataset.edit));
                if (!b.dataset.del) return;
                var r = findRow(b.dataset.del);
                if (!r || !confirm('Hapus data ' + r.nama + '?')) return;
                var done = busyBtn(b, ''), fd = new FormData(); fd.set('id', r.id);
                post('delete', fd).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) return done();
                    if (j.reset || !j.rows.length) return reloadSoon();
                    rows = j.rows; render();
                }).catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            // ---------------- dialog tambah / ubah
            var dlg = $('dpDialog'), form = $('dpForm'), box = $('dpPhotoBox'), img = $('dpPhotoImg'), fileIn = $('dpFoto'), unfoto = $('dpUnfoto'), blob = null;
            var nikCnt = form.querySelector('[data-cnt="nik"]');
            function clearErr() {
                form.querySelectorAll('.pu-field.err').forEach(function (n) { n.classList.remove('err'); });
                form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; });
            }
            function nikCount() { if (nikCnt) nikCnt.textContent = form.elements.nik.value.length + ' / ' + form.elements.nik.maxLength; }
            function setPhoto(src) {
                if (!HAS_FOTO) return;
                if (blob) { URL.revokeObjectURL(blob); blob = null; }
                img.hidden = !src; if (src) img.src = src; else img.removeAttribute('src');
                box.classList.toggle('has', !!src); unfoto.hidden = !src;
            }
            function openDialog(r) {
                clearErr(); form.reset();
                form.elements.id.value = r ? r.id : '';
                form.elements.hapusfoto.value = '0';
                if (r) Object.keys(r).forEach(function (k) {
                    var el = form.elements[k]; if (!el || el.type === 'file' || k === 'id') return;
                    var v = r[k] || '';
                    el.value = v === '' ? '' : el.hasAttribute('data-rp') ? rp(v) : el.hasAttribute('data-pct') ? pct(v) : v;
                });
                setPhoto(r && r.foto ? r.foto : '');
                nikCount();
                $('dpDialogTitle').textContent = r ? 'Ubah Data ' + r.nama : 'Tambah ' + ENTITY;
                dlg.showModal ? dlg.showModal() : dlg.setAttribute('open', '');
                setTimeout(function () { form.elements.nama.focus(); }, 30);
            }
            function closeDialog() { setPhoto(''); dlg.close ? dlg.close() : dlg.removeAttribute('open'); }
            $('dpAdd').addEventListener('click', function () { openDialog(null); });
            dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('[data-close]')) closeDialog(); });
            if (HAS_FOTO) fileIn.addEventListener('change', function () {
                var f = fileIn.files[0]; if (!f) return;
                if (f.size > MAXKB * 1024) { toast('Ukuran foto maksimal ' + (MAXKB / 1024) + ' MB.', true); fileIn.value = ''; return; }
                setPhoto(''); blob = URL.createObjectURL(f); img.src = blob; img.hidden = false; box.classList.add('has'); unfoto.hidden = false;
                form.elements.hapusfoto.value = '0';
            });
            if (HAS_FOTO) unfoto.addEventListener('click', function () { fileIn.value = ''; setPhoto(''); form.elements.hapusfoto.value = '1'; });
            form.addEventListener('input', function (e) {
                if (e.target.name === 'nik') { e.target.value = e.target.value.replace(/\D/g, ''); nikCount(); }
                if (e.target.hasAttribute('data-rp')) { var d = e.target.value.replace(/\D/g, '').slice(0, 18); e.target.value = d ? rp(d) : ''; }
                if (e.target.hasAttribute('data-pct')) e.target.value = e.target.value.replace(/[^\d,.]/g, '').replace('.', ',').replace(/(,.*?),/g, '$1');
                var w = e.target.closest('.pu-field'); if (w) { w.classList.remove('err'); w.querySelector('[data-msg]').textContent = ''; }
            });
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var done = busyBtn($('dpSave'), 'Menyimpan…'), fd = new FormData(form);
                if (HAS_FOTO && !fileIn.files.length) fd.delete('foto');
                clearErr();
                post('save', fd).then(function (j) {
                    if (!j.ok) {
                        toast(j.message || 'Gagal.', true);
                        var first = null;
                        Object.keys(j.errors || {}).forEach(function (k) {
                            var w = form.querySelector('[data-f="' + k + '"]'); if (!w) return;
                            w.classList.add('err'); w.querySelector('[data-msg]').textContent = j.errors[k]; first = first || w;
                        });
                        if (first) first.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        return;
                    }
                    toast(j.message);
                    var wasEmpty = !rows.length;
                    closeDialog();
                    rows = j.rows || rows; render();
                    if (j.reset || wasEmpty) reloadSoon();   // status persetujuan / tombol berubah
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            });
            window.addEventListener('beforeunload', function (e) { if (!leaving && dlg.open) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => $cfg['page']]) ?>
<?php endif; ?>
