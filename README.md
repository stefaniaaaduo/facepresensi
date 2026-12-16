# FacePresensi

Sistem presensi kuliah berbasis pengenalan wajah — Proyek Akhir Praktik Pemrograman Web dan Mobile.

Mahasiswa melakukan presensi dengan kamera (laptop/ponsel) setelah memasukkan **kode sesi 6 digit** yang tampil di layar dosen dan berganti setiap 60 detik. Wajah dideteksi di browser (face-api.js), lalu **descriptor 128 angka** dikirim ke server dan **dicocokkan di server** dengan wajah milik akun yang login (jarak Euclidean < 0,5).

- **URL publik (HTTPS):** `https://ISI-URL-DEPLOY-DI-SINI`
- **Repositori:** `https://github.com/ISI-USERNAME/facepresensi`
- **Video demo:** `https://youtu.be/qPA4xjYvcYY?si=lpi1mHgStw_6phGw`

---

## Anggota kelompok & pembagian tugas

| No | Nama | NIM | Tanggung jawab utama |
|----|------|-----|----------------------|
| 1 | Gita | 2405112113 | Dasar proyek & basis data, autentikasi & role (F01), master data & impor (F02), dashboard & peringatan (F09, F10), README, **P5 mode PWA**, deploy |
| 2 | Debora | 2405112077 | Pendaftaran & persetujuan wajah (F03), presensi kamera + pencocokan di server (F05), log percobaan (F12), riwayat, **P1 liveness detection** |
| 3 | Syauqi | 2405112137 | Sesi & kode dinamis (F04), koreksi status (F06), izin/sakit (F07), rekap & laporan + ekspor (F08, F11) |

> Tiap anggota melengkapi NIM-nya sendiri lewat commit.

---

## Teknologi

| Bagian | Teknologi |
|--------|-----------|
| Backend | PHP 8.2, CodeIgniter 4.7 |
| Basis data | MySQL / MariaDB |
| Pengenalan wajah | face-api.js (`@vladmandic/face-api`) — TinyFaceDetector, FaceLandmark68, FaceRecognitionNet |
| Tampilan | Bootstrap 5.3, Bootstrap Icons, Chart.js 4, DataTables 2 (tabel master data bisa dicari & dibagi per halaman) |
| Ekspor | PhpSpreadsheet (Excel), Dompdf (PDF) |

---

## Fitur

| Kode | Fitur | Lokasi utama |
|------|-------|--------------|
| F01 | Login 4 peran (admin, kaprodi, dosen, mahasiswa), password `password_hash` | `Controllers/Auth.php`, `Filters/AuthFilter.php` |
| F02 | CRUD prodi, kelas, mata kuliah, dosen, mahasiswa, jadwal + impor mahasiswa CSV/Excel | `Controllers/Admin/Master.php` |
| F03 | Pendaftaran wajah 5 sampel + consent, persetujuan admin (cek konsistensi & kemiripan dengan mahasiswa lain) | `Controllers/Api/Wajah.php`, `Controllers/Admin/Wajah.php` |
| F04 | Buka/tutup sesi, batas waktu otomatis, kode 6 digit berganti tiap 60 detik (HMAC-SHA256) | `Libraries/SesiPresensi.php`, `Controllers/Dosen/Sesi.php` |
| F05 | Presensi kamera: tolak 0 atau >1 wajah, pencocokan di server dengan wajah pemilik akun | `Controllers/Api/Presensi.php`, `Views/mahasiswa/presensi.php` |
| F06 | Status Hadir/Terlambat/Izin/Sakit/Alpa, koreksi manual dosen wajib alasan + log | `Controllers/Dosen/Sesi.php::koreksi` |
| F07 | Pengajuan izin/sakit + bukti PDF/JPG ≤ 2 MB, persetujuan dosen | `Controllers/Mahasiswa/Izin.php`, `Controllers/Dosen/Izin.php` |
| F08 | Rekap per pertemuan & per mata kuliah, persentase per mahasiswa | `Controllers/Laporan.php` |
| F09 | Peringatan kehadiran < 75% | `Controllers/Dashboard.php`, `Views/partials/berisiko.php` |
| F10 | Dashboard per peran + grafik kehadiran mingguan | `Controllers/Dashboard.php` |
| F11 | Laporan per kelas/prodi/periode, ekspor Excel & PDF (format daftar hadir) | `Controllers/Laporan.php`, `Libraries/Ekspor.php` |
| F12 | Log setiap percobaan presensi (cocok/tidak cocok/wajah tidak valid/kode salah/sesi tutup) | tabel `log_percobaan` |

### Fitur pengembangan (dipilih 2)

**P1 — Liveness detection (kedip / toleh)**
- Saat presensi, kamera membaca 68 titik wajah (face-api.js `faceLandmark68Net`).
- **Kedip:** dihitung *Eye Aspect Ratio* (EAR) kedua mata. Mata tertutup terdeteksi bila EAR turun di bawah 72% dari patokan mata terbuka, lalu harus terbuka kembali.
- **Toleh:** posisi ujung hidung relatif terhadap garis rahang; kepala harus menoleh (> 17% dari tengah) lalu kembali ke tengah.
- Tombol *Verifikasi & presensi* baru aktif setelah salah satu gerakan terdeteksi (berlaku 20 detik), dan status liveness ikut dikirim ke `POST /api/presensi`; server menolak permintaan tanpa liveness. Foto cetak atau foto di layar HP yang diam tidak bisa lolos.
- Kode: `buatLiveness()` di `public/assets/js/face.js`, dipakai di `app/Views/mahasiswa/presensi.php`.
- Keterbatasan: deteksi gerakan berjalan di browser, sehingga video rekaman orang yang berkedip masih mungkin lolos; pencocokan identitas tetap dilakukan di server.

**P5 — Mode PWA**
- `public/manifest.json` + ikon 192/512 px (termasuk *maskable*) → aplikasi bisa dipasang di layar utama HP (tombol **Pasang app** muncul otomatis bila browser mendukung).
- `public/sw.js` (service worker):
  - model face-api.js & pustaka dari CDN → *cache-first* (unduh sekali ±7 MB, berikutnya langsung dari cache, kamera siap jauh lebih cepat);
  - aset statis `/assets/` → *stale-while-revalidate*;
  - halaman & API tidak di-cache (data presensi selalu dari server); saat offline muncul halaman "Tidak ada koneksi internet".
- Service worker hanya aktif di HTTPS (situs deploy) atau `localhost`.

### Keamanan & privasi
- CSRF aktif global (form + header `X-CSRF-TOKEN` untuk `fetch`), semua query memakai *prepared statement* / Query Builder.
- Rate limit presensi **5 percobaan per menit** per akun; setelah 3 kali wajah tidak cocok, mahasiswa diarahkan ke dosen.
- Login dibatasi 10 percobaan per menit per IP; sesi diregenerasi setelah login.
- **Consent** sebelum pendaftaran wajah (UU No. 27/2022 PDP); mahasiswa yang menolak dicatat manual oleh dosen.
- Tombol **"Hapus data wajah saya"**.
- Yang disimpan hanya **descriptor**; foto sampel disimpan sementara di `writable/` (tidak bisa diakses langsung) dan **dihapus otomatis setelah disetujui/ditolak**.
- Bukti izin disimpan di `writable/uploads/izin`, hanya bisa dibuka pemilik, dosen pengampu, dan admin.

---

## Instalasi lokal (XAMPP)

**Kebutuhan:** PHP ≥ 8.1 dengan ekstensi `intl`, `mbstring`, `gd`, `zip`, `mysqli`; MySQL/MariaDB; Composer.

```bash
git clone https://github.com/ISI-USERNAME/facepresensi.git
cd facepresensi
composer install
```

1. **Basis data** — buka phpMyAdmin → tab **Import** → pilih `database/facepresensi.sql` → **Go**. File ini membuat database `facepresensi` beserta data contoh (2 prodi, 4 kelas, 40 mahasiswa, 8 pertemuan per mata kuliah).
2. **Konfigurasi** — salin `env` menjadi `.env`, lalu isi:
   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'
   app.indexPage = ''
   app.appTimezone = 'Asia/Jakarta'
   security.regenerate = false
   database.default.hostname = localhost
   database.default.database = facepresensi
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```
3. **Jalankan** — `php spark serve`, lalu buka <http://localhost:8080>.

> Kamera hanya bisa dipakai di `localhost` atau situs **HTTPS**. Untuk mencoba dari ponsel, gunakan URL deploy (HTTPS).

### Akun uji

Semua password: **`password123`**

| Peran | Username | Keterangan |
|-------|----------|------------|
| Admin akademik | `admin` | Master data, persetujuan wajah, laporan |
| Kaprodi | `kaprodi.ce`, `kaprodi.mi` | Dashboard & laporan prodinya |
| Dosen | `dosen1` … `dosen4` | `dosen1` mengampu Pemrograman Web CE-3A & CE-3B |
| Mahasiswa | `2405112001` … `2405112020` (CE), `2405112021` … `2405112040` (MI) | NIM sebagai username |

> Data wajah contoh berisi angka acak (bukan wajah asli). Untuk mencoba presensi, login sebagai mahasiswa → **Data Wajah** → **Daftar ulang** dengan wajah sendiri → setujui sebagai admin.
> Akun yang dibuat lewat Master Data/impor memakai password awal = NIM/NIDN.

---

## Dokumentasi REST API

Semua endpoint memakai sesi login (cookie) dan mengembalikan JSON `{"ok": true|false, ...}`. Request `POST` wajib menyertakan header CSRF (`X-CSRF-TOKEN`, nilainya dari meta tag `csrf-token`). Tanpa login → `401`; peran tidak sesuai → `403`.

### `POST /api/wajah/daftar` — mahasiswa
Mengirim 5 sampel wajah untuk didaftarkan (status *menunggu* persetujuan admin).

```json
{
  "descriptors": [[0.0123, -0.0456, "... 128 angka ..."], [...], [...], [...], [...]],
  "foto": ["data:image/jpeg;base64,...", "..."]
}
```
- `descriptors`: tepat 5 array berisi 128 angka. `foto` opsional (5 JPEG kecil untuk diperiksa admin).
- Ditolak bila belum consent (`403`), jumlah/format salah (`422`), atau 5 sampel tidak konsisten (jarak antar sampel > 0,6, `422`).

Respons sukses: `{"ok": true, "pesan": "Pendaftaran wajah terkirim. Tunggu persetujuan admin akademik."}`

### `GET /api/sesi/aktif` — mahasiswa
Daftar sesi yang sedang dibuka untuk kelas mahasiswa.
```json
{"ok": true, "data": [{"id": 33, "pertemuan_ke": 9, "mk": "Pemrograman Web", "dosen": "...", "ruang": "Lab Komputer 1",
  "dibuka": "2026-12-11 00:12:05", "batas_tutup": "2026-12-11 01:42:05", "status_saya": null}]}
```

### `GET /api/sesi/{id}/kode` — dosen pengampu
Kode 6 digit yang berlaku saat ini.
```json
{"ok": true, "status": "dibuka", "kode": "065209", "sisa_detik": 37, "batas_tutup": "2026-12-11 01:42:05"}
```

### `POST /api/presensi` — mahasiswa
```json
{"sesi_id": 33, "kode": "065209", "jumlah_wajah": 1, "descriptor": [0.0123, -0.0456, "... 128 angka ..."], "liveness": {"lolos": true, "cara": "kedip"}}
```
Urutan pemeriksaan di server: rate limit (5/menit, `429`) → sesi milik kelas (`404`) → sesi masih dibuka (`409`) → sudah presensi → consent → 3 kali gagal → kode sesi (`422`) → tepat 1 wajah & descriptor valid (`422`) → liveness lolos (`422`) → wajah sudah disetujui (`403`) → jarak Euclidean terhadap descriptor milik akun < 0,5. Setiap percobaan dicatat di `log_percobaan`.

Respons sukses:
```json
{"ok": true, "status": "hadir", "jarak": 0.2183, "waktu": "00:13", "pesan": "Presensi berhasil! Status: Hadir."}
```
Status `terlambat` bila presensi lebih dari 15 menit setelah jam mulai.

### `GET /api/sesi/{id}/rekap` — dosen pengampu
```json
{"ok": true, "status": "dibuka",
 "jumlah": {"hadir": 1, "terlambat": 0, "izin": 0, "sakit": 0, "alpa": 0, "belum": 19},
 "data": [{"mahasiswa_id": 1, "nim": "2405112001", "nama": "Andi Pratama", "status": "hadir", "waktu": "00:13:02", "jarak": 0.2183}]}
```

---

## Struktur basis data (ringkas)

`users` · `prodi` · `kelas` · `mahasiswa` · `dosen` · `mata_kuliah` · `jadwal` · `wajah_mahasiswa` (descriptor JSON) · `sesi_presensi` · `presensi` · `pengajuan_izin` · `log_percobaan` · `log_koreksi`

Skema lengkap dan data contoh: `database/facepresensi.sql`.

---

## Catatan penggunaan AI generatif

Sesuai ketentuan tugas, kelompok mencatat penggunaan AI generatif:

- **Alat:** Claude (Anthropic).
- **Dipakai untuk:** membantu menyusun kerangka kode controller, view, dan query; membuat generator data contoh SQL; menyusun draf README dan dokumentasi API; membantu langkah instalasi dan debugging.
- **Yang dikerjakan kelompok:** menentukan kebutuhan dan alur, menjalankan & menguji setiap fitur, memperbaiki error, menyesuaikan kode, melakukan deploy, membuat laporan dan video.
- Setiap anggota telah membaca dan memahami bagian kode yang menjadi tanggung jawabnya dan siap menjelaskannya saat presentasi.

> Sesuaikan bagian ini dengan penggunaan yang sebenarnya.

---

## Lisensi

Proyek akademik. CodeIgniter 4 berlisensi MIT.
