<?php

namespace App\Controllers;

use App\Libraries\KataPengantarDraft;
use App\Libraries\TahunanSingleController;
use App\Models\M_katapengantar as M;

/**
 * Kata Pengantar Laporan Tahunan (kartu pertama Showtahunan; halaman pembuka PDF Laporan Tahunan).
 *
 *  - index   : editor (contenteditable + toolbar ringan, tanpa library)
 *  - draft   : GET JSON — draf otomatis dari data laporan (tidak disimpan; diisikan ke editor untuk disunting)
 *  - save    : simpan isi (HTML dibersihkan); perubahan me-reset persetujuan
 *  - approve : persetujuan Direktur Utama (TahunanSingleController)
 * Isi/ubah: PE & Admin. Setujui: Direktur Utama & Admin.
 */
class Katapengantar extends TahunanSingleController
{
    protected const MODEL = M::class;

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        return $this->render('Laporantahunan/katapengantar', $d + [
            'judul' => 'Kata Pengantar',
            'isi' => (string) ($d['row']['isi'] ?? ''),
        ]);
    }

    public function draft()
    {
        if (!$this->auth->check()) {
            return $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir. Silakan login kembali.']);
        }
        if (!$this->canEdit()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk mengisi halaman ini.']);
        }
        $p = $this->periode();
        if (!$p) {
            return $this->json(422, ['ok' => false, 'message' => 'Periode tahunan aktif tidak ditemukan.']);
        }
        $r = (new KataPengantarDraft($p['kodebpr'], $p))->build();
        [$html] = self::cleanHtml($r['html']);
        return $this->json(200, ['ok' => true, 'html' => $html, 'missing' => $r['missing']]);
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $raw = (string) $this->request->getPost('isi');
        if (strlen($raw) > M::MAX_HTML * 2) {
            return $this->json(422, ['ok' => false, 'message' => 'Kata pengantar terlalu panjang.', 'errors' => ['isi' => 'Kata pengantar terlalu panjang.']]);
        }
        [$html, $len] = self::cleanHtml($raw);
        if ($len > M::MAX_TEKS || strlen($html) > M::MAX_HTML) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian.', 'errors' => ['isi' => 'Maksimal ' . number_format(M::MAX_TEKS, 0, ',', '.') . ' karakter.']]);
        }
        return $this->persist($p, ['isi' => $html === '' ? null : $html]);
    }
}
