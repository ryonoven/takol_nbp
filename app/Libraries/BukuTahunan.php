<?php

namespace App\Libraries;

use App\Controllers\Covertahunan;
use App\Models\M_catatantahunan;
use App\Models\M_infobpr;
use App\Models\M_showtahunan;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PDF Laporan Tahunan lengkap: cover + daftar isi + seluruh bagian Kepengurusan dan Kepemilikan s.d. Dokumen Pendukung
 * (Transparansi Tata Kelola tidak termasuk).
 *
 *  - Bagian yang sudah punya export PDF (Usaha Signifikan, Bidang Usaha, ..., Dokumen Pendukung) dipanggil apa adanya
 *    (termasuk PDF unggahan); PDF yang tidak terbaca FPDI dinormalisasi dengan Ghostscript (PdfMerger::prepare).
 *  - Bagian lain dirender di sini (Dompdf, view Laporantahunan/pdf_buku) dari data tersimpan.
 *  - Bagian tanpa data dilewati dan ditandai "Belum diisi" pada daftar isi.
 * Semua file sementara dihapus setelah selesai.
 */
class BukuTahunan
{
    /** Bagian dengan export PDF sendiri: link => method */
    private const EXTERNAL = [
        'Usahasignifikan' => 'pdf',
        'Kebijaksanaanmanathn' => 'pdf',
        'Bidusahathn' => 'pdf',
        'Titahunan' => 'pdf',
        'Perkembanganpasar' => 'pdf',
        'Kerjasamabpr' => 'pdf',
        'Kegiatanpengembangan' => 'pdf',
        'Laporanakuntan' => 'pdf',
        'Suratpernyataandireksi' => 'pdf',
        'Dokumenpendukung' => 'exportpdf',
    ];

    /** Bagian yang dirender di sini: link => jenis */
    private const NATIVE = [
        'Katapengantar' => 'pengantar',
        'Datapengurus' => 'people',
        'Datapejabat' => 'people',
        'Kepemilikan' => 'list',
        'Riwayatbpr' => 'riwayat',
        'Ikhtisarkeuangan' => 'ikhtisar',
        'Kualitasaset' => 'kualitas',
        'Penjelasannpl' => 'npl',
        'Strukturorganisasi' => 'struktur',
        'Jaringankantor' => 'cards',
        'Komposisisdm' => 'sdm',
        'Posisikeuangan' => 'keuangan',
        'Labarugi' => 'keuangan',
        'Komitmenkontinjensi' => 'keuangan',
        'Perubahanekuitas' => 'ekuitas',
        'Aruskas' => 'keuangan',
        'Laporanberkelanjutan' => 'berkelanjutan',
    ];

    private const LANDSCAPE = ['Perubahanekuitas'];

    private array $tmp = [];
    private array $bpr;
    private ?string $logo;

    public function __construct(private string $kodebpr, private array $periode)
    {
        $this->bpr = (new M_infobpr())->getBprByKode($kodebpr) ?? [];
        $this->logo = PdfLogo::fromBpr($this->bpr);
    }

    /** Bangun PDF lengkap; mengembalikan isi PDF. */
    public function build(): string
    {
        try {
            $tahun = (string) $this->periode['tahun'];
            $cover = $this->tmpFile(Covertahunan::renderPdf($this->bpr, $tahun, Covertahunan::coverFor($this->kodebpr, (int) $this->periode['id'])));

            // 1. Kumpulkan bagian: [group, code, name, file|null, pages, status]
            $parts = [];
            foreach (M_showtahunan::SECTIONS as $s) {
                if (($s['group'] ?? '') === 'tatakelola') {
                    continue;
                }
                // Laporan Berkelanjutan (PDF terlampir atau dari formulir lengkap) digabung di Dokumen Pendukung (F0000), tidak di buku ini
                if ($s['link'] === 'Laporanberkelanjutan') {
                    $lb = \App\Models\M_laporanberkelanjutan::class;
                    $row = $this->single($lb);
                    $parts[] = ['group' => $s['group'], 'code' => $s['code'], 'name' => $s['name'], 'file' => null, 'pages' => 0,
                        'note' => $lb::isReady($row) ? 'Terlampir pada Dokumen Pendukung' : ($row ? 'Belum lengkap' : null)];
                    continue;
                }
                $file = null;
                try {
                    $file = isset(self::EXTERNAL[$s['link']]) ? $this->external($s['link'], self::EXTERNAL[$s['link']])
                        : (isset(self::NATIVE[$s['link']]) ? $this->native($s) : null);
                } catch (\Throwable $e) {
                    log_message('error', "BukuTahunan [{$s['link']}]: " . $e->getMessage());
                }
                $pages = $file ? (PdfMerger::pageCount($file) ?? 0) : 0;
                $parts[] = ['group' => $s['group'], 'code' => $s['code'], 'name' => $s['name'], 'file' => $pages ? $file : null, 'pages' => $pages];
            }

            // 2. Susun: cover, daftar isi, bagian
            return $this->assemble($cover, $parts);
        } finally {
            foreach ($this->tmp as $f) {
                @unlink($f);
            }
        }
    }

    // ------------------------------------------------------------------ bagian

    /** Jalankan export PDF milik controller lain di request ini: [isi, nama file] atau null (redirect / kosong). */
    public static function capture(string $controller, string $method): ?array
    {
        $fqcn = 'App\\Controllers\\' . $controller;
        if (!class_exists($fqcn) || !method_exists($fqcn, $method)) {
            log_message('warning', "Export: {$fqcn}::{$method} tidak ditemukan.");
            return null;
        }
        $flashBefore = array_keys(session()->getFlashdata() ?? []);
        $c = new $fqcn();
        $c->initController(service('request'), Services::response(null, false), service('logger'));
        ob_start();
        try {
            $result = $c->$method();
        } finally {
            $buffered = (string) ob_get_clean();
        }
        if ($result instanceof RedirectResponse) {
            // Pesan flash dari controller (mis. "data belum diisi") tidak dibawa ke halaman berikutnya
            session()->remove(array_diff(array_keys(session()->getFlashdata() ?? []), $flashBefore));
            return null;
        }
        $content = $buffered;
        $fileName = '';
        if ($result instanceof ResponseInterface) {
            $content = (string) $result->getBody();
            if (preg_match('/filename=["\']?([^"\';]+)["\']?/i', $result->getHeaderLine('Content-Disposition'), $m)) {
                $fileName = basename(trim($m[1]));
            }
        }
        return $content === '' ? null : [$content, $fileName];
    }

    private function external(string $controller, string $method): ?string
    {
        $r = self::capture($controller, $method);
        if (!$r || strncmp($r[0], '%PDF', 4) !== 0) {
            return null;
        }
        $file = $this->tmpFile($r[0]);
        $ready = PdfMerger::prepare($file);
        if ($ready && $ready !== $file) {
            $this->tmp[] = $ready;
        }
        return $ready;
    }

    /** Render bagian dari data tersimpan; null bila belum diisi. */
    private function native(array $s): ?string
    {
        $out = $this->renderNative($s);
        return $out === null ? null : $this->tmpFile($out);
    }

    /**
     * PDF Laporan Berkelanjutan dari formulir (isi PDF; null bila belum pernah diisi).
     * Dipakai halaman Laporan Berkelanjutan (pratinjau/unduh) & PDF gabungan Dokumen Pendukung (F0000).
     */
    public function berkelanjutanPdf(): ?string
    {
        $data = $this->dataBerkelanjutan();
        $sec = current(array_filter(M_showtahunan::SECTIONS, static fn($s) => $s['link'] === 'Laporanberkelanjutan'));
        if ($data === null || !$sec) {
            return null;
        }
        $tahun = (string) $this->periode['tahun'];
        $nama = (string) ($this->bpr['namabpr'] ?? '');
        $tmp = [];
        try {
            // 1. Isi: header di setiap halaman, nomor halaman mulai 1; catat halaman tiap judul (data-toc) untuk Daftar Isi
            $toc = [];
            $pdf = $this->dompdf();
            $pdf->setCallbacks([['event' => 'begin_frame', 'f' => static function ($frame, $canvas) use (&$toc): void {
                $node = $frame->get_node();
                if ($node instanceof \DOMElement && $node->hasAttribute('data-toc')) {
                    $key = spl_object_id($node);
                    $toc[$key] ??= [$node->getAttribute('data-toc'), (int) $node->getAttribute('data-lv'), $canvas->get_page_number()];
                }
            }]]);
            $pdf->loadHtml(view('Laporantahunan/pdf_buku', [
                'kind' => 'berkelanjutan', 'd' => $data, 'sec' => $sec, 'bpr' => $this->bpr, 'logo' => $this->logo,
                'tahun' => (int) $tahun, 'landscape' => false, 'standalone' => true,
            ]));
            $pdf->setPaper('A4');
            $pdf->render();
            $label = 'Laporan Berkelanjutan ' . $tahun . ' · ' . $nama;
            $pdf->getCanvas()->page_script(static function (int $no, int $count, $canvas, $fm) use ($label): void {
                $font = $fm->getFont('Helvetica');
                $w = $canvas->get_width();
                $y = $canvas->get_height() - 34;
                $canvas->line(51, $y - 5, $w - 51, $y - 5, [0.6, 0.6, 0.6], 0.5);
                $canvas->text(51, $y, mb_strimwidth($label, 0, 95, '…'), $font, 7.5, [0.35, 0.35, 0.35]);
                $txt = 'Halaman ' . $no . ' dari ' . $count;
                $canvas->text($w - 51 - $fm->getTextWidth($txt, $font, 7.5), $y, $txt, $font, 7.5, [0.35, 0.35, 0.35]);
            });
            $tmp[] = $body = tempnam(sys_get_temp_dir(), 'lbb');
            file_put_contents($body, $pdf->output());

            // 2. Daftar Isi (tanpa header & nomor halaman)
            $toc = array_values($toc);
            $tocPdf = $this->dompdf();
            $tocPdf->loadHtml(view('Laporantahunan/pdf_berkelanjutan_toc', ['toc' => $toc, 'nama' => $nama, 'tahun' => $tahun]));
            $tocPdf->setPaper('A4');
            $tocPdf->render();
            $tmp[] = $tocFile = tempnam(sys_get_temp_dir(), 'lbt');
            file_put_contents($tocFile, $tocPdf->output());

            // 3. Cover (desain cover laporan tahunan BPR, judul "LAPORAN BERKELANJUTAN")
            $tmp[] = $cover = tempnam(sys_get_temp_dir(), 'lbc');
            file_put_contents($cover, Covertahunan::renderPdf($this->bpr, $tahun, Covertahunan::coverFor($this->kodebpr, (int) $this->periode['id'], 'lb'), null, Covertahunan::title('lb')));

            $tmp[] = $out = tempnam(sys_get_temp_dir(), 'lbo');
            PdfMerger::merge([$cover, $tocFile, $body], $out);
            return (string) file_get_contents($out);
        } finally {
            foreach ($tmp as $f) {
                @unlink($f);
            }
        }
    }

    private function dompdf(): Dompdf
    {
        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('isPhpEnabled', false);
        $o->set('defaultFont', 'Helvetica');
        $o->set('tempDir', WRITEPATH . 'cache');
        $o->set('fontCache', WRITEPATH . 'cache');
        return new Dompdf($o);
    }

    /**
     * File PDF Laporan Berkelanjutan untuk digabung ke Dokumen Pendukung (F0000):
     * PDF terlampir, atau PDF dari formulir bila semua isian lengkap (di-cache per isi data); null bila belum siap.
     */
    public static function berkelanjutanFile(string $kodebpr, array $periode): ?string
    {
        $m = new \App\Models\M_laporanberkelanjutan();
        $row = $m->findFor((int) $periode['id'], $kodebpr);
        if (!$row) {
            return null;
        }
        if ($p = $m::lampiranPath($row)) {
            return $p;
        }
        if ($m::missing($row)) {
            return null;
        }
        $dir = WRITEPATH . 'cache/laporanberkelanjutan/';
        $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', $kodebpr) . '_' . (int) $periode['id'] . '_';
        $bpr = (new M_infobpr())->getBprByKode($kodebpr) ?? [];
        unset($row['is_approved'], $row['approved_by'], $row['approved_at']);
        // 2 = versi tata letak (cover + daftar isi + header/nomor halaman); cover ikut menentukan isi
        $cv = Covertahunan::coverFor($kodebpr, (int) $periode['id'], 'lb');
        $cvSet = ($c = \App\Libraries\CoverDesign::parseCustom($cv)) ? \App\Libraries\CoverDesign::customSettings($c[0], $c[1]) : null;   // pengaturan desain sendiri
        $hash = substr(md5(json_encode([2, $row, $bpr, (new \App\Models\M_infobprkantor())->byBpr($kodebpr), $periode['tahun'], $cv, $cvSet])), 0, 12);
        $out = $dir . $prefix . $hash . '.pdf';
        if (is_file($out)) {
            return $out;
        }
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }
        $pdf = (new self($kodebpr, $periode))->berkelanjutanPdf();
        if ($pdf === null || file_put_contents($out . '.tmp', $pdf) === false) {
            return null;
        }
        rename($out . '.tmp', $out);
        foreach (glob($dir . $prefix . '*.pdf') ?: [] as $old) {
            if ($old !== $out) {
                @unlink($old);
            }
        }
        return $out;
    }

    /** Isi PDF (Dompdf) satu bagian native; null bila belum diisi. */
    private function renderNative(array $s): ?string
    {
        $kind = self::NATIVE[$s['link']];
        $data = $this->{'data' . ucfirst($kind)}($s['link']);
        if ($data === null) {
            return null;
        }
        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('isPhpEnabled', false);
        $o->set('defaultFont', 'Helvetica');
        $o->set('tempDir', WRITEPATH . 'cache');
        $o->set('fontCache', WRITEPATH . 'cache');
        $pdf = new Dompdf($o);
        $pdf->loadHtml(view('Laporantahunan/pdf_buku', [
            'kind' => $kind, 'd' => $data, 'sec' => $s, 'bpr' => $this->bpr, 'logo' => $this->logo,
            'tahun' => (int) $this->periode['tahun'], 'landscape' => in_array($s['link'], self::LANDSCAPE, true),
        ]));
        $pdf->setPaper('A4', in_array($s['link'], self::LANDSCAPE, true) ? 'landscape' : 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    private function pid(): int
    {
        return (int) $this->periode['id'];
    }

    /** Satu baris M_tahunansingle (atau null). */
    private function single(string $model): ?array
    {
        return (new $model())->findFor($this->pid(), $this->kodebpr);
    }

    private function dataPeople(string $link): ?array
    {
        $cfg = ('App\\Controllers\\' . $link)::pdfConfig();
        $m = $cfg['model'];
        $rows = (new $m())->getByPeriode($this->pid(), $this->kodebpr);
        if (!$rows) {
            return null;
        }
        foreach ($rows as &$r) {
            $r['_foto'] = $m::HAS_FOTO && !empty($r['foto']) ? PdfLogo::dataUri($m::fotoDir($this->kodebpr) . basename($r['foto']), 300, 400) : null;
        }
        return ['cfg' => $cfg, 'm' => $m, 'rows' => $rows, 'labels' => self::labels($m)];
    }

    private function dataCards(string $link): ?array
    {
        return $this->dataList($link);
    }

    private function dataList(string $link): ?array
    {
        $d = $this->dataPeople($link);
        if ($d && $d['cfg']['note'] !== '') {
            $d['noteText'] = (new M_catatantahunan())->get($this->pid(), $this->kodebpr, $d['cfg']['page']);
        }
        return $d;
    }

    /** kolom => [label, jenis: text|date|rupiah|count|percent] */
    private static function labels(string $m): array
    {
        $out = [];
        foreach ($m::TEXTS as $k => [$l]) {
            $out[$k] = [$l, 'text'];
        }
        foreach ($m::DATES as $k => $l) {
            $out[$k] = [$l, 'date'];
        }
        foreach ($m::NUMBERS as $k => [$l, $t]) {
            $out[$k] = [$l, $t];
        }
        return $out;
    }

    private function dataPengantar(): ?array
    {
        $row = $this->single(\App\Models\M_katapengantar::class);
        $html = (string) ($row['isi'] ?? '');
        if (trim(strip_tags($html)) === '') {
            return null;
        }
        // Sudah dibersihkan saat simpan; dijaga lagi (tanpa atribut)
        $html = strip_tags($html, '<p><br><b><strong><i><em><u><ol><ul><li><div><blockquote>');
        return ['html' => preg_replace('/<(\w+)\s[^>]*>/', '<$1>', $html)];
    }

    private function dataRiwayat(): ?array
    {
        $row = (new \App\Models\M_riwayatbpr())->getByPeriode($this->pid(), $this->kodebpr);
        return $row ? ['row' => $row] : null;
    }

    private function dataNpl(): ?array
    {
        $row = (new \App\Models\M_penjelasannpl())->getByPeriode($this->pid(), $this->kodebpr);
        return $row ? ['row' => $row] : null;
    }

    private function dataIkhtisar(): ?array
    {
        $row = $this->single(\App\Models\M_ikhtisarkeuangan::class);
        return $row ? ['row' => $row] : null;
    }

    private function dataKualitas(): ?array
    {
        $row = $this->single(\App\Models\M_kualitasaset::class);
        return $row ? ['row' => $row] : null;
    }

    private function dataSdm(): ?array
    {
        $row = $this->single(\App\Models\M_komposisisdm::class);
        return $row ? ['row' => $row] : null;
    }

    private function dataStruktur(): ?array
    {
        $m = \App\Models\M_strukturorganisasi::class;
        $row = $this->single($m);
        if (!$row || (empty($row['gambar']) && trim(strip_tags((string) ($row['penjelasan'] ?? ''))) === '')) {
            return null;
        }
        $img = !empty($row['gambar']) ? PdfLogo::dataUri($m::dir($this->kodebpr) . basename($row['gambar']), 1800, 2400) : null;
        $html = strip_tags((string) ($row['penjelasan'] ?? ''), '<p><br><b><strong><i><em><u><ol><ul><li><div><blockquote>');
        // Tanpa atribut (sudah dibersihkan saat simpan; dijaga lagi di sini)
        $html = preg_replace('/<(\w+)\s[^>]*>/', '<$1>', $html);
        return ['img' => $img, 'html' => $html];
    }

    private function dataKeuangan(string $link): ?array
    {
        $cfg = ('App\\Controllers\\' . $link)::pdfConfig();
        $row = $this->single($cfg['model']);
        return $row ? ['cfg' => $cfg, 'row' => $row, 'sections' => $cfg['model']::SECTIONS] : null;
    }

    private function dataBerkelanjutan(): ?array
    {
        $m = \App\Models\M_laporanberkelanjutan::class;
        $row = $this->single($m);
        if (!$row) {
            return null;
        }
        $tables = [];
        foreach ($m::TABLES as $t => [$huruf, $title]) {
            $rows = $m::rows($row, $t);
            $tables[$t] = ['huruf' => $huruf, 'title' => $title, 'rows' => $rows, 'o' => $m::opts($t), 'tot' => $m::totals($rows)];
        }
        $texts = array_map(static fn($f) => (string) ($row[$f] ?? ''), array_combine(array_keys($m::TEXTS), array_keys($m::TEXTS)));
        $kantor = (new \App\Models\M_infobprkantor())->byBpr($this->kodebpr);
        return ['t' => $texts, 'kantor' => $kantor, 'tables' => $tables, 'saham' => $m::saham($row), 'produk' => ($row['produk'] ?? null) === null ? [] : $m::produk($row), 'target' => $m::tree($row, 'target'), 'tk' => $m::tataKelola($row, (string) ($this->bpr['namabpr'] ?? '')),
            'kb' => ($row['kb_tabel'] ?? null) === null ? [] : $m::kbTabel($row), 'ks' => $m::tree($row, 'ks_kinerja'), 'ttd' => $m::ttd($row)];
    }

    private function dataEkuitas(): ?array
    {
        $row = $this->single(\App\Models\M_perubahanekuitas::class);
        return $row ? ['row' => $row] : null;
    }

    // ------------------------------------------------------------------ gabung

    private function assemble(string $cover, array $parts): string
    {
        $tahun = (string) $this->periode['tahun'];
        $nama = (string) ($this->bpr['namabpr'] ?? '');

        // Daftar isi: baris per kelompok + per bagian
        $lines = [];
        $lastGroup = null;
        foreach ($parts as $i => $p) {
            if ($p['group'] !== $lastGroup) {
                $lines[] = ['g', M_showtahunan::GROUPS[$p['group']][3] ?? M_showtahunan::GROUPS[$p['group']][0] ?? $p['group']];
                $lastGroup = $p['group'];
            }
            $lines[] = ['s', $i];
        }
        $perPage = 34;
        $tocPages = max(1, (int) ceil(count($lines) / $perPage));

        // Urutan halaman: cover, kata pengantar (sebelum daftar isi), daftar isi, bagian lain
        $isFront = static fn(array $p) => $p['group'] === 'pengantar';
        $start = 2;
        foreach ($parts as &$p) {
            if ($isFront($p)) {
                $p['start'] = $p['pages'] ? $start : null;
                $start += $p['pages'];
            }
        }
        $start += $tocPages;
        foreach ($parts as &$p) {
            if (!$isFront($p)) {
                $p['start'] = $p['pages'] ? $start : null;
                $start += $p['pages'];
            }
        }
        unset($p);
        $total = $start - 1;

        $pdf = new BukuPdf();
        $pdf->SetAutoPageBreak(false);
        $pdf->SetTitle(self::t('Laporan Tahunan ' . $tahun . ' - ' . $nama));
        $pdf->SetCreator('NBP SIMPEL');

        // Cover
        $tpl = ($pdf->setSourceFile($cover) ? $pdf->importPage(1) : null);
        $size = $pdf->getTemplateSize($tpl);
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($tpl);

        $links = [];
        foreach ($parts as $i => $p) {
            if ($p['start']) {
                $links[$i] = $pdf->AddLink();
            }
        }
        $put = function (int $i, array $p) use ($pdf, &$links, $nama, $tahun, &$total): void {
            $n = $pdf->setSourceFile($p['file']);
            for ($k = 1; $k <= $n; $k++) {
                $tpl = $pdf->importPage($k);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);
                if ($k === 1) {
                    $pdf->SetLink($links[$i], 0, $pdf->PageNo());
                }
                $this->footer($pdf, $nama, $tahun, $total);
            }
        };

        // Kata pengantar
        foreach ($parts as $i => $p) {
            if ($p['start'] && $isFront($p)) {
                $put($i, $p);
            }
        }

        // Daftar isi
        foreach (array_chunk($lines, $perPage) as $n => $chunk) {
            $pdf->AddPage('P', 'A4');
            $pdf->SetMargins(20, 20, 20);
            $y = 22;
            if ($n === 0) {
                $pdf->SetFont('Helvetica', 'B', 15);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->SetXY(20, $y);
                $pdf->Cell(170, 8, 'DAFTAR ISI', 0, 1, 'C');
                $pdf->SetFont('Helvetica', '', 9.5);
                $pdf->SetTextColor(71, 85, 105);
                $pdf->Cell(170, 5.5, self::t('Laporan Tahunan ' . $nama . ' - Tahun Buku ' . $tahun), 0, 1, 'C');
                $pdf->SetDrawColor(203, 213, 225);
                $pdf->Line(20, $y + 17, 190, $y + 17);
                $y += 22;
            }
            foreach ($chunk as [$type, $v]) {
                if ($type === 'g') {
                    $y += 2;
                    $pdf->SetFillColor(241, 245, 249);
                    $pdf->SetTextColor(15, 23, 42);
                    $pdf->SetFont('Helvetica', 'B', 9.5);
                    $pdf->SetXY(20, $y);
                    $pdf->Cell(170, 6.5, self::t(mb_strtoupper($v)), 0, 0, 'L', true);
                    $y += 7.5;
                    continue;
                }
                $p = $parts[$v];
                $pdf->SetXY(22, $y);
                $pdf->SetFont('Helvetica', '', 8.5);
                $pdf->SetTextColor(100, 116, 139);
                $pdf->Cell(20, 6, $p['code']);
                $pdf->SetTextColor($p['start'] ? 15 : 148, $p['start'] ? 23 : 163, $p['start'] ? 42 : 184);
                $pdf->SetFont('Helvetica', '', 9.5);
                $label = self::t($p['name']);
                while ($pdf->GetStringWidth($label) > 128 && strlen($label) > 10) {
                    $label = rtrim(substr($label, 0, -4)) . '...';
                }
                $pdf->Cell(130, 6, $label, 0, 0, 'L', false, $links[$v] ?? '');
                if ($p['start']) {
                    $pdf->SetDrawColor(203, 213, 225);
                    $pdf->SetDash(0.4, 0.8);
                    $pdf->Line(42 + $pdf->GetStringWidth($label) + 2, $y + 4.3, 176, $y + 4.3);
                    $pdf->SetDash();
                    $pdf->Cell(18, 6, (string) $p['start'], 0, 0, 'R', false, $links[$v]);
                } else {
                    $pdf->SetFont('Helvetica', 'I', 8);
                    if (!empty($p['note'])) {
                        $pdf->SetX(118);
                        $pdf->Cell(72, 6, self::t($p['note']), 0, 0, 'R');
                    } else {
                        $pdf->Cell(18, 6, 'Belum diisi', 0, 0, 'R');
                    }
                }
                $y += 6.4;
            }
            $this->footer($pdf, $nama, $tahun, $total);
        }

        // Bagian
        foreach ($parts as $i => $p) {
            if ($p['start'] && !$isFront($p)) {
                $put($i, $p);
            }
        }
        return $pdf->Output('S');
    }

    private function footer(BukuPdf $pdf, string $nama, string $tahun, int $total): void
    {
        $w = $pdf->GetPageWidth();
        $h = $pdf->GetPageHeight();
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->SetTextColor(148, 163, 184);
        $pdf->SetXY(10, $h - 8);
        $pdf->Cell(($w - 20) / 2, 4, self::t('Laporan Tahunan ' . $tahun . ' · ' . $nama), 0, 0, 'L');
        $pdf->Cell(($w - 20) / 2, 4, 'Halaman ' . $pdf->PageNo() . ' dari ' . $total, 0, 0, 'R');
    }

    // ------------------------------------------------------------------ util

    private function tmpFile(string $content): string
    {
        $f = tempnam(sys_get_temp_dir(), 'bkt');
        file_put_contents($f, $content);
        $this->tmp[] = $f;
        return $f;
    }

    /** UTF-8 -> Windows-1252 untuk font inti FPDF. */
    private static function t(string $s): string
    {
        $r = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }
}
