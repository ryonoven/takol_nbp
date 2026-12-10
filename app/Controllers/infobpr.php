<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\M_infobpr;
use App\Models\M_infobprkantor;

class infobpr extends Controller
{
    protected $model;
    protected $auth;
    protected $session;
    public function __construct()
    {
        $this->model = new M_infobpr();
        $this->session = service('session');
        $this->auth = service('authentication');
    }

    public function index()
    {
        if (!$this->auth->check()) {
            $redirectURL = session('redirect_url') ?? '/login';
            unset($_SESSION['redirect_url']);
            return redirect()->to($redirectURL);
        }

        $userId = $this->auth->id();
        $userModel = new \App\Models\M_user();
        $user = $userModel->find($userId);
        $kodebpr = $user['kodebpr'] ?? null;

        if (!$kodebpr) {
            return redirect()->back()->with('error', 'User tidak memiliki kode BPR yang valid');
        }

        $data = [
            'judul' => 'Informasi BPR',
            'infobpr' => $this->model->getBprByKode($kodebpr),
            'kantor' => (new M_infobprkantor())->byBpr($kodebpr),
            'profil' => M_infobpr::completeness($this->model->getBprByKode($kodebpr), $kodebpr),
            'useDropify' => true,
        ];

        echo view('templates/v_header', $data);
        echo view('templates/v_sidebar');
        echo view('templates/v_topbar');
        echo view('infobpr/index', $data);
        echo view('templates/v_footer');
    }

    public function simpaninfo()
    {
        if (!$this->auth->check()) {
            $redirectURL = session('redirect_url') ?? '/login';
            unset($_SESSION['redirect_url']);
            return redirect()->to($redirectURL);
        }

        $id = $this->request->getPost('id');
        $file = $this->request->getFile('logo');

        // Validasi logo hanya jika ada upload
        $logoRules = '';
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $logoRules = 'max_size[logo,2048]|mime_in[logo,image/png,image/jpg,image/jpeg]';
        }

        // Aturan validasi lainnya
        $validationRules = [
            'kodebpr' => [
                'label' => 'Kode BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'namabpr' => [
                'label' => 'Nama BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'alamat' => [
                'label' => 'Alamat BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'nomor' => [
                'label' => 'Nomor Telepon BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'sandibpr' => [
                'label' => 'Sandi BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'jenis' => [
                'label' => 'Jenis Lembaga',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'kategori' => [
                'label' => 'Kategori BPR',
                'rules' => 'required',
                'errors' => ['required' => '{field} tidak boleh kosong.']
            ],
            'email' => [
                'label' => 'Email BPR',
                'rules' => 'permit_empty|valid_email',
                'errors' => ['valid_email' => '{field} tidak valid.']
            ],
            'webbpr' => [
                'label' => 'Website BPR',
                'rules' => 'permit_empty|valid_url',
                'errors' => ['valid_url' => '{field} tidak valid.']
            ],
        ];

        if ($logoRules !== '') {
            $validationRules['logo'] = $logoRules;
        }

        // Jaringan Kantor (Kantor Cabang & Kantor Kas) — milik BPR user login
        $userKodebpr = (string) ((new \App\Models\M_user())->find($this->auth->id())['kodebpr'] ?? '');
        [$kantorRows, $kantorFlags, $kantorErr] = $this->parseKantor();
        if ($kantorErr) {
            session()->setFlashdata('err', implode("\n", $kantorErr));
            return redirect()->to(base_url('infobpr'))->withInput();
        }

        if ($this->validate($validationRules)) {
            $data = [
                'kodebpr' => $this->request->getPost('kodebpr'),
                'namabpr' => $this->request->getPost('namabpr'),
                'alamat' => $this->request->getPost('alamat'),
                'nomor' => $this->request->getPost('nomor'),
                'sandibpr' => $this->request->getPost('sandibpr'),
                'jenis' => $this->request->getPost('jenis'),
                'kodejenis' => $this->request->getPost('kodejenis'),
                'kategori' => $this->request->getPost('kategori'),
                'email' => $this->request->getPost('email'),
                'webbpr' => $this->request->getPost('webbpr'),
            ] + $kantorFlags;

            if ($file && $file->isValid() && !$file->hasMoved()) {
                $namaBaru = $file->getRandomName();
                $file->move('./asset/img', $namaBaru);
                $data['logo'] = $namaBaru;

                if (!empty($id)) {
                    $oldData = $this->model->find($id);
                    if ($oldData && !empty($oldData['logo']) && file_exists('./asset/img/' . $oldData['logo'])) {
                        unlink('./asset/img/' . $oldData['logo']);
                    }
                }
            }

            if (empty($id)) {
                $success = $this->model->tambahinfo($data);
                $message = 'Data Informasi BPR berhasil ditambahkan.';
            } else {
                $success = $this->model->ubah($data, $id);
                $message = 'Data Informasi BPR berhasil diubah.';
            }

            if ($success && $userKodebpr !== '') {
                $success = (new M_infobprkantor())->replaceFor($userKodebpr, $kantorRows);
                cache()->delete('home_' . preg_replace('/[^A-Za-z0-9_]/', '', $userKodebpr));
            }

            if ($success) {
                session()->setFlashdata('message', $message);
                return redirect()->to(base_url('infobpr'));
            } else {
                session()->setFlashdata('err', 'Terjadi kesalahan saat menyimpan data.');
                return redirect()->to(base_url('infobpr'))->withInput();
            }
        } else {
            session()->setFlashdata('err', $this->validator->listErrors());
            return redirect()->to(base_url('infobpr'))->withInput();
        }
    }

    private function parseKantor(): array
    {
        $in = $this->request->getPost('kantor');
        $in = is_array($in) ? $in : [];
        $rows = [];
        $flags = [];
        $err = [];
        foreach (M_infobprkantor::JENIS as $j => [$label, $flag]) {
            $tanpa = (string) $this->request->getPost($flag) === '1';
            $flags[$flag] = $tanpa ? 1 : 0;
            $rows[$j] = [];
            if ($tanpa) {
                continue;
            }
            $list = is_array($in[$j] ?? null) ? array_values($in[$j]) : [];
            foreach ($list as $i => $r) {
                $r = is_array($r) ? $r : [];
                $v = [];
                foreach (M_infobprkantor::MAX as $f => $max) {
                    $v[$f] = trim(preg_replace('/\s+/u', ' ', (string) ($r[$f] ?? '')));
                    if (mb_strlen($v[$f]) > $max) {
                        $err[] = "$label baris " . ($i + 1) . ': ' . ['nama' => 'Nama', 'alamat' => 'Alamat', 'telepon' => 'Nomor telepon'][$f] . " maksimal $max karakter.";
                    }
                }
                if (implode('', $v) === '') {
                    continue;
                }
                if ($v['alamat'] === '') {
                    $err[] = "$label baris " . ($i + 1) . ': alamat wajib diisi.';
                }
                if ($v['telepon'] === '') {
                    $err[] = "$label baris " . ($i + 1) . ': nomor telepon wajib diisi.';
                } elseif (!preg_match('/^[0-9+()\-\s.\/]{5,50}$/', $v['telepon'])) {
                    $err[] = "$label baris " . ($i + 1) . ': nomor telepon tidak valid.';
                }
                $rows[$j][] = $v;
            }
            if (count($rows[$j]) > M_infobprkantor::MAX_ROWS) {
                $err[] = "$label maksimal " . M_infobprkantor::MAX_ROWS . ' kantor.';
            }
        }
        return [$rows, $flags, $err];
    }
}