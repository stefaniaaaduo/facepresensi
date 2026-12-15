<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * F02 - Master data: prodi, kelas, mata kuliah, dosen, mahasiswa, jadwal.
 * Satu controller generik; tiap entitas didefinisikan di entitas().
 * Dosen & mahasiswa otomatis dibuatkan akun login (username = NIDN/NIM, password awal = NIDN/NIM).
 */
class Master extends BaseController
{
    /** Definisi kolom: nama => [label, tipe, aturan validasi]. Tipe: text|number|time|select:<sumber>|enum:<a,b>. */
    private function entitas(): array
    {
        return [
            'prodi' => [
                'judul' => 'Program Studi', 'tabel' => 'prodi',
                'kolom' => [
                    'kode' => ['Kode', 'text', 'required|alpha_numeric|max_length[10]|is_unique[prodi.kode,id,{id}]'],
                    'nama' => ['Nama prodi', 'text', 'required|max_length[100]'],
                ],
                'daftar' => 'SELECT p.id, p.kode, p.nama, (SELECT COUNT(*) FROM kelas k WHERE k.prodi_id = p.id) AS jml_kelas FROM prodi p ORDER BY p.kode',
                'tampil' => ['kode' => 'Kode', 'nama' => 'Nama', 'jml_kelas' => 'Jumlah kelas'],
            ],
            'kelas' => [
                'judul' => 'Kelas', 'tabel' => 'kelas',
                'kolom' => [
                    'prodi_id' => ['Prodi', 'select:prodi', 'required|is_natural_no_zero'],
                    'nama'     => ['Nama kelas', 'text', 'required|max_length[20]'],
                    'angkatan' => ['Angkatan', 'number', 'required|integer|greater_than[2000]|less_than[2100]'],
                ],
                'daftar' => 'SELECT k.id, k.prodi_id, k.nama, k.angkatan, p.kode AS prodi, (SELECT COUNT(*) FROM mahasiswa m WHERE m.kelas_id = k.id) AS jml_mhs
                               FROM kelas k JOIN prodi p ON p.id = k.prodi_id ORDER BY p.kode, k.nama',
                'tampil' => ['nama' => 'Kelas', 'prodi' => 'Prodi', 'angkatan' => 'Angkatan', 'jml_mhs' => 'Mahasiswa'],
            ],
            'mk' => [
                'judul' => 'Mata Kuliah', 'tabel' => 'mata_kuliah',
                'kolom' => [
                    'kode' => ['Kode MK', 'text', 'required|alpha_numeric|max_length[10]|is_unique[mata_kuliah.kode,id,{id}]'],
                    'nama' => ['Nama mata kuliah', 'text', 'required|max_length[100]'],
                    'sks'  => ['SKS', 'number', 'required|integer|greater_than[0]|less_than[7]'],
                ],
                'daftar' => 'SELECT id, kode, nama, sks FROM mata_kuliah ORDER BY kode',
                'tampil' => ['kode' => 'Kode', 'nama' => 'Nama', 'sks' => 'SKS'],
            ],
            'dosen' => [
                'judul' => 'Dosen', 'tabel' => 'dosen', 'akun' => 'nidn',
                'kolom' => [
                    'nidn' => ['NIDN', 'text', 'required|numeric|max_length[20]|is_unique[dosen.nidn,id,{id}]'],
                    'nama' => ['Nama lengkap', 'text', 'required|max_length[100]'],
                ],
                'daftar' => 'SELECT d.id, d.user_id, d.nidn, d.nama, u.username, u.role FROM dosen d JOIN users u ON u.id = d.user_id ORDER BY d.nama',
                'tampil' => ['nidn' => 'NIDN', 'nama' => 'Nama', 'username' => 'Username', 'role' => 'Peran'],
            ],
            'mahasiswa' => [
                'judul' => 'Mahasiswa', 'tabel' => 'mahasiswa', 'akun' => 'nim',
                'kolom' => [
                    'nim'      => ['NIM', 'text', 'required|numeric|max_length[20]|is_unique[mahasiswa.nim,id,{id}]'],
                    'nama'     => ['Nama lengkap', 'text', 'required|max_length[100]'],
                    'kelas_id' => ['Kelas', 'select:kelas', 'required|is_natural_no_zero'],
                ],
                'daftar' => "SELECT m.id, m.user_id, m.nim, m.nama, m.kelas_id, k.nama AS kelas, m.consent_wajah,
                                    (SELECT COUNT(*) FROM wajah_mahasiswa w WHERE w.mahasiswa_id = m.id AND w.status = 'disetujui') AS wajah
                               FROM mahasiswa m JOIN kelas k ON k.id = m.kelas_id ORDER BY k.nama, m.nim",
                'tampil' => ['nim' => 'NIM', 'nama' => 'Nama', 'kelas' => 'Kelas', 'consent_wajah' => 'Consent', 'wajah' => 'Sampel wajah'],
            ],
            'jadwal' => [
                'judul' => 'Jadwal Kuliah', 'tabel' => 'jadwal',
                'kolom' => [
                    'mk_id'       => ['Mata kuliah', 'select:mk', 'required|is_natural_no_zero'],
                    'kelas_id'    => ['Kelas', 'select:kelas', 'required|is_natural_no_zero'],
                    'dosen_id'    => ['Dosen', 'select:dosen', 'required|is_natural_no_zero'],
                    'hari'        => ['Hari', 'enum:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu', 'required|in_list[Senin,Selasa,Rabu,Kamis,Jumat,Sabtu]'],
                    'jam_mulai'   => ['Jam mulai', 'time', 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
                    'jam_selesai' => ['Jam selesai', 'time', 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
                    'ruang'       => ['Ruang', 'text', 'required|max_length[30]'],
                ],
                'daftar' => "SELECT j.*, mk.nama AS mk, k.nama AS kelas, d.nama AS dosen,
                                    CONCAT(LEFT(j.jam_mulai,5), '-', LEFT(j.jam_selesai,5)) AS jam
                               FROM jadwal j JOIN mata_kuliah mk ON mk.id = j.mk_id JOIN kelas k ON k.id = j.kelas_id JOIN dosen d ON d.id = j.dosen_id
                              ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai",
                'tampil' => ['mk' => 'Mata kuliah', 'kelas' => 'Kelas', 'dosen' => 'Dosen', 'hari' => 'Hari', 'jam' => 'Jam', 'ruang' => 'Ruang'],
            ],
        ];
    }

    private function def(string $jenis): array
    {
        $semua = $this->entitas();
        if (! isset($semua[$jenis])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $semua[$jenis];
    }

    private function opsi(string $sumber): array
    {
        $sql = [
            'prodi' => "SELECT id, CONCAT(kode, ' - ', nama) AS label FROM prodi ORDER BY kode",
            'kelas' => "SELECT k.id, CONCAT(k.nama, ' (', p.kode, ')') AS label FROM kelas k JOIN prodi p ON p.id = k.prodi_id ORDER BY k.nama",
            'mk'    => "SELECT id, CONCAT(kode, ' - ', nama) AS label FROM mata_kuliah ORDER BY kode",
            'dosen' => 'SELECT id, nama AS label FROM dosen ORDER BY nama',
        ][$sumber];

        return array_column($this->db->query($sql)->getResultArray(), 'label', 'id');
    }

    public function index(string $jenis = 'prodi')
    {
        $def  = $this->def($jenis);
        $edit = null;
        if ($id = (int) $this->request->getGet('edit')) {
            $edit = $this->db->table($def['tabel'])->where('id', $id)->get()->getRowArray();
        }

        $opsi = [];
        foreach ($def['kolom'] as [, $tipe]) {
            if (str_starts_with($tipe, 'select:')) {
                $sumber        = substr($tipe, 7);
                $opsi[$sumber] = $this->opsi($sumber);
            }
        }

        return view('admin/master', [
            'judul'   => 'Master Data · ' . $def['judul'],
            'jenis'   => $jenis,
            'def'     => $def,
            'menu'    => array_map(static fn ($e) => $e['judul'], $this->entitas()),
            'rows'    => $this->db->query($def['daftar'])->getResultArray(),
            'edit'    => $edit,
            'opsi'    => $opsi,
        ]);
    }

    public function simpan(string $jenis)
    {
        $def  = $this->def($jenis);
        $id   = (int) $this->request->getPost('id');
        $data = ['id' => $id ?: ''];
        foreach (array_keys($def['kolom']) as $k) {
            $data[$k] = trim((string) $this->request->getPost($k));
        }

        $rules = ['id' => 'permit_empty|is_natural_no_zero']; // wajib ada agar placeholder {id} di is_unique bekerja
        foreach ($def['kolom'] as $k => [$label, , $aturan]) {
            $rules[$k] = ['label' => $label, 'rules' => $aturan];
        }
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($jenis === 'jadwal' && strtotime($data['jam_selesai']) <= strtotime($data['jam_mulai'])) {
            return redirect()->back()->withInput()->with('error', 'Jam selesai harus setelah jam mulai.');
        }
        unset($data['id']);

        if (! $id && isset($def['akun'])
            && $this->db->table('users')->where('username', $data[$def['akun']])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Username ' . $data[$def['akun']] . ' sudah dipakai akun lain.');
        }

        $tabel = $this->db->table($def['tabel']);
        try {
            if ($id) {
                $this->db->transStart();
                $tabel->where('id', $id)->update($data);
                // Username akun ikut berubah kalau NIDN/NIM diubah
                if (isset($def['akun'])) {
                    $userId = (int) $this->db->table($def['tabel'])->select('user_id')->where('id', $id)->get()->getRow('user_id');
                    $this->db->table('users')->where('id', $userId)->update(['username' => $data[$def['akun']], 'updated_at' => date('Y-m-d H:i:s')]);
                }
                $this->db->transComplete();
                $pesan = 'Data diperbarui.';
            } else {
                $this->db->transStart();
                if (isset($def['akun'])) {
                    $data['user_id'] = $this->buatAkun($data[$def['akun']], $jenis === 'dosen' ? 'dosen' : 'mahasiswa');
                }
                $tabel->insert($data);
                $this->db->transComplete();
                $pesan = 'Data ditambahkan.' . (isset($def['akun']) ? ' Akun login: username & password awal = ' . $data[$def['akun']] . '.' : '');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Master simpan: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan. Pastikan data tidak duplikat (mis. username/NIM/NIDN sudah dipakai).');
        }

        return redirect()->to(site_url('admin/master/' . $jenis))->with('sukses', $pesan);
    }

    private function buatAkun(string $username, string $role): int
    {
        if ($this->db->table('users')->where('username', $username)->countAllResults() > 0) {
            throw new \RuntimeException('Username sudah ada');
        }
        $this->db->table('users')->insert([
            'username'   => $username,
            'password'   => password_hash($username, PASSWORD_DEFAULT),
            'role'       => $role,
            'aktif'      => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function hapus(string $jenis, int $id)
    {
        $def = $this->def($jenis);
        try {
            $this->db->transStart();
            if (isset($def['akun'])) {
                // Menghapus akun users juga menghapus baris dosen/mahasiswa (ON DELETE CASCADE)
                $userId = (int) $this->db->table($def['tabel'])->select('user_id')->where('id', $id)->get()->getRow('user_id');
                if ($jenis === 'mahasiswa') {
                    // Hapus juga file foto sampel wajah yang mungkin masih ada
                    (new \App\Libraries\DataWajah($this->db))->hapusSemua($id);
                }
                $this->db->table('users')->where('id', $userId)->delete();
            } else {
                $this->db->table($def['tabel'])->where('id', $id)->delete();
            }
            $this->db->transComplete();
        } catch (\Throwable $e) {
            log_message('error', 'Master hapus: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Tidak bisa dihapus karena masih dipakai data lain (mis. kelas yang masih punya mahasiswa/jadwal).');
        }

        return redirect()->to(site_url('admin/master/' . $jenis))->with('sukses', 'Data dihapus.');
    }

    /** Reset password akun dosen/mahasiswa ke NIDN/NIM. */
    public function reset(string $jenis, int $id)
    {
        $def = $this->def($jenis);
        if (! isset($def['akun'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $row = $this->db->table($def['tabel'])->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }
        $this->db->table('users')->where('id', $row['user_id'])->update([
            'password'   => password_hash($row[$def['akun']], PASSWORD_DEFAULT),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('sukses', 'Password ' . $row['nama'] . ' direset menjadi ' . $row[$def['akun']] . '.');
    }

    // ------------------------------------------------------------------ impor mahasiswa (CSV / Excel)
    public function template()
    {
        $isi = "\xEF\xBB\xBFnim;nama;kelas\n2405112041;Contoh Mahasiswa Satu;TK-3A\n2405112042;Contoh Mahasiswa Dua;MI-3B\n";

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="template-impor-mahasiswa.csv"')
            ->setBody($isi);
    }

    public function impor()
    {
        $ok = $this->validate([
            'berkas' => 'uploaded[berkas]|max_size[berkas,2048]|ext_in[berkas,csv,txt,xlsx]',
        ], ['berkas' => [
            'uploaded' => 'Pilih file CSV/Excel dulu.',
            'max_size' => 'File maksimal 2 MB.',
            'ext_in'   => 'Format harus .csv atau .xlsx.',
        ]]);
        if (! $ok) {
            return redirect()->to(site_url('admin/master/mahasiswa'))->with('errors', $this->validator->getErrors());
        }

        $file  = $this->request->getFile('berkas');
        $baris = $this->bacaBerkas($file->getTempName(), strtolower($file->getClientExtension()));
        if ($baris === null) {
            return redirect()->to(site_url('admin/master/mahasiswa'))
                ->with('error', 'File Excel (.xlsx) butuh PhpSpreadsheet. Jalankan composer require phpoffice/phpspreadsheet, atau simpan file sebagai CSV.');
        }

        // Peta nama kelas -> id (tidak peka huruf besar/kecil)
        $kelas = [];
        foreach ($this->db->table('kelas')->get()->getResultArray() as $k) {
            $kelas[strtoupper($k['nama'])] = (int) $k['id'];
        }

        $masuk  = 0;
        $gagal  = [];
        foreach ($baris as $no => $b) {
            [$nim, $nama, $namaKelas] = array_map(static fn ($v) => trim((string) $v), array_pad($b, 3, ''));
            if ($no === 0 && strtolower($nim) === 'nim') {
                continue; // baris judul
            }
            if ($nim === '' && $nama === '') {
                continue; // baris kosong
            }
            $nomor = $no + 1;
            if (! ctype_digit($nim) || strlen($nim) > 20) {
                $gagal[] = "Baris {$nomor}: NIM \"{$nim}\" tidak valid";
                continue;
            }
            if ($nama === '' || mb_strlen($nama) > 100) {
                $gagal[] = "Baris {$nomor}: nama kosong/terlalu panjang";
                continue;
            }
            $kelasId = $kelas[strtoupper($namaKelas)] ?? null;
            if (! $kelasId) {
                $gagal[] = "Baris {$nomor}: kelas \"{$namaKelas}\" tidak ditemukan";
                continue;
            }
            if ($this->db->table('users')->where('username', $nim)->countAllResults() > 0) {
                $gagal[] = "Baris {$nomor}: NIM {$nim} sudah terdaftar";
                continue;
            }

            try {
                $this->db->transStart();
                $userId = $this->buatAkun($nim, 'mahasiswa');
                $this->db->table('mahasiswa')->insert(['user_id' => $userId, 'nim' => $nim, 'nama' => $nama, 'kelas_id' => $kelasId]);
                $this->db->transComplete();
                $masuk++;
            } catch (\Throwable $e) {
                $gagal[] = "Baris {$nomor}: gagal disimpan";
            }
        }

        $flash = redirect()->to(site_url('admin/master/mahasiswa'))
            ->with('sukses', "{$masuk} mahasiswa berhasil diimpor (username & password awal = NIM).");
        if ($gagal) {
            $flash->with('errors', array_slice($gagal, 0, 20));
        }

        return $flash;
    }

    /** @return list<list<string>>|null  null jika xlsx tapi PhpSpreadsheet belum terpasang */
    private function bacaBerkas(string $path, string $ext): ?array
    {
        if ($ext === 'xlsx') {
            if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                return null;
            }
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();

            return $sheet->toArray(null, true, false, false);
        }

        $isi = (string) file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi); // buang BOM
        $barisPertama = strtok($isi, "\n");
        $pemisah      = substr_count($barisPertama, ';') >= substr_count($barisPertama, ',') ? ';' : ',';

        $hasil = [];
        foreach (preg_split('/\r\n|\r|\n/', $isi) as $line) {
            if (trim($line) !== '') {
                $hasil[] = str_getcsv($line, $pemisah, '"', '\\');
            }
        }

        return $hasil;
    }
}
