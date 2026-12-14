<?php
/**
 * Admin: Kertas Kerja Penilaian Maturitas Keamanan Siber (App\Controllers\Maturitassiberadmin).
 * Variabel: $ready, $domains, $params, $labels [no => nomor tampilan], $usage [no => [nilai, kom]], $peringkat, $maxText, $maxSub
 */
$byDomain = [];
foreach ($params as $p) {
    $byDomain[(int) $p['domain_no']][] = $p;
}
$aktif = count(array_filter($params, static fn($p) => (int) $p['aktif'] === 1));
$subs = array_values(array_unique(array_filter(array_column($params, 'sub_domain'))));
sort($subs);
$jsP = [];
foreach ($params as $p) {
    $jsP[(int) $p['no']] = ['d' => (int) $p['domain_no'], 'u' => (int) $p['urutan'], 's' => $p['sub_domain'], 't' => $p['parameter'],
        'k' => [$p['k1'], $p['k2'], $p['k3'], $p['k4'], $p['k5']]];
}
$totalBobot = array_sum(array_map(static fn($d) => (float) $d['bobot'], $domains)) * 100;
$pct = static fn($b) => rtrim(rtrim(number_format((float) $b * 100, 2, ',', ''), '0'), ',');
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu mk">
    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Admin · Laporan IT</span>
            <h1 class="pu-title">Kertas Kerja Penilaian Maturitas Keamanan Siber</h1>
            <div class="pu-meta">
                <span class="pu-year"><i class="fas fa-layer-group"></i> <?= count($domains) ?> domain</span>
                <span class="pu-year"><i class="fas fa-list-ol"></i> <?= $aktif ?> parameter aktif<?= count($params) > $aktif ? ' · ' . (count($params) - $aktif) . ' nonaktif' : '' ?></span>
            </div>
        </div>
    </header>

    <?php if (!$ready): ?>
        <div class="pu-note warn"><i class="fas fa-exclamation-triangle"></i> Tabel kertas kerja belum dibuat. Jalankan <b>sql_maturitas_siber_hostinger.sql</b>.</div>
    <?php else: ?>
    <div class="pu-note"><i class="fas fa-info-circle"></i> Perubahan langsung berlaku untuk penilaian seluruh BPR. Menambah atau mengaktifkan parameter membuat penilaian yang sudah lengkap menjadi belum lengkap (perlu dinilai &amp; disetujui ulang). Parameter yang sudah dinilai BPR tidak dapat dihapus — <b>nonaktifkan</b> agar riwayat tetap tersimpan.</div>

    <!-- Domain & bobot -->
    <section class="pu-card">
        <div class="pu-card-head"><h2><i class="fas fa-balance-scale"></i> Domain &amp; Bobot</h2></div>
        <div class="pu-card-body">
            <form id="mkDom" novalidate>
                <div class="mk-table-wrap">
                    <table class="mk-table">
                        <thead><tr><th class="c">No</th><th>Nama domain</th><th class="c">Bobot (%)</th><th class="c">Parameter aktif</th></tr></thead>
                        <tbody>
                        <?php foreach ($domains as $d): $no = (int) $d['no']; $n = count(array_filter($byDomain[$no] ?? [], static fn($p) => (int) $p['aktif'] === 1)); ?>
                            <tr>
                                <td class="c mk-no"><?= $no ?></td>
                                <td class="mk-nm" data-l="Nama domain"><div class="pu-field m-0" data-f="nama[<?= $no ?>]"><input class="pu-input" name="nama[<?= $no ?>]" maxlength="100" value="<?= esc($d['nama']) ?>" required><span class="pu-err" data-msg="nama[<?= $no ?>]"></span></div></td>
                                <td class="c" data-l="Bobot (%)"><div class="pu-field m-0" data-f="bobot[<?= $no ?>]"><input class="pu-input mk-bobot" name="bobot[<?= $no ?>]" inputmode="decimal" value="<?= $pct($d['bobot']) ?>" required><span class="pu-err" data-msg="bobot[<?= $no ?>]"></span></div></td>
                                <td class="c" data-l="Parameter aktif"><?= $n ?: '<span class="mk-warn">0 — tidak tampil</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="2">Total bobot</th><th class="c"><span id="mkTotal" class="<?= abs($totalBobot - 100) < 0.001 ? 'ok' : 'bad' ?>"><?= $pct($totalBobot / 100) ?>%</span></th><th></th></tr></tfoot>
                    </table>
                </div>
            </form>
        </div>
        <div class="pu-savebar">
            <span class="mk-dirty" id="mkDomDirty">Total bobot harus 100%</span>
            <button type="button" class="pu-btn pu-btn-primary" id="mkDomSave"><i class="fas fa-save"></i> Simpan domain</button>
        </div>
    </section>

    <!-- Parameter -->
    <section class="pu-card">
        <div class="pu-card-head">
            <h2><i class="fas fa-list-ol"></i> Parameter Penilaian</h2>
            <div class="pu-card-tools">
                <input type="search" class="pu-input mk-search" id="mkQ" placeholder="Cari parameter / kriteria…" aria-label="Cari parameter">
                <select class="pu-input mk-sel" id="mkF" aria-label="Filter domain">
                    <option value="">Semua domain</option>
                    <?php foreach ($domains as $d): ?><option value="<?= (int) $d['no'] ?>"><?= (int) $d['no'] ?>. <?= esc($d['nama']) ?></option><?php endforeach; ?>
                </select>
                <button type="button" class="pu-btn pu-btn-primary" data-edit="0"><i class="fas fa-plus"></i> Tambah parameter</button>
            </div>
        </div>
        <div class="pu-card-body">
            <?php foreach ($domains as $d): $no = (int) $d['no']; ?>
                <div class="mk-dom" data-dom="<?= $no ?>">
                    <h3 class="mk-dh"><b><?= $no ?></b> <?= esc($d['nama']) ?> <small><?= $pct($d['bobot']) ?>%</small></h3>
                    <?php if (empty($byDomain[$no])): ?>
                        <p class="mk-none">Belum ada parameter.</p>
                    <?php endif; ?>
                    <ol class="mk-list">
                        <?php foreach ($byDomain[$no] ?? [] as $p): $pn = (int) $p['no']; $on = (int) $p['aktif'] === 1; $u = $usage[$pn] ?? []; $used = ($u['nilai'] ?? 0) || ($u['kom'] ?? 0); ?>
                            <li class="mk-p <?= $on ? '' : 'off' ?>" data-no="<?= $pn ?>">
                                <span class="mk-code" title="Nomor tampilan"><?= $on ? ($labels[$pn] ?? '–') : '–' ?></span>
                                <div class="mk-pb">
                                    <div class="mk-tags">
                                        <?php if ($p['sub_domain'] !== ''): ?><span class="mk-sub"><?= esc($p['sub_domain']) ?></span><?php endif; ?>
                                        <span class="mk-id">ID <?= $pn ?> · urutan <?= (int) $p['urutan'] ?></span>
                                        <?php if (!$on): ?><span class="mk-badge off">Nonaktif</span><?php endif; ?>
                                        <?php if ($u['nilai'] ?? 0): ?><span class="mk-badge"><?= (int) $u['nilai'] ?> penilaian</span><?php endif; ?>
                                        <?php if ($u['kom'] ?? 0): ?><span class="mk-badge"><?= (int) $u['kom'] ?> komentar</span><?php endif; ?>
                                    </div>
                                    <p class="mk-pt"><?= esc($p['parameter']) ?></p>
                                    <details class="mk-k"><summary>Kriteria peringkat 1–5</summary><ol></ol></details>
                                </div>
                                <div class="mk-act">
                                    <button type="button" class="pu-btn pu-btn-light" data-edit="<?= $pn ?>"><i class="fas fa-pen"></i> Ubah</button>
                                    <button type="button" class="pu-btn pu-btn-light" data-toggle-p="<?= $pn ?>" data-on="<?= $on ? 1 : 0 ?>" title="<?= $on ? 'Nonaktifkan' : 'Aktifkan' ?>" aria-label="<?= $on ? 'Nonaktifkan' : 'Aktifkan' ?> parameter"><i class="fas <?= $on ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button>
                                    <?php if (!$used): ?>
                                        <button type="button" class="pu-btn pu-btn-light mk-del" data-del="<?= $pn ?>" title="Hapus" aria-label="Hapus parameter"><i class="fas fa-trash-alt"></i></button>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endforeach; ?>
            <p class="mk-none" id="mkEmpty" hidden>Tidak ada parameter yang cocok.</p>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php if ($ready): ?>
<dialog class="pu-dialog mk-dlg" id="mkDlg" aria-labelledby="mkDlgT">
    <form id="mkForm" novalidate>
        <div class="pu-dialog-head"><h3 id="mkDlgT">Parameter</h3><button type="button" class="pu-dialog-x" data-close aria-label="Tutup">&times;</button></div>
        <div class="pu-dialog-body">
            <input type="hidden" name="no" id="mkNo">
            <div class="mk-row">
                <div class="pu-field" data-f="domain_no">
                    <label for="mkD">Domain <span class="text-danger">*</span></label>
                    <select id="mkD" name="domain_no" class="pu-input">
                        <?php foreach ($domains as $d): ?><option value="<?= (int) $d['no'] ?>"><?= (int) $d['no'] ?>. <?= esc($d['nama']) ?></option><?php endforeach; ?>
                    </select>
                    <div class="pu-foot"><span class="pu-err" data-msg="domain_no"></span></div>
                </div>
                <div class="pu-field" data-f="urutan">
                    <label for="mkU">Urutan</label>
                    <input id="mkU" name="urutan" class="pu-input" inputmode="numeric" placeholder="otomatis (paling akhir)">
                    <div class="pu-foot"><span class="pu-err" data-msg="urutan"></span></div>
                </div>
            </div>
            <div class="pu-field" data-f="sub_domain">
                <label for="mkS">Sub domain</label>
                <input id="mkS" name="sub_domain" class="pu-input" maxlength="<?= $maxSub ?>" list="mkSubs">
                <datalist id="mkSubs"><?php foreach ($subs as $s): ?><option value="<?= esc($s) ?>"><?php endforeach; ?></datalist>
                <div class="pu-foot"><span class="pu-err" data-msg="sub_domain"></span></div>
            </div>
            <div class="pu-field" data-f="parameter">
                <label for="mkT">Parameter penilaian <span class="text-danger">*</span></label>
                <textarea id="mkT" name="parameter" class="pu-input" rows="3" maxlength="<?= $maxText ?>"></textarea>
                <div class="pu-foot"><span class="pu-err" data-msg="parameter"></span></div>
            </div>
            <fieldset class="mk-kf"><legend>Kriteria peringkat <span class="text-danger">*</span></legend>
                <?php foreach ($peringkat as $i => $lbl): ?>
                    <div class="pu-field r<?= $i ?>" data-f="k<?= $i ?>">
                        <label for="mkK<?= $i ?>"><b class="mk-n"><?= $i ?></b> <?= esc($lbl) ?></label>
                        <textarea id="mkK<?= $i ?>" name="k<?= $i ?>" class="pu-input" rows="2" maxlength="<?= $maxText ?>"></textarea>
                        <div class="pu-foot"><span class="pu-err" data-msg="k<?= $i ?>"></span></div>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <div class="pu-dialog-foot">
            <button type="button" class="pu-btn pu-btn-light" data-close>Batal</button>
            <button type="submit" class="pu-btn pu-btn-primary"><i class="fas fa-save"></i> Simpan</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<style>
    .r1 { --rc: #059669; } .r2 { --rc: #0284c7; } .r3 { --rc: #d97706; } .r4 { --rc: #dc2626; } .r5 { --rc: #7f1d1d; }
    .mk-table-wrap { overflow-x: auto; border: 1.5px solid var(--bd); border-radius: 14px; }
    .mk-table { width: 100%; border-collapse: collapse; font-size: .84rem; min-width: 560px; }
    .mk-table th, .mk-table td { padding: 8px 12px; border-bottom: 1px solid var(--bd); vertical-align: middle; }
    .mk-table thead th { background: #f8fafc; font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: var(--mut); font-weight: 800; }
    .mk-table tfoot th { background: #f8fafc; border-bottom: none; text-align: right; font-weight: 800; }
    .mk-table .c { text-align: center; } .mk-table .pu-err:empty { display: none; }
    .mk-bobot { width: 90px; text-align: center; margin: 0 auto; }
    #mkTotal { display: inline-block; padding: 3px 12px; border-radius: 999px; font-weight: 800; }
    #mkTotal.ok { background: #d1fae5; color: #065f46; } #mkTotal.bad { background: #fee2e2; color: #b91c1c; }
    .mk-warn { color: #b45309; font-size: .76rem; font-weight: 700; }
    .mk-dirty { margin-right: auto; font-size: .78rem; color: var(--mut); } .mk-dirty.on { color: #b45309; font-weight: 700; }
    .mk-search { width: 240px; } .mk-sel { width: auto; max-width: 230px; }
    .mk-dom + .mk-dom { margin-top: 18px; }
    .mk-dh { display: flex; align-items: center; gap: 8px; font-size: .9rem; font-weight: 800; color: var(--txt); margin: 0 0 8px; }
    .mk-dh b { width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: #eef2ff; color: var(--c2); }
    .mk-dh small { font-size: .72rem; color: var(--mut); font-weight: 700; }
    .mk-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
    .mk-p { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 1.5px solid var(--bd); border-radius: 14px; background: #fff; }
    .mk-p { content-visibility: auto; contain-intrinsic-size: auto 120px; }
    .mk-p.off { background: #f8fafc; border-style: dashed; } .mk-p.off .mk-pt { color: #94a3b8; }
    .mk-code { flex: none; min-width: 30px; text-align: center; font-size: .74rem; font-weight: 800; color: var(--c2); background: #eef2ff; border-radius: 8px; padding: 4px 7px; margin-top: 2px; }
    .mk-pb { flex: 1; min-width: 0; }
    .mk-tags { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 3px; }
    .mk-sub { font-size: .66rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: #6366f1; }
    .mk-id { font-size: .68rem; color: #94a3b8; font-weight: 700; }
    .mk-badge { font-size: .66rem; font-weight: 800; padding: 1px 8px; border-radius: 999px; background: #eef2ff; color: var(--c2); }
    .mk-badge.off { background: #fee2e2; color: #b91c1c; }
    .mk-pt { margin: 0 0 4px; font-size: .86rem; font-weight: 700; color: var(--txt); line-height: 1.45; }
    .mk-k summary { font-size: .76rem; font-weight: 700; color: var(--c2); cursor: pointer; }
    .mk-k ol { list-style: none; padding: 0; margin: 6px 0 0; display: flex; flex-direction: column; gap: 4px; }
    .mk-k li { font-size: .78rem; color: #334155; line-height: 1.45; padding: 5px 10px; border-left: 3px solid var(--rc); background: #f8fafc; border-radius: 0 8px 8px 0; }
    .mk-k li b { color: var(--rc); }
    .mk-act { flex: none; display: flex; gap: 6px; }
    .mk-del:hover { color: #b91c1c; border-color: #fca5a5; }
    .mk-none { font-size: .82rem; color: var(--mut); font-style: italic; margin: 0 0 8px; }
    .mk-dlg { width: 760px; }
    .mk-row { display: grid; grid-template-columns: 1fr 180px; gap: 12px; }
    .mk-kf { border: 1.5px solid var(--bd); border-radius: 14px; padding: 4px 14px 2px; }
    .mk-kf legend { width: auto; font-size: .85rem; font-weight: 800; padding: 0 6px; margin: 0; }
    .mk-kf label { display: flex; align-items: center; gap: 8px; }
    .mk-n { display: inline-flex; width: 22px; height: 22px; align-items: center; justify-content: center; border-radius: 6px; background: var(--rc); color: #fff; font-size: .74rem; }
    @media (max-width: 600px) {
        .mk-table-wrap { border: none; overflow: visible; border-radius: 0; }
        .mk-table { min-width: 0; display: block; }
        .mk-table thead { display: none; }
        .mk-table tbody, .mk-table tfoot { display: block; }
        .mk-table tbody tr { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; border: 1.5px solid var(--bd); border-radius: 12px; padding: 10px; margin-bottom: 8px; }
        .mk-table td { border: none; padding: 0; }
        .mk-table td.mk-no { display: none; } .mk-table td.mk-nm { grid-column: 1 / -1; }
        .mk-table td[data-l]::before { content: attr(data-l); display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; color: var(--mut); margin-bottom: 3px; text-align: left; }
        .mk-table td.c { text-align: left; } .mk-bobot { margin: 0; width: 100%; text-align: left; }
        .mk-table tfoot tr { display: flex; justify-content: space-between; align-items: center; background: #f8fafc; border-radius: 10px; padding: 8px 12px; }
        .mk-table tfoot th { background: none; padding: 0; }
        .mk-table tfoot th:last-child { display: none; }
    }
    @media (max-width: 576px) {
        .mk-p { flex-wrap: wrap; } .mk-act { width: 100%; justify-content: flex-end; }
    }
    @media (max-width: 768px) {
        .mk-search, .mk-sel { width: 100%; max-width: none; } .mk-row { grid-template-columns: 1fr; }
    }
</style>

<?php if ($ready): ?>
<input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
<script>
    (function () {
        'use strict';
        var URL = '<?= site_url('Maturitassiberadmin') ?>/', P = <?= json_encode($jsP, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
        var csrf = document.getElementById('puCsrf'), busy = false, $ = function (id) { return document.getElementById(id); };
        function toast(m, e) { var d = document.createElement('div'); if (e) d.className = 'e'; d.textContent = m; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
        function post(url, fd) {
            fd.set(csrf.name, csrf.value);
            return fetch(URL + url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } if (j.message) toast(j.message, !j.ok); if (j.ok && j.reload) setTimeout(function () { location.reload(); }, 650); return j; });
        }
        function showErr(form, errors) {
            form.querySelectorAll('.pu-field').forEach(function (w) { w.classList.remove('err'); var m = w.querySelector('[data-msg]'); if (m) m.textContent = ''; });
            Object.keys(errors || {}).forEach(function (k) { var w = form.querySelector('[data-f="' + k + '"]'); if (w) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = errors[k]; } });
        }
        function busyBtn(b, on) { if (on) { b._h = b.innerHTML; b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin"></i>' + (b._h.indexOf('</i> ') > -1 ? ' Menyimpan…' : ''); } else { b.disabled = false; b.innerHTML = b._h; } }
        document.querySelectorAll('dialog [data-close]').forEach(function (x) { x.addEventListener('click', function () { x.closest('dialog').close(); }); });

        // Domain & bobot
        var df = $('mkDom'), dsave = $('mkDomSave'), tot = $('mkTotal'), ddirty = $('mkDomDirty'), snap = new URLSearchParams(new FormData(df)).toString();
        function total() {
            var t = 0; df.querySelectorAll('.mk-bobot').forEach(function (i) { var v = parseFloat(i.value.replace(',', '.')); t += isNaN(v) ? 0 : v; });
            t = Math.round(t * 100) / 100; tot.textContent = String(t).replace('.', ',') + '%'; tot.className = Math.abs(t - 100) < 0.001 ? 'ok' : 'bad';
            var d = new URLSearchParams(new FormData(df)).toString() !== snap;
            ddirty.classList.toggle('on', d); ddirty.textContent = d ? 'Ada perubahan belum disimpan' + (tot.className === 'bad' ? ' · total bobot harus 100%' : '') : 'Total bobot harus 100%';
        }
        df.addEventListener('input', total);
        dsave.addEventListener('click', function () {
            if (busy) return; busy = true; busyBtn(dsave, true);
            post('saveDomain', new FormData(df)).then(function (j) { showErr(df, j.errors); if (!(j.ok && j.reload)) { busy = false; busyBtn(dsave, false); } })
                .catch(function () { toast('Koneksi bermasalah.', true); busy = false; busyBtn(dsave, false); });
        });

        // Cari & filter
        var q = $('mkQ'), f = $('mkF'), idx = null, tq = 0;
        function filter() {
            var s = q.value.trim().toLowerCase(), dv = f.value, any = false;
            if (s && !idx) { idx = {}; Object.keys(P).forEach(function (n) { var p = P[n]; idx[n] = (p.s + ' ' + p.t + ' ' + p.k.join(' ')).toLowerCase(); }); }
            document.querySelectorAll('.mk-dom').forEach(function (d) {
                var showDom = !dv || d.dataset.dom === dv, n = 0;
                d.querySelectorAll('.mk-p').forEach(function (p) { var ok = showDom && (!s || idx[p.dataset.no].indexOf(s) > -1); p.hidden = !ok; if (ok) n++; });
                d.hidden = !showDom || (s && !n); if (!d.hidden) any = true;
            });
            $('mkEmpty').hidden = any;
        }
        q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(filter, 180); }); f.addEventListener('change', filter);

        // Kriteria: dibuat saat pertama kali dibuka (teks hanya dikirim sekali, di data P)
        var LBL = <?= json_encode(array_values($peringkat), JSON_UNESCAPED_UNICODE) ?>;
        document.addEventListener('toggle', function (e) {
            var d = e.target; if (!d.classList || !d.classList.contains('mk-k') || !d.open || d.dataset.done) return;
            var p = P[d.closest('.mk-p').dataset.no]; d.dataset.done = 1;
            d.querySelector('ol').innerHTML = p.k.map(function (k, i) { return '<li class="r' + (i + 1) + '"><b>' + (i + 1) + ' · ' + LBL[i] + '</b> ' + esc(k) + '</li>'; }).join('');
        }, true);
        function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

        // Tambah / ubah parameter
        var dlg = $('mkDlg'), form = $('mkForm');
        function grow(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 3) + 'px'; }
        form.addEventListener('input', function (e) { if (e.target.tagName === 'TEXTAREA') grow(e.target); });
        document.querySelectorAll('[data-edit]').forEach(function (b) {
            b.addEventListener('click', function () {
                var no = +b.dataset.edit, p = P[no]; form.reset(); showErr(form, {});
                $('mkNo').value = no; $('mkDlgT').textContent = no ? 'Ubah parameter (ID ' + no + ')' : 'Tambah parameter';
                if (p) { $('mkD').value = p.d; $('mkU').value = p.u; $('mkS').value = p.s; $('mkT').value = p.t; for (var i = 1; i <= 5; i++) $('mkK' + i).value = p.k[i - 1]; }
                else if (f.value) $('mkD').value = f.value;
                dlg.showModal(); form.querySelectorAll('textarea').forEach(grow);
            });
        });
        form.addEventListener('submit', function (e) {
            e.preventDefault(); if (busy) return; busy = true;
            var btn = form.querySelector('[type=submit]'); busyBtn(btn, true);
            post('saveParam', new FormData(form)).then(function (j) { showErr(form, j.errors); if (j.ok && j.reload) return; if (j.ok) dlg.close(); busy = false; busyBtn(btn, false); })
                .catch(function () { toast('Koneksi bermasalah.', true); busy = false; busyBtn(btn, false); });
        });

        // Aktif / nonaktif & hapus
        function act(b, url, msg) {
            if (busy || !confirm(msg)) return; busy = true; b.disabled = true;
            var fd = new FormData(); fd.set('no', b.dataset.toggleP || b.dataset.del);
            post(url, fd).then(function (j) { if (!(j.ok && j.reload)) { busy = false; b.disabled = false; } }).catch(function () { toast('Koneksi bermasalah.', true); busy = false; b.disabled = false; });
        }
        document.querySelectorAll('[data-toggle-p]').forEach(function (b) {
            b.addEventListener('click', function () {
                act(b, 'toggleParam', b.dataset.on === '1' ? 'Nonaktifkan parameter ini? Parameter tidak tampil dan tidak dihitung pada penilaian seluruh BPR (nilai yang sudah ada tetap tersimpan).'
                    : 'Aktifkan parameter ini? Penilaian BPR yang sudah lengkap menjadi belum lengkap sampai parameter ini dinilai.');
            });
        });
        document.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', function () { act(b, 'deleteParam', 'Hapus parameter ini secara permanen?'); }); });
    })();
</script>
<?php endif; ?>
