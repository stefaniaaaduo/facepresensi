<?php
/**
 * F12 - Log percobaan presensi.
 *
 * @var CodeIgniter\View\View $this
 * @var array $rows
 * @var array $ringkas
 * @var array $label
 * @var int $sesi
 * @var string $hasil
 */
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Log Percobaan Presensi</h1>
    <span class="text-muted small">500 percobaan terbaru<?= $sesi ? ' · sesi #' . $sesi : '' ?></span>
</div>

<div class="row g-2 mb-3">
    <?php foreach ($label as $kunci => [$nama, $warna]): ?>
        <div class="col-6 col-md">
            <a class="card shadow-sm text-decoration-none h-100 <?= $hasil === $kunci ? 'border-' . $warna . ' border-2' : '' ?>"
               href="<?= site_url('log-percobaan') . '?' . http_build_query(array_filter(['sesi' => $sesi, 'hasil' => $hasil === $kunci ? null : $kunci])) ?>">
                <div class="card-body py-2">
                    <div class="small text-muted"><?= esc($nama) ?></div>
                    <div class="fs-4 fw-semibold text-<?= $warna ?>"><?= (int) $ringkas[$kunci] ?></div>
                </div>
            </a>
        </div>
    <?php endforeach ?>
</div>

<?php if ($sesi || $hasil): ?>
    <p class="small"><a href="<?= site_url('log-percobaan') ?>"><i class="bi bi-x-circle"></i> Hapus filter</a></p>
<?php endif ?>

<div class="card shadow-sm">
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" data-tabel>
                <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Sesi</th>
                    <th>Hasil</th>
                    <th class="text-end">Jarak wajah</th>
                    <th>Alamat IP</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): [$nama, $warna] = $label[$r['hasil']]; ?>
                    <tr>
                        <td class="text-nowrap" data-order="<?= esc($r['waktu']) ?>"><?= esc(date('d/m/Y H:i:s', strtotime($r['waktu']))) ?></td>
                        <td><?= esc($r['nim']) ?></td>
                        <td><?= esc($r['nama']) ?></td>
                        <td class="small">
                            <?php if ($r['sesi_id']): ?>
                                <a href="<?= site_url('log-percobaan?sesi=' . (int) $r['sesi_id']) ?>"><?= esc($r['mk'] ?? '-') ?> · <?= esc($r['kelas'] ?? '') ?> · P<?= (int) $r['pertemuan_ke'] ?></a>
                            <?php else: ?>-<?php endif ?>
                        </td>
                        <td><span class="badge bg-<?= $warna ?>"><?= esc($nama) ?></span></td>
                        <td class="text-end font-monospace"><?= $r['jarak_wajah'] !== null ? esc(number_format((float) $r['jarak_wajah'], 4, ',', '')) : '-' ?></td>
                        <td class="font-monospace small"><?= esc($r['ip']) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="text-muted p-3">Belum ada percobaan presensi.</td></tr>
                <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<p class="small text-muted mt-2">Jarak &lt; 0,5 = cocok. Setiap percobaan presensi (berhasil maupun gagal) dicatat otomatis oleh API presensi.</p>

<?= $this->endSection() ?>
