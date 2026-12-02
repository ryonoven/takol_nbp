<?php

namespace App\Controllers;

use App\Libraries\TahunanSingleController;
use App\Models\M_strukturorganisasi as M;

/**
 * Struktur Organisasi (laporan tahunan, A.05.01).
 *
 *  - index       : gambar struktur organisasi + penjelasan
 *  - upload      : unggah / ganti gambar (POST multipart, JSON)
 *  - hapusgambar : hapus gambar
 *  - save        : simpan penjelasan (HTML dibersihkan: hanya tag format dasar)
 *  - gambar      : tampilkan gambar — hanya milik BPR user (di-cache browser, URL berversi)
 *  - approve     : persetujuan Direktur Utama (TahunanSingleController)
 * Setiap perubahan me-reset persetujuan.
 */
class Strukturorganisasi extends TahunanSingleController
{
    protected const MODEL = M::class;

    /** Tag yang diizinkan pada penjelasan (tanpa atribut). */
    private const ALLOWED_TAGS = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 'ol', 'ul', 'li', 'div', 'blockquote'];

    private function gambarUrl(?array $row): string
    {
        $g = (string) ($row['gambar'] ?? '');
        return $g === '' ? '' : site_url('strukturorganisasi/gambar') . '?v=' . substr(md5($g), 0, 8);
    }

    /**
     * Bersihkan HTML editor: hanya ALLOWED_TAGS tanpa atribut; tag lain dibuka (isinya dipertahankan).
     * Mengembalikan [html, panjang teks].
     */
    private static function cleanHtml(string $html): array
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
                    } elseif (!in_array($tag, self::ALLOWED_TAGS, true)) {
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

    // ------------------------------------------------------------------ halaman

    public function index()
    {
        if ($r = $this->checkAuth()) {
            return $r;
        }
        $d = $this->baseData();
        return $this->render('Laporantahunan/strukturorganisasi', $d + [
            'judul' => 'Struktur Organisasi',
            'gambarUrl' => $this->gambarUrl($d['row']),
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
        $raw = (string) $this->request->getPost('penjelasan');
        if (strlen($raw) > M::MAX_HTML * 2) {
            return $this->json(422, ['ok' => false, 'message' => 'Penjelasan terlalu panjang.', 'errors' => ['penjelasan' => 'Penjelasan terlalu panjang.']]);
        }
        [$html, $len] = self::cleanHtml($raw);
        if ($len > M::MAX_TEKS || strlen($html) > M::MAX_HTML) {
            return $this->json(422, ['ok' => false, 'message' => 'Periksa kembali isian.', 'errors' => ['penjelasan' => 'Maksimal ' . number_format(M::MAX_TEKS, 0, ',', '.') . ' karakter.']]);
        }
        return $this->persist($p, ['penjelasan' => $html === '' ? null : $html]);
    }

    public function upload()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $f = $this->request->getFile('gambar');
        if (!$f || $f->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->json(422, ['ok' => false, 'message' => 'Pilih gambar terlebih dahulu.']);
        }
        $mime = $f->isValid() ? (string) $f->getMimeType() : '';
        if (!$f->isValid()) {
            return $this->json(422, ['ok' => false, 'message' => 'Gambar gagal diunggah.']);
        }
        if (!isset(M::GAMBAR_TYPES[$mime])) {
            return $this->json(422, ['ok' => false, 'message' => 'Gambar harus berupa JPG, PNG, atau WebP.']);
        }
        if ($f->getSize() > M::MAX_GAMBAR_KB * 1024) {
            return $this->json(422, ['ok' => false, 'message' => 'Ukuran gambar maksimal ' . (M::MAX_GAMBAR_KB / 1024) . ' MB.']);
        }
        $dir = M::dir($p['kodebpr']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(12)) . '.' . M::GAMBAR_TYPES[$mime];
        $f->move($dir, $name);

        $old = $this->model->findFor((int) $p['id'], $p['kodebpr'])['gambar'] ?? null;
        $res = $this->persist($p, ['gambar' => $name], 'Gambar diunggah.');
        if ($res->getStatusCode() === 200) {
            if ($old && $old !== $name && is_file($dir . basename($old))) {
                @unlink($dir . basename($old));
            }
        } else {
            @unlink($dir . $name);
        }
        return $res;
    }

    public function hapusgambar()
    {
        [$p, $err] = $this->guardPost(true);
        if ($err) {
            return $err;
        }
        $row = $this->model->findFor((int) $p['id'], $p['kodebpr']);
        if (!$row || empty($row['gambar'])) {
            return $this->json(200, ['ok' => true, 'message' => 'Gambar sudah kosong.']);
        }
        $res = $this->persist($p, ['gambar' => null], 'Gambar dihapus.');
        if ($res->getStatusCode() === 200 && is_file($f = M::dir($p['kodebpr']) . basename($row['gambar']))) {
            @unlink($f);
        }
        return $res;
    }

    /** Gambar struktur organisasi periode aktif — hanya milik BPR user. */
    public function gambar()
    {
        if (!$this->auth->check() || !$this->userKodebpr) {
            return $this->response->setStatusCode(403);
        }
        $p = $this->periode();
        $row = $p ? $this->model->findFor((int) $p['id'], $p['kodebpr']) : null;
        $path = !empty($row['gambar']) ? M::dir($p['kodebpr']) . basename($row['gambar']) : '';
        if ($path === '' || !is_file($path)) {
            return $this->response->setStatusCode(404);
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return $this->response
            ->setContentType(array_search($ext, M::GAMBAR_TYPES, true) ?: 'application/octet-stream')
            ->setHeader('Cache-Control', 'private, max-age=604800')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }
}
