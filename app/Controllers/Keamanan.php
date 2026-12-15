<?php

namespace App\Controllers;

use App\Libraries\Keamanan as K;
use CodeIgniter\Controller;
use Myth\Auth\Models\GroupModel;

/**
 * Panel Keamanan (khusus Admin):
 *   ringkasan · pengguna aktif · log login · percobaan mencurigakan · blokir (IP & akun) · catatan Admin.
 * Tindakan: paksa keluar sesi / seluruh sesi pengguna, blokir & buka blokir akun, blokir & buka blokir IP.
 * Setiap tindakan memeriksa token CSRF dan dicatat di keamanan_audit.
 */
class Keamanan extends Controller
{
    private const PER_PAGE = 50;
    private const TABS = ['ringkasan' => 'Ringkasan', 'aktif' => 'Pengguna Aktif', 'login' => 'Log Login',
        'curiga' => 'Mencurigakan', 'blokir' => 'Blokir', 'audit' => 'Catatan Admin'];

    protected $auth;
    private int $userId = 0;

    public function __construct()
    {
        $this->auth = service('authentication');
        $this->userId = $this->auth->check() ? (int) $this->auth->id() : 0;
    }

    private function isAdmin(): bool
    {
        return $this->userId > 0 && in_array('admin', array_column(model(GroupModel::class)->getGroupsForUser($this->userId), 'name'), true);
    }

    private function json(int $status, array $payload)
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /** Guard tindakan: login, Admin, POST, token CSRF valid, tabel siap. */
    private function guardPost()
    {
        if (!$this->userId) {
            return $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir, silakan login kembali.']);
        }
        if (!$this->isAdmin()) {
            return $this->json(403, ['ok' => false, 'message' => 'Hanya Admin.']);
        }
        if (strtolower((string) $this->request->getMethod()) !== 'post') {
            return $this->json(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.']);
        }
        try {
            service('security')->verify($this->request);   // filter CSRF global belum aktif → periksa di sini
        } catch (\Throwable $e) {
            return $this->json(403, ['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.']);
        }
        if (!K::ready()) {
            return $this->json(500, ['ok' => false, 'message' => 'Tabel keamanan belum dibuat. Jalankan sql_keamanan_hostinger.sql.']);
        }
        return null;
    }

    private function ago(int $min): string
    {
        return date('Y-m-d H:i:s', time() - $min * 60);
    }

    /** Filter log login dari query string: [q, st, dari, sampai]. */
    private function loginFilter(): array
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        $st = in_array($this->request->getGet('st'), ['ok', 'gagal'], true) ? (string) $this->request->getGet('st') : '';
        $d = static fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : '';
        return [$q, $st, $d($this->request->getGet('dari')), $d($this->request->getGet('sampai'))];
    }

    private function loginQuery(array $f)
    {
        [$q, $st, $dari, $sampai] = $f;
        $b = db_connect()->table('auth_logins l')
            ->select('l.id, l.ip_address, l.email, l.user_id, l.date, l.success, u.fullname, u.username, u.kodebpr')
            ->join('users u', 'u.id = l.user_id', 'left');
        if ($q !== '') {
            $b->groupStart()->like('l.email', $q)->orLike('l.ip_address', $q)->orLike('u.fullname', $q)->orLike('u.username', $q)->groupEnd();
        }
        if ($st !== '') {
            $b->where('l.success', $st === 'ok' ? 1 : 0);
        }
        if ($dari !== '') {
            $b->where('l.date >=', $dari . ' 00:00:00');
        }
        if ($sampai !== '') {
            $b->where('l.date <=', $sampai . ' 23:59:59');
        }
        return $b;
    }

    // ───────────────────────── halaman ─────────────────────────

    public function index()
    {
        if (!$this->userId) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!$this->isAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $tab = (string) $this->request->getGet('tab');
        $tab = isset(self::TABS[$tab]) ? $tab : 'ringkasan';
        $data = ['judul' => 'Keamanan', 'tab' => $tab, 'tabs' => self::TABS, 'ready' => K::ready(), 'userId' => $this->userId,
            'myToken' => (string) session('_sec_sid'), 'myIp' => (string) $this->request->getIPAddress()];
        if ($data['ready']) {
            $data += $this->{'tab' . ucfirst($tab)}();
        }
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('admin/keamanan', $data)
            . view('templates/v_footer');
    }

    /** Ringkasan: angka utama + daftar singkat. */
    private function tabRingkasan(): array
    {
        $db = db_connect();
        $d24 = $this->ago(1440);
        $live = static fn($b) => $b->where('s.ended_at', null)->where('s.revoked', 0);
        $online = $live($db->table(K::T_SESI . ' s'))->select('COUNT(DISTINCT s.user_id) n')->where('s.last_seen >=', $this->ago(K::ONLINE_MIN))->get()->getRowArray();
        $active = $live($db->table(K::T_SESI . ' s'))->select('COUNT(*) n')->where('s.last_seen >=', $this->ago(K::ACTIVE_MIN))->get()->getRowArray();
        $today = $db->table(K::T_SESI)->select('COUNT(DISTINCT user_id) n')->where('last_seen >=', date('Y-m-d 00:00:00'))->get()->getRowArray();
        $logins = $db->table('auth_logins')->select('SUM(success = 1) ok, SUM(success = 0) gagal')->where('date >=', $d24)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $ips = $db->table(K::T_IP)->groupStart()->where('expires_at', null)->orWhere('expires_at >', $now)->groupEnd()->countAllResults();
        $banned = $db->table('users')->where('status', 'banned')->where('deleted_at', null)->countAllResults();
        return [
            'stat' => ['online' => (int) $online['n'], 'active' => (int) $active['n'], 'today' => (int) $today['n'],
                'ok' => (int) ($logins['ok'] ?? 0), 'gagal' => (int) ($logins['gagal'] ?? 0), 'ips' => $ips, 'banned' => $banned],
            'topIp' => $db->table('auth_logins')->select('ip_address, COUNT(*) n, MAX(date) last')->where(['success' => 0, 'date >=' => $d24])
                ->groupBy('ip_address')->orderBy('n', 'DESC')->limit(5)->get()->getResultArray(),
            'recentFail' => $db->table('auth_logins')->select('ip_address, email, date')->where('success', 0)->orderBy('id', 'DESC')->limit(8)->get()->getResultArray(),
            'recentAudit' => $this->auditRows(8, 0),
        ];
    }

    /** Pengguna aktif: sesi berjalan (aktif dalam ACTIVE_MIN menit). */
    private function tabAktif(): array
    {
        $db = db_connect();
        $rows = $db->table(K::T_SESI . ' s')
            ->select('s.token, s.user_id, s.ip_address, s.user_agent, s.last_url, s.first_seen, s.last_seen, u.fullname, u.username, u.email, u.kodebpr, u.status, b.namabpr')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->join('infobpr b', 'b.kodebpr = u.kodebpr', 'left')
            ->where('s.ended_at', null)->where('s.revoked', 0)->where('s.last_seen >=', $this->ago(K::ACTIVE_MIN))
            ->orderBy('s.last_seen', 'DESC')->limit(300)->get()->getResultArray();
        $uids = array_values(array_unique(array_map('intval', array_column($rows, 'user_id'))));
        $groups = [];
        if ($uids) {
            foreach ($db->table('auth_groups_users gu')->select('gu.user_id, g.name')->join('auth_groups g', 'g.id = gu.group_id')
                ->whereIn('gu.user_id', $uids)->get()->getResultArray() as $g) {
                $groups[(int) $g['user_id']][$g['name']] = true;
            }
        }
        return ['sessions' => $rows, 'groups' => array_map('array_keys', $groups)];
    }

    /** Log login (berhasil/gagal) dengan filter & halaman. */
    private function tabLogin(): array
    {
        $f = $this->loginFilter();
        $page = max(1, (int) $this->request->getGet('hal'));
        $total = $this->loginQuery($f)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        return ['f' => $f, 'page' => $page, 'pages' => $pages, 'total' => $total,
            'logs' => $this->loginQuery($f)->orderBy('l.id', 'DESC')->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray()];
    }

    /** Percobaan login gagal dikelompokkan per IP dan per akun dalam jendela waktu. */
    private function tabCuriga(): array
    {
        $win = ['24j' => [1440, '24 jam'], '7h' => [10080, '7 hari'], '30h' => [43200, '30 hari']];
        $w = (string) $this->request->getGet('w');
        $w = isset($win[$w]) ? $w : '24j';
        $since = $this->ago($win[$w][0]);
        $db = db_connect();
        $byIp = $db->table('auth_logins')->select('ip_address, SUM(success = 0) gagal, SUM(success = 1) ok, COUNT(DISTINCT CASE WHEN success = 0 THEN email END) akun, MAX(date) last')
            ->where('date >=', $since)->groupBy('ip_address')->having('gagal >=', 3)->orderBy('gagal', 'DESC')->limit(100)->get()->getResultArray();
        $byAcc = $db->table('auth_logins l')->select('l.email, SUM(l.success = 0) gagal, COUNT(DISTINCT l.ip_address) ip, MAX(l.date) last, MAX(u.id) uid, MAX(u.status) status')
            ->join('users u', 'u.email = l.email OR u.username = l.email', 'left')
            ->where('l.date >=', $since)->where('l.success', 0)->groupBy('l.email')->having('gagal >=', 3)->orderBy('gagal', 'DESC')->limit(100)->get()->getResultArray();
        return ['win' => $win, 'w' => $w, 'byIp' => $byIp, 'byAcc' => $byAcc, 'blocked' => K::state()['ips']];
    }

    /** IP diblokir & akun diblokir. */
    private function tabBlokir(): array
    {
        $db = db_connect();
        return [
            'ipRows' => $db->table(K::T_IP . ' i')->select('i.*, u.fullname by_name')->join('users u', 'u.id = i.blocked_by', 'left')
                ->orderBy('i.created_at', 'DESC')->get()->getResultArray(),
            'bannedUsers' => $db->table('users u')->select('u.id, u.fullname, u.username, u.email, u.kodebpr, u.status_message, u.updated_at, b.namabpr')
                ->join('infobpr b', 'b.kodebpr = u.kodebpr', 'left')->where('u.status', 'banned')->where('u.deleted_at', null)
                ->orderBy('u.updated_at', 'DESC')->get()->getResultArray(),
        ];
    }

    private function auditRows(int $limit, int $offset): array
    {
        return db_connect()->table(K::T_AUDIT . ' a')->select('a.*, u.fullname')->join('users u', 'u.id = a.user_id', 'left')
            ->orderBy('a.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }

    private function tabAudit(): array
    {
        $total = db_connect()->table(K::T_AUDIT)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) $this->request->getGet('hal')), $pages);
        return ['page' => $page, 'pages' => $pages, 'total' => $total, 'audit' => $this->auditRows(self::PER_PAGE, ($page - 1) * self::PER_PAGE)];
    }

    /** Unduh log login (filter sama dengan tab Log Login), maks. 10.000 baris. */
    public function csv()
    {
        if (!$this->userId || !$this->isAdmin()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $rows = $this->loginQuery($this->loginFilter())->orderBy('l.id', 'DESC')->limit(10000)->get()->getResultArray();
        $cell = static function ($v): string {
            $v = (string) $v;
            if ($v !== '' && strpbrk($v[0], '=+-@') !== false) {
                $v = "'" . $v;   // cegah formula injection di Excel
            }
            return '"' . str_replace('"', '""', $v) . '"';
        };
        $out = "\xEF\xBB\xBF" . implode(';', array_map($cell, ['Waktu', 'Status', 'Login (email/username)', 'Nama', 'Kode BPR', 'IP'])) . "\r\n";
        foreach ($rows as $r) {
            $out .= implode(';', array_map($cell, [$r['date'], (int) $r['success'] ? 'Berhasil' : 'Gagal', $r['email'], $r['fullname'], $r['kodebpr'], $r['ip_address']])) . "\r\n";
        }
        K::audit($this->userId, 'unduh_log', 'Log login', count($rows) . ' baris');
        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="log_login_' . date('Ymd_His') . '.csv"')->setBody($out);
    }

    // ───────────────────────── tindakan (JSON) ─────────────────────────

    /** Paksa keluar satu sesi. */
    public function revoke()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $token = (string) $this->request->getPost('token');
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $this->json(400, ['ok' => false, 'message' => 'Sesi tidak valid.']);
        }
        if ($token === (string) session('_sec_sid')) {
            return $this->json(422, ['ok' => false, 'message' => 'Ini sesi Anda sendiri — gunakan menu Logout.']);
        }
        $row = db_connect()->table(K::T_SESI . ' s')->select('s.user_id, u.fullname, s.ip_address')->join('users u', 'u.id = s.user_id', 'left')
            ->where('s.token', $token)->get()->getRowArray();
        if (!$row || !K::revokeSession($token, $this->userId)) {
            return $this->json(404, ['ok' => false, 'message' => 'Sesi tidak ditemukan atau sudah berakhir.']);
        }
        K::audit($this->userId, 'paksa_keluar', 'User #' . $row['user_id'] . ' ' . $row['fullname'], 'IP ' . $row['ip_address']);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Sesi ' . ($row['fullname'] ?: 'pengguna') . ' diakhiri.']);
    }

    /** Paksa keluar seluruh sesi satu pengguna. */
    public function revokeUser()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $uid = (int) $this->request->getPost('user');
        $u = db_connect()->table('users')->select('id, fullname')->where('id', $uid)->get()->getRowArray();
        if (!$u) {
            return $this->json(404, ['ok' => false, 'message' => 'Pengguna tidak ditemukan.']);
        }
        $n = K::revokeUser($uid, $this->userId, $uid === $this->userId ? (string) session('_sec_sid') : null);
        K::audit($this->userId, 'paksa_keluar_semua', 'User #' . $uid . ' ' . $u['fullname'], $n . ' sesi');
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => $n . ' sesi ' . $u['fullname'] . ' diakhiri.']);
    }

    /** Blokir akun (Myth Auth status = banned) + akhiri seluruh sesinya. */
    public function ban()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $uid = (int) $this->request->getPost('user');
        $alasan = mb_substr(trim((string) $this->request->getPost('alasan')), 0, 200);
        if ($uid === $this->userId) {
            return $this->json(422, ['ok' => false, 'message' => 'Tidak dapat memblokir akun sendiri.']);
        }
        $db = db_connect();
        $u = $db->table('users')->select('id, fullname, status')->where('id', $uid)->where('deleted_at', null)->get()->getRowArray();
        if (!$u) {
            return $this->json(404, ['ok' => false, 'message' => 'Pengguna tidak ditemukan.']);
        }
        $db->table('users')->where('id', $uid)->update(['status' => 'banned', 'status_message' => $alasan !== '' ? $alasan : 'Diblokir Admin', 'updated_at' => date('Y-m-d H:i:s')]);
        $n = K::revokeUser($uid, $this->userId);
        K::audit($this->userId, 'blokir_akun', 'User #' . $uid . ' ' . $u['fullname'], $alasan);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Akun ' . $u['fullname'] . ' diblokir' . ($n ? " ({$n} sesi diakhiri)" : '') . '.']);
    }

    public function unban()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $uid = (int) $this->request->getPost('user');
        $db = db_connect();
        $u = $db->table('users')->select('id, fullname')->where('id', $uid)->where('status', 'banned')->get()->getRowArray();
        if (!$u) {
            return $this->json(404, ['ok' => false, 'message' => 'Akun tidak dalam status diblokir.']);
        }
        $db->table('users')->where('id', $uid)->update(['status' => null, 'status_message' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        K::audit($this->userId, 'buka_blokir_akun', 'User #' . $uid . ' ' . $u['fullname']);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Blokir akun ' . $u['fullname'] . ' dibuka.']);
    }

    /** Blokir IP: durasi 1j | 24j | 7h | 30h | permanen. */
    public function blockIp()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $ip = trim((string) $this->request->getPost('ip'));
        $alasan = mb_substr(trim((string) $this->request->getPost('alasan')), 0, 200);
        $dur = ['1j' => 3600, '24j' => 86400, '7h' => 604800, '30h' => 2592000, 'permanen' => 0];
        $d = (string) $this->request->getPost('durasi');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return $this->json(422, ['ok' => false, 'message' => 'Alamat IP tidak valid.', 'errors' => ['ip' => 'Alamat IP tidak valid.']]);
        }
        if (!isset($dur[$d])) {
            return $this->json(422, ['ok' => false, 'message' => 'Pilih durasi.', 'errors' => ['durasi' => 'Pilih durasi.']]);
        }
        if ($ip === (string) $this->request->getIPAddress() || in_array($ip, ['127.0.0.1', '::1'], true)) {
            return $this->json(422, ['ok' => false, 'message' => 'Tidak dapat memblokir IP Anda sendiri / localhost.', 'errors' => ['ip' => 'IP Anda sendiri.']]);
        }
        $now = date('Y-m-d H:i:s');
        $set = ['alasan' => $alasan, 'blocked_by' => $this->userId, 'created_at' => $now, 'expires_at' => $dur[$d] ? date('Y-m-d H:i:s', time() + $dur[$d]) : null];
        $db = db_connect();
        if ($db->table(K::T_IP)->where('ip_address', $ip)->countAllResults()) {
            $db->table(K::T_IP)->where('ip_address', $ip)->update($set);
        } else {
            $db->table(K::T_IP)->insert($set + ['ip_address' => $ip]);
        }
        K::flush();
        K::audit($this->userId, 'blokir_ip', $ip, ($d === 'permanen' ? 'permanen' : $d) . ($alasan !== '' ? ' · ' . $alasan : ''));
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'IP ' . $ip . ' diblokir' . ($d === 'permanen' ? ' permanen' : '') . '.']);
    }

    public function unblockIp()
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $id = (int) $this->request->getPost('id');
        $db = db_connect();
        $row = $db->table(K::T_IP)->select('ip_address')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            return $this->json(404, ['ok' => false, 'message' => 'Data tidak ditemukan.']);
        }
        $db->table(K::T_IP)->where('id', $id)->delete();
        K::flush();
        K::audit($this->userId, 'buka_blokir_ip', $row['ip_address']);
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Blokir IP ' . $row['ip_address'] . ' dibuka.']);
    }
}
