<?php
/**
 * @var CodeIgniter\View\View $this
 */
$qs   = http_build_query(array_filter($f));
$role = session('role');
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Laporan Kehadiran</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-success btn-sm" href="<?= site_url('laporan/excel') . ($qs ? '?' . $qs : '') ?>">
            <i class="bi bi-file-earmark-excel"></i> Ekspor <?= $excelOk ? 'Excel' : 'CSV' ?>
        </a>
        <a class="btn btn-danger btn-sm" target="_blank" href="<?= site_url('laporan/pdf') . ($qs ? '?' . $qs : '') ?>">
            <i class="bi bi-file-earmark-pdf"></i> PDF / Cetak
        </a>
    </div>
</div>

<form class="card shadow-sm mb-3" method="get" action="<?= site_url('laporan') ?>">
    <div class="card-body row g-2 align-items-end">
        <?php if ($role === 'admin'): ?>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="prodi">Prodi</label>
                <select class="form-select form-select-sm" name="prodi" id="prodi">
                    <option value="">Semua</option>
                    <?php foreach ($opsi['prodi'] as $o): ?>
                        <option value="<?= $o['id'] ?>" <?= $f['prodi'] == $o['id'] ? 'selected' : '' ?>><?= esc($o['kode']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1" for="kelas">Kelas</label>
            <select class="form-select form-select-sm" name="kelas" id="kelas">
                <option value="">Semua</option>
                <?php foreach ($opsi['kelas'] as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $f['kelas'] == $o['id'] ? 'selected' : '' ?>><?= esc($o['nama']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small mb-1" for="jadwal">Mata kuliah</label>
            <select class="form-select form-select-sm" name="jadwal" id="jadwal">
                <option value="">Semua</option>
                <?php foreach ($opsi['jadwal'] as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= $f['jadwal'] == $o['id'] ? 'selected' : '' ?>><?= esc($o['mk']) ?> · <?= esc($o['kelas']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1" for="dari">Dari</label>
            <input class="form-control form-control-sm" type="date" name="dari" id="dari" value="<?= esc($f['dari']) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1" for="sampai">Sampai</label>
            <input class="form-control form-control-sm" type="date" name="sampai" id="sampai" value="<?= esc($f['sampai']) ?>">
        </div>
        <div class="col-12 col-md-1 d-grid">
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Saring</button>
        </div>
    </div>
</form>

<?php if (! $excelOk): ?>
    <div class="alert alert-info small py-2">
        PhpSpreadsheet/Dompdf belum terpasang, jadi ekspor memakai CSV dan halaman cetak.
        Pasang dengan: <code>composer require phpoffice/phpspreadsheet dompdf/dompdf</code>
    </div>
<?php endif ?>

<?php
$jadwalList = [];
foreach ($rows as $r) {
    $jadwalList[$r['jadwal_id']] = $r['mk'] . ' · ' . $r['kelas'];
}
?>
<?php if ($jadwalList): ?>
    <div class="mb-3 small">
        <span class="text-muted">Daftar hadir per mata kuliah:</span>
        <?php foreach ($jadwalList as $id => $label): ?>
            <a class="badge text-bg-light border text-decoration-none me-1" href="<?= site_url('laporan/jadwal/' . $id) ?>"><?= esc($label) ?></a>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                <tr><th>NIM</th><th>Nama</th><th>Kelas</th><th>Mata kuliah</th>
                    <th class="text-center">H</th><th class="text-center">T</th><th class="text-center">I</th>
                    <th class="text-center">S</th><th class="text-center">A</th><th class="text-center">Pert.</th><th class="text-end">Kehadiran</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr class="<?= $r['persen'] < 75 ? 'table-danger' : '' ?>">
                        <td><?= esc($r['nim']) ?></td>
                        <td><?= esc($r['nama']) ?></td>
                        <td><?= esc($r['kelas']) ?></td>
                        <td><?= esc($r['mk']) ?></td>
                        <td class="text-center"><?= (int) $r['hadir'] ?></td>
                        <td class="text-center"><?= (int) $r['terlambat'] ?></td>
                        <td class="text-center"><?= (int) $r['izin'] ?></td>
                        <td class="text-center"><?= (int) $r['sakit'] ?></td>
                        <td class="text-center"><?= (int) $r['alpa'] ?></td>
                        <td class="text-center"><?= (int) $r['total'] ?></td>
                        <td class="text-end"><?= badge_persen($r['persen']) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="11" class="text-muted p-3">Tidak ada data untuk filter ini.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white small text-muted">
        H = Hadir, T = Terlambat, I = Izin, S = Sakit, A = Alpa. Baris merah: kehadiran di bawah 75%.
    </div>
</div>

<?= $this->endSection() ?>
