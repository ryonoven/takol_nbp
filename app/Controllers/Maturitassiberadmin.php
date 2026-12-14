<?php

namespace App\Controllers;

use App\Libraries\MaturitasSiber as MS;
use CodeIgniter\Controller;
use Myth\Auth\Config\Services as AuthServices;

/**
 * Kertas Kerja Penilaian Maturitas Keamanan Siber (khusus Admin): ubah nama & bobot domain, tambah/ubah parameter
 * dan kriteria peringkat 1–5, urutan, aktif/nonaktif, hapus.
 *  - Nomor parameter (`no`) adalah kunci penilaian BPR dan tidak pernah dipakai ulang.
 *  - Parameter yang sudah dinilai BPR tidak dapat dihapus — nonaktifkan (tidak tampil & tidak dihitung).
 *  - Setiap perubahan menghapus cache master (MaturitasSiber::flush).
 */
class Maturitassiberadmin extends Controller
{
    private const MAX_TEXT = 2000;
    private const MAX_SUB = 150;
    private const MAX_NAMA = 100;

    protected $auth;
    protected int $userId = 0;

    public function __construct()
    {
        $this->auth = service('authentication');
        $this->userId = $this->auth->check() ? (int) $this->auth->id() : 0;
    }

    private function isAdmin(): bool
    {
        return $this->userId > 0 && AuthServices::authorization()->inGroup('admin', $this->userId);
    }

    private function json(int $status, array $payload)
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /** Guard aksi JSON (POST, admin, tabel siap). Null = lolos. */
    private function guardPost()
    {
        if (!$this->auth->check()) {
            return $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir, silakan login kembali.']);
        }
        if (!$this->isAdmin()) {
            return $this->json(403, ['ok' => false, 'message' => 'Hanya Admin yang dapat mengubah kertas kerja.']);
        }
        if (strtolower((string) $this->request->getMethod()) !== 'post') {
            return $this->json(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.']);
        }
        $db = db_connect();
        if (!$db->tableExists(MS::T_DOMAIN) || !$db->tableExists(MS::T_PARAM)) {
            return $this->json(500, ['ok' => false, 'message' => 'Tabel kertas kerja belum dibuat. Jalankan sql_maturitas_siber_hostinger.sql.']);
        }
        return null;
    }

    private function text(string $k, int $max): string
    {
        $v = trim(preg_replace("/[ \t]+/u", ' ', str_replace("\r\n", "\n", (string) $this->request->getPost($k))));
        return mb_substr($v, 0, $max + 1);
    }

    /** Jumlah penilaian & komentar per nomor parameter (seluruh BPR & periode). */
    private function usage(): array
    {
        $db = db_connect();
        $out = [];
        if (MS::tablesReady()) {
            foreach ($db->table(MS::T_NILAI)->select('param_no, COUNT(*) n')->where('nilai >', 0)->groupBy('param_no')->get()->getResultArray() as $r) {
                $out[(int) $r['param_no']]['nilai'] = (int) $r['n'];
            }
            foreach ($db->table(MS::T_KOM)->select('param_no, COUNT(*) n')->groupBy('param_no')->get()->getResultArray() as $r) {
                $out[(int) $r['param_no']]['kom'] = (int) $r['n'];
            }
        }
        return $out;
    }

    // ───────────────────────── halaman ─────────────────────────

    public function index()
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!$this->isAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $db = db_connect();
        $ready = $db->tableExists(MS::T_DOMAIN) && $db->tableExists(MS::T_PARAM);
        $domains = $ready ? $db->table(MS::T_DOMAIN)->orderBy('no', 'ASC')->get()->getResultArray() : [];
        $params = $ready ? $db->table(MS::T_PARAM)->orderBy('domain_no', 'ASC')->orderBy('urutan', 'ASC')->orderBy('no', 'ASC')->get()->getResultArray() : [];
        $data = [
            'judul' => 'Kertas Kerja Maturitas Siber',
            'ready' => $ready,
            'domains' => $domains,
            'params' => $params,
            'labels' => array_map(static fn($p) => $p['label'], MS::data()['params']),
            'usage' => $this->usage(),
            'peringkat' => MS::PERINGKAT,
            'maxText' => self::MAX_TEXT,
            'maxSub' => self::MAX_SUB,
        ];
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('admin/maturitassiber', $data)
            . view('templates/v_footer');
    }

    // ───────────────────────── aksi (JSON) ─────────────────────────

    /** Simpan nama & bobot (%) seluruh domain; total bobot wajib 100%. */
    public function saveDomain()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $db = db_connect();
        $domains = $db->table(MS::T_DOMAIN)->get()->getResultArray();
        $nama = (array) $this->request->getPost('nama');
        $bobot = (array) $this->request->getPost('bobot');
        $set = $err = [];
        $total = 0.0;
        foreach ($domains as $d) {
            $no = (int) $d['no'];
            $n = trim((string) ($nama[$no] ?? ''));
            $b = str_replace(',', '.', trim((string) ($bobot[$no] ?? '')));
            if ($n === '' || mb_strlen($n) > self::MAX_NAMA) {
                $err["nama[$no]"] = 'Nama 1–' . self::MAX_NAMA . ' karakter.';
            }
            if (!is_numeric($b) || (float) $b < 0 || (float) $b > 100) {
                $err["bobot[$no]"] = 'Bobot 0–100.';
            }
            $set[$no] = ['nama' => $n, 'bobot' => round((float) $b / 100, 4)];
            $total += round((float) $b, 2);
        }
        if (!$err && abs($total - 100) > 0.001) {
            return $this->json(422, ['ok' => false, 'message' => 'Total bobot harus 100% (saat ini ' . rtrim(rtrim(number_format($total, 2, ',', '.'), '0'), ',') . '%).']);
        }
        if ($err) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian domain.', 'errors' => $err]);
        }
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        foreach ($set as $no => $v) {
            $db->table(MS::T_DOMAIN)->where('no', $no)->update($v + ['updated_by' => $this->userId, 'updated_at' => $now]);
        }
        $db->transComplete();
        MS::flush();
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Domain & bobot tersimpan.']);
    }

    /** Tambah (no=0) atau ubah parameter. */
    public function saveParam()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $db = db_connect();
        $no = (int) $this->request->getPost('no');
        $old = $no ? $db->table(MS::T_PARAM)->where('no', $no)->get()->getRowArray() : null;
        if ($no && !$old) {
            return $this->json(404, ['ok' => false, 'message' => 'Parameter tidak ditemukan.']);
        }
        $dno = (int) $this->request->getPost('domain_no');
        $urutanRaw = trim((string) $this->request->getPost('urutan'));
        $v = [
            'domain_no' => $dno,
            'sub_domain' => $this->text('sub_domain', self::MAX_SUB),
            'parameter' => $this->text('parameter', self::MAX_TEXT),
        ];
        $err = [];
        if (!$db->table(MS::T_DOMAIN)->where('no', $dno)->countAllResults()) {
            $err['domain_no'] = 'Pilih domain.';
        }
        if (mb_strlen($v['sub_domain']) > self::MAX_SUB) {
            $err['sub_domain'] = 'Maksimal ' . self::MAX_SUB . ' karakter.';
        }
        if ($v['parameter'] === '' || mb_strlen($v['parameter']) > self::MAX_TEXT) {
            $err['parameter'] = $v['parameter'] === '' ? 'Parameter wajib diisi.' : 'Maksimal ' . self::MAX_TEXT . ' karakter.';
        }
        for ($i = 1; $i <= 5; $i++) {
            $v["k$i"] = $this->text("k$i", self::MAX_TEXT);
            if ($v["k$i"] === '' || mb_strlen($v["k$i"]) > self::MAX_TEXT) {
                $err["k$i"] = $v["k$i"] === '' ? 'Kriteria peringkat ' . $i . ' wajib diisi.' : 'Maksimal ' . self::MAX_TEXT . ' karakter.';
            }
        }
        if ($urutanRaw !== '' && (!ctype_digit($urutanRaw) || (int) $urutanRaw > 65535)) {
            $err['urutan'] = 'Urutan berupa angka 0–65535.';
        }
        if ($err) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian.', 'errors' => $err]);
        }
        // Urutan kosong / pindah domain tanpa urutan → paling akhir di domain tujuan
        if ($urutanRaw === '') {
            $v['urutan'] = $old && (int) $old['domain_no'] === $dno ? (int) $old['urutan']
                : (int) ($db->table(MS::T_PARAM)->selectMax('urutan', 'm')->where('domain_no', $dno)->get()->getRowArray()['m'] ?? 0) + 10;
        } else {
            $v['urutan'] = (int) $urutanRaw;
        }
        if ($old && !array_diff_assoc(array_map('strval', $v), array_map('strval', array_intersect_key($old, $v)))) {
            return $this->json(200, ['ok' => true, 'message' => 'Tidak ada perubahan.']);
        }
        $now = date('Y-m-d H:i:s');
        $v += ['updated_by' => $this->userId, 'updated_at' => $now];
        if ($old) {
            $db->table(MS::T_PARAM)->where('no', $no)->update($v);
        } else {
            // Nomor baru selalu > nomor terbesar yang pernah dipakai (termasuk di tabel penilaian)
            $maxP = (int) ($db->table(MS::T_PARAM)->selectMax('no', 'm')->get()->getRowArray()['m'] ?? 0);
            $maxN = MS::tablesReady() ? (int) ($db->table(MS::T_NILAI)->selectMax('param_no', 'm')->get()->getRowArray()['m'] ?? 0) : 0;
            $no = max($maxP, $maxN) + 1;
            $db->table(MS::T_PARAM)->insert($v + ['no' => $no, 'aktif' => 1, 'created_at' => $now]);
        }
        MS::flush();
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => $old ? 'Parameter diperbarui.' : 'Parameter baru ditambahkan.']);
    }

    /** Aktifkan / nonaktifkan parameter. */
    public function toggleParam()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $db = db_connect();
        $no = (int) $this->request->getPost('no');
        $p = $db->table(MS::T_PARAM)->where('no', $no)->get()->getRowArray();
        if (!$p) {
            return $this->json(404, ['ok' => false, 'message' => 'Parameter tidak ditemukan.']);
        }
        $on = (int) $p['aktif'] !== 1;
        $db->table(MS::T_PARAM)->where('no', $no)->update(['aktif' => $on ? 1 : 0, 'updated_by' => $this->userId, 'updated_at' => date('Y-m-d H:i:s')]);
        MS::flush();
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => $on ? 'Parameter diaktifkan.' : 'Parameter dinonaktifkan.']);
    }

    /** Hapus parameter yang belum pernah dinilai / dikomentari. */
    public function deleteParam()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $no = (int) $this->request->getPost('no');
        $u = $this->usage()[$no] ?? [];
        if (($u['nilai'] ?? 0) || ($u['kom'] ?? 0)) {
            return $this->json(422, ['ok' => false, 'message' => 'Parameter sudah dinilai/dikomentari BPR. Nonaktifkan saja agar riwayat penilaian tetap tersimpan.']);
        }
        $db = db_connect();
        if (!$db->table(MS::T_PARAM)->where('no', $no)->countAllResults()) {
            return $this->json(404, ['ok' => false, 'message' => 'Parameter tidak ditemukan.']);
        }
        $db->table(MS::T_PARAM)->where('no', $no)->delete();
        MS::flush();
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Parameter dihapus.']);
    }
}
