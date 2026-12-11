<?php
/**
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Riwayat Kehadiran</h1>

<div class="row g-3 mb-4">
    <?php foreach ($perMk as $m): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card shadow-sm h-100 <?= $m['persen'] !== null && $m['persen'] < 75 ? 'border-danger' : '' ?>">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-semibold"><?= esc($m['mk']) ?></div>
                        <div class="small text-muted"><?= (int) $m['hadir'] ?> dari <?= (int) $m['total'] ?> pertemuan</div>
                    </div>
                    <div class="fs-5"><?= badge_persen($m['persen']) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Tanggal</th><th>Mata kuliah</th><th>Pertemuan</th><th>Status</th><th>Waktu presensi</th><th>Keterangan</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td class="text-nowrap"><?= tgl_indo($r['dibuka'], false) ?></td>
                        <td><?= esc($r['mk']) ?></td>
                        <td>Ke-<?= (int) $r['pertemuan_ke'] ?></td>
                        <td><?= badge_status($r['status']) ?></td>
                        <td><?= $r['status'] === 'alpa' ? '-' : date('H:i', strtotime($r['waktu'])) ?></td>
                        <td class="small text-muted">
                            <?= esc($r['alasan_koreksi'] ?? ($r['metode'] === 'wajah' ? 'Verifikasi wajah' : '')) ?>
                            <?= $r['status_izin'] ? '<div>Pengajuan izin: ' . esc($r['status_izin']) . '</div>' : '' ?>
                        </td>
                        <td class="text-end">
                            <?php if ($r['status'] === 'alpa' && ! $r['status_izin']): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= site_url('mahasiswa/izin?sesi=' . $r['sesi_id']) ?>">Ajukan izin</a>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($riwayat)): ?>
                    <tr><td colspan="7" class="text-muted p-3">Belum ada riwayat presensi.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
