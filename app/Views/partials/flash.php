<?php foreach (['sukses' => 'success', 'error' => 'danger', 'info' => 'info'] as $kunci => $warna): ?>
    <?php if (session()->getFlashdata($kunci)): ?>
        <div class="alert alert-<?= $warna ?> alert-dismissible fade show" role="alert">
            <?= esc(session()->getFlashdata($kunci)) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif ?>
<?php endforeach ?>
<?php if (session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                <li><?= esc($e) ?></li>
            <?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
