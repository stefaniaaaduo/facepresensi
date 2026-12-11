<?php /** @var array $grafik ['label' => [...], 'persen' => [...]] */ ?>
<div class="card shadow-sm h-100">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-graph-up"></i> Kehadiran per minggu</div>
    <div class="card-body">
        <?php if (empty($grafik['label'])): ?>
            <p class="text-muted mb-0">Belum ada data presensi.</p>
        <?php else: ?>
            <div style="position: relative; height: 260px">
                <canvas id="grafikMingguan"
                        data-label='<?= esc(json_encode($grafik['label']), 'attr') ?>'
                        data-persen='<?= esc(json_encode($grafik['persen']), 'attr') ?>'></canvas>
            </div>
        <?php endif ?>
    </div>
</div>
