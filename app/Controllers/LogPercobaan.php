<?php

namespace App\Controllers;

/**
 * F12 - Log percobaan presensi: waktu, hasil (cocok/tidak), nilai jarak, alamat IP.
 *
 * Cakupan data: admin = semua sesi, dosen = sesi dari jadwal yang diampu.
 * Filter opsional: ?sesi=<id> dan ?hasil=<jenis>.
 */
class LogPercobaan extends BaseController
{
    public const HASIL = [
        'cocok'             => ['Cocok', 'success'],
        'tidak_cocok'       => ['Tidak cocok', 'danger'],
        'wajah_tidak_valid' => ['Wajah/liveness tidak valid', 'warning'],
        'kode_salah'        => ['Kode sesi salah', 'secondary'],
        'sesi_tutup'        => ['Sesi sudah ditutup', 'dark'],
    ];

    public function index()
    {
        $db     = db_connect();
        $where  = ' WHERE 1 = 1';
        $params = [];

        if ($this->role() === 'dosen') {
            $where .= ' AND j.dosen_id = ?';
            $params[] = $this->dosenId();
        }

        $sesi = (int) $this->request->getGet('sesi');
        if ($sesi > 0) {
            $where .= ' AND l.sesi_id = ?';
            $params[] = $sesi;
        }

        $hasil = (string) $this->request->getGet('hasil');
        if (! array_key_exists($hasil, self::HASIL)) {
            $hasil = '';
        }
        if ($hasil !== '') {
            $where .= ' AND l.hasil = ?';
            $params[] = $hasil;
        }

        $rows = $db->query(
            "SELECT l.id, l.waktu, l.hasil, l.jarak_wajah, l.ip, l.sesi_id,
                    m.nim, m.nama, s.pertemuan_ke, mk.nama AS mk, k.nama AS kelas
               FROM log_percobaan l
               JOIN mahasiswa m ON m.id = l.mahasiswa_id
               LEFT JOIN sesi_presensi s ON s.id = l.sesi_id
               LEFT JOIN jadwal j ON j.id = s.jadwal_id
               LEFT JOIN mata_kuliah mk ON mk.id = j.mk_id
               LEFT JOIN kelas k ON k.id = j.kelas_id
             {$where}
              ORDER BY l.waktu DESC, l.id DESC
              LIMIT 500",
            $params
        )->getResultArray();

        // Ringkasan per hasil (dari baris yang tampil)
        $ringkas = array_fill_keys(array_keys(self::HASIL), 0);
        foreach ($rows as $r) {
            $ringkas[$r['hasil']]++;
        }

        return view('log_percobaan', [
            'judul'   => 'Log Percobaan Presensi',
            'rows'    => $rows,
            'ringkas' => $ringkas,
            'sesi'    => $sesi,
            'hasil'   => $hasil,
            'label'   => self::HASIL,
        ]);
    }
}
