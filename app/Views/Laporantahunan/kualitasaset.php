<?php
/**
 * Kualitas Aset Produktif & Rasio Keuangan — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $values, $penjelasan, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Total (Kredit yang Diberikan, Jumlah Aset Produktif, kolom Jumlah) dihitung di browser — tidak disimpan.
 */
use App\Models\M_kualitasaset as M;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
$rp = static fn(string $v): string => $v === '' ? '' : number_format((float) $v, 0, ',', '.');
$pc = static fn(string $v): string => $v === '' ? '' : number_format((float) $v, 2, ',', '.');
$cell = static function (string $f, string $v) use ($ro, $rp): string {
    return '<td><input class="ka-in" name="' . $f . '" value="' . esc($rp($v), 'attr') . '" inputmode="numeric" placeholder="-" aria-label="' . $f . '" ' . $ro . '>'
        . '<small class="ka-err" data-msg="' . $f . '"></small></td>';
};
$sumRow = static function (string $key, string $label, string $cls) {
    $h = '<tr class="' . $cls . '"><th scope="row">' . esc($label) . '</th>';
    foreach (array_keys(M::COLS) as $c) {
        $h .= '<td><output data-sum="' . $key . '_' . $c . '">-</output></td>';
    }
    return $h . '<td><output data-sum="' . $key . '_j">-</output></td></tr>';
};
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
                <span class="pu-kicker">Laporan Tahunan · Perkembangan Usaha BPR</span>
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

        <form id="kaForm" autocomplete="off" novalidate>
            <!-- Kualitas aset produktif -->
            <section class="pu-card">
                <div class="pu-card-head">
                    <h2><i class="fas fa-layer-group"></i> Kualitas Aset Produktif</h2>
                    <?php if ($canEdit): ?>
                        <div class="pu-card-tools">
<?php /* Tombol Template & Impor Excel disembunyikan (endpoint template/import tetap tersedia):
                            <a class="pu-btn pu-btn-light" href="<?= site_url('kualitasaset/template') ?>"><i class="fas fa-download"></i> Template Excel</a>
                            <label class="pu-btn pu-btn-light ka-import"><i class="fas fa-file-excel"></i> Impor Excel<input type="file" accept=".xlsx,.xls" hidden></label>
*/ ?>
                            <button type="button" class="pu-btn pu-btn-light ka-clear" data-part="aset"><i class="fas fa-times-circle"></i> Kosongkan</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="pu-card-body">
                    <p class="ka-hint"><i class="fas fa-info-circle"></i> Seluruh aset produktif sesuai SEOJK 16/SEOJK.03/2024, dalam <b>rupiah penuh</b>.
                        <?php if ($canEdit): ?>Bisa juga salin blok sel dari Excel lalu tempel (Ctrl+V) pada sel pertama.<?php endif; ?></p>
                    <div class="ka-scroll">
                        <table class="ka-table">
                            <colgroup><col class="k"><?= str_repeat("<col>", count(M::COLS) + 1) ?></colgroup>
                            <thead>
                                <tr><th scope="col">Keterangan</th>
                                    <?php foreach (M::COLS as $label): ?><th scope="col"><?= esc($label) ?> <small>(Rp)</small></th><?php endforeach; ?>
                                    <th scope="col">Jumlah <small>(Rp)</small></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach (M::ROWS as $key => $label): ?>
                                    <?php if ($key === M::KREDIT[0]) echo $sumRow('kredit', 'Kredit yang Diberikan', 'ka-sub'); ?>
                                    <tr class="<?= in_array($key, M::KREDIT, true) ? 'ka-child' : '' ?>" data-row="<?= $key ?>">
                                        <th scope="row"><?= esc($label) ?></th>
                                        <?php foreach (array_keys(M::COLS) as $c): echo $cell("{$key}_{$c}", $values["{$key}_{$c}"]); endforeach; ?>
                                        <td><output data-sum="<?= $key ?>_j">-</output></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot><?= $sumRow('total', 'Jumlah Aset Produktif', 'ka-total') ?></tfoot>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Rasio keuangan -->
            <section class="pu-card">
                <div class="pu-card-head">
                    <h2><i class="fas fa-percentage"></i> Rasio Keuangan</h2>
                    <?php if ($canEdit): ?>
                        <div class="pu-card-tools">
                            <button type="button" class="pu-btn pu-btn-light ka-clear" data-part="rasio"><i class="fas fa-times-circle"></i> Kosongkan</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="pu-card-body">
                    <p class="ka-hint"><i class="fas fa-info-circle"></i> Sumber: Form Kode 00.08 Laporan Bulanan periode akhir tahun. Nilai dalam persen, maks. 2 angka desimal.</p>
                    <div class="ka-ratios">
                        <?php foreach (M::RATIOS as $sandi => $label): $f = 'r' . $sandi; ?>
                            <label class="ka-ratio" data-f="<?= $f ?>">
                                <span class="ka-rlabel"><?= esc($label) ?></span>
                                <span class="ka-rinput"><input class="ka-in ka-pct" name="<?= $f ?>" value="<?= esc($pc($values[$f]), 'attr') ?>" inputmode="decimal" placeholder="0,00" <?= $ro ?>><i>%</i></span>
                                <small class="ka-err" data-msg="<?= $f ?>"></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Penjelasan -->
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> Penjelasan Lebih Lanjut / Informasi Lainnya</h2></div>
                <div class="pu-card-body">
                    <div class="pu-field" data-f="penjelasan">
                        <label for="kaPj">Penjelasan lebih lanjut <small class="text-muted">(opsional)</small></label>
                        <?php if ($canEdit): ?>
                            <textarea id="kaPj" name="penjelasan" class="pu-input pu-area" rows="4" maxlength="<?= M::MAX_PENJELASAN ?>" data-max="<?= M::MAX_PENJELASAN ?>"><?= esc($penjelasan) ?></textarea>
                            <div class="pu-foot"><span class="pu-err" data-msg="penjelasan"></span><span class="pu-count" data-cnt="penjelasan"></span></div>
                        <?php else: ?>
                            <div class="pu-read <?= $penjelasan === '' ? 'empty' : '' ?>"><?= $penjelasan === '' ? 'Belum diisi' : esc($penjelasan) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($canEdit): ?>
                    <div class="pu-savebar">
                        <button type="submit" class="pu-btn pu-btn-primary" id="kaSave"><i class="fas fa-save"></i> Simpan</button>
                        <span class="pu-dirty" id="kaDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                <?php endif; ?>
            </section>
        </form>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary ka-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger ka-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .ka-hint { font-size: .8rem; color: var(--mut); margin: 0 0 12px; }
    .ka-hint i { color: var(--c2); }
    .ka-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid var(--bd); border-radius: 12px; }
    .ka-table { width: 100%; min-width: 860px; table-layout: fixed; border-collapse: separate; border-spacing: 0; font-size: .82rem; }
    .ka-table col.k { width: 21%; }
    .ka-table th, .ka-table td { padding: 6px 5px; border-bottom: 1px solid var(--bd); vertical-align: middle; }
    .ka-table thead th { background: #f8fafc; color: var(--txt); font-weight: 700; text-align: right; white-space: nowrap; font-size: .78rem; }
    .ka-table thead th small { color: var(--mut); font-weight: 600; }
    .ka-table thead th:first-child, .ka-table tbody th, .ka-table tfoot th { text-align: left; }
    .ka-table th[scope="row"] { position: sticky; left: 0; z-index: 1; background: #fff; font-weight: 600; color: var(--txt); padding-left: 10px; box-shadow: 1px 0 0 var(--bd); }
    .ka-table thead th:first-child { position: sticky; left: 0; z-index: 2; background: #f8fafc; box-shadow: 1px 0 0 var(--bd); }
    .ka-child th[scope="row"] { padding-left: 22px; font-weight: 500; color: #475569; }
    .ka-sub th, .ka-sub td { background: #f8fafc !important; font-weight: 700; }
    .ka-total th, .ka-total td { background: #eef2ff !important; font-weight: 800; color: var(--c1); border-bottom: 0; }
    .ka-in { width: 100%; min-width: 0; height: 34px; border: 1.5px solid var(--bd); border-radius: 8px; padding: 0 8px; text-align: right; font-variant-numeric: tabular-nums; font-size: .84rem; color: var(--txt); background: #fff; }
    .ka-in:focus { outline: 0; border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .12); }
    .ka-in[readonly] { background: #f8fafc; }
    .ka-in.err { border-color: var(--err); background: #fef2f2; }
    .ka-table output { display: block; text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; padding: 0 4px; }
    .ka-err { display: block; color: var(--err); font-size: .7rem; text-align: right; }
    .ka-err:empty { display: none; }

    .ka-ratios { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 22px; }
    .ka-ratio { display: grid; grid-template-columns: 1fr 150px; align-items: center; gap: 10px; padding: 8px 12px; border: 1.5px solid var(--bd); border-radius: 12px; margin: 0; cursor: text; }
    .ka-ratio:focus-within { border-color: #a5b4fc; background: #f8faff; }
    .ka-rlabel { font-size: .84rem; font-weight: 600; color: var(--txt); line-height: 1.3; }
    .ka-rinput { display: flex; align-items: center; gap: 6px; }
    .ka-rinput i { font-style: normal; font-weight: 700; color: var(--mut); }
    .ka-ratio .ka-in { min-width: 0; }
    .ka-ratio .ka-err { grid-column: 1 / -1; }
    .ka-import { margin: 0; }
    .ka-clear { color: #b45309 !important; }

    @media (max-width: 991px) { .ka-ratios { grid-template-columns: 1fr; } }
    @media (max-width: 575px) {
        .ka-ratio { grid-template-columns: 1fr; }
        .ka-rinput { grid-column: 1 / -1; }
        .ka-table { min-width: 780px; } .ka-table col.k { width: 150px; }
    }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('kualitasaset'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var ROWS = <?= json_encode(array_keys(M::ROWS)) ?>, KREDIT = <?= json_encode(M::KREDIT) ?>, COLS = <?= json_encode(array_keys(M::COLS)) ?>;
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, form = document.getElementById('kaForm'), leaving = false;
            var $ = function (id) { return document.getElementById(id); };

            function toast(msg, err) { var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
            function post(path, fd) {
                fd.set(csrf.name, csrf.value);
                return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); })
                    .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
            }
            function reloadSoon() { leaving = true; setTimeout(function () { location.reload(); }, 700); }
            function busy(btn) { var o = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (btn.textContent.trim().split(' ')[0] || ''); return function () { btn.disabled = false; btn.innerHTML = o; }; }

            // ---------------- angka: BigInt agar akurat untuk rupiah besar
            var hasBig = typeof BigInt === 'function';
            function digits(v) { return String(v || '').replace(/\D/g, '').replace(/^0+(?=\d)/, ''); }
            function fmt(d) { return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function add(a, b) { return hasBig ? (BigInt(a || '0') + BigInt(b || '0')).toString() : String((+a || 0) + (+b || 0)); }
            function val(name) { var el = form.elements[name]; return el ? digits(el.value) : ''; }
            function out(key, d) { var o = form.querySelector('[data-sum="' + key + '"]'); if (o) o.textContent = d === '' || d === '0' ? '-' : fmt(d); }
            function recalc() {
                var tot = {}, kre = {};
                ROWS.forEach(function (r) {
                    var j = '0';
                    COLS.forEach(function (c) {
                        var v = val(r + '_' + c) || '0';
                        j = add(j, v);
                        if (KREDIT.indexOf(r) >= 0) kre[c] = add(kre[c], v);
                        tot[c] = add(tot[c], v);
                    });
                    out(r + '_j', j);
                });
                var kj = '0', tj = '0';
                COLS.forEach(function (c) { out('kredit_' + c, kre[c] || '0'); out('total_' + c, tot[c] || '0'); kj = add(kj, kre[c]); tj = add(tj, tot[c]); });
                out('kredit_j', kj); out('total_j', tj);
            }
            recalc();

            document.querySelectorAll('.ka-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Kualitas Aset Produktif & Rasio Keuangan?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            // ---------------- penanda perubahan
            var dirty = $('kaDirty');
            function ser() { return new URLSearchParams(new FormData(form)).toString(); }
            var snap = ser();
            function setDirty() { var d = ser() !== snap; dirty.classList.toggle('on', d); dirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan'; }
            var pj = $('kaPj'), cnt = form.querySelector('[data-cnt="penjelasan"]');
            function count() { cnt.textContent = pj.value.length + ' / ' + pj.dataset.max; }
            count();

            function cleanPct(v) { return v.replace(/[^\d,.\-]/g, '').replace('.', ',').replace(/(?!^)-/g, '').replace(/(,.*?),/g, '$1'); }
            var timer;
            form.addEventListener('input', function (e) {
                var el = e.target;
                if (el.classList.contains('ka-in') && !el.classList.contains('ka-pct')) {
                    var pos = el.value.length - el.selectionStart;
                    el.value = fmt(digits(el.value).slice(0, 18));
                    try { el.setSelectionRange(el.value.length - pos, el.value.length - pos); } catch (x) { }
                    recalc();
                } else if (el.classList.contains('ka-pct')) {
                    el.value = cleanPct(el.value);
                } else if (el === pj) count();
                el.classList.remove('err');
                var m = form.querySelector('[data-msg="' + el.name + '"]'); if (m) m.textContent = '';
                clearTimeout(timer); timer = setTimeout(setDirty, 150);
            });

            // ---------------- tempel blok sel dari Excel (tab / baris baru) mulai dari sel aktif
            form.addEventListener('paste', function (e) {
                var el = e.target;
                if (!el.classList.contains('ka-in') || el.classList.contains('ka-pct')) return;
                var text = (e.clipboardData || window.clipboardData).getData('text');
                if (!/[\t\n]/.test(text.trim())) return;   // satu nilai -> tempel biasa
                e.preventDefault();
                var p = el.name.split('_'), r0 = ROWS.indexOf(p[0]), c0 = COLS.indexOf(p[1]), n = 0;
                text.replace(/\r/g, '').replace(/\n$/, '').split('\n').forEach(function (line, ri) {
                    line.split('\t').forEach(function (v, ci) {
                        var r = ROWS[r0 + ri], c = COLS[c0 + ci];
                        if (!r || !c) return;
                        var t = form.elements[r + '_' + c];
                        t.value = fmt(digits(v.replace(/[,.]\d{1,2}$/, '')).slice(0, 18)); n++;
                    });
                });
                recalc(); setDirty();
                toast(n + ' sel diisi dari clipboard. Periksa lalu klik Simpan.');
            });

            // ---------------- impor Excel (mengisi halaman; simpan manual)
            document.querySelectorAll('.ka-import input').forEach(function (inp) {
                inp.addEventListener('change', function () {
                    var f = inp.files[0]; if (!f) return;
                    var lbl = inp.parentNode, done = busy(lbl), fd = new FormData(); fd.set('file', f);
                    post('import', fd).then(function (j) {
                        toast(j.message || 'Selesai.', !j.ok);
                        if (!j.ok) return;
                        Object.keys(j.values).forEach(function (k) {
                            var el = form.elements[k]; if (!el) return;
                            var v = j.values[k];
                            el.value = el.classList.contains('ka-pct') ? (v === '' ? '' : (+v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : fmt(v);
                        });
                        recalc(); setDirty();
                    }).catch(function () { toast('Koneksi bermasalah.', true); }).then(function () { done(); inp.value = ''; });
                });
            });

            document.querySelectorAll('.ka-clear').forEach(function (b) {
                b.addEventListener('click', function () {
                    var aset = b.dataset.part === 'aset';
                    if (!confirm('Kosongkan ' + (aset ? 'seluruh tabel Kualitas Aset Produktif' : 'seluruh Rasio Keuangan') + '?\n\nData langsung dihapus dan persetujuan di-reset.')) return;
                    var done = busy(b), fd = new FormData(); fd.set('part', b.dataset.part);
                    post('kosongkan', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            function save() {
                var done = busy($('kaSave'));
                form.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); });
                form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; });
                post('save', new FormData(form)).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) {
                        var first = null;
                        Object.keys(j.errors || {}).forEach(function (k) {
                            var el = form.elements[k], m = form.querySelector('[data-msg="' + k + '"]');
                            if (el) { el.classList.add('err'); first = first || el; }
                            if (m) m.textContent = j.errors[k];
                        });
                        if (first) first.focus();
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
    <?= view('templates/komentar', ['komentarPage' => 'Kualitasaset']) ?>
<?php endif; ?>
