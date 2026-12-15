<?php
/**
 * Panel Keamanan Admin (App\Controllers\Keamanan). Setiap tab dimuat terpisah (?tab=) agar hanya query yang perlu.
 * Variabel umum: $tab, $tabs, $ready, $userId, $myToken, $myIp; ditambah data per tab (lihat controller).
 */
use App\Libraries\Keamanan as K;

$fmt = static fn($v): string => $v && ($t = strtotime((string) $v)) > 0 ? date('d/m/Y H:i', $t) : '-';
$rel = static function ($v): string {
    $s = time() - (int) strtotime((string) $v);
    return $s < 60 ? 'baru saja' : ($s < 3600 ? floor($s / 60) . ' mnt lalu' : ($s < 86400 ? floor($s / 3600) . ' jam lalu' : floor($s / 86400) . ' hari lalu'));
};
$url = static fn(array $q): string => base_url('Keamanan') . '?' . http_build_query(array_filter($q, static fn($v) => $v !== '' && $v !== null));
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu ks">
    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Admin</span>
            <h1 class="pu-title">Keamanan Website</h1>
            <div class="pu-meta"><span class="pu-year"><i class="fas fa-network-wired"></i> IP Anda: <?= esc($myIp) ?></span></div>
        </div>
    </header>

    <nav class="ks-tabs" aria-label="Bagian">
        <?php foreach ($tabs as $k => $label): ?>
            <a href="<?= $url(['tab' => $k]) ?>" class="<?= $k === $tab ? 'on' : '' ?>" <?= $k === $tab ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$ready): ?>
        <div class="pu-note warn"><i class="fas fa-exclamation-triangle"></i> Tabel keamanan belum dibuat. Jalankan <b>sql_keamanan_hostinger.sql</b>.</div>
    <?php elseif ($tab === 'ringkasan'): ?>
        <div class="ks-stats">
            <?php foreach ([
                ['online', 'Online sekarang', 'fa-circle', 'green', 'aktif ' . K::ONLINE_MIN . ' menit terakhir', 'aktif'],
                ['active', 'Sesi berjalan', 'fa-desktop', 'blue', 'dalam ' . (K::ACTIVE_MIN / 60) . ' jam terakhir', 'aktif'],
                ['today', 'Pengguna hari ini', 'fa-user-check', 'blue', 'login & beraktivitas hari ini', 'aktif'],
                ['ok', 'Login berhasil', 'fa-sign-in-alt', 'green', '24 jam terakhir', 'login'],
                ['gagal', 'Login gagal', 'fa-user-times', 'red', '24 jam terakhir', 'curiga'],
                ['ips', 'IP diblokir', 'fa-ban', 'amber', 'aktif saat ini', 'blokir'],
                ['banned', 'Akun diblokir', 'fa-user-lock', 'amber', 'status banned', 'blokir'],
            ] as [$k, $label, $ic, $c, $sub, $go]): ?>
                <a class="ks-stat <?= $c ?>" href="<?= $url(['tab' => $go] + ($k === 'gagal' ? [] : [])) ?>">
                    <i class="fas <?= $ic ?>"></i><b><?= number_format($stat[$k], 0, ',', '.') ?></b><span><?= $label ?></span><small><?= $sub ?></small>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="ks-grid">
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-exclamation-triangle"></i> IP dengan login gagal terbanyak (24 jam)</h2></div>
                <div class="pu-card-body">
                    <?php if (!$topIp): ?><p class="ks-empty">Tidak ada login gagal dalam 24 jam terakhir.</p><?php else: ?>
                        <ul class="ks-list"><?php foreach ($topIp as $r): ?>
                            <li><code><?= esc($r['ip_address']) ?></code><span class="ks-badge red"><?= (int) $r['n'] ?> gagal</span><small><?= $rel($r['last']) ?></small></li>
                        <?php endforeach; ?></ul>
                        <a class="ks-more" href="<?= $url(['tab' => 'curiga']) ?>">Lihat semua &rarr;</a>
                    <?php endif; ?>
                </div>
            </section>
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-user-times"></i> Login gagal terbaru</h2></div>
                <div class="pu-card-body">
                    <?php if (!$recentFail): ?><p class="ks-empty">Belum ada login gagal.</p><?php else: ?>
                        <ul class="ks-list"><?php foreach ($recentFail as $r): ?>
                            <li><span class="ks-ell"><?= esc($r['email'] ?: '-') ?></span><code><?= esc($r['ip_address']) ?></code><small><?= $rel($r['date']) ?></small></li>
                        <?php endforeach; ?></ul>
                        <a class="ks-more" href="<?= $url(['tab' => 'login', 'st' => 'gagal']) ?>">Lihat log &rarr;</a>
                    <?php endif; ?>
                </div>
            </section>
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-clipboard-list"></i> Tindakan Admin terbaru</h2></div>
                <div class="pu-card-body">
                    <?php if (!$recentAudit): ?><p class="ks-empty">Belum ada tindakan.</p><?php else: ?>
                        <ul class="ks-list"><?php foreach ($recentAudit as $r): ?>
                            <li><span class="ks-badge"><?= esc(str_replace('_', ' ', $r['aksi'])) ?></span><span class="ks-ell"><?= esc($r['target']) ?></span><small><?= $rel($r['created_at']) ?></small></li>
                        <?php endforeach; ?></ul>
                        <a class="ks-more" href="<?= $url(['tab' => 'audit']) ?>">Lihat semua &rarr;</a>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <div class="pu-note"><i class="fas fa-shield-alt"></i> Perlindungan aktif: login dikunci sementara setelah <b><?= K::LOGIN_MAX_IP ?></b> kali gagal dari satu IP atau <b><?= K::LOGIN_MAX_ACCOUNT ?></b> kali gagal untuk satu akun dalam <?= K::LOGIN_WINDOW ?> menit. IP & akun yang diblokir langsung ditolak.</div>

    <?php elseif ($tab === 'aktif'): ?>
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-desktop"></i> Sesi berjalan <span class="ks-count"><?= count($sessions) ?></span></h2>
                <div class="pu-card-tools"><span class="ks-hint"><i class="fas fa-circle ks-dot on"></i> online ≤ <?= K::ONLINE_MIN ?> mnt · <i class="fas fa-circle ks-dot"></i> diam</span></div></div>
            <div class="pu-card-body">
                <?php if (!$sessions): ?><p class="ks-empty">Belum ada sesi tercatat. Aktivitas dicatat saat pengguna membuka halaman setelah login.</p><?php else: ?>
                <div class="ks-table-wrap"><table class="ks-table">
                    <thead><tr><th>Pengguna</th><th>BPR</th><th>Peran</th><th>IP · Perangkat</th><th>Halaman terakhir</th><th>Aktivitas</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($sessions as $s): $on = strtotime($s['last_seen']) >= time() - K::ONLINE_MIN * 60; $mine = $s['token'] === $myToken; ?>
                        <tr>
                            <td data-l="Pengguna"><i class="fas fa-circle ks-dot <?= $on ? 'on' : '' ?>"></i> <b><?= esc($s['fullname'] ?: $s['username'] ?: '#' . $s['user_id']) ?></b><?= $mine ? ' <span class="ks-badge blue">Anda</span>' : '' ?>
                                <small class="ks-sub"><?= esc($s['email'] ?? '') ?></small></td>
                            <td data-l="BPR"><?= esc($s['namabpr'] ?: $s['kodebpr'] ?: '-') ?></td>
                            <td data-l="Peran"><?= esc(implode(', ', $groups[(int) $s['user_id']] ?? []) ?: '-') ?></td>
                            <td data-l="IP"><code><?= esc($s['ip_address']) ?></code><small class="ks-sub"><?= esc(K::agent($s['user_agent'])) ?></small></td>
                            <td data-l="Halaman"><span class="ks-ell"><?= esc($s['last_url']) ?></span></td>
                            <td data-l="Aktivitas"><?= $rel($s['last_seen']) ?><small class="ks-sub">login <?= $fmt($s['first_seen']) ?></small></td>
                            <td class="ks-act">
                                <?php if (!$mine): ?>
                                    <button type="button" class="pu-btn pu-btn-light" data-act="revoke" data-token="<?= esc($s['token'], 'attr') ?>" data-confirm="Akhiri sesi <?= esc($s['fullname'] ?: 'pengguna', 'attr') ?>? Pengguna harus login kembali."><i class="fas fa-sign-out-alt"></i> Paksa keluar</button>
                                <?php endif; ?>
                                <?php if ((int) $s['user_id'] !== $userId): ?>
                                    <button type="button" class="pu-btn pu-btn-light ks-danger" data-act="ban" data-user="<?= (int) $s['user_id'] ?>" data-prompt="Alasan memblokir akun <?= esc($s['fullname'] ?: 'pengguna', 'attr') ?>:" aria-label="Blokir akun"><i class="fas fa-user-lock"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($tab === 'login'): [$q, $st, $dari, $sampai] = $f; ?>
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-history"></i> Log Login <span class="ks-count"><?= number_format($total, 0, ',', '.') ?></span></h2>
                <div class="pu-card-tools"><a class="pu-btn pu-btn-light" href="<?= base_url('Keamanan/csv') . '?' . http_build_query(array_filter(['q' => $q, 'st' => $st, 'dari' => $dari, 'sampai' => $sampai])) ?>"><i class="fas fa-file-csv"></i> Unduh CSV</a></div></div>
            <div class="pu-card-body">
                <form class="ks-filter" method="get" action="<?= base_url('Keamanan') ?>">
                    <input type="hidden" name="tab" value="login">
                    <input class="pu-input" type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari email, username, nama, atau IP" aria-label="Cari">
                    <select class="pu-input" name="st" aria-label="Status"><option value="">Semua status</option><option value="ok" <?= $st === 'ok' ? 'selected' : '' ?>>Berhasil</option><option value="gagal" <?= $st === 'gagal' ? 'selected' : '' ?>>Gagal</option></select>
                    <input class="pu-input" type="date" name="dari" value="<?= esc($dari, 'attr') ?>" aria-label="Dari tanggal">
                    <input class="pu-input" type="date" name="sampai" value="<?= esc($sampai, 'attr') ?>" aria-label="Sampai tanggal">
                    <button class="pu-btn pu-btn-primary" type="submit"><i class="fas fa-filter"></i> Terapkan</button>
                    <?php if ($q . $st . $dari . $sampai !== ''): ?><a class="pu-btn pu-btn-light" href="<?= $url(['tab' => 'login']) ?>">Reset</a><?php endif; ?>
                </form>
                <?php if (!$logs): ?><p class="ks-empty">Tidak ada data.</p><?php else: ?>
                <div class="ks-table-wrap"><table class="ks-table">
                    <thead><tr><th>Waktu</th><th>Status</th><th>Login</th><th>Pengguna</th><th>IP</th></tr></thead>
                    <tbody><?php foreach ($logs as $r): ?>
                        <tr class="<?= (int) $r['success'] ? '' : 'fail' ?>">
                            <td data-l="Waktu"><?= $fmt($r['date']) ?></td>
                            <td data-l="Status"><span class="ks-badge <?= (int) $r['success'] ? 'green' : 'red' ?>"><?= (int) $r['success'] ? 'Berhasil' : 'Gagal' ?></span></td>
                            <td data-l="Login"><span class="ks-ell"><?= esc($r['email'] ?: '-') ?></span></td>
                            <td data-l="Pengguna"><?= esc($r['fullname'] ?: ($r['user_id'] ? '#' . $r['user_id'] : '—')) ?><?= $r['kodebpr'] ? '<small class="ks-sub">' . esc($r['kodebpr']) . '</small>' : '' ?></td>
                            <td data-l="IP"><code><?= esc($r['ip_address']) ?></code></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?= view('admin/_keamanan_pager', ['page' => $page, 'pages' => $pages, 'url' => static fn($p) => $url(['tab' => 'login', 'q' => $q, 'st' => $st, 'dari' => $dari, 'sampai' => $sampai, 'hal' => $p])]) ?>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($tab === 'curiga'): ?>
        <nav class="ks-win"><?php foreach ($win as $k => [, $l]): ?><a href="<?= $url(['tab' => 'curiga', 'w' => $k]) ?>" class="<?= $k === $w ? 'on' : '' ?>"><?= $l ?></a><?php endforeach; ?></nav>
        <div class="ks-grid two">
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-network-wired"></i> Per alamat IP <span class="ks-count"><?= count($byIp) ?></span></h2></div>
                <div class="pu-card-body">
                    <?php if (!$byIp): ?><p class="ks-empty">Tidak ada IP dengan ≥ 3 login gagal.</p><?php else: ?>
                    <div class="ks-table-wrap"><table class="ks-table">
                        <thead><tr><th>IP</th><th class="c">Gagal</th><th class="c">Berhasil</th><th class="c">Akun dicoba</th><th>Terakhir</th><th></th></tr></thead>
                        <tbody><?php foreach ($byIp as $r): $isB = K::ipBlocked($r['ip_address']); ?>
                            <tr>
                                <td data-l="IP"><code><?= esc($r['ip_address']) ?></code></td>
                                <td data-l="Gagal" class="c"><span class="ks-badge red"><?= (int) $r['gagal'] ?></span></td>
                                <td data-l="Berhasil" class="c"><?= (int) $r['ok'] ?></td>
                                <td data-l="Akun" class="c"><?= (int) $r['akun'] ?></td>
                                <td data-l="Terakhir"><?= $rel($r['last']) ?></td>
                                <td class="ks-act"><?php if ($isB): ?><span class="ks-badge amber">Diblokir</span>
                                    <?php elseif ($r['ip_address'] !== $myIp): ?><button type="button" class="pu-btn pu-btn-light ks-danger" data-act="blockIp" data-ip="<?= esc($r['ip_address'], 'attr') ?>" data-durasi="24j" data-alasan="<?= (int) $r['gagal'] ?> login gagal" data-confirm="Blokir IP <?= esc($r['ip_address'], 'attr') ?> selama 24 jam?"><i class="fas fa-ban"></i> Blokir 24 jam</button><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <?php endif; ?>
                </div>
            </section>
            <section class="pu-card">
                <div class="pu-card-head"><h2><i class="fas fa-user-secret"></i> Per akun <span class="ks-count"><?= count($byAcc) ?></span></h2></div>
                <div class="pu-card-body">
                    <?php if (!$byAcc): ?><p class="ks-empty">Tidak ada akun dengan ≥ 3 login gagal.</p><?php else: ?>
                    <div class="ks-table-wrap"><table class="ks-table">
                        <thead><tr><th>Login dicoba</th><th class="c">Gagal</th><th class="c">Dari IP</th><th>Terakhir</th><th></th></tr></thead>
                        <tbody><?php foreach ($byAcc as $r): ?>
                            <tr>
                                <td data-l="Login"><span class="ks-ell"><?= esc($r['email'] ?: '-') ?></span><small class="ks-sub"><?= $r['uid'] ? 'akun terdaftar' : 'akun tidak ada' ?></small></td>
                                <td data-l="Gagal" class="c"><span class="ks-badge red"><?= (int) $r['gagal'] ?></span></td>
                                <td data-l="IP" class="c"><?= (int) $r['ip'] ?></td>
                                <td data-l="Terakhir"><?= $rel($r['last']) ?></td>
                                <td class="ks-act"><?php if ($r['status'] === 'banned'): ?><span class="ks-badge amber">Diblokir</span>
                                    <?php elseif ($r['uid'] && (int) $r['uid'] !== $userId): ?><button type="button" class="pu-btn pu-btn-light ks-danger" data-act="ban" data-user="<?= (int) $r['uid'] ?>" data-prompt="Alasan memblokir akun <?= esc($r['email'], 'attr') ?>:" data-default="<?= (int) $r['gagal'] ?> login gagal"><i class="fas fa-user-lock"></i> Blokir akun</button><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

    <?php elseif ($tab === 'blokir'): ?>
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-ban"></i> Blokir alamat IP</h2></div>
            <div class="pu-card-body">
                <form id="ksIpForm" class="ks-filter" novalidate>
                    <div class="pu-field m-0" data-f="ip"><input class="pu-input" name="ip" placeholder="Alamat IP, mis. 203.0.113.5" maxlength="45" required aria-label="Alamat IP"><span class="pu-err" data-msg="ip"></span></div>
                    <input class="pu-input" name="alasan" placeholder="Alasan (opsional)" maxlength="200" aria-label="Alasan">
                    <div class="pu-field m-0" data-f="durasi"><select class="pu-input" name="durasi" aria-label="Durasi"><option value="1j">1 jam</option><option value="24j" selected>24 jam</option><option value="7h">7 hari</option><option value="30h">30 hari</option><option value="permanen">Permanen</option></select><span class="pu-err" data-msg="durasi"></span></div>
                    <button class="pu-btn pu-btn-primary" type="submit"><i class="fas fa-ban"></i> Blokir</button>
                </form>
                <?php if (!$ipRows): ?><p class="ks-empty">Belum ada IP diblokir.</p><?php else: ?>
                <div class="ks-table-wrap"><table class="ks-table">
                    <thead><tr><th>IP</th><th>Alasan</th><th>Oleh</th><th>Sejak</th><th>Berakhir</th><th></th></tr></thead>
                    <tbody><?php foreach ($ipRows as $r): $exp = $r['expires_at'] && $r['expires_at'] <= date('Y-m-d H:i:s'); ?>
                        <tr class="<?= $exp ? 'muted' : '' ?>">
                            <td data-l="IP"><code><?= esc($r['ip_address']) ?></code></td>
                            <td data-l="Alasan"><?= esc($r['alasan'] ?: '-') ?></td>
                            <td data-l="Oleh"><?= esc($r['by_name'] ?: '-') ?></td>
                            <td data-l="Sejak"><?= $fmt($r['created_at']) ?></td>
                            <td data-l="Berakhir"><?= $r['expires_at'] ? $fmt($r['expires_at']) . ($exp ? ' <span class="ks-badge">kedaluwarsa</span>' : '') : '<span class="ks-badge amber">Permanen</span>' ?></td>
                            <td class="ks-act"><button type="button" class="pu-btn pu-btn-light" data-act="unblockIp" data-id="<?= (int) $r['id'] ?>" data-confirm="Buka blokir IP <?= esc($r['ip_address'], 'attr') ?>?"><i class="fas fa-unlock"></i> Buka</button></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
            </div>
        </section>
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-user-lock"></i> Akun diblokir <span class="ks-count"><?= count($bannedUsers) ?></span></h2></div>
            <div class="pu-card-body">
                <?php if (!$bannedUsers): ?><p class="ks-empty">Tidak ada akun diblokir. Blokir akun dari tab Pengguna Aktif atau Mencurigakan.</p><?php else: ?>
                <div class="ks-table-wrap"><table class="ks-table">
                    <thead><tr><th>Pengguna</th><th>BPR</th><th>Alasan</th><th>Sejak</th><th></th></tr></thead>
                    <tbody><?php foreach ($bannedUsers as $u): ?>
                        <tr>
                            <td data-l="Pengguna"><b><?= esc($u['fullname'] ?: $u['username']) ?></b><small class="ks-sub"><?= esc($u['email']) ?></small></td>
                            <td data-l="BPR"><?= esc($u['namabpr'] ?: $u['kodebpr'] ?: '-') ?></td>
                            <td data-l="Alasan"><?= esc($u['status_message'] ?: '-') ?></td>
                            <td data-l="Sejak"><?= $fmt($u['updated_at']) ?></td>
                            <td class="ks-act"><button type="button" class="pu-btn pu-btn-light" data-act="unban" data-user="<?= (int) $u['id'] ?>" data-confirm="Buka blokir akun <?= esc($u['fullname'] ?: $u['username'], 'attr') ?>?"><i class="fas fa-unlock"></i> Buka blokir</button></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($tab === 'audit'): ?>
        <section class="pu-card">
            <div class="pu-card-head"><h2><i class="fas fa-clipboard-list"></i> Catatan tindakan Admin <span class="ks-count"><?= number_format($total, 0, ',', '.') ?></span></h2></div>
            <div class="pu-card-body">
                <?php if (!$audit): ?><p class="ks-empty">Belum ada tindakan tercatat.</p><?php else: ?>
                <div class="ks-table-wrap"><table class="ks-table">
                    <thead><tr><th>Waktu</th><th>Admin</th><th>Tindakan</th><th>Sasaran</th><th>Keterangan</th><th>IP</th></tr></thead>
                    <tbody><?php foreach ($audit as $r): ?>
                        <tr>
                            <td data-l="Waktu"><?= $fmt($r['created_at']) ?></td>
                            <td data-l="Admin"><?= esc($r['fullname'] ?: '#' . $r['user_id']) ?></td>
                            <td data-l="Tindakan"><span class="ks-badge"><?= esc(str_replace('_', ' ', $r['aksi'])) ?></span></td>
                            <td data-l="Sasaran"><?= esc($r['target']) ?></td>
                            <td data-l="Keterangan"><?= esc($r['detail'] ?: '-') ?></td>
                            <td data-l="IP"><code><?= esc($r['ip_address']) ?></code></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?= view('admin/_keamanan_pager', ['page' => $page, 'pages' => $pages, 'url' => static fn($p) => $url(['tab' => 'audit', 'hal' => $p])]) ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<style>
    .ks-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 12px 0 14px; }
    .ks-tabs a, .ks-win a { padding: 7px 14px; border-radius: 10px; border: 1.5px solid var(--bd); background: #fff; color: var(--mut); font-weight: 700; font-size: .82rem; text-decoration: none !important; }
    .ks-tabs a:hover, .ks-win a:hover { border-color: #a5b4fc; color: var(--c2); }
    .ks-tabs a.on, .ks-win a.on { background: var(--c2); border-color: var(--c2); color: #fff; }
    .ks-win { display: flex; gap: 6px; margin-bottom: 12px; }
    .ks-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .ks-stat { display: grid; grid-template-columns: auto 1fr; grid-template-rows: auto auto auto; column-gap: 10px; padding: 14px; border-radius: 14px; border: 1.5px solid var(--bd); background: #fff; text-decoration: none !important; color: var(--txt); }
    .ks-stat:hover { border-color: #a5b4fc; }
    .ks-stat i { grid-row: 1 / 4; width: 38px; height: 38px; border-radius: 11px; display: inline-flex; align-items: center; justify-content: center; background: var(--kc-bg); color: var(--kc); }
    .ks-stat b { font-size: 1.35rem; line-height: 1.1; } .ks-stat span { font-size: .8rem; font-weight: 700; } .ks-stat small { font-size: .7rem; color: var(--mut); }
    .ks-stat.green { --kc: #059669; --kc-bg: #d1fae5; } .ks-stat.blue { --kc: #1f2aa8; --kc-bg: #e0e7ff; } .ks-stat.red { --kc: #dc2626; --kc-bg: #fee2e2; } .ks-stat.amber { --kc: #b45309; --kc-bg: #fef3c7; }
    .ks-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; } .ks-grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ks-grid .pu-card { margin-bottom: 0; } .ks-grid + .pu-note { margin-top: 14px; }
    .ks-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
    .ks-list li { display: flex; align-items: center; gap: 8px; font-size: .82rem; min-width: 0; } .ks-list small { margin-left: auto; color: var(--mut); white-space: nowrap; }
    .ks-ell { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; max-width: 260px; vertical-align: bottom; }
    .ks-more { display: inline-block; margin-top: 10px; font-size: .8rem; font-weight: 700; }
    .ks-empty { margin: 0; color: var(--mut); font-size: .84rem; font-style: italic; }
    .ks-count { display: inline-block; margin-left: 6px; padding: 1px 9px; border-radius: 999px; background: #eef2ff; color: var(--c2); font-size: .72rem; vertical-align: middle; }
    .ks-hint { font-size: .74rem; color: var(--mut); }
    .ks-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: .7rem; font-weight: 800; white-space: nowrap; text-transform: capitalize; }
    .ks-badge.green { background: #d1fae5; color: #065f46; } .ks-badge.red { background: #fee2e2; color: #b91c1c; } .ks-badge.amber { background: #fef3c7; color: #92400e; } .ks-badge.blue { background: #e0e7ff; color: #1f2aa8; }
    .ks-dot { font-size: .5rem; color: #cbd5e1; vertical-align: middle; } .ks-dot.on { color: #10b981; }
    .ks-table-wrap { overflow-x: auto; border: 1.5px solid var(--bd); border-radius: 14px; }
    .ks-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .ks-table th, .ks-table td { padding: 9px 12px; border-bottom: 1px solid var(--bd); vertical-align: top; text-align: left; }
    .ks-table thead th { background: #f8fafc; font-size: .7rem; text-transform: uppercase; letter-spacing: .03em; color: var(--mut); font-weight: 800; white-space: nowrap; }
    .ks-table tbody tr:last-child td { border-bottom: none; }
    .ks-table tr.fail td { background: #fffafa; } .ks-table tr.muted td { opacity: .55; }
    .ks-table .c { text-align: center; } .ks-table code { font-size: .78rem; color: #334155; background: #f1f5f9; padding: 1px 6px; border-radius: 6px; }
    .ks-sub { display: block; color: var(--mut); font-size: .72rem; margin-top: 2px; }
    .ks-act { white-space: nowrap; text-align: right !important; } .ks-act .pu-btn { padding: 6px 10px; font-size: .76rem; }
    .ks-danger:hover { color: #b91c1c; border-color: #fca5a5; }
    .ks-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-start; margin-bottom: 12px; }
    .ks-filter > .pu-input, .ks-filter .pu-field { flex: 1 1 160px; } .ks-filter input[type=search] { flex: 2 1 240px; }
    .ks-filter .pu-err:empty { display: none; }
    .ks-pager { display: flex; justify-content: center; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .ks-pager a, .ks-pager span { min-width: 34px; padding: 6px 10px; border-radius: 9px; border: 1.5px solid var(--bd); background: #fff; font-size: .78rem; font-weight: 700; text-align: center; text-decoration: none !important; color: var(--mut); }
    .ks-pager .on { background: var(--c2); border-color: var(--c2); color: #fff; }
    @media (max-width: 1100px) { .ks-grid, .ks-grid.two { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 700px) {
        .ks-table-wrap { border: none; overflow: visible; }
        .ks-table, .ks-table tbody { display: block; } .ks-table thead { display: none; }
        .ks-table tbody tr { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 10px; border: 1.5px solid var(--bd); border-radius: 12px; padding: 10px 12px; margin-bottom: 8px; }
        .ks-table td { border: none; padding: 0; min-width: 0; }
        .ks-table td[data-l]::before { content: attr(data-l); display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; color: var(--mut); margin-bottom: 2px; }
        .ks-table td.c { text-align: left; } .ks-act { grid-column: 1 / -1; text-align: left !important; }
        .ks-ell { max-width: 100%; }
    }
</style>

<?php if ($ready): ?>
<input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
<script>
    (function () {
        'use strict';
        var URL = '<?= site_url('Keamanan') ?>/', csrf = document.getElementById('puCsrf'), busy = false;
        function toast(m, e) { var d = document.createElement('div'); if (e) d.className = 'e'; d.textContent = m; document.getElementById('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 4200); }
        function post(act, fd) {
            fd.set(csrf.name, csrf.value);
            return fetch(URL + act, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (j) { if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; } if (j.message) toast(j.message, !j.ok); if (j.ok && j.reload) setTimeout(function () { location.reload(); }, 700); return j; });
        }
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-act]'); if (!b || busy) return;
            var fd = new FormData();
            if (b.dataset.prompt) {
                var a = prompt(b.dataset.prompt, b.dataset.default || ''); if (a === null) return; fd.set('alasan', a);
            } else if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
            ['token', 'user', 'id', 'ip', 'durasi', 'alasan'].forEach(function (k) { if (b.dataset[k] !== undefined && !fd.has(k)) fd.set(k, b.dataset[k]); });
            busy = true; b.disabled = true;
            post(b.dataset.act, fd).then(function (j) { if (!(j.ok && j.reload)) { busy = false; b.disabled = false; } })
                .catch(function () { toast('Koneksi bermasalah.', true); busy = false; b.disabled = false; });
        });
        var ipf = document.getElementById('ksIpForm');
        if (ipf) ipf.addEventListener('submit', function (e) {
            e.preventDefault(); if (busy) return; busy = true;
            post('blockIp', new FormData(ipf)).then(function (j) {
                ipf.querySelectorAll('.pu-field').forEach(function (w) { w.classList.remove('err'); w.querySelector('[data-msg]').textContent = ''; });
                Object.keys(j.errors || {}).forEach(function (k) { var w = ipf.querySelector('[data-f="' + k + '"]'); if (w) { w.classList.add('err'); w.querySelector('[data-msg]').textContent = j.errors[k]; } });
                if (!(j.ok && j.reload)) busy = false;
            }).catch(function () { toast('Koneksi bermasalah.', true); busy = false; });
        });
    })();
</script>
<?php endif; ?>
