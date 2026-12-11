<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Unduh/lihat file bukti izin. Hanya pemilik, dosen pengampu, dan admin.
 * File disimpan di folder writable (tidak bisa diakses langsung lewat URL).
 */
class BuktiIzin extends BaseController
{
    public function show(int $id)
    {
        $izin = $this->db->query(
            'SELECT i.*, j.dosen_id FROM pengajuan_izin i
               JOIN sesi_presensi s ON s.id = i.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
              WHERE i.id = ?',
            [$id]
        )->getRowArray();
        if (! $izin) {
            throw PageNotFoundException::forPageNotFound();
        }

        $boleh = match ($this->role()) {
            'admin'     => true,
            'dosen'     => (int) $izin['dosen_id'] === $this->dosenId(),
            'mahasiswa' => (int) $izin['mahasiswa_id'] === $this->mahasiswaId(),
            default     => false,
        };
        if (! $boleh) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak');
        }

        $path = WRITEPATH . 'uploads/izin/' . basename((string) $izin['bukti_file']);
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf' ? 'application/pdf' : 'image/jpeg';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="bukti-izin-' . $id . '.' . $ext . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(file_get_contents($path));
    }
}
