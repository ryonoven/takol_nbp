<div class="container-fluid">
    <?php if (session()->getFlashdata('message')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            <strong><?= esc(session()->getFlashdata('message')); ?></strong>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('err')): ?>
        <div class="alert alert-danger" role="alert"><div><?= nl2br(esc(trim(strip_tags(str_replace(['</li>', '</p>'], "\n", (string) session()->getFlashdata('err')))))); ?></div></div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-white">Informasi BPR</h6>
        </div>
        <div class="card-body">
            <?php $pf = $profil ?? ['pct' => 0, 'missing' => [], 'kantor' => [], 'total' => 0]; $todo = array_merge($pf['missing'], $pf['kantor']); ?>
            <div class="pf <?= $todo ? '' : 'ok' ?>" id="pfBox" aria-live="polite">
                <div class="pf-top">
                    <span class="pf-lbl"><i class="fas <?= $todo ? 'fa-tasks' : 'fa-check-circle' ?>"></i> Kelengkapan Profil BPR</span>
                    <b class="pf-pct"><span id="pfPct"><?= $pf['pct'] ?></span>%</b>
                </div>
                <div class="pf-bar"><span id="pfBar" style="width:<?= $pf['pct'] ?>%"></span></div>
                <div class="pf-msg" id="pfMsg"><?= $todo ? 'Belum diisi: ' . esc(implode(', ', $todo)) : 'Profil lengkap.' ?></div>
                <small class="pf-note" id="pfNote" hidden>Perubahan belum disimpan — klik <b>Simpan Data</b>.</small>
            </div>
            <form action="<?= base_url('infobpr/simpaninfo'); ?>" method="post" enctype="multipart/form-data" id="ibForm">
                <?php if (!empty($infobpr)): ?>
                    <input type="hidden" name="id" value="<?= esc($infobpr['id']); ?>">
                <?php endif; ?>

                <div class="form-group mb-2 text-center">
                    <label for="logo" class="form-label">Logo BPR</label>
                    <input type="file" name="logo" class="dropify" data-height="150" data-show-remove="false"
                        data-default-file="<?= !empty($infobpr['logo']) ? base_url('/asset/img/' . $infobpr['logo']) : ''; ?>">
                    <small class="form-text text-muted">Pilih gambar untuk diunggah.</small>
                </div>

                <div class="mb-3 row">
                    <label for="kodebpr" class="col-sm-3 col-form-label">Kode BPR:</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="kodebpr" name="kodebpr" placeholder="Kode BPR"
                            style="height: 45px" value="<?= esc($infobpr['kodebpr'] ?? ''); ?>" readonly>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="namabpr" class="col-sm-3 col-form-label">Nama BPR:</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="namabpr" name="namabpr" placeholder="Nama BPR"
                            style="height: 45px" value="<?= esc($infobpr['namabpr'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="alamat" class="col-sm-3 col-form-label">Alamat BPR</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="alamat" name="alamat" placeholder="Alamat BPR"
                            style="height: 45px" value="<?= esc($infobpr['alamat'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="nomor" class="col-sm-3 col-form-label">Nomor Telepon</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="nomor" name="nomor" placeholder="Nomor Telepon BPR"
                            style="height: 45px" value="<?= esc($infobpr['nomor'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="sandibpr" class="col-sm-3 col-form-label">Sandi BPR</label>
                    <div class="col-sm-9">
                        <input type="text" class="form-control" id="sandibpr" name="sandibpr" placeholder="Sandi BPR"
                            style="height: 45px" value="<?= esc($infobpr['sandibpr'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="jenis" class="col-sm-3 col-form-label">Jenis Lembaga</label>
                    <div class="col-sm-9">
                        <select class="form-control" id="jenis" name="jenis" style="height: 45px;">
                            <option value="">-- Pilih Jenis Lembaga --</option>
                            <option value="BPR Konvensional" <?= (isset($infobpr['jenis']) && $infobpr['jenis'] == 'BPR Konvensional') ? 'selected' : ''; ?>>BPR Konvensional</option>
                            <option value="BPR Syariah" <?= (isset($infobpr['jenis']) && $infobpr['jenis'] == 'BPR Syariah') ? 'selected' : ''; ?>>BPR Syariah</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3 row" style="display:none;">
                    <label for="kodejenis" class="col-sm-3 col-form-label">Kode Jenis BPR</label>
                    <div class="col-sm-9">
                        <input type="hidden" class="form-control" id="kodejenis" name="kodejenis"
                            value="<?= esc($infobpr['kodejenis'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="kategori" class="col-sm-3 col-form-label">Kategori BPR</label>
                    <div class="col-sm-9">
                        <select class="form-control" id="kategori" name="kategori" style="height: 45px">
                            <option value="Bank Perekonomian Rakyat" <?= (isset($infobpr['kategori']) && $infobpr['kategori'] == 'Bank Perekonomian Rakyat') ? 'selected' : ''; ?>>
                                Bank Perekonomian Rakyat
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="email" class="col-sm-3 col-form-label">Email BPR</label>
                    <div class="col-sm-9">
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email BPR"
                            style="height: 45px" value="<?= esc($infobpr['email'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-5 row">
                    <label for="webbpr" class="col-sm-3 col-form-label">Website BPR</label>
                    <div class="col-sm-9">
                        <input type="url" class="form-control" id="webbpr" name="webbpr" placeholder="Website BPR"
                            style="height: 45px" value="<?= esc($infobpr['webbpr'] ?? ''); ?>">
                    </div>
                </div>

                <?php
                // Jaringan Kantor: input lama (gagal validasi) > data tersimpan
                $oldK = old('kantor', null, false);
                $kantorList = [];
                foreach (\App\Models\M_infobprkantor::JENIS as $j => [$lbl, $flag]) {
                    $kantorList[$j] = is_array($oldK) ? array_values((array) ($oldK[$j] ?? [])) : ($kantor[$j] ?? []);
                    $tanpaK[$j] = is_array($oldK) || old('id') !== null ? old($flag, null, false) === '1' : !empty($infobpr[$flag]);
                }
                $kRow = static fn(string $j, $i, array $r) => '<div class="kt-row" data-row>'
                    . '<span class="kt-no"></span>'
                    . '<input type="text" class="form-control kt-nama" name="kantor[' . $j . '][' . $i . '][nama]" value="' . esc($r['nama'] ?? '', 'attr') . '" maxlength="100" placeholder="Nama kantor (opsional)" aria-label="Nama kantor">'
                    . '<input type="text" class="form-control kt-alamat" name="kantor[' . $j . '][' . $i . '][alamat]" value="' . esc($r['alamat'] ?? '', 'attr') . '" maxlength="250" placeholder="Alamat *" aria-label="Alamat" required>'
                    . '<input type="tel" class="form-control kt-telp" name="kantor[' . $j . '][' . $i . '][telepon]" value="' . esc($r['telepon'] ?? '', 'attr') . '" maxlength="50" placeholder="Nomor telepon *" aria-label="Nomor telepon" required>'
                    . '<button type="button" class="kt-del" title="Hapus kantor" aria-label="Hapus kantor"><i class="fas fa-trash-alt"></i><span>Hapus</span></button>'
                    . '</div>';
                ?>
                <div class="kt" id="jaringan-kantor">
                    <h6 class="kt-title"><i class="fas fa-sitemap"></i> Jaringan Kantor</h6>
                    <p class="kt-lead">Isi daftar Kantor Cabang dan Kantor Kas beserta alamat dan nomor telepon. Bila tidak memiliki, centang <b>Tidak memiliki</b>.</p>
                    <div class="kt-grid">
                        <?php foreach (\App\Models\M_infobprkantor::JENIS as $j => [$lbl, $flag]): $rows = $kantorList[$j]; ?>
                            <section class="kt-box <?= $tanpaK[$j] ? 'none' : '' ?>" data-jenis="<?= $j ?>">
                                <div class="kt-box-head">
                                    <b><?= $lbl ?> <span class="kt-count"><?= count($rows) ?></span></b>
                                    <label class="kt-none"><input type="checkbox" name="<?= $flag ?>" value="1" <?= $tanpaK[$j] ? 'checked' : '' ?>> Tidak memiliki <?= strtolower($lbl) ?></label>
                                </div>
                                <div class="kt-body">
                                    <div class="kt-list"><?php foreach ($rows as $i => $r): ?><?= $kRow($j, $i, (array) $r) ?><?php endforeach; ?></div>
                                    <div class="kt-empty">Belum ada <?= strtolower($lbl) ?>.</div>
                                    <button type="button" class="kt-add"><i class="fas fa-plus"></i> Tambah <?= $lbl ?></button>
                                    <template class="kt-tpl"><?= $kRow($j, 0, []) ?></template>
                                </div>
                                <div class="kt-nonemsg"><i class="fas fa-check-circle"></i> BPR tidak memiliki <?= strtolower($lbl) ?>.</div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="d-flex justify-content-center">
                    <button class="btn btn-primary mr-2" type="submit" name="ubah">
                        <i class="fa-sm text-white-50"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const jenisLembagaSelect = document.getElementById('jenis');
    const kodeJenisInput = document.getElementById('kodejenis');

    jenisLembagaSelect.addEventListener('change', function () {
        if (this.value === 'BPR Konvensional') {
            kodeJenisInput.value = '010201';
        } else {
            kodeJenisInput.value = '';
        }
    });

    // Set initial value on page load
    if (jenisLembagaSelect.value === 'BPR Konvensional') {
        kodeJenisInput.value = '010201';
    }

    // Kelengkapan profil (aturan sama dengan M_infobpr::completeness, dipakai juga di Home) — diperbarui saat mengisi
    (function () {
        var form = document.getElementById('ibForm'); if (!form) return;
        var FIELDS = <?= json_encode(\App\Models\M_infobpr::PROFIL_FIELDS, JSON_UNESCAPED_UNICODE) ?>;
        var KANTOR = <?= json_encode(array_map(static fn($x) => $x[0], \App\Models\M_infobprkantor::JENIS), JSON_UNESCAPED_UNICODE) ?>;
        var HAS_LOGO = <?= !empty($infobpr['logo']) ? 'true' : 'false' ?>, start = null;
        function calc() {
            var miss = [];
            Object.keys(FIELDS).forEach(function (f) {
                var el = form.querySelector('[name="' + f + '"]'), ok;
                if (f === 'logo') ok = HAS_LOGO || (el && el.files && el.files.length > 0);
                else ok = el && String(el.value).trim() !== '';
                if (!ok) miss.push(FIELDS[f]);
            });
            Object.keys(KANTOR).forEach(function (j) {
                var box = form.querySelector('.kt-box[data-jenis="' + j + '"]'); if (!box) return;
                var none = box.querySelector('.kt-none input').checked;
                var any = [].some.call(box.querySelectorAll('.kt-list .kt-alamat'), function (el) { return el.value.trim() !== ''; });
                if (!none && !any) miss.push(KANTOR[j]);
            });
            var total = Object.keys(FIELDS).length + Object.keys(KANTOR).length, pct = Math.floor((total - miss.length) / total * 100);
            document.getElementById('pfPct').textContent = pct;
            document.getElementById('pfBar').style.width = pct + '%';
            document.getElementById('pfMsg').textContent = miss.length ? 'Belum diisi: ' + miss.join(', ') : 'Profil lengkap.';
            var box = document.getElementById('pfBox'); box.classList.toggle('ok', !miss.length);
            box.querySelector('.pf-lbl i').className = 'fas ' + (miss.length ? 'fa-tasks' : 'fa-check-circle');
            var sig = pct + '|' + miss.join(',');
            if (start === null) start = sig;
            document.getElementById('pfNote').hidden = sig === start;
        }
        var t; function soon() { clearTimeout(t); t = setTimeout(calc, 120); }
        form.addEventListener('input', soon); form.addEventListener('change', soon); form.addEventListener('click', soon);
        calc();
    })();

    // Jaringan Kantor: tambah/hapus baris, "Tidak memiliki" menonaktifkan isian (tidak terkirim)
    (function () {
        var MAX = <?= \App\Models\M_infobprkantor::MAX_ROWS ?>;
        document.querySelectorAll('.kt-box').forEach(function (box) {
            var j = box.dataset.jenis, list = box.querySelector('.kt-list'), add = box.querySelector('.kt-add'), chk = box.querySelector('.kt-none input');
            function sync() {
                var rows = list.querySelectorAll('[data-row]');
                rows.forEach(function (row, i) {
                    row.querySelector('.kt-no').textContent = i + 1;
                    row.querySelectorAll('input').forEach(function (el) { el.name = el.name.replace(/^kantor\[\w+\]\[\d+\]/, 'kantor[' + j + '][' + i + ']'); el.disabled = chk.checked; });
                });
                box.querySelector('.kt-count').textContent = rows.length;
                box.classList.toggle('empty', !rows.length);
                box.classList.toggle('none', chk.checked);
                add.disabled = rows.length >= MAX;
            }
            add.addEventListener('click', function () {
                list.insertAdjacentHTML('beforeend', box.querySelector('.kt-tpl').innerHTML);
                sync(); list.lastElementChild.querySelector('.kt-alamat').focus();
            });
            list.addEventListener('click', function (e) {
                var b = e.target.closest('.kt-del'); if (!b) return;
                var row = b.closest('[data-row]'), filled = [].some.call(row.querySelectorAll('input'), function (el) { return el.value.trim() !== ''; });
                if (filled && !confirm('Hapus kantor ini?')) return;
                row.remove(); sync();
            });
            chk.addEventListener('change', function () {
                if (chk.checked && list.querySelector('[data-row]') && !confirm('Tandai tidak memiliki? Daftar kantor yang sudah diisi akan dihapus saat disimpan.')) { chk.checked = false; return; }
                sync();
            });
            sync();
        });
    })();

</script>

<style>
    body {
        background-color: #f0f2f5;
        /* Light grey background for the whole page */
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .container-fluid {
        padding-top: 30px;
        padding-bottom: 30px;
    }

    .h3.mb-4.text-gray-800 {
        color: #34495e;
        /* Darker, professional blue-grey for main heading */
        font-weight: 700;
        margin-bottom: 35px !important;
        text-align: center;
        position: relative;
        padding-bottom: 10px;
    }

    .h3.mb-4.text-gray-800::after {
        content: '';
        position: absolute;
        left: 50%;
        bottom: 0;
        transform: translateX(-50%);
        width: 100px;
        height: 4px;
        background-color: #007bff;
        /* Primary blue underline */
        border-radius: 2px;
    }

    .alert {
        border-radius: 8px;
        font-size: 1rem;
        display: flex;
        align-items: center;
        margin-bottom: 25px;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .alert .close {
        color: inherit;
        /* Inherit color from alert for better contrast */
        opacity: 0.6;
        font-size: 1.5rem;
    }

    .alert .close:hover {
        opacity: 1;
    }

    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }

    .card.shadow.mb-4 {
        border-radius: 12px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15) !important;
        /* Stronger, more prominent shadow */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card.shadow.mb-4:hover {
        transform: translateY(-5px);
        /* Slight lift on hover */
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.2) !important;
    }

    .card-header.py-3 {
        background-color: #141863;
        /* Primary blue header */
        border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
        padding: 18px 25px;
    }

    .card-header .h6 {
        color: #ffffff;
        /* White text for header */
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
    }

    .card-header .h6 i {
        margin-right: 10px;
        font-size: 1.2rem;
    }

    .card-body {
        padding: 30px;
    }

    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
    }

    .form-control,
    .form-control-file {
        border-radius: 6px;
        border: 1px solid #ced4da;
        padding: 10px 15px;
        transition: all 0.3s ease;
    }

    .form-control:focus,
    .form-control-file:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }

    /* Styling for Dropify */
    .dropify-wrapper {
        border: 2px dashed #6c757d;
        /* Blue dashed border */
        border-radius: 10px;
        background-color: #f8f9fa;
        /* Light background for drop area */
        padding: 20px;
        height: 180px;
        /* Adjust height as needed */
        transition: all 0.3s ease;
    }

    .dropify-wrapper:hover {
        border-color: #6c757d;
        /* Darker blue on hover */
        background-color: #e2f2ff;
        /* Lighter blue background on hover */
    }

    .dropify-message p {
        font-size: 1.1rem;
        color: #6c757d;
    }

    .dropify-preview .dropify-render img {
        max-height: 100%;
        max-width: 100%;
        object-fit: contain;
        /* Ensures the image fits without cropping */
        border-radius: 8px;
    }

    .dropify-clear,
    .dropify-infos {
        background-color: #dc3545;
        /* Red for clear button */
        color: white;
        border-radius: 5px;
    }

    .dropify-infos .dropify-infos-inner p.dropify-filename {
        color: #495057;
        /* Darker text for filename */
    }


    .col-form-label {
        font-weight: 600;
        color: #343a40;
    }

    .btn-primary {
        background-color: #141863;
        border-color: #141863;
        border-radius: 25px;
        /* Pill-shaped button */
        padding: 12px 30px;
        font-size: 1.1rem;
        font-weight: 600;
        transition: background-color 0.3s ease, border-color 0.3s ease, transform 0.3s ease;
    }

    .btn-primary:hover {
        background-color: #ffffff;
        border-color: #0056b3;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
        color: #141863;
    }

    small.form-text.text-muted {
        font-size: 0.85rem;
        margin-top: 5px;
    }

    /* Kelengkapan profil */
    .pf { border: 1.5px solid #fde68a; background: #fffbeb; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; }
    .pf.ok { border-color: #bbf7d0; background: #f0fdf4; }
    .pf-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .pf-lbl { font-weight: 700; color: #92400e; font-size: .92rem; }
    .pf.ok .pf-lbl { color: #166534; }
    .pf-lbl i { margin-right: 6px; }
    .pf-pct { font-size: 1.25rem; color: #141863; font-variant-numeric: tabular-nums; }
    .pf-bar { height: 8px; border-radius: 999px; background: rgba(20, 24, 99, .1); overflow: hidden; margin: 8px 0; }
    .pf-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #6366f1, #141863); transition: width .3s ease; }
    .pf.ok .pf-bar span { background: linear-gradient(90deg, #22c55e, #15803d); }
    .pf-msg { font-size: .84rem; color: #78350f; }
    .pf.ok .pf-msg { color: #166534; }
    .pf-note { display: block; margin-top: 4px; color: #b45309; font-size: .78rem; }
    .pf-note[hidden] { display: none; }

    /* Jaringan Kantor */
    .kt { border-top: 1px solid #e3e6f0; margin: -16px 0 32px; padding-top: 24px; }
    .kt-title { font-weight: 700; color: #141863; font-size: 1rem; margin: 0 0 4px; }
    .kt-title i { margin-right: 6px; }
    .kt-lead { font-size: .85rem; color: #6c757d; margin: 0 0 14px; }
    .kt-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
    .kt-box { border: 1.5px solid #e3e6f0; border-radius: 12px; background: #fff; overflow: hidden; }
    .kt-box-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 16px; background: #f8f9fc; border-bottom: 1px solid #e3e6f0; }
    .kt-box-head b { color: #343a40; font-size: .95rem; }
    .kt-count { display: inline-block; min-width: 24px; padding: 1px 8px; margin-left: 4px; border-radius: 999px; background: #e8eaf6; color: #141863; font-size: .78rem; text-align: center; }
    .kt-none { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: .84rem; color: #495057; cursor: pointer; }
    .kt-none input { width: 16px; height: 16px; accent-color: #141863; }
    .kt-body { padding: 12px 16px 16px; }
    .kt-row { display: grid; grid-template-columns: 26px minmax(0, 1.1fr) minmax(0, 2fr) minmax(0, 1fr) 40px; gap: 8px; align-items: center; padding: 6px 0; border-bottom: 1px dashed #e3e6f0; }
    .kt-row .form-control { height: 40px; padding: 6px 12px; font-size: .9rem; }
    .kt-no { display: inline-grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; background: #e8eaf6; color: #141863; font-size: .75rem; font-weight: 700; }
    .kt-del { width: 40px; height: 40px; border: 1.5px solid #fca5a5; border-radius: 9px; background: #fff; color: #dc3545; cursor: pointer; transition: background .15s, border-color .15s; }
    .kt-del:hover { background: #fef2f2; border-color: #dc3545; }
    .kt-del span { display: none; }
    .kt-add { margin-top: 12px; border: 1.5px dashed #9fa8da; border-radius: 9px; background: #f5f6fd; color: #141863; font-weight: 600; font-size: .88rem; padding: 8px 16px; cursor: pointer; }
    .kt-add:hover:not(:disabled) { background: #e8eaf6; border-style: solid; }
    .kt-add:disabled { opacity: .5; cursor: not-allowed; }
    .kt-empty, .kt-nonemsg { display: none; font-size: .86rem; color: #6c757d; font-style: italic; padding: 6px 0; }
    .kt-box.empty .kt-empty { display: block; }
    .kt-nonemsg { padding: 14px 16px; color: #15803d; font-style: normal; font-weight: 600; }
    .kt-box.none .kt-body { display: none; }
    .kt-box.none .kt-nonemsg { display: block; }
    @media (max-width: 767px) {
        .card-body { padding: 18px; }
        .kt-row { grid-template-columns: 26px minmax(0, 1fr); gap: 6px 8px; padding: 10px 0; }
        .kt-no { grid-row: 1 / 5; align-self: start; }
        .kt-row .form-control { grid-column: 2; }
        .kt-del { grid-column: 2; width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: .84rem; font-weight: 600; }
        .kt-del span { display: inline; }
    }
</style>