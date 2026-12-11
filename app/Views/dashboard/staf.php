<?php
/**
 * Dashboard admin akademik & kaprodi (F09, F10).
 *
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Dashboard</h1>
        <div class="text-muted"><?= $prodi ? 'Program studi ' . esc($prodi['nama']) . ' (read-only)' : 'Seluruh program studi' ?></div>
    </div>
    <div class="text-muted small"><i class="bi bi-calendar3"></i> <?= tgl_indo(date('Y-m-d H:i:s')) ?></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Sesi berlangsung</div>
            <div class="fs-3 fw-bold text-success"><?= count($sesiAktif) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Hadir hari ini</div>
            <div class="fs-3 fw-bold text-primary"><?= $hadirHariIni ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Total mahasiswa</div>
            <div class="fs-3 fw-bold"><?= $totalMahasiswa ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card shadow-sm"><div class="card-body">
            <div class="text-muted small">Wajah menunggu persetujuan</div>
            <div class="fs-3 fw-bold text-warning"><?= $wajahMenunggu ?></div>
            <?php if (session('role') === 'admin' && $wajahMenunggu > 0): ?>
                <a href="<?= site_url('admin/wajah') ?>" class="small">Periksa sekarang</a>
            <?php endif ?>
        </div></div>
    </div>
</div>

<div class="mb-3"><?= view('partials/sesi_aktif', ['sesiAktif' => $sesiAktif]) ?></div>

<div class="row g-3">
    <div class="col-lg-5"><?= view('partials/grafik', ['grafik' => $grafik]) ?></div>
    <div class="col-lg-7"><?= view('partials/berisiko', ['berisiko' => $berisiko]) ?></div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>FP.grafikMingguan('grafikMingguan');</script>
<?= $this->endSection() ?>
