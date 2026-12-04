<?php
/**
 * Kata Pengantar Laporan Tahunan — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $isi, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Editor: contenteditable + toolbar ringan (tanpa library); HTML dibersihkan di server.
 * "Buat Draf Otomatis": 1 permintaan GET kecil, hasil diisikan ke editor (belum tersimpan sampai klik Simpan).
 */
use App\Models\M_katapengantar as M;

$approved = $approval['approved'];
$tools = [
    ['undo', 'fa-undo', 'Urungkan'], ['redo', 'fa-redo', 'Ulangi'], '|',
    ['bold', 'fa-bold', 'Tebal'], ['italic', 'fa-italic', 'Miring'], ['underline', 'fa-underline', 'Garis bawah'], '|',
    ['insertOrderedList', 'fa-list-ol', 'Daftar bernomor'], ['insertUnorderedList', 'fa-list-ul', 'Daftar poin'],
    ['outdent', 'fa-outdent', 'Kurangi indentasi'], ['indent', 'fa-indent', 'Tambah indentasi'], '|',
    ['removeFormat', 'fa-remove-format', 'Hapus format'],
];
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
                <span class="pu-kicker">Laporan Tahunan · Pembuka</span>
                <h1 class="pu-title"><?= esc($judul) ?></h1>
                <div class="pu-meta">
                    <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                    <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
                </div>
            </div>
            <div class="pu-status">
                <div class="pu-chip <?= $approved ? 'ok' : '' ?>">
                    <i class="fas <?= $approved ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <div><b>Direktur Utama</b><small><?= $approved ? 'Disetujui · ' . esc(date('d/m/Y H:i', strtotime($approval['at']))) : ($filled ? 'Menunggu persetujuan' : 'Belum diisi') ?></small></div>
                </div>
            </div>
        </header>

        <?php if (!$canEdit): ?>
            <div class="pu-note"><i class="fas fa-eye"></i> Mode baca — hanya Pengelola (PE) atau Admin yang dapat mengubah kata pengantar.</div>
        <?php elseif ($approved): ?>
            <div class="pu-note warn"><i class="fas fa-info-circle"></i> Kata pengantar sudah disetujui. Perubahan akan me-reset persetujuan.</div>
        <?php endif; ?>

        <section class="pu-card">
            <div class="pu-card-head">
                <h2><i class="fas fa-feather-alt"></i> Kata Pengantar Laporan Tahunan</h2>
                <?php if ($canEdit): ?>
                    <div class="pu-card-tools">
                        <button type="button" class="pu-btn kp-gen" id="kpGen" title="Susun draf dari data laporan yang sudah diisi"><i class="fas fa-magic"></i> Buat Draf Otomatis</button>
                    </div>
                <?php endif; ?>
            </div>
            <form id="kpForm" class="pu-card-body" autocomplete="off" novalidate>
                <?php if ($canEdit): ?>
                    <p class="kp-hint"><i class="fas fa-lightbulb"></i> Tulis sendiri, atau klik <b>Buat Draf Otomatis</b> untuk menyusun salam pembuka dan ringkasan evaluasi
                        (aset, kredit, dana pihak ketiga, laba, rasio, SDM) dari data yang sudah diisi. Draf hanya templat — sesuaikan sebelum disimpan.</p>
                    <div class="kp-missing" id="kpMissing" hidden></div>
                <?php endif; ?>
                <div class="pu-field" data-f="isi">
                    <?php if ($canEdit): ?>
                        <div class="kp-editor">
                            <div class="kp-tools" role="toolbar" aria-label="Format teks">
                                <?php foreach ($tools as $t): ?>
                                    <?php if ($t === '|'): ?><span class="kp-sep"></span><?php else: ?>
                                        <button type="button" data-cmd="<?= $t[0] ?>" title="<?= $t[2] ?>" aria-label="<?= $t[2] ?>"><i class="fas <?= $t[1] ?>"></i></button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <div class="kp-area" id="kpArea" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Kata pengantar"
                                data-placeholder="Tulis kata pengantar laporan tahunan di sini…"><?= $isi ?></div>
                        </div>
                        <div class="pu-foot"><span class="pu-err" data-msg="isi"></span><span class="pu-count" id="kpCount"></span></div>
                    <?php else: ?>
                        <div class="kp-area kp-read <?= $isi === '' ? 'empty' : '' ?>"><?= $isi === '' ? 'Belum diisi' : $isi ?></div>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($canEdit): ?>
                <div class="pu-savebar">
                    <button type="submit" form="kpForm" class="pu-btn pu-btn-primary" id="kpSave"><i class="fas fa-save"></i> Simpan Kata Pengantar</button>
                    <span class="pu-dirty" id="kpDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary kp-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger kp-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .kp-hint { font-size: .82rem; color: var(--mut); margin: 0 0 12px; line-height: 1.5; }
    .kp-hint i { color: #f59e0b; }
    .kp-gen { background: linear-gradient(135deg, #fff7ed, #ffedd5); color: #c2410c; border: 1.5px solid #fdba74; }
    .kp-gen:hover { background: #ffedd5; color: #9a3412; }
    .kp-missing { font-size: .8rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 10px; padding: 8px 12px; margin: 0 0 12px; }
    .kp-missing[hidden] { display: none; }
    .kp-editor { border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; background: #fff; }
    .kp-editor:focus-within { border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .1); }
    .pu-field.err .kp-editor { border-color: var(--err); }
    .kp-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 6px 8px; border-bottom: 1px solid var(--bd); background: #f8fafc; position: sticky; top: 0; z-index: 1; }
    .kp-tools button { width: 34px; height: 32px; border: 0; border-radius: 8px; background: none; color: #334155; cursor: pointer; }
    .kp-tools button:hover { background: #e2e8f0; }
    .kp-tools button.on { background: #e0e7ff; color: var(--c2); }
    .kp-sep { width: 1px; height: 20px; background: var(--bd); margin: 0 4px; }
    .kp-area { min-height: 320px; max-height: 70vh; overflow-y: auto; padding: 16px 20px; font-size: .92rem; line-height: 1.7; color: var(--txt); outline: 0; overflow-wrap: anywhere; text-align: justify; }
    .kp-area:empty::before { content: attr(data-placeholder); color: #94a3b8; }
    .kp-area p { margin: 0 0 10px; } .kp-area ol, .kp-area ul { padding-left: 22px; margin: 0 0 10px; }
    .kp-read { border: 1.5px solid var(--bd); border-radius: 12px; min-height: 0; max-height: none; background: #f8fafc; }
    .kp-read.empty { color: var(--mut); font-style: italic; }
    @media (max-width: 575px) {
        .kp-tools button { width: 32px; }
        .kp-area { min-height: 240px; padding: 12px 14px; text-align: left; }
        .pu-card-head .pu-card-tools, .kp-gen { width: 100%; }
    }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('katapengantar'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, MAXTXT = <?= M::MAX_TEKS ?>, leaving = false;
            var $ = function (id) { return document.getElementById(id); };

            function toast(msg, err) { var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
            function json(r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); }
            function post(path, fd) {
                fd.set(csrf.name, csrf.value);
                return fetch(BASE + '/' + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(json).then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } return j; });
            }
            function reloadSoon() { leaving = true; setTimeout(function () { location.reload(); }, 700); }
            function busy(btn) { var o = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'; return function () { btn.disabled = false; btn.innerHTML = o; }; }

            document.querySelectorAll('.kp-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Kata Pengantar?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            var area = $('kpArea'), form = $('kpForm'), cnt = $('kpCount'), dirtyEl = $('kpDirty'), bar = document.querySelector('.kp-tools');
            try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (x) { }
            var snap = area.innerHTML;
            function dirty() { return area.innerHTML !== snap; }
            function textLen() { return (area.innerText || '').replace(/\s+$/, '').length; }
            function refresh() {
                var n = textLen();
                cnt.textContent = n.toLocaleString('id-ID') + ' / ' + MAXTXT.toLocaleString('id-ID');
                cnt.className = 'pu-count' + (n > MAXTXT ? ' max' : n > MAXTXT * 0.9 ? ' warn' : '');
                var d = dirty();
                dirtyEl.classList.toggle('on', d);
                dirtyEl.lastElementChild.textContent = d ? 'Ada perubahan belum disimpan' : 'Semua perubahan tersimpan';
            }
            function tools() {
                bar.querySelectorAll('[data-cmd]').forEach(function (b) {
                    var on = false; try { on = document.queryCommandState(b.dataset.cmd); } catch (x) { }
                    b.classList.toggle('on', !!on);
                });
            }
            refresh();
            bar.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
            bar.addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return;
                area.focus(); document.execCommand(b.dataset.cmd, false, null); tools(); refresh();
            });
            area.addEventListener('input', refresh);
            area.addEventListener('keyup', tools);
            area.addEventListener('mouseup', tools);
            // Tempel sebagai teks biasa (hindari format/HTML dari Word/web)
            area.addEventListener('paste', function (e) {
                e.preventDefault();
                document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain'));
            });

            // ---------------- draf otomatis
            var gen = $('kpGen'), miss = $('kpMissing');
            gen.addEventListener('click', function () {
                if (textLen() > 0 && !confirm('Ganti isi editor dengan draf otomatis?\n\nTeks yang ada sekarang akan ditimpa (belum tersimpan sampai Anda klik Simpan).')) return;
                var done = busy(gen);
                fetch(BASE + '/draft', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(json).then(function (j) {
                    if (!j.ok) return toast(j.message || 'Draf gagal dibuat.', true);
                    area.innerHTML = j.html; refresh();
                    var m = j.missing || [];
                    miss.hidden = !m.length;
                    miss.innerHTML = m.length ? '<i class="fas fa-info-circle"></i> Bagian berikut belum terisi sehingga tidak masuk ke draf: <b>' + m.map(function (x) { return x.replace(/[<>&]/g, ''); }).join(', ') + '</b>.' : '';
                    toast('Draf dibuat. Periksa dan sesuaikan, lalu klik Simpan.');
                    area.focus();
                }).catch(function () { toast('Koneksi bermasalah.', true); }).then(done);
            });

            function save() {
                var btn = $('kpSave'), done = busy(btn), w = form.querySelector('[data-f="isi"]');
                w.classList.remove('err'); w.querySelector('[data-msg]').textContent = '';
                var fd = new FormData(); fd.set('isi', area.innerHTML);
                post('save', fd).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = (j.errors || {}).isi || ''; return; }
                    snap = area.innerHTML; refresh();
                    if (j.reload) reloadSoon();
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            }
            form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
            document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });
            window.addEventListener('beforeunload', function (e) { if (!leaving && dirty()) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => 'Katapengantar']) ?>
<?php endif; ?>
