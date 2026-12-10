<?php

namespace App\Controllers;

use App\Libraries\CoverDesign;
use App\Models\M_infobpr;
use App\Models\M_komentar;
use App\Models\M_periodesemesteran;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Pelaporan Semesteran — halaman ringkasan 5 laporan + export ZIP APOLO OJK.
 *
 *  - index          : status persetujuan setiap laporan (1 query UNION + 1 query ringkasan), komentar baru,
 *                     kelengkapan Self Assessment Tata Kelola. Tidak menulis database.
 *  - exportAllToZip : ZIP berisi 44 TXT + PDF (Profil Risiko, Lembar Persetujuan, Dir. YMF Kepatuhan, Audit Intern).
 *                     Ditolak di server bila syarat export belum terpenuhi. Data selalu milik BPR user login.
 *
 * Aturan persetujuan sama dengan halaman masing-masing laporan:
 *   Profil Risiko  : baris ringkasan risiko inheren is_approved (Reputasi & Stratejik hanya kategori A)
 *   Tata Kelola    : 12 faktor (baris ringkasan terbaru) is_approved
 *   Dir. YMF & Audit: seluruh baris setiap bagian accdir2 = 1
 *   TKS            : 4 faktor is_approved
 */
class Showsemesteran extends Controller
{
    /** key => [judul, halaman, ikon, label penyetuju] */
    private const REPORTS = [
        'profil' => ['Laporan Profil Risiko', 'Showprofilresiko', 'ic-risk', 'Direktur Utama'],
        'gcg' => ['Self Assessment Tata Kelola (GCG)', 'ShowFaktor', 'ic-gcg', 'Direktur Utama'],
        'dirymf' => ['Laporan Pokok Pelaksanaan Tugas Anggota Direksi yang Membawahkan Fungsi Kepatuhan', 'Showdirymf', 'ic-comply',
            'Direktur yang Membawahkan Fungsi Kepatuhan'],
        'audit' => ['Laporan Pelaksanaan dan Pokok Hasil Audit Intern', 'Showaudit', 'ic-audit', 'Direktur Utama'],
        'tks' => ['Laporan Tingkat Kesehatan BPR (TKS)', 'Showtks', 'ic-tks', 'Direktur Utama'],
    ];

    /** Profil risiko: key => [judul, tabel inheren, faktor1id ringkasan, hanya kategori A] */
    private const RISKS = [
        'kredit' => ['Risiko Kredit', 'risikokredit', 13, false],
        'operasional' => ['Risiko Operasional', 'risikooperasional', 48, false],
        'kepatuhan' => ['Risiko Kepatuhan', 'risikokepatuhan', 81, false],
        'likuiditas' => ['Risiko Likuiditas', 'likuiditasinheren', 115, false],
        'reputasi' => ['Risiko Reputasi', 'reputasiinheren', 148, true],
        'stratejik' => ['Risiko Stratejik', 'stratejikinheren', 179, true],
    ];

    /** TKS: key => [judul, tabel, halaman komentar] */
    private const TKS = [
        'profilrisiko' => ['Faktor Profil Risiko', 'tksprofilrisiko', 'Tksprofilrisiko'],
        'tatakelola' => ['Faktor Tata Kelola', 'tkstatakelola', 'Tkstatakelola'],
        'rentabilitas' => ['Faktor Rentabilitas', 'tksrentabilitas', 'Tksrentabilitas'],
        'permodalan' => ['Faktor Permodalan', 'tkspermodalan', 'Tkspermodalan'],
    ];

    /** Urutan isi ZIP (TXT) — tetap sama dengan versi sebelumnya. */
    private const EXPORTS = [
        ['Showprofilresiko', 'exporttxtlapprofrisk'],
        ['Showprofilresiko', 'exporttxtriskinheren'],
        ['Risikokredit', 'exporttxtrisikokredit'],
        ['Risikokreditkpmr', 'exporttxtrisikokreditkpmr'],
        ['Showprofilresiko', 'exporttxtoperasional'],
        ['Risikooperasional', 'exporttxtrisikooperasional'],
        ['Risikooperasionalkpmr', 'exporttxtrisikooperasionalkpmr'],
        ['Showprofilresiko', 'exporttxtkepatuhan'],
        ['Risikokepatuhan', 'exporttxtrisikokepatuhan'],
        ['Kepatuhankpmr', 'exporttxtrisikokepatuhankpmr'],
        ['Showprofilresiko', 'exporttxtlikuiditas'],
        ['Likuiditasinheren', 'exporttxtrisikolikuiditas'],
        ['Likuiditaskpmr', 'exporttxtrisikolikuiditaskpmr'],
        ['Showprofilresiko', 'exporttxtreputasi'],
        ['Reputasiinheren', 'exporttxtrisikoreputasiinheren'],
        ['Reputasikpmr', 'exporttxtrisikoreputasikpmr'],
        ['Showprofilresiko', 'exporttxtstratejik'],
        ['Stratejikinheren', 'exporttxtrisikostratejikinheren'],
        ['Stratejikkpmr', 'exporttxtrisikostratejikkpmr'],
        ['Faktor', 'exporttxtfaktor'],
        ['Faktor2', 'exporttxtfaktor2'],
        ['Faktor3', 'exporttxtfaktor3'],
        ['Faktor4', 'exporttxtfaktor4'],
        ['Faktor5', 'exporttxtfaktor5'],
        ['Faktor6', 'exporttxtfaktor6'],
        ['Faktor7', 'exporttxtfaktor7'],
        ['Faktor8', 'exporttxtfaktor8'],
        ['Faktor9', 'exporttxtfaktor9'],
        ['Faktor10', 'exporttxtfaktor10'],
        ['Faktor11', 'exporttxtfaktor11'],
        ['Faktor12', 'exporttxtfaktor12'],
        ['ShowFaktor', 'exporttxtshowfaktor'],
        ['Formasisdm', 'exporttxtformasisdm'],
        ['Ketentuanbpr', 'exporttxtketentuanbpr'],
        ['Sosialisasipelatihan', 'exporttxtsosialisasipelatihan'],
        ['Budayakepatuhan', 'exporttxtbudayakepatuhan'],
        ['Penyimpangankepatuhan', 'exporttxtpenyimpangankepatuhan'],
        ['Komitmenotoritas', 'exporttxtkomitmenotoritas'],
        ['Lingkupaudit', 'exporttxtlingkupaudit'],
        ['Temuanaudit', 'exporttxttemuanaudit'],
        ['Kesimpulanaudit', 'exporttxtkesimpulanaudit'],
        ['Rekomendasiaudit', 'exporttxtrekomendasiaudit'],
        ['Pemantauanaudit', 'exporttxtpemantauanaudit'],
        ['Showtks', 'exporttxttks'],
    ];

    private const PR_LABELS = [1 => 'Sangat Rendah', 2 => 'Rendah', 3 => 'Sedang', 4 => 'Tinggi', 5 => 'Sangat Tinggi'];

    protected $auth;
    protected ?string $userKodebpr = null;

    public function __construct()
    {
        $this->auth = service('authentication');
        if ($this->auth->check()) {
            $this->userKodebpr = (new M_user())->find($this->auth->id())['kodebpr'] ?? null;
        }
    }

    private function checkAuth(): ?RedirectResponse
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!session('active_periode')) {
            return redirect()->to('/periodesemesteran')->with('error', 'Silakan pilih periode aktif terlebih dahulu.');
        }
        if (!$this->userKodebpr) {
            return redirect()->to('/infobpr')->with('error', 'User tidak memiliki kode BPR yang valid.');
        }
        return null;
    }

    // ------------------------------------------------------------------ status

    /**
     * Status seluruh laporan + kelengkapan + syarat export.
     * @return array{reports: array, checks: array, canGenerate: bool, warnings: string[], gcgRow: ?array}
     */
    /** Status persetujuan & kelengkapan satu BPR + periode (dipakai juga Monitoring admin). */
    public static function status(string $kodebpr, int $periodeId, ?array $periode): array
    {
        $db = db_connect();
        $katA = strtoupper((string) ($periode['kategori'] ?? '')) === 'A';
        $risks = array_filter(self::RISKS, static fn($r) => $katA || !$r[3]);

        // ---- 1 query: seluruh status persetujuan (src, sub, n, ok, v)
        $sql = [];
        $bind = [];
        $add = static function (string $q, array $b) use (&$sql, &$bind) {
            $sql[] = $q;
            array_push($bind, ...$b);
        };
        foreach ($risks as $k => [, $table, $fid]) {
            $add("SELECT 'profil' AS src, '{$k}' AS sub, COUNT(*) AS n, MAX(x.ok) AS ok, NULL AS v FROM
                    (SELECT is_approved = 1 AS ok FROM {$table} WHERE faktor1id = ? AND kodebpr = ? AND periode_id = ? ORDER BY id LIMIT 1) x",
                [$fid, $kodebpr, $periodeId]);
        }
        foreach (ShowFaktor::FACTORS as $no => [, , $fid]) {
            $s = $no === 1 ? '' : (string) $no;
            $add("SELECT 'gcg', '{$no}', COUNT(*), MAX(x.ok), MAX(x.v) FROM
                    (SELECT is_approved = 1 AS ok, nfaktor{$s} AS v FROM nilaifaktor{$s} WHERE faktor{$no}id = ? AND kodebpr = ? AND periode_id = ?
                      ORDER BY created_at DESC, id DESC LIMIT 1) x",
                [$fid, $kodebpr, $periodeId]);
        }
        foreach (['dirymf' => Showdirymf::SECTIONS, 'audit' => Showaudit::SECTIONS] as $src => $sections) {
            foreach ($sections as $k => $s) {
                // Bagian dapat berisi banyak baris: disetujui bila SELURUH baris disetujui (sama dengan halaman ringkasan)
                $add("SELECT '{$src}', '{$k}', COUNT(*), SUM(accdir2 = 1), NULL FROM {$s[2]} WHERE kodebpr = ? AND periode_id = ?",
                    [$kodebpr, $periodeId]);
            }
        }
        foreach (self::TKS as $k => [, $table]) {
            $add("SELECT 'tks', '{$k}', COUNT(*), MAX(x.ok), NULL FROM
                    (SELECT is_approved = 1 AS ok FROM {$table} WHERE kodebpr = ? AND periode_id = ? ORDER BY id LIMIT 1) x",
                [$kodebpr, $periodeId]);
        }
        $rows = [];
        foreach ($db->query(implode(' UNION ALL ', $sql), $bind)->getResultArray() as $r) {
            $rows[$r['src']][$r['sub']] = $r;
        }

        // ---- 1 query: ringkasan tersimpan (nilai komposit Profil Risiko & TKS)
        $sum = $db->query(
            'SELECT (SELECT ntotalrisk FROM showprofilresiko WHERE kodebpr = ? AND periode_id = ? ORDER BY id LIMIT 1) AS pr,
                    (SELECT peringkatkomposittks FROM showtks WHERE kodebpr = ? AND periode_id = ? ORDER BY id LIMIT 1) AS tks',
            [$kodebpr, $periodeId, $kodebpr, $periodeId]
        )->getRowArray() ?? [];

        // ---- Tata Kelola: baris showfaktor (kesimpulan, lembar persetujuan, cover)
        $gcgRow = $db->table('showfaktor')->where(['kodebpr' => $kodebpr, 'periode_id' => $periodeId])
            ->orderBy('id', 'ASC')->get(1)->getRowArray() ?: null;

        // ---- susun per laporan
        $parts = [
            'profil' => array_map(static fn($r) => $r[0], $risks),
            'gcg' => array_map(static fn($f) => 'Faktor ' . $f, array_combine(array_keys(ShowFaktor::FACTORS), array_keys(ShowFaktor::FACTORS))),
            'dirymf' => array_map(static fn($s) => $s[0], Showdirymf::SECTIONS),
            'audit' => array_map(static fn($s) => $s[0], Showaudit::SECTIONS),
            'tks' => array_map(static fn($t) => $t[0], self::TKS),
        ];
        $gcgVals = [];
        foreach (ShowFaktor::FACTORS as $no => $f) {
            $v = $rows['gcg'][$no]['v'] ?? null;
            $gcgVals[$no] = ['v' => is_numeric($v) ? (int) $v : null];
        }
        $gcgNilai = ShowFaktor::composite($gcgVals);
        $prNilai = (int) ($sum['pr'] ?? 0);
        $tksNilai = (int) ($sum['tks'] ?? 0);
        $rating = [
            'profil' => $prNilai ? $prNilai . ' — ' . (self::PR_LABELS[$prNilai] ?? '') : null,
            'gcg' => $gcgNilai ? $gcgNilai . ' — ' . ShowFaktor::peringkat($gcgNilai) : null,
            'tks' => $tksNilai ? 'PK-' . $tksNilai : null,
        ];

        $reports = [];
        $pending = [];
        foreach (self::REPORTS as $key => [$name, $link, $icon, $approver]) {
            $done = 0;
            $filledN = 0;
            $missing = [];
            $states = [];
            foreach ($parts[$key] as $sub => $label) {
                $r = $rows[$key][$sub] ?? null;
                $n = (int) ($r['n'] ?? 0);
                $filledN += $n > 0 ? 1 : 0;
                if ($n > 0 && (int) $r['ok'] === $n) {
                    $done++;
                    $states[] = [$label, 'ok'];
                } else {
                    $missing[] = $label;
                    $states[] = [$label, $n > 0 ? 'draft' : 'none'];
                }
            }
            $total = count($parts[$key]);
            $reports[$key] = [
                'name' => $name, 'link' => $link, 'icon' => $icon, 'approver' => $approver,
                'done' => $done, 'total' => $total, 'approved' => $done === $total, 'missing' => $missing,
                'filled' => $filledN, 'parts' => $states,
                'rating' => $rating[$key] ?? null, 'comments' => 0,
            ];
            if ($done < $total) {
                $pending[] = $name;
            }
        }

        // ---- kelengkapan Self Assessment Tata Kelola (syarat export)
        $filled = static fn(array $keys) => !array_filter($keys, static fn($k) => trim((string) ($gcgRow[$k] ?? '')) === ''
            || (string) $gcgRow[$k] === '0000-00-00');
        $cover = (string) ($gcgRow['cover'] ?? '');
        $c = CoverDesign::parseCustom($cover);
        $checks = [
            'kesimpulan' => ['Kesimpulan & faktor positif/negatif Tata Kelola', $filled(array_keys(ShowFaktor::TEXTS))],
            'ttd' => ['Lembar persetujuan (Direktur Utama, Komisaris Utama, tanggal, lokasi)', $filled(array_keys(ShowFaktor::TTD))],
            'cover' => ['Cover laporan dipilih', isset(CoverDesign::templates()[$cover])
                || ($c && $c[0] === $kodebpr && is_file(CoverDesign::customDir($c[0]) . $c[1]))],
        ];

        $warnings = [];
        if ($pending) {
            $warnings[] = 'Persetujuan belum lengkap: ' . implode('; ', $pending) . '.';
        }
        $incomplete = array_column(array_filter($checks, static fn($ch) => !$ch[1]), 0);
        if ($incomplete) {
            $warnings[] = 'Self Assessment Tata Kelola belum lengkap: ' . implode('; ', $incomplete) . '.';
        }

        return ['reports' => $reports, 'checks' => $checks, 'canGenerate' => !$warnings, 'warnings' => $warnings,
            'gcgRow' => $gcgRow, 'gcgNilai' => $gcgNilai];
    }

    // ------------------------------------------------------------------ halaman

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $periodeId = (int) session('active_periode');
        $periode = (new M_periodesemesteran())->find($periodeId);
        $st = $this->status($this->userKodebpr, $periodeId, $periode);

        // Komentar belum dibaca per laporan (Dir. YMF, Audit, TKS) — satu query
        $pages = ['dirymf' => array_keys(array_diff_key(Showdirymf::NAV, ['Showdirymf' => 1])),
            'audit' => array_keys(array_diff_key(Showaudit::NAV, ['Showaudit' => 1])),
            'tks' => array_column(self::TKS, 2)];
        $unread = (new M_komentar())->unreadCounts($this->userKodebpr, $periodeId, (int) $this->auth->id(), array_merge(...array_values($pages)));
        foreach ($pages as $key => $list) {
            $st['reports'][$key]['comments'] = array_sum(array_intersect_key($unread, array_flip($list)));
        }

        $sem = (string) ($periode['semester'] ?? '');
        $data = [
            'judul' => 'Pelaporan Semesteran',
            'namabpr' => (new M_infobpr())->getBprByKode($this->userKodebpr)['namabpr'] ?? null,
            'periodeLabel' => 'Semester ' . (['ganjil' => '1', 'genap' => '2'][strtolower($sem)] ?? $sem) . ' Tahun ' . ($periode['tahun'] ?? '-'),
        ] + $st;

        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporansemester/showsemesteran', $data)
            . view('templates/v_footer');
    }

    // ------------------------------------------------------------------ export ZIP

    private function addExport(\ZipArchive $zip, string $controller, string $method): void
    {
        $fqcn = 'App\\Controllers\\' . $controller;
        if (!class_exists($fqcn) || !method_exists($fqcn, $method)) {
            log_message('warning', "Showsemesteran ZIP: {$fqcn}::{$method} tidak ditemukan.");
            return;
        }
        $flashBefore = array_keys(session()->getFlashdata() ?? []);
        try {
            $c = new $fqcn();
            $c->initController(service('request'), Services::response(null, false), service('logger'));
            ob_start();
            try {
                $result = $c->$method();
            } finally {
                $buffered = (string) ob_get_clean();
            }
            if ($result instanceof RedirectResponse) {
                session()->remove(array_diff(array_keys(session()->getFlashdata() ?? []), $flashBefore));
                log_message('warning', "Showsemesteran ZIP: {$controller}::{$method} dilewati (redirect).");
                return;
            }
            $content = $buffered;
            $fileName = strtolower($controller) . '_' . strtolower($method) . '.txt';
            if ($result instanceof ResponseInterface) {
                $content = (string) $result->getBody();
                if (preg_match('/filename=["\']?([^"\';\s]+)["\']?/i', $result->getHeaderLine('Content-Disposition'), $m)) {
                    $fileName = $m[1];
                }
            }
            if ($content !== '') {
                $zip->addFromString($fileName, $content);
            }
        } catch (\Throwable $e) {
            log_message('error', "Showsemesteran ZIP [{$controller}::{$method}]: " . $e->getMessage());
        }
    }

    private static function addPdf(\ZipArchive $zip, string $path, string $name): void
    {
        if ($path !== '' && is_file($path) && ($pdf = (string) file_get_contents($path)) !== '' && strncmp($pdf, '%PDF', 4) === 0) {
            $zip->addFromString($name, $pdf);
        }
    }

    public function exportAllToZip()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $kodebpr = $this->userKodebpr;
        $periodeId = (int) session('active_periode');
        $periode = (new M_periodesemesteran())->find($periodeId) ?? [];
        $st = $this->status($kodebpr, $periodeId, $periode);
        if (!$st['canGenerate']) {
            return redirect()->to(base_url('Showsemesteran'))->with('err', 'ZIP belum dapat dibuat. ' . implode(' ', $st['warnings']));
        }

        // Nilai komposit Tata Kelola yang dibaca TXT 1000 selalu sesuai nilai faktor terbaru (tulis hanya bila berbeda)
        $gcg = $st['gcgRow'];
        $peringkat = ShowFaktor::peringkat($st['gcgNilai']);
        if ((string) $gcg['nilaikomposit'] !== (string) $st['gcgNilai'] || $gcg['peringkatkomposit'] !== $peringkat) {
            db_connect()->table('showfaktor')->where('id', $gcg['id'])->update(['nilaikomposit' => (string) $st['gcgNilai'], 'peringkatkomposit' => $peringkat]);
        }

        // ±44 TXT + 4 PDF bisa melewati batas default 30 detik.
        @set_time_limit(300);
        ignore_user_abort(true);

        $infobpr = new M_infobpr();
        $bpr = $infobpr->getBprByKode($kodebpr) ?? [];
        $namaBpr = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9\s]/', '', $bpr['namabpr'] ?? 'BPR')));
        $tgl = !empty($gcg['tanggal']) ? \DateTime::createFromFormat('Y-m-d', substr((string) $gcg['tanggal'], 0, 10)) : false;
        $zipFileName = 'NBPSIMPEL - Laporan Semester - ' . $namaBpr . ' (' . ($tgl ? $tgl->format('d-m-Y') : date('d-m-Y')) . ').zip';

        $zipFilePath = tempnam(sys_get_temp_dir(), 'sem');
        $zip = new \ZipArchive();
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->to(base_url('Showsemesteran'))->with('err', 'Gagal membuat file ZIP.');
        }

        // 1. TXT seluruh laporan
        foreach (self::EXPORTS as [$controller, $method]) {
            $this->addExport($zip, $controller, $method);
        }

        // 2. PDF — nama berkas TKSBPRKS-{kode}-{jenis}-S-{tanggal}-{sandi}-01.pdf
        $sandi = $infobpr->getDataByKodebpr($kodebpr)[0]['sandibpr'] ?? '';
        $tahun = $periode['tahun'] ?? date('Y');
        $sem = strtolower((string) ($periode['semester'] ?? ''));
        $tanggal = ($sem === 'ganjil' || $sem === '1') ? "{$tahun}0630" : "{$tahun}1231";
        $pdfName = static fn(string $kode) => "TKSBPRKS-{$kode}-{$periode['jenispelaporan']}-S-{$tanggal}-{$sandi}-01.pdf";

        try {
            $bytes = (new \App\Libraries\LaporanProfilRisikoPdf())->generate($kodebpr, $periodeId);
            if (!empty($bytes)) {
                $zip->addFromString($pdfName('0001'), $bytes);
            }
        } catch (\Throwable $e) {
            log_message('error', '[Showsemesteran ZIP] PDF Laporan Profil Risiko: ' . $e->getMessage());
        }
        $fileOf = static function (string $table, string $col) use ($kodebpr, $periodeId): string {
            $row = db_connect()->table($table)->select($col)->where(['kodebpr' => $kodebpr, 'periode_id' => $periodeId])
                ->orderBy('id', 'ASC')->get(1)->getRowArray();
            return basename((string) ($row[$col] ?? ''));
        };
        $f = basename((string) ($gcg['pdf3_filename'] ?? ''));
        self::addPdf($zip, $f !== '' ? WRITEPATH . 'uploads/' . $f : '', $pdfName('1013'));
        $f = $fileOf('showdirymf', 'pdfdir_filename');
        self::addPdf($zip, $f !== '' ? WRITEPATH . 'uploads/pdf_dirymf/' . $f : '', $pdfName('2006'));
        $f = $fileOf('showaudit', 'pdfaudit_filename');
        self::addPdf($zip, $f !== '' ? WRITEPATH . 'uploads/pdf_auditinternal/' . $f : '', $pdfName('3005'));

        $count = $zip->numFiles;
        $zip->close();
        $content = $count > 0 ? (string) file_get_contents($zipFilePath) : '';
        @unlink($zipFilePath);
        if ($content === '') {
            return redirect()->to(base_url('Showsemesteran'))->with('err', 'Tidak ada file yang dapat dimasukkan ke ZIP.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/zip')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $zipFileName . '"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setBody($content);
    }
}
