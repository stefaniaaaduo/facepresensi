<?php
/**
 * P5 - Mode PWA: manifest, ikon, dan pendaftaran service worker.
 * Dipanggil di <head> layout utama dan halaman login.
 */
?>
<link rel="manifest" href="<?= base_url('manifest.json') ?>">
<meta name="theme-color" content="#0d6efd">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="FacePresensi">
<link rel="apple-touch-icon" href="<?= base_url('assets/icons/apple-touch-icon.png') ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/icons/icon-192.png') ?>">
<script>
    // Daftarkan service worker (hanya jalan di HTTPS atau localhost)
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('<?= base_url('sw.js') ?>', { scope: '<?= rtrim(base_url('/'), '/') ?>/' })
                .catch((e) => console.warn('Service worker gagal didaftarkan:', e));
        });
    }
    // Tombol "Pasang aplikasi" muncul jika browser mendukung pemasangan
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        window.__promptPasang = e;
        document.querySelectorAll('.btn-pasang').forEach((b) => b.classList.remove('d-none'));
    });
    document.addEventListener('click', async (e) => {
        const tombol = e.target.closest('.btn-pasang');
        if (!tombol || !window.__promptPasang) return;
        window.__promptPasang.prompt();
        await window.__promptPasang.userChoice;
        window.__promptPasang = null;
        document.querySelectorAll('.btn-pasang').forEach((b) => b.classList.add('d-none'));
    });
</script>
