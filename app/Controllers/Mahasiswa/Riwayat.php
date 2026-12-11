<?php

namespace App\Controllers\Mahasiswa;

use App\Controllers\BaseController;

/**
 * Riwayat dan persentase kehadiran mahasiswa.
 */
class Riwayat extends BaseController
{
    public function index()
    {
        $mid = $this->mahasiswaId();

        $riwayat = $this->db->query(
            "SELECT s.id AS sesi_id, s.pertemuan_ke, s.dibuka, mk.kode, mk.nama AS mk,
                    p.status, p.waktu, p.metode, p.alasan_koreksi,
                    (SELECT i.status FROM pengajuan_izin i WHERE i.sesi_id = s.id AND i.mahasiswa_id = p.mahasiswa_id
                      ORDER BY i.id DESC LIMIT 1) AS status_izin
               FROM presensi p
               JOIN sesi_presensi s ON s.id = p.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
              WHERE p.mahasiswa_id = ?
              ORDER BY s.dibuka DESC",
            [$mid]
        )->getResultArray();

        $perMk = [];
        foreach ($riwayat as $r) {
            $k = $r['mk'];
            $perMk[$k] ??= ['mk' => $r['mk'], 'kode' => $r['kode'], 'total' => 0, 'hadir' => 0];
            $perMk[$k]['total']++;
            if (in_array($r['status'], ['hadir', 'terlambat'], true)) {
                $perMk[$k]['hadir']++;
            }
        }
        foreach ($perMk as &$m) {
            $m['persen'] = $m['total'] ? round(100 * $m['hadir'] / $m['total'], 1) : null;
        }
        unset($m);

        return view('mahasiswa/riwayat', [
            'judul'   => 'Riwayat Kehadiran',
            'riwayat' => $riwayat,
            'perMk'   => array_values($perMk),
        ]);
    }
}
