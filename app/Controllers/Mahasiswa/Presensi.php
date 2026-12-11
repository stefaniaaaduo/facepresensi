<?php

namespace App\Controllers\Mahasiswa;

use App\Controllers\BaseController;
use App\Libraries\SesiPresensi;

/**
 * Halaman presensi mahasiswa (kamera). Pencatatan lewat POST /api/presensi.
 */
class Presensi extends BaseController
{
    public function index()
    {
        (new SesiPresensi($this->db))->tutupKedaluwarsa();

        $mid = $this->mahasiswaId();
        $mhs = $this->db->table('mahasiswa')->where('id', $mid)->get()->getRowArray();

        $punyaWajah = $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mid, 'status' => 'disetujui'])->countAllResults() > 0;

        return view('mahasiswa/presensi', [
            'judul'      => 'Presensi',
            'mhs'        => $mhs,
            'punyaWajah' => $punyaWajah,
        ]);
    }
}
