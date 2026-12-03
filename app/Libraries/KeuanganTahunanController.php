<?php

namespace App\Libraries;

use App\Models\M_periodetahunan;

/**
 * Basis halaman laporan keuangan tahunan dua kolom (tahun laporan & tahun sebelumnya) — model turunan M_keuangantahunan,
 * tampilan bersama Laporantahunan/_keuangan.
 *
 *  - index     : seluruh pos + penjelasan (1 query) + posisi tahun lalu dari periode sebelumnya (2 query ringan, hanya pengisi)
 *  - save      : simpan seluruh isian (POST JSON); perubahan me-reset persetujuan
 *  - kosongkan : kosongkan seluruh nilai pos (penjelasan tetap)
 *  - approve   : persetujuan Direktur Utama (TahunanSingleController)
 * Ringkasan & pemeriksaan (CHECKS) dihitung di browser sebagai bantuan, tidak memblokir simpan.
 */
abstract class KeuanganTahunanController extends TahunanSingleController
{
    protected const JUDUL = '';
    /** Kode formulir yang tampil di kicker, mis. B.01.00 */
    protected const KODE = '';
    /** Keterangan sumber data. */
    protected const SUMBER = '';
    /** Label kolom tahun: "Posisi" / "Tahun". */
    protected const KOLOM = 'Posisi';
    /** Tampilkan sandi — false = disembunyikan (sandi tetap dipakai sebagai nama kolom). */
    protected const SHOW_SANDI = false;
    /** Ringkasan: [[label, sandi], ...] */
    protected const SUMMARY = [];
    /** Pemeriksaan: [[label, sandi hasil, [sandi => +1|-1, ...]], ...] — hasil = Σ tanda × pos. */
    protected const CHECKS = [];

    /** Konfigurasi untuk PDF Laporan Tahunan (BukuTahunan). */
    public static function pdfConfig(): array
    {
        return ['model' => static::MODEL, 'judul' => static::JUDUL, 'kolom' => static::KOLOM, 'sumber' => static::SUMBER];
    }

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $m = static::MODEL;
        $d = $this->baseData();
        $values = [];
        foreach ($m::valueFields() as $f) {
            $values[$f] = ($d['row'][$f] ?? null) === null ? '' : (string) $d['row'][$f];
        }
        return $this->render('Laporantahunan/_keuangan', $d + [
            'judul' => static::JUDUL,
            'kode' => static::KODE,
            'sumber' => static::SUMBER,
            'kolom' => static::KOLOM,
            'showSandi' => static::SHOW_SANDI,
            'summary' => static::SUMMARY,
            'checks' => static::CHECKS,
            'sections' => $m::SECTIONS,
            'maxPenjelasan' => $m::MAX_PENJELASAN,
            'route' => strtolower((new \ReflectionClass($this))->getShortName()),
            'values' => $values,
            'penjelasan' => (string) ($d['row']['penjelasan'] ?? ''),
            'lalu' => $d['canEdit'] ? $this->tahunLalu($d['periode']) : [],
        ]);
    }

    /** Nilai tahun laporan dari periode tahunan sebelumnya (sandi => nilai), untuk tombol "Salin tahun lalu". */
    private function tahunLalu(?array $p): array
    {
        if (!$p) {
            return [];
        }
        $prev = (new M_periodetahunan())->select('id')
            ->where(['kodebpr' => $p['kodebpr'], 'tahun' => (int) $p['tahun'] - 1])->orderBy('id', 'DESC')->first();
        $row = $prev ? $this->model->findFor((int) $prev['id'], $p['kodebpr']) : null;
        $out = [];
        if ($row) {
            $m = static::MODEL;
            foreach ($m::sandis() as $s) {
                if (($row['c' . $s] ?? null) !== null) {
                    $out[$s] = (string) $row['c' . $s];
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
        $m = static::MODEL;
        $errors = [];
        $data = [];
        foreach ($m::valueFields() as $f) {
            $v = self::rupiah($this->request->getPost($f), true);
            if ($v === null) {
                $errors[$f] = 'Isi rupiah penuh (maks. 18 digit, tanpa desimal); gunakan minus untuk nilai negatif.';
            }
            $data[$f] = $v === '' ? null : $v;
        }
        $pj = trim(str_replace("\r\n", "\n", (string) $this->request->getPost('penjelasan')));
        if (mb_strlen($pj) > $m::MAX_PENJELASAN) {
            $errors['penjelasan'] = 'Maksimal ' . $m::MAX_PENJELASAN . ' karakter.';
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
        $m = static::MODEL;
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $fields = $m::valueFields();
        if (!$row || !array_filter(array_intersect_key($row, array_flip($fields)), static fn($v) => $v !== null)) {
            return $this->json(200, ['ok' => true, 'message' => 'Data sudah kosong.']);
        }
        $ok = $this->model->update($row['id'], array_fill_keys($fields, null)
            + ['user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => 'Nilai ' . static::JUDUL . ' dikosongkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal mengosongkan data.']);
    }
}
