<?php

namespace App\Libraries;

use App\Libraries\MaturitasSiber as MS;
use App\Models\M_infobpr;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PDF Laporan Penilaian Maturitas Keamanan Siber — tersedia setelah seluruh parameter dinilai dan disetujui
 * Direktur Utama pada SELURUH domain, dan Lembar Persetujuan & Penandatanganan sudah diisi (tempat, tanggal, penandatangan).
 *
 * Ringan untuk server: satu kali render Dompdf (cover, ringkasan, kertas kerja, lembar persetujuan; tanpa penggabungan
 * berkas), hasil disimpan di writable/cache/maturitassiber/{kodebpr}_{periode}_{hash}.pdf. Hash memuat seluruh isi
 * (nilai, keterangan, master kertas kerja, persetujuan, profil BPR) sehingga PDF hanya dibuat ulang bila isi berubah;
 * berkas versi lama periode yang sama dihapus.
 */
final class MaturitasSiberPdf
{
    private const DIR = 'cache/maturitassiber/';
    /** Versi tata letak — naikkan bila tampilan PDF diubah agar cache dibuat ulang. */
    private const LAYOUT = 7;

    /**
     * Path PDF (dibuat bila belum ada / isi berubah); null bila penilaian belum lengkap atau belum disetujui Direktur Utama.
     * $periode: baris periode_ti (minimal id, tahun).
     */
    public static function file(string $kodebpr, array $periode): ?string
    {
        $pid = (int) $periode['id'];
        $d = MS::data();
        if ($d['error'] !== '' || !MS::tablesReady()) {
            return null;
        }
        $rows = MS::rows($kodebpr, $pid);
        $st = MS::status($kodebpr, $pid, $rows);
        $ttd = MS::ttd($kodebpr, $pid);
        if (!$st['complete'] || !$st['dirut'] || !MS::ttdReady($ttd)) {
            return null;
        }
        $bpr = (new M_infobpr())->getBprByKode($kodebpr) ?? [];
        $vals = [];
        foreach ($d['params'] as $no => $_) {
            $vals[$no] = [MS::nv($rows[$no] ?? null), (string) ($rows[$no]['keterangan'] ?? '')];
        }
        $logoFile = !empty($bpr['logo']) ? FCPATH . 'asset/img/' . basename((string) $bpr['logo']) : '';
        $hash = substr(md5(json_encode([self::LAYOUT, $d['domains'], $d['params'], $vals, $periode['tahun'],
            array_map(static fn($x) => [$x['approved_by'], $x['approved_at']], $st['domains']), [$ttd['tempat'], $ttd['tanggal'], $ttd['signers']],
            array_intersect_key($bpr, array_flip(['namabpr', 'sandibpr', 'alamat', 'nomor', 'email', 'webbpr', 'jenis', 'logo'])),
            $logoFile && is_file($logoFile) ? filemtime($logoFile) : 0])), 0, 12);

        $dir = WRITEPATH . self::DIR;
        $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', $kodebpr) . '_' . $pid . '_';
        $out = $dir . $prefix . $hash . '.pdf';
        if (is_file($out)) {
            return $out;
        }
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }
        @set_time_limit(120);
        $pdf = self::render($d, $rows, $st, $bpr, (string) $periode['tahun'], $ttd);
        $tmp = $out . '.' . getmypid() . '.tmp';
        if (file_put_contents($tmp, $pdf) === false || !rename($tmp, $out)) {
            @unlink($tmp);
            return null;
        }
        // Hapus versi lama periode ini (isi sudah berubah)
        foreach (glob($dir . $prefix . '*.pdf') ?: [] as $old) {
            if ($old !== $out) {
                @unlink($old);
            }
        }
        return $out;
    }

    /** Nama berkas unduhan. */
    public static function filename(array $bpr, array $periode): string
    {
        $nama = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) ($bpr['sandibpr'] ?? '') ?: 'BPR'), '_');
        return 'Penilaian_Maturitas_Keamanan_Siber_' . (int) $periode['tahun'] . '_' . $nama . '.pdf';
    }

    private static function render(array $d, array $rows, array $st, array $bpr, string $tahun, array $ttd): string
    {
        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('isPhpEnabled', false);
        $o->set('defaultFont', 'Helvetica');
        $o->set('tempDir', WRITEPATH . 'cache');
        $o->set('fontCache', WRITEPATH . 'cache');
        $pdf = new Dompdf($o);
        $pdf->loadHtml(view('Laporanti/pdf_maturitas', [
            'd' => $d, 'rows' => $rows, 'st' => $st, 'bpr' => $bpr, 'tahun' => $tahun, 'logo' => PdfLogo::fromBpr($bpr), 'ttd' => $ttd,
        ]));
        $pdf->setPaper('A4');
        $pdf->render();
        $label = MS::JUDUL . ' ' . $tahun . ' · ' . ($bpr['namabpr'] ?? '');
        // Header BPR (logo + nama/alamat/kontak): digambar di canvas agar tidak tampil di cover
        $logo = null;
        $lf = !empty($bpr['logo']) ? FCPATH . 'asset/img/' . basename((string) $bpr['logo']) : '';
        if ($lf && is_file($lf) && ($sz = @getimagesize($lf)) && $sz[0] > 0 && $sz[1] > 0) {
            $h = 40.0;
            $w = min(95.0, $h * $sz[0] / $sz[1]);
            $logo = [$lf, $w, $w * $sz[1] / $sz[0]];
        }
        $lines = [[mb_strtoupper((string) ($bpr['namabpr'] ?? '')), 'bold', 9.5]];
        if (!empty($bpr['alamat'])) {
            $lines[] = [(string) $bpr['alamat'], 'normal', 8];
        }
        $kontak = array_filter([!empty($bpr['webbpr']) ? 'Web: ' . $bpr['webbpr'] : null, !empty($bpr['email']) ? 'Email: ' . $bpr['email'] : null, $bpr['nomor'] ?? null]);
        if ($kontak) {
            $lines[] = [implode(' | ', $kontak), 'normal', 8];
        }
        // Header & footer di setiap halaman kecuali cover (halaman 1)
        $pdf->getCanvas()->page_script(static function (int $no, int $count, $canvas, $fm) use ($label, $logo, $lines): void {
            if ($no === 1) {
                return;
            }
            $font = $fm->getFont('Helvetica');
            $w = $canvas->get_width();
            $x0 = 51;
            $x1 = $w - 51;
            if ($logo) {
                $canvas->image($logo[0], $x0, 22 + (40 - $logo[2]) / 2, $logo[1], $logo[2]);
            }
            $ty = 26;
            foreach ($lines as [$t, $fn, $size]) {
                $f = $fm->getFont('Helvetica', $fn);
                $t = mb_strimwidth($t, 0, 120, '…');
                $canvas->text($x1 - $fm->getTextWidth($t, $f, $size), $ty, $t, $f, $size, [0, 0, 0]);
                $ty += $size + 3.5;
            }
            $canvas->line($x0, 68, $x1, 68, [0, 0, 0], 1.5);
            $y = $canvas->get_height() - 34;
            $canvas->line(51, $y - 5, $w - 51, $y - 5, [0.6, 0.6, 0.6], 0.5);
            $canvas->text(51, $y, mb_strimwidth($label, 0, 95, '…'), $font, 7.5, [0.35, 0.35, 0.35]);
            $txt = 'Halaman ' . ($no - 1) . ' dari ' . ($count - 1);
            $canvas->text($w - 51 - $fm->getTextWidth($txt, $font, 7.5), $y, $txt, $font, 7.5, [0.35, 0.35, 0.35]);
        });
        return (string) $pdf->output();
    }
}
