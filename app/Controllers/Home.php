<?php

namespace App\Controllers;

use App\Libraries\MaturitasSiber;
use App\Models\M_infobpr;
use App\Models\M_komentar;
use App\Models\M_showtahunan;

class Home extends BaseController
{
    private const CACHE_TTL = 300;

    protected $auth;

    public function __construct()
    {
        $this->auth = service('authentication');
    }

    public function index()
    {
        if (!$this->auth->check()) {
            $redirectURL = session('redirect_url') ?? '/login';
            unset($_SESSION['redirect_url']);
            return redirect()->to($redirectURL);
        }

        $userId = (int) $this->auth->id();
        $user = db_connect()->table('users')->select('fullname, username, kodebpr')->where('id', $userId)->get()->getRowArray() ?? [];
        $kodebpr = (string) ($user['kodebpr'] ?? '');

        $ck = 'home_' . preg_replace('/[^A-Za-z0-9_]/', '', $kodebpr);
        $summary = $kodebpr !== ''
            ? cache()->remember($ck, self::CACHE_TTL, fn() => $this->summary($kodebpr))
            : $this->summary('');
        if (($summary['progressAll']['ti']['ms'] ?? 0) !== 4) {   // cache versi lama (sebelum progres Penilaian Maturitas Siber)
            $summary = $this->summary($kodebpr);
            if ($kodebpr !== '') {
                cache()->save($ck, $summary, self::CACHE_TTL);
            }
        }

        $tahunan = $summary['periodes']['tahunan']['latest'] ?? null;
        $unread = ($kodebpr !== '' && $tahunan)
            ? array_sum((new M_komentar())->unreadCounts($kodebpr, (int) $tahunan['id'], $userId, M_komentar::GROUP_TAHUNAN))
            : 0;

        $data = [
            'judul' => 'Dashboard',
            'nama' => trim((string) ($user['fullname'] ?: ($user['username'] ?? ''))),
            'unreadComments' => $unread,
        ] + $summary;

        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Home/index', $data)
            . view('templates/v_footer');
    }

    /** Ringkasan BPR. */
    private function summary(string $kodebpr): array
    {
        $db = db_connect();
        $bpr = $kodebpr !== '' ? ($db->table('infobpr')->where('kodebpr', $kodebpr)->get()->getRowArray() ?? []) : [];

        // Kelengkapan profil: sama persis dengan indikator di halaman Informasi BPR
        $profil = M_infobpr::completeness($bpr, $kodebpr);

        // Periode per jenis laporan: jumlah + periode terbaru
        $periodes = [];
        foreach (['semesteran' => 'periode_semesteran', 'tahunan' => 'periode_tahunan', 'saf' => 'periode_saf', 'ti' => 'periode_ti'] as $key => $table) {
            $hasSemester = !in_array($key, ['tahunan', 'ti'], true);
            $rows = $kodebpr !== '' && $db->tableExists($table) ? $db->table($table)
                ->select('id, tahun' . ($hasSemester ? ', semester' : ''))
                ->where('kodebpr', $kodebpr)
                ->orderBy('tahun', 'DESC')->orderBy($hasSemester ? 'semester' : 'id', 'DESC')
                ->get()->getResultArray() : [];
            $periodes[$key] = ['count' => count($rows), 'latest' => $rows[0] ?? null];
        }

        // Progres approval laporan tahunan terbaru (Direktur Utama)
        $progress = ['done' => 0, 'total' => 0, 'tahun' => null, 'pending' => []];
        $all = [];
        if ($latest = $periodes['tahunan']['latest']) {
            $sections = array_filter((new M_showtahunan())->getSections($kodebpr, (int) $latest['id']), static fn($s) => $s['table']);
            $progress = [
                'done' => count(array_filter($sections, static fn($s) => $s['approved'])),
                'total' => count($sections),
                'tahun' => $latest['tahun'],
                'pending' => array_values(array_column(array_filter($sections, static fn($s) => !$s['approved']), 'name')),
            ];
        }
        $all['tahunan'] = $progress + ['label' => $latest ? 'Tahun ' . $latest['tahun'] : null,
            'lead' => 'menunggu persetujuan Direktur Utama:', 'doneText' => 'Semua bagian sudah disetujui. Siap di-export.'];

        // Laporan Semesteran terbaru: aturan sama dengan halaman Pelaporan Semesteran (persetujuan + kelengkapan SA Tata Kelola)
        $all['semesteran'] = ['done' => 0, 'total' => 0, 'label' => null, 'pending' => []];
        if (($l = $periodes['semesteran']['latest']) && ($p = $db->table('periode_semesteran')->where('id', (int) $l['id'])->get()->getRowArray())) {
            try {
                $st = \App\Controllers\Showsemesteran::status($kodebpr, (int) $p['id'], $p);
                $done = $total = 0;
                $pending = [];
                foreach ($st['reports'] as $r) {
                    $done += $r['done'];
                    $total += $r['total'];
                    if (!$r['approved']) {
                        $pending[] = $r['name'] . ' (' . $r['done'] . '/' . $r['total'] . ')';
                    }
                }
                foreach ($st['checks'] as [$label, $ok]) {
                    $done += $ok ? 1 : 0;
                    $total++;
                    if (!$ok) {
                        $pending[] = $label;
                    }
                }
                $all['semesteran'] = ['done' => $done, 'total' => $total, 'pending' => $pending, 'label' => 'Semester ' . (int) $p['semester'] . ' ' . $p['tahun'],
                    'lead' => 'belum disetujui / belum lengkap:', 'doneText' => 'Semua laporan sudah disetujui dan lengkap. Siap di-export.'];
            } catch (\Throwable $e) {
                log_message('error', 'Home semesteran: ' . $e->getMessage());
            }
        }

        // Laporan SAF terbaru: aturan sama dengan halaman Pelaporan SAF
        // Laporan TI terbaru: Penilaian Maturitas Keamanan Siber — tiap domain lengkap & disetujui Direktur Utama
        $l = $periodes['ti']['latest'];
        $all['ti'] = ['done' => 0, 'total' => 0, 'label' => $l ? 'Tahun ' . $l['tahun'] : null, 'pending' => [], 'ms' => 4,
            'note' => 'penilaian maturitas belum dapat dihitung.'];
        if ($l && MaturitasSiber::data()['error'] === '' && MaturitasSiber::tablesReady()) {
            try {
                $st = MaturitasSiber::status($kodebpr, (int) $l['id']);
                $pending = [];
                foreach ($st['domains'] as $d) {
                    if (!$d['approved']) {
                        $pending[] = 'Domain ' . $d['no'] . ' ' . $d['name'] . ($d['complete'] ? ' — menunggu persetujuan Direktur Utama' : ' (' . $d['rated'] . '/' . $d['total'] . ' dinilai)');
                    }
                }
                if (!MaturitasSiber::ttdReady(MaturitasSiber::ttd($kodebpr, (int) $l['id']))) {
                    $pending[] = 'Lembar persetujuan & penandatanganan';
                }
                $total = count($st['domains']) + 1;
                $all['ti'] = ['done' => $total - count($pending), 'total' => $total, 'pending' => $pending, 'label' => 'Tahun ' . $l['tahun'], 'ms' => 4,
                    'lead' => 'Penilaian Maturitas Keamanan Siber belum lengkap / belum disetujui:',
                    'doneText' => 'Seluruh domain disetujui Direktur Utama dan lembar persetujuan lengkap (peringkat komposit ' . $st['peringkat'] . ').'];
            } catch (\Throwable $e) {
                log_message('error', 'Home TI: ' . $e->getMessage());
            }
        }

        $all['saf'] = ['done' => 0, 'total' => 0, 'label' => null, 'pending' => []];
        if (($l = $periodes['saf']['latest']) && ($p = $db->table('periode_saf')->where('id', (int) $l['id'])->get()->getRowArray())) {
            try {
                $st = \App\Controllers\Showsaf::statusFor($kodebpr, $p);
                $short = ['Penerapansafst' => 'Penerapan SAF', 'Laporanpdfsaf' => 'Laporan Deskripsi Fraud'];
                $pending = [];
                foreach ($st['sections'] as $s) {
                    if (!$s['done']) {
                        $wait = array_column(array_filter($s['levels'], static fn($lv) => !$lv['ok']), 'label');
                        $pending[] = ($short[$s['key']] ?? $s['name']) . ($s['hasData'] ? ($wait ? ' — menunggu ' . implode(', ', $wait) : '') : ' — belum diisi');
                    }
                }
                $jenis = \App\Controllers\Periodesaf::JENIS_LAPORAN[$p['jenispelaporan']][0] ?? $p['jenispelaporan'];
                $all['saf'] = ['done' => count($st['sections']) - count($pending), 'total' => count($st['sections']), 'pending' => $pending,
                    'label' => ($p['jenispelaporan'] === 'SAFTS' ? '' : $jenis . ' · ') . 'Semester ' . (int) $p['semester'] . ' ' . $p['tahun'],
                    'lead' => 'belum disetujui / belum diisi:', 'doneText' => 'Semua bagian sudah disetujui. Siap di-export.'];
            } catch (\Throwable $e) {
                log_message('error', 'Home SAF: ' . $e->getMessage());
            }
        }

        return [
            'bpr' => ['namabpr' => $bpr['namabpr'] ?? null, 'sandibpr' => $bpr['sandibpr'] ?? null],
            'profilPct' => $profil['pct'],
            'profilMissing' => $profil['missing'],
            // Jaringan Kantor (Informasi BPR): Kantor Cabang / Kantor Kas belum diisi & tidak ditandai "tidak memiliki"
            'kantorMissing' => $profil['kantor'],
            'profilTodo' => count($profil['missing']) + count($profil['kantor']),
            'periodes' => $periodes,
            'progress' => $progress,
            'progressAll' => $all,
        ];
    }
}
