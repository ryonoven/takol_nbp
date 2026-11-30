<?php
/**
 * Blok izin (permission) — dipakai halaman Tambah User & Kelola User.
 * Variabel: $permissions, $groupPerms (group_id => perm_id[]), $userPerms (izin langsung, perm_id[]), $formId
 * Izin dari peran terpilih otomatis tercentang & terkunci; izin lain dapat diberikan langsung ke user.
 */
$userPerms = $userPerms ?? [];
?>
<div class="pu-field" data-f="permissions">
    <label>Izin <small class="text-muted">(otomatis dari peran; centang untuk memberi izin tambahan)</small></label>
    <div class="ud-perms" id="udPerms" data-form="<?= esc($formId) ?>">
        <?php foreach ($permissions as $p): $on = in_array((int) $p['id'], $userPerms, true); ?>
            <label class="ud-perm" data-perm="<?= (int) $p['id'] ?>">
                <input type="checkbox" name="permissions[]" value="<?= (int) $p['id'] ?>" <?= $on ? 'checked' : '' ?>>
                <span><b><?= esc($p['description'] ?: $p['name']) ?></b><small><?= esc($p['name']) ?></small></span>
                <em class="ud-perm-src" hidden>dari peran</em>
            </label>
        <?php endforeach; ?>
        <?php if (!$permissions): ?><p class="small text-muted mb-0">Belum ada izin yang terdaftar.</p><?php endif; ?>
    </div>
    <div class="pu-foot"><span class="pu-err" data-msg="permissions"></span></div>
</div>
<style>
    .ud-perms { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; }
    .ud-perm { position: relative; display: flex; gap: 10px; align-items: flex-start; border: 1.5px solid var(--bd); border-radius: 10px; padding: 8px 10px; cursor: pointer; margin: 0; }
    .ud-perm input { margin-top: 3px; }
    .ud-perm b { display: block; font-size: .82rem; color: var(--txt); }
    .ud-perm small { font-size: .7rem; color: var(--mut); }
    .ud-perm.on { border-color: #a5b4fc; background: #eef2ff; }
    .ud-perm.role { border-color: #6ee7b7; background: #ecfdf5; cursor: default; }
    .ud-perm-src { position: absolute; top: 6px; right: 8px; font-style: normal; font-size: .62rem; font-weight: 800; color: #047857; background: #d1fae5; border-radius: 6px; padding: 1px 6px; }
    .ud-perm-src[hidden] { display: none; }
</style>
<script>
    (function () {
        'use strict';
        var MAP = <?= json_encode((object) $groupPerms) ?>, box = document.getElementById('udPerms'), form = document.getElementById(box.dataset.form);
        if (!form) return;
        var names = {};
        form.querySelectorAll('input[name="groups[]"]').forEach(function (g) { names[g.value] = (g.closest('label').querySelector('b') || {}).textContent || g.value; });
        function sync() {
            var src = {};
            form.querySelectorAll('input[name="groups[]"]:checked').forEach(function (g) {
                (MAP[g.value] || []).forEach(function (p) { (src[p] = src[p] || []).push(names[g.value]); });
            });
            box.querySelectorAll('.ud-perm').forEach(function (l) {
                var cb = l.querySelector('input'), from = src[l.dataset.perm], tag = l.querySelector('.ud-perm-src');
                if (from) {
                    if (!cb.disabled) { cb.dataset.own = cb.checked ? '1' : ''; }
                    cb.checked = true; cb.disabled = true;
                    tag.hidden = false; tag.textContent = 'dari peran'; l.title = 'Diberikan oleh peran: ' + from.join(', ');
                } else {
                    if (cb.disabled) { cb.checked = cb.dataset.own === '1'; }
                    cb.disabled = false; tag.hidden = true; l.title = '';
                }
                l.classList.toggle('role', !!from);
                l.classList.toggle('on', !from && cb.checked);
            });
        }
        form.addEventListener('change', function (e) {
            if (e.target.name === 'groups[]' || e.target.name === 'permissions[]') sync();
        });
        sync();
    })();
</script>
