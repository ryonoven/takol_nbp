<?php
/**
 * Struktur Organisasi (A.05.01) — gaya transparansi.css (pu-*).
 * Variabel: $judul, $periode, $gambarUrl, $penjelasan, $filled, $approval, $canEdit, $canApprove, $namabpr
 * Editor penjelasan: contenteditable + toolbar ringan (tanpa library); HTML dibersihkan di server.
 */
use App\Models\M_strukturorganisasi as M;

$approved = $approval['approved'];
/** Toolbar format editor: false = disembunyikan (kode tetap ada; ubah ke true untuk menampilkan). */
$showTools = false;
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
                <span class="pu-kicker">Laporan Tahunan · Kegiatan Usaha dan Perkembangan BPR · A.05.01</span>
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

        <!-- Gambar struktur organisasi -->
        <section class="pu-card">
            <div class="pu-card-head">
                <h2><i class="fas fa-sitemap"></i> Gambar Struktur Organisasi</h2>
                <?php if ($gambarUrl): ?>
                    <div class="pu-card-tools">
                        <a class="pu-btn pu-btn-light" href="<?= esc($gambarUrl, 'attr') ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Lihat Ukuran Penuh</a>
                        <?php if ($canEdit): ?>
                            <button type="button" class="pu-btn pu-btn-danger" id="soDel"><i class="fas fa-trash"></i> Hapus Gambar</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="pu-card-body">
                <label class="so-drop <?= $gambarUrl ? 'has' : '' ?> <?= $canEdit ? '' : 'ro' ?>" id="soDrop">
                    <?php if ($canEdit): ?><input type="file" id="soFile" accept="image/jpeg,image/png,image/webp" hidden><?php endif; ?>
                    <?php if ($gambarUrl): ?>
                        <img src="<?= esc($gambarUrl, 'attr') ?>" alt="Struktur organisasi <?= esc($namabpr, 'attr') ?>" loading="lazy">
                    <?php endif; ?>
                    <span class="so-drop-txt">
                        <i class="fas <?= $gambarUrl ? 'fa-sync-alt' : 'fa-cloud-upload-alt' ?>"></i>
                        <b><?= $canEdit ? ($gambarUrl ? 'Klik atau seret gambar baru untuk mengganti' : 'Klik atau seret gambar ke sini') : ($gambarUrl ? '' : 'Belum ada gambar') ?></b>
                        <?php if ($canEdit): ?><small>JPG, PNG, atau WebP · maks. <?= M::MAX_GAMBAR_KB / 1024 ?> MB</small><?php endif; ?>
                    </span>
                    <span class="so-progress" id="soProg" hidden><i class="fas fa-spinner fa-spin"></i> Mengunggah…</span>
                </label>
                <?php if ($gambarUrl): ?>
                    <div class="so-ok"><i class="fas fa-check-circle"></i> Gambar telah diunggah</div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Penjelasan -->
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-align-left"></i> Penjelasan Struktur Organisasi</h2></div>
            <form id="soForm" class="pu-card-body" autocomplete="off" novalidate>
                <div class="pu-field" data-f="penjelasan">
                    <?php if ($canEdit): ?>
                        <div class="so-editor">
                            <div class="so-tools" role="toolbar" aria-label="Format teks" <?= $showTools ? '' : 'hidden' ?>>
                                <?php foreach ($tools as $t): ?>
                                    <?php if ($t === '|'): ?><span class="so-sep"></span><?php else: ?>
                                        <button type="button" data-cmd="<?= $t[0] ?>" title="<?= $t[2] ?>" aria-label="<?= $t[2] ?>"><i class="fas <?= $t[1] ?>"></i></button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <div class="so-area" id="soArea" contenteditable="true" role="textbox" aria-multiline="true"
                                data-placeholder="Jelaskan struktur organisasi, komposisi Direksi dan Dewan Komisaris, dsb."><?= $penjelasan ?></div>
                        </div>
                        <div class="pu-foot"><span class="pu-err" data-msg="penjelasan"></span><span class="pu-count" id="soCount"></span></div>
                    <?php else: ?>
                        <div class="so-area so-read <?= $penjelasan === '' ? 'empty' : '' ?>"><?= $penjelasan === '' ? 'Belum diisi' : $penjelasan ?></div>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($canEdit): ?>
                <div class="pu-savebar">
                    <button type="submit" form="soForm" class="pu-btn pu-btn-primary" id="soSave"><i class="fas fa-save"></i> Simpan Penjelasan</button>
                    <span class="pu-dirty" id="soDirty"><i class="fas fa-circle"></i> <span>Semua perubahan tersimpan</span></span>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($canApprove): ?>
            <section class="pu-approve">
                <div class="pu-approve-card <?= $approved ? 'ok' : '' ?>">
                    <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama</div>
                    <?php if (!$approved): ?>
                        <button type="button" class="pu-btn pu-btn-primary so-act" data-act="approve"><i class="fas fa-check-double"></i> Setujui</button>
                    <?php else: ?>
                        <button type="button" class="pu-btn pu-btn-danger so-act" data-act="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .so-drop { position: relative; display: flex; align-items: center; justify-content: center; min-height: 180px; border: 2px dashed #c7d2fe; border-radius: 14px; background: #f8faff; cursor: pointer; overflow: hidden; margin: 0; transition: border-color .15s, background .15s; }
    .so-drop:hover, .so-drop.over { border-color: var(--c2); background: #eef2ff; }
    .so-drop.ro { cursor: default; }
    .so-drop.has { border-style: solid; border-color: var(--bd); background: #fff; min-height: 0; }
    .so-drop img { display: block; max-width: 100%; max-height: 560px; margin: 0 auto; object-fit: contain; }
    .so-drop-txt { display: flex; flex-direction: column; align-items: center; gap: 4px; color: var(--c2); text-align: center; padding: 16px; }
    .so-drop-txt i { font-size: 1.8rem; } .so-drop-txt b { font-size: .92rem; } .so-drop-txt small { color: var(--mut); }
    .so-drop.has .so-drop-txt { position: absolute; inset: 0; justify-content: center; background: rgba(15, 23, 42, .55); color: #fff; opacity: 0; transition: opacity .15s; }
    .so-drop.has .so-drop-txt small { color: #e2e8f0; }
    .so-drop.has:not(.ro):hover .so-drop-txt, .so-drop.has.over .so-drop-txt { opacity: 1; }
    .so-drop.ro.has .so-drop-txt { display: none; }
    .so-progress { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: 8px; background: rgba(255, 255, 255, .85); font-weight: 700; color: var(--c2); }
    .so-progress[hidden] { display: none; }
    .so-ok { margin-top: 10px; font-size: .8rem; font-weight: 700; color: var(--ok); }

    .so-editor { border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; background: #fff; }
    .so-editor:focus-within { border-color: var(--c2); box-shadow: 0 0 0 3px rgba(31, 42, 168, .1); }
    .pu-field.err .so-editor { border-color: var(--err); }
    .so-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 6px 8px; border-bottom: 1px solid var(--bd); background: #f8fafc; position: sticky; top: 0; z-index: 1; }
    .so-tools button { width: 34px; height: 32px; border: 0; border-radius: 8px; background: none; color: #334155; cursor: pointer; }
    .so-tools button:hover { background: #e2e8f0; }
    .so-tools button.on { background: #e0e7ff; color: var(--c2); }
    .so-tools[hidden] { display: none; }
    .so-sep { width: 1px; height: 20px; background: var(--bd); margin: 0 4px; }
    .so-area { min-height: 220px; max-height: 60vh; overflow-y: auto; padding: 14px 16px; font-size: .9rem; line-height: 1.6; color: var(--txt); outline: 0; overflow-wrap: anywhere; }
    .so-area:empty::before { content: attr(data-placeholder); color: #94a3b8; }
    .so-area p { margin: 0 0 8px; } .so-area ol, .so-area ul { padding-left: 22px; margin: 0 0 8px; }
    .so-read { border: 1.5px solid var(--bd); border-radius: 12px; min-height: 0; max-height: none; background: #f8fafc; }
    .so-read.empty { color: var(--mut); font-style: italic; }
    @media (max-width: 575px) { .so-tools button { width: 32px; } .so-area { min-height: 180px; } }
</style>

<?php if ($periode): ?>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <script>
        (function () {
            'use strict';
            if (!window.fetch) return;
            var BASE = <?= json_encode(rtrim(site_url('strukturorganisasi'), '/')) ?>, csrf = document.getElementById('puCsrf');
            var CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>, MAXKB = <?= M::MAX_GAMBAR_KB ?>, MAXTXT = <?= M::MAX_TEKS ?>, leaving = false;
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

            document.querySelectorAll('.so-act').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm(b.dataset.act === 'cancel' ? 'Batalkan persetujuan?' : 'Setujui Struktur Organisasi?')) return;
                    var done = busy(b), fd = new FormData(); fd.set('act', b.dataset.act);
                    post('approve', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                        .catch(function () { toast('Koneksi bermasalah.', true); done(); });
                });
            });

            if (!CAN_EDIT) return;

            // ---------------- gambar: klik / seret-lepas
            var drop = $('soDrop'), file = $('soFile'), prog = $('soProg');
            function upload(f) {
                if (!f) return;
                if (!/^image\/(jpeg|png|webp)$/.test(f.type)) return toast('Gambar harus berupa JPG, PNG, atau WebP.', true);
                if (f.size > MAXKB * 1024) return toast('Ukuran gambar maksimal ' + (MAXKB / 1024) + ' MB.', true);
                if (dirty() && !confirm('Penjelasan belum disimpan dan akan hilang karena halaman dimuat ulang. Lanjutkan unggah?')) return;
                prog.hidden = false;
                var fd = new FormData(); fd.set('gambar', f);
                post('upload', fd).then(function (j) { toast(j.message || 'Selesai.', !j.ok); if (j.ok) reloadSoon(); else prog.hidden = true; })
                    .catch(function () { toast('Koneksi bermasalah.', true); prog.hidden = true; });
            }
            file.addEventListener('change', function () { upload(file.files[0]); file.value = ''; });
            ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
            ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
            drop.addEventListener('drop', function (e) { upload(e.dataTransfer.files[0]); });
            var del = $('soDel');
            if (del) del.addEventListener('click', function () {
                if (!confirm('Hapus gambar struktur organisasi?')) return;
                var done = busy(del);
                post('hapusgambar', new FormData()).then(function (j) { toast(j.message || 'Selesai.', !j.ok); j.ok ? reloadSoon() : done(); })
                    .catch(function () { toast('Koneksi bermasalah.', true); done(); });
            });

            // ---------------- editor penjelasan
            var area = $('soArea'), form = $('soForm'), cnt = $('soCount'), dirtyEl = $('soDirty');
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
                document.querySelectorAll('.so-tools [data-cmd]').forEach(function (b) {
                    var on = false; try { on = document.queryCommandState(b.dataset.cmd); } catch (x) { }
                    b.classList.toggle('on', !!on);
                });
            }
            refresh();
            document.querySelector('.so-tools').addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
            document.querySelector('.so-tools').addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return;
                area.focus(); document.execCommand(b.dataset.cmd, false, null); tools(); refresh();
            });
            area.addEventListener('input', refresh);
            area.addEventListener('keyup', tools);
            area.addEventListener('mouseup', tools);
            // Tempel sebagai teks biasa (hindari format/HTML dari Word/web)
            area.addEventListener('paste', function (e) {
                e.preventDefault();
                var t = (e.clipboardData || window.clipboardData).getData('text/plain');
                document.execCommand('insertText', false, t);
            });

            function save() {
                var btn = $('soSave'), done = busy(btn), w = form.querySelector('[data-f="penjelasan"]');
                w.classList.remove('err'); w.querySelector('[data-msg]').textContent = '';
                var fd = new FormData(); fd.set('penjelasan', area.innerHTML);
                post('save', fd).then(function (j) {
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = (j.errors || {}).penjelasan || ''; return; }
                    snap = area.innerHTML; refresh();
                    if (j.reload) reloadSoon();
                }).catch(function () { toast('Koneksi bermasalah, data belum tersimpan.', true); }).then(done);
            }
            form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
            document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });
            window.addEventListener('beforeunload', function (e) { if (!leaving && dirty()) { e.preventDefault(); e.returnValue = ''; } });
        })();
    </script>
    <?= view('templates/komentar', ['komentarPage' => 'Strukturorganisasi']) ?>
<?php endif; ?>
