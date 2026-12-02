<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_ikhtisarkeuangan as M;

/**
 * Ikhtisar Data Keuangan Penting (laporan tahunan, A.03.02).
 *
 *  - index     : pos ikhtisar + pos tertentu lainnya + penjelasan (1 query)
 *  - save      : simpan seluruh isian (POST JSON); perubahan me-reset persetujuan
 *  - kosongkan : kosongkan seluruh nilai pos
 *  - approve   : persetujuan Direktur Utama (dari TahunanSingleController)
 * Pemeriksaan laba (pendapatan − beban, laba − pajak) dihitung di browser sebagai bantuan, tidak memblokir simpan.
 */
class Ikhtisarkeuangan extends TahunanSingleController
{
    protected const MODEL = M::class;
    /** Fitur "Pos tertentu lainnya untuk ikhtisar utama" — false = disembunyikan (data tersimpan tidak diubah). */
    private const SHOW_POSLAIN = false;

    /** Nilai pos untuk tampilan (kosong = ''). */
    private static function values(?array $row): array
    {
        $out = [];
        foreach (M::itemFields() as $f) {
            $out[$f] = ($row[$f] ?? null) === null ? '' : (string) $row[$f];
        }
        return $out;
    }

    /** Pos tertentu lainnya tersimpan (JSON) -> [[keterangan, nominal], ...] */
    private static function posLain(?array $row): array
    {
        $list = json_decode((string) ($row['poslain'] ?? ''), true);
        return is_array($list) ? array_values(array_filter($list, static fn($r) => is_array($r) && count($r) === 2)) : [];
    }

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        return $this->render('Laporantahunan/ikhtisarkeuangan', $d + [
            'judul' => 'Ikhtisar Data Keuangan Penting',
            'values' => self::values($d['row']),
            'showPoslain' => self::SHOW_POSLAIN,
            'tampilkanlain' => (int) ($d['row']['tampilkanlain'] ?? 0) === 1,
            'poslain' => self::posLain($d['row']),
            'penjelasan' => (string) ($d['row']['penjelasan'] ?? ''),
        ]);
    }

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $errors = [];
        $data = [];
        foreach (M::ITEMS as $sandi => [, $neg]) {
            $f = 'n' . $sandi;
            $v = self::rupiah($this->request->getPost($f), $neg);
            if ($v === null) {
                $errors[$f] = $neg ? 'Isi rupiah penuh; gunakan tanda minus untuk rugi.' : 'Isi rupiah penuh (tanpa desimal, tidak negatif).';
            }
            $data[$f] = $v === '' ? null : $v;
        }

        // Pos tertentu lainnya: hanya diproses bila fiturnya aktif; baris kosong diabaikan
        $show = self::SHOW_POSLAIN && $this->request->getPost('tampilkanlain') === '1';
        $labels = (array) $this->request->getPost('lain_ket');
        $nums = (array) $this->request->getPost('lain_nom');
        $list = [];
        if ($show) {
            foreach ($labels as $i => $ket) {
                $ket = trim(preg_replace('/\s+/u', ' ', (string) $ket));
                $nom = self::rupiah($nums[$i] ?? '', true);
                if ($ket === '' && ($nom === '' || $nom === null)) {
                    continue;
                }
                if ($ket === '' || mb_strlen($ket) > M::MAX_POSLAIN_LABEL) {
                    $errors['poslain'] = 'Keterangan pos lainnya wajib diisi (maks. ' . M::MAX_POSLAIN_LABEL . ' karakter).';
                } elseif ($nom === null || $nom === '') {
                    $errors['poslain'] = "Nominal untuk \"{$ket}\" belum valid.";
                }
                $list[] = [$ket, (string) $nom];
            }
            if (count($list) > M::MAX_POSLAIN) {
                $errors['poslain'] = 'Maksimal ' . M::MAX_POSLAIN . ' pos lainnya.';
            }
        }
        if (self::SHOW_POSLAIN) {
            $data['tampilkanlain'] = $show ? 1 : 0;
            $data['poslain'] = $show && $list ? json_encode($list, JSON_UNESCAPED_UNICODE) : null;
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
        $fields = M::itemFields();
        if (!$row || !array_filter(array_intersect_key($row, array_flip($fields)), static fn($v) => $v !== null)) {
            return $this->json(200, ['ok' => true, 'message' => 'Data sudah kosong.']);
        }
        $ok = $this->model->update($row['id'], array_fill_keys($fields, null)
            + ['user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => 'Nilai ikhtisar dikosongkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal mengosongkan data.']);
    }
}
