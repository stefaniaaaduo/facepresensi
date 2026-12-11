<?php

namespace App\Controllers;

use App\Libraries\DataWajah;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Menampilkan foto sampel wajah. Foto disimpan di folder writable (tidak bisa diakses langsung
 * dari URL publik) dan hanya bisa dilihat pemiliknya atau admin.
 */
class FotoWajah extends BaseController
{
    public function show(int $id)
    {
        $row = $this->db->table('wajah_mahasiswa')->where('id', $id)->get()->getRowArray();

        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($this->role() === 'mahasiswa' && (int) $row['mahasiswa_id'] !== $this->mahasiswaId()) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak');
        }

        $path = DataWajah::pathFoto($row['foto_sampel']);
        if (! $path || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(file_get_contents($path));
    }
}
