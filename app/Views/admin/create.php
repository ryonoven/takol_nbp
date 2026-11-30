<?php
/**
 * Admin — Tambah User (registrasi oleh admin).
 * Variabel: $groups, $bprs, $permissions, $groupPerms, $minPass
 */
?>
<link rel="stylesheet" href="<?= base_url('asset/css/transparansi.css') ?>?v=<?= @filemtime(FCPATH . 'asset/css/transparansi.css') ?>">
<div id="pu-toast" class="pu-toast" aria-live="polite"></div>

<div class="container-fluid pu">
    <a href="<?= base_url('admin') ?>" class="pu-back"><i class="fas fa-arrow-left"></i> Daftar user</a>

    <header class="pu-head">
        <div class="pu-head-main">
            <span class="pu-kicker">Admin · Manajemen User</span>
            <h1 class="pu-title">Tambah User</h1>
            <div class="pu-meta"><span class="pu-year">Akun langsung aktif dan dapat login dengan password yang Anda tentukan</span></div>
        </div>
    </header>

    <form id="fCreate" autocomplete="off" novalidate>
        <div class="row">
            <div class="col-lg-7">
                <section class="pu-card">
                    <div class="pu-card-head"><h2><i class="fas fa-id-card"></i> Profil &amp; BPR</h2></div>
                    <div class="pu-card-body row">
                        <div class="col-md-12 pu-field" data-f="fullname">
                            <label for="u_fullname">Nama lengkap</label>
                            <input id="u_fullname" name="fullname" class="pu-input" maxlength="255" required>
                            <div class="pu-foot"><span class="pu-err" data-msg="fullname"></span></div>
                        </div>
                        <div class="col-md-6 pu-field" data-f="username">
                            <label for="u_username">Username</label>
                            <input id="u_username" name="username" class="pu-input" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}" placeholder="mis. budi.pe" required>
                            <div class="pu-foot"><span class="pu-err" data-msg="username"></span></div>
                        </div>
                        <div class="col-md-6 pu-field" data-f="email">
                            <label for="u_email">Email</label>
                            <input id="u_email" name="email" type="email" class="pu-input" maxlength="255" required>
                            <div class="pu-foot"><span class="pu-err" data-msg="email"></span></div>
                        </div>
                        <div class="col-md-12 pu-field" data-f="kodebpr">
                            <label for="u_kodebpr">BPR</label>
                            <select id="u_kodebpr" name="kodebpr" class="pu-input" required>
                                <option value="">— Pilih BPR —</option>
                                <?php foreach ($bprs as $b): ?>
                                    <option value="<?= esc($b['kodebpr']) ?>"><?= esc($b['kodebpr'] . ($b['namabpr'] ? ' — ' . $b['namabpr'] : '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="pu-foot"><span class="pu-err" data-msg="kodebpr"></span></div>
                        </div>
                    </div>
                </section>

                <section class="pu-card">
                    <div class="pu-card-head"><h2><i class="fas fa-user-tag"></i> Peran &amp; Izin</h2></div>
                    <div class="pu-card-body">
                        <div class="pu-field" data-f="groups">
                            <label>Peran <small class="text-muted">(boleh lebih dari satu)</small></label>
                            <div class="ud-roles">
                                <?php foreach ($groups as $g): ?>
                                    <label class="ud-role">
                                        <input type="checkbox" name="groups[]" value="<?= (int) $g['id'] ?>">
                                        <span><b><?= esc($g['description']) ?></b><small><?= esc($g['name']) ?></small></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="pu-foot"><span class="pu-err" data-msg="groups"></span></div>
                        </div>
                        <?= view('admin/_perms', ['permissions' => $permissions, 'groupPerms' => $groupPerms, 'userPerms' => [], 'formId' => 'fCreate']) ?>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="pu-card">
                    <div class="pu-card-head"><h2><i class="fas fa-key"></i> Password</h2></div>
                    <div class="pu-card-body">
                        <div class="pu-field" data-f="password">
                            <label for="u_pass">Password</label>
                            <div class="ud-pass">
                                <input id="u_pass" name="password" type="password" class="pu-input" autocomplete="new-password" placeholder="Minimal <?= (int) $minPass ?> karakter, huruf &amp; angka">
                                <button type="button" class="pu-btn pu-btn-light pu-btn-icon" id="uGen" title="Buat password acak"><i class="fas fa-dice"></i></button>
                                <button type="button" class="pu-btn pu-btn-light pu-btn-icon" id="uShow" title="Tampilkan"><i class="fas fa-eye"></i></button>
                            </div>
                            <div class="pu-foot"><span class="pu-err" data-msg="password"></span></div>
                        </div>
                        <div class="pu-field" data-f="password_confirm">
                            <label for="u_pass2">Ulangi password</label>
                            <input id="u_pass2" name="password_confirm" type="password" class="pu-input" autocomplete="new-password">
                            <div class="pu-foot"><span class="pu-err" data-msg="password_confirm"></span></div>
                        </div>
                        <p class="small text-muted mb-0"><i class="fas fa-info-circle"></i> Sampaikan password langsung ke user. User dapat menggantinya sendiri melalui menu profil.</p>
                    </div>
                </section>

                <section class="pu-card">
                    <div class="pu-card-body">
                        <button type="submit" class="pu-btn pu-btn-primary w-100"><i class="fas fa-user-plus"></i> Buat User</button>
                        <a href="<?= base_url('admin') ?>" class="pu-btn pu-btn-light w-100 mt-2">Batal</a>
                    </div>
                </section>
            </div>
        </div>
    </form>
    <input type="hidden" id="puCsrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
</div>

<style>
    .ud-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px; }
    .ud-role { display: flex; gap: 10px; align-items: flex-start; border: 1.5px solid var(--bd); border-radius: 10px; padding: 8px 10px; cursor: pointer; margin: 0; }
    .ud-role.on { border-color: #a5b4fc; background: #eef2ff; }
    .ud-role input { margin-top: 3px; }
    .ud-role b { display: block; font-size: .82rem; color: var(--txt); }
    .ud-role small { font-size: .7rem; color: var(--mut); }
    .ud-pass { display: flex; gap: 6px; }
</style>

<script>
    (function () {
        'use strict';
        var EP = <?= json_encode(site_url('admin/store')) ?>, csrf = document.getElementById('puCsrf'), form = document.getElementById('fCreate');
        function toast(msg, err) {
            var d = document.createElement('div'); if (err) d.className = 'e'; d.textContent = msg;
            document.getElementById('pu-toast').appendChild(d); setTimeout(function () { d.remove(); }, 6000);
        }
        function clearErr() { form.querySelectorAll('[data-msg]').forEach(function (n) { n.textContent = ''; }); form.querySelectorAll('.err').forEach(function (n) { n.classList.remove('err'); }); }
        function showErr(errors) {
            var first = null;
            Object.keys(errors || {}).forEach(function (k) {
                var w = form.querySelector('[data-f="' + k + '"]'); if (!w) return;
                w.classList.add('err'); w.querySelector('[data-msg]').textContent = errors[k]; first = first || w;
            });
            if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        form.addEventListener('change', function (e) { if (e.target.name === 'groups[]') e.target.closest('.ud-role').classList.toggle('on', e.target.checked); });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('button[type=submit]'), ori = btn.innerHTML, fd = new FormData(form);
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan…';
            clearErr();
            fd.set(csrf.name, csrf.value);
            fetch(EP, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid (' + r.status + ').' }; }); })
                .then(function (j) {
                    if (j.csrf) { csrf.name = j.csrf.name; csrf.value = j.csrf.hash; }
                    toast(j.message || 'Selesai.', !j.ok);
                    if (!j.ok) { showErr(j.errors); btn.disabled = false; btn.innerHTML = ori; return; }
                    setTimeout(function () { location.href = j.redirect; }, 1500);
                })
                .catch(function () { toast('Koneksi bermasalah.', true); btn.disabled = false; btn.innerHTML = ori; });
        });

        document.getElementById('uShow').addEventListener('click', function () {
            ['u_pass', 'u_pass2'].forEach(function (id) { var el = document.getElementById(id); el.type = el.type === 'password' ? 'text' : 'password'; });
        });
        document.getElementById('uGen').addEventListener('click', function () {
            var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789', a = new Uint32Array(12), p = '';
            (window.crypto || window.msCrypto).getRandomValues(a);
            for (var i = 0; i < a.length; i++) p += chars[a[i] % chars.length];
            p = p.slice(0, 10) + (a[0] % 10) + chars[a[1] % 24];   // pastikan ada angka & huruf
            ['u_pass', 'u_pass2'].forEach(function (id) { var el = document.getElementById(id); el.value = p; el.type = 'text'; });
        });
    })();
</script>
