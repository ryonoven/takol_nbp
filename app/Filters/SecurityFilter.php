<?php

namespace App\Filters;

use App\Libraries\Keamanan;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter keamanan global (dijalankan sebelum filter login):
 *  1. IP yang diblokir Admin → 403 (daftar dari cache);
 *  2. POST /login → tolak bila terlalu banyak login gagal (per IP / per akun);
 *  3. GET /logout → tandai sesi berakhir;
 *  4. pengguna login → catat aktivitas sesi (maks. 1x per menit) dan akhiri sesi yang dicabut Admin / akun diblokir.
 */
class SecurityFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!Keamanan::ready()) {
            return null;   // tabel keamanan belum dibuat
        }
        $ip = (string) $request->getIPAddress();

        if (Keamanan::ipBlocked($ip)) {
            return service('response')->setStatusCode(403)->setBody(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Akses ditolak</title></head>'
                . '<body style="font-family:system-ui,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;background:#f8fafc;color:#1e293b">'
                . '<div style="text-align:center;padding:24px"><h1 style="font-size:1.4rem;margin:0 0 8px">Akses ditolak</h1>'
                . '<p style="margin:0;color:#64748b">Alamat IP Anda diblokir. Hubungi Admin bila ini keliru.</p></div></body></html>');
        }

        $path = trim($request->getUri()->getPath(), '/');
        $path = preg_replace('#^index\.php/?#', '', $path);
        if (strtolower($request->getMethod()) === 'post' && strtolower($path) === 'login') {
            $wait = Keamanan::loginLocked($ip, (string) $request->getPost('login'));
            if ($wait > 0) {
                return redirect()->back()->withInput()->with('error', "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$wait} menit.");
            }
            return null;
        }

        $session = session();
        $uid = (int) $session->get('logged_in');
        if ($uid > 0 && strtolower($path) === 'logout') {
            Keamanan::ended((string) $session->get('_sec_sid'));   // sebelum Myth Auth menghapus data sesi
            return null;
        }
        if ($uid > 0) {
            $msg = Keamanan::touch($uid, $ip, (string) $request->getUserAgent(), '/' . mb_substr($path, 0, 250));
            if ($msg !== null) {
                // Akhiri login (sesi baru tetap dipakai untuk pesan di halaman login)
                $session->regenerate(true);
                $session->remove(['logged_in', '_sec_touch', '_sec_sid']);
                helper('cookie');
                delete_cookie('remember');
                return redirect()->to('/login')->with('error', $msg);
            }
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
