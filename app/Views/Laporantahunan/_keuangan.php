<?php
/**
 * Tampilan bersama laporan keuangan tahunan dua kolom (Posisi Keuangan B.01.00, Laba Rugi B.02.00) — gaya transparansi.css (pu-*).
 * Variabel (KeuanganTahunanController): $judul, $kode, $sumber, $kolom, $showSandi, $summary, $checks, $sections, $maxPenjelasan,
 *   $route, $values, $penjelasan, $lalu, $periode, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Ringkasan & pemeriksaan dihitung di browser (bantuan, tidak disimpan).
 */
use App\Models\M_keuangantahunan as K;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
$rp = static fn(string $v): string => $v === '' ? '' : (str_starts_with($v, '-') ? '-' : '') . number_format(abs((float) $v), 0, ',', '.');
$th = $periode ? (int) $periode['tahun'] : 0;
$cols = ['c' => $th, 'p' => $th - 1];
$kind = [K::POS => '', K::SUB => ' grp', K::TOTAL => ' total'];
$page = ucfirst($route);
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
                <span class="pu-kicker">Laporan Tahunan · Laporan Keuangan Tahunan · <?= esc($kode) ?></span>
                <h1 class="pu-title"><?= esc($judul) ?></h1>
                <div class="pu-meta">
                    <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                    <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= $th ?></span>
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

        <section class="pu-card">
            <div class="pu-card-head">
                <h2><i class="fas fa-clipboard-check"></i> Ringkasan <?= esc($judul) ?></h2>
                <?php if ($canEdit): ?>
                    <div class="pu-card-tools">
                        <?php if ($lalu): ?>
                            <button type="button" class="pu-btn pu-btn-ghost pk-copy" title="Isi kolom <?= $th - 1 ?> dari laporan tahun <?= $th - 1 ?>"><i class="fas fa-copy"></i> Salin <?= esc(strtolower($kolom)) ?> <?= $th - 1 ?></button>
                        <?php endif; ?>
                        <button type="button" class="pu-btn pu-btn-light pk-clear"><i class="fas fa-times-circle"></i> Kosongkan</button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <p class="pk-hint"><i class="fas fa-info-circle"></i> Sumber: <?= esc($sumber) ?>, dalam <b>rupiah penuh</b>. Gunakan tanda minus (−) untuk nilai negatif.</p>
                <div class="pk-sum">
                    <?php foreach ($cols as $k => $y): ?>
                        <div class="pk-sum-col">
                            <div class="pk-sum-y"><?= esc($kolom) ?> <?= $y ?></div>
                            <?php foreach ($summary as [$label, $s]): ?>
                                <div class="pk-sum-line"><span><?= esc($label) ?></span><b data-sum="<?= $k . $s ?>">–</b></div>
                            <?php endforeach; ?>
                            <?php if ($checks): ?>
                                <ul class="pk-checks">
                                    <?php foreach ($checks as $i => $c): ?><li data-chk="<?= $k . $i ?>"></li><?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <form id="pkForm" autocomplete="off" novalidate>
            <?php foreach ($sections as [$title, $icon, $items]): ?>
                <section class="pu-card pk-sec">
                    <div class="pu-card-head"><h2><i class="fas <?= $icon ?>"></i> <?= esc($title) ?></h2></div>
                    <div class="pk-table">
                        <div class="pk-row pk-headrow" aria-hidden="true">
                            <span class="pk-label">Keterangan</span>
                            <?php foreach ($cols as $y): ?><span class="pk-cell"><?= esc($kolom) ?> <?= $y ?> (Rp)</span><?php endforeach; ?>
                        </div>
                        <?php foreach ($items as $sandi => [$label, $lvl, $type]): ?>
                            <div class="pk-row<?= $kind[$type] ?> l<?= (int) $lvl ?>">
                                <span class="pk-label"><?= $showSandi ? '<small class="pk-sandi">' . $sandi . '</small>' : '' ?><?= esc($label) ?></span>
                                <?php foreach ($cols as $k => $y): $f = $k . $sandi; $v = $rp($values[$f]); ?>
                                    <span class="pk-cell" data-f="<?= $f ?>" data-y="<?= $y ?>"><input class="pk-in<?= str_starts_with($v, '-') ? ' neg' : '' ?>" name="<?= $f ?>" value="<?= $v ?>" inputmode="text" placeholder="0" aria-label="<?= esc($label . ' ' . $y, 'attr') ?>" <?= $ro ?>><small class="pk-err" data-msg="<?= $f ?>"></small></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> Penjelasan Lebih Lanjut / Informasi Lainnya</h2></div>
                <div class="pu-card-body">
                    <div class="pu-field" data-f="penjelasan">
                        <label for="pkPj">Penjelasan lebih lanjut <small class="text-muted">(opsional)</small></label>
                        <?php if ($canEdit): ?>
                            <textarea id="pkPj" name="penjelasan" class="pu-input pu-area" rows="4" maxlength="<?= $maxPenjelasan ?>" data-max="<?= $maxPenjelasan ?>"
                                placeholder="Tidak wajib, dapat dikosongkan"><?= esc($penjelasan) ?></textarea>
                            <div class="pu-foot"><span class="pu-err" data-msg="penjelasan"></span><span class="pu-count" data-cnt="penjelasan"></span></div>
                        <?php else: ?>
                            <div class="pu-read <?= $penjelasan === '' ? 'empty' : '' ?>"><?= $penjelasan === '' ? 'Belum diisi' : esc($penjelasan) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($canEdit): ?>
                    <div class="pu-savebar">
                        <button type="submit" class="pu-btn pu-btn-primary" id="pkSave"><i class="fas fa-save"></i> Simpan</button>
                        <span class="pu-dirty" id="pkDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                <?php endif; ?>
            </section>
        </form>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary pk-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger pk-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .pk-hint { font-size: .8rem; color: var(--mut); margin: 0 0 12px; }
    .pk-hint i { color: var(--c2); }

    .pk-sum { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }
    .pk-sum-col { min-width: 0; border: 1px solid var(--bd); border-radius: 12px; padding: 12px 14px; background: #f8fafc; }
    .pk-sum-y { font-size: .74rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--c2); margin-bottom: 6px; }
    .pk-sum-line { display: flex; justify-content: space-between; gap: 10px; font-size: .84rem; padding: 3px 0; }
    .pk-sum-line span { color: var(--mut); min-width: 0; }
    .pk-sum-line b { flex: 0 0 auto; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
    .pk-sum-line b.neg { color: var(--err); }
    .pk-checks { list-style: none; margin: 8px 0 0; padding: 8px 0 0; border-top: 1px dashed var(--bd); display: grid; gap: 4px; }
    .pk-checks li { font-size: .78rem; font-weight: 600; }
    .pk-checks li.ok { color: var(--ok); } .pk-checks li.diff { color: #b45309; } .pk-checks li.none { color: var(--mut); font-weight: 500; }
    .pk-checks button { border: 0; background: none; padding: 0 0 0 4px; color: var(--c2); font-weight: 700; font-size: .76rem; cursor: pointer; text-decoration: underline; }

    .pk-table { border-top: 1px solid var(--bd); }
    .pk-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(150px, 210px) minmax(150px, 210px); gap: 10px; align-items: center; padding: 6px 20px; border-top: 1px solid #f1f5f9; }
    .pk-row:hover { background: #fafbff; }
    .pk-row:last-child { border-radius: 0 0 15px 15px; }
    .pk-headrow { background: #f1f5f9; border-top: 0; padding-top: 8px; padding-bottom: 8px; font-size: .74rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: var(--mut); }
    .pk-headrow:hover { background: #f1f5f9; }
    .pk-headrow .pk-cell { text-align: right; padding-right: 10px; }
    .pk-label { min-width: 0; font-size: .86rem; color: var(--txt); line-height: 1.35; position: relative; }
    .pk-row.l1 .pk-label { padding-left: 18px; }
    .pk-row.l2 .pk-label { padding-left: 36px; }
    .pk-row.l1:not(.grp) .pk-label, .pk-row.l2 .pk-label { color: #475569; font-size: .83rem; }
    .pk-row.l1:not(.grp) .pk-label::before, .pk-row.l2 .pk-label::before { content: ''; position: absolute; top: .2em; width: 8px; height: .6em; border-left: 1.5px solid #cbd5e1; border-bottom: 1.5px solid #cbd5e1; border-bottom-left-radius: 3px; left: 4px; }
    .pk-row.l2 .pk-label::before { left: 22px; }
    .pk-sandi { display: inline-block; margin-right: 8px; font-size: .7rem; color: var(--mut); font-variant-numeric: tabular-nums; }
    .pk-row.grp { background: #f8fafc; }
    .pk-row.grp .pk-label { font-weight: 700; color: #334155; }
    .pk-row.total { background: #eef2ff; border-top: 1px solid #c7d2fe; padding-top: 10px; padding-bottom: 10px; }
    .pk-row.total .pk-label { font-weight: 800; color: var(--c1); letter-spacing: .02em; }
    .pk-row.total .pk-in { font-weight: 700; border-color: #a5b4fc; }
    .pk-cell { min-width: 0; display: flex; flex-direction: column; }
    .pk-in { width: 100%; min-width: 0; height: 34px; border: 1.5px solid var(--bd); border-radius: 9px; padding: 0 10px; text-align: right; font-variant-numeric: tabular-nums; font-size: .86rem; color: var(--txt); background: #fff; }
    .pk-in:focus { outline: 0; border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .12); }
    .pk-in[readonly] { background: #f8fafc; }
    .pk-in.neg { color: var(--err); }
    .pk-cell.err .pk-in { border-color: var(--err); background: #fef2f2; }
    .pk-err { color: var(--err); font-size: .7rem; text-align: right; }
    .pk-err:empty { display: none; }

    @media (max-width: 767px) {
        .pk-sum { grid-template-columns: minmax(0, 1fr); }
        .pk-headrow { display: none; }
        .pk-row { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 4px 8px; padding: 10px 14px; }
        .pk-label { grid-column: 1 / -1; }
        .pk-row.l1 .pk-label { padding-left: 16px; }
        .pk-row.l2 .pk-label { padding-left: 30px; }
        .pk-row.l2 .pk-label::before { left: 18px; }
        .pk-cell::before { content: attr(data-y); font-size: .66rem; font-weight: 700; color: var(--mut); margin-bottom: 2px; }
        .pk-in { height: 38px; }
    }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url($route), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, form = document.getElementById('pkForm'), leaving = false;
            var SUMMARY = <?= json_encode(array_column($summary, 1)) ?>, CHECKS = <?= json_encode($checks, JSON_UNESCAPED_UNICODE) ?>;
            var LALU = <?= json_encode((object) $lalu) ?>, PREV = <?= json_encode((string) ($th - 1)) ?>, JUDUL = <?= json_encode($judul) ?>;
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
            function val(f) { var el = form.elements[f]; return el ? parse(el.value) : ''; }
            function paint(el) { el.classList.toggle('neg', el.value.charAt(0) === '-'); }

            // Ringkasan + pemeriksaan: hasil = Σ tanda × pos (per kolom tahun); kosong = 0, dilewati bila seluruh rincian kosong
            function summary() {
                ['c', 'p'].forEach(function (k) {
                    SUMMARY.forEach(function (s) {
                        var v = val(k + s), b = document.querySelector('[data-sum="' + k + s + '"]');
                        b.textContent = v === '' ? '–' : 'Rp ' + fmt(v); b.classList.toggle('neg', v.charAt(0) === '-');
                    });
                    if (!hasBig) return;
                    CHECKS.forEach(function (c, i) {
                        var el = document.querySelector('[data-chk="' + k + i + '"]'), target = val(k + c[1]), any = false, sum = BigInt(0);
                        Object.keys(c[2]).forEach(function (s) { var v = val(k + s); if (v !== '') { any = true; sum += BigInt(v) * BigInt(c[2][s]); } });
                        if (!any) { el.className = 'none'; el.innerHTML = '<i class="far fa-circle"></i> ' + c[0]; return; }
                        if (target !== '' && BigInt(target) === sum) { el.className = 'ok'; el.innerHTML = '<i class="fas fa-check-circle"></i> ' + c[0]; return; }
                        el.className = 'diff';
                        el.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + c[0] + ': perhitungan Rp ' + fmt(sum.toString())
                            + (CAN_EDIT ? '<button type="button" data-use="' + k + c[1] + '" data-v="' + sum.toString() + '">Pakai</button>' : '');
                    });
                });
            }
            summary();

            document.querySelectorAll('.pk-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui ' + JUDUL + '?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            var dirty = $('pkDirty');
            function ser() { return new URLSearchParams(new FormData(form)).toString(); }
            var snap = ser();
            function setDirty() { var d = ser() !== snap; dirty.classList.toggle('on', d); dirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan'; }
            var pj = $('pkPj'), cnt = form.querySelector('[data-cnt="penjelasan"]');
            function count() { cnt.textContent = pj.value.length + ' / ' + pj.dataset.max; }
            count();
            function clearErr(w) { if (!w) return; w.classList.remove('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = ''; }

            var timer;
            form.addEventListener('input', function (e) {
                var el = e.target;
                if (el.classList.contains('pk-in')) {
                    var raw = el.value, neg = /^\s*[-−(]/.test(raw), d = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 18);
                    el.value = d === '' ? (neg ? '-' : '') : (neg ? '-' : '') + fmt(d);
                    paint(el);
                } else if (el === pj) count();
                clearErr(el.closest('[data-f]'));
                clearTimeout(timer); timer = setTimeout(function () { summary(); setDirty(); }, 150);
            });
            // Enter = pindah ke isian berikutnya (bukan submit)
            form.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' || !e.target.classList.contains('pk-in')) return;
                e.preventDefault();
                var all = Array.prototype.slice.call(form.querySelectorAll('.pk-in')), i = all.indexOf(e.target);
                if (all[i + 1]) { all[i + 1].focus(); all[i + 1].select(); }
            });
            // "Pakai" hasil perhitungan
            document.querySelector('.pk-sum').addEventListener('click', function (e) {
                var b = e.target.closest('[data-use]'); if (!b) return;
                var el = form.elements[b.dataset.use]; el.value = fmt(b.dataset.v); paint(el); clearErr(el.parentNode); summary(); setDirty();
            });

            var copyBtn = document.querySelector('.pk-copy'), prevIns = form.querySelectorAll('input.pk-in[name^="p"]');
            if (copyBtn) copyBtn.addEventListener('click', function () {
                var filled = Array.prototype.some.call(prevIns, function (i) { return i.value !== ''; });
                if (filled && !confirm('Kolom ' + PREV + ' sudah berisi. Timpa dengan data dari laporan tahun ' + PREV + '?')) return;
                prevIns.forEach(function (i) { var s = i.name.slice(1); i.value = LALU[s] ? fmt(LALU[s]) : ''; paint(i); });
                summary(); setDirty(); toast('Kolom ' + PREV + ' terisi. Periksa lalu klik Simpan.');
            });

            document.querySelector('.pk-clear').addEventListener('click', function () {
                var b = this;
                if (!confirm('Kosongkan seluruh nilai ' + JUDUL + ' (kedua tahun)?\n\nData langsung dihapus dan persetujuan di-reset. Penjelasan tidak dihapus.')) return;
                var done = busy(b);
                post('kosongkan', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            function save() {
                var done = busy($('pkSave'));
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
    <?= view('templates/komentar', ['komentarPage' => $page]) ?>
<?php endif; ?>
