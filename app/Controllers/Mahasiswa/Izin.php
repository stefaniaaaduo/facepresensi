<?php

namespace App\Controllers\Mahasiswa;

use App\Controllers\BaseController;

/**
 * F07 - Pengajuan izin/sakit dengan unggah bukti (PDF/JPG, maks. 2 MB).
 */
class Izin extends BaseController
{
    public function index()
    {
        $mid = $this->mahasiswaId();

        // Sesi yang bisa diajukan: sesi kelas saya yang statusnya Alpa/belum tercatat,
        // dan belum punya pengajuan yang menunggu/disetujui.
        $sesi = $this->db->query(
            "SELECT s.id, s.pertemuan_ke, s.dibuka, s.status AS status_sesi, mk.nama AS mk, p.status
               FROM sesi_presensi s
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
               LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
              WHERE j.kelas_id = ?
                AND (p.id IS NULL OR p.status = 'alpa')
                AND NOT EXISTS (SELECT 1 FROM pengajuan_izin i
                                 WHERE i.sesi_id = s.id AND i.mahasiswa_id = ? AND i.status IN ('menunggu','disetujui'))
              ORDER BY s.dibuka DESC
              LIMIT 30",
            [$mid, (int) session('kelas_id'), $mid]
        )->getResultArray();

        $pengajuan = $this->db->query(
            "SELECT i.*, s.pertemuan_ke, s.dibuka, mk.nama AS mk
               FROM pengajuan_izin i
               JOIN sesi_presensi s ON s.id = i.sesi_id
               JOIN jadwal j ON j.id = s.jadwal_id
               JOIN mata_kuliah mk ON mk.id = j.mk_id
              WHERE i.mahasiswa_id = ?
              ORDER BY i.diajukan_at DESC",
            [$mid]
        )->getResultArray();

        return view('mahasiswa/izin', [
            'judul'     => 'Pengajuan Izin',
            'sesi'      => $sesi,
            'pengajuan' => $pengajuan,
            'pilih'     => (int) $this->request->getGet('sesi'),
        ]);
    }

    public function simpan()
    {
        $mid = $this->mahasiswaId();

        $rules = [
            'sesi_id'    => 'required|is_natural_no_zero',
            'jenis'      => 'required|in_list[izin,sakit]',
            'keterangan' => 'required|min_length[5]|max_length[255]',
            'bukti'      => 'uploaded[bukti]|max_size[bukti,2048]|ext_in[bukti,pdf,jpg,jpeg]|mime_in[bukti,application/pdf,image/jpeg,image/pjpeg]',
        ];
        $pesan = [
            'bukti' => [
                'uploaded' => 'File bukti wajib diunggah.',
                'max_size' => 'Ukuran file bukti maksimal 2 MB.',
                'ext_in'   => 'File bukti harus PDF atau JPG.',
                'mime_in'  => 'File bukti harus PDF atau JPG.',
            ],
        ];
        if (! $this->validate($rules, $pesan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $sesiId = (int) $this->request->getPost('sesi_id');
        $sesi   = $this->db->query(
            'SELECT s.id FROM sesi_presensi s JOIN jadwal j ON j.id = s.jadwal_id WHERE s.id = ? AND j.kelas_id = ?',
            [$sesiId, (int) session('kelas_id')]
        )->getRowArray();
        if (! $sesi) {
            return redirect()->back()->withInput()->with('error', 'Sesi tidak valid untuk kelas Anda.');
        }

        $dobel = $this->db->table('pengajuan_izin')
            ->where(['sesi_id' => $sesiId, 'mahasiswa_id' => $mid])->whereIn('status', ['menunggu', 'disetujui'])
            ->countAllResults();
        if ($dobel > 0) {
            return redirect()->back()->with('error', 'Sudah ada pengajuan untuk sesi ini.');
        }

        $file = $this->request->getFile('bukti');
        $nama = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads/izin', $nama);

        $this->db->table('pengajuan_izin')->insert([
            'mahasiswa_id' => $mid,
            'sesi_id'      => $sesiId,
            'jenis'        => $this->request->getPost('jenis'),
            'keterangan'   => trim((string) $this->request->getPost('keterangan')),
            'bukti_file'   => $nama,
            'status'       => 'menunggu',
            'diajukan_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('mahasiswa/izin'))->with('sukses', 'Pengajuan terkirim dan menunggu persetujuan dosen.');
    }
}
