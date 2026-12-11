<?php

namespace App\Controllers\Dosen;

use App\Controllers\BaseController;
use App\Libraries\SesiPresensi;

/**
 * F04 - Dosen membuka/menutup sesi, menampilkan kode sesi.
 * F06 - Koreksi status manual oleh dosen (tercatat di log_koreksi beserta alasannya).
 * F08 - Rekap per pertemuan.
 */
class Sesi extends BaseController
{
    private function lib(): SesiPresensi
    {
        return new SesiPresensi($this->db);
    }

    /** Sesi milik dosen yang login, atau null. */
    private function milikSaya(int $id): ?array
    {
        $sesi = $this->lib()->ambil($id);

        return ($sesi && (int) $sesi['dosen_id'] === $this->dosenId()) ? $sesi : null;
    }

    public function buka(int $jadwalId)
    {
        $jadwal = $this->db->table('jadwal')->where(['id' => $jadwalId, 'dosen_id' => $this->dosenId()])->get()->getRowArray();
        if (! $jadwal) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Jadwal tidak ditemukan atau bukan milik Anda.');
        }

        $this->lib()->tutupKedaluwarsa();
        $id = $this->lib()->buka($jadwal);

        return redirect()->to(site_url('dosen/sesi/' . $id))->with('sukses', 'Sesi presensi dibuka. Tampilkan kode di layar kelas.');
    }

    public function show(int $id)
    {
        $this->lib()->tutupKedaluwarsa();
        $sesi = $this->milikSaya($id);
        if (! $sesi) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sesi tidak ditemukan atau bukan milik Anda.');
        }

        $rekap = $this->lib()->rekap($id);

        return view('dosen/sesi', [
            'judul'  => 'Sesi ' . $sesi['mk'] . ' · Pertemuan ' . $sesi['pertemuan_ke'],
            'sesi'   => $sesi,
            'rekap'  => $rekap,
            'jumlah' => SesiPresensi::hitung($rekap),
            'acuan'  => SesiPresensi::waktuAcuan($sesi),
        ]);
    }

    public function tutup(int $id)
    {
        $sesi = $this->milikSaya($id);
        if (! $sesi) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sesi tidak ditemukan atau bukan milik Anda.');
        }

        $this->lib()->tutup($id);

        return redirect()->to(site_url('dosen/sesi/' . $id))
            ->with('sukses', 'Sesi ditutup. Mahasiswa yang belum presensi otomatis tercatat Alpa.');
    }

    /** F06 - koreksi manual: izin, sakit, hadir manual (mis. gagal verifikasi 3x), dst. */
    public function koreksi(int $id)
    {
        $sesi = $this->milikSaya($id);
        if (! $sesi) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sesi tidak ditemukan atau bukan milik Anda.');
        }

        $rules = [
            'mahasiswa_id' => 'required|is_natural_no_zero',
            'status'       => 'required|in_list[hadir,terlambat,izin,sakit,alpa]',
            'alasan'       => 'required|min_length[5]|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $mid    = (int) $this->request->getPost('mahasiswa_id');
        $status = (string) $this->request->getPost('status');
        $alasan = trim((string) $this->request->getPost('alasan'));

        $mhs = $this->db->table('mahasiswa')->where(['id' => $mid, 'kelas_id' => $sesi['kelas_id']])->get()->getRowArray();
        if (! $mhs) {
            return redirect()->back()->with('error', 'Mahasiswa bukan peserta kelas ini.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $lama     = $this->db->table('presensi')->where(['sesi_id' => $id, 'mahasiswa_id' => $mid])->get()->getRowArray();

        $this->db->transStart();
        if ($lama) {
            $this->db->table('presensi')->where('id', $lama['id'])->update([
                'status'         => $status,
                'metode'         => 'manual',
                'alasan_koreksi' => $alasan,
            ]);
            $presensiId = (int) $lama['id'];
            $statusLama = $lama['status'];
        } else {
            $this->db->table('presensi')->insert([
                'sesi_id'        => $id,
                'mahasiswa_id'   => $mid,
                'status'         => $status,
                'waktu'          => $sekarang,
                'jarak_wajah'    => null,
                'metode'         => 'manual',
                'alasan_koreksi' => $alasan,
            ]);
            $presensiId = (int) $this->db->insertID();
            $statusLama = 'alpa'; // belum tercatat = dianggap Alpa
        }
        $this->db->table('log_koreksi')->insert([
            'presensi_id' => $presensiId,
            'dosen_id'    => $this->dosenId(),
            'status_lama' => $statusLama,
            'status_baru' => $status,
            'alasan'      => $alasan,
            'waktu'       => $sekarang,
        ]);
        $this->db->transComplete();

        return redirect()->to(site_url('dosen/sesi/' . $id))
            ->with('sukses', "Status {$mhs['nama']} diubah menjadi " . ucfirst($status) . '.');
    }
}
