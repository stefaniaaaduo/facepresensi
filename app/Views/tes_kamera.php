<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tes Kamera & face-api.js · FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container py-4" style="max-width: 960px">
    <h1 class="h4 mb-1"><i class="bi bi-camera-video"></i> Uji coba kamera & face-api.js</h1>
    <p class="text-muted">
        Halaman terpisah untuk memastikan kamera, deteksi wajah, dan ekstraksi descriptor (128 angka) berjalan
        sebelum diintegrasikan ke presensi. Data di halaman ini tidak dikirim ke server.
    </p>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="kamera-wrap">
                <video id="video" playsinline muted></video>
                <canvas id="overlay"></canvas>
                <div class="panduan" id="panduan"></div>
                <div class="status-kamera" id="status">Klik "Nyalakan kamera"</div>
            </div>
            <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
                <button class="btn btn-primary" id="btnMulai"><i class="bi bi-power"></i> Nyalakan kamera</button>
                <button class="btn btn-outline-primary" id="btnA" disabled>Ambil wajah A</button>
                <button class="btn btn-outline-primary" id="btnB" disabled>Ambil wajah B</button>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6">Hasil deteksi langsung</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-6">Status model</dt><dd class="col-6" id="infoModel">belum dimuat</dd>
                        <dt class="col-6">Jumlah wajah</dt><dd class="col-6" id="infoJumlah">-</dd>
                        <dt class="col-6">Waktu deteksi</dt><dd class="col-6" id="infoWaktu">-</dd>
                    </dl>
                </div>
            </div>
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6">Bandingkan dua wajah</h2>
                    <p class="small text-muted mb-2">
                        Ambil wajah A, lalu wajah B (orang yang sama atau berbeda).
                        Aturan sistem: jarak Euclidean &lt; 0,5 dianggap cocok.
                    </p>
                    <div class="small mb-1">A: <code id="descA">-</code></div>
                    <div class="small mb-2">B: <code id="descB">-</code></div>
                    <div class="fs-5" id="hasilJarak">Jarak: -</div>
                </div>
            </div>
            <div class="alert alert-info small mb-0">
                Di ponsel, kamera hanya bisa dibuka lewat <strong>HTTPS</strong>. Di laptop, alamat
                <code>localhost</code> sudah dianggap aman.
            </div>
        </div>
    </div>
    <p class="mt-4"><a href="<?= site_url('login') ?>">&larr; Kembali ke login</a></p>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1/dist/face-api.js"></script>
<script src="<?= base_url('assets/js/face.js') ?>"></script>
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const video = $('video'), overlay = $('overlay'), status = $('status'), panduan = $('panduan');
    let terakhir = null, descA = null, descB = null, berjalan = false;

    async function loop() {
        if (!berjalan) return;
        try {
            const { hasil, ms } = await FaceKit.deteksi(video);
            FaceKit.gambar(overlay, video, hasil);
            $('infoJumlah').textContent = hasil.length;
            $('infoWaktu').textContent = ms + ' ms';
            panduan.className = 'panduan ' + (hasil.length === 1 ? 'ok' : (hasil.length > 1 ? 'salah' : ''));
            status.textContent = hasil.length === 1 ? 'Wajah terdeteksi ✔'
                : (hasil.length === 0 ? 'Posisikan wajah di dalam oval' : 'Terdeteksi lebih dari 1 wajah');
            terakhir = hasil.length === 1 ? hasil[0].descriptor : null;
        } catch (e) {
            status.textContent = 'Error: ' + e.message;
        }
        setTimeout(loop, 300);
    }

    function tampilkanJarak() {
        if (!descA || !descB) return;
        const j = FaceKit.jarak(descA, descB);
        const cocok = j < 0.5;
        $('hasilJarak').innerHTML = 'Jarak: <strong>' + j.toFixed(4) + '</strong> → ' +
            (cocok ? '<span class="badge bg-success">COCOK</span>' : '<span class="badge bg-danger">TIDAK COCOK</span>');
    }

    function ambil(target) {
        if (!terakhir) { alert('Pastikan tepat satu wajah terdeteksi.'); return; }
        const d = Array.from(terakhir);
        const teks = '[' + d.slice(0, 4).map((v) => v.toFixed(3)).join(', ') + ', … ] (' + d.length + ' angka)';
        if (target === 'A') { descA = d; $('descA').textContent = teks; } else { descB = d; $('descB').textContent = teks; }
        tampilkanJarak();
    }

    $('btnMulai').addEventListener('click', async () => {
        $('btnMulai').disabled = true;
        try {
            status.textContent = 'Memuat model wajah…';
            $('infoModel').textContent = 'memuat…';
            await FaceKit.muatModel();
            $('infoModel').textContent = 'siap (backend: ' + faceapi.tf.getBackend() + ')';
            status.textContent = 'Menyalakan kamera…';
            await FaceKit.nyalakanKamera(video);
            $('btnA').disabled = false;
            $('btnB').disabled = false;
            berjalan = true;
            loop();
        } catch (e) {
            status.textContent = e.message;
            $('infoModel').textContent = 'gagal';
            $('btnMulai').disabled = false;
        }
    });
    $('btnA').addEventListener('click', () => ambil('A'));
    $('btnB').addEventListener('click', () => ambil('B'));
})();
</script>
</body>
</html>
