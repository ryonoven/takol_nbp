<?php
/**
 * Self Assessment Maturitas Keamanan Siber — halaman satu domain (App\Controllers\Maturitassiber::domain).
 * Variabel: $data (MaturitasSiber::data), $error, $no, $dm, $rows, $st, $periode, $prevLabel, $namabpr, $maxKet, $maxKom, $can
 */
use App\Libraries\MaturitasSiber as MS;

$pr = $data['peringkat'];
$ds = $dm ? $st['domains'][$no] : null;
$locked = $ds['approved'] ?? false;   // domain ini sudah disetujui Direktur Utama
$navIcon = static fn(array $x): array => $x['approved'] ? ['fa-check-circle ok', 'Disetujui Direktur Utama']
    : ($x['complete'] ? ['fa-hourglass-half wait', 'Lengkap · menunggu persetujuan'] : ['fa-circle', $x['rated'] . '/' . $x['total'] . ' dinilai']);
$fmtAt = static fn($at): string => $at && ($t = strtotime((string) $at)) > 0 ? ' · ' . date('d/m/Y H:i', $t) : '';
$jsParams = [];
foreach ($dm['params'] ?? [] as $pn) {
    $p = $data['params'][$pn];
    $r = $rows[$pn] ?? [];
    $jsParams[$pn] = ['n' => $p['label'], 't' => $p['text']] + ($can['edit'] ? ['v' => MS::nv($r), 'k' => (string) ($r['keterangan'] ?? ''), 'c' => array_values($p['kriteria'])] : []);
}
$last = count($data['domains']);
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu ms">
    <a href="<?= base_url('Showti') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Ringkasan Penilaian Maturitas</a>

    <?php if ($error): ?>
        <div class="pu-note warn mt-3"><i class="fas fa-exclamation-triangle"></i> <?= esc($error) ?></div>
    <?php else: ?>

    <nav class="ms-nav" aria-label="Domain">
        <?php foreach ($data['domains'] as $d): [$ic, $tt] = $navIcon($st['domains'][$d['no']]); ?>
            <a href="<?= base_url('Maturitassiber/domain/' . $d['no']) ?>" class="<?= $d['no'] === $no ? 'on' : '' ?>" <?= $d['no'] === $no ? 'aria-current="page"' : '' ?>>
                <b><?= $d['no'] ?></b><span><?= esc($d['name']) ?></span><i class="fas <?= $ic ?>" title="<?= esc($tt) ?>"></i>
            </a>
        <?php endforeach; ?>
    </nav>

    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Penilaian Maturitas Keamanan Siber · Domain <?= $no ?> · Bobot <?= (int) round($dm['bobot'] * 100) ?>%</span>
            <h1 class="pu-title"><?= esc($dm['name']) ?></h1>
            <div class="pu-meta">
                <span class="pu-bpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
                <span class="pu-year"><i class="far fa-calendar"></i> Tahun <?= esc($periode['tahun']) ?></span>
            </div>
        </div>
        <div class="pu-status">
            <div class="pu-chip ms-chip-score r<?= $ds['peringkat'] ?>" id="msChip">
                <b class="ms-chip-n"><?= $ds['peringkat'] ?: '–' ?></b>
                <div><b>Peringkat Domain</b><small><?= $ds['peringkat'] ? esc($pr[$ds['peringkat']]) . ' · rata-rata ' . MS::num($ds['avg']) : $ds['rated'] . '/' . $ds['total'] . ' parameter dinilai' ?></small></div>
            </div>
            <div class="pu-chip <?= $ds['approved'] ? 'ok' : '' ?>" id="msAppr">
                <i class="fas <?= $ds['approved'] ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                <div><b>Persetujuan Domain</b><small><?= $ds['approved'] ? 'Disetujui Direktur Utama' : ($ds['complete'] ? 'Menunggu Direktur Utama' : 'Penilaian belum lengkap') ?></small></div>
            </div>
        </div>
    </header>

    <?php if ($can['edit'] && $locked): ?>
        <div class="pu-note warn"><i class="fas fa-info-circle"></i> Domain ini sudah disetujui Direktur Utama. Mengubah nilai akan membatalkan persetujuan domain ini.</div>
    <?php endif; ?>

    <section class="pu-card">
        <div class="pu-card-head">
            <h2><i class="fas fa-shield-alt"></i> Parameter Penilaian
                <span class="ms-prog <?= $ds['rated'] === $ds['total'] ? 'ok' : '' ?>" id="msProg"><?= $ds['rated'] ?>/<?= $ds['total'] ?> dinilai</span></h2>
            <div class="pu-card-tools">
                <span class="ms-legend" title="<?= esc(implode(' · ', array_map(static fn($n, $l) => "$n $l", array_keys($pr), $pr))) ?>"><i class="r1">1</i><i class="r2">2</i><i class="r3">3</i><i class="r4">4</i><i class="r5">5</i> Sangat memadai → tidak memadai</span>
                <?php if ($ds['rated'] && $ds['rated'] < $ds['total']): ?>
                    <label class="ms-filter"><input type="checkbox" id="msTodo"> Hanya yang belum dinilai</label>
                <?php endif; ?>
                <?php if ($can['edit'] && $prevLabel): ?>
                    <button type="button" class="pu-btn pu-btn-ghost pu-btn-icon" id="msSync"><i class="fas fa-sync-alt"></i> Salin <?= esc($prevLabel) ?></button>
                <?php endif; ?>
            </div>
        </div>
        <div class="pu-card-body">
            <ol class="ms-list" id="msList">
                <?php foreach ($dm['params'] as $pn): $p = $data['params'][$pn]; $r = $rows[$pn] ?? []; $v = MS::nv($r); ?>
                    <li class="ms-p <?= $v ? '' : 'todo' ?>" id="p<?= $pn ?>">
                        <span class="ms-code"><?= $p['label'] ?></span>
                        <div class="ms-pb">
                            <?php if ($p['sub'] !== ''): ?><span class="ms-sub"><?= esc($p['sub']) ?></span><?php endif; ?>
                            <p class="ms-pt"><?= esc($p['text']) ?></p>
                            <div class="ms-res"><?php if ($v): ?>
                                <p class="ms-krit r<?= $v ?>"><b><?= $v ?> · <?= esc($pr[$v]) ?>:</b> <?= esc($p['kriteria'][$v]) ?></p>
                                <p class="ms-ket"><?= nl2br(esc((string) $r['keterangan'])) ?></p>
                            <?php else: ?>
                                <p class="ms-ket muted">Belum dinilai.</p>
                            <?php endif; ?></div>
                        </div>
                        <div class="ms-act">
                            <span class="ms-n r<?= $v ?>" title="<?= $v ? esc($pr[$v]) : 'Belum dinilai' ?>"><?= $v ?: '–' ?></span>
                            <?php if ($can['edit']): ?>
                                <button type="button" class="pu-btn <?= $v ? 'pu-btn-light' : 'pu-btn-primary' ?>" data-nilai="<?= $pn ?>"><i class="fas <?= $v ? 'fa-pen' : 'fa-plus' ?>"></i> <?= $v ? 'Ubah' : 'Nilai' ?></button>
                            <?php endif; ?>
                            <button type="button" class="pu-btn pu-btn-light ms-kom" data-kom="<?= $pn ?>" aria-label="Komentar parameter <?= $p['label'] ?>"><i class="far fa-comment"></i><?php $un = (int) ($unread[$pn] ?? 0); ?><span class="ms-badge" data-unread="<?= $pn ?>" <?= $un ? '' : 'hidden' ?>><?= $un > 9 ? '9+' : ($un ?: '') ?></span></button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <!-- Persetujuan Direktur Utama untuk domain ini -->
    <section class="pu-approve" id="persetujuan">
        <div class="pu-approve-card <?= $ds['approved'] ? 'ok' : '' ?>" id="msApCard">
            <div class="pu-approve-who"><i class="fas fa-user-shield"></i> Direktur Utama · Domain <?= $no ?></div>
            <div id="msApBody">
            <?php if ($ds['approved']): ?>
                <small><i class="fas fa-check"></i> Disetujui<?= $ds['approved_name'] ? ' oleh ' . esc($ds['approved_name']) : '' ?><?= $fmtAt($ds['approved_at']) ?></small>
                <?php if ($can['approve'] && ($can['admin'] || $ds['approved_by'] === $userId)): ?>
                    <button type="button" class="pu-btn pu-btn-danger" data-appr="cancel"><i class="fas fa-ban"></i> Batalkan</button>
                <?php endif; ?>
            <?php elseif (!$can['approve']): ?>
                <small><?= $ds['complete'] ? 'Menunggu persetujuan Direktur Utama' : 'Penilaian domain belum lengkap (' . $ds['rated'] . '/' . $ds['total'] . ')' ?></small>
            <?php elseif (!$ds['complete']): ?>
                <button type="button" class="pu-btn pu-btn-primary" disabled><i class="fas fa-lock"></i> Setujui</button>
                <small>Lengkapi penilaian domain (<?= $ds['rated'] ?>/<?= $ds['total'] ?>)</small>
            <?php else: ?>
                <button type="button" class="pu-btn pu-btn-primary" data-appr="approve"><i class="fas fa-check-double"></i> Setujui domain <?= esc($dm['name']) ?></button>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <nav class="ms-pager">
        <?php if ($no > 1): ?><a class="pu-btn pu-btn-light" href="<?= base_url('Maturitassiber/domain/' . ($no - 1)) ?>"><i class="fas fa-arrow-left"></i> Domain <?= $no - 1 ?></a><?php endif; ?>
        <a class="pu-btn pu-btn-light" href="<?= base_url('Showti') ?>"><i class="fas fa-th-large"></i> Ringkasan</a>
        <?php if ($no < $last): ?><a class="pu-btn pu-btn-light" href="<?= base_url('Maturitassiber/domain/' . ($no + 1)) ?>">Domain <?= $no + 1 ?> <i class="fas fa-arrow-right"></i></a><?php endif; ?>
    </nav>
    <?php endif; ?>
</div>

<?php if (!$error): ?>
<?php if ($can['edit']): ?>
    <dialog class="pu-dialog ms-dlg" id="msDlg" aria-labelledby="msDlgT">
        <form id="msForm" novalidate>
            <div class="pu-dialog-head"><h3 id="msDlgT">Nilai parameter</h3><button type="button" class="pu-dialog-x" data-close aria-label="Tutup">&times;</button></div>
            <div class="pu-dialog-body">
                <p class="ms-dlg-p"><b id="msDlgN"></b> <span id="msDlgP"></span></p>
                <input type="hidden" name="param" id="msPid">
                <div class="pu-field" data-f="nilai">
                    <label>Pilih Peringkat <span class="text-danger">*</span></label>
                    <div class="ms-opts" role="radiogroup" aria-label="Pilih peringkat">
                        <?php foreach ($pr as $n => $lbl): ?>
                            <label class="ms-opt r<?= $n ?>"><input type="radio" name="nilai" value="<?= $n ?>"><b><?= $n ?></b>
                                <span><strong><?= esc($lbl) ?></strong><em data-krit="<?= $n ?>"></em></span></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="pu-foot"><span class="pu-err" data-msg="nilai"></span></div>
                </div>
                <div class="pu-field" data-f="keterangan">
                    <label for="msKet">Keterangan / bukti pendukung <span class="text-danger">*</span></label>
                    <textarea id="msKet" name="keterangan" class="pu-input" rows="5" maxlength="<?= $maxKet ?>" placeholder="Uraikan kondisi BPR dan dokumen pendukung (kebijakan, SOP, laporan, dll.)…"></textarea>
                    <div class="pu-foot"><span class="pu-err" data-msg="keterangan"></span><span class="pu-count"><span id="msKetC">0</span>/<?= number_format($maxKet, 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="pu-dialog-foot">
                <button type="button" class="pu-btn pu-btn-light" data-close>Batal</button>
                <button type="submit" class="pu-btn pu-btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>

<dialog class="pu-dialog ms-dlg" id="msKomDlg" aria-labelledby="msKomT">
    <div class="pu-dialog-head"><h3 id="msKomT"><i class="far fa-comments"></i> Komentar</h3><button type="button" class="pu-dialog-x" data-close aria-label="Tutup">&times;</button></div>
    <div class="pu-dialog-body">
        <p class="ms-dlg-p" id="msKomP"></p>
        <div class="ms-thread" id="msThread" aria-live="polite"></div>
        <?php if ($can['comment']): ?>
            <form id="msKomForm" class="ms-komf" novalidate>
                <textarea name="komentar" class="pu-input" rows="2" maxlength="<?= $maxKom ?>" placeholder="Tulis komentar…" required></textarea>
                <button type="submit" class="pu-btn pu-btn-primary" aria-label="Kirim"><i class="fas fa-paper-plane"></i></button>
            </form>
        <?php endif; ?>
    </div>
</dialog>
<?php endif; ?>

<style>
    .ms-nav { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; margin: 12px 0 4px; }
    .ms-nav a { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 12px; border: 1.5px solid var(--bd); background: #fff; color: var(--mut); font-size: .78rem; font-weight: 700; text-decoration: none !important; min-width: 0; }
    .ms-nav a b { flex: none; width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: #eef2ff; color: var(--c2); }
    .ms-nav a span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ms-nav a i { flex: none; font-size: .7rem; color: #cbd5e1; } .ms-nav a i.ok { color: #10b981; font-size: .85rem; } .ms-nav a i.wait { color: #f59e0b; font-size: .8rem; }
    .ms-nav a:hover { border-color: #a5b4fc; color: var(--c2); }
    .ms-nav a.on { background: var(--c2); border-color: var(--c2); color: #fff; } .ms-nav a.on b { background: rgba(255,255,255,.2); color: #fff; } .ms-nav a.on i.ok { color: #a7f3d0; }
    .r1 { --rc: #059669; } .r2 { --rc: #0284c7; } .r3 { --rc: #d97706; } .r4 { --rc: #dc2626; } .r5 { --rc: #7f1d1d; } .r0 { --rc: #cbd5e1; }
    .ms-chip-score .ms-chip-n { flex: none; width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; background: var(--rc); color: #fff; font-size: 1.15rem; }
    .ms-chip-score.r0 .ms-chip-n { background: rgba(255,255,255,.2); }
    .ms-prog { display: inline-block; margin-left: 8px; padding: 2px 10px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .72rem; font-weight: 700; vertical-align: middle; }
    .ms-prog.ok { background: #d1fae5; color: #065f46; }
    .ms-legend { display: inline-flex; align-items: center; gap: 3px; font-size: .7rem; color: var(--mut); }
    .ms-legend i { font-style: normal; display: inline-flex; width: 18px; height: 18px; align-items: center; justify-content: center; border-radius: 5px; color: #fff; font-weight: 800; font-size: .68rem; background: var(--rc); }
    .ms-filter { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: .76rem; font-weight: 700; color: var(--mut); cursor: pointer; }
    .ms-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
    .ms-list.only-todo .ms-p:not(.todo) { display: none; }
    .ms-p { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 1.5px solid var(--bd); border-radius: 14px; background: #fff; }
    .ms-p { content-visibility: auto; contain-intrinsic-size: auto 150px; }
    .ms-p.todo { border-style: dashed; background: #fcfcfd; }
    .ms-code { flex: none; min-width: 30px; text-align: center; font-size: .74rem; font-weight: 800; color: var(--c2); background: #eef2ff; border-radius: 8px; padding: 4px 7px; margin-top: 2px; }
    .ms-pb { flex: 1; min-width: 0; }
    .ms-sub { display: inline-block; font-size: .66rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: #6366f1; margin-bottom: 2px; }
    .ms-pt { margin: 0 0 6px; font-size: .88rem; font-weight: 700; color: var(--txt); line-height: 1.45; }
    .ms-krit { margin: 0 0 4px; font-size: .78rem; color: #334155; line-height: 1.45; padding: 6px 10px; border-left: 3px solid var(--rc); background: #f8fafc; border-radius: 0 8px 8px 0; }
    .ms-krit b { color: var(--rc); }
    .ms-ket { margin: 0; font-size: .82rem; color: #475569; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; cursor: pointer; }
    .ms-ket.open { -webkit-line-clamp: unset; } .ms-ket.muted { color: #94a3b8; font-style: italic; cursor: default; }
    .ms-act { flex: none; display: flex; align-items: center; gap: 6px; }
    .ms-n { flex: none; width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; border-radius: 11px; background: var(--rc); color: #fff; font-weight: 800; font-size: 1.1rem; }
    .ms-kom { position: relative; }
    .ms-badge { position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; background: #ef4444; color: #fff; font-size: .66rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
    .ms-badge[hidden] { display: none; }
    .ms-pager { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; margin: 6px 0 24px; }
    .ms-dlg { width: 700px; }
    .ms-dlg-p { font-size: .84rem; color: #334155; background: #f8fafc; border-radius: 10px; padding: 10px 12px; margin-bottom: 12px; }
    .ms-opts { display: flex; flex-direction: column; border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; }
    .ms-opt { margin: 0; cursor: pointer; display: flex; align-items: flex-start; gap: 12px; padding: 10px 14px; background: #fff; border-bottom: 1px solid var(--bd); transition: background .12s; position: relative; }
    .ms-opt:last-child { border-bottom: none; }
    .ms-opt:hover { background: #f8fafc; }
    .ms-opt input { position: absolute; opacity: 0; }
    .ms-opt b { flex: none; width: 30px; height: 30px; margin-top: 2px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; background: var(--rc); color: #fff; }
    .ms-opt span { font-size: .8rem; font-weight: 400; color: #475569; line-height: 1.45; }
    .ms-opt span strong { display: block; font-size: .9rem; font-weight: 700; color: #334155; margin-bottom: 1px; }
    .ms-opt span em { font-style: normal; }
    .ms-opt:has(input:checked) { background: linear-gradient(90deg, #1f2aa8, #141863); }
    .ms-opt:has(input:checked) span, .ms-opt:has(input:checked) span strong { color: #fff; }
    .ms-opt:has(input:checked) b { box-shadow: 0 0 0 2px #fff; }
    .ms-opt:has(input:focus-visible) { outline: 3px solid #a5b4fc; outline-offset: -3px; }
    .ms-thread { display: flex; flex-direction: column; gap: 8px; max-height: 46vh; overflow: auto; margin-bottom: 10px; }
    .ms-msg { max-width: 85%; padding: 8px 12px; border-radius: 12px; background: #f1f5f9; font-size: .84rem; }
    .ms-msg.me { align-self: flex-end; background: #eef2ff; }
    .ms-msg small { display: block; font-size: .7rem; color: var(--mut); margin-bottom: 2px; font-weight: 700; }
    .ms-msg p { margin: 0; white-space: pre-wrap; word-break: break-word; }
    .ms-empty { text-align: center; color: var(--mut); font-size: .84rem; padding: 16px 0; }
    .ms-komf { display: flex; gap: 8px; align-items: flex-end; } .ms-komf textarea { flex: 1; }
    /* Tablet: tab domain tetap menampilkan nama (dipotong); ponsel: hanya nomor */
    @media (max-width: 992px) { .ms-nav { gap: 6px; } .ms-nav a { padding: 7px 8px; gap: 6px; font-size: .74rem; } .ms-nav a i { display: none; } }
    @media (max-width: 576px) {
        .ms-nav a { justify-content: center; } .ms-nav a span { display: none; } .ms-nav a i { display: inline; }
        .ms-p { flex-wrap: wrap; } .ms-act { width: 100%; justify-content: flex-end; }
        .ms-opt { padding: 9px 11px; gap: 10px; } .ms-opt span { font-size: .76rem; }
        .ms-legend { flex-wrap: wrap; }
    }
</style>

<?php if (!$error): ?>
<input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
<script>
    (function () {
        'use strict';
        var URL = '<?= site_url('Maturitassiber') ?>/', P = <?= json_encode($jsParams, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
        var csrf = document.getElementById('puCsrf'), busy = false;
        var $ = function (id) { return document.getElementById(id); };
        function toast(m, e) { var d = document.createElement('div'); if (e) d.className = 'e'; d.textContent = m; $('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 3800); }
        function done(j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } if (j.message) toast(j.message, !j.ok); if (j.ok && j.reload) setTimeout(function () { location.reload(); }, 650); return j.ok; }
        function req(url, fd) {
            var o = { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
            if (fd) { fd.set(csrf.name, csrf.value); o.method = 'POST'; o.body = fd; }
            return fetch(URL + url, o).then(function (r) { return r.json(); });
        }
        function fail() { toast('Koneksi bermasalah.', true); busy = false; }
        function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
        document.querySelectorAll('dialog [data-close]').forEach(function (x) { x.addEventListener('click', function () { x.closest('dialog').close(); }); });
        document.querySelectorAll('dialog').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });
        document.addEventListener('click', function (e) { var k = e.target.closest && e.target.closest('.ms-ket'); if (k && !k.classList.contains('muted')) k.classList.toggle('open'); });
        var todo = $('msTodo'); if (todo) todo.addEventListener('change', function () { $('msList').classList.toggle('only-todo', todo.checked); });

        // Dialog nilai: kriteria peringkat 1–5 sesuai parameter
        var CAN_AP = <?= $can['approve'] ? 'true' : 'false' ?>, DNO = <?= (int) $no ?>, DNAME = <?= json_encode($dm['name'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
        var dlg = $('msDlg'), form = $('msForm'), locked = <?= $locked ? 'true' : 'false' ?>, LBL = <?= json_encode($pr, JSON_UNESCAPED_UNICODE) ?>;
        // Perbarui tampilan setelah simpan (tanpa muat ulang halaman)
        function apply(j) {
            var it = j.item, p = P[it.p], li = $('p' + it.p), d = j.dom, a = j.all;
            p.v = it.v; p.k = it.k;
            li.classList.remove('todo');
            li.querySelector('.ms-res').innerHTML = '<p class="ms-krit r' + it.v + '"><b>' + it.v + ' · ' + esc(LBL[it.v]) + ':</b> ' + esc(p.c[it.v - 1] || '') + '</p><p class="ms-ket">' + esc(it.k).replace(/\n/g, '<br>') + '</p>';
            var n = li.querySelector('.ms-n'); n.className = 'ms-n r' + it.v; n.textContent = it.v; n.title = LBL[it.v];
            var b = li.querySelector('[data-nilai]'); b.className = 'pu-btn pu-btn-light'; b.innerHTML = '<i class="fas fa-pen"></i> Ubah';
            var full = d.rated === d.total, pg = $('msProg'); pg.textContent = d.rated + '/' + d.total + ' dinilai'; pg.classList.toggle('ok', full);
            var ch = $('msChip'); ch.className = 'pu-chip ms-chip-score r' + d.peringkat; ch.querySelector('.ms-chip-n').textContent = d.peringkat || '–';
            ch.querySelector('small').textContent = d.peringkat ? LBL[d.peringkat] + ' · rata-rata ' + d.avg : d.rated + '/' + d.total + ' parameter dinilai';
            var nv = document.querySelector('.ms-nav a.on i'); if (nv) {
                nv.className = 'fas ' + (d.approved ? 'fa-check-circle ok' : (d.complete ? 'fa-hourglass-half wait' : 'fa-circle'));
                nv.title = d.approved ? 'Disetujui Direktur Utama' : (d.complete ? 'Lengkap · menunggu persetujuan' : d.rated + '/' + d.total + ' dinilai');
            }
            var ap = $('msAppr'); ap.className = 'pu-chip' + (d.approved ? ' ok' : ''); ap.querySelector('i').className = 'fas ' + (d.approved ? 'fa-check-circle' : 'fa-clock');
            ap.querySelector('small').textContent = d.approved ? 'Disetujui Direktur Utama' : (d.complete ? 'Menunggu Direktur Utama' : 'Penilaian belum lengkap');
            if (!d.approved) {   // simpan membatalkan persetujuan domain → kartu persetujuan diperbarui
                $('msApCard').classList.remove('ok');
                $('msApBody').innerHTML = !CAN_AP ? '<small>' + (d.complete ? 'Menunggu persetujuan Direktur Utama' : 'Penilaian domain belum lengkap (' + d.rated + '/' + d.total + ')') + '</small>'
                    : (!d.complete ? '<button type="button" class="pu-btn pu-btn-primary" disabled><i class="fas fa-lock"></i> Setujui</button><small>Lengkapi penilaian domain (' + d.rated + '/' + d.total + ')</small>'
                    : '<button type="button" class="pu-btn pu-btn-primary" data-appr="approve"><i class="fas fa-check-double"></i> Setujui domain ' + esc(DNAME) + '</button>');
            }
            locked = d.approved;
            var w = document.querySelector('.ms .pu-note.warn'); if (w && !locked) w.remove();
        }
        if (dlg) {
            var ket = $('msKet'), kc = $('msKetC');
            var cnt = function () { kc.textContent = ket.value.length.toLocaleString('id-ID'); }; ket.addEventListener('input', cnt);
            document.querySelectorAll('[data-nilai]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var id = b.dataset.nilai, p = P[id];
                    form.reset(); form.querySelectorAll('.pu-field').forEach(function (w) { w.classList.remove('err'); w.querySelector('[data-msg]').textContent = ''; });
                    $('msPid').value = id; $('msDlgN').textContent = p.n + '.'; $('msDlgP').textContent = p.t; $('msDlgT').textContent = p.v ? 'Ubah penilaian' : 'Nilai parameter';
                    form.querySelectorAll('[data-krit]').forEach(function (e) { e.textContent = p.c[e.dataset.krit - 1] || '—'; });
                    if (p.v) form.querySelector('input[name="nilai"][value="' + p.v + '"]').checked = true;
                    ket.value = p.k; cnt();
                    dlg.showModal();
                });
            });
            form.addEventListener('submit', function (e) {
                e.preventDefault(); if (busy) return;
                if (locked && !confirm('Penilaian sudah disetujui. Menyimpan perubahan akan membatalkan persetujuan. Lanjutkan?')) return;
                busy = true;
                var btn = form.querySelector('[type=submit]'), ori = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan…';
                req('save', new FormData(form)).then(function (j) {
                    Object.keys(j.errors || {}).forEach(function (k) { var w = form.querySelector('[data-f="' + k + '"]'); if (w) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = j.errors[k]; } });
                    if (done(j)) { if (j.item) apply(j); dlg.close(); }
                    busy = false; btn.disabled = false; btn.innerHTML = ori;
                }).catch(function () { fail(); btn.disabled = false; btn.innerHTML = ori; });
            });
        }

        // Persetujuan Direktur Utama untuk domain ini (delegasi: kartu dapat diperbarui setelah simpan)
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-appr]'); if (!b || busy) return;
            var ap = b.dataset.appr === 'approve';
            if (!confirm(ap ? 'Setujui penilaian domain ' + DNAME + ' sebagai Direktur Utama?' : 'Batalkan persetujuan domain ' + DNAME + '?')) return;
            busy = true; b.disabled = true;
            var fd = new FormData(); fd.set('domain', DNO); fd.set('op', b.dataset.appr);
            req('approve', fd).then(function (j) { if (!(done(j) && j.reload)) { busy = false; b.disabled = false; } }).catch(function () { fail(); b.disabled = false; });
        });

        // Salin periode sebelumnya
        var sync = $('msSync');
        if (sync) sync.addEventListener('click', function () {
            if (busy || !confirm('Salin seluruh nilai dan keterangan (semua domain) dari <?= esc($prevLabel, 'js') ?>? Penilaian periode ini akan ditimpa dan persetujuan direset.')) return;
            busy = true; sync.disabled = true;
            req('syncPrev', new FormData()).then(function (j) { if (!done(j)) { busy = false; sync.disabled = false; } }).catch(function () { fail(); sync.disabled = false; });
        });

        // Komentar
        var kd = $('msKomDlg'), th = $('msThread'), kfm = $('msKomForm'), cur = 0;
        function loadKom() {
            th.innerHTML = '<div class="ms-empty"><i class="fas fa-spinner fa-spin"></i></div>';
            req('komentar?param=' + cur).then(function (j) {
                if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; }
                var it = j.items || [];
                th.innerHTML = it.length ? it.map(function (c) { return '<div class="ms-msg' + (c.mine ? ' me' : '') + '"><small>' + esc(c.name) + ' · ' + esc(String(c.at).slice(0, 16)) + '</small><p>' + esc(c.text) + '</p></div>'; }).join('') : '<div class="ms-empty">Belum ada komentar.</div>';
                th.scrollTop = th.scrollHeight;
                document.querySelectorAll('[data-unread="' + cur + '"]').forEach(function (x) { x.hidden = true; });
            }).catch(function () { th.innerHTML = '<div class="ms-empty">Gagal memuat komentar.</div>'; });
        }
        document.querySelectorAll('[data-kom]').forEach(function (b) {
            b.addEventListener('click', function () { cur = +b.dataset.kom; $('msKomP').textContent = P[cur].n + '. ' + P[cur].t; kd.showModal(); loadKom(); });
        });
        if (kfm) kfm.addEventListener('submit', function (e) {
            e.preventDefault(); var ta = kfm.komentar; if (busy || ta.value.trim().length < 3) { toast('Komentar minimal 3 karakter.', true); return; }
            busy = true; var fd = new FormData(); fd.set('param', cur); fd.set('komentar', ta.value);
            req('addKomentar', fd).then(function (j) { if (done(j)) { ta.value = ''; loadKom(); } busy = false; }).catch(fail);
        });
        function unread() {
            if (document.hidden) return;
            req('unread').then(function (j) {
                if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; }
                document.querySelectorAll('[data-unread]').forEach(function (x) { var n = (j.counts || {})[x.dataset.unread] || 0; x.hidden = !n; x.textContent = n > 9 ? '9+' : n; });
            }).catch(function () {});
        }
        setInterval(unread, 90000);   // jumlah awal sudah dirender server
        document.addEventListener('visibilitychange', function () { if (!document.hidden) unread(); });
    })();
</script>
<?php endif; ?>
