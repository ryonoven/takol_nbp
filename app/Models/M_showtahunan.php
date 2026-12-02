<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Daftar bagian Laporan Tahunan + status persetujuan (dipakai Showtahunan, Home, Monitoring, sidebar).
 *
 * SECTIONS: name, link (controller), table, group (GROUPS), code (kode form OJK),
 *           via (status khusus: transparansi | dokumenpendukung), gate (false = tidak menjadi syarat export ZIP).
 */
class M_showtahunan extends Model
{
    /** key => [judul kelompok, ikon Font Awesome, warna] */
    public const GROUPS = [
        'pengurus' => ['Kepengurusan dan Kepemilikan', 'fa-users', '#0ea5e9'],
        'usaha' => ['Perkembangan Usaha BPR', 'fa-chart-line', '#8b5cf6'],
        'strategi' => ['Strategi dan Kebijakan Manajemen', 'fa-chess', '#f59e0b'],
        'kegiatan' => ['Kegiatan Usaha dan Perkembangan BPR', 'fa-briefcase', '#10b981'],
        'pernyataan' => ['Laporan Keuangan & Pernyataan', 'fa-file-signature', '#ec4899'],
        'tatakelola' => ['Transparansi Tata Kelola', 'fa-balance-scale', '#6366f1'],
    ];

    public const SECTIONS = [
        // Belum termasuk isi ZIP APOLO -> tidak menjadi syarat export (gate = false)
        ['name' => 'Data Direksi dan Dewan Komisaris', 'link' => 'Datapengurus', 'table' => 'datapengurus', 'gate' => false, 'group' => 'pengurus', 'code' => 'A.01.01'],
        ['name' => 'Data Pejabat Eksekutif', 'link' => 'Datapejabat', 'table' => 'datapejabat', 'gate' => false, 'group' => 'pengurus', 'code' => 'A.01.02'],
        ['name' => 'Kepemilikan', 'link' => 'Kepemilikan', 'table' => 'kepemilikan', 'gate' => false, 'group' => 'pengurus', 'code' => 'A.02.00'],
        ['name' => 'Riwayat Pendirian BPR', 'link' => 'Riwayatbpr', 'table' => 'riwayatbpr', 'group' => 'usaha', 'code' => 'A.03.01'],
        ['name' => 'Ikhtisar Data Keuangan Penting', 'link' => 'Ikhtisarkeuangan', 'table' => 'ikhtisarkeuangan', 'gate' => false, 'group' => 'usaha', 'code' => 'A.03.02'],
        ['name' => 'Kualitas Aset Produktif dan Rasio Keuangan', 'link' => 'Kualitasaset', 'table' => 'kualitasaset', 'gate' => false, 'group' => 'usaha', 'code' => 'A.03.03'],
        ['name' => 'Penjelasan NPL', 'link' => 'Penjelasannpl', 'table' => 'penjelasannpl', 'group' => 'usaha', 'code' => 'A.03.04'],
        ['name' => 'Perkembangan Usaha yang Berpengaruh secara Signifikan dan Perubahan Penting Lain', 'link' => 'Usahasignifikan', 'table' => 'usahasignifikan', 'group' => 'usaha', 'code' => 'A.03.05'],
        ['name' => 'Strategi dan Kebijakan Manajemen', 'link' => 'Kebijaksanaanmanathn', 'table' => 'kebijaksanaanmanathn', 'group' => 'strategi', 'code' => 'A.04.00'],
        ['name' => 'Struktur Organisasi', 'link' => 'Strukturorganisasi', 'table' => 'strukturorganisasi', 'gate' => false, 'group' => 'kegiatan', 'code' => 'A.05.01'],
        ['name' => 'Bidang Usaha', 'link' => 'Bidusahathn', 'table' => 'bidusahathn', 'group' => 'kegiatan', 'code' => 'A.05.02'],
        ['name' => 'Teknologi Informasi', 'link' => 'Titahunan', 'table' => 'titahunan', 'group' => 'kegiatan', 'code' => 'A.05.03'],
        ['name' => 'Perkembangan dan Target Pasar', 'link' => 'Perkembanganpasar', 'table' => 'perkembanganpasar', 'group' => 'kegiatan', 'code' => 'A.05.04'],
        ['name' => 'Jumlah, Jenis, dan Lokasi Kantor', 'link' => 'Jaringankantor', 'table' => 'jaringankantor', 'gate' => false, 'group' => 'kegiatan', 'code' => 'A.05.05'],
        ['name' => 'Kerja Sama BPR dengan Bank atau Lembaga Lain', 'link' => 'Kerjasamabpr', 'table' => 'kerjasamabpr', 'group' => 'kegiatan', 'code' => 'A.05.06'],
        ['name' => 'Kegiatan Pengembangan', 'link' => 'Kegiatanpengembangan', 'table' => 'kegiatanpengembangan', 'group' => 'kegiatan', 'code' => 'A.05.07'],
        ['name' => 'Transparansi Pelaksanaan Tata Kelola', 'link' => 'Showtransparansi', 'table' => 'showtransparansi', 'via' => 'transparansi', 'group' => 'tatakelola', 'code' => 'B'],
        ['name' => 'Laporan Akuntan Publik', 'link' => 'Laporanakuntan', 'table' => 'laporanakuntan', 'group' => 'pernyataan', 'code' => 'C.01.00'],
        ['name' => 'Surat Pernyataan Direksi', 'link' => 'Suratpernyataandireksi', 'table' => 'suratpernyataandireksi', 'group' => 'pernyataan', 'code' => 'D.00.00'],
        ['name' => 'Dokumen Pendukung', 'link' => 'Dokumenpendukung', 'table' => 'dokumenpendukung', 'via' => 'dokumenpendukung', 'group' => 'pernyataan', 'code' => 'F.00.00',
            'statusLabel' => 'Lengkap: 3 dokumen bertanda tangan diunggah'],
    ];

    /**
     * Daftar bagian lengkap dengan status:
     *   available, approved, filled (ada data), at (waktu persetujuan), progress [selesai, total] (transparansi)
     * Status tabel biasa diambil dalam SATU query (baris terbaru per tabel).
     */
    public function getSections(string $kodebpr, int $periodeId): array
    {
        $sql = [];
        $bind = [];
        foreach (self::SECTIONS as $s) {
            if ($s['table'] && empty($s['via'])) {
                $sql[] = "(SELECT '{$s['link']}' AS k, is_approved, approved_at FROM {$s['table']}
                            WHERE kodebpr = ? AND periode_id = ? ORDER BY id DESC LIMIT 1)";
                array_push($bind, $kodebpr, $periodeId);
            }
        }
        $rows = [];
        foreach ($sql ? $this->db->query(implode(' UNION ALL ', $sql), $bind)->getResultArray() : [] as $r) {
            $rows[$r['k']] = $r;
        }

        $out = [];
        foreach (self::SECTIONS as $s) {
            $s['available'] = $s['link'] !== null;
            $s['at'] = null;
            $s['progress'] = null;
            if (($s['via'] ?? null) === 'transparansi') {
                $t = (new M_showtransparansi())->getSections($kodebpr, $periodeId);
                $done = count(array_filter($t, static fn($x) => $x['done']));
                $s['progress'] = [$done, count($t)];
                $s['approved'] = $done === count($t);
                $s['filled'] = (bool) array_filter($t, static fn($x) => $x['hasData']);
            } elseif (($s['via'] ?? null) === 'dokumenpendukung') {
                // Tanpa approval: selesai bila ketiga PDF bertanda tangan sudah diunggah
                $s['approved'] = (new M_dokumenpendukung())->isCompleteFor($kodebpr, $periodeId);
                $s['filled'] = $s['approved'];
            } else {
                $r = $rows[$s['link']] ?? null;
                $s['filled'] = $r !== null;
                $s['approved'] = (int) ($r['is_approved'] ?? 0) === 1;
                $s['at'] = $s['approved'] ? ($r['approved_at'] ?? null) : null;
            }
            $out[] = $s;
        }
        return $out;
    }
}
