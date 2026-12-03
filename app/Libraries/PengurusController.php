<?php

namespace App\Libraries;

use App\Models\M_infobpr;
use App\Models\M_pengurusbase;
use App\Models\M_periodetahunan;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Basis halaman daftar pengurus laporan tahunan (Data Direksi & Dewan Komisaris, Data Pejabat Eksekutif).
 * Tampilan bersama: Laporantahunan/_pengurus.php (gaya transparansi.css).
 *
 *  - index        : daftar kartu + dialog tambah/ubah (data dirender di browser dari JSON)
 *  - save         : tambah / ubah satu orang (POST multipart, JSON) — foto opsional ikut dikirim
 *  - delete       : hapus satu orang (POST JSON)
 *  - salin        : salin data periode tahunan sebelumnya (bila periode ini masih kosong)
 *  - approve      : persetujuan Direktur Utama (setiap perubahan data me-reset persetujuan)
 *  - foto/{id}    : tampilkan foto — hanya milik BPR user
 * Isi/ubah: PE & Admin. Setujui: Direktur Utama & Admin.
 */
abstract class PengurusController extends Controller
{
    private const PERIODE_REDIRECT = '/periodetahunan';

    // ---- konfigurasi turunan
    /** Kelas model (turunan M_pengurusbase). */
    protected const MODEL = '';
    /** Route (huruf kecil) & key halaman komentar. */
    protected const ROUTE = '';
    protected const PAGE = '';
    protected const JUDUL = '';
    protected const KICKER = 'Laporan Tahunan';
    /** [judul daftar, ikon, sebutan satu orang, label foto] */
    protected const LIST = ['', 'fa-users', 'Data', 'Foto'];
    /** Bagian dialog: judul => [kolom => lebar col-md] */
    protected const SECTIONS = [];
    /** Placeholder isian: kolom => teks */
    protected const PLACEHOLDERS = [];
    /**
     * Baris kartu: [label, jenis, kolom[]]. Jenis: join (gabung dengan ·), range (tanggal s.d. tanggal + penanda jatuh tempo),
     * until (teks · berlaku s.d. tanggal + penanda).
     */
    protected const CARD = [];
    /** Kolom yang tampil sebagai label (tag) kartu di bawah nama. */
    protected const TAGS = ['jabatan'];
    /** Kolom persen yang dijumlahkan di kepala daftar (mis. total kepemilikan = 100%). '' = tidak ada. */
    protected const TOTAL_PCT = '';
    /** Tombol "Kosongkan Daftar". */
    protected const CLEARABLE = false;
    /** Kolom angka yang dijumlahkan di kepala daftar: [kolom, label] (mis. total kantor kas). [] = tidak ada. */
    protected const TOTAL_SUM = [];
    /** Judul kartu "Penjelasan Lebih Lanjut" (tabel tahunan_catatan). '' = tidak ada. */
    protected const NOTE = '';

    /** Konfigurasi untuk PDF Laporan Tahunan (BukuTahunan): model, judul, urutan kolom, total, catatan. */
    public static function pdfConfig(): array
    {
        $fields = [];
        foreach (static::SECTIONS as $cols) {
            array_push($fields, ...array_keys($cols));
        }
        return [
            'model' => static::MODEL, 'judul' => static::JUDUL, 'page' => static::PAGE, 'fields' => $fields,
            'totalPct' => static::TOTAL_PCT, 'totalSum' => static::TOTAL_SUM, 'note' => static::NOTE,
        ];
    }

    /** Konfigurasi tampilan untuk view bersama. */
    protected function viewConfig(): array
    {
        $m = $this->model;
        return [
            'route' => static::ROUTE, 'page' => static::PAGE, 'kicker' => static::KICKER,
            'listTitle' => static::LIST[0], 'icon' => static::LIST[1], 'entity' => static::LIST[2], 'fotoLabel' => static::LIST[3],
            'sections' => static::SECTIONS, 'placeholders' => static::PLACEHOLDERS, 'card' => static::CARD,
            'tags' => static::TAGS, 'totalPct' => static::TOTAL_PCT, 'clearable' => static::CLEARABLE,
            'totalSum' => static::TOTAL_SUM, 'noteTitle' => static::NOTE, 'noteMax' => \App\Models\M_catatantahunan::MAX,
            'texts' => $m::TEXTS, 'dates' => $m::DATES, 'numbers' => $m::NUMBERS, 'options' => $m::OPTIONS,
            'jabatan' => $m::JABATAN, 'hasFoto' => $m::HAS_FOTO, 'maxFotoKb' => $m::MAX_FOTO_KB,
        ];
    }

    protected M_pengurusbase $model;
    protected $auth;
    protected int $userId = 0;
    protected ?string $userKodebpr = null;
    protected bool $isPE = false;
    protected bool $isAdmin = false;
    protected bool $isDireksi = false;

    public function __construct()
    {
        $cls = static::MODEL;
        $this->model = new $cls();
        $this->auth = service('authentication');
        if ($this->auth->check()) {
            $this->userId = (int) $this->auth->id();
            $this->userKodebpr = (new M_user())->find($this->userId)['kodebpr'] ?? null;
            $authz = service('authorization');
            $this->isPE = $authz->inGroup('pe', $this->userId);
            $this->isAdmin = $authz->inGroup('admin', $this->userId);
            $this->isDireksi = $authz->inGroup('direksi', $this->userId);
        }
    }

    // ------------------------------------------------------------------ helpers

    private function checkAuth(): ?RedirectResponse
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!session('active_periode')) {
            return redirect()->to(self::PERIODE_REDIRECT)->with('error', 'Silakan pilih periode tahunan aktif terlebih dahulu.');
        }
        if (!$this->userKodebpr) {
            return redirect()->to('/infobpr')->with('error', 'User tidak memiliki kode BPR yang valid.');
        }
        return null;
    }

    private function periode(): ?array
    {
        $id = (int) session('active_periode');
        $p = $id > 0 && $this->userKodebpr ? (new M_periodetahunan())->find($id) : null;
        // Data selalu milik BPR user login (periode_tahunan juga punya kolom kodebpr — wajib ditimpa).
        return $p ? array_merge($p, ['kodebpr' => (string) $this->userKodebpr]) : null;
    }

    private function canEdit(): bool
    {
        return $this->isPE || $this->isAdmin;
    }

    private function canApprove(): bool
    {
        return $this->isDireksi || $this->isAdmin;
    }

    private function json(int $status, array $payload)
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /** [periode, null] atau [null, respons error]. */
    private function guardPost(bool $needEdit): array
    {
        if (strtolower((string) $this->request->getMethod()) !== 'post') {
            return [null, $this->json(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.'])];
        }
        if (!$this->auth->check()) {
            return [null, $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir. Silakan login kembali.'])];
        }
        if ($needEdit && !$this->canEdit()) {
            return [null, $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk mengisi halaman ini.'])];
        }
        $p = $this->periode();
        return $p ? [$p, null] : [null, $this->json(422, ['ok' => false, 'message' => 'Periode tahunan aktif tidak ditemukan.'])];
    }

    /** Reset persetujuan periode bila sudah disetujui. true = tadinya disetujui. */
    private function resetApproval(array $p): bool
    {
        $was = $this->model::approvalOf($this->model->getByPeriode((int) $p['id'], $p['kodebpr']))['approved'];
        if ($was) {
            $this->model->setApproval((int) $p['id'], $p['kodebpr'], false, $this->userId);
        }
        return $was;
    }

    private static function validDate(string $v): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v;
    }

    private function deleteFoto(string $kodebpr, ?string $name): void
    {
        $name = basename((string) $name);
        if ($name !== '' && is_file($f = $this->model::fotoDir($kodebpr) . $name)) {
            @unlink($f);
        }
    }

    /** Baris untuk tampilan (JSON): kolom data + URL foto (berversi agar aman di-cache browser). */
    private function rowsForView(array $p, ?array $raw = null): array
    {
        $keep = array_flip(array_merge(['id'], array_keys($this->model::TEXTS), array_keys($this->model::DATES), array_keys($this->model::NUMBERS)));
        return array_map(static function (array $r) use ($keep) {
            $out = array_map(static fn($v) => $v ?? '', array_intersect_key($r, $keep));
            $out['id'] = (int) $r['id'];
            $out['foto'] = !empty($r['foto']) ? site_url(static::ROUTE . '/foto/' . $r['id']) . '?v=' . substr(md5($r['foto']), 0, 8) : '';
            return $out;
        }, $raw ?? $this->model->getByPeriode((int) $p['id'], $p['kodebpr']));
    }

    // ------------------------------------------------------------------ halaman

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $p = $this->periode();
        $rows = $p ? $this->model->getByPeriode((int) $p['id'], $p['kodebpr']) : [];
        $prev = ($p && !$rows && $this->canEdit()) ? $this->model->previousPeriode($p['kodebpr'], (int) $p['tahun']) : null;

        $data = [
            'judul' => static::JUDUL,
            'cfg' => $this->viewConfig(),
            'periode' => $p,
            'rows' => $p ? $this->rowsForView($p, $rows) : [],
            'approval' => $this->model::approvalOf($rows),
            'canEdit' => $p && $this->canEdit(),
            'canApprove' => $rows && $this->canApprove(),
            'prev' => $prev,
            'namabpr' => $p ? ((new M_infobpr())->getBprByKode($p['kodebpr'])['namabpr'] ?? '') : '',
            'note' => $p && static::NOTE !== '' ? (new \App\Models\M_catatantahunan())->get((int) $p['id'], $p['kodebpr'], static::PAGE) : '',
        ];

        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporantahunan/_pengurus', $data)
            . view('templates/v_footer');
    }

    // ------------------------------------------------------------------ aksi

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $pid = (int) $p['id'];
        $id = (int) $this->request->getPost('id');
        $row = null;
        if ($id && !($row = $this->model->findOwned($id, $pid, $p['kodebpr']))) {
            return $this->json(404, ['ok' => false, 'message' => 'Data tidak ditemukan. Muat ulang halaman.']);
        }

        $errors = [];
        $data = [];
        foreach ($this->model::TEXTS as $k => [$label, $max, $required]) {
            $v = trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($k)));
            if ($v === '' && $required) {
                $errors[$k] = "{$label} wajib diisi.";
            } elseif (mb_strlen($v) > $max) {
                $errors[$k] = "Maksimal {$max} karakter.";
            } elseif ($k === 'nik' && $v !== '' && !ctype_digit($v)) {
                $errors[$k] = 'NIK hanya berisi angka.';
            } elseif ($v !== '' && isset($this->model::OPTIONS[$k]) && !in_array($v, $this->model::OPTIONS[$k], true)) {
                $errors[$k] = "Pilih {$label} dari daftar.";
            } elseif ($v !== '' && isset($this->model::PATTERNS[$k]) && !preg_match($this->model::PATTERNS[$k][0], $v)) {
                $errors[$k] = $this->model::PATTERNS[$k][1];
            }
            $data[$k] = $v === '' && !$required ? null : $v;
        }
        // Angka: rupiah (bilangan bulat ≥ 0, titik ribuan diabaikan), count (bilangan bulat 0–9999)
        // & persen (0–100, koma/titik desimal, maks. 4 desimal)
        foreach ($this->model::NUMBERS as $k => [$label, $type, $required]) {
            $v = trim((string) $this->request->getPost($k));
            if ($type === 'rupiah') {
                $v = preg_replace('/[^\d]/', '', $v);
                $ok = $v === '' || strlen(ltrim($v, '0')) <= 18;
                $v = $v === '' ? '' : (ltrim($v, '0') ?: '0');
            } elseif ($type === 'count') {
                $ok = $v === '' || preg_match('/^\d{1,4}$/', $v);
                $v = $v === '' || !$ok ? $v : (string) (int) $v;
            } else {
                $v = str_replace(',', '.', str_replace(' ', '', $v));
                $ok = $v === '' || (preg_match('/^\d{1,3}(\.\d{1,4})?$/', $v) && (float) $v <= 100);
            }
            if ($v === '' && $required) {
                $errors[$k] = "{$label} wajib diisi.";
            } elseif (!$ok) {
                $errors[$k] = ['rupiah' => 'Nominal tidak valid.', 'count' => 'Isi bilangan bulat 0 – 9999.'][$type] ?? 'Isi persentase 0 – 100 (maks. 4 angka desimal).';
            }
            $data[$k] = $v === '' ? null : $v;
        }
        foreach ($this->model::DATES as $k => $label) {
            $v = trim((string) $this->request->getPost($k));
            if ($v !== '' && !self::validDate($v)) {
                $errors[$k] = 'Tanggal tidak valid.';
            }
            $data[$k] = $v === '' ? null : $v;
        }
        if (empty($errors['tgljatuhtempo']) && !empty($data['tglmulai']) && !empty($data['tgljatuhtempo']) && $data['tgljatuhtempo'] < $data['tglmulai']) {
            $errors['tgljatuhtempo'] = 'Tidak boleh sebelum tanggal mulai menjabat.';
        }

        // Foto (opsional): JPG/PNG/WebP, maks. MAX_FOTO_KB
        $file = $this->model::HAS_FOTO ? $this->request->getFile('foto') : null;
        $newFoto = null;
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $mime = $file->isValid() ? (string) $file->getMimeType() : '';
            if (!$file->isValid()) {
                $errors['foto'] = 'Foto gagal diunggah.';
            } elseif (!isset($this->model::FOTO_TYPES[$mime])) {
                $errors['foto'] = 'Foto harus berupa JPG, PNG, atau WebP.';
            } elseif ($file->getSize() > $this->model::MAX_FOTO_KB * 1024) {
                $errors['foto'] = 'Ukuran foto maksimal ' . ($this->model::MAX_FOTO_KB / 1024) . ' MB.';
            } else {
                $newFoto = [$file, $this->model::FOTO_TYPES[$mime]];
            }
        }
        if ($errors) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian yang ditandai.', 'errors' => $errors]);
        }

        $removeFoto = $this->model::HAS_FOTO && $this->request->getPost('hapusfoto') === '1';
        // Angka dibandingkan sebagai nilai (25 = 25.0000 dari DECIMAL)
        $norm = function (array $a): array {
            foreach (array_keys($this->model::NUMBERS) as $k) {
                if (isset($a[$k]) && $a[$k] !== '') {
                    $a[$k] = (string) (0 + $a[$k]);
                }
            }
            return array_map('strval', $a);
        };
        $unchanged = $row && !$newFoto && !($removeFoto && !empty($row['foto']))
            && !array_diff_assoc($norm($data), $norm(array_intersect_key($row, $data)));
        if ($unchanged) {
            return $this->json(200, ['ok' => true, 'id' => $id, 'rows' => $this->rowsForView($p), 'message' => 'Tidak ada perubahan.']);
        }

        if ($newFoto) {
            $dir = $this->model::fotoDir($p['kodebpr']);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = bin2hex(random_bytes(12)) . '.' . $newFoto[1];
            $newFoto[0]->move($dir, $name);
            $data['foto'] = $name;
        } elseif ($removeFoto) {
            $data['foto'] = null;
        }

        $db = db_connect();
        $db->transStart();
        $wasReset = $this->resetApproval($p);
        $data['user_id'] = $this->userId;
        if ($row) {
            $this->model->update($id, $data);
        } else {
            $data += ['kodebpr' => $p['kodebpr'], 'periode_id' => $pid, 'is_approved' => 0,
                'urutan' => $this->model->makeRoom($pid, $p['kodebpr'], (int) $this->request->getPost('after_id'))];
            $id = (int) $this->model->insert($data);
        }
        $db->transComplete();

        if (!$db->transStatus() || !$id) {
            if (!empty($data['foto']) && $newFoto) {
                $this->deleteFoto($p['kodebpr'], $data['foto']);
            }
            return $this->json(500, ['ok' => false, 'message' => 'Data gagal disimpan.']);
        }
        if ($row && array_key_exists('foto', $data) && $row['foto'] && $row['foto'] !== $data['foto']) {
            $this->deleteFoto($p['kodebpr'], $row['foto']);
        }

        $foto = array_key_exists('foto', $data) ? $data['foto'] : ($row['foto'] ?? null);
        return $this->json(200, [
            'ok' => true, 'id' => $id, 'reset' => $wasReset, 'rows' => $this->rowsForView($p),
            'foto' => $foto ? site_url(static::ROUTE . '/foto/' . $id) . '?v=' . substr(md5($foto), 0, 8) : null,
            'message' => 'Data tersimpan.' . ($wasReset ? ' Status persetujuan direset.' : ''),
        ]);
    }

    public function delete()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $id = (int) $this->request->getPost('id');
        $row = $id ? $this->model->findOwned($id, (int) $p['id'], $p['kodebpr']) : null;
        if (!$row) {
            return $this->json(404, ['ok' => false, 'message' => 'Data tidak ditemukan.']);
        }
        $wasReset = $this->resetApproval($p);
        if (!$this->model->delete($id)) {
            return $this->json(500, ['ok' => false, 'message' => 'Data gagal dihapus.']);
        }
        $this->deleteFoto($p['kodebpr'], $row['foto'] ?? null);
        return $this->json(200, ['ok' => true, 'reset' => $wasReset, 'rows' => $this->rowsForView($p), 'message' => 'Data dihapus.' . ($wasReset ? ' Status persetujuan direset.' : '')]);
    }

    /** Salin seluruh anggota dari periode tahunan sebelumnya (hanya bila periode ini masih kosong). */
    public function salin()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $pid = (int) $p['id'];
        if ($this->model->getByPeriode($pid, $p['kodebpr'])) {
            return $this->json(409, ['ok' => false, 'message' => 'Periode ini sudah berisi data.']);
        }
        $prev = $this->model->previousPeriode($p['kodebpr'], (int) $p['tahun']);
        if (!$prev) {
            return $this->json(404, ['ok' => false, 'message' => 'Tidak ada data periode sebelumnya.']);
        }

        $dir = $this->model::fotoDir($p['kodebpr']);
        $db = db_connect();
        $db->transStart();
        $n = 0;
        foreach ($this->model->getByPeriode((int) $prev['periode_id'], $p['kodebpr']) as $r) {
            $foto = null;
            if (!empty($r['foto']) && is_file($dir . basename($r['foto']))) {
                $foto = bin2hex(random_bytes(12)) . '.' . pathinfo($r['foto'], PATHINFO_EXTENSION);
                if (!@copy($dir . basename($r['foto']), $dir . $foto)) {
                    $foto = null;
                }
            }
            $new = array_intersect_key($r, array_flip(array_merge(['urutan'], array_keys($this->model::TEXTS),
                array_keys($this->model::DATES), array_keys($this->model::NUMBERS))));
            $extra = ['user_id' => $this->userId, 'kodebpr' => $p['kodebpr'], 'periode_id' => $pid, 'is_approved' => 0];
            $this->model->insert($new + $extra + ($this->model::HAS_FOTO ? ['foto' => $foto] : []));
            $n++;
        }
        $db->transComplete();

        return $db->transStatus()
            ? $this->json(200, ['ok' => true, 'message' => "{$n} data dari tahun {$prev['tahun']} disalin. Periksa dan perbarui bila ada perubahan."])
            : $this->json(500, ['ok' => false, 'message' => 'Data gagal disalin.']);
    }

    /** Simpan "Penjelasan Lebih Lanjut" (halaman dengan NOTE). Perubahan me-reset persetujuan daftar. */
    public function savenote()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        if (static::NOTE === '') {
            return $this->json(404, ['ok' => false, 'message' => 'Aksi tidak tersedia.']);
        }
        $m = new \App\Models\M_catatantahunan();
        $teks = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('note')));
        if (mb_strlen($teks) > $m::MAX) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian.', 'errors' => ['note' => 'Maksimal ' . $m::MAX . ' karakter.']]);
        }
        if ($teks === $m->get((int) $p['id'], $p['kodebpr'], static::PAGE)) {
            return $this->json(200, ['ok' => true, 'message' => 'Tidak ada perubahan.']);
        }
        $wasReset = $this->resetApproval($p);
        if (!$m->put((int) $p['id'], $p['kodebpr'], static::PAGE, $teks, $this->userId)) {
            return $this->json(500, ['ok' => false, 'message' => 'Penjelasan gagal disimpan.']);
        }
        return $this->json(200, ['ok' => true, 'reset' => $wasReset, 'message' => 'Penjelasan tersimpan.' . ($wasReset ? ' Status persetujuan direset.' : '')]);
    }

    /** Kosongkan Daftar: hapus seluruh data periode ini (hanya halaman dengan CLEARABLE). */
    public function kosongkan()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        if (!static::CLEARABLE) {
            return $this->json(404, ['ok' => false, 'message' => 'Aksi tidak tersedia.']);
        }
        $rows = $this->model->getByPeriode((int) $p['id'], $p['kodebpr']);
        if (!$rows) {
            return $this->json(200, ['ok' => true, 'message' => 'Daftar sudah kosong.']);
        }
        if (!$this->model->clearPeriode((int) $p['id'], $p['kodebpr'])) {
            return $this->json(500, ['ok' => false, 'message' => 'Daftar gagal dikosongkan.']);
        }
        foreach ($rows as $r) {
            $this->deleteFoto($p['kodebpr'], $r['foto'] ?? null);
        }
        return $this->json(200, ['ok' => true, 'message' => count($rows) . ' data dihapus. Daftar dikosongkan.']);
    }

    public function approve()
    {
        [$p, $err] = $this->guardPost(false);
        if ($err) {
            return $err;
        }
        if (!$this->canApprove()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk persetujuan ini.']);
        }
        $act = (string) $this->request->getPost('act');
        $rows = $this->model->getByPeriode((int) $p['id'], $p['kodebpr']);
        if (!in_array($act, ['approve', 'cancel'], true) || !$rows) {
            return $this->json(422, ['ok' => false, 'message' => $rows ? 'Permintaan tidak valid.' : 'Data belum diisi.']);
        }
        $a = $this->model::approvalOf($rows);
        if ($act === 'approve' && $a['approved']) {
            return $this->json(409, ['ok' => false, 'message' => 'Sudah disetujui sebelumnya.']);
        }
        if ($act === 'cancel' && (!$a['approved'] || (!$this->isAdmin && $a['by'] !== $this->userId))) {
            return $this->json(403, ['ok' => false, 'message' => $a['approved'] ? 'Hanya yang menyetujui yang dapat membatalkan.' : 'Belum disetujui.']);
        }
        $ok = $this->model->setApproval((int) $p['id'], $p['kodebpr'], $act === 'approve', $this->userId);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => $act === 'approve' ? 'Berhasil disetujui.' : 'Persetujuan dibatalkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal memproses persetujuan.']);
    }

    /** Foto anggota — hanya milik BPR user; di-cache browser (URL memuat versi). */
    public function foto($id = 0)
    {
        if (!$this->auth->check() || !$this->userKodebpr) {
            return $this->response->setStatusCode(403);
        }
        if (!$this->model::HAS_FOTO) {
            return $this->response->setStatusCode(404);
        }
        $row = $this->model->select('foto')->where(['id' => (int) $id, 'kodebpr' => $this->userKodebpr])->first();
        $path = $row && !empty($row['foto']) ? $this->model::fotoDir($this->userKodebpr) . basename($row['foto']) : '';
        if ($path === '' || !is_file($path)) {
            return $this->response->setStatusCode(404);
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return $this->response
            ->setContentType(array_search($ext, $this->model::FOTO_TYPES, true) ?: 'application/octet-stream')
            ->setHeader('Cache-Control', 'private, max-age=604800')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }
}
