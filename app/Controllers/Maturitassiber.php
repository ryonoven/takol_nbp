<?php

namespace App\Controllers;

use App\Libraries\MaturitasSiber as MS;
use App\Models\M_infobpr;
use CodeIgniter\Controller;
use Myth\Auth\Models\GroupModel;

class Maturitassiber extends Controller
{
    private const PERIODE_URL = '/Periodeti';
    private const MAX_KET = 2000;
    private const MAX_KOM = 1000;

    protected $auth;
    private int $userId = 0;
    private string $fullname = '';
    private string $kodebpr = '';
    private int $periodeId = 0;
    private ?array $periode = null;
    private array $groups = [];

    public function __construct()
    {
        $this->auth = service('authentication');
        if (!$this->auth->check() || !($u = $this->auth->user())) {
            return;
        }
        $this->userId = (int) $u->id;
        $this->fullname = (string) ($u->fullname ?? '');
        $this->kodebpr = (string) ($u->kodebpr ?? '');
        $this->groups = array_flip(array_column(model(GroupModel::class)->getGroupsForUser($this->userId), 'name'));

        // Periode aktif wajib periode TI milik BPR user
        $pid = (int) session('active_periode');
        if ($pid > 0 && $this->kodebpr !== '') {
            $p = db_connect()->table('periode_ti')->select('id, kodebpr, tahun')->where(['id' => $pid, 'kodebpr' => $this->kodebpr])->get()->getRowArray();
            if ($p) {
                $this->periodeId = $pid;
                $this->periode = $p;
            }
        }
    }

    // ───────────────────────── helper ─────────────────────────

    private function in(string ...$g): bool
    {
        foreach ($g as $x) {
            if (isset($this->groups[$x])) {
                return true;
            }
        }
        return false;
    }

    private function canEdit(): bool
    {
        return $this->in('pe', 'admin');
    }

    private function canComment(): bool
    {
        return $this->in('pe', 'admin', 'dekom', 'direksi', 'direksi2');
    }

    private function json(int $status, array $payload)
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /** Redirect untuk halaman (GET). Null = lolos. */
    private function guardPage()
    {
        if (!$this->userId) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        return $this->periodeId ? null : redirect()->to(self::PERIODE_URL)->with('error', 'Silakan pilih periode Laporan TI terlebih dahulu.');
    }

    /** Guard aksi JSON. Null = lolos. */
    private function guardPost(bool $needEdit = true, bool $needPost = true)
    {
        if (!$this->userId) {
            return $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir, silakan login kembali.']);
        }
        if ($needPost && strtolower((string) $this->request->getMethod()) !== 'post') {
            return $this->json(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.']);
        }
        if (!$this->periodeId) {
            return $this->json(400, ['ok' => false, 'message' => 'Periode aktif tidak valid. Silakan pilih periode kembali.']);
        }
        if ($needEdit && !$this->canEdit()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk mengubah data ini.']);
        }
        if ($e = $this->notReady()) {
            return $this->json(500, ['ok' => false, 'message' => $e]);
        }
        return null;
    }

    private function notReady(): ?string
    {
        $d = MS::data();
        if ($d['error'] !== '') {
            return $d['error'];
        }
        return MS::tablesReady() ? null : 'Tabel penilaian maturitas belum dibuat. Jalankan sql_maturitas_siber_hostinger.sql.';
    }

    private function text(string $k, int $max): string
    {
        return mb_substr(trim(str_replace("\r\n", "\n", (string) $this->request->getPost($k))), 0, $max + 1);
    }

    private function scope(): array
    {
        return ['kodebpr' => $this->kodebpr, 'periode_id' => $this->periodeId];
    }

    /** Batalkan persetujuan Direktur Utama satu domain (null = seluruh domain) — BPR & periode aktif saja. */
    private function resetApproval(?int $domain = null): void
    {
        $b = db_connect()->table(MS::T_APPROVAL)->where($this->scope());
        if ($domain !== null) {
            $b->where('domain_no', $domain);
        }
        $b->delete();
    }

    private function canApprove(): bool
    {
        return $this->in('direksi', 'admin');
    }

    /** Periode TI tahun sebelumnya milik BPR user (terbaru). */
    private function prevPeriode(): ?array
    {
        return db_connect()->table('periode_ti')->select('id, tahun')
            ->where(['kodebpr' => $this->kodebpr, 'tahun' => (int) $this->periode['tahun'] - 1])->orderBy('id', 'DESC')->get()->getRowArray();
    }

    /** Jumlah komentar belum dibaca user per parameter: [param_no => n]. */
    private function unreadCounts(): array
    {
        $rows = db_connect()->table(MS::T_KOM . ' c')->select('c.param_no AS p, COUNT(*) AS n')
            ->join(MS::T_READ . ' r', 'r.comment_id = c.id AND r.user_id = ' . $this->userId, 'left')
            ->where(['c.kodebpr' => $this->kodebpr, 'c.periode_id' => $this->periodeId, 'c.user_id !=' => $this->userId])
            ->where('r.id IS NULL')->groupBy('c.param_no')->get()->getResultArray();
        return array_map('intval', array_column($rows, 'n', 'p'));
    }

    public function index()
    {
        return $this->domain(1);
    }

    public function domain($no = 1)
    {
        if ($r = $this->guardPage()) {
            return $r;
        }
        $d = MS::data();
        $no = (int) $no;
        if ($d['error'] === '' && !isset($d['domains'][$no])) {
            return redirect()->to('/Maturitassiber/domain/' . (array_key_first($d['domains']) ?? 1));
        }
        $error = $this->notReady();
        $rows = $error ? [] : MS::rows($this->kodebpr, $this->periodeId);
        $edit = $this->canEdit();
        $prev = $edit && !$error ? $this->prevPeriode() : null;   // tombol salin hanya untuk PE/Admin
        $data = [
            'judul' => 'Maturitas Keamanan Siber · Domain ' . $no,
            'data' => $d,
            'error' => $error,
            'no' => $no,
            'dm' => $d['domains'][$no] ?? null,
            'rows' => $rows,
            'st' => MS::status($this->kodebpr, $this->periodeId, $rows),
            'userId' => $this->userId,
            'periode' => $this->periode,
            'prevLabel' => $prev ? 'Tahun ' . $prev['tahun'] : '',
            'namabpr' => (new M_infobpr())->getBprByKode($this->kodebpr)['namabpr'] ?? '',
            'unread' => $error ? [] : $this->unreadCounts(),
            'maxKet' => self::MAX_KET,
            'maxKom' => self::MAX_KOM,
            'can' => ['edit' => $edit, 'comment' => $this->canComment(), 'approve' => $this->canApprove(), 'admin' => $this->in('admin')],
        ];
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporanti/maturitas_domain', $data)
            . view('templates/v_footer');
    }

    public function pdf()
    {
        if ($r = $this->guardPage()) {
            return $r;
        }
        if ($e = $this->notReady()) {
            return redirect()->to('/Showti')->with('error', $e);
        }
        $file = \App\Libraries\MaturitasSiberPdf::file($this->kodebpr, $this->periode);
        if (!$file) {
            return redirect()->to('/Showti')->with('error', 'PDF tersedia setelah seluruh domain dinilai & disetujui Direktur Utama dan lembar persetujuan diisi.');
        }
        $name = \App\Libraries\MaturitasSiberPdf::filename((new M_infobpr())->getBprByKode($this->kodebpr) ?? [], $this->periode);
        $etag = '"' . md5(basename($file)) . '"';
        if (trim((string) $this->request->getHeaderLine('If-None-Match')) === $etag) {
            return $this->response->setStatusCode(304)->setHeader('ETag', $etag);   // browser memakai salinan sendiri
        }
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($this->request->getGet('unduh') ? 'attachment' : 'inline') . '; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-cache')
            ->setHeader('ETag', $etag)
            ->setHeader('Content-Length', (string) filesize($file))
            ->setBody((string) file_get_contents($file));
    }

    public function save()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $d = MS::data();
        $no = (int) $this->request->getPost('param');
        $p = $d['params'][$no] ?? null;
        if (!$p) {
            return $this->json(400, ['ok' => false, 'message' => 'Parameter tidak valid.']);
        }
        $nilai = (int) $this->request->getPost('nilai');
        $ket = $this->text('keterangan', self::MAX_KET);
        $err = [];
        if ($nilai < 1 || $nilai > 5) {
            $err['nilai'] = 'Pilih peringkat 1-5.';
        }
        if ($ket === '') {
            $err['keterangan'] = 'Keterangan wajib diisi.';
        } elseif (mb_strlen($ket) > self::MAX_KET) {
            $err['keterangan'] = 'Maksimal ' . self::MAX_KET . ' karakter.';
        }
        if ($err) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian.', 'errors' => $err]);
        }
        $db = db_connect();
        $rows = [];
        foreach ($db->table(MS::T_NILAI)->select('id, param_no, nilai')->select('IF(param_no = ' . $no . ', keterangan, NULL) AS keterangan', false)
            ->where($this->scope())->get()->getResultArray() as $r) {
            $rows[(int) $r['param_no']] = $r;
        }
        $old = $rows[$no] ?? null;
        $changed = !($old && MS::nv($old) === $nilai && trim((string) $old['keterangan']) === $ket);
        if ($changed) {
            $now = date('Y-m-d H:i:s');
            $set = ['nilai' => $nilai, 'keterangan' => $ket, 'user_id' => $this->userId, 'fullname' => $this->fullname, 'updated_at' => $now];
            $db->transStart();
            if ($old) {
                $db->table(MS::T_NILAI)->where('id', $old['id'])->update($set);
            } else {
                $db->table(MS::T_NILAI)->insert($set + $this->scope() + ['param_no' => $no, 'created_at' => $now]);
            }
            $this->resetApproval($p['domain']);
            $db->transComplete();
            $rows[$no] = ['nilai' => $nilai] + ($old ?? []);
        }
        $st = MS::status($this->kodebpr, $this->periodeId, $rows);
        $dm = $st['domains'][$p['domain']];
        return $this->json(200, [
            'ok' => true,
            'message' => $changed ? 'Penilaian parameter ' . $p['label'] . ' tersimpan.' : 'Tidak ada perubahan.',
            'item' => ['p' => $no, 'v' => $nilai, 'k' => $ket],
            'dom' => ['no' => $dm['no'], 'rated' => $dm['rated'], 'total' => $dm['total'], 'complete' => $dm['complete'], 'approved' => $dm['approved'],
                'peringkat' => $dm['peringkat'], 'avg' => MS::num($dm['avg'])],
            'all' => ['complete' => $st['complete'], 'dirut' => $st['dirut']],
        ]);
    }

    /** Persetujuan Direktur Utama (atau Admin) per domain: domain=no, op=approve|cancel. Domain wajib lengkap dinilai. */
    public function approve()
    {
        if ($r = $this->guardPost(false)) {
            return $r;
        }
        $op = (string) $this->request->getPost('op');
        $no = (int) $this->request->getPost('domain');
        if (!in_array($op, ['approve', 'cancel'], true)) {
            return $this->json(400, ['ok' => false, 'message' => 'Aksi tidak valid.']);
        }
        if (!$this->canApprove()) {
            return $this->json(403, ['ok' => false, 'message' => 'Hanya Direktur Utama atau Admin yang dapat melakukan ini.']);
        }
        $st = MS::status($this->kodebpr, $this->periodeId);
        $dm = $st['domains'][$no] ?? null;
        if (!$dm) {
            return $this->json(400, ['ok' => false, 'message' => 'Domain tidak valid.']);
        }
        $db = db_connect();
        if ($op === 'approve') {
            if (!$dm['complete']) {
                return $this->json(422, ['ok' => false, 'message' => "Belum dapat disetujui: lengkapi penilaian domain {$dm['name']} ({$dm['rated']}/{$dm['total']})."]);
            }
            if ($dm['approved']) {
                return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Domain ' . $dm['name'] . ' sudah disetujui.']);
            }
            $db->table(MS::T_APPROVAL)->ignore(true)->insert($this->scope() + ['domain_no' => $no, 'approved_by' => $this->userId, 'approved_at' => date('Y-m-d H:i:s')]);
            return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Domain ' . $dm['name'] . ' disetujui Direktur Utama.']);
        }
        if (!$this->in('admin') && $dm['approved'] && $dm['approved_by'] !== $this->userId) {
            return $this->json(403, ['ok' => false, 'message' => 'Persetujuan hanya dapat dibatalkan oleh pemberi persetujuan atau Admin.']);
        }
        $this->resetApproval($no);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Persetujuan domain ' . $dm['name'] . ' dibatalkan.']);
    }

    /**
     * Simpan Lembar Persetujuan & Penandatanganan (PE/Admin): tempat, tanggal, penandatangan (nama[] + jabatan[]).
     * Boleh disimpan sebagian; PDF tersedia setelah lembar lengkap dan seluruh domain disetujui.
     */
    public function saveTtd()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $tempat = $this->text('tempat', 100);
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        $nama = (array) $this->request->getPost('nama');
        $jab = (array) $this->request->getPost('jabatan');
        $err = [];
        if (mb_strlen($tempat) > 100) {
            $err['tempat'] = 'Maksimal 100 karakter.';
        }
        if ($tanggal !== '') {
            $dt = \DateTime::createFromFormat('!Y-m-d', $tanggal);
            if (!$dt || $dt->format('Y-m-d') !== $tanggal || $tanggal < '2000-01-01' || $tanggal > '2100-12-31') {
                $err['tanggal'] = 'Tanggal tidak valid.';
            }
        }
        $signers = [];
        foreach (array_keys($nama) as $i) {
            $n = trim(preg_replace('/\s+/u', ' ', (string) ($nama[$i] ?? '')));
            $j = trim(preg_replace('/\s+/u', ' ', (string) ($jab[$i] ?? '')));
            if ($n === '' && $j === '') {
                continue;   // baris kosong diabaikan
            }
            if ($n === '' || mb_strlen($n) > 150) {
                $err['signers'] = 'Nama penandatangan wajib diisi (maks. 150 karakter).';
            } elseif ($j === '' || mb_strlen($j) > 100) {
                $err['signers'] = 'Jabatan penandatangan wajib diisi (maks. 100 karakter).';
            }
            $signers[] = [$n, $j];
        }
        if (count($signers) > MS::MAX_SIGNERS) {
            $err['signers'] = 'Maksimal ' . MS::MAX_SIGNERS . ' penandatangan.';
        }
        if ($err) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian lembar persetujuan.', 'errors' => $err]);
        }
        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $set = ['tempat' => $tempat, 'tanggal' => $tanggal !== '' ? $tanggal : null, 'penandatangan' => json_encode($signers, JSON_UNESCAPED_UNICODE),
            'updated_by' => $this->userId, 'updated_at' => $now];
        $db->table(MS::T_TTD)->where($this->scope())->update($set);
        if ($db->affectedRows() === 0 && !$db->table(MS::T_TTD)->where($this->scope())->countAllResults()) {
            $db->table(MS::T_TTD)->insert($set + $this->scope() + ['created_at' => $now]);
        }
        $ready = MS::ttdReady(MS::ttd($this->kodebpr, $this->periodeId));
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Lembar persetujuan tersimpan' . ($ready ? '.' : ' (belum lengkap: isi tempat, tanggal, dan penandatangan).')]);
    }

    /** Salin nilai & keterangan dari periode TI tahun sebelumnya (BPR sama) — batch insert/update; persetujuan direset. */
    public function syncPrev()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $prev = $this->prevPeriode();
        $tahunB = (int) $this->periode['tahun'] - 1;
        $params = MS::data()['params'];
        $src = $prev ? array_filter(MS::rows($this->kodebpr, (int) $prev['id']), static fn($r, $no) => isset($params[$no]) && MS::nv($r) > 0, ARRAY_FILTER_USE_BOTH) : [];
        if (!$src) {
            return $this->json(422, ['ok' => false, 'message' => "Tidak ada penilaian maturitas pada periode Tahun {$tahunB}."]);
        }
        $db = db_connect();
        $cur = array_column($db->table(MS::T_NILAI)->select('id, param_no')->where($this->scope())->get()->getResultArray(), 'id', 'param_no');
        $now = date('Y-m-d H:i:s');
        $ins = $upd = [];
        foreach ($src as $no => $r) {
            $set = ['nilai' => MS::nv($r), 'keterangan' => (string) $r['keterangan'], 'user_id' => $this->userId, 'fullname' => $this->fullname, 'updated_at' => $now];
            if (isset($cur[$no])) {
                $upd[] = $set + ['id' => (int) $cur[$no]];
            } else {
                $ins[] = $set + $this->scope() + ['param_no' => $no, 'created_at' => $now];
            }
        }
        $db->transStart();
        if ($ins) {
            $db->table(MS::T_NILAI)->insertBatch($ins);
        }
        if ($upd) {
            $db->table(MS::T_NILAI)->updateBatch($upd, 'id');
        }
        $this->resetApproval();
        $db->transComplete();
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => count($src) . " penilaian disalin dari Tahun {$tahunB}. Persetujuan perlu diberikan ulang."]);
    }

    // ───────────────────────── komentar ─────────────────────────

    public function komentar()
    {
        if ($r = $this->guardPost(false, false)) {
            return $r;
        }
        $no = (int) $this->request->getGet('param');
        if (!isset(MS::data()['params'][$no])) {
            return $this->json(400, ['ok' => false, 'message' => 'Parameter tidak valid.']);
        }
        $db = db_connect();
        $list = $db->table(MS::T_KOM . ' c')->select('c.id, c.user_id, c.komentar, c.created_at, COALESCE(NULLIF(u.fullname, \'\'), c.fullname) AS fullname')
            ->join('users u', 'u.id = c.user_id', 'left')
            ->where(['c.kodebpr' => $this->kodebpr, 'c.periode_id' => $this->periodeId, 'c.param_no' => $no])
            ->orderBy('c.id', 'ASC')->get()->getResultArray();
        $unread = array_column(array_filter($list, fn($c) => (int) $c['user_id'] !== $this->userId), 'id');
        if ($unread) {
            $have = array_column($db->table(MS::T_READ)->select('comment_id')->where('user_id', $this->userId)->whereIn('comment_id', $unread)->get()->getResultArray(), 'comment_id');
            $now = date('Y-m-d H:i:s');
            $ins = array_map(fn($cid) => ['comment_id' => $cid, 'user_id' => $this->userId, 'read_at' => $now], array_values(array_diff($unread, $have)));
            if ($ins) {
                $db->table(MS::T_READ)->insertBatch($ins);
            }
        }
        return $this->json(200, ['ok' => true, 'items' => array_map(fn($c) => [
            'name' => $c['fullname'] ?: 'Pengguna', 'text' => $c['komentar'], 'at' => $c['created_at'], 'mine' => (int) $c['user_id'] === $this->userId,
        ], $list)]);
    }

    public function addKomentar()
    {
        if ($r = $this->guardPost(false)) {
            return $r;
        }
        if (!$this->canComment()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses menambah komentar.']);
        }
        $no = (int) $this->request->getPost('param');
        $txt = $this->text('komentar', self::MAX_KOM);
        if (!isset(MS::data()['params'][$no])) {
            return $this->json(400, ['ok' => false, 'message' => 'Parameter tidak valid.']);
        }
        if (mb_strlen($txt) < 3 || mb_strlen($txt) > self::MAX_KOM) {
            return $this->json(422, ['ok' => false, 'message' => 'Komentar 3–' . self::MAX_KOM . ' karakter.']);
        }
        db_connect()->table(MS::T_KOM)->insert($this->scope() + ['param_no' => $no, 'user_id' => $this->userId, 'fullname' => $this->fullname,
            'komentar' => $txt, 'created_at' => date('Y-m-d H:i:s')]);
        return $this->json(200, ['ok' => true, 'message' => 'Komentar terkirim.']);
    }

    /** Jumlah komentar belum dibaca per parameter (dipanggil berkala; hanya saat tab aktif). */
    public function unread()
    {
        if ($r = $this->guardPost(false, false)) {
            return $r;
        }
        return $this->json(200, ['ok' => true, 'counts' => $this->unreadCounts()]);
    }
}
