<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Logika sesi presensi (F04, F05, F06):
 * - buka sesi per pertemuan, batas waktu otomatis
 * - tutup sesi -> mahasiswa yang belum presensi otomatis "Alpa"
 * - status Hadir / Terlambat (lewat 15 menit dari jam mulai)
 *
 * Semua waktu dihitung di PHP (zona Asia/Jakarta), bukan NOW() MySQL,
 * supaya tetap benar walau zona waktu server database berbeda.
 */
class SesiPresensi
{
    public const MENIT_TERLAMBAT = 15;
    public const MAKS_GAGAL      = 3;
    public const MAKS_PER_MENIT  = 5;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** Sesi + data jadwalnya. */
    public function ambil(int $sesiId): ?array
    {
        return $this->db->query(
            "SELECT s.*, j.kelas_id, j.dosen_id, j.mk_id, j.hari, j.jam_mulai, j.jam_selesai, j.ruang,
                    mk.kode AS mk_kode, mk.nama AS mk, k.nama AS kelas, d.nama AS dosen
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN kelas k ON k.id = j.kelas_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE s.id = ?",
            [$sesiId]
        )->getRowArray();
    }

    /** Buka sesi baru untuk pertemuan berikutnya. Mengembalikan id sesi. */
    public function buka(array $jadwal): int
    {
        $terbuka = $this->db->table('sesi_presensi')
            ->where(['jadwal_id' => $jadwal['id'], 'status' => 'dibuka'])->get()->getRowArray();
        if ($terbuka) {
            return (int) $terbuka['id'];
        }

        $sekarang   = time();
        $jamSelesai = strtotime(date('Y-m-d', $sekarang) . ' ' . $jadwal['jam_selesai']);
        // Batas otomatis: jam selesai kuliah hari ini; jika dibuka di luar jadwal (kuliah pengganti) -> 90 menit
        $batas = $jamSelesai > $sekarang + 15 * 60 ? $jamSelesai : $sekarang + 90 * 60;

        $row = $this->db->query(
            'SELECT COALESCE(MAX(pertemuan_ke), 0) + 1 AS berikut FROM sesi_presensi WHERE jadwal_id = ?',
            [$jadwal['id']]
        )->getRowArray();

        $this->db->table('sesi_presensi')->insert([
            'jadwal_id'    => $jadwal['id'],
            'pertemuan_ke' => (int) $row['berikut'],
            'dibuka'       => date('Y-m-d H:i:s', $sekarang),
            'ditutup'      => null,
            'batas_tutup'  => date('Y-m-d H:i:s', $batas),
            'kode_rahasia' => bin2hex(random_bytes(16)),
            'status'       => 'dibuka',
        ]);

        return (int) $this->db->insertID();
    }

    /** Tutup sesi: semua mahasiswa kelas itu yang belum tercatat -> Alpa (metode sistem). */
    public function tutup(int $sesiId, ?string $waktu = null): void
    {
        $sesi = $this->db->table('sesi_presensi')->where('id', $sesiId)->get()->getRowArray();
        if (! $sesi || $sesi['status'] === 'ditutup') {
            return;
        }
        $waktu ??= date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->query(
            "INSERT INTO presensi (sesi_id, mahasiswa_id, status, waktu, metode)
             SELECT ?, m.id, 'alpa', ?, 'sistem'
               FROM mahasiswa m
               JOIN jadwal j ON j.kelas_id = m.kelas_id
              WHERE j.id = ?
                AND NOT EXISTS (SELECT 1 FROM presensi p WHERE p.sesi_id = ? AND p.mahasiswa_id = m.id)",
            [$sesiId, $waktu, $sesi['jadwal_id'], $sesiId]
        );
        $this->db->table('sesi_presensi')->where('id', $sesiId)
            ->update(['status' => 'ditutup', 'ditutup' => $waktu]);
        $this->db->transComplete();
    }

    /** Tutup otomatis sesi yang melewati batas waktu. Dipanggil di awal halaman/API terkait. */
    public function tutupKedaluwarsa(): void
    {
        $rows = $this->db->query(
            "SELECT id, batas_tutup FROM sesi_presensi
              WHERE status = 'dibuka' AND batas_tutup IS NOT NULL AND batas_tutup <= ?",
            [date('Y-m-d H:i:s')]
        )->getResultArray();

        foreach ($rows as $r) {
            $this->tutup((int) $r['id'], $r['batas_tutup']);
        }
    }

    /**
     * Jam mulai acuan untuk aturan terlambat.
     * Sesi dibuka sesuai jadwal -> jam mulai jadwal; di luar jadwal (kuliah pengganti) -> saat sesi dibuka.
     */
    public static function waktuAcuan(array $sesi): int
    {
        $dibuka     = strtotime($sesi['dibuka']);
        $tanggal    = date('Y-m-d', $dibuka);
        $jamMulai   = strtotime($tanggal . ' ' . $sesi['jam_mulai']);
        $jamSelesai = strtotime($tanggal . ' ' . $sesi['jam_selesai']);

        if ($dibuka >= $jamMulai - 30 * 60 && $dibuka <= $jamSelesai) {
            return $jamMulai;
        }

        return $dibuka;
    }

    /** 'hadir' atau 'terlambat' (lewat 15 menit dari jam mulai). */
    public static function statusKehadiran(array $sesi, ?int $waktu = null): string
    {
        $waktu ??= time();

        return $waktu > self::waktuAcuan($sesi) + self::MENIT_TERLAMBAT * 60 ? 'terlambat' : 'hadir';
    }

    /** Daftar hadir satu sesi: semua mahasiswa kelas + status presensinya. */
    public function rekap(int $sesiId): array
    {
        return $this->db->query(
            "SELECT m.id AS mahasiswa_id, m.nim, m.nama, m.consent_wajah,
                    p.id AS presensi_id, p.status, p.waktu, p.jarak_wajah, p.metode, p.alasan_koreksi,
                    (SELECT COUNT(*) FROM log_percobaan l
                      WHERE l.sesi_id = s.id AND l.mahasiswa_id = m.id AND l.hasil = 'tidak_cocok') AS gagal
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mahasiswa m ON m.kelas_id = j.kelas_id
               LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = m.id
              WHERE s.id = ?
              ORDER BY m.nim",
            [$sesiId]
        )->getResultArray();
    }

    /** Ringkasan jumlah per status dari hasil rekap(). */
    public static function hitung(array $rekap): array
    {
        $n = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'belum' => 0];
        foreach ($rekap as $r) {
            $n[$r['status'] ?? 'belum']++;
        }

        return $n;
    }
}
