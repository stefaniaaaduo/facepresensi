<?php

namespace App\Controllers\Dosen;

use App\Controllers\BaseController;

/**
 * F07 - Persetujuan izin/sakit oleh dosen pengampu.
 * Disetujui -> status presensi berubah jadi Izin/Sakit dan tercatat di log_koreksi (F06).
 */
class Izin extends BaseController
{
    public function index()
    {
        $rows = $this->db->query(
            "SELECT i.*, m.nim, m.nama, k.nama AS kelas, mk.nama AS mk, s.pertemuan_ke, s.dibuka
               FROM pengajuan_izin i
               JOIN mahasiswa m ON m.id = i.mahasiswa_id
               JOIN kelas k ON k.id = m.kelas_id
               JOIN sesi_presensi s ON s.id = i.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
              WHERE j.dosen_id = ?
              ORDER BY FIELD(i.status,'menunggu','disetujui','ditolak'), i.diajukan_at DESC
              LIMIT 200",
            [$this->dosenId()]
        )->getResultArray();

        return view('dosen/izin', ['judul' => 'Pengajuan Izin', 'rows' => $rows]);
    }

    /** Pengajuan milik jadwal dosen ini. */
    private function milikSaya(int $id): ?array
    {
        return $this->db->query(
            "SELECT i.* FROM pengajuan_izin i
               JOIN sesi_presensi s ON s.id = i.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
              WHERE i.id = ? AND j.dosen_id = ?",
            [$id, $this->dosenId()]
        )->getRowArray();
    }

    public function setujui(int $id)
    {
        $izin = $this->milikSaya($id);
        if (! $izin || $izin['status'] !== 'menunggu') {
            return redirect()->back()->with('error', 'Pengajuan tidak ditemukan atau sudah diproses.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $alasan   = ($izin['jenis'] === 'sakit' ? 'Surat sakit' : 'Pengajuan izin') . ' disetujui dosen';
        $lama     = $this->db->table('presensi')
            ->where(['sesi_id' => $izin['sesi_id'], 'mahasiswa_id' => $izin['mahasiswa_id']])->get()->getRowArray();

        $this->db->transStart();
        $this->db->table('pengajuan_izin')->where('id', $id)->update(['status' => 'disetujui', 'diproses_at' => $sekarang]);

        if ($lama) {
            $this->db->table('presensi')->where('id', $lama['id'])->update([
                'status' => $izin['jenis'], 'metode' => 'manual', 'alasan_koreksi' => $alasan,
            ]);
            $presensiId = (int) $lama['id'];
            $statusLama = $lama['status'];
        } else {
            $this->db->table('presensi')->insert([
                'sesi_id'        => $izin['sesi_id'],
                'mahasiswa_id'   => $izin['mahasiswa_id'],
                'status'         => $izin['jenis'],
                'waktu'          => $sekarang,
                'metode'         => 'manual',
                'alasan_koreksi' => $alasan,
            ]);
            $presensiId = (int) $this->db->insertID();
            $statusLama = 'alpa';
        }
        $this->db->table('log_koreksi')->insert([
            'presensi_id' => $presensiId,
            'dosen_id'    => $this->dosenId(),
            'status_lama' => $statusLama,
            'status_baru' => $izin['jenis'],
            'alasan'      => $alasan,
            'waktu'       => $sekarang,
        ]);
        $this->db->transComplete();

        return redirect()->to(site_url('dosen/izin'))->with('sukses', 'Pengajuan disetujui. Status presensi diperbarui.');
    }

    public function tolak(int $id)
    {
        $izin = $this->milikSaya($id);
        if (! $izin || $izin['status'] !== 'menunggu') {
            return redirect()->back()->with('error', 'Pengajuan tidak ditemukan atau sudah diproses.');
        }

        $this->db->table('pengajuan_izin')->where('id', $id)
            ->update(['status' => 'ditolak', 'diproses_at' => date('Y-m-d H:i:s')]);

        return redirect()->to(site_url('dosen/izin'))->with('sukses', 'Pengajuan ditolak.');
    }
}
