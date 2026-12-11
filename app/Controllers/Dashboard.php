<?php

namespace App\Controllers;

use App\Libraries\SesiPresensi;

/**
 * F09 (peringatan < 75%) dan F10 (dashboard: sesi berlangsung, hadir hari ini, grafik per minggu).
 * Satu controller, tampilan berbeda per peran.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        (new SesiPresensi($this->db))->tutupKedaluwarsa();

        return match ($this->role()) {
            'admin'     => $this->staf(null),
            'kaprodi'   => $this->staf((int) session('prodi_id')),
            'dosen'     => $this->dosen(),
            'mahasiswa' => $this->mahasiswa(),
            default     => redirect()->to(site_url('login')),
        };
    }

    // ------------------------------------------------------------------ admin & kaprodi
    private function staf(?int $prodiId)
    {
        [$where, $binds] = $prodiId ? ['AND k.prodi_id = ?', [$prodiId]] : ['', []];

        $data = [
            'judul'          => 'Dashboard',
            'prodi'          => $prodiId ? $this->db->table('prodi')->where('id', $prodiId)->get()->getRowArray() : null,
            'totalMahasiswa' => $this->scalar("SELECT COUNT(*) FROM mahasiswa m JOIN kelas k ON k.id = m.kelas_id WHERE 1=1 {$where}", $binds),
            'hadirHariIni'   => $this->scalar(
                "SELECT COUNT(*) FROM presensi p
                   JOIN sesi_presensi s ON s.id = p.sesi_id
                   JOIN jadwal j ON j.id = s.jadwal_id
                   JOIN kelas k ON k.id = j.kelas_id
                  WHERE p.status IN ('hadir','terlambat') AND DATE(p.waktu) = ? {$where}",
                array_merge([date('Y-m-d')], $binds)
            ),
            'wajahMenunggu'  => $this->scalar(
                "SELECT COUNT(DISTINCT w.mahasiswa_id) FROM wajah_mahasiswa w
                   JOIN mahasiswa m ON m.id = w.mahasiswa_id
                   JOIN kelas k ON k.id = m.kelas_id
                  WHERE w.status = 'menunggu' {$where}",
                $binds
            ),
            'sesiAktif'      => $this->sesiAktif($where, $binds),
            'berisiko'       => $this->berisiko($where, $binds),
            'grafik'         => $this->grafikMingguan($where, $binds),
        ];

        return view('dashboard/staf', $data);
    }

    // ------------------------------------------------------------------ dosen
    private function dosen()
    {
        $where = 'AND j.dosen_id = ?';
        $binds = [$this->dosenId()];

        $jadwal = $this->db->query(
            "SELECT j.*, mk.kode, mk.nama AS mk, k.nama AS kelas,
                    (SELECT COUNT(*) FROM sesi_presensi s WHERE s.jadwal_id = j.id) AS jumlah_pertemuan,
                    (SELECT s.id FROM sesi_presensi s WHERE s.jadwal_id = j.id AND s.status = 'dibuka' LIMIT 1) AS sesi_dibuka
               FROM jadwal j
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN kelas k ON k.id = j.kelas_id
              WHERE j.dosen_id = ?
              ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai",
            $binds
        )->getResultArray();

        $data = [
            'judul'        => 'Dashboard Dosen',
            'jadwal'       => $jadwal,
            'hadirHariIni' => $this->scalar(
                "SELECT COUNT(*) FROM presensi p
                   JOIN sesi_presensi s ON s.id = p.sesi_id
                   JOIN jadwal j ON j.id = s.jadwal_id
                  WHERE p.status IN ('hadir','terlambat') AND DATE(p.waktu) = ? {$where}",
                array_merge([date('Y-m-d')], $binds)
            ),
            'izinMenunggu' => $this->scalar(
                "SELECT COUNT(*) FROM pengajuan_izin i
                   JOIN sesi_presensi s ON s.id = i.sesi_id
                   JOIN jadwal j ON j.id = s.jadwal_id
                  WHERE i.status = 'menunggu' {$where}",
                $binds
            ),
            'sesiAktif'    => $this->sesiAktif($where, $binds),
            'berisiko'     => $this->berisiko($where, $binds),
            'grafik'       => $this->grafikMingguan($where, $binds),
        ];

        return view('dashboard/dosen', $data);
    }

    // ------------------------------------------------------------------ mahasiswa
    private function mahasiswa()
    {
        $mid = $this->mahasiswaId();

        $rekap = $this->db->query(
            "SELECT j.id AS jadwal_id, mk.kode, mk.nama AS mk, d.nama AS dosen,
                    COUNT(p.id) AS total,
                    SUM(p.status = 'hadir') AS hadir,
                    SUM(p.status = 'terlambat') AS terlambat,
                    SUM(p.status IN ('izin','sakit')) AS izin_sakit,
                    SUM(p.status = 'alpa') AS alpa,
                    ROUND(100 * SUM(p.status IN ('hadir','terlambat')) / COUNT(p.id), 1) AS persen
               FROM presensi p
               JOIN sesi_presensi s ON s.id = p.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE p.mahasiswa_id = ?
              GROUP BY j.id, mk.kode, mk.nama, d.nama
              ORDER BY mk.nama",
            [$mid]
        )->getResultArray();

        $mhs = $this->db->table('mahasiswa')->where('id', $mid)->get()->getRowArray();

        $statusWajah = $this->db->query(
            "SELECT status FROM wajah_mahasiswa WHERE mahasiswa_id = ?
              ORDER BY FIELD(status,'menunggu','disetujui','ditolak'), tgl_daftar DESC LIMIT 1",
            [$mid]
        )->getRowArray();

        $sesiAktif = $this->db->query(
            "SELECT s.id, s.dibuka, mk.nama AS mk, j.ruang
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
              WHERE s.status = 'dibuka' AND j.kelas_id = ?
                AND NOT EXISTS (SELECT 1 FROM presensi p WHERE p.sesi_id = s.id AND p.mahasiswa_id = ?)",
            [(int) session('kelas_id'), $mid]
        )->getResultArray();

        return view('dashboard/mahasiswa', [
            'judul'       => 'Dashboard Mahasiswa',
            'mhs'         => $mhs,
            'rekap'       => $rekap,
            'statusWajah' => $statusWajah['status'] ?? null,
            'sesiAktif'   => $sesiAktif,
            'adaBerisiko' => count(array_filter($rekap, static fn ($r) => (float) $r['persen'] < 75)) > 0,
        ]);
    }

    // ------------------------------------------------------------------ query bersama
    private function scalar(string $sql, array $binds = []): int
    {
        $row = $this->db->query($sql, $binds)->getRowArray();

        return (int) ($row ? reset($row) : 0);
    }

    /** Sesi presensi yang sedang dibuka. */
    private function sesiAktif(string $where, array $binds): array
    {
        return $this->db->query(
            "SELECT s.id, s.dibuka, s.pertemuan_ke, mk.nama AS mk, k.nama AS kelas, d.nama AS dosen, j.ruang,
                    (SELECT COUNT(*) FROM presensi p WHERE p.sesi_id = s.id AND p.status IN ('hadir','terlambat')) AS hadir,
                    (SELECT COUNT(*) FROM mahasiswa m2 WHERE m2.kelas_id = j.kelas_id) AS peserta
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN kelas k ON k.id = j.kelas_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE s.status = 'dibuka' {$where}
              ORDER BY s.dibuka DESC",
            $binds
        )->getResultArray();
    }

    /** F09 - mahasiswa dengan kehadiran < 75% per mata kuliah. */
    private function berisiko(string $where, array $binds): array
    {
        return $this->db->query(
            "SELECT m.nim, m.nama, k.nama AS kelas, mk.nama AS mk,
                    COUNT(p.id) AS total,
                    SUM(p.status IN ('hadir','terlambat')) AS hadir,
                    ROUND(100 * SUM(p.status IN ('hadir','terlambat')) / COUNT(p.id), 1) AS persen
               FROM presensi p
               JOIN sesi_presensi s ON s.id = p.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN mahasiswa m ON m.id = p.mahasiswa_id
               JOIN kelas k ON k.id = m.kelas_id
              WHERE s.status = 'ditutup' {$where}
              GROUP BY m.id, j.id, m.nim, m.nama, k.nama, mk.nama
             HAVING persen < 75
              ORDER BY persen ASC, m.nama",
            $binds
        )->getResultArray();
    }

    /** F10 - persentase kehadiran per minggu (8 minggu terakhir yang punya data). */
    private function grafikMingguan(string $where, array $binds): array
    {
        $rows = $this->db->query(
            "SELECT YEARWEEK(s.dibuka, 1) AS minggu,
                    MIN(DATE(s.dibuka)) AS mulai,
                    ROUND(100 * SUM(p.status IN ('hadir','terlambat')) / COUNT(p.id), 1) AS persen,
                    SUM(p.status IN ('hadir','terlambat')) AS hadir,
                    COUNT(p.id) AS total
               FROM presensi p
               JOIN sesi_presensi s ON s.id = p.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN kelas k ON k.id = j.kelas_id
              WHERE 1=1 {$where}
              GROUP BY YEARWEEK(s.dibuka, 1)
              ORDER BY minggu DESC
              LIMIT 8",
            $binds
        )->getResultArray();

        $rows = array_reverse($rows);

        return [
            'label'  => array_map(static fn ($r) => tgl_indo($r['mulai'], false), $rows),
            'persen' => array_map(static fn ($r) => (float) $r['persen'], $rows),
        ];
    }
}
