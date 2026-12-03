<?php
/**
 * Komposisi Sumber Daya Manusia (A.05.07.1) — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $values, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Subtotal per kelompok & pemeriksaan "total setiap kelompok sama" dihitung di browser (tidak disimpan).
 */
use App\Models\M_komposisisdm as M;

$approved = $approval['approved'];
$ro = $canEdit ? '' : 'readonly';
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
                <span class="pu-kicker">Laporan Tahunan · Pengembangan Sumber Daya Manusia · A.05.07.1</span>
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

        <!-- Ringkasan -->
        <section class="pu-card">
            <div class="pu-card-head">
                <h2><i class="fas fa-users"></i> Ringkasan Jumlah Pegawai</h2>
                <?php if ($canEdit): ?>
                    <div class="pu-card-tools"><button type="button" class="pu-btn pu-btn-light ks-clear"><i class="fas fa-times-circle"></i> Kosongkan</button></div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <div class="ks-sum">
                    <?php foreach (M::GROUPS as $g => [$title, $icon]): ?>
                        <div class="ks-tile" data-tile="<?= $g ?>">
                            <i class="fas <?= $icon ?>"></i>
                            <b data-total="<?= $g ?>">0</b>
                            <small><?= esc(str_replace('Berdasarkan ', '', $title)) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="ks-check" id="ksCheck" aria-live="polite"></div>
            </div>
        </section>

        <form id="ksForm" autocomplete="off" novalidate>
            <div class="ks-groups">
                <?php foreach (M::GROUPS as $g => [$title, $icon, $fields]): ?>
                    <section class="pu-card ks-group">
                        <div class="pu-card-head">
                            <h2><i class="fas <?= $icon ?>"></i> <?= esc($title) ?></h2>
                            <span class="ks-sub"><b data-total="<?= $g ?>">0</b> orang</span>
                        </div>
                        <div class="pu-card-body ks-grid">
                            <?php foreach ($fields as $f => $label): ?>
                                <div class="ks-field" data-f="<?= $f ?>">
                                    <label for="ks_<?= $f ?>"><?= esc($label) ?></label>
                                    <span class="ks-input"><input id="ks_<?= $f ?>" name="<?= $f ?>" data-g="<?= $g ?>" value="<?= esc($values[$f], 'attr') ?>"
                                        inputmode="numeric" maxlength="6" placeholder="0" <?= $ro ?>><span>orang</span></span>
                                    <small class="ks-err" data-msg="<?= $f ?>"></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            <?php if ($canEdit): ?>
                <section class="pu-card">
                    <div class="pu-savebar">
                        <button type="submit" class="pu-btn pu-btn-primary" id="ksSave"><i class="fas fa-save"></i> Simpan</button>
                        <span class="pu-dirty" id="ksDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                    </div>
                </section>
            <?php endif; ?>
        </form>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary ks-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger ks-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .ks-sum { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
    .ks-tile { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 12px 8px; border: 1.5px solid var(--bd); border-radius: 12px; text-align: center; }
    .ks-tile i { color: var(--c2); font-size: 1rem; }
    .ks-tile b { font-size: 1.35rem; font-weight: 800; color: var(--txt); font-variant-numeric: tabular-nums; line-height: 1.2; }
    .ks-tile small { font-size: .74rem; color: var(--mut); font-weight: 600; }
    .ks-tile.diff { border-color: #fcd34d; background: #fffbeb; } .ks-tile.diff b { color: #b45309; }
    .ks-check { margin-top: 12px; font-size: .84rem; font-weight: 600; }
    .ks-check:empty { display: none; }
    .ks-check.ok { color: var(--ok); } .ks-check.warn { color: #b45309; }

    .ks-groups { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0 18px; align-items: start; }
    .ks-groups > .pu-card { min-width: 0; }
    .ks-group:nth-child(3) { grid-row: span 2; }
    .ks-sub { font-size: .8rem; color: var(--mut); background: #f1f5f9; border-radius: 999px; padding: 4px 12px; white-space: nowrap; }
    .ks-sub b { color: var(--c1); font-variant-numeric: tabular-nums; }
    .ks-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 10px 14px; }
    .ks-field { min-width: 0; }
    .ks-field label { display: block; font-size: .82rem; font-weight: 600; color: var(--txt); margin: 0 0 5px; }
    .ks-input { display: flex; align-items: stretch; }
    .ks-input input { flex: 1 1 auto; width: 100%; min-width: 0; height: 40px; border: 1.5px solid var(--bd); border-right: 0; border-radius: 10px 0 0 10px; padding: 0 12px; text-align: right; font-variant-numeric: tabular-nums; font-size: .9rem; color: var(--txt); background: #fff; }
    .ks-input input:focus { outline: 0; border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .12); }
    .ks-input input[readonly] { background: #f8fafc; }
    .ks-input span { display: flex; align-items: center; padding: 0 12px; background: #f1f5f9; border: 1.5px solid var(--bd); border-radius: 0 10px 10px 0; color: var(--mut); font-size: .8rem; font-weight: 600; }
    .ks-field.err input { border-color: var(--err); background: #fef2f2; }
    .ks-err { display: block; color: var(--err); font-size: .72rem; margin-top: 3px; }
    .ks-err:empty { display: none; }

    @media (max-width: 991px) { .ks-groups { grid-template-columns: minmax(0, 1fr); } .ks-group:nth-child(3) { grid-row: auto; } .ks-sum { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 480px) { .ks-sum { grid-template-columns: repeat(2, 1fr); } .ks-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px 10px; } .ks-input span { padding: 0 8px; } }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('komposisisdm'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var GROUPS = <?= json_encode(array_map(static fn($g) => str_replace('Berdasarkan ', '', $g[0]), M::GROUPS), JSON_UNESCAPED_UNICODE) ?>;
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, form = document.getElementById('ksForm'), leaving = false;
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
            function fmt(n) { return n.toLocaleString('id-ID'); }

            // Subtotal per kelompok + pemeriksaan: total setiap kelompok seharusnya sama (= jumlah pegawai)
            function recalc() {
                var tot = {}, filled = {};
                Object.keys(GROUPS).forEach(function (g) { tot[g] = 0; filled[g] = false; });
                form.querySelectorAll('input[data-g]').forEach(function (el) {
                    var v = parseInt(el.value.replace(/\D/g, ''), 10);
                    if (!isNaN(v)) { tot[el.dataset.g] += v; filled[el.dataset.g] = true; }
                });
                document.querySelectorAll('[data-total]').forEach(function (b) { b.textContent = fmt(tot[b.dataset.total]); });
                var used = Object.keys(GROUPS).filter(function (g) { return filled[g]; }), chk = $('ksCheck');
                document.querySelectorAll('.ks-tile').forEach(function (t) { t.classList.remove('diff'); });
                if (!used.length) { chk.textContent = ''; return; }
                // Nilai acuan = total yang paling sering muncul
                var freq = {}; used.forEach(function (g) { freq[tot[g]] = (freq[tot[g]] || 0) + 1; });
                var ref = +Object.keys(freq).sort(function (a, b) { return freq[b] - freq[a]; })[0];
                var bad = Object.keys(GROUPS).filter(function (g) { return tot[g] !== ref; });
                bad.forEach(function (g) { document.querySelector('[data-tile="' + g + '"]').classList.add('diff'); });
                if (!bad.length) { chk.className = 'ks-check ok'; chk.innerHTML = '<i class="fas fa-check-circle"></i> Total seluruh kelompok sama: <b>' + fmt(ref) + ' pegawai</b>.'; }
                else {
                    chk.className = 'ks-check warn';
                    chk.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Total belum sama (acuan ' + fmt(ref) + ' pegawai). Periksa: '
                        + bad.map(function (g) { return GROUPS[g] + ' (' + fmt(tot[g]) + ')'; }).join(', ') + '.';
                }
            }
            recalc();

            document.querySelectorAll('.ks-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Komposisi Sumber Daya Manusia?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            var dirty = $('ksDirty');
            function ser() { return new URLSearchParams(new FormData(form)).toString(); }
            var snap = ser(), timer;
            function setDirty() { var d = ser() !== snap; dirty.classList.toggle('on', d); dirty.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan'; }
            form.addEventListener('input', function (e) {
                var el = e.target;
                el.value = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 5);
                var w = el.closest('.ks-field'); if (w) { w.classList.remove('err'); w.querySelector('[data-msg]').textContent = ''; }
                recalc(); clearTimeout(timer); timer = setTimeout(setDirty, 150);
            });

            document.querySelector('.ks-clear').addEventListener('click', function () {
                var b = this;
                if (!confirm('Kosongkan seluruh isian Komposisi SDM?\n\nData langsung dihapus dan persetujuan di-reset.')) return;
                var done = busy(b);
                post('kosongkan', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            function save() {
                var done = busy($('ksSave'));
                form.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); });
                form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; });
                post('save', new FormData(form)).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) {
                        var first = null;
                        Object.keys(j.errors || {}).forEach(function (k) {
                            var w = form.querySelector('[data-f="' + k + '"]'); if (!w) return;
                            w.classList.add('err'); w.querySelector('[data-msg]').textContent = j.errors[k]; first = first || w;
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
    <?= view('templates/komentar', ['komentarPage' => 'Komposisisdm']) ?>
<?php endif; ?>
