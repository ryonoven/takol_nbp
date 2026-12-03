<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_komposisisdm as M;

/**
 * Komposisi Sumber Daya Manusia (laporan tahunan, A.05.07.1).
 *
 *  - index     : jumlah pegawai per kelompok (1 query); subtotal & pemeriksaan kesamaan total dihitung di browser
 *  - save      : simpan seluruh isian (POST JSON); perubahan me-reset persetujuan
 *  - kosongkan : kosongkan seluruh isian
 *  - approve   : persetujuan Direktur Utama (TahunanSingleController)
 */
class Komposisisdm extends TahunanSingleController
{
    protected const MODEL = M::class;

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        $values = [];
        foreach (M::countFields() as $f) {
            $values[$f] = ($d['row'][$f] ?? null) === null ? '' : (string) (int) $d['row'][$f];
        }
        return $this->render('Laporantahunan/komposisisdm', $d + ['judul' => 'Komposisi Sumber Daya Manusia', 'values' => $values]);
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $errors = [];
        $data = [];
        foreach (M::countFields() as $f) {
            $v = str_replace(['.', ' '], '', trim((string) $this->request->getPost($f)));
            if ($v !== '' && (!ctype_digit($v) || (int) $v > M::MAX)) {
                $errors[$f] = 'Isi bilangan bulat 0 – ' . number_format(M::MAX, 0, ',', '.') . '.';
            }
            $data[$f] = $v === '' ? null : (string) (int) $v;
        }
        if ($errors) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian yang ditandai.', 'errors' => $errors]);
        }
        return $this->persist($p, $data);
    }

    public function kosongkan()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        if (!$row || !array_filter(array_intersect_key($row, array_flip(M::countFields())), static fn($v) => $v !== null)) {
            return $this->json(200, ['ok' => true, 'message' => 'Data sudah kosong.']);
        }
        $ok = $this->model->update($row['id'], array_fill_keys(M::countFields(), null)
            + ['user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => 'Komposisi SDM dikosongkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal mengosongkan data.']);
    }
}
