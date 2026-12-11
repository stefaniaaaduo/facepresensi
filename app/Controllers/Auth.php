<?php

namespace App\Controllers;

/**
 * F01 - Login/logout dengan session dan peran. Password diverifikasi dengan password_verify().
 */
class Auth extends BaseController
{
    public function index()
    {
        return redirect()->to(site_url(session('logged_in') ? 'dashboard' : 'login'));
    }

    public function login()
    {
        if (session('logged_in')) {
            return redirect()->to(site_url('dashboard'));
        }

        return view('auth/login');
    }

    public function attempt()
    {
        // Batasi 10 percobaan login per menit per alamat IP
        $throttler = service('throttler');
        if (! $throttler->check(md5('login' . $this->request->getIPAddress()), 10, MINUTE)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan login. Coba lagi dalam 1 menit.');
        }

        $rules = [
            'username' => 'required|max_length[50]',
            'password' => 'required|max_length[100]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();

        if (! $user || ! password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
        }
        if ((int) $user['aktif'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin akademik.');
        }

        // Lengkapi data profil sesuai peran
        $nama     = 'Admin Akademik';
        $refId    = null;
        $kelasId  = null;
        $prodiId  = null;

        if ($user['role'] === 'mahasiswa') {
            $m = $this->db->table('mahasiswa m')
                ->select('m.id, m.nama, m.kelas_id, k.prodi_id')
                ->join('kelas k', 'k.id = m.kelas_id')
                ->where('m.user_id', $user['id'])->get()->getRowArray();
            if (! $m) {
                return redirect()->back()->with('error', 'Data mahasiswa untuk akun ini belum ada.');
            }
            [$nama, $refId, $kelasId, $prodiId] = [$m['nama'], (int) $m['id'], (int) $m['kelas_id'], (int) $m['prodi_id']];
        } elseif (in_array($user['role'], ['dosen', 'kaprodi'], true)) {
            $d = $this->db->table('dosen')->where('user_id', $user['id'])->get()->getRowArray();
            if ($d) {
                [$nama, $refId] = [$d['nama'], (int) $d['id']];
            }
            if ($user['role'] === 'kaprodi') {
                $p       = $this->db->table('prodi')->where('kaprodi_user_id', $user['id'])->get()->getRowArray();
                $prodiId = $p ? (int) $p['id'] : null;
            }
        }

        // Cegah session fixation
        session()->regenerate(true);
        session()->set([
            'logged_in' => true,
            'user_id'   => (int) $user['id'],
            'username'  => $user['username'],
            'role'      => $user['role'],
            'nama'      => $nama,
            'ref_id'    => $refId,
            'kelas_id'  => $kelasId,
            'prodi_id'  => $prodiId,
        ]);

        return redirect()->to(site_url('dashboard'))->with('sukses', 'Selamat datang, ' . $nama . '!');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
