<?php

namespace App\Controllers;

use App\Models\M_infobpr;
use App\Models\M_periodetahunan;
use App\Models\M_showtahunan;
use App\Models\M_showtransparansi;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;

class Showtahunan extends Controller
{
    protected $showtahunanModel;
    protected $periodeModel;
    protected $infobprModel;
    protected $auth;
    protected $userKodebpr;

    private const EXPORTS = [
        'Riwayatbpr'             => ['exporttxt'],
        'Penjelasannpl'          => ['exporttxtnpl'],
        'Usahasignifikan'        => ['pdf'],
        'Kebijaksanaanmanathn'   => ['pdf'],
        'Bidusahathn'            => ['exporttxt'],
        'Titahunan'              => ['pdf'],
        'Perkembanganpasar'      => ['pdf'],
        'Kerjasamabpr'           => ['exporttxt'],
        'Kegiatanpengembangan'   => ['exporttxt'],
        'Laporanakuntan'         => ['pdf'],
        'Suratpernyataandireksi' => ['pdf'],
        'Dokumenpendukung'       => ['exportpdf'], 
    ];

    public function __construct()
    {
        $this->showtahunanModel = new M_showtahunan();
        $this->periodeModel = new M_periodetahunan();
        $this->infobprModel = new M_infobpr();
        $this->auth = service('authentication');

        $this->userKodebpr = null;
        if ($this->auth->check()) {
            $user = (new M_user())->find($this->auth->id());
            $this->userKodebpr = $user['kodebpr'] ?? null;
        }
    }

    private function checkAuth(): ?RedirectResponse
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!session('active_periode')) {
            return redirect()->to('/periodetahunan')->with('error', 'Silakan pilih periode aktif terlebih dahulu.');
        }
        if (!$this->userKodebpr) {
            return redirect()->back()->with('error', 'User tidak memiliki kode BPR yang valid.');
        }
        return null;
    }

    /**
     * Bagian syarat export ZIP (TXT APOLO OJK): A0301, A0304, A0305, A0400, A0502, A0503, A0504, A0506, A05072,
     * C0100, D0000, E0100–E1100 (seluruh formulir Transparansi Tata Kelola) dan F0000.
     */
    private const ZIP_SECTIONS = [
        'Riwayatbpr', 'Penjelasannpl', 'Usahasignifikan', 'Kebijaksanaanmanathn', 'Bidusahathn', 'Titahunan', 'Perkembanganpasar',
        'Kerjasamabpr', 'Kegiatanpengembangan', 'Laporanakuntan', 'Suratpernyataandireksi', 'Showtransparansi', 'Dokumenpendukung',
    ];

    /**
     * Status export: [sections, zipPending, pdfPending] — nama bagian yang belum terisi & disetujui.
     *  - ZIP (TXT APOLO): seluruh bagian ZIP_SECTIONS.
     *  - PDF Laporan Tahunan: seluruh bagian LAINNYA (Kata Pengantar, A0101, A0102, A0200, A0302, A0303, A0501, A0505, A05071, B0100–B0500).
     */
    private function exportStatus(string $kodebpr, int $periodeId): array
    {
        $sections = $this->showtahunanModel->getSections($kodebpr, $periodeId);
        $zip = $pdf = [];
        foreach ($sections as $s) {
            if (!$s['table'] || ($s['filled'] && $s['approved'])) {
                continue;
            }
            if (in_array($s['link'], self::ZIP_SECTIONS, true)) {
                $zip[] = $s['name'];
            } else {
                $pdf[] = $s['name'];
            }
        }
        return [$sections, $zip, $pdf];
    }

    private function addExport(\ZipArchive $zip, string $controller, string $method): void
    {
        try {
            $r = \App\Libraries\BukuTahunan::capture($controller, $method);
            if (!$r) {
                log_message('warning', "Showtahunan ZIP: {$controller}::{$method} dilewati (tidak ada file).");
                return;
            }
            [$content, $fileName] = $r;
            if ($fileName === '') {
                $ext = strncmp($content, '%PDF', 4) === 0 ? 'pdf' : 'txt';
                $fileName = strtolower($controller) . '.' . $ext;
            }
            if ($zip->locateName($fileName) !== false) {
                $fileName = strtolower($controller) . '_' . $fileName;
            }
            $zip->addFromString($fileName, $content);
        } catch (\Throwable $e) {
            log_message('error', "Showtahunan ZIP [{$controller}::{$method}]: " . $e->getMessage());
        }
    }

    public function index()
    {
        if ($redirect = $this->checkAuth()) {
            return $redirect;
        }

        $periodeId = (int) session('active_periode');
        [$sections, $zipPending, $pdfPending] = $this->exportStatus($this->userKodebpr, $periodeId);

        $data = [
            'judul' => 'Pelaporan Tahunan',
            'namabpr' => $this->infobprModel->getBprByKode($this->userKodebpr)['namabpr'] ?? null,
            'periode_tahun' => $this->periodeModel->find($periodeId)['tahun'] ?? 'N/A',
            'sections' => $sections,
            'zipPending' => $zipPending,
            'pdfPending' => $pdfPending,
            // Kartu cover PDF (pilih: PE/Admin)
            'cover' => Covertahunan::cardData($this->userKodebpr, $periodeId,
                service('authorization')->inGroup('pe', (int) $this->auth->id()) || service('authorization')->inGroup('admin', (int) $this->auth->id())),
            // Komentar belum dibaca per kartu (satu query untuk semua halaman)
            'unreadComments' => (new \App\Models\M_komentar())->unreadCounts(
                $this->userKodebpr, $periodeId, (int) $this->auth->id(), \App\Models\M_komentar::GROUP_TAHUNAN
            ),
        ];

        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view('Laporantahunan/showtahunan', $data)
            . view('templates/v_footer');
    }

    /** ZIP berisi TXT & PDF seluruh bagian laporan tahunan + seluruh TXT Laporan Transparansi. */
    public function exportAllToZip()
    {
        if ($redirect = $this->checkAuth()) {
            return $redirect;
        }

        $kodebpr = $this->userKodebpr;
        $periodeId = (int) session('active_periode');

        [, $pending] = $this->exportStatus($kodebpr, $periodeId);
        if ($pending) {
            return redirect()->to(base_url('Showtahunan'))
                ->with('err', 'ZIP belum dapat dibuat. Belum terisi / belum disetujui Direktur Utama: ' . implode(', ', $pending) . '.');
        }

        // Render ±9 PDF ±20 TXT bisa melewati batas default 30 detik.
        @set_time_limit(300);
        ignore_user_abort(true);

        $tahun = (string) ($this->periodeModel->find($periodeId)['tahun'] ?? date('Y'));
        $bpr = $this->infobprModel->getBprByKode($kodebpr) ?? [];
        $namaBpr = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9\s]/', '', $bpr['namabpr'] ?? 'BPR')));
        $zipFileName = 'NBPSIMPEL - Laporan Tahunan - ' . $namaBpr . ' - ' . $tahun . '-12-31.zip';
        $zipFilePath = tempnam(sys_get_temp_dir(), 'thn');

        $zip = new \ZipArchive();
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()->to(base_url('Showtahunan'))->with('err', 'Gagal membuat file ZIP.');
        }

        // 1. Bagian laporan tahunan: Riwayat BPR s.d. Surat Pernyataan Direksi
        foreach (self::EXPORTS as $controller => $methods) {
            foreach ($methods as $method) {
                $this->addExport($zip, $controller, $method);
            }
        }

        foreach ((new M_showtransparansi())->getSections($kodebpr, $periodeId) as $s) {
            if ($s['export'] && $s['hasData']) {
                $this->addExport($zip, $s['controller'], $s['export']);
            }
        }

        $count = $zip->numFiles;
        $zip->close();

        $content = $count > 0 ? (string) file_get_contents($zipFilePath) : '';
        @unlink($zipFilePath);
        if ($content === '') {
            return redirect()->to(base_url('Showtahunan'))->with('err', 'Tidak ada file yang dapat dimasukkan ke ZIP.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/zip')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $zipFileName . '"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setBody($content);
    }
    /** PDF Laporan Tahunan lengkap (cover + daftar isi + Kepengurusan dan Kepemilikan s.d. Dokumen Pendukung, tanpa Transparansi). */
    public function exportPdf()
    {
        if ($redirect = $this->checkAuth()) {
            return $redirect;
        }
        $kodebpr = $this->userKodebpr;
        $periodeId = (int) session('active_periode');

        [, , $pending] = $this->exportStatus($kodebpr, $periodeId);
        if ($pending) {
            return redirect()->to(base_url('Showtahunan'))
                ->with('err', 'PDF belum dapat dibuat. Belum terisi / belum disetujui Direktur Utama: ' . implode(', ', $pending) . '.');
        }
        $periode = $this->periodeModel->find($periodeId);
        if (!$periode) {
            return redirect()->to('/periodetahunan');
        }

        @set_time_limit(300);
        ignore_user_abort(true);

        try {
            $content = (new \App\Libraries\BukuTahunan($kodebpr, $periode))->build();
        } catch (\Throwable $e) {
            log_message('error', 'Showtahunan PDF: ' . $e->getMessage());
            return redirect()->to(base_url('Showtahunan'))->with('err', 'Gagal membuat PDF Laporan Tahunan.');
        }

        $bpr = $this->infobprModel->getBprByKode($kodebpr) ?? [];
        $namaBpr = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9\s]/', '', $bpr['namabpr'] ?? 'BPR')));
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="Laporan Tahunan - ' . $namaBpr . ' - ' . $periode['tahun'] . '.pdf"')
            ->setHeader('Content-Length', (string) strlen($content))
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($content);
    }
}
