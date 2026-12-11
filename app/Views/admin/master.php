<?php
/**
 * Master data generik (F02).
 *
 * @var CodeIgniter\View\View $this
 * @var string     $jenis
 * @var array      $def
 * @var array      $menu
 * @var array      $rows
 * @var array|null $edit
 * @var array      $opsi
 */
$nilai = static fn (string $k) => old($k, $edit[$k] ?? '');
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Master Data</h1>

<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    <?php foreach ($menu as $kunci => $label): ?>
        <li class="nav-item">
            <a class="nav-link py-1 <?= $kunci === $jenis ? 'active' : 'bg-white border' ?>" href="<?= site_url('admin/master/' . $kunci) ?>"><?= esc($label) ?></a>
        </li>
    <?php endforeach ?>
</ul>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <?= $edit ? '<i class="bi bi-pencil"></i> Ubah ' : '<i class="bi bi-plus-lg"></i> Tambah ' ?><?= esc(strtolower($def['judul'])) ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('admin/master/' . $jenis) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                    <?php foreach ($def['kolom'] as $k => [$label, $tipe]): ?>
                        <div class="mb-2">
                            <label class="form-label small mb-1" for="f_<?= $k ?>"><?= esc($label) ?></label>
                            <?php if (str_starts_with($tipe, 'select:')): ?>
                                <select class="form-select form-select-sm" name="<?= $k ?>" id="f_<?= $k ?>" required>
                                    <option value="">— pilih —</option>
                                    <?php foreach ($opsi[substr($tipe, 7)] as $id => $teks): ?>
                                        <option value="<?= $id ?>" <?= (string) $nilai($k) === (string) $id ? 'selected' : '' ?>><?= esc($teks) ?></option>
                                    <?php endforeach ?>
                                </select>
                            <?php elseif (str_starts_with($tipe, 'enum:')): ?>
                                <select class="form-select form-select-sm" name="<?= $k ?>" id="f_<?= $k ?>" required>
                                    <?php foreach (explode(',', substr($tipe, 5)) as $pilihan): ?>
                                        <option <?= $nilai($k) === $pilihan ? 'selected' : '' ?>><?= esc($pilihan) ?></option>
                                    <?php endforeach ?>
                                </select>
                            <?php elseif ($tipe === 'time'): ?>
                                <input class="form-control form-control-sm" type="time" name="<?= $k ?>" id="f_<?= $k ?>" value="<?= esc(substr((string) $nilai($k), 0, 5)) ?>" required>
                            <?php else: ?>
                                <input class="form-control form-control-sm" type="<?= $tipe === 'number' ? 'number' : 'text' ?>" name="<?= $k ?>" id="f_<?= $k ?>" value="<?= esc($nilai($k)) ?>" required>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <?php if (isset($def['akun']) && ! $edit): ?>
                        <p class="small text-muted mb-2">Akun login dibuat otomatis: username dan password awal = <?= strtoupper($def['akun']) ?>.</p>
                    <?php endif ?>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-save"></i> Simpan</button>
                        <?php if ($edit): ?>
                            <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/master/' . $jenis) ?>">Batal</a>
                        <?php endif ?>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($jenis === 'mahasiswa'): ?>
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-upload"></i> Impor mahasiswa (CSV/Excel)</div>
                <div class="card-body">
                    <p class="small text-muted mb-2">Kolom: <code>nim</code>, <code>nama</code>, <code>kelas</code> (nama kelas persis, mis. TK-3A).
                        Pemisah titik koma atau koma. <a href="<?= site_url('admin/master/mahasiswa/template') ?>">Unduh template</a>.</p>
                    <form method="post" action="<?= site_url('admin/master/mahasiswa/impor') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input class="form-control form-control-sm mb-2" type="file" name="berkas" accept=".csv,.xlsx,text/csv" required>
                        <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-file-earmark-arrow-up"></i> Impor</button>
                    </form>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><?= esc($def['judul']) ?></span>
                <span class="badge text-bg-secondary"><?= count($rows) ?> data</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive p-2">
                    <table class="table table-sm table-hover align-middle mb-0" data-tabel>
                        <thead class="table-light">
                        <tr>
                            <?php foreach ($def['tampil'] as $label): ?><th><?= esc($label) ?></th><?php endforeach ?>
                            <th class="text-end no-sort">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr class="<?= isset($edit['id']) && (int) $edit['id'] === (int) $r['id'] ? 'table-warning' : '' ?>">
                                <?php foreach (array_keys($def['tampil']) as $k): ?>
                                    <td><?= esc((string) $r[$k]) ?></td>
                                <?php endforeach ?>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/master/' . $jenis . '?edit=' . $r['id']) ?>" title="Ubah"><i class="bi bi-pencil"></i></a>
                                    <?php if (isset($def['akun'])): ?>
                                        <form method="post" action="<?= site_url('admin/master/' . $jenis . '/reset/' . $r['id']) ?>" class="d-inline"
                                              onsubmit="return confirm('Reset password <?= esc($r['nama'], 'js') ?> ke <?= strtoupper($def['akun']) ?>?')">
                                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit" title="Reset password"><i class="bi bi-key"></i></button>
                                        </form>
                                    <?php endif ?>
                                    <form method="post" action="<?= site_url('admin/master/' . $jenis . '/hapus/' . $r['id']) ?>" class="d-inline"
                                          onsubmit="return confirm('Hapus data ini? Tindakan tidak bisa dibatalkan.')">
                                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="<?= count($def['tampil']) + 1 ?>" class="text-muted p-3">Belum ada data.</td></tr>
                        <?php endif ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
