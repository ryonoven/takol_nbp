<?php

namespace App\Controllers;

use App\Models\M_infobpr;
use App\Models\M_periodeti;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Ringkasan Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS untuk periode aktif.
 * Periode aktif (session 'active_periode') harus periode TI milik BPR user; selain itu kembali ke halaman periode.
 * Formulir laporan akan ditambahkan pada halaman ini.
 */
class Showti extends Controller
{
    protected $auth;
    protected ?string $userKodebpr = null;

    public function __construct()
    {
        $this->auth = service('authentication');
        if ($this->auth->check()) {
            $this->userKodebpr = (new M_user())->find($this->auth->id())['kodebpr'] ?? null;
        }
    }

    /** Periode TI aktif milik BPR user, atau redirect. */
    private function periode(): array|RedirectResponse
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        $p = $this->userKodebpr && session('active_periode')
            ? (new M_periodeti())->where(['id' => (int) session('active_periode'), 'kodebpr' => $this->userKodebpr])->first()
            : null;
        return $p ?: redirect()->to('/periodeti')->with('error', 'Silakan pilih periode Laporan Penyelenggaraan TI terlebih dahulu.');
    }

    public function index()
    {
        $p = $this->periode();
        if ($p instanceof RedirectResponse) {
            return $p;
        }
        $data = [
            'judul' => M_periodeti::JUDUL_PENDEK,
            'judulLengkap' => M_periodeti::JUDUL,
            'periode' => $p,
            'namabpr' => (new M_infobpr())->getBprByKode($this->userKodebpr)['namabpr'] ?? '',
        ];
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporanti/showti', $data)
            . view('templates/v_footer');
    }
}
