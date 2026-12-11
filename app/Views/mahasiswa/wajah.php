<?php
/**
 * F03 - Pendaftaran wajah mahasiswa: consent, 5 sampel, hapus data wajah.
 *
 * @var CodeIgniter\View\View $this
 */
$consent    = $mhs['consent_wajah'] ?? 'belum';
$bolehDaftar = $consent === 'setuju';
$punyaAktif = ! empty($disetujui) || ! empty($menunggu);
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<h1 class="h4 mb-3">Data Wajah</h1>

<?php if ($consent !== 'setuju'): ?>
    <!-- ======================= PERSETUJUAN (CONSENT) ======================= -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-shield-lock"></i> Persetujuan pemrosesan data wajah</div>
        <div class="card-body">
            <?php if ($consent === 'menolak'): ?>
                <div class="alert alert-secondary">
                    Anda sebelumnya memilih <strong>tidak</strong> mendaftarkan wajah. Presensi Anda dicatat manual oleh dosen.
                    Anda bisa berubah pikiran kapan saja.
                </div>
            <?php endif ?>
            <p>Data wajah termasuk <strong>data pribadi yang bersifat spesifik</strong> menurut UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Sebelum mendaftar, mohon baca ketentuan berikut:</p>
            <ul>
                <li>Data wajah dipakai <strong>hanya</strong> untuk memverifikasi kehadiran kuliah di FacePresensi.</li>
                <li>Yang disimpan permanen hanya <em>descriptor</em> wajah (128 angka), bukan foto. Foto sampel dihapus otomatis setelah diperiksa admin.</li>
                <li>Data wajah hanya bisa diakses oleh Anda dan admin akademik.</li>
                <li>Anda dapat menghapus data wajah kapan saja lewat tombol "Hapus data wajah saya".</li>
                <li>Jika tidak setuju, Anda tetap bisa kuliah dan presensi Anda dicatat <strong>manual oleh dosen</strong>.</li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <form method="post" action="<?= site_url('mahasiswa/wajah/consent') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pilihan" value="setuju">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Saya setuju, daftarkan wajah saya</button>
                </form>
                <?php if ($consent !== 'menolak'): ?>
                    <form method="post" action="<?= site_url('mahasiswa/wajah/consent') ?>"
                          onsubmit="return confirm('Yakin tidak mendaftarkan wajah? Presensi Anda akan dicatat manual oleh dosen.')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="pilihan" value="menolak">
                        <button class="btn btn-outline-secondary" type="submit">Tidak setuju, pakai presensi manual</button>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- ======================= STATUS ======================= -->
    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <?php if (! empty($menunggu)): ?>
                    <span class="badge bg-warning text-dark fs-6"><i class="bi bi-hourglass-split"></i> Menunggu persetujuan admin</span>
                    <div class="small text-muted mt-1">Dikirim <?= tgl_indo($menunggu[0]['tgl_daftar']) ?><?= ! empty($disetujui) ? ' · data wajah lama tetap dipakai sampai yang baru disetujui' : '' ?></div>
                <?php elseif (! empty($disetujui)): ?>
                    <span class="badge bg-success fs-6"><i class="bi bi-patch-check"></i> Wajah terdaftar &amp; disetujui</span>
                    <div class="small text-muted mt-1"><?= count($disetujui) ?> descriptor tersimpan sejak <?= tgl_indo($disetujui[0]['tgl_daftar'], false) ?>. Anda sudah bisa presensi dengan kamera.</div>
                <?php elseif (! empty($ditolak)): ?>
                    <span class="badge bg-danger fs-6"><i class="bi bi-x-octagon"></i> Pendaftaran ditolak</span>
                    <div class="small text-muted mt-1">Silakan ambil ulang sampel dengan pencahayaan yang baik dan wajah terlihat jelas.</div>
                <?php else: ?>
                    <span class="badge bg-secondary fs-6">Belum terdaftar</span>
                    <div class="small text-muted mt-1">Ambil 5 sampel wajah di bawah ini.</div>
                <?php endif ?>
            </div>
            <div class="d-flex gap-2">
                <?php if ($punyaAktif): ?>
                    <button class="btn btn-outline-primary btn-sm" type="button" id="btnDaftarUlang"><i class="bi bi-arrow-repeat"></i> Daftar ulang</button>
                <?php endif ?>
                <form method="post" action="<?= site_url('mahasiswa/wajah/hapus') ?>"
                      onsubmit="return confirm('Hapus SEMUA data wajah Anda? Anda tidak bisa presensi wajah sampai mendaftar lagi.')">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash"></i> Hapus data wajah saya</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ======================= PENGAMBILAN 5 SAMPEL ======================= -->
    <div class="card shadow-sm <?= $punyaAktif ? 'd-none' : '' ?>" id="kartuDaftar">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-camera"></i> Ambil 5 sampel wajah</div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="kamera-wrap">
                        <video id="video" playsinline muted></video>
                        <canvas id="overlay"></canvas>
                        <div class="panduan" id="panduan"></div>
                        <div class="status-kamera" id="status">Klik "Nyalakan kamera"</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-primary">
                        <div class="small text-uppercase opacity-75">Sampel <span id="noSampel">1</span> dari 5</div>
                        <div class="fs-5 fw-semibold" id="arahan">Hadap lurus ke kamera</div>
                    </div>
                    <ul class="small text-muted">
                        <li>Pastikan wajah terang (hadap ke sumber cahaya), tanpa masker dan kacamata hitam.</li>
                        <li>Posisikan wajah di dalam oval. Oval berubah <span class="text-success fw-semibold">hijau</span> jika tepat satu wajah terdeteksi.</li>
                        <li>Hanya Anda yang boleh terlihat di kamera.</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-2 mb-3" id="thumbs"></div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary" id="btnMulai" type="button"><i class="bi bi-power"></i> Nyalakan kamera</button>
                        <button class="btn btn-success" id="btnAmbil" type="button" disabled><i class="bi bi-camera"></i> Ambil sampel</button>
                        <button class="btn btn-outline-secondary" id="btnUlang" type="button" disabled>Ulangi</button>
                        <button class="btn btn-primary" id="btnKirim" type="button" disabled><i class="bi bi-send"></i> Kirim pendaftaran</button>
                    </div>
                    <div class="mt-3" id="pesan"></div>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>

<?= $this->endSection() ?>

<?php if ($bolehDaftar): ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1/dist/face-api.js"></script>
<script src="<?= base_url('assets/js/face.js') ?>"></script>
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const ARAHAN = ['Hadap lurus ke kamera', 'Tolehkan kepala sedikit ke kiri', 'Tolehkan kepala sedikit ke kanan',
        'Angkat dagu sedikit', 'Turunkan dagu sedikit'];
    const video = $('video'), overlay = $('overlay'), status = $('status'), panduan = $('panduan');
    let stream = null, berjalan = false, sibuk = false, satuWajah = false;
    const sampel = [];

    $('btnDaftarUlang')?.addEventListener('click', () => {
        $('kartuDaftar').classList.remove('d-none');
        $('kartuDaftar').scrollIntoView({ behavior: 'smooth' });
    });

    function pesan(teks, jenis = 'info') {
        $('pesan').innerHTML = teks ? `<div class="alert alert-${jenis} mb-0">${teks}</div>` : '';
    }

    function perbaruiTampilan() {
        const n = sampel.length;
        $('noSampel').textContent = Math.min(n + 1, 5);
        $('arahan').textContent = n < 5 ? ARAHAN[n] : 'Selesai! Klik "Kirim pendaftaran".';
        $('thumbs').innerHTML = sampel.map((s, i) => `<img src="${s.foto}" class="sampel-thumb border" alt="Sampel ${i + 1}">`).join('');
        $('btnAmbil').disabled = !berjalan || n >= 5 || !satuWajah;
        $('btnUlang').disabled = n === 0;
        $('btnKirim').disabled = n < 5;
    }

    async function loop() {
        if (!berjalan) return;
        if (!sibuk) {
            try {
                const { hasil } = await FaceKit.deteksi(video);
                FaceKit.gambar(overlay, video, hasil);
                satuWajah = hasil.length === 1;
                panduan.className = 'panduan ' + (satuWajah ? 'ok' : (hasil.length > 1 ? 'salah' : ''));
                status.textContent = satuWajah ? 'Wajah terdeteksi — siap diambil'
                    : (hasil.length === 0 ? 'Wajah belum terdeteksi' : 'Terdeteksi lebih dari 1 wajah');
                perbaruiTampilan();
            } catch (e) { status.textContent = e.message; }
        }
        setTimeout(loop, 250);
    }

    $('btnMulai').addEventListener('click', async () => {
        $('btnMulai').disabled = true;
        try {
            status.textContent = 'Memuat model wajah…';
            await FaceKit.muatModel();
            status.textContent = 'Menyalakan kamera…';
            stream = await FaceKit.nyalakanKamera(video);
            berjalan = true;
            $('btnMulai').classList.add('d-none');
            loop();
        } catch (e) {
            status.textContent = e.message;
            pesan(e.message, 'danger');
            $('btnMulai').disabled = false;
        }
    });

    $('btnAmbil').addEventListener('click', async () => {
        if (sampel.length >= 5) return;
        sibuk = true;
        $('btnAmbil').disabled = true;
        try {
            const { hasil } = await FaceKit.deteksi(video);
            if (hasil.length !== 1) {
                pesan(hasil.length === 0 ? 'Wajah tidak terdeteksi, coba lagi.' : 'Terdeteksi lebih dari satu wajah.', 'warning');
            } else {
                sampel.push({ descriptor: FaceKit.keArray(hasil[0].descriptor), foto: FaceKit.fotoKecil(video) });
                pesan('');
            }
        } finally {
            sibuk = false;
            perbaruiTampilan();
        }
    });

    $('btnUlang').addEventListener('click', () => { sampel.length = 0; pesan(''); perbaruiTampilan(); });

    $('btnKirim').addEventListener('click', async () => {
        $('btnKirim').disabled = true;
        pesan('Mengirim…');
        try {
            const { data } = await FP.api('api/wajah/daftar', {
                method: 'POST',
                body: { descriptors: sampel.map((s) => s.descriptor), foto: sampel.map((s) => s.foto) },
            });
            if (data.ok) {
                pesan(data.pesan, 'success');
                berjalan = false;
                FaceKit.matikanKamera(stream);
                setTimeout(() => location.reload(), 1500);
            } else {
                pesan(data.pesan || 'Gagal mengirim.', 'danger');
                $('btnKirim').disabled = false;
            }
        } catch (e) {
            pesan('Gagal terhubung ke server: ' + e.message, 'danger');
            $('btnKirim').disabled = false;
        }
    });
})();
</script>
<?= $this->endSection() ?>
<?php endif ?>
