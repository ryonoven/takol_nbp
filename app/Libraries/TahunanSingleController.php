<?php

namespace App\Libraries;

use App\Models\M_infobpr;
use App\Models\M_periodetahunan;
use App\Models\M_tahunansingle;
use App\Models\M_user;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Basis halaman laporan tahunan berbentuk satu formulir per BPR + periode (Kualitas Aset, Ikhtisar Keuangan, ...).
 * Menyediakan: autentikasi, periode aktif (data selalu milik BPR user login), helper JSON, guard POST,
 * persetujuan Direktur Utama (approve) dan render halaman.
 * Isi/ubah: PE & Admin. Setujui: Direktur Utama & Admin.
 */
abstract class TahunanSingleController extends Controller
{
    /** Kelas model (turunan M_tahunansingle). */
    protected const MODEL = '';

    protected M_tahunansingle $model;
    protected $auth;
    protected int $userId = 0;
    protected ?string $userKodebpr = null;
    protected bool $isPE = false;
    protected bool $isAdmin = false;
    protected bool $isDireksi = false;

    public function __construct()
    {
        $cls = static::MODEL;
        $this->model = new $cls();
        $this->auth = service('authentication');
        if ($this->auth->check()) {
            $this->userId = (int) $this->auth->id();
            $this->userKodebpr = (new M_user())->find($this->userId)['kodebpr'] ?? null;
            $authz = service('authorization');
            $this->isPE = $authz->inGroup('pe', $this->userId);
            $this->isAdmin = $authz->inGroup('admin', $this->userId);
            $this->isDireksi = $authz->inGroup('direksi', $this->userId);
        }
    }

    protected function checkAuth(): ?RedirectResponse
    {
        if (!$this->auth->check()) {
            session()->set('redirect_url', current_url());
            return redirect()->to('/login');
        }
        if (!session('active_periode')) {
            return redirect()->to('/periodetahunan')->with('error', 'Silakan pilih periode tahunan aktif terlebih dahulu.');
        }
        if (!$this->userKodebpr) {
            return redirect()->to('/infobpr')->with('error', 'User tidak memiliki kode BPR yang valid.');
        }
        return null;
    }

    /** Periode aktif; data selalu milik BPR user login (kolom kodebpr periode ditimpa). */
    protected function periode(): ?array
    {
        $id = (int) session('active_periode');
        $p = $id > 0 && $this->userKodebpr ? (new M_periodetahunan())->find($id) : null;
        return $p ? array_merge($p, ['kodebpr' => (string) $this->userKodebpr]) : null;
    }

    protected function canEdit(): bool
    {
        return $this->isPE || $this->isAdmin;
    }

    protected function canApprove(): bool
    {
        return $this->isDireksi || $this->isAdmin;
    }

    protected function json(int $status, array $payload)
    {
        $payload['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /** [periode, null] atau [null, respons error]. */
    protected function guardPost(bool $needEdit): array
    {
        if (strtolower((string) $this->request->getMethod()) !== 'post') {
            return [null, $this->json(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.'])];
        }
        if (!$this->auth->check()) {
            return [null, $this->json(401, ['ok' => false, 'message' => 'Sesi berakhir. Silakan login kembali.'])];
        }
        if ($needEdit && !$this->canEdit()) {
            return [null, $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk mengisi halaman ini.'])];
        }
        $p = $this->periode();
        return $p ? [$p, null] : [null, $this->json(422, ['ok' => false, 'message' => 'Periode tahunan aktif tidak ditemukan.'])];
    }

    /** Data umum halaman: periode, baris, status persetujuan, hak akses, nama BPR. */
    protected function baseData(): array
    {
        $p = $this->periode();
        $row = $p ? $this->model->findFor((int) $p['id'], $p['kodebpr']) : null;
        $approved = (int) ($row['is_approved'] ?? 0) === 1;
        return [
            'periode' => $p,
            'row' => $row,
            'filled' => $row !== null,
            'approval' => ['approved' => $approved, 'at' => $approved ? $row['approved_at'] : null],
            'canEdit' => $p && $this->canEdit(),
            'canApprove' => $row && $this->canApprove(),
            'namabpr' => $p ? ((new M_infobpr())->getBprByKode($p['kodebpr'])['namabpr'] ?? '') : '',
        ];
    }

    protected function render(string $view, array $data)
    {
        return view('templates/v_header', $data)
            . view('templates/v_sidebar')
            . view('templates/v_topbar')
            . view($view, $data)
            . view('templates/v_footer');
    }

    /**
     * Simpan $data ke baris periode (buat bila belum ada). Persetujuan di-reset bila ada perubahan.
     * Mengembalikan respons JSON standar.
     */
    protected function persist(array $p, array $data, string $okMsg = 'Data tersimpan.')
    {
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        $str = static fn(array $a) => array_map(static fn($v) => $v === null ? '' : (string) $v, $a);
        if ($row && $str(array_intersect_key($row, $data)) == $str($data)) {
            return $this->json(200, ['ok' => true, 'message' => 'Tidak ada perubahan.']);
        }
        $data['user_id'] = $this->userId;
        $wasApproved = (int) ($row['is_approved'] ?? 0) === 1;
        $ok = $row
            ? $this->model->update($row['id'], $data + ['is_approved' => 0, 'approved_by' => null, 'approved_at' => null])
            : $this->model->insert($data + ['kodebpr' => $p['kodebpr'], 'periode_id' => (int) $p['id'], 'is_approved' => 0]);
        return $ok
            ? $this->json(200, ['ok' => true, 'reload' => $wasApproved || !$row, 'message' => $okMsg . ($wasApproved ? ' Status persetujuan direset.' : '')])
            : $this->json(500, ['ok' => false, 'message' => 'Data gagal disimpan.']);
    }

    public function approve()
    {
        [$p, $err] = $this->guardPost(false);
        if ($err) {
            return $err;
        }
        if (!$this->canApprove()) {
            return $this->json(403, ['ok' => false, 'message' => 'Anda tidak memiliki akses untuk persetujuan ini.']);
        }
        $act = (string) $this->request->getPost('act');
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        if (!$row || !in_array($act, ['approve', 'cancel'], true)) {
            return $this->json(422, ['ok' => false, 'message' => $row ? 'Permintaan tidak valid.' : 'Data belum diisi.']);
        }
        $approved = (int) $row['is_approved'] === 1;
        if ($act === 'approve' && $approved) {
            return $this->json(409, ['ok' => false, 'message' => 'Sudah disetujui sebelumnya.']);
        }
        if ($act === 'cancel' && (!$approved || (!$this->isAdmin && (int) $row['approved_by'] !== $this->userId))) {
            return $this->json(403, ['ok' => false, 'message' => $approved ? 'Hanya yang menyetujui yang dapat membatalkan.' : 'Belum disetujui.']);
        }
        return $this->model->setApproval((int) $row['id'], $act === 'approve', $this->userId)
            ? $this->json(200, ['ok' => true, 'message' => $act === 'approve' ? 'Berhasil disetujui.' : 'Persetujuan dibatalkan.'])
            : $this->json(500, ['ok' => false, 'message' => 'Gagal memproses persetujuan.']);
    }

    /** Tag yang diizinkan pada isian editor (Struktur Organisasi, Kata Pengantar) (tanpa atribut). */
    protected const ALLOWED_TAGS = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 'ol', 'ul', 'li', 'div', 'blockquote'];

    /**
     * Bersihkan HTML editor: hanya ALLOWED_TAGS tanpa atribut; tag lain dibuka (isinya dipertahankan).
     * Mengembalikan [html, panjang teks].
     */
    protected static function cleanHtml(string $html): array
    {
        $html = trim($html);
        if ($html === '' || trim(strip_tags($html)) === '') {
            return ['', 0];
        }
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('root');
        if (!$root) {
            return [esc(strip_tags($html)), mb_strlen(strip_tags($html))];
        }
        $walk = static function (\DOMNode $node) use (&$walk): void {
            for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
                $c = $node->childNodes->item($i);
                if ($c instanceof \DOMElement) {
                    $walk($c);
                    $tag = strtolower($c->nodeName);
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'img', 'svg', 'video', 'audio', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                        $node->removeChild($c);
                    } elseif (!in_array($tag, static::ALLOWED_TAGS, true)) {
                        while ($c->firstChild) {
                            $node->insertBefore($c->firstChild, $c);
                        }
                        $node->removeChild($c);
                    } else {
                        while ($c->attributes->length) {
                            $c->removeAttribute($c->attributes->item(0)->nodeName);
                        }
                    }
                } elseif ($c->nodeType === XML_COMMENT_NODE || $c->nodeType === XML_PI_NODE) {
                    $node->removeChild($c);
                }
            }
        };
        $walk($root);
        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }
        $text = trim(html_entity_decode(strip_tags($out), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return [$text === '' ? '' : trim($out), mb_strlen($text)];
    }

    /** Rupiah penuh: "1.234.567" / "-1.000" -> "1234567" / "-1000"; '' = kosong; null = tidak valid. */
    protected static function rupiah($v, bool $allowNegative = false): ?string
    {
        if (is_float($v) || is_int($v)) {
            $v = number_format(round((float) $v), 0, '', '');
        }
        $v = trim((string) $v);
        if ($v === '' || $v === '-') {
            return '';
        }
        $neg = (bool) preg_match('/^\(.*\)$|^-/', $v);
        if ($neg && !$allowNegative) {
            return null;
        }
        $d = preg_replace('/^-|[.\s()]/', '', $v);
        if (!preg_match('/^\d{1,18}$/', $d)) {
            return null;
        }
        $d = ltrim($d, '0') ?: '0';
        return $neg && $d !== '0' ? '-' . $d : $d;
    }
}
