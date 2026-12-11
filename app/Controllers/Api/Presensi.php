<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\DataWajah;
use App\Libraries\SesiPresensi;
use Throwable;

/**
 * POST /api/presensi  (F05, F12)
 * Body JSON: { "sesi_id": 12, "kode": "123456", "descriptor": [128 angka], "jumlah_wajah": 1 }
 *
 * Server yang menghitung jarak Euclidean antara descriptor kiriman dan descriptor
 * milik akun yang login. Browser tidak pernah mengirim hasil "cocok".
 */
class Presensi extends BaseController
{
    public function simpan()
    {
        $mid  = $this->mahasiswaId();
        $ip   = $this->request->getIPAddress();
        $lib  = new SesiPresensi($this->db);
        $lib->tutupKedaluwarsa();

        try {
            $input = $this->request->getJSON(true) ?? [];
        } catch (Throwable $e) {
            $input = [];
        }
        $sesiId     = (int) ($input['sesi_id'] ?? 0);
        $kode       = preg_replace('/\D/', '', (string) ($input['kode'] ?? ''));
        $descriptor = $input['descriptor'] ?? null;
        $jumlah     = (int) ($input['jumlah_wajah'] ?? 0);

        // ---- rate limit: maks. 5 percobaan per menit per akun
        $percobaan = (int) $this->db->query(
            'SELECT COUNT(*) AS n FROM log_percobaan WHERE mahasiswa_id = ? AND waktu >= ?',
            [$mid, date('Y-m-d H:i:s', time() - 60)]
        )->getRow()->n;
        if ($percobaan >= SesiPresensi::MAKS_PER_MENIT) {
            return $this->json(['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.'], 429);
        }

        $sesi = $lib->ambil($sesiId);
        if (! $sesi || (int) $sesi['kelas_id'] !== (int) session('kelas_id')) {
            return $this->json(['ok' => false, 'pesan' => 'Sesi tidak ditemukan untuk kelas Anda.'], 404);
        }

        $catat = function (string $hasil, ?float $jarak = null) use ($mid, $sesiId, $ip): void {
            $this->db->table('log_percobaan')->insert([
                'mahasiswa_id' => $mid,
                'sesi_id'      => $sesiId,
                'hasil'        => $hasil,
                'jarak_wajah'  => $jarak === null ? null : round(min($jarak, 9.9999), 4),
                'ip'           => $ip,
                'waktu'        => date('Y-m-d H:i:s'),
            ]);
        };

        if ($sesi['status'] !== 'dibuka') {
            $catat('sesi_tutup');

            return $this->json(['ok' => false, 'pesan' => 'Sesi presensi sudah ditutup.'], 409);
        }

        $sudah = $this->db->table('presensi')->where(['sesi_id' => $sesiId, 'mahasiswa_id' => $mid])->get()->getRowArray();
        if ($sudah) {
            return $this->json(['ok' => true, 'status' => $sudah['status'], 'pesan' => 'Presensi Anda untuk sesi ini sudah tercatat: ' . ucfirst($sudah['status']) . '.']);
        }

        $mhs = $this->db->table('mahasiswa')->where('id', $mid)->get()->getRowArray();
        if ($mhs['consent_wajah'] !== 'setuju') {
            return $this->json(['ok' => false, 'pesan' => 'Anda tidak memakai presensi wajah. Kehadiran Anda dicatat manual oleh dosen.'], 403);
        }

        // ---- maksimal 3 kali gagal per sesi, lalu diarahkan ke dosen
        $gagal = (int) $this->db->query(
            "SELECT COUNT(*) AS n FROM log_percobaan WHERE mahasiswa_id = ? AND sesi_id = ? AND hasil = 'tidak_cocok'",
            [$mid, $sesiId]
        )->getRow()->n;
        if ($gagal >= SesiPresensi::MAKS_GAGAL) {
            return $this->json([
                'ok'      => false,
                'arahkan' => true,
                'pesan'   => 'Verifikasi wajah sudah gagal 3 kali. Silakan temui dosen untuk dicatat manual.',
            ], 403);
        }

        if (! kode_sesi_valid($sesi['kode_rahasia'], $kode)) {
            $catat('kode_salah');

            return $this->json(['ok' => false, 'pesan' => 'Kode sesi salah atau sudah berganti. Lihat kode terbaru di layar dosen.'], 422);
        }

        if ($jumlah !== 1 || ! descriptor_valid($descriptor)) {
            $catat('wajah_tidak_valid');

            return $this->json(['ok' => false, 'pesan' => 'Pastikan hanya ada tepat satu wajah di kamera.'], 422);
        }

        // ---- P1: liveness (kedip/toleh) wajib sebelum descriptor diterima
        if (empty($input['liveness']['lolos'])) {
            $catat('wajah_tidak_valid');

            return $this->json(['ok' => false, 'pesan' => 'Buktikan wajah asli dulu: kedipkan mata atau tolehkan kepala sedikit, lalu coba lagi.'], 422);
        }

        $acuan = (new DataWajah($this->db))->descriptorDisetujui($mid);
        if (empty($acuan)) {
            return $this->json(['ok' => false, 'pesan' => 'Wajah Anda belum terdaftar atau belum disetujui admin.'], 403);
        }

        // ---- pencocokan di server
        $jarak = DataWajah::jarakTerkecil($descriptor, $acuan);

        if ($jarak >= DataWajah::AMBANG_COCOK) {
            $catat('tidak_cocok', $jarak);
            $sisa = SesiPresensi::MAKS_GAGAL - ($gagal + 1);

            return $this->json([
                'ok'      => false,
                'arahkan' => $sisa <= 0,
                'sisa'    => max(0, $sisa),
                'jarak'   => round($jarak, 4),
                'pesan'   => $sisa > 0
                    ? "Wajah tidak cocok dengan data akun Anda. Sisa percobaan: {$sisa}."
                    : 'Wajah tidak cocok 3 kali. Silakan temui dosen untuk dicatat manual.',
            ], 422);
        }

        $sekarang = time();
        $status   = SesiPresensi::statusKehadiran($sesi, $sekarang);

        try {
            $this->db->table('presensi')->insert([
                'sesi_id'      => $sesiId,
                'mahasiswa_id' => $mid,
                'status'       => $status,
                'waktu'        => date('Y-m-d H:i:s', $sekarang),
                'jarak_wajah'  => round($jarak, 4),
                'metode'       => 'wajah',
            ]);
        } catch (Throwable $e) {
            // kemungkinan klik ganda: baris sudah ada (UNIQUE sesi_id + mahasiswa_id)
            return $this->json(['ok' => true, 'status' => $status, 'pesan' => 'Presensi Anda sudah tercatat.']);
        }
        $catat('cocok', $jarak);

        return $this->json([
            'ok'     => true,
            'status' => $status,
            'jarak'  => round($jarak, 4),
            'waktu'  => date('H:i', $sekarang),
            'pesan'  => $status === 'hadir'
                ? 'Presensi berhasil! Status: Hadir.'
                : 'Presensi berhasil, tetapi Anda tercatat Terlambat (lewat 15 menit dari jam mulai).',
        ]);
    }
}
