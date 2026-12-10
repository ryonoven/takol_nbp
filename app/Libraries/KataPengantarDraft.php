<?php

namespace App\Libraries;

use App\Models\M_infobpr;

/**
 * Draf otomatis Kata Pengantar Laporan Tahunan — disusun dari data laporan yang sudah diisi
 * (tanpa layanan AI; ±9 query ringan satu baris, hanya saat tombol "Buat Draf Otomatis" diklik).
 * Kalimat yang datanya belum tersedia dilewati; daftar data yang belum ada dikembalikan sebagai catatan.
 * Hasil berupa HTML terbatas (p, b, u, br) yang lolos pembersih editor.
 */
class KataPengantarDraft
{
    private \CodeIgniter\Database\BaseConnection $db;
    private array $missing = [];

    public function __construct(private string $kodebpr, private array $periode)
    {
        $this->db = db_connect();
    }

    /** ['html' => string, 'missing' => [nama data belum tersedia]] */
    public function build(): array
    {
        $th = (int) $this->periode['tahun'];
        $bpr = (new M_infobpr())->getBprByKode($this->kodebpr) ?? [];
        $nama = trim((string) ($bpr['namabpr'] ?? '')) ?: 'BPR';

        $pk = $this->row('posisikeuangan', 'c1000000000, p1000000000, c1104010100, p1104010100, c2102010100, p2102010100, c2102020100, p2102020100, c3000000000, p3000000000');
        $lr = $this->row('labarugi', 'c3104040400, p3104040400');
        $ik = $lr ? null : $this->row('ikhtisarkeuangan', 'n3104040400');
        $ka = $this->row('kualitasaset', 'r0101, r0203, r0204, r0401, r0402, r0501');
        $sdm = $this->row('komposisisdm', 'f_pemasaran, f_pelayanan, f_lainnya');
        $dirut = $this->db->table('datapengurus')->select('nama')
            ->where(['kodebpr' => $this->kodebpr, 'periode_id' => (int) $this->periode['id']])->like('jabatan', 'Direktur Utama', 'after')
            ->orderBy('urutan')->get(1)->getRowArray();
        $count = fn(string $t) => $this->db->table($t)->where(['kodebpr' => $this->kodebpr, 'periode_id' => (int) $this->periode['id']])->countAllResults();
        $nPengurus = $count('datapengurus');
        $nPejabat = $count('datapejabat');
        $nKantor = $count('jaringankantor');

        $p = [];
        // 1. Salam pembuka
        $p[] = 'Dengan memanjatkan puji syukur ke hadirat Tuhan Yang Maha Esa atas segala rahmat dan karunia-Nya, '
            . 'Direksi <b>' . esc($nama) . '</b> menyampaikan Laporan Tahunan untuk Tahun Buku ' . $th . '.';

        // 2. Isi laporan
        $p[] = 'Laporan ini kami susun sebagai bentuk pertanggungjawaban sekaligus sarana keterbukaan informasi kepada para pemangku kepentingan. '
            . 'Di dalamnya disajikan gambaran perjalanan Bank selama periode 1 Januari sampai dengan 31 Desember ' . $th
            . ', mencakup kepengurusan dan kepemilikan, perkembangan usaha, strategi dan kebijakan manajemen, kegiatan usaha, '
            . 'pengembangan sumber daya manusia, laporan keuangan tahunan, hingga laporan akuntan publik beserta dokumen pendukungnya.';

        // 3. Kinerja keuangan
        $fin = [];
        if ($pk && $this->has($pk['c1000000000'])) {
            $fin[] = 'total aset tercatat sebesar ' . self::rp($pk['c1000000000']) . self::growth($pk['c1000000000'], $pk['p1000000000']);
        }
        if ($pk && $this->has($pk['c1104010100'])) {
            $fin[] = 'kredit yang diberikan mencapai ' . self::rp($pk['c1104010100']) . self::growth($pk['c1104010100'], $pk['p1104010100']);
        }
        if ($pk && ($this->has($pk['c2102010100']) || $this->has($pk['c2102020100']))) {
            $c = (float) $pk['c2102010100'] + (float) $pk['c2102020100'];
            $pv = $this->has($pk['p2102010100']) || $this->has($pk['p2102020100']) ? (float) $pk['p2102010100'] + (float) $pk['p2102020100'] : null;
            $fin[] = 'dana pihak ketiga dalam bentuk tabungan dan deposito terhimpun sebesar ' . self::rp($c) . self::growth($c, $pv);
        }
        if ($pk && $this->has($pk['c3000000000'])) {
            $fin[] = 'ekuitas menjadi ' . self::rp($pk['c3000000000']) . self::growth($pk['c3000000000'], $pk['p3000000000']);
        }
        if (!$pk) {
            $this->missing[] = 'Laporan Posisi Keuangan';
        }
        $laba = $lr && $this->has($lr['c3104040400']) ? [$lr['c3104040400'], $lr['p3104040400']] : ($ik && $this->has($ik['n3104040400']) ? [$ik['n3104040400'], null] : null);
        if (!$laba) {
            $this->missing[] = 'Laporan Laba Rugi / Ikhtisar Keuangan';
        }
        if ($fin || $laba) {
            $s = 'Sepanjang tahun ' . $th . ', Bank tetap menjalankan fungsi intermediasi dengan baik. ';
            if ($fin) {
                $fin[0] = 'Pada posisi 31 Desember ' . $th . ', ' . $fin[0];
                $s .= implode('. ', array_map('ucfirst', $fin)) . '. ';
            }
            if ($laba) {
                $neg = (float) $laba[0] < 0;
                $s .= 'Dari sisi rentabilitas, Bank ' . ($neg ? 'mencatat rugi' : 'membukukan laba') . ' tahun berjalan sebesar ' . self::rp(abs((float) $laba[0]))
                    . ($this->has($laba[1]) ? ' dibandingkan ' . ((float) $laba[1] < 0 ? 'rugi ' : '') . self::rp(abs((float) $laba[1])) . ' pada tahun sebelumnya' : '') . '.';
            }
            $p[] = trim($s);
        }

        // 4. Rasio kesehatan
        if ($ka && array_filter($ka, fn($v) => $this->has($v))) {
            $r = [];
            $map = [['r0101', 'rasio KPMM'], ['r0204', 'NPL gross'], ['r0203', 'NPL neto'], ['r0401', 'ROA'], ['r0402', 'BOPO'], ['r0501', 'LDR']];
            foreach ($map as [$f, $l]) {
                if ($this->has($ka[$f])) {
                    $r[] = $l . ' ' . self::pct($ka[$f]);
                }
            }
            $s = 'Indikator keuangan utama Bank pada akhir tahun menunjukkan ' . self::join($r) . '.';
            $notes = [];
            if ($this->has($ka['r0101'])) {
                $notes[] = (float) $ka['r0101'] >= 12 ? 'Permodalan berada di atas ketentuan minimum sehingga memberikan ruang yang cukup untuk ekspansi usaha'
                    : 'Permodalan perlu diperkuat agar memenuhi ketentuan minimum';
            }
            if ($this->has($ka['r0204'])) {
                $notes[] = (float) $ka['r0204'] > 5 ? 'Kualitas kredit masih memerlukan perhatian karena NPL berada di atas batas 5%; upaya penagihan dan penyelesaian kredit bermasalah akan terus diintensifkan'
                    : 'Kualitas kredit relatif terjaga dengan NPL di bawah batas 5%';
            }
            if ($this->has($ka['r0402']) && (float) $ka['r0402'] > 94) {
                $notes[] = 'Efisiensi operasional juga masih perlu ditingkatkan mengingat BOPO yang cukup tinggi';
            }
            if ($notes) {
                $s .= ' ' . implode('. ', $notes) . '.';
            }
            $p[] = $s;
        } else {
            $this->missing[] = 'Kualitas Aset Produktif dan Rasio Keuangan';
        }

        // 5. Organisasi & SDM
        $pegawai = $sdm ? (int) $sdm['f_pemasaran'] + (int) $sdm['f_pelayanan'] + (int) $sdm['f_lainnya'] : 0;
        $org = [];
        if ($nPengurus) {
            $org[] = $nPengurus . ' anggota Direksi dan Dewan Komisaris';
        }
        if ($nPejabat) {
            $org[] = $nPejabat . ' pejabat eksekutif';
        }
        if ($pegawai) {
            $org[] = $pegawai . ' pegawai';
        }
        if ($org) {
            $p[] = 'Seluruh pencapaian tersebut tidak lepas dari peran ' . self::join($org)
                . ($nKantor ? ' yang melayani nasabah melalui ' . $nKantor . ' kantor' : '')
                . '. Kami terus berinvestasi pada peningkatan kompetensi sumber daya manusia karena mereka merupakan penggerak utama keberlangsungan Bank.';
        } else {
            $this->missing[] = 'Data Pengurus / Komposisi SDM';
        }

        // 6. Arah ke depan & 7. Terima kasih
        $p[] = 'Memasuki tahun ' . ($th + 1) . ', Bank akan memusatkan perhatian pada penguatan tata kelola dan manajemen risiko, perbaikan kualitas aset, '
            . 'peningkatan mutu layanan, serta pemanfaatan teknologi informasi secara tepat guna, agar pertumbuhan yang dicapai tetap sehat dan berkelanjutan.';
        $p[] = 'Akhir kata, kami mengucapkan terima kasih kepada para pemegang saham, Dewan Komisaris, Otoritas Jasa Keuangan, nasabah, mitra kerja, '
            . 'serta seluruh karyawan atas kepercayaan, dukungan, dan dedikasi yang telah diberikan. Semoga laporan ini bermanfaat bagi semua pihak yang berkepentingan.';

        $ttd = 'Hormat kami,<br><b>' . esc($nama) . '</b><br><br><br>';
        $ttd .= $dirut ? '<b><u>' . esc($dirut['nama']) . '</u></b><br>Direktur Utama' : '<b>Direksi</b>';
        $p[] = $ttd;

        return ['html' => '<p>' . implode('</p><p>', $p) . '</p>', 'missing' => $this->missing];
    }

    private function row(string $table, string $cols): ?array
    {
        return $this->db->table($table)->select($cols)
            ->where(['kodebpr' => $this->kodebpr, 'periode_id' => (int) $this->periode['id']])->get(1)->getRowArray() ?: null;
    }

    private function has($v): bool
    {
        return $v !== null && $v !== '';
    }

    /** Rupiah ringkas: Rp 22,13 miliar / Rp 450,4 juta / Rp 125.000 — $v dalam RIBUAN rupiah (satuan formulir keuangan). */
    private static function rp($v): string
    {
        $v = (float) $v * 1000;
        $a = abs($v);
        foreach ([[1e12, 'triliun'], [1e9, 'miliar'], [1e6, 'juta']] as [$d, $u]) {
            if ($a >= $d) {
                return 'Rp' . ($v < 0 ? '-' : '') . rtrim(rtrim(number_format($a / $d, 2, ',', '.'), '0'), ',') . ' ' . $u;
            }
        }
        return 'Rp' . number_format($v, 0, ',', '.');
    }

    private static function pct($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%';
    }

    /** " atau tumbuh 5,11% dari Rp4,5 miliar pada akhir tahun sebelumnya" */
    private static function growth($c, $p): string
    {
        if ($p === null || $p === '' || (float) $p == 0) {
            return '';
        }
        $g = ((float) $c - (float) $p) / abs((float) $p) * 100;
        if (abs($g) < 0.005) {
            return ', relatif sama dengan tahun sebelumnya';
        }
        return ' atau ' . ($g > 0 ? 'tumbuh ' : 'turun ') . self::pct(abs($g)) . ' dari ' . self::rp($p) . ' pada akhir tahun sebelumnya';
    }

    /** "a, b, dan c" */
    private static function join(array $x): string
    {
        $last = array_pop($x);
        return $x ? implode(', ', $x) . (count($x) > 1 ? ',' : '') . ' dan ' . $last : (string) $last;
    }
}
