<?php
/**
 * Daftar hadir per mata kuliah (format cetak). Dipakai juga sebagai sumber HTML untuk PDF (Dompdf),
 * jadi tidak memakai CSS/JS eksternal.
 *
 * @var array $jadwal
 * @var array $sesi
 * @var array $mhs
 * @var array $peta
 * @var bool  $pdf
 */
$kode = ['hadir' => 'H', 'terlambat' => 'T', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir <?= esc($jadwal['mk_kode'] . ' ' . $jadwal['kelas']) ?></title>
    <?= view('laporan/_cetak_css') ?>
</head>
<body>
<?php if (! $pdf): ?>
    <div class="tombol">
        <a href="<?= site_url('laporan') ?>">&larr; Kembali</a>
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="<?= site_url('laporan/jadwal/' . $jadwal['id'] . '/pdf') ?>" target="_blank">Unduh PDF</a>
        <a href="<?= site_url('laporan/jadwal/' . $jadwal['id'] . '/excel') ?>">Unduh Excel</a>
    </div>
<?php endif ?>

<div class="kop">
    <h1>DAFTAR HADIR MAHASISWA</h1>
    <div>Politeknik Negeri Medan · <?= esc($jadwal['prodi']) ?></div>
</div>

<table class="info">
    <tr><td>Mata kuliah</td><td>: <?= esc($jadwal['mk_kode'] . ' - ' . $jadwal['mk']) ?> (<?= (int) $jadwal['sks'] ?> SKS)</td>
        <td style="padding-left:30px">Kelas</td><td>: <?= esc($jadwal['kelas']) ?></td></tr>
    <tr><td>Dosen</td><td>: <?= esc($jadwal['dosen']) ?></td>
        <td style="padding-left:30px">Jadwal</td><td>: <?= esc($jadwal['hari']) ?>, <?= substr($jadwal['jam_mulai'], 0, 5) ?>–<?= substr($jadwal['jam_selesai'], 0, 5) ?> · <?= esc($jadwal['ruang']) ?></td></tr>
</table>

<table class="data">
    <thead>
    <tr>
        <th rowspan="2">No</th><th rowspan="2">NIM</th><th rowspan="2">Nama</th>
        <th colspan="<?= max(1, count($sesi)) ?>">Pertemuan</th>
        <th rowspan="2">H</th><th rowspan="2">T</th><th rowspan="2">I</th><th rowspan="2">S</th><th rowspan="2">A</th><th rowspan="2">%</th>
    </tr>
    <tr>
        <?php foreach ($sesi as $s): ?>
            <th class="c"><?= (int) $s['pertemuan_ke'] ?><br><span style="font-weight:normal;font-size:7pt"><?= date('d/m', strtotime($s['dibuka'])) ?></span></th>
        <?php endforeach ?>
        <?php if (! $sesi): ?><th>-</th><?php endif ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($mhs as $i => $m): ?>
        <tr class="<?= $m['persen'] !== null && $m['persen'] < 75 ? 'merah' : '' ?>">
            <td class="c"><?= $i + 1 ?></td>
            <td><?= esc($m['nim']) ?></td>
            <td><?= esc($m['nama']) ?></td>
            <?php foreach ($sesi as $s): ?>
                <td class="c"><?= $kode[$peta[$m['id']][$s['id']] ?? ''] ?? '' ?></td>
            <?php endforeach ?>
            <?php if (! $sesi): ?><td></td><?php endif ?>
            <?php foreach ($m['jumlah'] as $n): ?>
                <td class="c"><?= $n ?></td>
            <?php endforeach ?>
            <td class="r"><?= $m['persen'] === null ? '-' : number_format($m['persen'], 1, ',', '') ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
<div class="ket">Keterangan: H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpa. % = (Hadir + Terlambat) / pertemuan tercatat.
    Baris berwarna: kehadiran di bawah 75% (berisiko tidak boleh ikut UAS).</div>

<table class="ttd">
    <tr>
        <td></td>
        <td>Dicetak <?= tgl_indo(date('Y-m-d H:i:s'), false) ?><br>Dosen Pengampu,<br><br><br><br>
            <strong><?= esc($jadwal['dosen']) ?></strong><br>NIDN <?= esc($jadwal['nidn']) ?></td>
    </tr>
</table>

<?php if (! $pdf && service('request')->getGet('cetak')): ?>
    <script>window.addEventListener('load', () => window.print());</script>
<?php endif ?>
</body>
</html>
