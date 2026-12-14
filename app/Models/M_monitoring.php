<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Monitoring pelaporan seluruh BPR (menu admin): Laporan Tahunan, Laporan Semesteran, Laporan SAF.
 * Tahunan: status dihitung massal per tabel (satu query per bagian untuk semua BPR).
 * Semesteran & SAF: memakai aturan yang sama dengan halaman ringkasan masing-masing
 * (Showsemesteran::status, Showsaf::statusFor) per BPR yang sudah membuat periode.
 *
 * Hasil setiap jenis: sections [{name, short}], bprs [{kodebpr, nama, sandi, periode{id,label}, cells[{st,note}],
 * detail[[label, st]], done, total, percent, status}], summary, detailHint, generated.
 *
 * Status sel:
 *   none  = belum diisi
 *   draft = sudah diisi, belum disetujui
 *   komut = disetujui Komisaris Utama, menunggu Direktur Utama (khusus Transparansi)
 *   ok    = disetujui / lengkap
 *   skip  = bagian opsional tanpa data (dianggap selesai)
 */
class M_monitoring extends Model
{
    protected $table = 'periode_tahunan';

    /** Jenis laporan yang dimonitor: kunci => [judul, tabel periode] */
    public const JENIS = [
        'tahunan' => ['Laporan Tahunan', 'periode_tahunan'],
        'semesteran' => ['Laporan Semesteran', 'periode_semesteran'],
        'saf' => ['Laporan SAF (Semesteran)', 'periode_saf'],
        'ti' => ['Laporan IT · Maturitas Keamanan Siber', 'periode_ti'],
    ];

    /** Jenis dengan periode per tahun (selain itu per semester). */
    public const TAHUNAN_JENIS = ['tahunan', 'ti'];

    /** Singkatan kolom Laporan Tahunan */
    private const SHORT_TAHUNAN = [
        'Katapengantar' => 'Pengantar', 'Datapengurus' => 'Pengurus', 'Datapejabat' => 'Pejabat', 'Kepemilikan' => 'Kepemilikan',
        'Ikhtisarkeuangan' => 'Ikhtisar', 'Kualitasaset' => 'Kual. Aset', 'Strukturorganisasi' => 'Struktur', 'Jaringankantor' => 'Jar. Kantor',
        'Komposisisdm' => 'SDM', 'Posisikeuangan' => 'Posisi Keu.', 'Labarugi' => 'Laba Rugi', 'Komitmenkontinjensi' => 'Komitmen',
        'Perubahanekuitas' => 'Ekuitas', 'Aruskas' => 'Arus Kas',
        'Riwayatbpr' => 'Riwayat', 'Penjelasannpl' => 'NPL', 'Usahasignifikan' => 'Usaha Sig.', 'Kebijaksanaanmanathn' => 'Strategi',
        'Bidusahathn' => 'Bid. Usaha', 'Titahunan' => 'TI', 'Perkembanganpasar' => 'Pasar', 'Kerjasamabpr' => 'Kerja Sama',
        'Kegiatanpengembangan' => 'Pengemb.', 'Laporanakuntan' => 'Akuntan', 'Suratpernyataandireksi' => 'Surat Pern.',
        'Dokumenpendukung' => 'Dok. Pend.', 'Showtransparansi' => 'Transparansi', 'Laporanberkelanjutan' => 'Berkelanjutan',
    ];

    /** Laporan Semesteran: kunci laporan (Showsemesteran) => singkatan kolom */
    private const SEM_REPORTS = ['profil' => 'Profil Risiko', 'gcg' => 'Tata Kelola', 'dirymf' => 'Dir. Kepatuhan', 'audit' => 'Audit Intern', 'tks' => 'TKS'];

    /** Periode semester yang ada untuk jenis semesteran/saf: [['key' => '2026-1', 'label' => '2026 Semester 1'], ...] (terbaru dulu). */
    public function semesterList(string $jenis): array
    {
        $b = $this->db->table(self::JENIS[$jenis][1])->select('tahun, semester')->distinct()->orderBy('tahun', 'DESC')->orderBy('semester', 'DESC');
        if ($jenis === 'saf') {
            $b->where('jenispelaporan', 'SAFTS');
        }
        return array_map(static fn($r) => ['key' => (int) $r['tahun'] . '-' . (int) $r['semester'], 'label' => (int) $r['tahun'] . ' Semester ' . (int) $r['semester']],
            $b->get()->getResultArray());
    }

    /** Tahun yang memiliki periode tahunan (terbaru dulu). */
    public function tahunList(string $jenis = 'tahunan'): array
    {
        if (!$this->db->tableExists(self::JENIS[$jenis][1])) {
            return [];
        }
        return array_map('intval', array_column(
            $this->db->table(self::JENIS[$jenis][1])->select('tahun')->distinct()->where('tahun IS NOT NULL')->orderBy('tahun', 'DESC')->get()->getResultArray(),
            'tahun'
        ));
    }

    /**
     * Rekap Laporan Tahunan seluruh BPR untuk satu tahun.
     * @return array{sections: array, bprs: array, summary: array}
     */
    public function tahunan(int $tahun): array
    {
        $bprs = $this->db->table('infobpr')->select('kodebpr, namabpr, sandibpr')->orderBy('kodebpr')->get()->getResultArray();

        // Periode terbaru (Koreksi menggantikan Rutin) per BPR untuk tahun tsb
        $periodes = [];
        foreach ($this->db->table('periode_tahunan')->select('id, kodebpr, kategori, jenispelaporan, updated_at')
            ->where('tahun', $tahun)->orderBy('id', 'ASC')->get()->getResultArray() as $p) {
            $periodes[$p['kodebpr']] = $p;
        }
        $pids = array_map('intval', array_column($periodes, 'id'));

        $sections = array_values(array_filter(M_showtahunan::SECTIONS, static fn($s) => !empty($s['link'])));
        $transSections = M_showtransparansi::SECTIONS;

        // Status bagian laporan tahunan (kecuali via khusus) — satu query per tabel
        $annual = [];
        foreach ($sections as $s) {
            if (!empty($s['via'])) {
                continue;
            }
            $annual[$s['link']] = $this->aggregate($s['table'], $pids);
        }
        $trans = [];
        foreach ($transSections as $t) {
            $trans[$t['controller']] = $this->aggregate($t['table'], $pids);
        }
        $dokumen = $this->dokumenStatus($pids);

        $out = [];
        $sum = ['total' => count($bprs), 'withPeriode' => 0, 'ready' => 0, 'progress' => 0, 'started' => 0];
        foreach ($bprs as $b) {
            $p = $periodes[$b['kodebpr']] ?? null;
            $row = [
                'kodebpr' => $b['kodebpr'],
                'nama' => trim((string) $b['namabpr']) !== '' ? $b['namabpr'] : '(nama belum diisi)',
                'sandi' => (string) $b['sandibpr'],
                'periode' => $p ? ['id' => (int) $p['id'], 'kategori' => $p['kategori'], 'label' => $p['kategori'] === 'K' ? 'Koreksi' : 'Rutin'] : null,
                'cells' => [],
                'detail' => [],
                'done' => 0,
                'total' => count($sections),
            ];
            if ($p) {
                $pid = (int) $p['id'];
                // Transparansi: 18 bagian
                $tDone = 0;
                $tAny = false;
                $tKomut = 0;
                foreach ($transSections as $t) {
                    $a = $trans[$t['controller']][$pid] ?? null;
                    if ($a === null) {
                        $st = $t['optional'] ? 'skip' : 'none';
                    } else {
                        $tAny = true;
                        $st = $a['dirut'] ? 'ok' : ($a['komut'] ? 'komut' : 'draft');
                    }
                    $tKomut += $st === 'komut' ? 1 : 0;
                    $tDone += in_array($st, ['ok', 'skip'], true) ? 1 : 0;
                    $row['detail'][] = [count($row['detail']) + 1 . '. ' . $t['name'], $st];
                }
                foreach ($sections as $s) {
                    if (($s['via'] ?? '') === 'transparansi') {
                        $st = $tDone === count($transSections) ? 'ok' : (!$tAny ? 'none' : ($tKomut ? 'komut' : 'draft'));
                        // Hitungan hanya ditampilkan bila sudah ada isian (bagian opsional kosong dihitung selesai)
                        $row['cells'][] = ['st' => $st, 'note' => $tAny ? $tDone . '/' . count($transSections) : ''];
                    } elseif (($s['via'] ?? '') === 'dokumenpendukung') {
                        $d = $dokumen[$pid] ?? null;
                        $st = $d === null ? 'none' : ($d['uploaded'] === $d['slots'] ? 'ok' : 'draft');
                        $row['cells'][] = ['st' => $st, 'note' => $d ? $d['uploaded'] . '/' . $d['slots'] : ''];
                    } else {
                        $a = $annual[$s['link']][$pid] ?? null;
                        $row['cells'][] = ['st' => $a === null ? 'none' : ($a['dirut'] ? 'ok' : 'draft'), 'note' => ''];
                    }
                }
                $row['done'] = count(array_filter($row['cells'], static fn($c) => $c['st'] === 'ok'));
                $sum['withPeriode']++;
                $sum['started'] += count(array_filter($row['cells'], static fn($c) => $c['st'] !== 'none')) > 0 ? 1 : 0;
            }
            $row['percent'] = $row['total'] ? (int) round($row['done'] / $row['total'] * 100) : 0;
            $row['status'] = !$p ? 'noperiode' : ($row['done'] === $row['total'] ? 'ready'
                : (count(array_filter($row['cells'], static fn($c) => $c['st'] !== 'none')) ? 'progress' : 'notstarted'));
            $sum['ready'] += $row['status'] === 'ready' ? 1 : 0;
            $sum['progress'] += $row['percent'];
            $out[] = $row;
        }
        $sum['avg'] = $sum['total'] ? (int) round($sum['progress'] / $sum['total']) : 0;

        return [
            'sections' => array_map(static fn($s) => ['name' => $s['name'], 'short' => self::SHORT_TAHUNAN[$s['link']] ?? $s['link']], $sections),
            'bprs' => $out,
            'summary' => $sum,
            'detailHint' => 'Klik baris untuk melihat ' . count($transSections) . ' bagian Transparansi',
            'readyLabel' => 'Siap export',
            'generated' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Rekap Laporan Semesteran (Profil Risiko, Tata Kelola, Dir. Kepatuhan, Audit Intern, TKS + kelengkapan SA Tata Kelola)
     * seluruh BPR untuk satu semester. Siap = syarat export ZIP terpenuhi.
     */
    public function semesteran(int $tahun, int $semester): array
    {
        $sections = [];
        foreach (self::SEM_REPORTS as $k => $short) {
            $sections[] = ['name' => $short, 'short' => $short];
        }
        $sections[] = ['name' => 'Kelengkapan Self Assessment Tata Kelola (kesimpulan, lembar persetujuan, cover)', 'short' => 'Kelengkapan GCG'];

        $rows = $this->buildRows('periode_semesteran', ['tahun' => $tahun, 'semester' => $semester], count($sections),
            static function (array $b, array $p) use (&$sections): array {
                $st = \App\Controllers\Showsemesteran::status($b['kodebpr'], (int) $p['id'], $p);
                $cells = [];
                $detail = [];
                foreach (self::SEM_REPORTS as $k => $short) {
                    $r = $st['reports'][$k];
                    $sections[array_search($k, array_keys(self::SEM_REPORTS), true)]['name'] = $r['name'];
                    $cells[] = ['st' => $r['approved'] ? 'ok' : ($r['filled'] ? 'draft' : 'none'), 'note' => $r['filled'] ? $r['done'] . '/' . $r['total'] : ''];
                    foreach ($r['parts'] as [$label, $s]) {
                        $detail[] = [$short . ' · ' . $label, $s];
                    }
                }
                $okChecks = count(array_filter($st['checks'], static fn($c) => $c[1]));
                $cells[] = ['st' => $okChecks === count($st['checks']) ? 'ok' : ($okChecks ? 'draft' : 'none'), 'note' => $okChecks . '/' . count($st['checks'])];
                foreach ($st['checks'] as [$label, $ok]) {
                    $detail[] = ['Kelengkapan · ' . $label, $ok ? 'ok' : 'none'];
                }
                return [$cells, $detail, (bool) $st['canGenerate']];
            });
        return $rows + [
            'sections' => $sections,
            'detailHint' => 'Klik baris untuk melihat rincian per bagian (risiko, faktor, dan kelengkapan)',
            'readyLabel' => 'Siap export',
            'generated' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Rekap Laporan SAF semesteran (jenis SAFTS): I. Penerapan SAF, II. Laporan Deskripsi Fraud.
     * Siap = seluruh bagian disetujui (syarat export ZIP).
     */
    public function saf(int $tahun, int $semester): array
    {
        $sections = [
            ['name' => 'Penerapan SAF (kejadian & pelaku fraud)', 'short' => 'Penerapan SAF'],
            ['name' => 'Laporan Deskripsi Fraud / Modus Operandi', 'short' => 'Deskripsi Fraud'],
        ];
        $rows = $this->buildRows('periode_saf', ['tahun' => $tahun, 'semester' => $semester, 'jenispelaporan' => 'SAFTS'], count($sections),
            static function (array $b, array $p): array {
                $st = \App\Controllers\Showsaf::statusFor($b['kodebpr'], $p);
                $byKey = array_column($st['sections'], null, 'key');
                $cells = [];
                $detail = [];
                foreach (['Penerapansafst' => 'Penerapan SAF', 'Laporanpdfsaf' => 'Deskripsi Fraud'] as $k => $short) {
                    $s = $byKey[$k] ?? null;
                    if (!$s) {
                        $cells[] = ['st' => 'skip', 'note' => ''];
                        continue;
                    }
                    $okLv = count(array_filter($s['levels'], static fn($l) => $l['ok']));
                    $cells[] = ['st' => $s['done'] ? 'ok' : ($s['hasData'] ? 'draft' : 'none'), 'note' => $s['hasData'] && $s['levels'] ? $okLv . '/' . count($s['levels']) : ''];
                    $detail[] = [$short . ' · ' . ($s['hasData'] ? 'Sudah diisi' : 'Belum diisi'), $s['hasData'] ? 'ok' : 'none'];
                    foreach ($s['levels'] as $l) {
                        $detail[] = [$short . ' · Persetujuan ' . $l['label'], $l['ok'] ? 'ok' : ($s['hasData'] ? 'draft' : 'none')];
                    }
                }
                return [$cells, $detail, (bool) $st['canExport']];
            });
        return $rows + [
            'sections' => $sections,
            'detailHint' => 'Klik baris untuk melihat status persetujuan per bagian · Laporan insidental (3HK) tidak termasuk',
            'readyLabel' => 'Siap export',
            'generated' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Rekap Laporan TI seluruh BPR untuk satu tahun: Penilaian Maturitas Keamanan Siber
     * (kolom per domain: ok = disetujui Direktur Utama, draft = sedang diisi / menunggu persetujuan). Siap = seluruh domain disetujui.
     */
    public function ti(int $tahun): array
    {
        $ms = \App\Libraries\MaturitasSiber::class;
        $data = $ms::data();
        $ok = $data['error'] === '' && $ms::tablesReady();
        $sections = [];
        foreach ($data['domains'] as $d) {
            $sections[] = ['name' => 'Domain ' . $d['no'] . ' · ' . $d['name'], 'short' => $d['name']];
        }
        $rows = $this->buildRows('periode_ti', ['tahun' => $tahun], count($sections), static function (array $b, array $p) use ($ms, $ok, $sections): array {
            if (!$ok) {
                return [array_fill(0, count($sections), ['st' => 'none', 'note' => '']), [['Penilaian maturitas belum tersedia', 'none']], false];
            }
            $st = $ms::status($b['kodebpr'], (int) $p['id']);
            $cells = $detail = [];
            foreach ($st['domains'] as $d) {
                $cst = $d['approved'] ? 'ok' : ($d['rated'] ? 'draft' : 'none');
                $cells[] = ['st' => $cst, 'note' => $d['approved'] ? '' : ($d['complete'] ? 'Dirut' : $d['rated'] . '/' . $d['total'])];
                $detail[] = ['Domain ' . $d['no'] . ' ' . $d['name'] . ' · ' . $d['rated'] . '/' . $d['total'] . ' dinilai'
                    . ($d['peringkat'] ? ' · peringkat ' . $d['peringkat'] : '')
                    . ($d['approved'] ? ' · disetujui Direktur Utama' : ($d['complete'] ? ' · menunggu persetujuan Direktur Utama' : '')), $cst];
            }
            $detail[] = ['Nilai komposit ' . ($st['komposit'] === null ? '– (belum lengkap)' : number_format($st['komposit'], 2, ',', '.') . ' · peringkat ' . $st['peringkat']), $st['complete'] ? 'ok' : 'none'];
            return [$cells, $detail, $st['dirut']];
        });
        return $rows + [
            'sections' => $sections,
            'detailHint' => 'Penilaian Maturitas Keamanan Siber · kolom domain hijau = disetujui Direktur Utama · klik baris untuk rincian',
            'readyLabel' => 'Disetujui',
            'generated' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Baris per BPR untuk jenis berbasis periode semester. $fn(bpr, periode) => [cells, detail, siap].
     * Periode terbaru (id terbesar; koreksi menggantikan rutin) per BPR.
     */
    private function buildRows(string $table, array $where, int $nCells, callable $fn): array
    {
        $bprs = $this->db->table('infobpr')->select('kodebpr, namabpr, sandibpr')->orderBy('kodebpr')->get()->getResultArray();
        $periodes = [];
        foreach (!$this->db->tableExists($table) ? [] : $this->db->table($table)->where($where)->orderBy('id', 'ASC')->get()->getResultArray() as $p) {
            $periodes[$p['kodebpr']] = $p;
        }
        $out = [];
        $sum = ['total' => count($bprs), 'withPeriode' => 0, 'ready' => 0, 'progress' => 0, 'started' => 0];
        foreach ($bprs as $b) {
            $p = $periodes[$b['kodebpr']] ?? null;
            $row = [
                'kodebpr' => $b['kodebpr'],
                'nama' => trim((string) $b['namabpr']) !== '' ? $b['namabpr'] : '(nama belum diisi)',
                'sandi' => (string) $b['sandibpr'],
                'periode' => $p ? ['id' => (int) $p['id'], 'label' => ($p['kategori'] ?? '') === 'K' || ((string) ($p['jeniskoreksi'] ?? '0') !== '0' && (string) ($p['jeniskoreksi'] ?? '') !== '') ? 'Koreksi' : 'Rutin'] : null,
                'cells' => [], 'detail' => [], 'done' => 0, 'total' => $nCells,
            ];
            $ready = false;
            if ($p) {
                try {
                    [$row['cells'], $row['detail'], $ready] = $fn($b, $p);
                } catch (\Throwable $e) {
                    log_message('error', "Monitoring {$table} {$b['kodebpr']}: " . $e->getMessage());
                    $row['cells'] = array_fill(0, $nCells, ['st' => 'none', 'note' => '!']);
                }
                $row['done'] = count(array_filter($row['cells'], static fn($c) => in_array($c['st'], ['ok', 'skip'], true)));
                $sum['withPeriode']++;
                $sum['started'] += array_filter($row['cells'], static fn($c) => !in_array($c['st'], ['none', 'skip'], true)) ? 1 : 0;
            }
            $row['percent'] = $row['total'] ? (int) round($row['done'] / $row['total'] * 100) : 0;
            $row['status'] = !$p ? 'noperiode' : ($ready ? 'ready'
                : (array_filter($row['cells'], static fn($c) => !in_array($c['st'], ['none', 'skip'], true)) ? 'progress' : 'notstarted'));
            $sum['ready'] += $row['status'] === 'ready' ? 1 : 0;
            $sum['progress'] += $row['percent'];
            $out[] = $row;
        }
        $sum['avg'] = $sum['total'] ? (int) round($sum['progress'] / $sum['total']) : 0;
        return ['bprs' => $out, 'summary' => $sum];
    }

    /**
     * Ringkasan approval per periode untuk satu tabel: [periode_id => ['komut' => bool, 'dirut' => bool]].
     * Disetujui = SEMUA baris periode disetujui (MIN), sesuai approval massal di halaman daftar.
     */
    private function aggregate(string $table, array $pids): array
    {
        if (!$pids || !$this->db->tableExists($table)) {
            return [];
        }
        $hasKomut = $this->db->fieldExists('accdekom', $table);
        $rows = $this->db->table($table)
            ->select('periode_id, MIN(is_approved) AS d' . ($hasKomut ? ', MIN(accdekom) AS k' : ''))
            ->whereIn('periode_id', $pids)
            ->groupBy('periode_id')
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['periode_id']] = ['dirut' => (int) $r['d'] === 1, 'komut' => $hasKomut && (int) ($r['k'] ?? 0) === 1];
        }
        return $out;
    }

    /** Dokumen Pendukung: jumlah slot PDF terunggah per periode. */
    private function dokumenStatus(array $pids): array
    {
        if (!$pids || !$this->db->tableExists('dokumenpendukung')) {
            return [];
        }
        $cols = array_column(M_dokumenpendukung::SLOTS, 0);
        $out = [];
        foreach ($this->db->table('dokumenpendukung')->select('periode_id, ' . implode(', ', $cols))
            ->whereIn('periode_id', $pids)->get()->getResultArray() as $r) {
            $out[(int) $r['periode_id']] = [
                'uploaded' => count(array_filter($cols, static fn($c) => !empty($r[$c]))),
                'slots' => count($cols),
            ];
        }
        return $out;
    }
}
