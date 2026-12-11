<?php /** @var array $berisiko */ ?>
<div class="card shadow-sm h-100 border-danger-subtle">
    <div class="card-header bg-danger-subtle text-danger-emphasis fw-semibold">
        <i class="bi bi-exclamation-triangle-fill"></i> Peringatan: kehadiran di bawah 75%
        <span class="badge bg-danger ms-1"><?= count($berisiko) ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($berisiko)): ?>
            <p class="text-muted p-3 mb-0">Tidak ada mahasiswa dengan kehadiran di bawah 75%.</p>
        <?php else: ?>
            <div class="table-responsive" style="max-height: 340px">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light sticky-top">
                    <tr><th>NIM</th><th>Nama</th><th>Kelas</th><th>Mata kuliah</th><th class="text-center">Hadir</th><th class="text-end">%</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($berisiko as $r): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc($r['nim']) ?></td>
                            <td><?= esc($r['nama']) ?></td>
                            <td><?= esc($r['kelas']) ?></td>
                            <td><?= esc($r['mk']) ?></td>
                            <td class="text-center"><?= (int) $r['hadir'] ?>/<?= (int) $r['total'] ?></td>
                            <td class="text-end"><?= badge_persen($r['persen']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>
