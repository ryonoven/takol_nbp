<?php

namespace App\Controllers;

use App\Models\M_monitoring;
use CodeIgniter\Controller;
use Myth\Auth\Config\Services as AuthServices;

/**
 * Monitoring pelaporan seluruh BPR (khusus admin): Laporan Tahunan, Semesteran, SAF.
 *   GET monitoring?jenis=tahunan&tahun=2025[&refresh=1]          dashboard
 *   GET monitoring?jenis=semesteran|saf&periode=2026-1           (tahun-semester)
 *   GET monitoring/csv?...                                       unduh rekap CSV (parameter sama)
 * Data di-cache 60 detik per jenis + periode; tombol "Muat ulang" memaksa hitung ulang.
 */
class Monitoring extends Controller
{
    private const CACHE_TTL = 60;

    protected $auth;
    protected $model;

    public function __construct()
    {
        $this->auth = service('authentication');
        $this->model = new M_monitoring();
    }

    /** Hanya admin; selain itu redirect / 404. */
    private function guard()
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!AuthServices::authorization()->inGroup('admin', (int) $this->auth->id())) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return null;
    }

    /**
     * Jenis + periode terpilih (valid): [jenis, key periode, daftar periode [key => label], judul].
     * Tahunan: key = tahun; semesteran/saf: key = "tahun-semester".
     */
    private function pilihan(): array
    {
        $jenis = (string) $this->request->getGet('jenis');
        $jenis = isset(M_monitoring::JENIS[$jenis]) ? $jenis : 'tahunan';
        if (in_array($jenis, M_monitoring::TAHUNAN_JENIS, true)) {
            $list = [];
            foreach ($this->model->tahunList($jenis) as $t) {
                $list[(string) $t] = 'Tahun ' . $t;
            }
            $req = (string) (int) $this->request->getGet('tahun');
            $key = isset($list[$req]) ? $req : (string) (array_key_first($list) ?? (int) date('Y') - 1);
            $title = M_monitoring::JENIS[$jenis][0] . ' ' . $key;
        } else {
            $list = array_column($this->model->semesterList($jenis), 'label', 'key');
            $req = (string) $this->request->getGet('periode');
            $key = isset($list[$req]) ? $req : (string) (array_key_first($list) ?? date('Y') . '-1');
            [$t, $s] = array_map('intval', explode('-', $key) + [1 => 1]);
            $title = M_monitoring::JENIS[$jenis][0] . ' ' . $t . ' Semester ' . $s;
        }
        return [$jenis, $key, $list, $title];
    }

    private function data(string $jenis, string $key, bool $refresh = false): array
    {
        $ck = 'monitoring_' . $jenis . '_' . preg_replace('/[^0-9-]/', '', $key);
        $cache = service('cache');
        if (!$refresh && ($d = $cache->get($ck))) {
            return $d;
        }
        [$t, $s] = array_map('intval', explode('-', $key) + [1 => 1]);
        $d = match ($jenis) {
            'semesteran' => $this->model->semesteran($t, $s),
            'saf' => $this->model->saf($t, $s),
            'ti' => $this->model->ti($t),
            default => $this->model->tahunan($t),
        };
        $cache->save($ck, $d, self::CACHE_TTL);
        return $d;
    }

    /** Query string jenis + periode untuk tautan. */
    private static function qs(string $jenis, string $key): string
    {
        return 'jenis=' . $jenis . '&' . (in_array($jenis, M_monitoring::TAHUNAN_JENIS, true) ? 'tahun=' : 'periode=') . rawurlencode($key);
    }

    public function index()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$jenis, $key, $list, $title] = $this->pilihan();

        $data = [
            'judul' => 'Monitoring Pelaporan',
            'jenis' => $jenis,
            'jenisList' => array_map(static fn($j) => $j[0], M_monitoring::JENIS),
            'key' => $key,
            'list' => $list,
            'title' => $title,
            'qs' => self::qs($jenis, $key),
            'mon' => $this->data($jenis, $key, (bool) $this->request->getGet('refresh')),
        ];

        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('admin/monitoring', $data)
            . view('templates/v_footer');
    }

    /** Rekap CSV (dibuka di Excel; pemisah titik koma). */
    public function csv()
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$jenis, $key, , $title] = $this->pilihan();
        $mon = $this->data($jenis, $key);
        $label = ['none' => 'Belum diisi', 'draft' => 'Draf', 'komut' => 'Disetujui Komut', 'ok' => 'Selesai', 'skip' => 'Tidak ada data'];
        $statusLabel = ['noperiode' => 'Belum membuat periode', 'notstarted' => 'Belum mulai', 'progress' => 'Dalam proses', 'ready' => $mon['readyLabel'] ?? 'Siap export'];

        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
        fputcsv($fh, [$title], ';');
        fputcsv($fh, array_merge(['Kode BPR', 'Nama BPR', 'Sandi', 'Periode', 'Status', 'Progres (%)'], array_column($mon['sections'], 'name')), ';');
        foreach ($mon['bprs'] as $b) {
            $cells = array_map(static fn($c) => $label[$c['st']] . ($c['note'] !== '' ? ' (' . $c['note'] . ')' : ''), $b['cells']);
            if (!$b['periode']) {
                $cells = array_fill(0, count($mon['sections']), '-');
            }
            fputcsv($fh, array_merge([
                "'" . $b['kodebpr'], $b['nama'], $b['sandi'],
                $b['periode']['label'] ?? '-',
                $statusLabel[$b['status']], $b['percent'],
            ], $cells), ';');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="monitoring-laporan-' . $jenis . '-' . preg_replace('/[^0-9-]/', '', $key) . '.csv"')
            ->setBody($csv);
    }
}
