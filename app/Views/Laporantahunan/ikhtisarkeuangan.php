<?php
/**
 * Ikhtisar Data Keuangan Penting (A.03.02) — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $values, $showPoslain, $tampilkanlain, $poslain, $penjelasan, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Pemeriksaan laba dihitung di browser (bantuan, tidak disimpan).
 */
use App\Models\M_ikhtisarkeuangan as M;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
$rp = static fn(string $v): string => $v === '' ? '' : (str_starts_with($v, '-') ? '-' : '') . number_format(abs((float) $v), 0, ',', '.');
$checks = ['3104040300' => 'sebelum pajak = (pendapatan − beban operasional) + (pendapatan − beban non operasional)', '3104040400' => 'jumlah laba = laba sebelum pajak − taksiran pajak'];
$lainRows = $poslain ?: [['', '']];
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
                <span class="pu-kicker">Laporan Tahunan · Perkembangan Usaha BPR · A.03.02</span>
                <h1 class="pu-title"><?= esc($judul) ?></h1>
                <div class="pu-meta">
                    <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                    <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
                </div>
            </div>
            <div class="pu-status">
                <div class="pu-chip <?= $approved ? 'ok' : '' ?>">
                    <i class="fas <?= $approved ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <div><b>Direktur Utama</b><small><?= $approved ? 'Disetujui · ' . esc(date('d/m/Y H:i', strtotime($approval['at']))) : ($filled ? 'Menunggu persetujuan' : 'Data belum diisi') ?></small></div>
                </div>
            </div>
        </header>

        <?php if (!$canEdit): ?>
            <div class="pu-note"><i class="fas fa-eye"></i> Mode baca — hanya Pengelola (PE) atau Admin yang dapat mengubah data.</div>
        <?php elseif ($approved): ?>
            <div class="pu-note warn"><i class="fas fa-info-circle"></i> Data sudah disetujui. Perubahan data akan me-reset persetujuan.</div>
        <?php endif; ?>

        <form id="ikForm" autocomplete="off" novalidate>
            <section class="pu-card">
                <div class="pu-card-head">
                    <h2><i class="fas fa-file-invoice-dollar"></i> Ikhtisar Data Keuangan Penting</h2>
                    <?php if ($canEdit): ?>
                        <div class="pu-card-tools">
                            <button type="button" class="pu-btn pu-btn-light ik-clear"><i class="fas fa-times-circle"></i> Kosongkan</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="pu-card-body">
                    <p class="ik-hint"><i class="fas fa-info-circle"></i> Sumber: Form Kode 02.00 Laporan Bulanan periode akhir tahun, dalam <b>rupiah penuh</b>. Gunakan tanda minus (−) untuk rugi.</p>

                    <div class="ik-list">
                        <?php foreach (M::ITEMS as $sandi => [$label, $neg]): $f = 'n' . $sandi; $isLaba = isset($checks[$sandi]); ?>
                            <div class="ik-row <?= $isLaba ? 'laba' : '' ?>" data-f="<?= $f ?>">
                                <label class="ik-label" for="ik_<?= $f ?>"><?= esc($label) ?></label>
                                <span class="ik-input"><span>Rp</span><input id="ik_<?= $f ?>" class="ik-in" name="<?= $f ?>" value="<?= esc($rp($values[$f]), 'attr') ?>"
                                    inputmode="<?= $neg ? 'text' : 'numeric' ?>" placeholder="0" <?= $neg ? 'data-neg' : '' ?> <?= $ro ?>></span>
                                <?php if ($isLaba): ?>
                                    <small class="ik-check" data-check="<?= $sandi ?>" title="<?= esc('Pemeriksaan: ' . $checks[$sandi], 'attr') ?>"></small>
                                <?php endif; ?>
                                <small class="ik-err" data-msg="<?= $f ?>"></small>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($showPoslain): ?>
                    <!-- Pos tertentu lainnya (disembunyikan: Ikhtisarkeuangan::SHOW_POSLAIN) -->
                    <div class="ik-lain" data-f="poslain">
                        <label class="ik-switch">
                            <input type="checkbox" name="tampilkanlain" value="1" <?= $tampilkanlain ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                            <span class="ik-track" aria-hidden="true"></span>
                            <span>Pos tertentu lainnya untuk ikhtisar utama <b id="ikLainState"><?= $tampilkanlain ? 'Ditampilkan' : 'Tidak Ditampilkan' ?></b></span>
                        </label>
                        <div id="ikLain" <?= $tampilkanlain ? '' : 'hidden' ?>>
                            <div class="ik-lain-list" id="ikLainList">
                                <?php foreach ($lainRows as [$ket, $nom]): ?>
                                    <div class="ik-lain-row">
                                        <input class="pu-input" name="lain_ket[]" value="<?= esc($ket, 'attr') ?>" maxlength="<?= M::MAX_POSLAIN_LABEL ?>" placeholder="Keterangan pos" <?= $ro ?>>
                                        <span class="ik-input"><span>Rp</span><input class="ik-in" name="lain_nom[]" value="<?= esc($nom === '' ? '' : $rp($nom), 'attr') ?>" inputmode="text" placeholder="0" data-neg <?= $ro ?>></span>
                                        <?php if ($canEdit): ?><button type="button" class="pu-btn pu-btn-light pu-btn-icon ik-lain-del" title="Hapus baris"><i class="fas fa-trash"></i></button><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($canEdit): ?>
                                <button type="button" class="pu-btn pu-btn-ghost" id="ikLainAdd"><i class="fas fa-plus"></i> Tambah Pos</button>
                            <?php endif; ?>
                            <div class="pu-foot"><span class="pu-err" data-msg="poslain"></span></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> Penjelasan Lebih Lanjut / Informasi Lainnya</h2></div>
                <div class="pu-card-body">
                    <div class="pu-field" data-f="penjelasan">
                        <label for="ikPj">Penjelasan lebih lanjut <small class="text-muted">(opsional)</small></label>
                        <?php if ($canEdit): ?>
                            <textarea id="ikPj" name="penjelasan" class="pu-input pu-area" rows="4" maxlength="<?= M::MAX_PENJELASAN ?>" data-max="<?= M::MAX_PENJELASAN ?>"
                                placeholder="Tidak wajib, dapat dikosongkan"><?= esc($penjelasan) ?></textarea>
                            <div class="pu-foot"><span class="pu-err" data-msg="penjelasan"></span><span class="pu-count" data-cnt="penjelasan"></span></div>
                        <?php else: ?>
                            <div class="pu-read <?= $penjelasan === '' ? 'empty' : '' ?>"><?= $penjelasan === '' ? 'Belum diisi' : esc($penjelasan) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($canEdit): ?>
                    <div class="pu-savebar">
                        <button type="submit" class="pu-btn pu-btn-primary" id="ikSave"><i class="fas fa-save"></i> Simpan</button>
                        <span class="pu-dirty" id="ikDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                <?php endif; ?>
            </section>
        </form>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary ik-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger ik-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .ik-hint { font-size: .8rem; color: var(--mut); margin: 0 0 12px; }
    .ik-hint i { color: var(--c2); }
    .ik-list { border: 1px solid var(--bd); border-radius: 12px; overflow: hidden; }
    .ik-row { display: grid; grid-template-columns: 1fr minmax(200px, 300px); align-items: center; gap: 4px 14px; padding: 9px 14px; border-top: 1px solid var(--bd); }
    .ik-row:first-child { border-top: 0; }
    .ik-row.laba { background: #f8fafc; }
    .ik-row.laba .ik-label { font-weight: 700; }
    .ik-label { margin: 0; font-size: .88rem; font-weight: 600; color: var(--txt); }
    .ik-input { display: flex; align-items: stretch; min-width: 0; }
    .ik-input > span { display: flex; align-items: center; padding: 0 10px; background: #f1f5f9; border: 1.5px solid var(--bd); border-right: 0; border-radius: 10px 0 0 10px; color: var(--mut); font-weight: 700; font-size: .8rem; }
    .ik-in { flex: 1; min-width: 0; height: 38px; border: 1.5px solid var(--bd); border-radius: 0 10px 10px 0; padding: 0 10px; text-align: right; font-variant-numeric: tabular-nums; font-size: .88rem; color: var(--txt); background: #fff; }
    .ik-in:focus { outline: 0; border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .12); }
    .ik-in[readonly] { background: #f8fafc; }
    .ik-in.neg { color: var(--err); }
    .ik-row.err .ik-in { border-color: var(--err); background: #fef2f2; }
    .ik-check, .ik-err { grid-column: 2; font-size: .72rem; text-align: right; }
    .ik-check:empty, .ik-err:empty { display: none; }
    .ik-check.ok { color: var(--ok); } .ik-check.diff { color: #b45309; }
    .ik-check button { border: 0; background: none; padding: 0 0 0 4px; color: var(--c2); font-weight: 700; font-size: .72rem; cursor: pointer; text-decoration: underline; }
    .ik-err { color: var(--err); }

    .ik-lain { margin-top: 16px; }
    .ik-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: .86rem; color: var(--txt); margin: 0; }
    .ik-switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .ik-track { flex: 0 0 44px; height: 24px; border-radius: 999px; background: #cbd5e1; position: relative; transition: background .15s; }
    .ik-track::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .15s; }
    .ik-switch input:checked + .ik-track { background: var(--c2); }
    .ik-switch input:checked + .ik-track::after { transform: translateX(20px); }
    .ik-switch input:focus-visible + .ik-track { box-shadow: 0 0 0 3px rgba(31, 42, 168, .25); }
    #ikLain { margin-top: 12px; }
    .ik-lain-list { display: grid; gap: 8px; margin-bottom: 10px; }
    .ik-lain-row { display: grid; grid-template-columns: 1fr minmax(200px, 280px) auto; gap: 10px; align-items: center; }

    @media (max-width: 767px) {
        .ik-row { grid-template-columns: 1fr; padding: 10px 12px; }
        .ik-input { grid-column: 1 / -1; }
        .ik-check, .ik-err { grid-column: 1 / -1; }
        .ik-lain-row { grid-template-columns: 1fr auto; }
        .ik-lain-row .ik-input { grid-column: 1; grid-row: 2; }
    }
    @media (prefers-reduced-motion: reduce) { .ik-track, .ik-track::after { transition: none; } }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('ikhtisarkeuangan'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, form = document.getElementById('ikForm'), leaving = false;
            var $ = function (id) { return document.getElementById(id); };

            function toast(msg, err) { var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
            function post(path, fd) {
                fd.set(csrf.name, csrf.value);
                return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); })
                    .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
            }
            function reloadSoon() { leaving = true; setTimeout(function () { location.reload(); }, 700); }
            function busy(btn) { var o = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; return function () { btn.disabled = false; btn.innerHTML = o; }; }

            // ---------------- angka (BigInt: akurat untuk rupiah besar, mendukung negatif)
            var hasBig = typeof BigInt === 'function';
            function parse(v) { var s = String(v || '').trim(), neg = /^[-−(]/.test(s), d = s.replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d === '' ? '' : (neg && d !== '0' ? '-' : '') + d; }
            function fmt(n) { if (n === '') return ''; var neg = n.charAt(0) === '-', d = neg ? n.slice(1) : n; return (neg ? '-' : '') + d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function big(n) { return hasBig ? BigInt(n || '0') : (+n || 0); }
            function val(sandi) { var el = form.elements['n' + sandi]; return el ? parse(el.value) : ''; }
            function paint(el) { el.classList.toggle('neg', el.value.charAt(0) === '-'); }

            // Pemeriksaan laba: tampil "sesuai" atau selisih + tombol "Pakai"
            function check() {
                if (!hasBig) return;
                var sebelum = big(val('4100000000')) - big(val('5100000000')) + big(val('4200000000')) - big(val('5200000000'));
                var jumlah = big(val('3104040300')) - big(val('5300000000'));
                var any = ['4100000000', '5100000000', '4200000000', '5200000000'].some(function (s) { return val(s) !== ''; });
                [['3104040300', sebelum, any], ['3104040400', jumlah, val('3104040300') !== '' || val('5300000000') !== '']].forEach(function (c) {
                    var el = form.querySelector('[data-check="' + c[0] + '"]'); if (!el) return;
                    var cur = val(c[0]), calc = c[1].toString();
                    if (!c[2]) { el.textContent = ''; return; }
                    if (cur !== '' && big(cur) === c[1]) { el.className = 'ik-check ok'; el.innerHTML = '<i class="fas fa-check-circle"></i> Sesuai perhitungan'; return; }
                    el.className = 'ik-check diff';
                    el.innerHTML = '<i class="fas fa-calculator"></i> Perhitungan: Rp ' + fmt(calc) + (CAN_EDIT ? '<button type="button" data-use="' + c[0] + '" data-v="' + calc + '">Pakai</button>' : '');
                });
            }
            form.querySelectorAll('.ik-in').forEach(paint);
            check();

            document.querySelectorAll('.ik-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Ikhtisar Data Keuangan Penting?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            var dirty = $('ikDirty');
            function ser() { return new URLSearchParams(new FormData(form)).toString(); }
            var snap = ser();
            function setDirty() { var d = ser() !== snap; dirty.classList.toggle('on', d); dirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan'; }
            var pj = $('ikPj'), cnt = form.querySelector('[data-cnt="penjelasan"]');
            function count() { cnt.textContent = pj.value.length + ' / ' + pj.dataset.max; }
            count();

            var timer;
            form.addEventListener('input', function (e) {
                var el = e.target;
                if (el.classList.contains('ik-in')) {
                    var raw = el.value, neg = el.hasAttribute('data-neg') && /^\s*[-−(]/.test(raw), d = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 18);
                    el.value = d === '' ? (neg ? '-' : '') : (neg ? '-' : '') + fmt(d);
                    paint(el); check();
                } else if (el === pj) count();
                var w = el.closest('[data-f]'); if (w) { w.classList.remove('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = ''; }
                clearTimeout(timer); timer = setTimeout(setDirty, 150);
            });
            form.addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return;
                if (b.dataset.use) {
                    var el = form.elements['n' + b.dataset.use]; el.value = fmt(b.dataset.v); paint(el); check(); setDirty();
                } else if (b.classList.contains('ik-lain-del')) {
                    var rows = $('ikLainList').children;
                    if (rows.length > 1) b.closest('.ik-lain-row').remove(); else b.closest('.ik-lain-row').querySelectorAll('input').forEach(function (i) { i.value = ''; });
                    setDirty();
                }
            });

            // Pos tertentu lainnya
            var sw = form.elements.tampilkanlain;
            if (sw) sw.addEventListener('change', function () { $('ikLain').hidden = !sw.checked; $('ikLainState').textContent = sw.checked ? 'Ditampilkan' : 'Tidak Ditampilkan'; setDirty(); });
            if ($('ikLainAdd')) $('ikLainAdd').addEventListener('click', function () {
                var list = $('ikLainList');
                if (list.children.length >= <?= M::MAX_POSLAIN ?>) return toast('Maksimal <?= M::MAX_POSLAIN ?> pos lainnya.', true);
                var r = list.lastElementChild.cloneNode(true);
                r.querySelectorAll('input').forEach(function (i) { i.value = ''; i.classList.remove('neg'); });
                list.appendChild(r); r.querySelector('input').focus();
            });

            document.querySelector('.ik-clear').addEventListener('click', function () {
                var b = this;
                if (!confirm('Kosongkan seluruh nilai Ikhtisar Data Keuangan Penting?\n\nData langsung dihapus dan persetujuan di-reset.')) return;
                var done = busy(b);
                post('kosongkan', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            function save() {
                var done = busy($('ikSave'));
                form.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); });
                form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; });
                post('save', new FormData(form)).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) {
                        var first = null;
                        Object.keys(j.errors || {}).forEach(function (k) {
                            var w = form.querySelector('[data-f="' + k + '"]'); if (!w) return;
                            w.classList.add('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = j.errors[k]; first = first || w;
                        });
                        if (first) first.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        return;
                    }
                    snap = ser(); setDirty();
                    if (j.reload) reloadSoon();
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            }
            form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
            document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });
            window.addEventListener('beforeunload', function (e) { if (!leaving && ser() !== snap) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => 'Ikhtisarkeuangan']) ?>
<?php endif; ?>
