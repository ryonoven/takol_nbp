<?php

namespace App\Models;

/**
 * Laporan Berkelanjutan (bukan RAKB / Realisasi RAKB) — satu baris per BPR + periode tahunan.
 *  1. strategi                        : Strategi Berkelanjutan
 *  2. ekonomi/sosial/lingkungan       : Ikhtisar Kinerja Keberlanjutan (+ lingkungan_ket)
 *  3. Profil Perusahaan
 *     A. visi, misi, nilai_budaya     : Visi, Misi dan Nilai Budaya Berkelanjutan
 *     B. Informasi Perusahaan         : dari Informasi BPR + Jaringan Kantor (infobpr_kantor) — tidak disimpan di sini
 *        (kolom lama kantor_cabang/kantor_kas tidak dipakai lagi)
 *     C. skala                        : Total Aset dan Kewajiban (ribuan rupiah)
 *        karyawan_ket + kar_gender/kar_pendidikan/kar_status : Jumlah Karyawan
 *        saham                        : Persentase Kepemilikan Saham, JSON [{n: pemegang saham, v: kepemilikan (ribuan rp)}]; % dihitung
 *     D. produk                       : Produk dan Layanan Kegiatan Usaha, pohon JSON [{t: judul, d: deskripsi, c: [anak...]}] (maks 3 tingkat)
 *     E. asosiasi                     : Keanggotaan pada Asosiasi
 *     F. perubahan                    : Perubahan Perusahaan yang Bersifat Signifikan
 * Tabel disimpan sebagai JSON [{k: keterangan, s: satuan, v: [tahun, tahun-1, tahun-2]}];
 * nilai berupa angka desimal ternormalisasi ("5787", "-12.5") atau "" (kosong).
 */
class M_laporanberkelanjutan extends M_tahunansingle
{
    protected $table = 'laporanberkelanjutan';

    /** Isian teks: kolom => [label, batas karakter] */
    public const TEXTS = [
        'strategi' => ['Strategi Berkelanjutan', 5000],
        'lingkungan_ket' => ['Penjelasan Kinerja Lingkungan Hidup', 5000],
        'visi' => ['Visi', 3000],
        'misi' => ['Misi', 5000],
        'nilai_budaya' => ['Nilai Budaya Berkelanjutan', 5000],
        'karyawan_ket' => ['Penjelasan Jumlah Karyawan', 5000],
        'asosiasi' => ['Keanggotaan pada Asosiasi', 5000],
        'perubahan' => ['Perubahan Perusahaan yang Bersifat Signifikan', 5000],
        'kebijakan' => ['Kebijakan Merespon Tantangan', 5000],
        'penerapan' => ['Penerapan Keuangan Berkelanjutan', 5000],
        'tk_pengantar' => ['Pengantar Tata Kelola Keberlanjutan', 3000],
        'kb_ket' => ['Kegiatan Membangun Budaya Keberlanjutan', 5000],
    ];

    /** Persentase Kepemilikan Saham */
    public const MAX_SAHAM = 30;
    public const MAX_SAHAM_NAMA = 150;

    /** Produk dan Layanan: kedalaman maks (1. Simpanan > a) Tabungan > 1) Tabungan X), jumlah simpul & panjang isian */
    public const PRODUK_DEPTH = 3;
    public const PRODUK_MAX_NODES = 200;
    public const PRODUK_MAX_JUDUL = 150;
    public const PRODUK_MAX_DESK = 3000;
    public const PRODUK_DEFAULT = [['t' => 'Simpanan', 'd' => '', 'c' => []], ['t' => 'Kredit', 'd' => '', 'c' => []]];

    /** Pohon isian: kolom => [label (untuk pesan), kedalaman maks, bawaan] */
    public const TREES = [
        'produk' => ['produk/layanan', 3, self::PRODUK_DEFAULT],
        'target' => ['strategi pencapaian target', 2, []],
        'ks_kinerja' => ['kinerja sosial', 2, []],
    ];

    /** Kolom per bagian (Simpan per bagian hanya memproses kolom bagian tersebut). */
    public const BAGIAN = [
        1 => ['strategi'],
        2 => ['ekonomi', 'sosial', 'lingkungan', 'lingkungan_ket'],
        3 => ['visi', 'misi', 'nilai_budaya', 'skala', 'karyawan_ket', 'kar_gender', 'kar_pendidikan', 'kar_status', 'saham', 'produk', 'asosiasi', 'perubahan'],
        4 => ['kebijakan', 'penerapan', 'target'],
        5 => ['tk_pengantar', 'tk_ketua', 'tk_anggota', 'tk_tugas'],
        6 => ['kb_ket', 'kb_tabel', 'ke_keuangan', 'ke_rasio', 'ks_kinerja'],
        7 => ['ttd_tempat', 'ttd_tanggal', 'ttd_dirut', 'ttd_direktur', 'ttd_komut', 'ttd_komisaris'],
    ];

    /**
     * Tabel: kunci => [nomor/huruf, judul, ikon, baris bawaan [keterangan, satuan], opsi]
     * opsi: satuan (kolom satuan tampil), label (judul kolom keterangan), total (baris Jumlah),
     *       suffix (akhiran nilai di PDF), note (catatan di atas tabel), scope (kelompok data sumber)
     */
    public const TABLES = [
        'ekonomi' => ['A.', 'Kinerja Aspek Ekonomi', 'fa-coins', [
            ['Pendapatan Operasional', 'Juta Rp'],
            ['Total Kredit Yang Diberikan', 'Juta Rp'],
            ['Total Aset', 'Juta Rp'],
            ['Nasabah', 'Rekening'],
            ['Laba Tahun Berjalan', 'Juta Rp'],
        ], ['satuan' => true, 'scope' => 'kinerja']],
        'sosial' => ['B.', 'Kinerja Aspek Sosial', 'fa-hands-helping', [
            ['Jumlah Total Karyawan', 'Orang'],
            ['Jumlah Peserta mengikuti Pelatihan', 'Orang'],
            ['Jumlah Tenaga Pemasaran', 'Orang'],
        ], ['satuan' => true, 'scope' => 'kinerja']],
        'lingkungan' => ['C.', 'Kinerja Aspek Lingkungan Hidup', 'fa-leaf', [
            ['Penggunaan listrik', 'Juta Rp'],
            ['Penggunaan air', 'Ribu Rp'],
        ], ['satuan' => true, 'scope' => 'kinerja']],
        'skala' => ['1)', 'Total Aset dan Kewajiban', 'fa-landmark', [
            ['Aset', ''],
            ['Kewajiban', ''],
            ['Dana Pihak Ketiga', ''],
        ], ['label' => 'Uraian', 'note' => '*dalam ribuan rupiah', 'scope' => 'skala']],
        'kar_gender' => ['a.', 'Jumlah dan komposisi karyawan berdasarkan Jenis Kelamin', 'fa-venus-mars', [
            ['Pria', ''],
            ['Wanita', ''],
        ], ['label' => 'Jenis Kelamin', 'total' => true, 'suffix' => ' orang', 'scope' => 'karyawan']],
        'kar_pendidikan' => ['b.', 'Jumlah dan komposisi karyawan berdasarkan Tingkat Pendidikan', 'fa-graduation-cap', [
            ['Pasca Sarjana (S-2)', ''],
            ['Sarjana (S-1)', ''],
            ['Sarjana Muda / Diploma (D3)', ''],
            ['SMA Sederajat', ''],
        ], ['label' => 'Tingkat Pendidikan', 'total' => true, 'suffix' => ' orang', 'scope' => 'karyawan']],
        'kar_status' => ['c.', 'Jumlah dan komposisi karyawan berdasarkan Status Ketenagakerjaan', 'fa-id-card', [
            ['PKWTT', ''],
            ['PKWT', ''],
        ], ['label' => 'Status Ketenagakerjaan', 'total' => true, 'suffix' => ' orang', 'scope' => 'karyawan']],
        'ke_keuangan' => ['', 'Kinerja Keuangan', 'fa-coins', [
            ['Total Aset', ''],
            ['Kredit yang diberikan', ''],
            ['Dana Pihak Ketiga', ''],
            ['Pendapatan Operasional', ''],
            ['Biaya Operasional', ''],
            ['Laba Operasional', ''],
            ['Laba Bersih', ''],
        ], ['label' => 'Uraian', 'note' => '*dalam ribuan rupiah', 'scope' => 'keuangan6']],
        'ke_rasio' => ['', 'Rasio Keuangan (%)', 'fa-percent', [
            ['KPMM', ''],
            ['NPL Gross', ''],
            ['ROA', ''],
            ['CR', ''],
            ['BOPO', ''],
            ['LDR', ''],
        ], ['label' => 'Uraian', 'scope' => 'rasio']],
    ];

    public const MAX_ROWS = 15;
    public const MAX_KET = 150;
    public const MAX_SATUAN = 30;

    public static function dataFields(): array
    {
        return array_merge(array_keys(self::TEXTS), array_keys(self::TABLES), ['saham'], array_keys(self::TREES), array_keys(self::LINES), array_keys(self::LISTS), array_keys(self::DATES), ['kb_tabel', 'lampiran_pdf']);
    }

    /** 5. Tata Kelola Keberlanjutan — isian satu baris: kolom => [label, batas karakter] */
    public const LINES = [
        'tk_ketua' => ['Ketua', 150],
        'ttd_tempat' => ['Tempat pelaporan', 100],
        'ttd_dirut' => ['Direktur Utama', 150],
        'ttd_komut' => ['Komisaris Utama', 150],
    ];

    /** 5. Tata Kelola Keberlanjutan — daftar: kolom => [label, maks butir, batas karakter per butir, penomoran 'num'|'alpha'] */
    public const LISTS = [
        'tk_anggota' => ['Anggota', 30, 150, 'num'],
        'tk_tugas' => ['Tugas', 20, 300, 'alpha'],
        'ttd_direktur' => ['Direktur', 10, 150, 'num'],
        'ttd_komisaris' => ['Komisaris', 10, 150, 'num'],
    ];

    /** Isian tanggal (Y-m-d): kolom => label */
    public const DATES = [
        'ttd_tanggal' => 'Tanggal pelaporan',
    ];

    /** 6.A Kegiatan Membangun Budaya Keberlanjutan: tabel per bidang [{b: bidang, r: [{c: capaian, s: strategi, t: target}]}] */
    public const KB_DEFAULT = [['b' => 'Bidang Pendidikan', 'r' => []], ['b' => 'Bidang Sosial', 'r' => []]];
    public const KB_MAX_GROUPS = 15;
    public const KB_MAX_ROWS = 30;
    public const KB_MAX_BIDANG = 150;
    public const KB_MAX_CELL = 1500;

    /** Tabel 6.A tersimpan (bawaan bila belum pernah diisi). */
    public static function kbTabel(?array $row): array
    {
        $j = $row ? json_decode((string) ($row['kb_tabel'] ?? ''), true) : null;
        return is_array($j) ? self::cleanKb($j) : self::KB_DEFAULT;
    }

    /** Rapikan tabel 6.A; baris kosong & bidang kosong dibuang. $errors (by ref, array) diisi bila ada pelanggaran. */
    public static function cleanKb(array $groups, ?array &$errors = null): array
    {
        $s = static fn($v) => trim(str_replace("\r\n", "\n", is_scalar($v) ? (string) $v : ''));
        $out = [];
        foreach ($groups as $g) {
            if (!is_array($g)) {
                continue;
            }
            $b = trim(preg_replace('/\s+/u', ' ', $s($g['b'] ?? '')));
            $rows = [];
            foreach (is_array($g['r'] ?? null) ? $g['r'] : [] as $r) {
                if (!is_array($r)) {
                    continue;
                }
                $x = ['c' => $s($r['c'] ?? ''), 's' => $s($r['s'] ?? ''), 't' => $s($r['t'] ?? '')];
                if (implode('', $x) === '') {
                    continue;
                }
                if ($errors !== null && max(array_map('mb_strlen', $x)) > self::KB_MAX_CELL) {
                    $errors[] = ($b ?: 'Bidang') . ': isian sel maksimal ' . number_format(self::KB_MAX_CELL, 0, ',', '.') . ' karakter.';
                }
                $rows[] = $x;
            }
            if ($b === '' && !$rows) {
                continue;
            }
            if ($errors !== null) {
                if ($b === '') {
                    $errors[] = 'Ada baris kegiatan tanpa nama bidang.';
                } elseif (mb_strlen($b) > self::KB_MAX_BIDANG) {
                    $errors[] = 'Nama bidang maksimal ' . self::KB_MAX_BIDANG . ' karakter.';
                }
                if (count($rows) > self::KB_MAX_ROWS) {
                    $errors[] = $b . ': maksimal ' . self::KB_MAX_ROWS . ' baris.';
                }
            }
            $out[] = ['b' => $b, 'r' => $rows];
        }
        if ($errors !== null && count($out) > self::KB_MAX_GROUPS) {
            $errors[] = 'Maksimal ' . self::KB_MAX_GROUPS . ' bidang.';
        }
        return $out;
    }

    /** Lembar persetujuan & penandatanganan tersimpan. */
    public static function ttd(?array $row): array
    {
        $list = static function ($v): array {
            $j = json_decode((string) $v, true);
            return is_array($j) ? array_values(array_filter(array_map(static fn($x) => is_scalar($x) ? trim((string) $x) : '', $j), static fn($x) => $x !== '')) : [];
        };
        return [
            'ttd_tempat' => (string) ($row['ttd_tempat'] ?? ''),
            'ttd_tanggal' => (string) ($row['ttd_tanggal'] ?? ''),
            'ttd_dirut' => (string) ($row['ttd_dirut'] ?? ''),
            'ttd_direktur' => $list($row['ttd_direktur'] ?? ''),
            'ttd_komut' => (string) ($row['ttd_komut'] ?? ''),
            'ttd_komisaris' => $list($row['ttd_komisaris'] ?? ''),
        ];
    }

    /** Isian bawaan Tata Kelola bila belum pernah diisi ({nama} = nama BPR); tetap dapat diubah. */
    public const TK_DEFAULT = [
        'tk_pengantar' => 'Dalam pelaksanaan penerapan Keuangan Berkelanjutan {nama}, pihak yang bertanggung jawab pada pelaksanaan Keuangan Berkelanjutan adalah sebagai berikut:',
        'tk_ketua' => 'Direktur Utama',
        'tk_anggota' => [],
        'tk_tugas' => [
            'Bertanggung jawab terhadap perencanaan program keuangan berkelanjutan;',
            'Melaksanakan dan memonitor program keuangan berkelanjutan;',
            'Melakukan evaluasi pelaksanaan program keuangan berkelanjutan.',
        ],
    ];

    /**
     * Isian Tata Kelola (pengantar, ketua, anggota, tugas). Bila bagian 5 belum pernah disimpan -> bawaan TK_DEFAULT.
     * @return array{tk_pengantar:string, tk_ketua:string, tk_anggota:string[], tk_tugas:string[], default:bool}
     */
    public static function tataKelola(?array $row, string $namabpr): array
    {
        $saved = $row && ($row['tk_anggota'] ?? null) !== null;
        if (!$saved) {
            return ['tk_pengantar' => str_replace('{nama}', $namabpr ?: 'BPR', self::TK_DEFAULT['tk_pengantar']), 'default' => true] + self::TK_DEFAULT;
        }
        $list = static function ($v): array {
            $j = json_decode((string) $v, true);
            return is_array($j) ? array_values(array_filter(array_map(static fn($x) => is_scalar($x) ? trim((string) $x) : '', $j), static fn($x) => $x !== '')) : [];
        };
        return [
            'tk_pengantar' => (string) ($row['tk_pengantar'] ?? ''),
            'tk_ketua' => (string) ($row['tk_ketua'] ?? ''),
            'tk_anggota' => $list($row['tk_anggota'] ?? ''),
            'tk_tugas' => $list($row['tk_tugas'] ?? ''),
            'default' => false,
        ];
    }

    /** Penomoran daftar: 'num' -> "1.", 'alpha' -> "a." */
    public static function listNo(string $style, int $i): string
    {
        return $style === 'alpha' ? self::alpha($i) . '.' : ($i + 1) . '.';
    }

    /** Pemegang saham tersimpan: [{n, v}] */
    public static function saham(?array $row): array
    {
        $j = $row ? json_decode((string) ($row['saham'] ?? ''), true) : null;
        return is_array($j) ? array_values(array_filter(array_map(static fn($r) => is_array($r) ? ['n' => (string) ($r['n'] ?? ''), 'v' => (string) ($r['v'] ?? '')] : null, $j))) : [];
    }

    /** Pohon produk tersimpan (bawaan: Simpanan, Kredit). */
    public static function produk(?array $row): array
    {
        return self::tree($row, 'produk');
    }

    /** Pohon tersimpan untuk kolom TREES (produk, target); bawaan bila belum pernah diisi. */
    public static function tree(?array $row, string $col): array
    {
        $j = $row ? json_decode((string) ($row[$col] ?? ''), true) : null;
        return is_array($j) ? self::cleanTree($j, 1, $n, $e, self::TREES[$col][1]) : self::TREES[$col][2];
    }

    /**
     * Rapikan pohon: hanya t/d/c, trim, potong kedalaman ($maxDepth) & jumlah simpul; simpul tanpa judul & tanpa isi dibuang.
     * $count (by ref) = jumlah simpul; $errors (by ref, array) diisi bila melebihi batas. $what = nama isian untuk pesan.
     */
    public static function cleanTree(array $nodes, int $depth, ?int &$count = 0, ?array &$errors = null, int $maxDepth = self::PRODUK_DEPTH, string $what = 'produk/layanan'): array
    {
        $count ??= 0;
        $out = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $t = trim(preg_replace('/\s+/u', ' ', (string) ($node['t'] ?? '')));
            $d = trim(str_replace("\r\n", "\n", (string) ($node['d'] ?? '')));
            $c = $depth < $maxDepth && is_array($node['c'] ?? null) ? self::cleanTree($node['c'], $depth + 1, $count, $errors, $maxDepth, $what) : [];
            if ($t === '' && $d === '' && !$c) {
                continue;
            }
            if ($errors !== null) {
                if ($t === '') {
                    $errors[] = 'Ada ' . $what . ' tanpa nama' . ($d !== '' ? ' (deskripsi: "' . mb_substr($d, 0, 30) . '…")' : '') . '.';
                } elseif (mb_strlen($t) > self::PRODUK_MAX_JUDUL) {
                    $errors[] = '"' . mb_substr($t, 0, 30) . '…": nama maksimal ' . self::PRODUK_MAX_JUDUL . ' karakter.';
                }
                if (mb_strlen($d) > self::PRODUK_MAX_DESK) {
                    $errors[] = '"' . mb_substr($t, 0, 30) . '": deskripsi maksimal ' . number_format(self::PRODUK_MAX_DESK, 0, ',', '.') . ' karakter.';
                }
            }
            $count++;
            $out[] = ['t' => $t, 'd' => $d, 'c' => $c];
        }
        if ($errors !== null && $depth === 1 && $count > self::PRODUK_MAX_NODES) {
            $errors[] = ucfirst($what) . ' maksimal ' . self::PRODUK_MAX_NODES . ' butir.';
        }
        return $out;
    }

    /** Penomoran per tingkat: 1. / a) / 1) */
    public static function produkNo(int $depth, int $i): string
    {
        return match ($depth) {
            1 => ($i + 1) . '.',
            2 => self::alpha($i) . ')',
            default => ($i + 1) . ')',
        };
    }

    private static function alpha(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(97 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    /**
     * Lampiran PDF Laporan Berkelanjutan (bila BPR sudah memiliki laporan dalam bentuk PDF).
     * Bila ada: formulir 1–7 tidak diisi, dan PDF ini digabung ke PDF Dokumen Pendukung (setelah ketiga dokumen).
     */
    public const PDF_DIR = 'uploads/laporanberkelanjutan/';
    public const PDF_MAX_KB = 20480;

    public static function pdfDir(string $kodebpr): string
    {
        return WRITEPATH . self::PDF_DIR . preg_replace('/[^A-Za-z0-9_-]/', '', $kodebpr) . '/';
    }

    /** Path file lampiran PDF milik baris (null bila tidak ada / tidak valid). */
    public static function lampiranPath(?array $row): ?string
    {
        $name = (string) ($row['lampiran_pdf'] ?? '');
        if ($name === '' || !preg_match('/^[A-Za-z0-9_-]+\.pdf$/', $name)) {
            return null;
        }
        $path = self::pdfDir((string) $row['kodebpr']) . $name;
        return is_file($path) ? $path : null;
    }

    /** Path lampiran PDF untuk BPR + periode (dipakai Dokumen Pendukung & PDF Laporan Tahunan). */
    public function lampiranFor(string $kodebpr, int $periodeId): ?string
    {
        return self::lampiranPath($this->findFor($periodeId, $kodebpr));
    }

    /** Judul bagian (untuk daftar kelengkapan). */
    public const BAGIAN_TITLE = [
        1 => 'Strategi Berkelanjutan',
        2 => 'Ikhtisar Kinerja Keberlanjutan',
        3 => 'Profil Perusahaan',
        4 => 'Penjelasan Direksi',
        5 => 'Tata Kelola Keberlanjutan',
        6 => 'Kinerja Keberlanjutan',
        7 => 'Lembar Persetujuan & Penandatanganan',
    ];

    /**
     * Isian formulir yang belum lengkap: [bagian => [keterangan, ...]] (kosong = lengkap).
     * Semua teks wajib, tabel wajib ada & nilai tahun laporan terisi, daftar/pohon minimal satu butir,
     * bagian 5 wajib pernah disimpan, lembar persetujuan lengkap.
     */
    public static function missing(?array $row): array
    {
        $out = [];
        $add = static function (string $f, string $label) use (&$out): void {
            foreach (self::BAGIAN as $b => $cols) {
                if (in_array($f, $cols, true)) {
                    $out[$b][] = $label;
                    return;
                }
            }
        };
        $tk = self::tataKelola($row, '');
        foreach (self::TEXTS as $f => [$label]) {
            if ($f === 'tk_pengantar' && $tk['default']) {
                continue;   // dilaporkan sebagai "Tata Kelola belum disimpan"
            }
            if (trim((string) ($row[$f] ?? '')) === '') {
                $add($f, $label);
            }
        }
        foreach (self::TABLES as $t => [, $title]) {
            $rows = ($row[$t] ?? null) === null ? [] : self::rows($row, $t);
            if (!$rows) {
                $add($t, 'Tabel ' . $title);
            } elseif (array_filter($rows, static fn($r) => $r['v'][0] === '')) {
                $add($t, 'Tabel ' . $title . ' (kolom tahun laporan ada yang kosong; isi 0 bila tidak ada)');
            }
        }
        if (!self::saham($row)) {
            $add('saham', 'Persentase Kepemilikan Saham');
        }
        foreach (['produk' => 'Produk dan Layanan Kegiatan Usaha', 'target' => 'Strategi Pencapaian Target', 'ks_kinerja' => 'Kinerja Sosial'] as $col => $label) {
            if (($row[$col] ?? null) === null || !self::tree($row, $col)) {
                $add($col, $label);
            }
        }
        if (($row['kb_tabel'] ?? null) === null || !array_filter(self::kbTabel($row), static fn($g) => $g['r'])) {
            $add('kb_tabel', 'Tabel Kegiatan Membangun Budaya Keberlanjutan');
        }
        // 5. Tata Kelola: wajib pernah disimpan (isian bawaan belum dihitung)
        if ($tk['default']) {
            $add('tk_anggota', 'Tata Kelola Keberlanjutan belum disimpan');
        } else {
            foreach (['tk_ketua' => 'Ketua', 'tk_anggota' => 'Anggota', 'tk_tugas' => 'Tugas'] as $f => $label) {
                if (!$tk[$f]) {
                    $add($f, $label);
                }
            }
        }
        $ttd = self::ttd($row);
        foreach (['ttd_tempat' => 'Tempat pelaporan', 'ttd_tanggal' => 'Tanggal pelaporan', 'ttd_dirut' => 'Direktur Utama', 'ttd_direktur' => 'Direktur', 'ttd_komut' => 'Komisaris Utama', 'ttd_komisaris' => 'Komisaris'] as $f => $label) {
            if (!$ttd[$f]) {
                $add($f, $label);
            }
        }
        ksort($out);
        return $out;
    }

    /** Siap digabung ke Dokumen Pendukung: PDF terlampir, atau formulir lengkap. */
    public static function isReady(?array $row): bool
    {
        return $row && (self::lampiranPath($row) || !self::missing($row));
    }

    /** Opsi tabel dengan nilai bawaan. */
    public static function opts(string $tbl): array
    {
        return self::TABLES[$tbl][4] + ['satuan' => false, 'label' => 'Keterangan', 'total' => false, 'suffix' => '', 'note' => '', 'scope' => ''];
    }

    /** Baris tabel tersimpan; baris bawaan (nilai kosong) bila belum pernah diisi. */
    public static function rows(?array $row, string $tbl): array
    {
        $j = $row ? json_decode((string) ($row[$tbl] ?? ''), true) : null;
        if (is_array($j)) {
            return array_values(array_filter(array_map(static fn($r) => is_array($r) ? [
                'k' => (string) ($r['k'] ?? ''),
                's' => (string) ($r['s'] ?? ''),
                'v' => array_map('strval', array_pad(array_slice((array) ($r['v'] ?? []), 0, 3), 3, '')),
            ] : null, $j)));
        }
        return array_map(static fn($d) => ['k' => $d[0], 's' => $d[1], 'v' => ['', '', '']], self::TABLES[$tbl][3]);
    }

    /** Jumlah per kolom tahun ('' bila kolom kosong semua). */
    public static function totals(array $rows): array
    {
        $out = [];
        foreach ([0, 1, 2] as $c) {
            $vals = array_filter(array_column(array_column($rows, 'v'), $c), static fn($v) => $v !== '');
            $out[] = $vals ? rtrim(rtrim(number_format(array_sum(array_map('floatval', $vals)), 2, '.', ''), '0'), '.') : '';
        }
        return $out;
    }

    /** Baris tahun sebelumnya (BPR sama) untuk prefill; null bila tidak ada. */
    public function findPrevYear(string $kodebpr, int $tahun): ?array
    {
        return $this->db->table($this->table . ' lb')->select('lb.*')
            ->join('periode_tahunan p', 'p.id = lb.periode_id')
            ->where(['lb.kodebpr' => $kodebpr, 'p.tahun' => $tahun - 1])
            ->orderBy('lb.id', 'DESC')->get(1)->getRowArray() ?: null;
    }
}
