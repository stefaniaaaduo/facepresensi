<?php
/**
 * F03 - Persetujuan pendaftaran wajah.
 *
 * @var CodeIgniter\View\View $this
 */

use App\Libraries\DataWajah;

?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-1">Persetujuan Pendaftaran Wajah</h1>
<p class="text-muted">Periksa foto sampel, lalu setujui atau tolak. Setelah diproses, foto sampel otomatis dihapus dan yang disimpan hanya descriptor.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card stat-card shadow-sm"><div class="card-body">
        <div class="small text-muted">Menunggu</div><div class="fs-4 fw-bold text-warning"><?= count($pending) ?></div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card shadow-sm"><div class="card-body">
        <div class="small text-muted">Wajah terdaftar</div><div class="fs-4 fw-bold text-success"><?= (int) $ringkas['terdaftar'] ?>/<?= (int) $ringkas['total'] ?></div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card shadow-sm"><div class="card-body">
        <div class="small text-muted">Belum memberi persetujuan</div><div class="fs-4 fw-bold"><?= (int) $ringkas['belum'] ?></div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card shadow-sm"><div class="card-body">
        <div class="small text-muted">Menolak (presensi manual)</div><div class="fs-4 fw-bold text-secondary"><?= (int) $ringkas['menolak'] ?></div>
    </div></div></div>
</div>

<?php if (empty($pending)): ?>
    <div class="alert alert-light border">Tidak ada pendaftaran wajah yang menunggu persetujuan.</div>
<?php endif ?>

<?php foreach ($pending as $p): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <div class="fw-semibold"><?= esc($p['nama']) ?> <span class="text-muted">· <?= esc($p['nim']) ?> · <?= esc($p['kelas']) ?></span></div>
                    <div class="small text-muted">
                        Didaftarkan <?= tgl_indo($p['tgl_daftar']) ?>
                        <?= (int) $p['lama'] > 0 ? '· <span class="badge bg-info text-dark">Pendaftaran ulang</span>' : '' ?>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-start">
                    <form method="post" action="<?= site_url('admin/wajah/setujui/' . $p['mahasiswa_id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-check-lg"></i> Setujui</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/wajah/tolak/' . $p['mahasiswa_id']) ?>"
                          onsubmit="return confirm('Tolak pendaftaran wajah ini?')">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-x-lg"></i> Tolak</button>
                    </form>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 my-3">
                <?php foreach ($p['sampel'] as $s): ?>
                    <?php if ($s['foto_sampel']): ?>
                        <img src="<?= site_url('wajah/foto/' . $s['id']) ?>" class="sampel-thumb border" alt="Sampel <?= (int) $s['sampel_ke'] ?>"
                             onerror="this.replaceWith(Object.assign(document.createElement('div'), {className: 'sampel-thumb sampel-kosong border bg-light d-flex align-items-center justify-content-center small text-muted text-center', textContent: 'tanpa foto'}))">
                    <?php else: ?>
                        <div class="sampel-thumb sampel-kosong border bg-light d-flex align-items-center justify-content-center small text-muted text-center">tanpa foto</div>
                    <?php endif ?>
                <?php endforeach ?>
            </div>

            <div class="small">
                Konsistensi 5 sampel (jarak terbesar antar sampel):
                <strong><?= number_format($p['konsistensi'], 3) ?></strong>
                <?= $p['konsistensi'] <= DataWajah::AMBANG_KONSISTEN
                    ? '<span class="badge bg-success">konsisten</span>'
                    : '<span class="badge bg-danger">tidak konsisten</span>' ?>
            </div>
            <?php if ($p['mirip']): ?>
                <div class="alert alert-danger small mt-2 mb-0">
                    <i class="bi bi-exclamation-octagon"></i>
                    Wajah ini sangat mirip dengan wajah terdaftar milik <strong><?= esc($p['mirip']['nama']) ?></strong>
                    (<?= esc($p['mirip']['nim']) ?>), jarak <?= number_format($p['mirip']['jarak'], 3) ?>. Periksa kemungkinan titip absen.
                </div>
            <?php endif ?>
        </div>
    </div>
<?php endforeach ?>

<?= $this->endSection() ?>
