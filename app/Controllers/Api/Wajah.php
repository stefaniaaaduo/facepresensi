<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\DataWajah;
use Throwable;

/**
 * POST /api/wajah/daftar
 * Body JSON: { "descriptors": [[128 angka] x5], "foto": ["data:image/jpeg;base64,..." x5] }
 */
class Wajah extends BaseController
{
    public function daftar()
    {
        $mid = $this->mahasiswaId();
        $mhs = $this->db->table('mahasiswa')->where('id', $mid)->get()->getRowArray();

        if (! $mhs || $mhs['consent_wajah'] !== 'setuju') {
            return $this->json(['ok' => false, 'pesan' => 'Setujui dulu pernyataan pemrosesan data wajah.'], 403);
        }

        try {
            $input = $this->request->getJSON(true);
        } catch (Throwable $e) {
            $input = null;
        }
        $descriptors = $input['descriptors'] ?? null;
        $fotos       = $input['foto'] ?? [];

        if (! is_array($descriptors) || count($descriptors) !== 5) {
            return $this->json(['ok' => false, 'pesan' => 'Harus mengirim tepat 5 sampel wajah.'], 422);
        }
        foreach ($descriptors as $d) {
            if (! descriptor_valid($d)) {
                return $this->json(['ok' => false, 'pesan' => 'Format descriptor wajah tidak valid.'], 422);
            }
        }

        // Kelima sampel harus wajah yang sama
        $konsistensi = DataWajah::jarakTerbesarAntarSampel($descriptors);
        if ($konsistensi > DataWajah::AMBANG_KONSISTEN) {
            return $this->json([
                'ok'    => false,
                'pesan' => 'Sampel tidak konsisten (sepertinya bukan wajah yang sama). Ulangi pengambilan sampel.',
            ], 422);
        }

        // Validasi foto sampel (opsional, untuk diperiksa admin)
        $fotoBiner = [];
        if (is_array($fotos) && count($fotos) === 5) {
            foreach ($fotos as $f) {
                if (! is_string($f) || ! preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $f, $m)) {
                    return $this->json(['ok' => false, 'pesan' => 'Format foto sampel tidak valid.'], 422);
                }
                $biner = base64_decode($m[1], true);
                if ($biner === false || strlen($biner) > 200 * 1024 || @getimagesizefromstring($biner) === false) {
                    return $this->json(['ok' => false, 'pesan' => 'Foto sampel rusak atau terlalu besar.'], 422);
                }
                $fotoBiner[] = $biner;
            }
        }

        $data = new DataWajah($this->db);

        // Hapus pendaftaran lama yang masih menunggu / ditolak (diganti yang baru)
        $lama = $this->db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mid)->whereIn('status', ['menunggu', 'ditolak'])
            ->get()->getResultArray();
        $data->hapusFileFoto($lama);

        $sekarang = date('Y-m-d H:i:s');
        $folder   = DataWajah::folderFoto();

        $this->db->transStart();
        $this->db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mid)->whereIn('status', ['menunggu', 'ditolak'])->delete();

        foreach ($descriptors as $i => $d) {
            $namaFoto = null;
            if (isset($fotoBiner[$i])) {
                $namaFoto = $mhs['nim'] . '_' . time() . '_' . ($i + 1) . '_' . bin2hex(random_bytes(4)) . '.jpg';
                file_put_contents($folder . $namaFoto, $fotoBiner[$i]);
            }
            $this->db->table('wajah_mahasiswa')->insert([
                'mahasiswa_id' => $mid,
                'sampel_ke'    => $i + 1,
                'descriptor'   => json_encode(array_map('floatval', $d)),
                'foto_sampel'  => $namaFoto,
                'status'       => 'menunggu',
                'tgl_daftar'   => $sekarang,
            ]);
        }
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->json(['ok' => false, 'pesan' => 'Gagal menyimpan data wajah. Coba lagi.'], 500);
        }

        return $this->json([
            'ok'    => true,
            'pesan' => 'Pendaftaran wajah terkirim. Tunggu persetujuan admin akademik.',
        ]);
    }
}
