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
 */
class Covertahunan extends TahunanSingleController
{
    protected const MODEL = M::class;
    public const DEFAULT = 'tpl:korporat';

    /** Cover tersimpan untuk periode aktif (atau null). */
    private function current(array $p): ?string
    {
        $c = (string) ($this->model->findFor((int) $p['id'], $p['kodebpr'])['cover'] ?? '');
        return $c !== '' && CoverDesign::isValidFor($c, $p['kodebpr'], true) ? $c : null;
    }

    private function store(array $p, string $cover): bool
    {
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $data = ['cover' => $cover, 'user_id' => $this->userId];
        return (bool) ($row
            ? $this->model->update($row['id'], $data)
            : $this->model->insert($data + ['kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id']]));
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
        return $this->store($p, $cover)
            ? $this->json(200, ['ok' => true, 'message' => 'Cover laporan tahunan disimpan.'])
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
        $this->store($p, 'custom:' . $p['kodebpr'] . '/' . $name);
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
        if (!$cover || !CoverDesign::isValidFor($cover, $p['kodebpr'], true)) {
            $cover = $this->current($p) ?? self::DEFAULT;
        }
        $settings = !$download && CoverDesign::parseCustom($cover) && is_array($this->request->getGet('settings')) ? $this->request->getGet('settings') : null;

        $bpr = (new \App\Models\M_infobpr())->getBprByKode($p['kodebpr']) ?? [];
        $body = self::renderPdf($bpr, (string) $p['tahun'], $cover, $settings);
        $nama = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9\s]/', '', $bpr['namabpr'] ?? 'BPR')));
        $file = $download ? 'Cover Laporan Tahunan - ' . $nama . ' - ' . $p['tahun'] . '.pdf' : 'Pratinjau-Cover-Tahunan.pdf';
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . $file . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }

    /** PDF cover 1 halaman (string). */
    public static function renderPdf(array $bpr, string $tahun, string $cover, ?array $settings = null): string
    {
        $pdf = new CoverPdf();
        $pdf->SetTitle('Cover Laporan Tahunan ' . $tahun);
        $pdf->AddPage();
        $pdf->renderCover([
            'namabpr' => $bpr['namabpr'] ?? '', 'nomor' => $bpr['nomor'] ?? '', 'email' => $bpr['email'] ?? '', 'webbpr' => $bpr['webbpr'] ?? '',
            'tahun' => $tahun, 'periode' => CoverDesign::tahunanPeriode($tahun), 'title' => CoverDesign::TAHUNAN_TITLE,
            'logo' => !empty($bpr['logo']) ? FCPATH . 'asset/img/' . basename($bpr['logo']) : '',
            'cover' => $cover, 'cover_settings' => $settings,
        ]);
        return $pdf->Output('S');
    }

    /** Cover tersimpan untuk BPR + periode (atau DEFAULT). */
    public static function coverFor(string $kodebpr, int $periodeId): string
    {
        $c = (string) ((new M())->findFor($periodeId, $kodebpr)['cover'] ?? '');
        return $c !== '' && CoverDesign::isValidFor($c, $kodebpr, true) ? $c : self::DEFAULT;
    }

    /** Data kartu cover untuk Showtahunan. */
    public static function cardData(string $kodebpr, int $periodeId, bool $canEdit): array
    {
        $row = (new M())->findFor($periodeId, $kodebpr);
        $cur = (string) ($row['cover'] ?? '');
        return [
            'current' => $cur !== '' && CoverDesign::isValidFor($cur, $kodebpr, true) ? $cur : '',
            'templates' => CoverDesign::tahunanChoices(),
            'custom' => CoverDesign::customList($kodebpr),
            'canEdit' => $canEdit,
        ];
    }
}
