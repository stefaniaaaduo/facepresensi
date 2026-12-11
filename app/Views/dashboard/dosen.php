<?php
/**
 * Dashboard dosen (F09, F10).
 *
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Dashboard Dosen</h1>
        <div class="text-muted"><?= esc(session('nama')) ?></div>
    </div>
    <div class="text-muted small"><i class="bi bi-calendar3"></i> <?= tgl_indo(date('Y-m-d H:i:s')) ?></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Sesi berlangsung</div>
            <div class="fs-3 fw-bold text-success"><?= count($sesiAktif) ?></div>
        </div></div>
    </div>
    <div class="col-4">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Hadir hari ini</div>
            <div class="fs-3 fw-bold text-primary"><?= $hadirHariIni ?></div>
        </div></div>
    </div>
    <div class="col-4">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Izin menunggu</div>
            <div class="fs-3 fw-bold text-warning"><?= $izinMenunggu ?></div>
            <?php if ($izinMenunggu > 0): ?><a href="<?= site_url('dosen/izin') ?>" class="small">Periksa</a><?php endif ?>
        </div></div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-calendar-week"></i> Jadwal mengajar</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Hari</th><th>Jam</th><th>Mata kuliah</th><th>Kelas</th><th>Ruang</th><th class="text-center">Pertemuan</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($jadwal as $j): ?>
                    <tr>
                        <td><?= esc($j['hari']) ?></td>
                        <td class="text-nowrap"><?= substr($j['jam_mulai'], 0, 5) ?>–<?= substr($j['jam_selesai'], 0, 5) ?></td>
                        <td><span class="text-muted small"><?= esc($j['kode']) ?></span> <?= esc($j['mk']) ?></td>
                        <td><?= esc($j['kelas']) ?></td>
                        <td><?= esc($j['ruang']) ?></td>
                        <td class="text-center"><?= (int) $j['jumlah_pertemuan'] ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($j['sesi_dibuka']): ?>
                                <a href="<?= site_url('dosen/sesi/' . $j['sesi_dibuka']) ?>" class="btn btn-sm btn-success">
                                    <i class="bi bi-broadcast"></i> Sesi berjalan
                                </a>
                            <?php else: ?>
                                <form action="<?= site_url('dosen/sesi/buka/' . $j['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-primary" type="submit"
                                            onclick="return confirm('Buka sesi presensi pertemuan ke-<?= (int) $j['jumlah_pertemuan'] + 1 ?>?')">
                                        <i class="bi bi-play-fill"></i> Buka sesi
                                    </button>
                                </form>
                            <?php endif ?>
                            <a href="<?= site_url('laporan/jadwal/' . $j['id']) ?>" class="btn btn-sm btn-outline-secondary">Rekap</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($jadwal)): ?>
                    <tr><td colspan="7" class="text-muted">Belum ada jadwal mengajar.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5"><?= view('partials/grafik', ['grafik' => $grafik]) ?></div>
    <div class="col-lg-7"><?= view('partials/berisiko', ['berisiko' => $berisiko]) ?></div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>FP.grafikMingguan('grafikMingguan');</script>
<?= $this->endSection() ?>
