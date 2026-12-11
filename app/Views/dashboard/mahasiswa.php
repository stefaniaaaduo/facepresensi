<?php
/**
 * Dashboard mahasiswa: persentase kehadiran per mata kuliah + peringatan < 75% (F09).
 *
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-3">
    <h1 class="h4 mb-0">Halo, <?= esc($mhs['nama'] ?? session('nama')) ?></h1>
    <div class="text-muted">NIM <?= esc($mhs['nim'] ?? '') ?></div>
</div>

<?php if ($adaBerisiko): ?>
    <div class="alert alert-danger d-flex gap-2 align-items-start">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Peringatan kehadiran.</strong>
            Ada mata kuliah dengan kehadiran di bawah 75%. Syarat mengikuti UAS adalah kehadiran minimal 75%.
            Segera hubungi dosen pengampu.
        </div>
    </div>
<?php endif ?>

<?php foreach ($sesiAktif as $s): ?>
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><i class="bi bi-broadcast"></i> Sesi presensi <strong><?= esc($s['mk']) ?></strong> (<?= esc($s['ruang']) ?>) sedang dibuka.</div>
        <a class="btn btn-success btn-sm" href="<?= site_url('mahasiswa/presensi') ?>"><i class="bi bi-camera"></i> Presensi sekarang</a>
    </div>
<?php endforeach ?>

<?php if ($mhs && $mhs['consent_wajah'] === 'menolak'): ?>
    <div class="alert alert-secondary">
        Anda memilih tidak mendaftarkan wajah. Presensi Anda dicatat manual oleh dosen.
        <a href="<?= site_url('mahasiswa/wajah') ?>">Ubah pilihan</a>
    </div>
<?php elseif ($statusWajah === null): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><i class="bi bi-person-bounding-box"></i> Anda belum mendaftarkan wajah. Daftarkan sekali agar bisa presensi lewat kamera.</div>
        <a class="btn btn-warning btn-sm" href="<?= site_url('mahasiswa/wajah') ?>">Daftarkan wajah</a>
    </div>
<?php elseif ($statusWajah === 'menunggu'): ?>
    <div class="alert alert-info"><i class="bi bi-hourglass-split"></i> Pendaftaran wajah Anda sedang menunggu persetujuan admin.</div>
<?php elseif ($statusWajah === 'ditolak'): ?>
    <div class="alert alert-warning">
        Pendaftaran wajah Anda ditolak admin. <a href="<?= site_url('mahasiswa/wajah') ?>">Daftar ulang</a>
    </div>
<?php endif ?>

<h2 class="h6 text-muted text-uppercase mt-4 mb-2">Kehadiran per mata kuliah</h2>
<div class="row g-3">
    <?php foreach ($rekap as $r): ?>
        <?php $p = (float) $r['persen']; ?>
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100 <?= $p < 75 ? 'border-danger' : '' ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?= esc($r['mk']) ?></div>
                            <div class="text-muted small"><?= esc($r['kode']) ?> · <?= esc($r['dosen']) ?></div>
                        </div>
                        <?= badge_persen($r['persen']) ?>
                    </div>
                    <div class="progress mt-3" role="progressbar" aria-valuenow="<?= $p ?>" aria-valuemin="0" aria-valuemax="100" style="height: 8px">
                        <div class="progress-bar <?= $p < 75 ? 'bg-danger' : 'bg-success' ?>" style="width: <?= $p ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mt-2">
                        <span>Hadir <?= (int) $r['hadir'] ?></span>
                        <span>Terlambat <?= (int) $r['terlambat'] ?></span>
                        <span>Izin/Sakit <?= (int) $r['izin_sakit'] ?></span>
                        <span>Alpa <?= (int) $r['alpa'] ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
    <?php if (empty($rekap)): ?>
        <div class="col-12"><p class="text-muted">Belum ada data presensi.</p></div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
