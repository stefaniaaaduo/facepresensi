<?php
/**
 * Layout utama setelah login. Responsif (Bootstrap 5): menu di navbar,
 * otomatis jadi menu lipat (hamburger) di layar ponsel.
 *
 * @var CodeIgniter\View\View $this
 */
$role  = session('role');
$path  = trim(uri_string(), '/');
$aktif = static fn (string $prefix): string => ($path === $prefix || str_starts_with($path, $prefix . '/')) ? 'active' : '';

$menu = [
    'admin' => [
        ['dashboard', 'speedometer2', 'Dashboard'],
        ['admin/wajah', 'person-bounding-box', 'Persetujuan Wajah'],
        ['admin/master', 'database', 'Master Data'],
        ['laporan', 'file-earmark-bar-graph', 'Laporan'],
        ['log-percobaan', 'shield-check', 'Log Percobaan'],
    ],
    'kaprodi' => [
        ['dashboard', 'speedometer2', 'Dashboard'],
        ['laporan', 'file-earmark-bar-graph', 'Laporan'],
    ],
    'dosen' => [
        ['dashboard', 'speedometer2', 'Dashboard'],
        ['dosen/izin', 'envelope-paper', 'Pengajuan Izin'],
        ['laporan', 'file-earmark-bar-graph', 'Rekap'],
        ['log-percobaan', 'shield-check', 'Log Percobaan'],
    ],
    'mahasiswa' => [
        ['dashboard', 'speedometer2', 'Dashboard'],
        ['mahasiswa/presensi', 'camera', 'Presensi'],
        ['mahasiswa/wajah', 'person-bounding-box', 'Data Wajah'],
        ['mahasiswa/riwayat', 'clock-history', 'Riwayat'],
        ['mahasiswa/izin', 'envelope-paper', 'Ajukan Izin'],
    ],
][$role] ?? [];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <meta name="csrf-header" content="<?= csrf_header() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="base-url" content="<?= rtrim(site_url('/'), '/') ?>/">
    <title><?= esc($judul ?? 'FacePresensi') ?> · FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.3.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <?= $this->include('partials/pwa') ?>
    <?= $this->renderSection('head') ?>
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="<?= site_url('dashboard') ?>">
            <i class="bi bi-person-check-fill"></i> FacePresensi
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as [$url, $ikon, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $aktif($url) ?>" href="<?= site_url($url) ?>">
                            <i class="bi bi-<?= $ikon ?>"></i> <?= esc($label) ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="d-flex align-items-center gap-2 text-white">
                <button type="button" class="btn btn-sm btn-outline-light btn-pasang d-none" title="Pasang FacePresensi sebagai aplikasi"><i class="bi bi-download"></i> Pasang app</button>
                <div class="small text-lg-end lh-sm me-2">
                    <div class="fw-semibold"><?= esc(session('nama')) ?></div>
                    <div class="opacity-75"><?= esc(label_peran($role)) ?></div>
                </div>
                <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main class="container-xl py-4">
    <?= $this->include('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>

<footer class="text-center text-muted small pb-4">
    FacePresensi · Politeknik Negeri Medan · Proyek Akhir Pemrograman Web
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@2.3.8/js/dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.3.8/js/dataTables.bootstrap5.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
