<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_periodetahunan;
use App\Models\M_perubahanekuitas as M;

/**
 * Laporan Perubahan Ekuitas (laporan tahunan, B.04.00).
 *
 *  - index     : matriks saldo/perubahan × komponen ekuitas + penjelasan (1 query)
 *                + data laporan tahun lalu untuk tombol "Salin" (2 query ringan, hanya pengisi)
 *  - save      : simpan seluruh isian (POST JSON); perubahan me-reset persetujuan
 *  - kosongkan : kosongkan seluruh nilai (penjelasan tetap)
 *  - approve   : persetujuan Direktur Utama (TahunanSingleController)
 * Pemeriksaan (kolom Jumlah & kesinambungan saldo) dan "Hitung otomatis" berjalan di browser, tidak memblokir simpan.
 */
class Perubahanekuitas extends TahunanSingleController
{
    protected const MODEL = M::class;

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        $values = [];
        foreach (M::valueFields() as $f) {
            $values[$f] = ($d['row'][$f] ?? null) === null ? '' : (string) $d['row'][$f];
        }
        return $this->render('Laporantahunan/perubahanekuitas', $d + [
            'judul' => 'Laporan Perubahan Ekuitas',
            'values' => $values,
            'penjelasan' => (string) ($d['row']['penjelasan'] ?? ''),
            'lalu' => $d['canEdit'] ? $this->tahunLalu($d['periode']) : [],
        ]);
    }

    /**
     * Blok 1 tahun ini = blok 2 laporan tahun lalu; saldo T-1 tahun ini = saldo akhir laporan tahun lalu.
     * Hasil: [field tahun ini => nilai].
     */
    private function tahunLalu(?array $p): array
    {
        if (!$p) {
            return [];
        }
        $prev = (new M_periodetahunan())->select('id')
            ->where(['kodebpr' => $p['kodebpr'], 'tahun' => (int) $p['tahun'] - 1])->orderBy('id', 'DESC')->first();
        $row = $prev ? $this->model->findFor((int) $prev['id'], $p['kodebpr']) : null;
        if (!$row) {
            return [];
        }
        [[$s1, $m1], [$s2, $m2]] = array_values(M::blocks());
        $map = array_combine(array_merge([$s1], $m1, [$s2]), array_merge([$s2], $m2, [M::SALDO_AKHIR]));
        $out = [];
        foreach ($map as $to => $from) {
            foreach (array_keys(M::COLS) as $c) {
                if (($row[M::field($c, $from)] ?? null) !== null) {
                    $out[M::field($c, $to)] = (string) $row[M::field($c, $from)];
                }
            }
        }
        return $out;
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $errors = [];
        $data = [];
        foreach (M::valueFields() as $f) {
            $v = self::rupiah($this->request->getPost($f), true);
            if ($v === null) {
                $errors[$f] = 'Isi rupiah penuh (maks. 18 digit); minus untuk pengurang.';
            }
            $data[$f] = $v === '' ? null : $v;
        }
        $pj = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('penjelasan')));
        if (mb_strlen($pj) > M::MAX_PENJELASAN) {
            $errors['penjelasan'] = 'Maksimal ' . M::MAX_PENJELASAN . ' karakter.';
        }
        $data['penjelasan'] = $pj === '' ? null : $pj;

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
        $fields = M::valueFields();
        if (!$row || !array_filter(array_intersect_key($row, array_flip($fields)), static fn($v) => $v !== null)) {
            return $this->json(200, ['ok' => true, 'message' => 'Data sudah kosong.']);
        }
        $ok = $this->model->update($row['id'], array_fill_keys($fields, null)
            + ['user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => 'Nilai Laporan Perubahan Ekuitas dikosongkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal mengosongkan data.']);
    }
}
