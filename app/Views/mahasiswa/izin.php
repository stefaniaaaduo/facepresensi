<?php
/**
 * @var CodeIgniter\View\View $this
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Pengajuan Izin / Sakit</h1>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-envelope-plus"></i> Ajukan baru</div>
            <div class="card-body">
                <?php if (empty($sesi)): ?>
                    <p class="text-muted mb-0">Tidak ada pertemuan yang bisa diajukan izin (hanya pertemuan berstatus Alpa/belum presensi).</p>
                <?php else: ?>
                    <form method="post" action="<?= site_url('mahasiswa/izin') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="sesi_id">Pertemuan</label>
                            <select class="form-select" name="sesi_id" id="sesi_id" required>
                                <?php foreach ($sesi as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= ((int) old('sesi_id', $pilih) === (int) $s['id']) ? 'selected' : '' ?>>
                                        <?= esc($s['mk']) ?> · ke-<?= (int) $s['pertemuan_ke'] ?> · <?= tgl_indo($s['dibuka'], false) ?>
                                        <?= $s['status_sesi'] === 'dibuka' ? '(sedang berlangsung)' : '' ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label d-block">Jenis</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="jenis" id="jIzin" value="izin" <?= old('jenis', 'izin') === 'izin' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="jIzin">Izin</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="jenis" id="jSakit" value="sakit" <?= old('jenis') === 'sakit' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="jSakit">Sakit</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="keterangan">Keterangan</label>
                            <textarea class="form-control" name="keterangan" id="keterangan" rows="2" maxlength="255" required><?= esc(old('keterangan')) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="bukti">Bukti (PDF/JPG, maks. 2 MB)</label>
                            <input class="form-control" type="file" name="bukti" id="bukti" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg" required>
                        </div>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Kirim pengajuan</button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Riwayat pengajuan</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Diajukan</th><th>Pertemuan</th><th>Jenis</th><th>Bukti</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($pengajuan as $p): ?>
                            <tr>
                                <td class="text-nowrap small"><?= tgl_indo($p['diajukan_at']) ?></td>
                                <td><?= esc($p['mk']) ?> <span class="text-muted small">ke-<?= (int) $p['pertemuan_ke'] ?></span>
                                    <div class="small text-muted"><?= esc($p['keterangan']) ?></div></td>
                                <td><?= ucfirst(esc($p['jenis'])) ?></td>
                                <td><a href="<?= site_url('izin/bukti/' . $p['id']) ?>" target="_blank" rel="noopener">Lihat</a></td>
                                <td><?= ['menunggu' => '<span class="badge bg-warning text-dark">Menunggu</span>', 'disetujui' => '<span class="badge bg-success">Disetujui</span>', 'ditolak' => '<span class="badge bg-danger">Ditolak</span>'][$p['status']] ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (empty($pengajuan)): ?>
                            <tr><td colspan="5" class="text-muted p-3">Belum ada pengajuan.</td></tr>
                        <?php endif ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
