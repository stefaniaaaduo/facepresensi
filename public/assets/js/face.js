/*
 * FacePresensi - pembungkus face-api.js (@vladmandic/face-api).
 * Browser hanya MENDETEKSI wajah dan MENGHITUNG descriptor (128 angka).
 * Pencocokan wajah dilakukan di server (PHP), bukan di sini.
 *
 * Butuh: <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1/dist/face-api.js"></script>
 */
window.FaceKit = (function () {
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1/model/';
    let modelSiap = null;

    /** Muat 3 model: detektor wajah ringan, 68 titik wajah, dan pengenal wajah. */
    function muatModel() {
        if (!modelSiap) {
            modelSiap = (async () => {
                if (typeof faceapi === 'undefined') {
                    throw new Error('Pustaka face-api.js gagal dimuat. Periksa koneksi internet.');
                }
                await faceapi.tf.ready();
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                ]);
            })();
        }
        return modelSiap;
    }

    /** Nyalakan kamera depan. Kamera hanya bisa diakses lewat HTTPS atau localhost. */
    async function nyalakanKamera(video) {
        if (!window.isSecureContext) {
            throw new Error('Kamera hanya bisa diakses lewat HTTPS (atau localhost). Buka aplikasi lewat alamat https://');
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Browser ini tidak mendukung akses kamera. Gunakan Chrome atau Safari terbaru.');
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            });
            video.setAttribute('playsinline', '');
            video.muted = true;
            video.srcObject = stream;
            await video.play();
            return stream;
        } catch (e) {
            if (e.name === 'NotAllowedError') throw new Error('Izin kamera ditolak. Izinkan akses kamera di pengaturan browser lalu muat ulang halaman.');
            if (e.name === 'NotFoundError') throw new Error('Kamera tidak ditemukan di perangkat ini.');
            throw new Error('Kamera tidak bisa dinyalakan: ' + e.message);
        }
    }

    function matikanKamera(stream) {
        if (stream) stream.getTracks().forEach((t) => t.stop());
    }

    /**
     * Deteksi SEMUA wajah di frame video + descriptor masing-masing.
     * Dipakai untuk aturan F05: tolak jika 0 atau lebih dari 1 wajah.
     */
    async function deteksi(video) {
        const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
        const mulai = performance.now();
        const hasil = await faceapi.detectAllFaces(video, opsi).withFaceLandmarks().withFaceDescriptors();
        return { hasil, ms: Math.round(performance.now() - mulai) };
    }

    /**
     * Deteksi cepat tanpa descriptor (hanya kotak + 68 titik wajah).
     * Dipakai di loop kamera dan untuk liveness, supaya ringan di ponsel.
     */
    async function deteksiCepat(video) {
        const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });
        return faceapi.detectAllFaces(video, opsi).withFaceLandmarks();
    }

    // ------------------------------------------------------------------ P1: liveness detection
    const jarak2 = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

    /** Eye Aspect Ratio: kecil saat mata tertutup. titik = 6 titik satu mata. */
    function rasioMata(t) {
        return (jarak2(t[1], t[5]) + jarak2(t[2], t[4])) / (2 * jarak2(t[0], t[3]));
    }

    /**
     * Pelacak liveness: lolos jika terdeteksi KEDIP (mata tertutup lalu terbuka lagi)
     * atau TOLEH (hidung bergeser ke kiri/kanan lalu kembali ke tengah).
     * Foto/layar diam tidak bisa berkedip, sehingga presensi dengan foto ditolak.
     */
    function buatLiveness() {
        let dasar = 0, tertutup = false, menoleh = false, lolos = null, waktuLolos = 0;
        return {
            perbarui(det) {
                const lm = det.landmarks;
                // --- kedip
                const ear = (rasioMata(lm.getLeftEye()) + rasioMata(lm.getRightEye())) / 2;
                if (!dasar) dasar = ear;
                if (ear > dasar * 0.85) dasar = dasar * 0.9 + ear * 0.1; // perbarui patokan saat mata terbuka
                if (dasar > 0.15 && ear < dasar * 0.72) tertutup = true;
                else if (tertutup && ear > dasar * 0.88) { tertutup = false; this.tandai('kedip'); }
                // --- toleh
                const rahang = lm.getJawOutline(), hidung = lm.getNose()[3];
                const posisi = (hidung.x - rahang[0].x) / (rahang[16].x - rahang[0].x);
                if (Math.abs(posisi - 0.5) > 0.17) menoleh = true;
                else if (menoleh && Math.abs(posisi - 0.5) < 0.08) { menoleh = false; this.tandai('toleh'); }
                return { ear: Math.round(ear * 1000) / 1000, posisi: Math.round(posisi * 100) / 100 };
            },
            tandai(cara) { if (!lolos) { lolos = cara; waktuLolos = Date.now(); } },
            /** Lolos berlaku 20 detik. */
            lolos() {
                if (lolos && Date.now() - waktuLolos > 20000) this.reset();
                return lolos;
            },
            reset() { dasar = 0; tertutup = false; menoleh = false; lolos = null; waktuLolos = 0; },
        };
    }

    /** Gambar kotak wajah di atas video. */
    function gambar(canvas, video, hasil) {
        const ukuran = { width: video.videoWidth, height: video.videoHeight };
        if (!ukuran.width) return;
        canvas.width = ukuran.width;
        canvas.height = ukuran.height;
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        const warna = hasil.length === 1 ? '#22c55e' : '#ef4444';
        hasil.forEach((h) => {
            const b = h.detection.box;
            ctx.lineWidth = 4;
            ctx.strokeStyle = warna;
            ctx.strokeRect(b.x, b.y, b.width, b.height);
        });
    }

    /** Ambil foto kecil (data URL JPEG) dari video, untuk pratinjau sampel. */
    function fotoKecil(video, lebar = 160) {
        const c = document.createElement('canvas');
        c.width = lebar;
        c.height = Math.round(lebar * video.videoHeight / video.videoWidth);
        c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
        return c.toDataURL('image/jpeg', 0.8);
    }

    /** Float32Array -> array biasa dengan 6 angka desimal (untuk dikirim ke server). */
    function keArray(descriptor) {
        return Array.from(descriptor, (v) => Math.round(v * 1e6) / 1e6);
    }

    /** Jarak Euclidean - HANYA untuk halaman tes, bukan untuk presensi. */
    function jarak(a, b) {
        let s = 0;
        for (let i = 0; i < a.length; i++) { const d = a[i] - b[i]; s += d * d; }
        return Math.sqrt(s);
    }

    return { muatModel, nyalakanKamera, matikanKamera, deteksi, deteksiCepat, buatLiveness, gambar, fotoKecil, keArray, jarak };
})();
