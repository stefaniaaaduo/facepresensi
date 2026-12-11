<?php /** @var array $sesiAktif */ ?>
<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <span class="text-success"><i class="bi bi-broadcast"></i></span> Sesi presensi yang sedang berlangsung
    </div>
    <div class="card-body p-0">
        <?php if (empty($sesiAktif)): ?>
            <p class="text-muted p-3 mb-0">Tidak ada sesi yang sedang dibuka.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Pertemuan</th><th>Dibuka</th><th class="text-center">Hadir</th></tr></thead>
                    <tbody>
                    <?php foreach ($sesiAktif as $s): ?>
                        <tr>
                            <td><?= esc($s['mk']) ?></td>
                            <td><?= esc($s['kelas']) ?></td>
                            <td><?= esc($s['dosen']) ?></td>
                            <td>Ke-<?= (int) $s['pertemuan_ke'] ?></td>
                            <td class="text-nowrap"><?= tgl_indo($s['dibuka']) ?></td>
                            <td class="text-center"><span class="badge bg-success"><?= (int) $s['hadir'] ?>/<?= (int) $s['peserta'] ?></span></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>
