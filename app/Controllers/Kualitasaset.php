<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_kualitasaset as M;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Kualitas Aset Produktif & Rasio Keuangan (laporan tahunan).
 *
 *  - index     : tabel kualitas aset + rasio + penjelasan (1 query)
 *  - save      : simpan seluruh isian (POST JSON); perubahan me-reset persetujuan
 *  - kosongkan : kosongkan tabel aset atau rasio (part = aset | rasio)
 *  - template  : unduh template Excel (dibuat on-demand, kecil)
 *  - import    : baca file Excel -> nilai dikembalikan ke halaman (BELUM tersimpan sampai klik Simpan)
 *  - approve   : persetujuan Direktur Utama
 * Autentikasi, periode, simpan & persetujuan: App\Libraries\TahunanSingleController.
 */
class Kualitasaset extends TahunanSingleController
{
    protected const MODEL = M::class;
    private const IMPORT_MAX_KB = 2048;

    /** Rasio %: "12,5" / 12.5 -> "12.50"; '' = kosong; null = tidak valid. */
    private static function rasio($v): ?string
    {
        if (is_float($v) || is_int($v)) {
            $v = (string) round((float) $v, 2);
        }
        $v = str_replace([' ', '%'], '', trim((string) $v));
        if ($v === '' || $v === '-') {
            return '';
        }
        $v = str_replace(',', '.', $v);
        if (!preg_match('/^-?\d{1,7}(\.\d{1,2})?$/', $v) || abs((float) $v) > M::RATIO_MAX) {
            return null;
        }
        return number_format((float) $v, 2, '.', '');
    }

    /** Nilai baris untuk tampilan (kosong = ''). */
    private static function values(?array $row): array
    {
        $out = [];
        foreach (array_merge(M::assetFields(), M::ratioFields()) as $f) {
            $out[$f] = ($row[$f] ?? null) === null ? '' : (string) $row[$f];
        }
        return $out;
    }

    // ------------------------------------------------------------------ halaman

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        return $this->render('Laporantahunan/kualitasaset', $d + [
            'judul' => 'Kualitas Aset Produktif & Rasio Keuangan',
            'values' => self::values($d['row']),
            'penjelasan' => (string) ($d['row']['penjelasan'] ?? ''),
        ]);
    }

    // ------------------------------------------------------------------ aksi

    public function save()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $errors = [];
        $data = [];
        foreach (M::assetFields() as $f) {
            $v = self::rupiah($this->request->getPost($f));
            if ($v === null) {
                $errors[$f] = 'Isi angka rupiah penuh (tanpa desimal).';
            }
            $data[$f] = $v === '' ? null : $v;
        }
        foreach (M::ratioFields() as $f) {
            $v = self::rasio($this->request->getPost($f));
            if ($v === null) {
                $errors[$f] = 'Isi persentase, maks. 2 angka desimal.';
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

    /** Kosongkan tabel kualitas aset atau rasio keuangan. */
    public function kosongkan()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $part = (string) $this->request->getPost('part');
        $fields = $part === 'aset' ? M::assetFields() : ($part === 'rasio' ? M::ratioFields() : null);
        if (!$fields) {
            return $this->json(422, ['ok' => false, 'message' => 'Permintaan tidak valid.']);
        }
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        if (!$row || !array_filter(array_intersect_key($row, array_flip($fields)), static fn($v) => $v !== null)) {
            return $this->json(200, ['ok' => true, 'message' => 'Data sudah kosong.']);
        }
        $ok = $this->model->update($row['id'], array_fill_keys($fields, null)
            + ['user_id' => $this->userId, 'is_approved' => 0, 'approved_by' => null, 'approved_at' => null]);
        return $ok
            ? $this->json(200, ['ok' => true, 'message' => ($part === 'aset' ? 'Tabel kualitas aset' : 'Rasio keuangan') . ' dikosongkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal mengosongkan data.']);
    }

    // ------------------------------------------------------------------ Excel

    /** Template Excel: sheet "Kualitas Aset" (kode baris di kolom A) & "Rasio Keuangan" (sandi di kolom A). */
    public function template()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $book = new Spreadsheet();
        $s = $book->getActiveSheet()->setTitle('Kualitas Aset');
        $s->fromArray(array_merge(['Kode', 'Keterangan'], array_values(M::COLS)), null, 'A1');
        $i = 2;
        foreach (M::ROWS as $k => $label) {
            $s->fromArray([$k, $label], null, 'A' . $i++);
        }
        $s->getStyle('A1:G1')->getFont()->setBold(true);
        $s->getStyle('C2:G' . ($i - 1))->getNumberFormat()->setFormatCode('#,##0');
        $s->getColumnDimension('B')->setWidth(42);
        foreach (['C', 'D', 'E', 'F', 'G'] as $c) {
            $s->getColumnDimension($c)->setWidth(20);
        }
        $s->setCellValue('A' . ($i + 1), 'Isi kolom Lancar s.d. Macet dalam rupiah penuh. Jangan ubah kolom Kode.');

        $r2 = $book->createSheet()->setTitle('Rasio Keuangan');
        $r2->fromArray(['Sandi', 'Keterangan', 'Nilai Rasio (%)'], null, 'A1');
        $i = 2;
        foreach (M::RATIOS as $sandi => $label) {
            $r2->setCellValueExplicit('A' . $i, (string) $sandi, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $r2->setCellValue('B' . $i++, $label);
        }
        $r2->getStyle('A1:C1')->getFont()->setBold(true);
        $r2->getColumnDimension('B')->setWidth(58);
        $r2->getColumnDimension('C')->setWidth(18);
        $book->setActiveSheetIndex(0);

        ob_start();
        IOFactory::createWriter($book, 'Xlsx')->save('php://output');
        $bin = (string) ob_get_clean();
        $book->disconnectWorksheets();

        return $this->response
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="Template-Kualitas-Aset-Rasio-Keuangan.xlsx"')
            ->setBody($bin);
    }

    /** Baca file Excel (template) -> nilai untuk diisikan ke halaman. Tidak menyimpan apa pun. */
    public function import()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $f = $this->request->getFile('file');
        if (!$f || !$f->isValid()) {
            return $this->json(422, ['ok' => false, 'message' => 'Pilih file Excel terlebih dahulu.']);
        }
        $ext = strtolower($f->getClientExtension());
        if (!in_array($ext, ['xlsx', 'xls'], true) || $f->getSizeByUnit('kb') > self::IMPORT_MAX_KB) {
            return $this->json(422, ['ok' => false, 'message' => 'File harus .xlsx / .xls dengan ukuran maksimal 2 MB.']);
        }
        try {
            $reader = IOFactory::createReader($ext === 'xlsx' ? 'Xlsx' : 'Xls');
            $reader->setReadDataOnly(true);
            $book = $reader->load($f->getTempName());
        } catch (\Throwable $e) {
            return $this->json(422, ['ok' => false, 'message' => 'File Excel tidak dapat dibaca.']);
        }

        $values = [];
        $bad = [];
        $cols = array_keys(M::COLS);
        foreach ($book->getAllSheets() as $sheet) {
            $last = min($sheet->getHighestDataRow(), 60);
            for ($i = 1; $i <= $last; $i++) {
                $key = strtolower(trim((string) $sheet->getCell([1, $i])->getValue()));
                if (isset(M::ROWS[$key])) {
                    foreach ($cols as $ci => $c) {
                        $v = self::rupiah($sheet->getCell([$ci + 3, $i])->getCalculatedValue());
                        $v === null ? $bad[] = M::ROWS[$key] . ' / ' . M::COLS[$c] : $values["{$key}_{$c}"] = $v;
                    }
                    continue;
                }
                $sandi = str_pad(preg_replace('/\D/', '', $key), 4, '0', STR_PAD_LEFT);
                if ($key !== '' && isset(M::RATIOS[$sandi])) {
                    $v = self::rasio($sheet->getCell([3, $i])->getCalculatedValue());
                    $v === null ? $bad[] = 'Rasio ' . $sandi : $values['r' . $sandi] = $v;
                }
            }
        }
        $book->disconnectWorksheets();

        $n = count(array_filter($values, static fn($v) => $v !== ''));
        if (!$n) {
            return $this->json(422, ['ok' => false, 'message' => $values ? 'File Excel belum berisi nilai.' . ($bad ? ' Tidak valid: ' . implode(', ', array_slice($bad, 0, 5)) . '.' : '')
                : 'Tidak ada data yang dikenali. Gunakan template Excel dari halaman ini.']);
        }
        return $this->json(200, ['ok' => true, 'values' => $values,
            'message' => "{$n} nilai dibaca dari Excel." . ($bad ? ' Diabaikan (tidak valid): ' . implode(', ', array_slice($bad, 0, 5)) . (count($bad) > 5 ? ', …' : '') . '.' : '')
                . ' Periksa lalu klik Simpan.']);
    }
}
