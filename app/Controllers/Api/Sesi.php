<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\SesiPresensi;

/**
 * GET /api/sesi/aktif         -> sesi terbuka untuk mahasiswa yang login
 * GET /api/sesi/{id}/kode     -> kode sesi terkini (hanya dosen pengampu)
 * GET /api/sesi/{id}/rekap    -> daftar hadir real-time (hanya dosen pengampu)
 */
class Sesi extends BaseController
{
    private ?SesiPresensi $lib = null;

    private function lib(): SesiPresensi
    {
        $this->lib ??= new SesiPresensi($this->db);

        return $this->lib;
    }

    public function aktif()
    {
        $this->lib()->tutupKedaluwarsa();

        $rows = $this->db->query(
            "SELECT s.id, s.pertemuan_ke, s.dibuka, s.batas_tutup, mk.kode AS mk_kode, mk.nama AS mk,
                    d.nama AS dosen, j.ruang, p.status AS status_saya, p.waktu AS waktu_saya
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               JOIN dosen d ON d.id = j.dosen_id
               LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
              WHERE s.status = 'dibuka' AND j.kelas_id = ?
              ORDER BY s.dibuka DESC",
            [$this->mahasiswaId(), (int) session('kelas_id')]
        )->getResultArray();

        return $this->json(['ok' => true, 'data' => $rows]);
    }

    public function kode(int $id)
    {
        $this->lib()->tutupKedaluwarsa();
        $sesi = $this->sesiMilikSaya($id);
        if (! $sesi) {
            return $this->json(['ok' => false, 'pesan' => 'Sesi tidak ditemukan atau bukan milik Anda.'], 404);
        }

        if ($sesi['status'] !== 'dibuka') {
            return $this->json(['ok' => true, 'status' => 'ditutup', 'kode' => null, 'sisa_detik' => 0]);
        }

        return $this->json([
            'ok'          => true,
            'status'      => 'dibuka',
            'kode'        => kode_sesi($sesi['kode_rahasia']),
            'sisa_detik'  => sisa_detik_kode(),
            'batas_tutup' => $sesi['batas_tutup'],
        ]);
    }

    public function rekap(int $id)
    {
        $this->lib()->tutupKedaluwarsa();
        $sesi = $this->sesiMilikSaya($id);
        if (! $sesi) {
            return $this->json(['ok' => false, 'pesan' => 'Sesi tidak ditemukan atau bukan milik Anda.'], 404);
        }

        $rekap = $this->lib()->rekap($id);

        return $this->json([
            'ok'     => true,
            'status' => $sesi['status'],
            'jumlah' => SesiPresensi::hitung($rekap),
            'data'   => array_map(static fn ($r) => [
                'mahasiswa_id' => (int) $r['mahasiswa_id'],
                'nim'          => $r['nim'],
                'nama'         => $r['nama'],
                'status'       => $r['status'],
                'waktu'        => $r['waktu'] ? date('H:i:s', strtotime($r['waktu'])) : null,
                'jarak'        => $r['jarak_wajah'] !== null ? (float) $r['jarak_wajah'] : null,
                'metode'       => $r['metode'],
                'alasan'       => $r['alasan_koreksi'],
                'manual'       => $r['consent_wajah'] === 'menolak',
                'gagal'        => (int) $r['gagal'],
            ], $rekap),
        ]);
    }

    /** Hanya dosen pengampu jadwal sesi ini yang boleh melihat kode & rekap. */
    private function sesiMilikSaya(int $id): ?array
    {
        $sesi = $this->lib()->ambil($id);

        return ($sesi && (int) $sesi['dosen_id'] === $this->dosenId()) ? $sesi : null;
    }
}
