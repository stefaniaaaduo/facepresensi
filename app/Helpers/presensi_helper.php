<?php

/**
 * Fungsi bantu FacePresensi. Dimuat otomatis lewat BaseController::$helpers.
 */

if (! function_exists('jarak_euclidean')) {
    /**
     * Jarak Euclidean antara dua descriptor wajah (128 angka).
     * Dihitung di SERVER supaya hasil "cocok" tidak bisa dipalsukan dari browser.
     */
    function jarak_euclidean(array $a, array $b): float
    {
        if (count($a) !== 128 || count($b) !== 128) {
            return INF;
        }

        $jumlah = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $selisih = (float) $a[$i] - (float) $b[$i];
            $jumlah += $selisih * $selisih;
        }

        return sqrt($jumlah);
    }
}

if (! function_exists('descriptor_valid')) {
    /** Descriptor harus array berisi tepat 128 angka berhingga. */
    function descriptor_valid($d): bool
    {
        if (! is_array($d) || count($d) !== 128) {
            return false;
        }
        foreach ($d as $v) {
            if (! is_int($v) && ! is_float($v)) {
                return false;
            }
            if (! is_finite((float) $v) || abs((float) $v) > 10) {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('kode_sesi')) {
    /**
     * Kode sesi 6 digit yang berganti tiap 60 detik (mirip TOTP).
     * kode = HMAC-SHA256(kode_rahasia, nomor_menit) -> diambil 6 digit.
     *
     * @param int $geser 0 = menit ini, -1 = menit sebelumnya (toleransi pergantian)
     */
    function kode_sesi(string $rahasia, int $geser = 0, ?int $waktu = null): string
    {
        $menit = intdiv($waktu ?? time(), 60) + $geser;
        $hash  = hash_hmac('sha256', (string) $menit, $rahasia);
        $angka = hexdec(substr($hash, 0, 8)) % 1000000;

        return str_pad((string) $angka, 6, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('kode_sesi_valid')) {
    /** Terima kode menit ini atau menit sebelumnya. */
    function kode_sesi_valid(string $rahasia, string $kode): bool
    {
        $kode = trim($kode);

        return hash_equals(kode_sesi($rahasia), $kode)
            || hash_equals(kode_sesi($rahasia, -1), $kode);
    }
}

if (! function_exists('sisa_detik_kode')) {
    /** Berapa detik lagi kode sesi berganti. */
    function sisa_detik_kode(?int $waktu = null): int
    {
        return 60 - (($waktu ?? time()) % 60);
    }
}

if (! function_exists('badge_status')) {
    /** Badge Bootstrap untuk status kehadiran. */
    function badge_status(?string $status): string
    {
        $warna = [
            'hadir'     => 'success',
            'terlambat' => 'warning text-dark',
            'izin'      => 'info text-dark',
            'sakit'     => 'primary',
            'alpa'      => 'danger',
        ];
        $s = (string) $status;

        return '<span class="badge bg-' . ($warna[$s] ?? 'secondary') . '">' . esc(ucfirst($s ?: '-')) . '</span>';
    }
}

if (! function_exists('badge_persen')) {
    /** Badge persentase kehadiran; merah jika < 75% (syarat UAS). */
    function badge_persen($persen): string
    {
        if ($persen === null) {
            return '<span class="badge bg-secondary">-</span>';
        }
        $p     = (float) $persen;
        $warna = $p < 75 ? 'danger' : ($p < 85 ? 'warning text-dark' : 'success');

        return '<span class="badge bg-' . $warna . '">' . number_format($p, 1, ',', '.') . '%</span>';
    }
}

if (! function_exists('tgl_indo')) {
    /** 2026-09-07 08:00:00 -> 07 Sep 2026 08:00 */
    function tgl_indo(?string $datetime, bool $jam = true): string
    {
        if (empty($datetime)) {
            return '-';
        }
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t     = strtotime($datetime);
        $hasil = date('d', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);

        return $jam ? $hasil . ' ' . date('H:i', $t) : $hasil;
    }
}

if (! function_exists('label_peran')) {
    function label_peran(?string $role): string
    {
        return [
            'admin'     => 'Admin Akademik',
            'kaprodi'   => 'Kaprodi',
            'dosen'     => 'Dosen',
            'mahasiswa' => 'Mahasiswa',
        ][$role] ?? '-';
    }
}
