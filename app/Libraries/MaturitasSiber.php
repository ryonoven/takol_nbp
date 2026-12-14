<?php

namespace App\Libraries;

/**
 * Penilaian Maturitas Keamanan Siber BPR (periode Laporan TI, tabel periode_ti).
 *
 * Master kertas kerja di database (diubah Admin di halaman Maturitassiberadmin):
 *   maturitassiber_domain  — nama & bobot domain
 *   maturitassiber_param   — parameter penilaian, sub domain, kriteria peringkat 1–5 (k1..k5), urutan, aktif
 * Data master di-cache (kunci CACHE_KEY) dan dihapus setiap kali Admin menyimpan perubahan (flush()).
 * Nomor parameter (`no`) adalah kunci tetap penilaian; nomor tampilan dihitung ulang dari urutan parameter aktif.
 *
 * Perhitungan:
 *   Peringkat domain   = rata-rata nilai parameter aktif domain, dibulatkan (≥ ,5 ke atas) → 1–5
 *   Nilai komposit     = Σ (bobot domain × peringkat domain)
 *   Peringkat komposit = nilai komposit dibulatkan (≥ ,5 ke atas) → 1–5
 *
 * Tabel penilaian: maturitassiber (nilai per parameter), maturitassiber_approval (persetujuan Direktur Utama per domain),
 *                  maturitassiber_komentar + maturitassiber_reads (komentar per parameter).
 */
final class MaturitasSiber
{
    public const JUDUL = 'Laporan Penilaian Maturitas Keamanan Siber';

    /** Nama peringkat 1–5. */
    public const PERINGKAT = [1 => 'Sangat Memadai', 2 => 'Memadai', 3 => 'Cukup Memadai', 4 => 'Kurang Memadai', 5 => 'Tidak Memadai'];

    public const T_DOMAIN = 'maturitassiber_domain';
    public const T_PARAM = 'maturitassiber_param';
    public const T_NILAI = 'maturitassiber';
    public const T_APPROVAL = 'maturitassiber_approval';
    public const T_TTD = 'maturitassiber_ttd';
    /** Batas penandatangan pada Lembar Persetujuan & Penandatanganan. */
    public const MAX_SIGNERS = 8;
    public const T_KOM = 'maturitassiber_komentar';
    public const T_READ = 'maturitassiber_reads';

    private const CACHE_KEY = 'maturitas_siber_master_v4';   // ganti versi bila struktur data berubah
    private const SQL_HINT = 'Jalankan sql_maturitas_siber_hostinger.sql.';

    private static ?array $data = null;

    /**
     * Master kertas kerja (hanya parameter aktif):
     *   domains [no => [no, name, bobot, params[] (nomor parameter, urut)]]
     *   params  [no => [no, label (nomor tampilan), domain, sub, text, kriteria [1..5 => teks]]]
     *   peringkat [1..5 => nama], error (string, kosong bila siap)
     */
    public static function data(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }
        if (is_array($c = cache(self::CACHE_KEY))) {
            return self::$data = $c;
        }
        self::$data = self::load();
        if (self::$data['error'] === '' && self::$data['ready']) {   // belum siap → periksa ulang di request berikutnya
            cache()->save(self::CACHE_KEY, self::$data, 86400 * 30);
        }
        return self::$data;
    }

    /** Hapus cache master — panggil setelah data domain/parameter diubah. */
    public static function flush(): void
    {
        self::$data = null;
        cache()->delete(self::CACHE_KEY);
    }

    private static function load(): array
    {
        $out = ['domains' => [], 'params' => [], 'peringkat' => self::PERINGKAT, 'error' => '', 'ready' => false];
        $db = db_connect();
        $out['ready'] = $db->tableExists(self::T_NILAI) && $db->tableExists(self::T_APPROVAL) && $db->tableExists(self::T_TTD) && $db->tableExists(self::T_KOM) && $db->tableExists(self::T_READ);
        if (!$db->tableExists(self::T_DOMAIN) || !$db->tableExists(self::T_PARAM)) {
            return ['error' => 'Tabel kertas kerja maturitas belum dibuat. ' . self::SQL_HINT] + $out;
        }
        foreach ($db->table(self::T_DOMAIN)->orderBy('no', 'ASC')->get()->getResultArray() as $d) {
            $out['domains'][(int) $d['no']] = ['no' => (int) $d['no'], 'name' => $d['nama'], 'bobot' => (float) $d['bobot'], 'params' => []];
        }
        $label = 0;
        foreach ($db->table(self::T_PARAM)->where('aktif', 1)->orderBy('domain_no', 'ASC')->orderBy('urutan', 'ASC')->orderBy('no', 'ASC')->get()->getResultArray() as $p) {
            $dno = (int) $p['domain_no'];
            if (!isset($out['domains'][$dno])) {
                continue;
            }
            $no = (int) $p['no'];
            $out['params'][$no] = ['no' => $no, 'label' => ++$label, 'domain' => $dno, 'sub' => (string) $p['sub_domain'], 'text' => (string) $p['parameter'],
                'kriteria' => [1 => (string) $p['k1'], 2 => (string) $p['k2'], 3 => (string) $p['k3'], 4 => (string) $p['k4'], 5 => (string) $p['k5']]];
            $out['domains'][$dno]['params'][] = $no;
        }
        // Domain tanpa parameter aktif tidak ditampilkan & tidak dihitung
        $out['domains'] = array_filter($out['domains'], static fn($d) => $d['params']);
        if (!$out['params']) {
            $out['error'] = 'Kertas kerja maturitas belum berisi parameter. ' . self::SQL_HINT;
        }
        return $out;
    }

    /** Pembulatan peringkat: ≥ ,5 ke atas, dibatasi 1–5. */
    public static function round(float $v): int
    {
        return $v <= 0 ? 0 : max(1, min(5, (int) floor($v + 0.5)));
    }

    /** Tabel penilaian tersedia? Hasil disimpan bersama cache master (tanpa SHOW TABLES di setiap request). */
    public static function tablesReady(): bool
    {
        return !empty(self::data()['ready']);
    }

    /** Nilai per parameter: [nomor => row]. */
    public static function rows(string $kodebpr, int $pid): array
    {
        if (!self::tablesReady() || $kodebpr === '' || $pid < 1) {
            return [];
        }
        $out = [];
        foreach (db_connect()->table(self::T_NILAI)->select('id, param_no, nilai, keterangan')->where(['kodebpr' => $kodebpr, 'periode_id' => $pid])->get()->getResultArray() as $r) {
            $out[(int) $r['param_no']] = $r;
        }
        return $out;
    }

    /** Persetujuan Direktur Utama per domain: [domain_no => [approved_by, approved_at, nama]] (satu query + nama pemberi). */
    public static function approvals(string $kodebpr, int $pid): array
    {
        if (!self::tablesReady() || $kodebpr === '' || $pid < 1) {
            return [];
        }
        $out = [];
        foreach (db_connect()->table(self::T_APPROVAL . ' a')->select('a.domain_no, a.approved_by, a.approved_at, u.fullname')
            ->join('users u', 'u.id = a.approved_by', 'left')
            ->where(['a.kodebpr' => $kodebpr, 'a.periode_id' => $pid])->get()->getResultArray() as $r) {
            $out[(int) $r['domain_no']] = ['by' => (int) $r['approved_by'], 'at' => (string) $r['approved_at'], 'name' => (string) ($r['fullname'] ?? '')];
        }
        return $out;
    }

    public static function nv($r): int
    {
        $v = (int) ($r['nilai'] ?? 0);
        return $v >= 1 && $v <= 5 ? $v : 0;
    }

    /**
     * Status lengkap satu BPR & periode TI:
     *   domains [no => [no, name, bobot, total, rated, complete, avg, peringkat, nilai, approved, approved_by, approved_at, approved_name]],
     *   rated, total, complete, komposit (float|null, bila seluruh parameter dinilai), peringkat (int 0–5),
     *   approved (jumlah domain disetujui), dirut (true bila SELURUH domain lengkap & disetujui Direktur Utama),
     *   dirut_at (persetujuan terakhir).
     * Persetujuan Direktur Utama per domain hanya berlaku bila domain tersebut lengkap.
     * $approvals boleh diberikan (hasil approvals()) agar tidak query ulang.
     */
    public static function status(string $kodebpr, int $pid, ?array $rows = null, ?array $approvals = null): array
    {
        $d = self::data();
        $rows ??= self::rows($kodebpr, $pid);
        $approvals ??= self::approvals($kodebpr, $pid);
        $domains = [];
        $rated = $total = $nApproved = 0;
        $komposit = 0.0;
        $lastAt = '';
        foreach ($d['domains'] as $no => $dm) {
            $vals = array_filter(array_map(static fn($p) => self::nv($rows[$p] ?? null), $dm['params']));
            $avg = $vals ? array_sum($vals) / count($vals) : 0.0;
            $full = count($vals) === count($dm['params']);
            $pr = $full ? self::round($avg) : 0;
            $ap = $full ? ($approvals[$no] ?? null) : null;
            $domains[$no] = ['no' => $no, 'name' => $dm['name'], 'bobot' => $dm['bobot'], 'total' => count($dm['params']), 'rated' => count($vals),
                'complete' => $full, 'avg' => round($avg, 2), 'peringkat' => $pr, 'nilai' => $pr ? round($dm['bobot'] * $pr, 2) : 0.0,
                'approved' => (bool) $ap, 'approved_by' => $ap['by'] ?? 0, 'approved_at' => $ap['at'] ?? '', 'approved_name' => $ap['name'] ?? ''];
            $rated += count($vals);
            $total += count($dm['params']);
            $komposit += $dm['bobot'] * $pr;
            if ($ap) {
                $nApproved++;
                $lastAt = max($lastAt, $ap['at']);
            }
        }
        $complete = $total > 0 && $rated === $total;
        $kom = $complete ? round($komposit, 2) : null;
        $all = $complete && $nApproved === count($domains);
        return [
            'domains' => $domains, 'rated' => $rated, 'total' => $total, 'complete' => $complete,
            'komposit' => $kom, 'peringkat' => $kom !== null ? self::round($kom) : 0,
            'approved' => $nApproved, 'dirut' => $all, 'dirut_at' => $all ? $lastAt : '',
        ];
    }

    /**
     * Lembar Persetujuan & Penandatanganan: [tempat, tanggal (Y-m-d|''), signers [[nama, jabatan], ...], updated_at].
     */
    public static function ttd(string $kodebpr, int $pid): array
    {
        $r = self::tablesReady() && $kodebpr !== '' && $pid > 0
            ? db_connect()->table(self::T_TTD)->select('tempat, tanggal, penandatangan, updated_at')->where(['kodebpr' => $kodebpr, 'periode_id' => $pid])->get()->getRowArray()
            : null;
        $signers = [];
        foreach ((array) json_decode((string) ($r['penandatangan'] ?? ''), true) as $x) {
            if (is_array($x) && trim((string) ($x[0] ?? '')) !== '') {
                $signers[] = [trim((string) $x[0]), trim((string) ($x[1] ?? ''))];
            }
        }
        return ['tempat' => (string) ($r['tempat'] ?? ''), 'tanggal' => (string) ($r['tanggal'] ?? ''), 'signers' => $signers, 'updated_at' => (string) ($r['updated_at'] ?? '')];
    }

    /** Lembar persetujuan lengkap: tempat, tanggal, dan minimal satu penandatangan (nama & jabatan). */
    public static function ttdReady(array $t): bool
    {
        return $t['tempat'] !== '' && $t['tanggal'] !== '' && $t['signers'] && !array_filter($t['signers'], static fn($x) => $x[1] === '');
    }

    /** Format angka Indonesia: 2,15 */
    public static function num(?float $v, int $dec = 2): string
    {
        return $v === null ? '–' : number_format($v, $dec, ',', '.');
    }
}
