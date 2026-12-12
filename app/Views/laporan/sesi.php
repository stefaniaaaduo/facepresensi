<?php
/**
 * Rekap satu pertemuan (format cetak).
 *
 * @var array $sesi
 * @var array $rekap
 * @var array $jumlah
 */
$label = ['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pertemuan <?= (int) $sesi['pertemuan_ke'] ?> · <?= esc($sesi['mk']) ?></title>
    <?= view('laporan/_cetak_css') ?>
</head>
<body>
<div class="tombol">
    <a href="<?= site_url(session('role') === 'dosen' ? 'dosen/sesi/' . $sesi['id'] : 'laporan') ?>">&larr; Kembali</a>
    <button type="button" onclick="window.print()">Cetak</button>
</div>

<div class="kop">
    <h1>REKAP PRESENSI PERTEMUAN KE-<?= (int) $sesi['pertemuan_ke'] ?></h1>
    <div>Politeknik Negeri Medan</div>
</div>

<table class="info">
    <tr><td>Mata kuliah</td><td>: <?= esc($sesi['mk']) ?></td><td style="padding-left:30px">Kelas</td><td>: <?= esc($sesi['kelas']) ?></td></tr>
    <tr><td>Dosen</td><td>: <?= esc($sesi['dosen']) ?></td><td style="padding-left:30px">Dibuka</td><td>: <?= tgl_indo($sesi['dibuka']) ?></td></tr>
    <tr><td>Status sesi</td><td>: <?= $sesi['status'] === 'dibuka' ? 'Masih dibuka' : 'Ditutup ' . tgl_indo($sesi['ditutup']) ?></td><td></td><td></td></tr>
</table>

<p style="margin:8px 0 0">
    <?php foreach ($label as $k => $l): ?>
        <?= $l ?>: <strong><?= (int) $jumlah[$k] ?></strong> &nbsp;
    <?php endforeach ?>
    <?php if ($jumlah['belum']): ?>Belum presensi: <strong><?= (int) $jumlah['belum'] ?></strong><?php endif ?>
</p>

<table class="data">
    <thead><tr><th>No</th><th>NIM</th><th>Nama</th><th>Status</th><th>Waktu</th><th>Metode</th><th>Jarak wajah</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($rekap as $i => $r): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><?= esc($r['nim']) ?></td>
            <td><?= esc($r['nama']) ?></td>
            <td class="c"><?= $r['status'] ? $label[$r['status']] : '-' ?></td>
            <td class="c"><?= $r['waktu'] ? date('H:i:s', strtotime($r['waktu'])) : '-' ?></td>
            <td class="c"><?= esc($r['metode'] ?? '-') ?></td>
            <td class="c"><?= $r['jarak_wajah'] !== null ? number_format((float) $r['jarak_wajah'], 3) : '-' ?></td>
            <td><?= esc($r['alasan_koreksi'] ?? '') ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
</body>
</html>
