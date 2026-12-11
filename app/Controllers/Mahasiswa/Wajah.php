<?php

namespace App\Controllers\Mahasiswa;

use App\Controllers\BaseController;
use App\Libraries\DataWajah;

/**
 * F03 - Pendaftaran wajah mahasiswa (sisi halaman).
 * Pengiriman 5 descriptor lewat API: POST /api/wajah/daftar (Api\Wajah::daftar).
 */
class Wajah extends BaseController
{
    public function index()
    {
        $mid = $this->mahasiswaId();
        $mhs = $this->db->table('mahasiswa')->where('id', $mid)->get()->getRowArray();

        $rows = $this->db->table('wajah_mahasiswa')
            ->select('id, sampel_ke, status, tgl_daftar, foto_sampel')
            ->where('mahasiswa_id', $mid)
            ->orderBy('tgl_daftar', 'DESC')->orderBy('sampel_ke', 'ASC')
            ->get()->getResultArray();

        $per = ['disetujui' => [], 'menunggu' => [], 'ditolak' => []];
        foreach ($rows as $r) {
            $per[$r['status']][] = $r;
        }

        return view('mahasiswa/wajah', [
            'judul'     => 'Data Wajah',
            'mhs'       => $mhs,
            'disetujui' => $per['disetujui'],
            'menunggu'  => $per['menunggu'],
            'ditolak'   => $per['ditolak'],
        ]);
    }

    /** Persetujuan (consent) pemrosesan data wajah. */
    public function consent()
    {
        $pilihan = (string) $this->request->getPost('pilihan');
        if (! in_array($pilihan, ['setuju', 'menolak'], true)) {
            return redirect()->back()->with('error', 'Pilihan tidak valid.');
        }

        $mid = $this->mahasiswaId();
        if ($pilihan === 'menolak') {
            (new DataWajah($this->db))->hapusSemua($mid);
        }

        $this->db->table('mahasiswa')->where('id', $mid)->update([
            'consent_wajah' => $pilihan,
            'consent_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('mahasiswa/wajah'))->with(
            'sukses',
            $pilihan === 'setuju'
                ? 'Terima kasih. Silakan ambil 5 foto wajah dari berbagai sudut.'
                : 'Pilihan disimpan. Presensi Anda akan dicatat manual oleh dosen.'
        );
    }

    /** Tombol "Hapus data wajah saya". */
    public function hapus()
    {
        $mid    = $this->mahasiswaId();
        $jumlah = (new DataWajah($this->db))->hapusSemua($mid);

        $this->db->table('mahasiswa')->where('id', $mid)->update([
            'consent_wajah' => 'belum',
            'consent_at'    => null,
        ]);

        return redirect()->to(site_url('mahasiswa/wajah'))
            ->with('sukses', "Data wajah Anda sudah dihapus ({$jumlah} descriptor). Presensi wajah tidak bisa dipakai sampai Anda mendaftar lagi.");
    }
}
