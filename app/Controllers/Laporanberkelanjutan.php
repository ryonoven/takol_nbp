<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_infobpr;
use App\Models\M_laporanberkelanjutan as M;

/**
 * Laporan Berkelanjutan (bukan RAKB / Realisasi RAKB).
 *
 *  - index   : formulir 1. Strategi Berkelanjutan, 2. Ikhtisar Kinerja Keberlanjutan, 3. Profil Perusahaan
 *              Belum diisi -> diprefill dari laporan tahun sebelumnya (nilai tabel digeser 1 tahun), belum tersimpan.
 *  - sumber  : GET JSON — angka dari Posisi Keuangan, Laba Rugi, Komposisi SDM (3 tahun) & Jaringan Kantor
 *              untuk mengisi sel kosong (per kelompok: kinerja, skala, karyawan)
 *  - save    : simpan; perubahan me-reset persetujuan
 *  - approve : persetujuan Direktur Utama (TahunanSingleController)
 * Isi/ubah: PE & Admin. Setujui: Direktur Utama & Admin.
 */
class Laporanberkelanjutan extends TahunanSingleController
{
    protected const MODEL = M::class;

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        $row = $d['row'];
        $prefill = null;
        if (!$row && $d['periode'] && $d['canEdit']) {
            $prev = $this->model->findPrevYear($d['periode']['kodebpr'], (int) $d['periode']['tahun']);
            if ($prev) {
                $prefill = (int) $d['periode']['tahun'] - 1;
                // Teks, pemegang saham & produk disalin apa adanya; tabel tahunan digeser 1 tahun
                $row = array_intersect_key($prev, M::TEXTS + M::TREES + M::LINES + M::LISTS + ['saham' => 1, 'kb_tabel' => 1]);
                foreach (array_keys(M::TABLES) as $t) {
                    $row[$t] = json_encode(array_map(static fn($r) => ['k' => $r['k'], 's' => $r['s'], 'v' => ['', $r['v'][0], $r['v'][1]]], M::rows($prev, $t)));
                }
            }
        }
        $tables = [];
        foreach (array_keys(M::TABLES) as $t) {
            $tables[$t] = M::rows($row, $t);
        }
        $texts = [];
        foreach (array_keys(M::TEXTS) as $f) {
            $texts[$f] = (string) ($row[$f] ?? '');
        }
        $texts['tk_pengantar'] = M::tataKelola($row, $d['namabpr'])['tk_pengantar'];
        $lampPath = M::lampiranPath($d['row']);
        $lampiran = $lampPath ? ['size' => filesize($lampPath), 'at' => date('d/m/Y H:i', filemtime($lampPath))] : null;
        // PDF terlampir: formulir tidak diisi (tampil mode baca); unggah/hapus PDF tetap oleh PE & Admin
        $d['canUpload'] = $d['canEdit'];
        $d['canEdit'] = $d['canEdit'] && !$lampiran;
        return $this->render('Laporantahunan/laporanberkelanjutan', $d + [
            'judul' => 'Laporan Berkelanjutan',
            'lampiran' => $lampiran,
            'missing' => $lampiran || !$d['row'] ? [] : M::missing($d['row']),
            'cover' => $d['periode'] && !$lampiran ? Covertahunan::cardData($d['periode']['kodebpr'], (int) $d['periode']['id'], $d['canUpload'], 'lb') : null,
            'texts' => $texts,
            'kantor' => $d['periode'] ? (new \App\Models\M_infobprkantor())->byBpr($d['periode']['kodebpr']) : [],
            'tables' => $tables,
            'saham' => M::saham($row),
            'produk' => M::produk($row),
            'target' => M::tree($row, 'target'),
            'tk' => M::tataKelola($row, $d['namabpr']),
            'kb' => M::kbTabel($row),
            'ksKinerja' => M::tree($row, 'ks_kinerja'),
            'ttd' => M::ttd($row),
            'prefill' => $prefill,
            'bpr' => $d['periode'] ? ((new M_infobpr())->getBprByKode($d['periode']['kodebpr']) ?? []) : [],
        ]);
    }

    /**
     * Angka sumber per tahun [tahun, tahun-1, tahun-2] per kelompok:
     *  kinerja  : rupiah penuh (type rp, dibagi sesuai satuan baris) / jumlah (type n)
     *  skala    : ribuan rupiah (apa adanya) | karyawan : orang
     */
    public function sumber()
    {
        if (!$this->auth->check()) {
            return $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir. Silakan login kembali.']);
        }
        if (!$this->canEdit()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk mengisi halaman ini.']);
        }
        $p = $this->periode();
        if (!$p) {
            return $this->json(422, ['ok' => false, 'message' => 'Periode tahunan aktif tidak ditemukan.']);
        }
        $th = (int) $p['tahun'];
        $years = [$th, $th - 1, $th - 2];
        $pk = $this->byYear('posisikeuangan', 'c1000000000, p1000000000, c1104010100, p1104010100, c2000000000, p2000000000, c2102010100, p2102010100, c2102020100, p2102020100', $p['kodebpr'], $years);
        $lr = $this->byYear('labarugi', 'c4100000000, p4100000000, c3104040400, p3104040400', $p['kodebpr'], $years);
        $sd = $this->byYear('komposisisdm', implode(', ', \App\Models\M_komposisisdm::countFields()), $p['kodebpr'], $years);

        // Rasio keuangan (%) per tahun dari Kualitas Aset Produktif (hanya tahun berjalan per laporan)
        $ka = $this->byYear('kualitasaset', 'r0101, r0204, r0401, r0402, r0501, r0502', $p['kodebpr'], $years);
        $ratio = static fn(string $code) => array_map(static fn($y) => isset($ka[$y]) && $ka[$y]['r' . $code] !== null && $ka[$y]['r' . $code] !== '' ? (string) (float) $ka[$y]['r' . $code] : null, $years);

        // Nilai tahun y (ribuan rupiah): kolom c laporan tahun y, atau kolom p (tahun lalu) laporan tahun y+1
        $fin = static function (array $set, array $codes) use ($years): array {
            return array_map(static function ($y) use ($set, $codes) {
                $sum = null;
                foreach ($codes as $code) {
                    $v = $set[$y]['c' . $code] ?? null;
                    if ($v === null || $v === '') {
                        $v = $set[$y + 1]['p' . $code] ?? null;
                    }
                    if ($v !== null && $v !== '') {
                        $sum = ($sum ?? 0) + (float) $v;
                    }
                }
                return $sum === null ? null : number_format($sum, 0, '.', '');
            }, $years);
        };
        // Ribuan rupiah -> rupiah penuh
        $full = static fn(array $v) => array_map(static fn($x) => $x === null || $x === '0' ? $x : $x . '000', $v);
        $sdm = static function (array $cols) use ($sd, $years): array {
            return array_map(static function ($y) use ($sd, $cols) {
                $r = $sd[$y] ?? null;
                if (!$r || !array_filter($cols, static fn($c) => $r[$c] !== null && $r[$c] !== '')) {
                    return null;
                }
                return (string) array_sum(array_map(static fn($c) => (int) $r[$c], $cols));
            }, $years);
        };
        $allSdm = \App\Models\M_komposisisdm::GROUPS['fungsi'][2];

        $groups = [
            'kinerja' => [
                'pendapatan operasional' => ['rp', $full($fin($lr, ['4100000000']))],
                'total kredit' => ['rp', $full($fin($pk, ['1104010100']))],
                'total aset' => ['rp', $full($fin($pk, ['1000000000']))],
                'laba' => ['rp', $full($fin($lr, ['3104040400']))],
                'total karyawan' => ['n', $sdm(array_keys($allSdm))],
                'tenaga pemasaran' => ['n', $sdm(['f_pemasaran'])],
            ],
            'skala' => [
                'aset' => ['n', $fin($pk, ['1000000000'])],
                'kewajiban' => ['n', $fin($pk, ['2000000000'])],
                'dana pihak ketiga' => ['n', $fin($pk, ['2102010100', '2102020100'])],
            ],
            'karyawan' => [
                'pria' => ['n', $sdm(['g_laki'])],
                'laki' => ['n', $sdm(['g_laki'])],
                'wanita' => ['n', $sdm(['g_perempuan'])],
                'perempuan' => ['n', $sdm(['g_perempuan'])],
                'pasca' => ['n', $sdm(['p_s2', 'p_s3'])],
                's-1' => ['n', $sdm(['p_s1'])],
                'd3' => ['n', $sdm(['p_d3'])],
                'sma' => ['n', $sdm(['p_sma'])],
                'pkwtt' => ['n', $sdm(['s_tetap'])],
                'pkwt' => ['n', $sdm(['s_tidaktetap'])],
            ],
            // 6.B Kinerja Ekonomi (ribuan rupiah apa adanya; rasio dalam %)
            'keuangan6' => [
                'total aset' => ['n', $fin($pk, ['1000000000'])],
                'kredit' => ['n', $fin($pk, ['1104010100'])],
                'dana pihak ketiga' => ['n', $fin($pk, ['2102010100', '2102020100'])],
                'pendapatan operasional' => ['n', $fin($lr, ['4100000000'])],
                'biaya operasional' => ['n', $fin($lr, ['5100000000'])],
                'beban operasional' => ['n', $fin($lr, ['5100000000'])],
                'laba operasional' => ['n', $fin($lr, ['3104040100'])],
                'laba bersih' => ['n', $fin($lr, ['3104040400'])],
            ],
            'rasio' => [
                'kpmm' => ['pct', $ratio('0101')],
                'npl' => ['pct', $ratio('0204')],
                'roa' => ['pct', $ratio('0401')],
                'bopo' => ['pct', $ratio('0402')],
                'ldr' => ['pct', $ratio('0501')],
                'cash ratio' => ['pct', $ratio('0502')],
                'cr' => ['pct', $ratio('0502')],
            ],
        ];
        $items = [];
        foreach ($groups as $g => $list) {
            foreach ($list as $k => [$type, $v]) {
                if (array_filter($v, static fn($x) => $x !== null)) {
                    $items[$g][$k] = ['type' => $type, 'v' => $v];
                }
            }
        }

        // Pemegang saham periode ini (formulir Kepemilikan A.02.00, nominal rupiah penuh -> ribuan rupiah)
        $sh = db_connect()->table('kepemilikan')->select('nama, nominal')
            ->where(['kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id']])
            ->orderBy('nominal', 'DESC')->orderBy('urutan')->get(M::MAX_SAHAM)->getResultArray();
        if ($sh) {
            $items['saham'] = array_map(static fn($r) => ['n' => (string) $r['nama'], 'v' => $r['nominal'] === null ? '' : number_format(round((float) $r['nominal'] / 1000), 0, '.', '')], $sh);
        }

        // Pengurus periode ini (Data Direksi dan Dewan Komisaris) untuk lembar penandatanganan
        $pg = db_connect()->table('datapengurus')->select('nama, jabatan')
            ->where(['kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id']])->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        if ($pg) {
            $items['pengurus'] = array_map(static fn($r) => ['nama' => trim((string) $r['nama']), 'jabatan' => trim((string) $r['jabatan'])], $pg);
        }

        return $this->json(200, ['ok' => true, 'items' => $items]);
    }

    /** [tahun => baris] dari tabel laporan tahunan milik BPR untuk tahun-tahun tertentu (1 query). */
    private function byYear(string $table, string $cols, string $kodebpr, array $years): array
    {
        $years[] = max($years) + 1;
        $out = [];
        $rows = db_connect()->table($table . ' t')->select($cols . ', p.tahun')
            ->join('periode_tahunan p', 'p.id = t.periode_id')
            ->where('t.kodebpr', $kodebpr)->whereIn('p.tahun', $years)
            ->orderBy('t.id', 'DESC')->get()->getResultArray();
        foreach ($rows as $r) {
            $out[(int) $r['tahun']] ??= $r;
        }
        return $out;
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        if ($this->model->lampiranFor($p['kodebpr'], (int) $p['id'])) {
            return $this->json(409, ['ok' => false, 'message' => 'Laporan Berkelanjutan sudah berupa PDF terlampir. Hapus PDF terlebih dahulu untuk mengisi formulir.']);
        }
        // bagian = 1..4 (Simpan per bagian) atau kosong/'all' (semua bagian)
        $bagian = (string) $this->request->getPost('bagian');
        $want = array_flip(isset(M::BAGIAN[(int) $bagian]) ? M::BAGIAN[(int) $bagian] : array_merge(...array_values(M::BAGIAN)));
        $errors = [];
        $data = [];
        $anything = false;

        foreach (M::TEXTS as $f => [, $max]) {
            if (!isset($want[$f])) {
                continue;
            }
            $v = trim(str_replace("\r\n", "\n", (string) $this->request->getPost($f)));
            if (mb_strlen($v) > $max) {
                $errors[$f] = 'Maksimal ' . number_format($max, 0, ',', '.') . ' karakter.';
            }
            $data[$f] = $v === '' ? null : $v;
            $anything = $anything || $v !== '';
        }

        foreach (array_keys(M::TABLES) as $t) {
            if (!isset($want[$t])) {
                continue;
            }
            $in = $this->request->getPost($t);
            $in = is_array($in) ? array_values($in) : [];
            if (count($in) > M::MAX_ROWS) {
                $errors[$t] = 'Maksimal ' . M::MAX_ROWS . ' baris.';
                continue;
            }
            $withSatuan = M::opts($t)['satuan'];
            $rows = [];
            foreach ($in as $i => $r) {
                $r = is_array($r) ? $r : [];
                $k = trim(preg_replace('/\s+/u', ' ', (string) ($r['k'] ?? '')));
                $s = $withSatuan ? trim(preg_replace('/\s+/u', ' ', (string) ($r['s'] ?? ''))) : '';
                $v = [];
                foreach ([0, 1, 2] as $c) {
                    $n = self::angka((string) ($r['v'][$c] ?? ''));
                    if ($n === null) {
                        $errors[$t . '.' . $i . '.' . $c] = 'Angka tidak valid.';
                        $n = '';
                    }
                    $v[] = $n;
                }
                if ($k === '' && $s === '' && implode('', $v) === '') {
                    continue; // baris kosong dibuang
                }
                if ($k === '') {
                    $errors[$t . '.' . $i . '.k'] = 'Keterangan wajib diisi.';
                } elseif (mb_strlen($k) > M::MAX_KET) {
                    $errors[$t . '.' . $i . '.k'] = 'Maksimal ' . M::MAX_KET . ' karakter.';
                }
                if (mb_strlen($s) > M::MAX_SATUAN) {
                    $errors[$t . '.' . $i . '.s'] = 'Maksimal ' . M::MAX_SATUAN . ' karakter.';
                }
                $anything = $anything || implode('', $v) !== '';
                $rows[] = ['k' => $k, 's' => $s, 'v' => $v];
            }
            $data[$t] = json_encode($rows, JSON_UNESCAPED_UNICODE);
        }

        // 3.C.3 Persentase Kepemilikan Saham: saham[i][n|v]
        if (isset($want['saham'])) {
            $in = $this->request->getPost('saham');
            $in = is_array($in) ? array_values($in) : [];
            $saham = [];
            if (count($in) > M::MAX_SAHAM) {
                $errors['saham'] = 'Maksimal ' . M::MAX_SAHAM . ' pemegang saham.';
            } else {
                foreach ($in as $i => $r) {
                    $r = is_array($r) ? $r : [];
                    $n = trim(preg_replace('/\s+/u', ' ', (string) ($r['n'] ?? '')));
                    $v = self::angka((string) ($r['v'] ?? ''));
                    if ($v === null || ($v !== '' && str_starts_with($v, '-'))) {
                        $errors['saham.' . $i . '.v'] = 'Angka tidak valid.';
                        $v = '';
                    }
                    if ($n === '' && $v === '') {
                        continue;
                    }
                    if ($n === '') {
                        $errors['saham.' . $i . '.n'] = 'Nama pemegang saham wajib diisi.';
                    } elseif (mb_strlen($n) > M::MAX_SAHAM_NAMA) {
                        $errors['saham.' . $i . '.n'] = 'Maksimal ' . M::MAX_SAHAM_NAMA . ' karakter.';
                    }
                    $anything = $anything || $v !== '';
                    $saham[] = ['n' => $n, 'v' => $v];
                }
            }
            $data['saham'] = json_encode($saham, JSON_UNESCAPED_UNICODE);
        }

        // 6.A Kegiatan Membangun Budaya Keberlanjutan: tabel per bidang (JSON dari editor)
        if (isset($want['kb_tabel'])) {
            $raw = (string) $this->request->getPost('kb_tabel');
            $kb = strlen($raw) <= 500000 ? json_decode($raw, true) : null;
            if (!is_array($kb)) {
                $errors['kb_tabel'] = 'Data tabel kegiatan tidak valid. Muat ulang halaman lalu coba lagi.';
                $kb = [];
            }
            $kerr = [];
            $kb = M::cleanKb($kb, $kerr);
            if ($kerr) {
                $errors['kb_tabel'] = implode(' ', array_slice(array_unique($kerr), 0, 3));
            }
            $anything = $anything || (bool) array_filter($kb, static fn($g) => $g['r']);
            $data['kb_tabel'] = json_encode($kb, JSON_UNESCAPED_UNICODE);
        }

        // Tanggal (Y-m-d)
        foreach (M::DATES as $f => $label) {
            if (!isset($want[$f])) {
                continue;
            }
            $v = trim((string) $this->request->getPost($f));
            $dt = $v !== '' ? \DateTime::createFromFormat('!Y-m-d', $v) : null;
            if ($v !== '' && (!$dt || $dt->format('Y-m-d') !== $v || (int) $dt->format('Y') < 2000 || (int) $dt->format('Y') > 2100)) {
                $errors[$f] = ucfirst($label) . ' tidak valid.';
            }
            $data[$f] = $v === '' ? null : $v;
            $anything = $anything || $v !== '';
        }

        // 5. Tata Kelola Keberlanjutan: ketua (satu baris) + daftar anggota/tugas (tk_anggota[], tk_tugas[])
        foreach (M::LINES as $f => [$label, $max]) {
            if (!isset($want[$f])) {
                continue;
            }
            $v = trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($f)));
            if (mb_strlen($v) > $max) {
                $errors[$f] = 'Maksimal ' . $max . ' karakter.';
            }
            $data[$f] = $v === '' ? null : $v;
            $anything = $anything || $v !== '';
        }
        foreach (M::LISTS as $f => [$label, $maxItems, $maxLen, $style]) {
            if (!isset($want[$f])) {
                continue;
            }
            $in = $this->request->getPost($f);
            $items = array_values(array_filter(array_map(static fn($x) => is_scalar($x) ? trim(preg_replace('/\s+/u', ' ', (string) $x)) : '', is_array($in) ? $in : []), static fn($x) => $x !== ''));
            if (count($items) > $maxItems) {
                $errors[$f] = $label . ' maksimal ' . $maxItems . ' butir.';
            }
            foreach ($items as $i => $x) {
                if (mb_strlen($x) > $maxLen) {
                    $errors[$f] = $label . ' ' . M::listNo($style, $i) . ' maksimal ' . $maxLen . ' karakter.';
                    break;
                }
            }
            $data[$f] = json_encode($items, JSON_UNESCAPED_UNICODE);
            $anything = $anything || (bool) $items;
        }

        // Pohon (3.D Produk dan Layanan, 4.C Strategi Pencapaian Target): JSON dari editor
        foreach (M::TREES as $col => [$what, $depth]) {
            if (!isset($want[$col])) {
                continue;
            }
            $raw = (string) $this->request->getPost($col);
            $tree = strlen($raw) <= 500000 ? json_decode($raw, true) : null;
            if (!is_array($tree)) {
                $errors[$col] = 'Data ' . $what . ' tidak valid. Muat ulang halaman lalu coba lagi.';
                $tree = [];
            }
            $perr = [];
            $cnt = 0;
            $tree = M::cleanTree($tree, 1, $cnt, $perr, $depth, $what);
            if ($perr) {
                $errors[$col] = implode(' ', array_slice(array_unique($perr), 0, 3));
            }
            $anything = $anything || ($cnt > 0 && $tree !== M::TREES[$col][2]);
            $data[$col] = json_encode($tree, JSON_UNESCAPED_UNICODE);
        }

        if ($errors) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian yang ditandai.', 'errors' => $errors]);
        }
        if (!$anything && !$this->model->findFor((int) $p['id'], $p['kodebpr'])) {
            return $this->json(422, ['ok' => false, 'message' => 'Belum ada isian pada bagian ini.']);
        }
        return $this->persist($p, $data, isset(M::BAGIAN[(int) $bagian]) ? 'Bagian ' . (int) $bagian . ' tersimpan.' : 'Data tersimpan.');
    }

    // ------------------------------------------------------------------ lampiran PDF

    /** Unggah PDF Laporan Berkelanjutan (menggantikan formulir; digabung ke Dokumen Pendukung). Persetujuan di-reset. */
    public function uploadpdf()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $file = $this->request->getFile('pdf');
        $maxKb = M::PDF_MAX_KB;
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->json(422, ['ok' => false, 'message' => 'Pilih file PDF terlebih dahulu.']);
        }
        if (!$file->isValid() || $file->hasMoved()) {
            return $this->json(422, ['ok' => false, 'message' => 'Upload gagal: ' . $file->getErrorString()]);
        }
        if (strtolower($file->getClientExtension()) !== 'pdf' || $file->getMimeType() !== 'application/pdf'
            || file_get_contents($file->getTempName(), false, null, 0, 5) !== '%PDF-') {
            return $this->json(422, ['ok' => false, 'message' => 'File harus berformat PDF yang valid.']);
        }
        if ($file->getSize() > $maxKb * 1024) {
            return $this->json(422, ['ok' => false, 'message' => 'Ukuran file maksimal ' . ($maxKb / 1024) . ' MB.']);
        }

        $dir = M::pdfDir($p['kodebpr']);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $this->json(500, ['ok' => false, 'message' => 'Folder upload tidak dapat dibuat.']);
        }
        $name = 'lb' . (int) $p['id'] . '_' . bin2hex(random_bytes(6)) . '.pdf';
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            log_message('error', 'Laporanberkelanjutan::uploadpdf ' . $e->getMessage());
            return $this->json(500, ['ok' => false, 'message' => 'File gagal disimpan.']);
        }
        // Pastikan dapat digabung (FPDI); PDF terkompresi dinormalisasi dengan Ghostscript
        $path = $dir . $name;
        $ready = \App\Libraries\PdfMerger::prepare($path);
        if ($ready === null) {
            @unlink($path);
            return $this->json(422, ['ok' => false, 'message' => 'PDF tidak dapat diproses untuk digabung. Simpan ulang file melalui "Print > Save as PDF", lalu unggah kembali.']);
        }
        if ($ready !== $path) {
            rename($ready, $path);
        }

        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $old = M::lampiranPath($row);
        $data = ['lampiran_pdf' => $name, 'user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null];
        $ok = $row ? $this->model->update($row['id'], $data) : $this->model->insert($data + ['kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id']]);
        if (!$ok) {
            @unlink($path);
            return $this->json(500, ['ok' => false, 'message' => 'Data gagal disimpan.']);
        }
        if ($old && $old !== $path) {
            @unlink($old);
        }
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'PDF Laporan Berkelanjutan diunggah. Formulir tidak perlu diisi; PDF akan digabung ke Dokumen Pendukung.'
            . ((int) ($row['is_approved'] ?? 0) === 1 ? ' Status persetujuan direset.' : '')]);
    }

    /** Hapus PDF terlampir (formulir dapat diisi kembali; isian lama tetap tersimpan). Persetujuan di-reset. */
    public function hapuspdf()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $old = M::lampiranPath($row);
        if (!$row || !$old) {
            return $this->json(422, ['ok' => false, 'message' => 'Tidak ada PDF terlampir.']);
        }
        $this->model->update($row['id'], ['lampiran_pdf' => null, 'user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        @unlink($old);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'PDF dihapus. Formulir dapat diisi kembali.']);
    }

    /** Lihat PDF terlampir. */
    public function lampiran()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $p = $this->periode();
        $path = $p ? $this->model->lampiranFor($p['kodebpr'], (int) $p['id']) : null;
        if (!$path) {
            return redirect()->to(site_url('laporanberkelanjutan'))->with('error', 'PDF Laporan Berkelanjutan belum diunggah.');
        }
        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="Laporan_Berkelanjutan_' . (int) $p['tahun'] . '.pdf"')
            ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * PDF Laporan Berkelanjutan hasil formulir: pratinjau (inline) atau ?unduh=1 (download).
     * Tetap dapat dibuat walau belum lengkap (untuk pengecekan); hanya versi lengkap yang digabung ke Dokumen Pendukung.
     */
    public function pdf()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $p = $this->periode();
        $row = $p ? $this->model->findFor((int) $p['id'], $p['kodebpr']) : null;
        if (!$row) {
            return redirect()->to(site_url('laporanberkelanjutan'))->with('error', 'Laporan Berkelanjutan belum diisi.');
        }
        if (M::lampiranPath($row)) {
            return redirect()->to(site_url('laporanberkelanjutan/lampiran'));
        }
        try {
            $pdf = \App\Libraries\BukuTahunan::berkelanjutanFile($p['kodebpr'], $p);   // lengkap: versi cache yang sama dengan gabungan
            $body = $pdf ? (string) file_get_contents($pdf) : (new \App\Libraries\BukuTahunan($p['kodebpr'], $p))->berkelanjutanPdf();
        } catch (\Throwable $e) {
            log_message('error', 'Laporanberkelanjutan::pdf ' . $e->getMessage());
            $body = null;
        }
        if (!$body) {
            return redirect()->to(site_url('laporanberkelanjutan'))->with('error', 'PDF gagal dibuat.');
        }
        $name = 'Laporan_Berkelanjutan_' . (int) $p['tahun'] . (M::missing($row) ? '_DRAF' : '') . '.pdf';
        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', ($this->request->getGet('unduh') ? 'attachment' : 'inline') . '; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($body);
    }

    /** Persetujuan Direktur Utama: hanya bila PDF terlampir atau semua isian formulir lengkap. */
    public function approve()
    {
        if ((string) $this->request->getPost('act') === 'approve' && ($p = $this->periode())) {
            $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
            if ($row && !M::isReady($row)) {
                return $this->json(422, ['ok' => false, 'message' => 'Laporan Berkelanjutan belum lengkap. Lengkapi semua isian formulir (atau unggah PDF) sebelum disetujui.']);
            }
        }
        return parent::approve();
    }

    /** "5.787" / "-1.234,5" / "12,75" -> "5787" / "-1234.5" / "12.75"; '' = kosong; null = tidak valid. */
    private static function angka(string $v): ?string
    {
        $v = str_replace([' ', "\u{00A0}"], '', trim($v));
        if ($v === '' || $v === '-') {
            return '';
        }
        $v = str_replace(',', '.', str_replace('.', '', $v));
        if (!preg_match('/^-?\d{1,15}(\.\d{1,2})?$/', $v)) {
            return null;
        }
        $neg = $v[0] === '-';
        $v = ltrim($v, '-');
        [$i, $f] = array_pad(explode('.', $v), 2, '');
        $i = ltrim($i, '0') ?: '0';
        $f = rtrim($f, '0');
        $out = $i . ($f !== '' ? '.' . $f : '');
        return $neg && $out !== '0' ? '-' . $out : $out;
    }
}
