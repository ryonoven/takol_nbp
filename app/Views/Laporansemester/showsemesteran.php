<?php
/**
 * Pelaporan Semesteran — ringkasan 5 laporan + export ZIP.
 * Variabel: $judul, $namabpr, $periodeLabel, $reports, $checks, $canGenerate, $warnings
 */
$themes = [
    'profil' => ['#ef4444', '#b91c1c'],
    'gcg' => ['#8b5cf6', '#6d28d9'],
    'dirymf' => ['#10b981', '#047857'],
    'audit' => ['#f59e0b', '#b45309'],
    'tks' => ['#3b82f6', '#1d4ed8'],
];
$roman = ['I', 'II', 'III', 'IV', 'V'];
?>

<a href="<?= base_url('Periodesemesteran') ?>" class="btn-kembali mb-3">← Kembali ke halaman periode</a>

<?php if ($m = session()->getFlashdata('message')): ?>
    <div class="flash flash-success"><?= esc($m) ?><button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">×</button></div>
<?php endif; ?>
<?php foreach (['err', 'error'] as $k): ?>
    <?php if ($m = session()->getFlashdata($k)): ?>
        <div class="flash flash-error"><?= esc($m) ?></div>
    <?php endif; ?>
<?php endforeach; ?>

<div class="page-header">
    <h1 class="page-title"><?= esc($judul) ?></h1>
    <div class="page-subtitle"><?= esc($periodeLabel) ?></div>
    <span class="badge-namabpr"><?= esc($namabpr ?: 'Nama BPR belum diisi') ?></span>
</div>

<?php if (empty($namabpr)): ?>
    <div class="alert-perhatian">
        <strong>Perhatian!</strong>
        Anda belum melengkapi informasi BPR. Klik <a href="<?= base_url('infobpr') ?>">di sini</a> untuk mengisi nama dan sandi BPR.
    </div>
<?php endif; ?>

<div class="main-wrapper">
    <svg style="display:none" aria-hidden="true">
        <!-- Profil Risiko: segitiga peringatan -->
        <symbol id="ic-risk" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3.5 2.5 20h19L12 3.5Z"/><path d="M12 10v4.5M12 17.2v.3"/>
        </symbol>
        <!-- Tata Kelola: perisai + centang -->
        <symbol id="ic-gcg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 21.5s7.5-3.6 7.5-9.5V5.5L12 2.5l-7.5 3V12c0 5.9 7.5 9.5 7.5 9.5Z"/><path d="m8.8 12 2.2 2.2 4.3-4.4"/>
        </symbol>
        <!-- Kepatuhan: timbangan -->
        <symbol id="ic-comply" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3v17M7 20.5h10M4 7h16"/><path d="M6.5 7 3.5 13a3 3 0 0 0 6 0l-3-6ZM17.5 7l-3 6a3 3 0 0 0 6 0l-3-6Z"/>
        </symbol>
        <!-- Audit Intern: kaca pembesar pada dokumen -->
        <symbol id="ic-audit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 3H6.5A1.5 1.5 0 0 0 5 4.5v15A1.5 1.5 0 0 0 6.5 21H11"/><path d="M14 3l5 5v2M14 3v5h5M8 12h5M8 15h3"/>
            <circle cx="16.5" cy="16.5" r="3"/><path d="m18.7 18.7 2.3 2.3"/>
        </symbol>
        <!-- TKS: denyut / kesehatan -->
        <symbol id="ic-tks" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20.4 5.6a5 5 0 0 0-7.1 0L12 6.9l-1.3-1.3a5 5 0 0 0-7.1 7.1L12 21l8.4-8.3a5 5 0 0 0 0-7.1Z"/><path d="M3.5 12h4l1.5-2.5 2.5 5 1.5-2.5h7"/>
        </symbol>
    </svg>

    <div class="report-cards">
        <?php $i = 0; foreach ($reports as $key => $r):
            [$color, $numcolor] = $themes[$key];
            $pct = $r['total'] ? (int) round($r['done'] / $r['total'] * 100) : 0;
            ?>
            <a href="<?= base_url($r['link']) ?>" class="report-card<?= $r['approved'] ? ' approved' : '' ?>" style="--card-color: <?= $color ?>;">
                <div class="card-left">
                    <div class="card-roman" style="color: <?= $numcolor ?>;"><?= $roman[$i++] ?>. <?= esc($r['name']) ?></div>
                    <div class="card-periode-info">Periode: <?= esc($periodeLabel) ?><?= $namabpr ? ' &nbsp;·&nbsp; ' . esc($namabpr) : '' ?></div>
                    <div class="card-approvals">
                        <span class="approval-chip <?= $r['approved'] ? 'ok' : 'no' ?>">
                            <?= $r['approved'] ? '✓' : '○' ?> Disetujui oleh: <?= esc($r['approver']) ?>
                        </span>
                        <?php if ($r['rating']): ?>
                            <span class="approval-chip rating" title="Peringkat komposit">Peringkat <?= esc($r['rating']) ?></span>
                        <?php endif; ?>
                        <?php if ($r['comments']): ?>
                            <span class="approval-chip comment-new" title="Komentar belum dibaca"><i class="fas fa-comment-dots"></i> <?= (int) $r['comments'] ?> komentar baru</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-progress" title="<?= $r['missing'] ? esc('Belum disetujui: ' . implode(', ', $r['missing'])) : 'Seluruh bagian disetujui' ?>">
                        <div class="card-bar"><span style="width: <?= $pct ?>%; background: <?= $r['approved'] ? '#10b981' : $color ?>;"></span></div>
                        <small><?= $r['done'] ?>/<?= $r['total'] ?> bagian disetujui</small>
                    </div>
                </div>
                <div class="card-right" style="background: color-mix(in srgb, <?= $color ?> 12%, white);">
                    <svg width="52" height="52" style="color: <?= $color ?>;" aria-hidden="true"><use href="#<?= $r['icon'] ?>"></use></svg>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="check-card" aria-label="Kelengkapan export">
        <h2>Kelengkapan Export</h2>
        <ul>
            <?php foreach ($reports as $r): ?>
                <li class="<?= $r['approved'] ? 'ok' : '' ?>">
                    <span class="dot"><?= $r['approved'] ? '✓' : '!' ?></span>
                    <span><?= esc($r['name']) ?> — <?= $r['approved'] ? 'disetujui' : ($r['done'] === 0 ? 'belum ada bagian yang disetujui' : esc('belum disetujui: ' . implode(', ', $r['missing']))) ?></span>
                </li>
            <?php endforeach; ?>
            <?php foreach ($checks as [$label, $ok]): ?>
                <li class="<?= $ok ? 'ok' : '' ?>">
                    <span class="dot"><?= $ok ? '✓' : '!' ?></span>
                    <span><?= esc($label) ?><?php if (!$ok): ?> — <a href="<?= base_url('ShowFaktor') ?>">lengkapi</a><?php endif; ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php if ($warnings): ?>
        <div class="status-alert warning">⚠ ZIP belum dapat dibuat.<?php foreach ($warnings as $w): ?><div><?= esc($w) ?></div><?php endforeach; ?></div>
    <?php else: ?>
        <div class="status-alert success">✓ Seluruh laporan telah disetujui dan data pendukung lengkap. File siap di-export.</div>
    <?php endif; ?>

    <div class="generate-section">
        <p class="generate-note">Cek kembali seluruh data, pastikan informasi BPR dan data yang diperlukan telah terisi dengan benar</p>
        <?php if ($canGenerate): ?>
            <a href="<?= base_url('Showsemesteran/exportAllToZip') ?>" class="btn-generate" data-export-zip
                data-stages='[[0,"Memeriksa persetujuan…"],[8,"Membuat TXT Profil Risiko…"],[35,"Membuat TXT Tata Kelola…"],[55,"Membuat TXT Dir. YMF, Audit & TKS…"],[70,"Membuat PDF Laporan Profil Risiko…"],[85,"Mengemas file ZIP…"]]'>
                EXPORT PELAPORAN APOLO OJK (.ZIP)
            </a>
        <?php else: ?>
            <span class="btn-generate disabled" aria-disabled="true">EXPORT PELAPORAN APOLO OJK (.ZIP)</span>
        <?php endif; ?>
    </div>
</div>

<script src="<?= base_url('asset/js/export-zip.js') ?>?v=<?= @filemtime(FCPATH . 'asset/js/export-zip.js') ?>" defer></script>

<style>
    :root {
        --blue: #3b82f6; --green: #10b981; --green-d: #059669; --red: #ef4444; --amber: #f59e0b;
        --gray-50: #f8fafc; --gray-200: #e2e8f0; --gray-400: #94a3b8; --gray-600: #475569; --gray-800: #1e293b;
        --shadow: 0 2px 12px rgba(0, 0, 0, .08); --shadow-md: 0 4px 20px rgba(0, 0, 0, .12);
        --radius: 12px; --radius-lg: 16px; --primary-gradient: linear-gradient(135deg, #141863 0%, #1f2aa8 100%);
    }
    .btn-kembali { display: inline-flex; align-items: center; gap: 6px; background: #fff; border: 1.5px solid var(--gray-200); border-radius: 8px; padding: 8px 16px; font-size: .9rem; font-weight: 600; color: var(--gray-600); text-decoration: none; transition: all .2s; margin: 14px 0 0 16px; }
    .btn-kembali:hover { background: var(--gray-50); border-color: var(--gray-400); color: var(--gray-800); text-decoration: none; }
    .flash { margin: 10px 16px; padding: 12px 18px; border-radius: var(--radius); font-size: .88rem; font-weight: 600; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .flash-success { background: #d1fae5; color: #065f46; border-left: 4px solid var(--green); }
    .flash-error { background: #fee2e2; color: #991b1b; border-left: 4px solid var(--red); }
    .flash button { background: none; border: none; cursor: pointer; font-size: 1.1rem; color: inherit; opacity: .6; }
    .page-header { text-align: center; padding: 28px 20px 22px; background: #fff; border-bottom: 1px solid var(--gray-200); }
    .page-title { font-size: clamp(1.25rem, 3.5vw, 1.65rem); font-weight: 800; color: var(--gray-800); margin-bottom: 5px; }
    .page-subtitle { font-size: 1.25rem; font-weight: 700; color: var(--blue); margin-bottom: 10px; }
    .badge-namabpr { display: inline-block; background: var(--primary-gradient); color: #fff; font-size: .92rem; font-weight: 600; padding: 5px 18px; border-radius: 20px; }
    .alert-perhatian { background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid var(--amber); margin: 14px 16px; padding: 12px 16px; border-radius: 8px; font-size: .87rem; color: #78350f; }
    .alert-perhatian a { color: var(--amber); font-weight: 700; }
    .main-wrapper { max-width: 1080px; margin: 0 auto; padding: 20px 16px 50px; }

    .report-cards { display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px; }
    .report-card { background: #fff; border-radius: var(--radius-lg); overflow: hidden; display: flex; min-height: 130px; box-shadow: var(--shadow); border: 1.5px solid var(--gray-200); text-decoration: none; color: inherit; transition: box-shadow .2s, border-color .2s, transform .15s; position: relative; }
    a.report-card:hover { box-shadow: var(--shadow-md); border-color: var(--card-color, var(--gray-200)); transform: translateY(-2px); text-decoration: none; color: inherit; }
    .report-card.approved { border-color: #a7f3d0; }
    .report-card::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--card-color, var(--blue)); }
    .card-left { flex: 1; min-width: 0; padding: 18px 22px 18px 28px; display: flex; flex-direction: column; gap: 8px; justify-content: center; }
    .card-roman { font-size: 1.15rem; font-weight: 800; line-height: 1.35; }
    .card-periode-info { font-size: .8rem; color: var(--gray-400); font-weight: 500; }
    .card-approvals { display: flex; gap: 8px; flex-wrap: wrap; }
    .approval-chip { font-size: .78rem; font-weight: 600; padding: 4px 10px; border-radius: 6px; }
    .approval-chip.ok { background: rgba(16, 185, 129, .12); color: var(--green-d); }
    .approval-chip.no { background: rgba(239, 68, 68, .10); color: #dc2626; }
    .approval-chip.rating { background: #eef2ff; color: #3730a3; }
    .approval-chip.comment-new { background: #ef4444; color: #fff; }
    .card-progress { display: flex; align-items: center; gap: 10px; }
    .card-bar { flex: 0 1 220px; height: 6px; background: var(--gray-200); border-radius: 999px; overflow: hidden; }
    .card-bar span { display: block; height: 100%; border-radius: 999px; }
    .card-progress small { font-size: .74rem; color: var(--gray-600); font-weight: 600; white-space: nowrap; }
    .card-right { width: 110px; min-width: 110px; display: flex; align-items: center; justify-content: center; }

    .check-card { background: #fff; border: 1.5px solid var(--gray-200); border-radius: var(--radius-lg); box-shadow: var(--shadow); padding: 16px 20px; }
    .check-card h2 { font-size: .95rem; font-weight: 800; color: var(--gray-800); margin: 0 0 10px; }
    .check-card ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 7px; }
    .check-card li { display: flex; gap: 10px; align-items: flex-start; font-size: .84rem; color: #991b1b; }
    .check-card li.ok { color: var(--gray-600); }
    .check-card .dot { flex: 0 0 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 800; background: #fee2e2; color: #dc2626; }
    .check-card li.ok .dot { background: #d1fae5; color: var(--green-d); }
    .check-card a { font-weight: 700; }

    .status-alert { padding: 13px 18px; border-radius: var(--radius); font-size: .87rem; font-weight: 600; margin-top: 18px; text-align: center; color: #fff; }
    .status-alert.success { background: linear-gradient(135deg, #065f46, #059669); }
    .status-alert.warning { background: linear-gradient(135deg, #92400e, #d97706); }
    .generate-section { text-align: center; padding: 28px 0 10px; }
    .generate-note { font-size: .85rem; color: var(--gray-400); margin-bottom: 16px; }
    .btn-generate { display: inline-flex; align-items: center; gap: 8px; background: var(--primary-gradient); color: #fff; text-decoration: none; padding: 12px 36px; border-radius: 25px; font-size: 1.05rem; font-weight: 800; letter-spacing: .03em; box-shadow: 0 4px 16px rgba(20, 24, 99, .3); transition: all .2s; }
    .btn-generate:hover:not(.disabled) { transform: translateY(-3px); box-shadow: 0 6px 22px rgba(20, 24, 99, .4); color: #fff; text-decoration: none; }
    .btn-generate.disabled { background: #94a3b8; box-shadow: none; cursor: not-allowed; pointer-events: none; opacity: .7; }

    @media (max-width: 768px) { .card-right { width: 90px; min-width: 90px; } }
    @media (max-width: 576px) {
        .report-card { flex-direction: column; }
        .card-right { width: 100%; height: 80px; min-width: unset; order: -1; }
        .card-left { padding: 16px 18px 16px 22px; }
        .btn-generate { padding: 12px 20px; font-size: .92rem; }
    }
    @media (prefers-reduced-motion: reduce) { * { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
</style>
