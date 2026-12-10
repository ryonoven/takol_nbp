<?php

namespace App\Controllers;

use App\Libraries\CoverDesign;
use App\Libraries\CoverPdf;
use App\Libraries\TahunanSingleController;
use App\Models\M_tahunancover as M;

/**
 * Cover PDF laporan tahunan (kartu di bawah halaman Showtahunan).
 * Memakai sistem cover yang sama dengan Self Assessment (CoverDesign + CoverRenderTrait) dengan judul "LAPORAN TAHUNAN".
 * Template: hanya template vektor; desain sendiri dipakai bersama (folder per BPR), pengaturannya ikut tersimpan pada desain.
 *
 *  - save    : pilih cover (+ pengaturan desain sendiri)       — PE/Admin
 *  - upload  : unggah desain sendiri (JPG/PNG) lalu dipilih      — PE/Admin
 *  - delete  : hapus desain sendiri yang tidak dipakai laporan mana pun
 *  - preview : PDF 1 halaman (inline); ?download=1 untuk mengunduh cover tersimpan
 * Parameter kind=lb (POST/GET): cover Laporan Berkelanjutan (kolom cover_lb, judul "LAPORAN BERKELANJUTAN");
 * bila belum dipilih, Laporan Berkelanjutan memakai cover Laporan Tahunan.
 */
class Covertahunan extends TahunanSingleController
{
    protected const MODEL = M::class;
    public const DEFAULT = 'tpl:korporat';

    /** Jenis cover dari permintaan: 'lb' (Laporan Berkelanjutan) atau 'tahunan'. */
    private function kind(): string
    {
        return ($this->request->getPost('kind') ?? $this->request->getGet('kind')) === 'lb' ? 'lb' : 'tahunan';
    }

    private static function col(string $kind): string
    {
        return $kind === 'lb' ? 'cover_lb' : 'cover';
    }

    public static function title(string $kind): array
    {
        return $kind === 'lb' ? CoverDesign::BERKELANJUTAN_TITLE : CoverDesign::TAHUNAN_TITLE;
    }

    public static function label(string $kind): string
    {
        return $kind === 'lb' ? 'Laporan Berkelanjutan' : 'Laporan Tahunan';
    }

    private function store(array $p, string $cover, string $kind = 'tahunan'): bool
    {
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $data = [self::col($kind) => $cover, 'user_id' => $this->userId];
        return (bool) ($row
            ? $this->model->update($row['id'], $data)
            : $this->model->insert($data + ['cover' => '', 'kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id']]));
    }

    public function index()
    {
        return redirect()->to('/Showtahunan#cover');
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $cover = (string) $this->request->getPost('cover');
        if (!CoverDesign::isValidFor($cover, $p['kodebpr'], true)) {
            return $this->json(422, ['ok' => false, 'message' => 'Cover tidak valid.']);
        }
        if (($c = CoverDesign::parseCustom($cover)) && is_array($this->request->getPost('settings'))) {
            $s = CoverDesign::cleanSettings((array) $this->request->getPost('settings') + ['name' => CoverDesign::customSettings($c[0], $c[1])['name']]);
            file_put_contents(CoverDesign::customDir($c[0]) . $c[1] . '.json', json_encode($s));
        }
        $kind = $this->kind();
        return $this->store($p, $cover, $kind)
            ? $this->json(200, ['ok' => true, 'message' => 'Cover ' . self::label($kind) . ' disimpan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal menyimpan cover.']);
    }

    public function upload()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $file = $this->request->getFile('img');
        if (!$file || !$file->isValid()) {
            return $this->json(422, ['ok' => false, 'message' => 'File belum dipilih atau gagal diunggah.']);
        }
        if ($file->getSize() > CoverDesign::MAX_UPLOAD_KB * 1024) {
            return $this->json(422, ['ok' => false, 'message' => 'Ukuran file maksimal ' . (CoverDesign::MAX_UPLOAD_KB / 1024) . ' MB.']);
        }
        if (count(CoverDesign::customList($p['kodebpr'])) >= 12) {
            return $this->json(422, ['ok' => false, 'message' => 'Maksimal 12 desain sendiri. Hapus desain yang tidak dipakai terlebih dahulu.']);
        }
        $name = CoverDesign::storeUpload($file->getTempName(), $p['kodebpr']);
        if ($name[0] === '!') {
            return $this->json(422, ['ok' => false, 'message' => substr($name, 1)]);
        }
        $label = mb_substr(trim(pathinfo($file->getClientName(), PATHINFO_FILENAME)), 0, 60) ?: 'Desain sendiri';
        file_put_contents(CoverDesign::customDir($p['kodebpr']) . $name . '.json', json_encode(CoverDesign::cleanSettings(['name' => $label])));
        $this->store($p, 'custom:' . $p['kodebpr'] . '/' . $name, $this->kind());
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Desain diunggah dan dipilih. Atur posisi teks & logo bila perlu.']);
    }

    public function delete()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $cover = (string) $this->request->getPost('cover');
        $c = CoverDesign::parseCustom($cover);
        if (!$c || $c[0] !== $p['kodebpr']) {
            return $this->json(422, ['ok' => false, 'message' => 'Desain tidak valid.']);
        }
        if ($used = CoverDesign::usedBy($p['kodebpr'], $cover)) {
            return $this->json(422, ['ok' => false, 'message' => 'Desain masih dipakai pada ' . implode(', ', $used) . '. Pilih cover lain terlebih dahulu.']);
        }
        $base = CoverDesign::customDir($c[0]) . $c[1];
        foreach ([$base, $base . '.json', substr($base, 0, -4) . '_t.jpg'] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        return $this->json(200, ['ok' => true, 'reload' => true, 'message' => 'Desain dihapus.']);
    }

    /** Pratinjau / unduh cover (PDF 1 halaman) dengan data BPR & periode aktif. */
    public function preview()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $p = $this->periode();
        if (!$p) {
            return redirect()->to('/periodetahunan');
        }
        $download = $this->request->getGet('download') === '1';
        $cover = $download ? null : (string) $this->request->getGet('cover');
        $kind = $this->kind();
        if (!$cover || !CoverDesign::isValidFor($cover, $p['kodebpr'], true)) {
            $cover = self::coverFor($p['kodebpr'], (int) $p['id'], $kind);
        }
        $settings = !$download && CoverDesign::parseCustom($cover) && is_array($this->request->getGet('settings')) ? $this->request->getGet('settings') : null;

        $bpr = (new \App\Models\M_infobpr())->getBprByKode($p['kodebpr']) ?? [];
        $body = self::renderPdf($bpr, (string) $p['tahun'], $cover, $settings, self::title($kind));
        $nama = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9\s]/', '', $bpr['namabpr'] ?? 'BPR')));
        $file = $download ? 'Cover ' . self::label($kind) . ' - ' . $nama . ' - ' . $p['tahun'] . '.pdf' : 'Pratinjau-Cover-' . ($kind === 'lb' ? 'Berkelanjutan' : 'Tahunan') . '.pdf';
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . $file . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }

    /** PDF cover 1 halaman (string). */
    public static function renderPdf(array $bpr, string $tahun, string $cover, ?array $settings = null, ?array $title = null): string
    {
        $pdf = new CoverPdf();
        $pdf->SetTitle('Cover ' . ucwords(strtolower(implode(' ', $title[1] ?? ['Laporan Tahunan']))) . ' ' . $tahun);
        $pdf->AddPage();
        $pdf->renderCover([
            'namabpr' => $bpr['namabpr'] ?? '', 'nomor' => $bpr['nomor'] ?? '', 'email' => $bpr['email'] ?? '', 'webbpr' => $bpr['webbpr'] ?? '',
            'tahun' => $tahun, 'periode' => CoverDesign::tahunanPeriode($tahun), 'title' => $title ?? CoverDesign::TAHUNAN_TITLE,
            'logo' => !empty($bpr['logo']) ? FCPATH . 'asset/img/' . basename($bpr['logo']) : '',
            'cover' => $cover, 'cover_settings' => $settings,
        ]);
        return $pdf->Output('S');
    }

    /** Cover tersimpan untuk BPR + periode (atau DEFAULT). kind 'lb': cover Laporan Berkelanjutan, bila belum dipilih ikut cover Laporan Tahunan. */
    public static function coverFor(string $kodebpr, int $periodeId, string $kind = 'tahunan'): string
    {
        $row = (new M())->findFor($periodeId, $kodebpr);
        foreach ($kind === 'lb' ? ['cover_lb', 'cover'] : ['cover'] as $col) {
            $c = (string) ($row[$col] ?? '');
            if ($c !== '' && CoverDesign::isValidFor($c, $kodebpr, true)) {
                return $c;
            }
        }
        return self::DEFAULT;
    }

    /** Data kartu cover untuk Showtahunan. */
    public static function cardData(string $kodebpr, int $periodeId, bool $canEdit, string $kind = 'tahunan'): array
    {
        $row = (new M())->findFor($periodeId, $kodebpr);
        $cur = (string) ($row[self::col($kind)] ?? '');
        return [
            'kind' => $kind,
            'default' => $kind === 'lb' ? self::coverFor($kodebpr, $periodeId) : self::DEFAULT,
            'current' => $cur !== '' && CoverDesign::isValidFor($cur, $kodebpr, true) ? $cur : '',
            'templates' => CoverDesign::tahunanChoices(),
            'custom' => CoverDesign::customList($kodebpr),
            'canEdit' => $canEdit,
        ];
    }
}
