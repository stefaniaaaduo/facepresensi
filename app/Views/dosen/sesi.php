<?php
/**
 * Layar dosen: kode sesi 6 digit (berganti tiap 60 detik) + daftar hadir real-time + koreksi manual.
 *
 * @var CodeIgniter\View\View $this
 * @var array $sesi
 * @var array $rekap
 * @var array $jumlah
 * @var int   $acuan
 */
$dibuka = $sesi['status'] === 'dibuka';
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <a href="<?= site_url('dashboard') ?>" class="small text-decoration-none">&larr; Dashboard</a>
        <h1 class="h4 mb-0"><?= esc($sesi['mk']) ?> · <?= esc($sesi['kelas']) ?></h1>
        <div class="text-muted small">
            Pertemuan ke-<?= (int) $sesi['pertemuan_ke'] ?> · <?= esc($sesi['ruang']) ?> ·
            dibuka <?= tgl_indo($sesi['dibuka']) ?>
            <?= $dibuka ? '· tutup otomatis ' . date('H:i', strtotime($sesi['batas_tutup'])) : '· ditutup ' . tgl_indo($sesi['ditutup']) ?>
        </div>
        <div class="text-muted small">Terlambat jika presensi setelah <strong><?= date('H:i', $acuan + 15 * 60) ?></strong> (15 menit dari jam mulai <?= date('H:i', $acuan) ?>).</div>
    </div>
    <div class="d-flex gap-2">
        <?php if ($dibuka): ?>
            <form method="post" action="<?= site_url('dosen/sesi/' . $sesi['id'] . '/tutup') ?>"
                  onsubmit="return confirm('Tutup sesi sekarang? Mahasiswa yang belum presensi akan tercatat Alpa.')">
                <?= csrf_field() ?>
                <button class="btn btn-danger" type="submit"><i class="bi bi-stop-circle"></i> Tutup sesi</button>
            </form>
        <?php else: ?>
            <span class="badge bg-secondary fs-6 align-self-center">Sesi ditutup</span>
        <?php endif ?>
    </div>
</div>

<?php if ($dibuka): ?>
    <div class="card shadow-sm mb-3 text-center" id="kartuKode">
        <div class="card-body py-4">
            <div class="text-muted text-uppercase small mb-2">Kode sesi — masukkan di halaman presensi</div>
            <div class="kode-sesi text-primary" id="kode">······</div>
            <div class="mt-3 mx-auto" style="max-width: 360px">
                <div class="progress" style="height: 6px"><div class="progress-bar" id="barSisa" style="width: 100%"></div></div>
                <div class="small text-muted mt-1">Berganti dalam <span id="sisa">60</span> detik</div>
            </div>
            <button class="btn btn-sm btn-outline-secondary mt-3" type="button" id="btnPenuh"><i class="bi bi-arrows-fullscreen"></i> Layar penuh</button>
        </div>
    </div>
<?php endif ?>

<div class="row g-2 mb-3 text-center" id="ringkas">
    <?php foreach (['hadir' => 'success', 'terlambat' => 'warning', 'izin' => 'info', 'sakit' => 'primary', 'alpa' => 'danger', 'belum' => 'secondary'] as $k => $w): ?>
        <div class="col-4 col-md-2">
            <div class="card shadow-sm border-<?= $w ?>"><div class="card-body py-2">
                <div class="fs-4 fw-bold text-<?= $w ?>" data-jumlah="<?= $k ?>"><?= (int) $jumlah[$k] ?></div>
                <div class="small text-muted"><?= ucfirst($k) ?></div>
            </div></div>
        </div>
    <?php endforeach ?>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between">
        <span><i class="bi bi-list-check"></i> Daftar hadir <?= $dibuka ? '<span class="badge bg-success ms-1">real-time</span>' : '' ?></span>
        <a class="small" href="<?= site_url('laporan/sesi/' . $sesi['id']) ?>"><i class="bi bi-printer"></i> Cetak</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                <tr><th>NIM</th><th>Nama</th><th>Status</th><th>Waktu</th><th>Jarak</th><th>Metode</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody id="tbodyRekap">
                <?php foreach ($rekap as $r): ?>
                    <tr>
                        <td class="text-nowrap"><?= esc($r['nim']) ?></td>
                        <td><?= esc($r['nama']) ?>
                            <?= $r['consent_wajah'] === 'menolak' ? '<span class="badge text-bg-light border">manual</span>' : '' ?>
                            <?= (int) $r['gagal'] >= 3 && ! $r['status'] ? '<span class="badge bg-danger">gagal 3x</span>' : '' ?>
                        </td>
                        <td><?= $r['status'] ? badge_status($r['status']) : '<span class="badge bg-light text-muted border">Belum</span>' ?></td>
                        <td><?= $r['waktu'] ? date('H:i:s', strtotime($r['waktu'])) : '-' ?></td>
                        <td><?= $r['jarak_wajah'] !== null ? number_format((float) $r['jarak_wajah'], 3) : '-' ?></td>
                        <td class="small"><?= esc($r['metode'] ?? '-') ?><?= $r['alasan_koreksi'] ? '<div class="text-muted">' . esc($r['alasan_koreksi']) . '</div>' : '' ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalKoreksi"
                                    data-id="<?= (int) $r['mahasiswa_id'] ?>" data-nama="<?= esc($r['nama'], 'attr') ?>">Ubah</button>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal koreksi manual (F06) -->
<div class="modal fade" id="modalKoreksi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= site_url('dosen/sesi/' . $sesi['id'] . '/koreksi') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="mahasiswa_id" id="koreksiId">
            <div class="modal-header">
                <h2 class="modal-title h5">Ubah status: <span id="koreksiNama"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="koreksiStatus">Status baru</label>
                    <select class="form-select" name="status" id="koreksiStatus" required>
                        <option value="hadir">Hadir</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="alpa">Alpa</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="koreksiAlasan">Alasan (wajib, tercatat di log)</label>
                    <textarea class="form-control" name="alasan" id="koreksiAlasan" rows="2" minlength="5" maxlength="255" required
                              placeholder="mis. Gagal verifikasi wajah 3x, hadir dikonfirmasi dosen"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const SESI_ID = <?= (int) $sesi['id'] ?>;
    const DIBUKA = <?= $dibuka ? 'true' : 'false' ?>;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const WARNA = { hadir: 'success', terlambat: 'warning text-dark', izin: 'info text-dark', sakit: 'primary', alpa: 'danger' };

    // Isi modal koreksi
    $('modalKoreksi').addEventListener('show.bs.modal', (ev) => {
        const b = ev.relatedTarget;
        $('koreksiId').value = b.dataset.id;
        $('koreksiNama').textContent = b.dataset.nama;
        $('koreksiAlasan').value = '';
    });

    if (!DIBUKA) return;

    // ---------- kode sesi
    let sisa = 60;
    async function ambilKode() {
        const { data } = await FP.api(`api/sesi/${SESI_ID}/kode`);
        if (!data.ok) return;
        if (data.status !== 'dibuka') { location.reload(); return; }
        $('kode').textContent = data.kode;
        sisa = data.sisa_detik;
    }
    setInterval(() => {
        sisa--;
        if (sisa <= 0) { ambilKode(); sisa = 60; }
        $('sisa').textContent = Math.max(sisa, 0);
        $('barSisa').style.width = (Math.max(sisa, 0) / 60 * 100) + '%';
    }, 1000);
    ambilKode();
    setInterval(ambilKode, 15000); // sinkron ulang berkala

    $('btnPenuh').addEventListener('click', () => {
        const el = $('kartuKode');
        (el.requestFullscreen || el.webkitRequestFullscreen || (() => {})).call(el);
    });

    // ---------- daftar hadir real-time
    async function ambilRekap() {
        const { data } = await FP.api(`api/sesi/${SESI_ID}/rekap`);
        if (!data.ok) return;
        if (data.status !== 'dibuka') { location.reload(); return; }
        Object.entries(data.jumlah).forEach(([k, v]) => {
            const el = document.querySelector(`[data-jumlah="${k}"]`);
            if (el) el.textContent = v;
        });
        $('tbodyRekap').innerHTML = data.data.map((r) => `
            <tr>
                <td class="text-nowrap">${esc(r.nim)}</td>
                <td>${esc(r.nama)}
                    ${r.manual ? '<span class="badge text-bg-light border">manual</span>' : ''}
                    ${r.gagal >= 3 && !r.status ? '<span class="badge bg-danger">gagal 3x</span>' : ''}</td>
                <td>${r.status ? `<span class="badge bg-${WARNA[r.status]}">${esc(r.status.charAt(0).toUpperCase() + r.status.slice(1))}</span>`
                               : '<span class="badge bg-light text-muted border">Belum</span>'}</td>
                <td>${esc(r.waktu || '-')}</td>
                <td>${r.jarak !== null ? r.jarak.toFixed(3) : '-'}</td>
                <td class="small">${esc(r.metode || '-')}${r.alasan ? `<div class="text-muted">${esc(r.alasan)}</div>` : ''}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal"
                    data-bs-target="#modalKoreksi" data-id="${r.mahasiswa_id}" data-nama="${esc(r.nama)}">Ubah</button></td>
            </tr>`).join('');
    }
    setInterval(ambilRekap, 4000);
})();
</script>
<?= $this->endSection() ?>
