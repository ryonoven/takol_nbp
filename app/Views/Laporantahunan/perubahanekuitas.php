<?php
/**
 * Laporan Perubahan Ekuitas (B.04.00) — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $values, $penjelasan, $lalu, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Pemeriksaan & "Hitung otomatis" dijalankan di browser (bantuan, tidak disimpan).
 */
use App\Models\M_perubahanekuitas as M;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
$rp = static fn(string $v): string => $v === '' ? '' : (str_starts_with($v, '-') ? '-' : '') . number_format(abs((float) $v), 0, ',', '.');
$th = $periode ? (int) $periode['tahun'] : 0;
$blocks = M::blocks();
// Blok tampilan: [judul, [[sandi, label, jenis]]] — jenis: saldo | move | akhir
$view = [];
foreach ($blocks as $b => [$saldo, $moves]) {
    $yMove = $th - 2 + $b;
    $rows = [[$saldo, 'Saldo per 31 Desember ' . ($yMove - 1), 'saldo']];
    foreach ($moves as $i => $s) {
        $rows[] = [$s, array_values(M::MOVES)[$i], 'move'];
    }
    if ($b === 2) {
        $rows[] = [M::SALDO_AKHIR, 'Saldo Akhir per 31 Desember ' . $th, 'akhir'];
    }
    $view[] = ['Perubahan Ekuitas Tahun ' . $yMove, $rows];
}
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
                <span class="pu-kicker">Laporan Tahunan · Laporan Keuangan Tahunan · B.04.00</span>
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
                <h2><i class="fas fa-clipboard-check"></i> Ringkasan Perubahan Ekuitas</h2>
                <?php if ($canEdit): ?>
                    <div class="pu-card-tools">
                        <?php if ($lalu): ?>
                            <button type="button" class="pu-btn pu-btn-ghost pe-copy" title="Isi blok tahun <?= $th - 1 ?> dari laporan perubahan ekuitas tahun <?= $th - 1 ?>"><i class="fas fa-copy"></i> Salin dari laporan <?= $th - 1 ?></button>
                        <?php endif; ?>
                        <button type="button" class="pu-btn pu-btn-ghost pe-auto" title="Isi kolom Jumlah dan baris saldo dari perhitungan"><i class="fas fa-calculator"></i> Hitung otomatis</button>
                        <button type="button" class="pu-btn pu-btn-light pe-clear"><i class="fas fa-times-circle"></i> Kosongkan</button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <p class="pe-hint"><i class="fas fa-info-circle"></i> Sumber: Form Kode 00.17 Laporan Bulanan periode akhir tahun, dalam <b>rupiah penuh</b>. Gunakan tanda minus (−) untuk pos pengurang.</p>
                <div class="pe-tiles">
                    <?php foreach ([[$blocks[1][0], $th - 2], [$blocks[2][0], $th - 1], [M::SALDO_AKHIR, $th]] as [$s, $y]): ?>
                        <div class="pe-tile <?= $s === M::SALDO_AKHIR ? 'main' : '' ?>"><small>Total ekuitas 31 Des <?= $y ?></small><b data-sum="<?= M::field('jm', $s) ?>">–</b></div>
                    <?php endforeach; ?>
                </div>
                <ul class="pe-checks">
                    <li data-chk="jm"></li>
                    <li data-chk="1"></li>
                    <li data-chk="2"></li>
                </ul>
            </div>
        </section>

        <form id="peForm" autocomplete="off" novalidate>
            <?php foreach ($view as [$title, $rows]): ?>
                <section class="pu-card">
                    <div class="pu-card-head"><h2><i class="fas fa-layer-group"></i> <?= esc($title) ?></h2></div>
                    <div class="pe-scroll">
                        <table class="pe-table">
                            <thead>
                                <tr>
                                    <th class="pe-lab" scope="col">Keterangan</th>
                                    <?php foreach (M::COLS as $c => $label): ?><th scope="col" class="<?= $c === 'jm' ? 'jm' : '' ?>"><?= esc($label) ?></th><?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as [$sandi, $label, $type]): ?>
                                    <tr class="<?= $type ?>">
                                        <th class="pe-lab" scope="row"><?= esc($label) ?></th>
                                        <?php foreach (M::COLS as $c => $cl): $f = M::field($c, $sandi); $v = $rp($values[$f]); ?>
                                            <td data-col="<?= esc($cl, 'attr') ?>" data-f="<?= $f ?>" class="<?= $c === 'jm' ? 'jm' : '' ?>"><input class="pe-in<?= str_starts_with($v, '-') ? ' neg' : '' ?>" name="<?= $f ?>" value="<?= $v ?>" inputmode="text" placeholder="0" aria-label="<?= esc($label . ' — ' . $cl, 'attr') ?>" <?= $ro ?>></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>

            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> Penjelasan Lebih Lanjut / Informasi Lainnya</h2></div>
                <div class="pu-card-body">
                    <div class="pu-field" data-f="penjelasan">
                        <label for="pePj">Penjelasan lebih lanjut <small class="text-muted">(opsional)</small></label>
                        <?php if ($canEdit): ?>
                            <textarea id="pePj" name="penjelasan" class="pu-input pu-area" rows="4" maxlength="<?= M::MAX_PENJELASAN ?>" data-max="<?= M::MAX_PENJELASAN ?>"
                                placeholder="Tidak wajib, dapat dikosongkan"><?= esc($penjelasan) ?></textarea>
                            <div class="pu-foot"><span class="pu-err" data-msg="penjelasan"></span><span class="pu-count" data-cnt="penjelasan"></span></div>
                        <?php else: ?>
                            <div class="pu-read <?= $penjelasan === '' ? 'empty' : '' ?>"><?= $penjelasan === '' ? 'Belum diisi' : esc($penjelasan) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($canEdit): ?>
                    <div class="pu-savebar">
                        <button type="submit" class="pu-btn pu-btn-primary" id="peSave"><i class="fas fa-save"></i> Simpan</button>
                        <span class="pu-dirty" id="peDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                <?php endif; ?>
            </section>
        </form>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary pe-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger pe-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .pe-hint { font-size: .8rem; color: var(--mut); margin: 0 0 12px; }
    .pe-hint i { color: var(--c2); }
    .pe-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .pe-tile { min-width: 0; border: 1px solid var(--bd); border-radius: 12px; padding: 10px 14px; background: #f8fafc; display: flex; flex-direction: column; gap: 2px; }
    .pe-tile small { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: var(--mut); }
    .pe-tile b { font-size: 1.02rem; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pe-tile b.neg { color: var(--err); }
    .pe-tile.main { background: #eef2ff; border-color: #c7d2fe; }
    .pe-tile.main small { color: var(--c2); }
    .pe-checks { list-style: none; margin: 12px 0 0; padding: 10px 0 0; border-top: 1px dashed var(--bd); display: grid; gap: 4px; }
    .pe-checks li { font-size: .8rem; font-weight: 600; }
    .pe-checks li.ok { color: var(--ok); } .pe-checks li.diff { color: #b45309; } .pe-checks li.none { color: var(--mut); font-weight: 500; }

    .pe-scroll { overflow-x: auto; border-top: 1px solid var(--bd); border-radius: 0 0 15px 15px; }
    .pe-table { table-layout: fixed; width: 1610px; min-width: 100%; border-collapse: separate; border-spacing: 0; }
    .pe-table thead th { width: 136px; }
    .pe-table thead th.jm { width: 154px; }
    .pe-table thead th.pe-lab { width: 230px; }
    .pe-table th, .pe-table td { padding: 6px 5px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .pe-table thead th { background: #f1f5f9; font-size: .68rem; font-weight: 800; letter-spacing: .02em; text-transform: uppercase; color: var(--mut); text-align: right; line-height: 1.25; padding: 9px 8px; }
    .pe-table thead th.jm { color: var(--c2); }
    .pe-lab { position: sticky; left: 0; z-index: 1; width: 230px; min-width: 230px; background: #fff; text-align: left !important; font-size: .84rem; font-weight: 500; color: var(--txt); padding-left: 20px !important; box-shadow: 1px 0 0 var(--bd); }
    .pe-table thead .pe-lab { background: #f1f5f9; z-index: 2; }
    .pe-table tr.move .pe-lab { color: #475569; padding-left: 34px !important; }
    .pe-table tr.saldo th, .pe-table tr.saldo td { background: #f8fafc; }
    .pe-table tr.saldo .pe-lab { font-weight: 700; }
    .pe-table tr.akhir th, .pe-table tr.akhir td { background: #eef2ff; border-top: 1px solid #c7d2fe; }
    .pe-table tr.akhir .pe-lab { font-weight: 800; color: var(--c1); }
    .pe-table td.jm { background: #fafbff; }
    .pe-in { width: 100%; min-width: 0; height: 32px; border: 1.5px solid var(--bd); border-radius: 8px; padding: 0 8px; text-align: right; font-variant-numeric: tabular-nums; font-size: .8rem; color: var(--txt); background: #fff; }
    .pe-in:focus { outline: 0; border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .12); }
    .pe-in[readonly] { background: #f8fafc; }
    .pe-in.neg { color: var(--err); }
    td.jm .pe-in, tr.saldo .pe-in, tr.akhir .pe-in { font-weight: 700; }
    .pe-in.diff { border-color: #f59e0b; background: #fffbeb; }
    td.err .pe-in { border-color: var(--err); background: #fef2f2; }

    @media (max-width: 767px) {
        .pe-tiles { grid-template-columns: minmax(0, 1fr); }
        .pe-scroll { overflow: visible; }
        .pe-table { min-width: 0; }
        .pe-table, .pe-table tbody { display: block; }
        .pe-table thead { display: none; }
        .pe-table tr { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 6px 8px; padding: 12px 14px; border-bottom: 1px solid var(--bd); }
        .pe-table tr.saldo, .pe-table tr.akhir { background: #f8fafc; }
        .pe-table tr.akhir { background: #eef2ff; }
        .pe-table th, .pe-table td { display: flex; flex-direction: column; padding: 0; border: 0; background: none !important; min-width: 0; }
        .pe-lab { position: static; grid-column: 1 / -1; width: auto; min-width: 0; padding-left: 0 !important; box-shadow: none; font-size: .88rem; }
        .pe-table tr.move .pe-lab { padding-left: 0 !important; }
        .pe-table td::before { content: attr(data-col); font-size: .64rem; font-weight: 700; color: var(--mut); margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pe-table td.jm { grid-column: 1 / -1; }
        .pe-table td.jm::before { color: var(--c2); }
        .pe-in { height: 38px; font-size: .86rem; }
    }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('perubahanekuitas'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, form = document.getElementById('peForm'), leaving = false;
            var COLS = <?= json_encode(M::COLS, JSON_UNESCAPED_UNICODE) ?>, COMPS = Object.keys(COLS).filter(function (c) { return c !== 'jm'; });
            var ROWS = <?= json_encode(M::rows()) ?>;
            // [saldo awal, [pos perubahan], saldo berikutnya, label]
            var CHAINS = [
                [<?= json_encode($blocks[1][0]) ?>, <?= json_encode($blocks[1][1]) ?>, <?= json_encode($blocks[2][0]) ?>, <?= json_encode('Saldo 31 Des ' . ($th - 1) . ' = saldo ' . ($th - 2) . ' + perubahan ' . ($th - 1)) ?>],
                [<?= json_encode($blocks[2][0]) ?>, <?= json_encode($blocks[2][1]) ?>, <?= json_encode(M::SALDO_AKHIR) ?>, <?= json_encode('Saldo akhir 31 Des ' . $th . ' = saldo ' . ($th - 1) . ' + perubahan ' . $th) ?>]
            ];
            var LALU = <?= json_encode((object) $lalu) ?>, PREV = <?= json_encode((string) ($th - 1)) ?>;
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
            var hasBig = typeof BigInt === 'function', ZERO = hasBig ? BigInt(0) : 0;
            function parse(v) { var s = String(v || '').trim(), neg = /^[-−(]/.test(s), d = s.replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return d === '' ? '' : (neg && d !== '0' ? '-' : '') + d; }
            function fmt(n) { if (n === '') return ''; var neg = n.charAt(0) === '-', d = neg ? n.slice(1) : n; return (neg ? '-' : '') + d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function el(c, s) { return form.elements[c + '_' + s]; }
            function val(c, s) { return parse(el(c, s).value); }
            function paint(i) { i.classList.toggle('neg', i.value.charAt(0) === '-'); }
            // Σ nilai; null bila seluruhnya kosong
            function sum(pairs) { var any = false, t = ZERO; pairs.forEach(function (p) { var v = val(p[0], p[1]); if (v !== '') { any = true; t += BigInt(v); } }); return any ? t : null; }
            function rowSum(s) { return sum(COMPS.map(function (c) { return [c, s]; })); }
            function chainSum(ch, c) { return sum([[c, ch[0]]].concat(ch[1].map(function (s) { return [c, s]; }))); }

            function check() {
                ['jm_' + CHAINS[0][0], 'jm_' + CHAINS[1][0], 'jm_' + CHAINS[1][2]].forEach(function (f) {
                    var v = parse(form.elements[f].value), b = document.querySelector('[data-sum="' + f + '"]');
                    b.textContent = v === '' ? '–' : 'Rp ' + fmt(v); b.classList.toggle('neg', v.charAt(0) === '-');
                });
                if (!hasBig) return;
                var diff = {}, rowBad = 0, rowAny = false, chainBad = [[], []], chainAny = [false, false];
                ROWS.forEach(function (s) {
                    var t = rowSum(s); if (t === null) return;
                    rowAny = true; var j = val('jm', s);
                    if (j === '' || BigInt(j) !== t) { rowBad++; diff['jm_' + s] = t; }
                });
                CHAINS.forEach(function (ch, i) {
                    Object.keys(COLS).forEach(function (c) {
                        var t = chainSum(ch, c); if (t === null) return;
                        chainAny[i] = true; var e = val(c, ch[2]);
                        if (e === '' || BigInt(e) !== t) { chainBad[i].push(COLS[c]); diff[c + '_' + ch[2]] = t; }
                    });
                });
                form.querySelectorAll('.pe-in').forEach(function (i) {
                    var d = diff[i.name]; i.classList.toggle('diff', d !== undefined);
                    if (d !== undefined) i.title = 'Perhitungan: Rp ' + fmt(d.toString()); else i.removeAttribute('title');
                });
                function line(key, label, any, bad) {
                    var li = document.querySelector('[data-chk="' + key + '"]');
                    if (!any) { li.className = 'none'; li.innerHTML = '<i class="far fa-circle"></i> ' + label; return; }
                    li.className = bad ? 'diff' : 'ok';
                    li.innerHTML = '<i class="fas ' + (bad ? 'fa-exclamation-triangle' : 'fa-check-circle') + '"></i> ' + label + (bad ? ': ' + bad : '');
                }
                line('jm', 'Kolom Jumlah = jumlah seluruh komponen', rowAny, rowBad ? rowBad + ' baris belum sesuai' : '');
                CHAINS.forEach(function (ch, i) { line(String(i + 1), ch[3], chainAny[i], chainBad[i].length ? 'belum sesuai pada ' + chainBad[i].join(', ') : ''); });
            }
            check();

            document.querySelectorAll('.pe-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Laporan Perubahan Ekuitas?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            var dirty = $('peDirty');
            function ser() { return new URLSearchParams(new FormData(form)).toString(); }
            var snap = ser();
            function setDirty() { var d = ser() !== snap; dirty.classList.toggle('on', d); dirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan'; }
            var pj = $('pePj'), cnt = form.querySelector('[data-cnt="penjelasan"]');
            function count() { cnt.textContent = pj.value.length + ' / ' + pj.dataset.max; }
            count();
            function setVal(i, v) { i.value = v === null || v === '' ? '' : fmt(String(v)); paint(i); var w = i.closest('[data-f]'); if (w) w.classList.remove('err'); }
            function changed() { check(); setDirty(); }

            var timer;
            form.addEventListener('input', function (e) {
                var i = e.target;
                if (i.classList.contains('pe-in')) {
                    var raw = i.value, neg = /^\s*[-−(]/.test(raw), d = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 18);
                    i.value = d === '' ? (neg ? '-' : '') : (neg ? '-' : '') + fmt(d);
                    paint(i);
                } else if (i === pj) count();
                var w = i.closest('[data-f]'); if (w) { w.classList.remove('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = ''; }
                clearTimeout(timer); timer = setTimeout(changed, 150);
            });
            // Enter = isian berikutnya
            form.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' || !e.target.classList.contains('pe-in')) return;
                e.preventDefault();
                var all = Array.prototype.slice.call(form.querySelectorAll('.pe-in')), k = all.indexOf(e.target);
                if (all[k + 1]) { all[k + 1].focus(); all[k + 1].select(); }
            });

            // Hitung otomatis: saldo per komponen (berurutan per blok), lalu kolom Jumlah per baris
            document.querySelector('.pe-auto').addEventListener('click', function () {
                if (!hasBig) return toast('Browser tidak mendukung perhitungan otomatis.', true);
                if (!confirm('Isi otomatis baris saldo dan kolom Jumlah dari perhitungan?\n\nNilai yang sudah ada pada sel tersebut akan ditimpa.')) return;
                CHAINS.forEach(function (ch) { COMPS.forEach(function (c) { var t = chainSum(ch, c); if (t !== null) setVal(el(c, ch[2]), t.toString()); }); });
                ROWS.forEach(function (s) { var t = rowSum(s); if (t !== null) setVal(el('jm', s), t.toString()); });
                changed(); toast('Perhitungan diisi. Periksa lalu klik Simpan.');
            });

            var copyBtn = document.querySelector('.pe-copy');
            if (copyBtn) copyBtn.addEventListener('click', function () {
                var fields = [CHAINS[0][0]].concat(CHAINS[0][1], [CHAINS[0][2]]), ins = [];
                fields.forEach(function (s) { Object.keys(COLS).forEach(function (c) { ins.push(el(c, s)); }); });
                var filled = ins.some(function (i) { return i.value !== ''; });
                if (filled && !confirm('Blok tahun ' + PREV + ' dan saldo 31 Des ' + PREV + ' sudah berisi. Timpa dengan data laporan tahun ' + PREV + '?')) return;
                ins.forEach(function (i) { setVal(i, LALU[i.name] || ''); });
                changed(); toast('Data tahun ' + PREV + ' tersalin. Periksa lalu klik Simpan.');
            });

            document.querySelector('.pe-clear').addEventListener('click', function () {
                var b = this;
                if (!confirm('Kosongkan seluruh nilai Laporan Perubahan Ekuitas?\n\nData langsung dihapus dan persetujuan di-reset. Penjelasan tidak dihapus.')) return;
                var done = busy(b);
                post('kosongkan', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            function save() {
                var done = busy($('peSave'));
                form.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); });
                form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; });
                post('save', new FormData(form)).then(function (j) {
                    if (!j.ok) {
                        var first = null, keys = Object.keys(j.errors || {});
                        keys.forEach(function (k) {
                            var w = form.querySelector('[data-f="' + k + '"]'); if (!w) return;
                            w.classList.add('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = j.errors[k]; else w.title = j.errors[k];
                            first = first || w;
                        });
                        toast((j.message || 'Gagal menyimpan.') + (keys.length && keys[0] !== 'penjelasan' ? ' ' + j.errors[keys[0]] : ''), true);
                        if (first) first.scrollIntoView({ block: 'center', inline: 'center', behavior: 'smooth' });
                        return;
                    }
                    toast(j.message || 'Selesai.');
                    snap = ser(); setDirty();
                    if (j.reload) reloadSoon();
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            }
            form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
            document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });
            window.addEventListener('beforeunload', function (e) { if (!leaving && ser() !== snap) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => 'Perubahanekuitas']) ?>
<?php endif; ?>
