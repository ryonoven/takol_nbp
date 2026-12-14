<?php

namespace App\Controllers;

use App\Libraries\MaturitasSiber as MS;
use App\Models\M_infobpr;
use App\Models\M_periodeti;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Ringkasan Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS untuk periode aktif.
 * Periode aktif (session 'active_periode') harus periode TI milik BPR user; selain itu kembali ke halaman periode.
 * Berisi ringkasan Penilaian Maturitas Keamanan Siber (domain, nilai & peringkat komposit, status persetujuan
 * Direktur Utama per domain — persetujuan diberikan di halaman domain, Maturitassiber::approve) dan PDF laporan.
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
            'ms' => MS::data(),
            'msReady' => MS::tablesReady(),
            'st' => MS::status((string) $this->userKodebpr, (int) $p['id']),
        ];
        $kb = (string) $this->userKodebpr;
        $data['ttd'] = $data['msReady'] ? MS::ttd($kb, (int) $p['id']) : ['tempat' => '', 'tanggal' => '', 'signers' => [], 'updated_at' => ''];
        $data['ttdReady'] = MS::ttdReady($data['ttd']);
        $groups = array_column(model(\Myth\Auth\Models\GroupModel::class)->getGroupsForUser((int) $this->auth->id()), 'name');   // cache Myth
        $data['canEdit'] = (bool) array_intersect(['pe', 'admin'], $groups);
        // Usulan penandatangan (Direksi) dari Data Pengurus laporan tahunan terbaru — hanya untuk PE/Admin
        $data['pengurus'] = [];
        if ($data['canEdit'] && $data['msReady']) {
            // Satu query: Direksi dari periode tahunan terbaru yang memiliki data pengurus
            $pid0 = null;
            foreach (db_connect()->table('datapengurus d')->select('d.nama, d.jabatan, d.periode_id')
                ->join('periode_tahunan p', 'p.id = d.periode_id')
                ->where(['d.kodebpr' => $kb, 'p.kodebpr' => $kb])->like('d.jabatan', 'direktur')
                ->orderBy('p.tahun', 'DESC')->orderBy('p.id', 'DESC')->orderBy('d.urutan', 'ASC')->orderBy('d.id', 'ASC')
                ->limit(40)->get()->getResultArray() as $r) {
                $pid0 ??= (int) $r['periode_id'];
                if ((int) $r['periode_id'] !== $pid0 || count($data['pengurus']) >= MS::MAX_SIGNERS) {
                    break;
                }
                $data['pengurus'][] = [trim((string) $r['nama']), trim((string) $r['jabatan'])];
            }
            if ($data['pengurus']) {
                // Direktur Utama lebih dulu
                usort($data['pengurus'], static fn($a, $b) => (int) !preg_match('/utama|presiden/i', $a[1]) <=> (int) !preg_match('/utama|presiden/i', $b[1]));
            }
        }
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporanti/showti', $data)
            . view('templates/v_footer');
    }
}
