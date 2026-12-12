<?php
/**
 * Rekap kehadiran (format cetak / PDF).
 *
 * @var array  $rows
 * @var string $periode
 * @var bool   $pdf
 */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Kehadiran</title>
    <?= view('laporan/_cetak_css') ?>
</head>
<body>
<?php if (! $pdf): ?>
    <div class="tombol">
        <a href="<?= site_url('laporan') ?>">&larr; Kembali</a>
        <button type="button" onclick="window.print()">Cetak</button>
    </div>
<?php endif ?>

<div class="kop">
    <h1>REKAP KEHADIRAN MAHASISWA</h1>
    <div>Politeknik Negeri Medan · Periode <?= esc($periode) ?></div>
</div>

<table class="data">
    <thead>
    <tr><th>No</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Kelas</th><th>Mata kuliah</th>
        <th>H</th><th>T</th><th>I</th><th>S</th><th>A</th><th>Pert.</th><th>%</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr class="<?= $r['persen'] < 75 ? 'merah' : '' ?>">
            <td class="c"><?= $i + 1 ?></td>
            <td><?= esc($r['nim']) ?></td>
            <td><?= esc($r['nama']) ?></td>
            <td class="c"><?= esc($r['prodi']) ?></td>
            <td class="c"><?= esc($r['kelas']) ?></td>
            <td><?= esc($r['mk']) ?></td>
            <td class="c"><?= (int) $r['hadir'] ?></td>
            <td class="c"><?= (int) $r['terlambat'] ?></td>
            <td class="c"><?= (int) $r['izin'] ?></td>
            <td class="c"><?= (int) $r['sakit'] ?></td>
            <td class="c"><?= (int) $r['alpa'] ?></td>
            <td class="c"><?= (int) $r['total'] ?></td>
            <td class="r"><?= number_format((float) $r['persen'], 1, ',', '') ?></td>
        </tr>
    <?php endforeach ?>
    <?php if (! $rows): ?>
        <tr><td colspan="13" class="c">Tidak ada data.</td></tr>
    <?php endif ?>
    </tbody>
</table>
<div class="ket">H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpa. Baris berwarna: kehadiran di bawah 75%.
    Dicetak <?= tgl_indo(date('Y-m-d H:i:s')) ?>.</div>

<?php if (! $pdf && service('request')->getGet('cetak')): ?>
    <script>window.addEventListener('load', () => window.print());</script>
<?php endif ?>
</body>
</html>
