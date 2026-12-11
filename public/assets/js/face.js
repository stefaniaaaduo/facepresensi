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

    return { muatModel, nyalakanKamera, matikanKamera, deteksi, gambar, fotoKecil, keArray, jarak };
})();
