<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pengelolaan data biometrik wajah sesuai UU No. 27/2022 (PDP):
 * - foto sampel hanya disimpan sementara (untuk diperiksa admin), lalu dihapus saat disetujui/ditolak
 * - yang disimpan permanen hanya descriptor (128 angka)
 * - mahasiswa bisa menghapus seluruh data wajahnya
 */
class DataWajah
{
    public const AMBANG_COCOK      = 0.5;  // jarak < 0,5 = cocok (ketentuan kasus)
    public const AMBANG_KONSISTEN  = 0.6;  // 5 sampel pendaftaran harus saling mirip
    public const AMBANG_MIRIP_LAIN = 0.45; // peringatan: mirip wajah mahasiswa lain

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function folderFoto(): string
    {
        $dir = WRITEPATH . 'uploads/wajah/';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /** Path aman (tanpa path traversal) dari nilai kolom foto_sampel. */
    public static function pathFoto(?string $foto): ?string
    {
        if (empty($foto)) {
            return null;
        }

        return self::folderFoto() . basename($foto);
    }

    /** Hapus file foto dari daftar baris wajah_mahasiswa. */
    public function hapusFileFoto(array $rows): void
    {
        foreach ($rows as $r) {
            $path = self::pathFoto($r['foto_sampel'] ?? null);
            if ($path && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /** Hapus SEMUA data wajah seorang mahasiswa (descriptor + foto). */
    public function hapusSemua(int $mahasiswaId): int
    {
        $rows = $this->db->table('wajah_mahasiswa')->where('mahasiswa_id', $mahasiswaId)->get()->getResultArray();
        $this->hapusFileFoto($rows);
        $this->db->table('wajah_mahasiswa')->where('mahasiswa_id', $mahasiswaId)->delete();

        return count($rows);
    }

    /** Descriptor yang sudah disetujui milik satu mahasiswa. */
    public function descriptorDisetujui(int $mahasiswaId): array
    {
        $rows = $this->db->table('wajah_mahasiswa')->select('descriptor')
            ->where(['mahasiswa_id' => $mahasiswaId, 'status' => 'disetujui'])
            ->get()->getResultArray();

        return array_values(array_filter(array_map(
            static fn ($r) => json_decode($r['descriptor'], true),
            $rows
        ), 'is_array'));
    }

    /** Jarak terkecil antara satu descriptor dan sekumpulan descriptor. */
    public static function jarakTerkecil(array $descriptor, array $kumpulan): float
    {
        $min = INF;
        foreach ($kumpulan as $d) {
            $min = min($min, jarak_euclidean($descriptor, $d));
        }

        return $min;
    }

    /** Jarak terbesar antar sampel (ukuran konsistensi 5 sampel). */
    public static function jarakTerbesarAntarSampel(array $kumpulan): float
    {
        $max = 0.0;
        $n   = count($kumpulan);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $max = max($max, jarak_euclidean($kumpulan[$i], $kumpulan[$j]));
            }
        }

        return $max;
    }
}
