<?php
/**
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Pengajuan Izin / Sakit</h1>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Mahasiswa</th><th>Pertemuan</th><th>Jenis &amp; keterangan</th><th>Bukti</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= esc($r['nama']) ?><div class="small text-muted"><?= esc($r['nim']) ?> · <?= esc($r['kelas']) ?></div></td>
                        <td><?= esc($r['mk']) ?><div class="small text-muted">ke-<?= (int) $r['pertemuan_ke'] ?> · <?= tgl_indo($r['dibuka'], false) ?></div></td>
                        <td><strong><?= ucfirst(esc($r['jenis'])) ?></strong><div class="small"><?= esc($r['keterangan']) ?></div>
                            <div class="small text-muted">diajukan <?= tgl_indo($r['diajukan_at']) ?></div></td>
                        <td><a href="<?= site_url('izin/bukti/' . $r['id']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip"></i> Bukti</a></td>
                        <td><?= ['menunggu' => '<span class="badge bg-warning text-dark">Menunggu</span>', 'disetujui' => '<span class="badge bg-success">Disetujui</span>', 'ditolak' => '<span class="badge bg-danger">Ditolak</span>'][$r['status']] ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($r['status'] === 'menunggu'): ?>
                                <form method="post" action="<?= site_url('dosen/izin/' . $r['id'] . '/setujui') ?>" class="d-inline">
                                    <?= csrf_field() ?><button class="btn btn-sm btn-success" type="submit">Setujui</button>
                                </form>
                                <form method="post" action="<?= site_url('dosen/izin/' . $r['id'] . '/tolak') ?>" class="d-inline" onsubmit="return confirm('Tolak pengajuan ini?')">
                                    <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-muted p-3">Belum ada pengajuan izin.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
