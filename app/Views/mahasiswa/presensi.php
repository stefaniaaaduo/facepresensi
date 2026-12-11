<?php
/**
 * Presensi mahasiswa: pilih sesi -> masukkan kode 6 digit -> verifikasi wajah.
 * Browser hanya mengirim descriptor; server yang mencocokkan (F05).
 *
 * @var CodeIgniter\View\View $this
 */
$consent = $mhs['consent_wajah'] ?? 'belum';
$siap    = $consent === 'setuju' && $punyaWajah;
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Presensi</h1>

<?php if ($consent === 'menolak'): ?>
    <div class="alert alert-secondary">
        Anda memilih tidak memakai presensi wajah. Kehadiran Anda dicatat <strong>manual oleh dosen</strong> di kelas.
        <a href="<?= site_url('mahasiswa/wajah') ?>">Ubah pilihan</a>
    </div>
<?php elseif ($consent !== 'setuju'): ?>
    <div class="alert alert-warning">
        Anda belum memberi persetujuan pemrosesan data wajah. <a href="<?= site_url('mahasiswa/wajah') ?>">Buka halaman Data Wajah</a>
    </div>
<?php elseif (! $punyaWajah): ?>
    <div class="alert alert-warning">
        Wajah Anda belum terdaftar atau masih menunggu persetujuan admin. <a href="<?= site_url('mahasiswa/wajah') ?>">Lihat status</a>
    </div>
<?php endif ?>

<?php if ($siap): ?>
<div class="row g-4">
    <div class="col-lg-5 order-lg-2">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>1. Pilih sesi</span>
                <button class="btn btn-sm btn-link p-0" type="button" id="btnMuatSesi"><i class="bi bi-arrow-clockwise"></i> Muat ulang</button>
            </div>
            <div class="card-body" id="daftarSesi"><span class="text-muted">Memuat…</span></div>
        </div>
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">2. Kode sesi dari layar dosen</div>
            <div class="card-body">
                <input type="text" class="form-control form-control-lg text-center kode-input" id="kode" inputmode="numeric"
                       pattern="[0-9]{6}" maxlength="6" autocomplete="off" placeholder="000000" style="letter-spacing: .5rem; font-size: 2rem">
                <div class="form-text">Kode berganti setiap 60 detik.</div>
            </div>
        </div>
        <div id="hasil"></div>
    </div>
    <div class="col-lg-7 order-lg-1">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">3. Verifikasi wajah</div>
            <div class="card-body">
                <div class="kamera-wrap">
                    <video id="video" playsinline muted></video>
                    <canvas id="overlay"></canvas>
                    <div class="panduan" id="panduan"></div>
                    <div class="status-kamera" id="status">Klik "Nyalakan kamera"</div>
                </div>
                <div class="d-grid gap-2 mt-3" style="max-width: 480px; margin: 0 auto">
                    <button class="btn btn-outline-primary" id="btnKamera" type="button"><i class="bi bi-power"></i> Nyalakan kamera</button>
                    <button class="btn btn-success btn-lg" id="btnPresensi" type="button" disabled><i class="bi bi-person-check"></i> Verifikasi &amp; presensi</button>
                </div>
                <p class="small text-muted text-center mt-2 mb-0">Wajah di dalam oval, cukup cahaya, hanya Anda di kamera.
                    Sebelum verifikasi, <strong>kedipkan mata</strong> atau <strong>tolehkan kepala sedikit</strong> untuk membuktikan bukan foto.</p>
            </div>
        </div>
    </div>
</div>
<?php endif ?>

<?= $this->endSection() ?>

<?php if ($siap): ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1/dist/face-api.js"></script>
<script src="<?= base_url('assets/js/face.js') ?>"></script>
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const video = $('video'), overlay = $('overlay'), status = $('status'), panduan = $('panduan');
    let stream = null, berjalan = false, sibuk = false, sesiDipilih = null, terkunci = false;
    const hidup = FaceKit.buatLiveness(); // P1: liveness detection (kedip / toleh)

    function hasil(html, jenis) {
        $('hasil').innerHTML = html ? `<div class="alert alert-${jenis}">${html}</div>` : '';
    }

    function aturTombol() {
        $('btnPresensi').disabled = terkunci || !berjalan || sibuk || !sesiDipilih || $('kode').value.length !== 6 || !hidup.lolos();
    }

    // ---------- daftar sesi aktif (GET /api/sesi/aktif)
    async function muatSesi() {
        const { data } = await FP.api('api/sesi/aktif');
        const box = $('daftarSesi');
        if (!data.ok) { box.innerHTML = `<span class="text-danger">${esc(data.pesan)}</span>`; return; }
        const terbuka = data.data;
        if (!terbuka.length) {
            sesiDipilih = null;
            box.innerHTML = '<span class="text-muted">Belum ada sesi yang dibuka dosen untuk kelas Anda.</span>';
        } else {
            if (!terbuka.some((s) => s.id == sesiDipilih)) {
                sesiDipilih = (terbuka.find((s) => !s.status_saya) || terbuka[0]).id;
            }
            box.innerHTML = terbuka.map((s) => `
                <label class="d-flex gap-2 align-items-start border rounded p-2 mb-2 ${s.status_saya ? 'bg-light' : ''}">
                    <input class="form-check-input mt-1" type="radio" name="sesi" value="${s.id}" ${s.id == sesiDipilih ? 'checked' : ''} ${s.status_saya ? 'disabled' : ''}>
                    <span>
                        <span class="fw-semibold">${esc(s.mk)}</span>
                        <span class="d-block small text-muted">Pertemuan ke-${s.pertemuan_ke} · ${esc(s.ruang)} · ${esc(s.dosen)}</span>
                        ${s.status_saya ? `<span class="badge bg-success">Sudah presensi: ${esc(s.status_saya)}</span>` : ''}
                    </span>
                </label>`).join('');
            box.querySelectorAll('input[name=sesi]').forEach((r) => r.addEventListener('change', () => { sesiDipilih = r.value; aturTombol(); }));
            if (terbuka.every((s) => s.status_saya)) sesiDipilih = null;
        }
        aturTombol();
    }
    $('btnMuatSesi').addEventListener('click', muatSesi);
    muatSesi();
    setInterval(muatSesi, 15000);

    $('kode').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6); aturTombol(); });

    // ---------- kamera
    async function loop() {
        if (!berjalan) return;
        if (!sibuk) {
            try {
                const h = await FaceKit.deteksiCepat(video);
                FaceKit.gambar(overlay, video, h);
                panduan.className = 'panduan ' + (h.length === 1 ? 'ok' : (h.length > 1 ? 'salah' : ''));
                if (h.length === 1) {
                    hidup.perbarui(h[0]);
                    const cara = hidup.lolos();
                    status.textContent = cara
                        ? `Wajah asli terverifikasi (${cara}) ✓ — klik Verifikasi & presensi`
                        : 'Kedipkan mata sekali, atau tolehkan kepala sedikit lalu kembali';
                } else {
                    hidup.reset();
                    status.textContent = h.length === 0 ? 'Posisikan wajah di dalam oval' : 'Lebih dari satu wajah terdeteksi';
                }
                aturTombol();
            } catch (e) { status.textContent = e.message; }
        }
        setTimeout(loop, 100);
    }

    $('btnKamera').addEventListener('click', async () => {
        $('btnKamera').disabled = true;
        try {
            status.textContent = 'Memuat model wajah…';
            await FaceKit.muatModel();
            status.textContent = 'Menyalakan kamera…';
            stream = await FaceKit.nyalakanKamera(video);
            berjalan = true;
            $('btnKamera').classList.add('d-none');
            loop();
        } catch (e) {
            status.textContent = e.message;
            hasil(esc(e.message), 'danger');
            $('btnKamera').disabled = false;
        }
        aturTombol();
    });

    // ---------- presensi (POST /api/presensi)
    $('btnPresensi').addEventListener('click', async () => {
        sibuk = true; aturTombol();
        const t0 = performance.now();
        try {
            status.textContent = 'Memverifikasi…';
            const { hasil: h, ms } = await FaceKit.deteksi(video);
            if (h.length === 0) { hasil('Wajah tidak terdeteksi. Hadapkan wajah ke kamera.', 'warning'); return; }

            const { status: kodeHttp, data } = await FP.api('api/presensi', {
                method: 'POST',
                body: {
                    sesi_id: Number(sesiDipilih),
                    kode: $('kode').value,
                    jumlah_wajah: h.length,
                    descriptor: h.length === 1 ? FaceKit.keArray(h[0].descriptor) : null,
                    liveness: { lolos: !!hidup.lolos(), cara: hidup.lolos() },
                },
            });
            const total = Math.round(performance.now() - t0);
            const info = `<div class="small text-muted mt-1">Deteksi ${ms} ms · total ${total} ms${data.jarak !== undefined ? ' · jarak ' + data.jarak : ''}</div>`;

            if (data.ok) {
                const warna = data.status === 'terlambat' ? 'warning' : 'success';
                hasil(`<div class="fs-5"><i class="bi bi-check-circle-fill"></i> ${esc(data.pesan)}</div>${info}`, warna);
                terkunci = true;
                berjalan = false;
                FaceKit.matikanKamera(stream);
                status.textContent = 'Presensi tercatat';
                muatSesi();
            } else {
                if (data.arahkan) terkunci = true;
                hasil(`${esc(data.pesan || ('Gagal (' + kodeHttp + ')'))}${info}`, data.arahkan ? 'danger' : 'warning');
            }
        } catch (e) {
            hasil('Gagal terhubung ke server: ' + esc(e.message), 'danger');
        } finally {
            hidup.reset(); // setiap percobaan harus membuktikan wajah asli lagi
            sibuk = false;
            aturTombol();
        }
    });
})();
</script>
<?= $this->endSection() ?>
<?php endif ?>
