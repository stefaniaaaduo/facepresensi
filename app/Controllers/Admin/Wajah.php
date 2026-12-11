<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DataWajah;

/**
 * F03 - Persetujuan pendaftaran wajah oleh admin akademik.
 */
class Wajah extends BaseController
{
    public function index()
    {
        $pending = $this->db->query(
            "SELECT w.mahasiswa_id, m.nim, m.nama, k.nama AS kelas, MAX(w.tgl_daftar) AS tgl_daftar,
                    (SELECT COUNT(*) FROM wajah_mahasiswa w2 WHERE w2.mahasiswa_id = w.mahasiswa_id AND w2.status = 'disetujui') AS lama
               FROM wajah_mahasiswa w
               JOIN mahasiswa m ON m.id = w.mahasiswa_id
               JOIN kelas k ON k.id = m.kelas_id
              WHERE w.status = 'menunggu'
              GROUP BY w.mahasiswa_id, m.nim, m.nama, k.nama
              ORDER BY tgl_daftar ASC"
        )->getResultArray();

        // Semua descriptor yang sudah disetujui (untuk cek kemiripan dengan mahasiswa lain)
        $disetujui = $this->db->query(
            "SELECT w.mahasiswa_id, w.descriptor, m.nim, m.nama
               FROM wajah_mahasiswa w JOIN mahasiswa m ON m.id = w.mahasiswa_id
              WHERE w.status = 'disetujui'"
        )->getResultArray();

        foreach ($pending as &$p) {
            $sampel = $this->db->table('wajah_mahasiswa')
                ->select('id, sampel_ke, descriptor, foto_sampel')
                ->where(['mahasiswa_id' => $p['mahasiswa_id'], 'status' => 'menunggu'])
                ->orderBy('sampel_ke')->get()->getResultArray();

            $desc             = array_map(static fn ($s) => json_decode($s['descriptor'], true), $sampel);
            $p['sampel']      = $sampel;
            $p['konsistensi'] = DataWajah::jarakTerbesarAntarSampel($desc);

            // Wajah ini mirip wajah mahasiswa LAIN? (indikasi titip absen)
            $p['mirip'] = null;
            $minJarak   = INF;
            foreach ($disetujui as $d) {
                if ((int) $d['mahasiswa_id'] === (int) $p['mahasiswa_id']) {
                    continue;
                }
                $dd = json_decode($d['descriptor'], true);
                foreach ($desc as $x) {
                    $j = jarak_euclidean($x, $dd);
                    if ($j < $minJarak) {
                        $minJarak   = $j;
                        $p['mirip'] = ['nim' => $d['nim'], 'nama' => $d['nama'], 'jarak' => $j];
                    }
                }
            }
            if ($minJarak >= DataWajah::AMBANG_MIRIP_LAIN) {
                $p['mirip'] = null;
            }
        }
        unset($p);

        $ringkas = $this->db->query(
            "SELECT
                SUM(m.consent_wajah = 'menolak') AS menolak,
                SUM(m.consent_wajah = 'belum') AS belum,
                SUM(EXISTS (SELECT 1 FROM wajah_mahasiswa w WHERE w.mahasiswa_id = m.id AND w.status = 'disetujui')) AS terdaftar,
                COUNT(*) AS total
               FROM mahasiswa m"
        )->getRowArray();

        return view('admin/wajah', [
            'judul'   => 'Persetujuan Wajah',
            'pending' => $pending,
            'ringkas' => $ringkas,
        ]);
    }

    public function setujui(int $mahasiswaId)
    {
        $menunggu = $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'menunggu'])->get()->getResultArray();
        if (empty($menunggu)) {
            return redirect()->back()->with('error', 'Tidak ada pendaftaran yang menunggu untuk mahasiswa ini.');
        }

        $this->db->transStart();
        // Descriptor lama diganti yang baru
        $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'disetujui'])->delete();
        $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'menunggu'])
            ->update(['status' => 'disetujui', 'foto_sampel' => null]);
        $this->db->transComplete();

        if ($this->db->transStatus()) {
            // Foto sampel dihapus setelah disetujui; yang disimpan hanya descriptor
            (new DataWajah($this->db))->hapusFileFoto($menunggu);
        }

        return redirect()->to(site_url('admin/wajah'))->with('sukses', 'Pendaftaran wajah disetujui. Foto sampel sudah dihapus.');
    }

    public function tolak(int $mahasiswaId)
    {
        $menunggu = $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'menunggu'])->get()->getResultArray();

        $this->db->table('wajah_mahasiswa')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'menunggu'])
            ->update(['status' => 'ditolak', 'foto_sampel' => null]);

        (new DataWajah($this->db))->hapusFileFoto($menunggu);

        return redirect()->to(site_url('admin/wajah'))->with('sukses', 'Pendaftaran wajah ditolak. Mahasiswa dapat mendaftar ulang.');
    }
}
