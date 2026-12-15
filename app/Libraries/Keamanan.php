<?php

namespace App\Libraries;

/**
 * Keamanan website: blokir IP, batas percobaan login gagal, aktivitas sesi (pengguna aktif), paksa keluar,
 * blokir akun, dan catatan tindakan Admin. Dipakai App\Filters\SecurityFilter (setiap request) dan
 * App\Controllers\Keamanan (panel Admin).
 *
 * Ringan untuk server:
 *  - daftar IP diblokir & status tabel disimpan di cache (dihapus saat Admin mengubahnya) — tanpa query per request;
 *  - aktivitas sesi ditulis paling sering 1x per TOUCH_SEC per sesi (1 SELECT + 1 INSERT/UPDATE);
 *  - batas login gagal hanya diperiksa pada POST /login (memakai indeks auth_logins ip+date).
 */
final class Keamanan
{
    public const T_SESI = 'keamanan_sesi';
    public const T_IP = 'keamanan_ip_blokir';
    public const T_AUDIT = 'keamanan_audit';

    /** Dianggap "online" bila aktif dalam N menit terakhir. */
    public const ONLINE_MIN = 5;
    /** Sesi dianggap masih berjalan bila aktif dalam N menit terakhir (= masa berlaku sesi 2 jam). */
    public const ACTIVE_MIN = 120;
    /** Jeda minimal (detik) antar pencatatan aktivitas satu sesi. */
    public const TOUCH_SEC = 60;
    /** Batas login gagal: per IP & per akun dalam LOGIN_WINDOW menit. */
    public const LOGIN_MAX_IP = 5;
    public const LOGIN_MAX_ACCOUNT = 10;
    public const LOGIN_WINDOW = 15;
    /** Riwayat sesi disimpan N hari. */
    public const KEEP_DAYS = 90;

    private const CACHE_KEY = 'keamanan_ip_blokir_v1';

    /** [ready => bool, ips => [ip => expires (string|'' permanen)]] dari cache. */
    public static function state(): array
    {
        static $st = null;
        if ($st !== null) {
            return $st;
        }
        if (is_array($c = cache(self::CACHE_KEY))) {
            return $st = $c;
        }
        $db = db_connect();
        $ready = $db->tableExists(self::T_SESI) && $db->tableExists(self::T_IP) && $db->tableExists(self::T_AUDIT);
        $ips = [];
        if ($ready) {
            foreach ($db->table(self::T_IP)->select('ip_address, expires_at')->get()->getResultArray() as $r) {
                $ips[$r['ip_address']] = (string) ($r['expires_at'] ?? '');
            }
        }
        $st = ['ready' => $ready, 'ips' => $ips];
        // Belum siap → simpan sebentar saja agar tabel baru segera terdeteksi
        cache()->save(self::CACHE_KEY, $st, $ready ? 3600 : 60);
        return $st;
    }

    public static function flush(): void
    {
        cache()->delete(self::CACHE_KEY);
    }

    public static function ready(): bool
    {
        return self::state()['ready'];
    }

    /** IP diblokir (dan belum kedaluwarsa)? */
    public static function ipBlocked(string $ip): bool
    {
        $exp = self::state()['ips'][$ip] ?? null;
        return $exp !== null && ($exp === '' || $exp > date('Y-m-d H:i:s'));
    }

    /**
     * Terlalu banyak login gagal? Hitung kegagalan sejak login berhasil terakhir dalam jendela waktu.
     * Kembalikan sisa menit tunggu (0 = boleh mencoba).
     */
    public static function loginLocked(string $ip, string $login): int
    {
        $db = db_connect();
        $since = date('Y-m-d H:i:s', time() - self::LOGIN_WINDOW * 60);
        $check = static function (string $col, string $val, int $max) use ($db, $since): int {
            if ($val === '') {
                return 0;
            }
            $rows = $db->table('auth_logins')->select('date, success')->where($col, $val)->where('date >=', $since)
                ->orderBy('date', 'DESC')->limit($max + 5)->get()->getResultArray();
            $fails = [];
            foreach ($rows as $r) {
                if ((int) $r['success'] === 1) {
                    break;   // berhasil login → hitungan direset
                }
                $fails[] = $r['date'];
            }
            if (count($fails) < $max) {
                return 0;
            }
            // Terkunci sampai kegagalan ke-$max (dari yang terbaru) keluar dari jendela waktu
            $unlock = strtotime($fails[$max - 1]) + self::LOGIN_WINDOW * 60;
            return max(1, (int) ceil(($unlock - time()) / 60));
        };
        return max($check('ip_address', $ip, self::LOGIN_MAX_IP), $check('email', mb_strtolower(trim($login)), self::LOGIN_MAX_ACCOUNT));
    }

    /**
     * Catat aktivitas sesi pengguna login (dibatasi TOUCH_SEC). Mengembalikan pesan bila sesi harus diakhiri
     * (dipaksa keluar Admin / akun diblokir), null bila boleh lanjut.
     */
    public static function touch(int $userId, string $ip, string $ua, string $url): ?string
    {
        $session = session();
        $last = (int) $session->get('_sec_touch');
        if ($last && time() - $last < self::TOUCH_SEC) {
            return null;
        }
        $sid = (string) session_id();
        if ($sid === '') {
            return null;
        }
        // Penanda tetap sesi login ini (ID sesi PHP diganti berkala oleh CodeIgniter)
        $token = (string) $session->get('_sec_sid');
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            $token = bin2hex(random_bytes(16));
            $session->set('_sec_sid', $token);
        }
        $db = db_connect();
        $row = $db->table(self::T_SESI . ' s')->select('s.id, s.revoked, u.status')
            ->join('users u', 'u.id = ' . $userId, 'left')
            ->where('s.token', $token)->get()->getRowArray();
        $status = $row['status'] ?? (string) ($db->table('users')->select('status')->where('id', $userId)->get()->getRowArray()['status'] ?? '');
        if ($row && (int) $row['revoked'] === 1) {
            return 'Sesi Anda diakhiri oleh Admin. Silakan login kembali.';
        }
        if ($status === 'banned') {
            self::revokeUser($userId, null);
            return 'Akun Anda diblokir. Hubungi Admin.';
        }
        $now = date('Y-m-d H:i:s');
        $set = ['session_id' => $sid, 'user_id' => $userId, 'ip_address' => mb_substr($ip, 0, 45), 'user_agent' => mb_substr($ua, 0, 255),
            'last_url' => mb_substr($url, 0, 255), 'last_seen' => $now];
        if ($row) {
            $db->table(self::T_SESI)->where('id', $row['id'])->update($set);
        } else {
            $db->table(self::T_SESI)->ignore(true)->insert($set + ['token' => $token, 'first_seen' => $now]);
            // Sesekali bersihkan riwayat lama (sekitar 1 dari 50 sesi baru)
            if (random_int(1, 50) === 1) {
                $db->table(self::T_SESI)->where('last_seen <', date('Y-m-d H:i:s', time() - self::KEEP_DAYS * 86400))->delete();
            }
        }
        $session->set('_sec_touch', time());
        return null;
    }

    /** Tandai sesi login berakhir (logout) — berdasarkan penanda sesi. */
    public static function ended(string $token): void
    {
        if ($token !== '' && self::ready()) {
            db_connect()->table(self::T_SESI)->where('token', $token)->update(['ended_at' => date('Y-m-d H:i:s')]);
        }
    }

    /**
     * Paksa keluar satu sesi (berdasarkan penanda): tandai dicabut + hapus berkas sesi PHP terkini (FileHandler) agar
     * langsung berlaku. Berkas sesi lama (sebelum ganti ID) tetap ditolak karena penandanya sudah dicabut.
     */
    public static function revokeSession(string $token, ?int $by): bool
    {
        $db = db_connect();
        $sid = (string) ($db->table(self::T_SESI)->select('session_id')->where('token', $token)->get()->getRowArray()['session_id'] ?? '');
        $db->table(self::T_SESI)->where('token', $token)->update(['revoked' => 1, 'revoked_by' => $by, 'ended_at' => date('Y-m-d H:i:s')]);
        $ok = $db->affectedRows() > 0;
        $cfg = config('Session');
        if (preg_match('/^[A-Za-z0-9,-]{20,128}$/', $sid) && is_a($cfg->driver, \CodeIgniter\Session\Handlers\FileHandler::class, true)) {
            $file = rtrim((string) $cfg->savePath, '/\\') . DIRECTORY_SEPARATOR . $cfg->cookieName . $sid;
            if (is_file($file)) {
                @unlink($file);
            }
        }
        return $ok;
    }

    /** Paksa keluar seluruh sesi satu pengguna (+ hapus token "ingat saya"). Mengembalikan jumlah sesi. */
    public static function revokeUser(int $userId, ?int $by, ?string $exceptToken = null): int
    {
        $db = db_connect();
        $b = $db->table(self::T_SESI)->select('token')->where(['user_id' => $userId, 'revoked' => 0])->where('ended_at', null);
        if ($exceptToken) {
            $b->where('token !=', $exceptToken);
        }
        $n = 0;
        foreach (array_column($b->get()->getResultArray(), 'token') as $t) {
            $n += self::revokeSession($t, $by) ? 1 : 0;
        }
        if ($db->tableExists('auth_tokens')) {
            $db->table('auth_tokens')->where('user_id', $userId)->delete();
        }
        return $n;
    }

    /** Catat tindakan Admin. */
    public static function audit(?int $userId, string $aksi, string $target = '', string $detail = ''): void
    {
        if (!self::ready()) {
            return;
        }
        db_connect()->table(self::T_AUDIT)->insert([
            'user_id' => $userId, 'aksi' => mb_substr($aksi, 0, 50), 'target' => mb_substr($target, 0, 255), 'detail' => mb_substr($detail, 0, 500),
            'ip_address' => mb_substr((string) service('request')->getIPAddress(), 0, 45), 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Ringkas user agent: "Chrome 131 · Windows". */
    public static function agent(string $ua): string
    {
        $b = 'Lainnya';
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Version/' => 'Safari'] as $k => $n) {
            if (($p = strpos($ua, $k)) !== false) {
                $b = $n . ' ' . (int) substr($ua, $p + strlen($k));
                break;
            }
        }
        $os = '';
        foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $k => $n) {
            if (stripos($ua, $k) !== false) {
                $os = $n;
                break;
            }
        }
        return $ua === '' ? '-' : $b . ($os ? ' · ' . $os : '');
    }
}
