<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ---------------------------------------------------------------- publik
$routes->get('/', 'Auth::index');
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');

// Halaman uji coba face-api.js (milestone minggu 10)
$routes->get('tes-kamera', 'Home::tesKamera');

// ---------------------------------------------------------------- semua peran (wajib login)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'Dashboard::index');
});

// Foto sampel wajah: hanya pemilik & admin
$routes->get('wajah/foto/(:num)', 'FotoWajah::show/$1', ['filter' => 'auth:admin,mahasiswa']);

// Bukti izin: pemilik, dosen pengampu, admin (dicek lagi di controller)
$routes->get('izin/bukti/(:num)', 'BuktiIzin::show/$1', ['filter' => 'auth:admin,dosen,mahasiswa']);

// ---------------------------------------------------------------- laporan & rekap (F08, F11)
$routes->group('laporan', ['filter' => 'auth:admin,kaprodi,dosen'], static function ($routes) {
    $routes->get('/', 'Laporan::index');
    $routes->get('excel', 'Laporan::excel');
    $routes->get('pdf', 'Laporan::pdf');
    $routes->get('jadwal/(:num)', 'Laporan::jadwal/$1');
    $routes->get('jadwal/(:num)/pdf', 'Laporan::jadwalPdf/$1');
    $routes->get('jadwal/(:num)/excel', 'Laporan::jadwalExcel/$1');
    $routes->get('sesi/(:num)', 'Laporan::sesi/$1');
});

// F12 - log percobaan presensi: admin (semua) dan dosen (sesinya sendiri)
$routes->get('log-percobaan', 'LogPercobaan::index', ['filter' => 'auth:admin,dosen']);

// ---------------------------------------------------------------- admin akademik
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('wajah', 'Admin\Wajah::index');
    $routes->post('wajah/setujui/(:num)', 'Admin\Wajah::setujui/$1');
    $routes->post('wajah/tolak/(:num)', 'Admin\Wajah::tolak/$1');

    // Master data (F02)
    $routes->get('master', static fn () => redirect()->to(site_url('admin/master/prodi')));
    $routes->get('master/mahasiswa/template', 'Admin\Master::template');
    $routes->post('master/mahasiswa/impor', 'Admin\Master::impor');
    $routes->get('master/(:segment)', 'Admin\Master::index/$1');
    $routes->post('master/(:segment)', 'Admin\Master::simpan/$1');
    $routes->post('master/(:segment)/hapus/(:num)', 'Admin\Master::hapus/$1/$2');
    $routes->post('master/(:segment)/reset/(:num)', 'Admin\Master::reset/$1/$2');
});

// ---------------------------------------------------------------- mahasiswa
$routes->group('mahasiswa', ['filter' => 'auth:mahasiswa'], static function ($routes) {
    $routes->get('wajah', 'Mahasiswa\Wajah::index');
    $routes->post('wajah/consent', 'Mahasiswa\Wajah::consent');
    $routes->post('wajah/hapus', 'Mahasiswa\Wajah::hapus');
    $routes->get('presensi', 'Mahasiswa\Presensi::index');
    $routes->get('riwayat', 'Mahasiswa\Riwayat::index');
    $routes->get('izin', 'Mahasiswa\Izin::index');
    $routes->post('izin', 'Mahasiswa\Izin::simpan');
});

// ---------------------------------------------------------------- dosen
$routes->group('dosen', ['filter' => 'auth:dosen'], static function ($routes) {
    $routes->post('sesi/buka/(:num)', 'Dosen\Sesi::buka/$1');
    $routes->get('sesi/(:num)', 'Dosen\Sesi::show/$1');
    $routes->post('sesi/(:num)/tutup', 'Dosen\Sesi::tutup/$1');
    $routes->post('sesi/(:num)/koreksi', 'Dosen\Sesi::koreksi/$1');
    $routes->get('izin', 'Dosen\Izin::index');
    $routes->post('izin/(:num)/setujui', 'Dosen\Izin::setujui/$1');
    $routes->post('izin/(:num)/tolak', 'Dosen\Izin::tolak/$1');
});

// ---------------------------------------------------------------- REST API (JSON)
$routes->group('api', static function ($routes) {
    $routes->post('wajah/daftar', 'Api\Wajah::daftar', ['filter' => 'auth:mahasiswa']);
    $routes->get('sesi/aktif', 'Api\Sesi::aktif', ['filter' => 'auth:mahasiswa']);
    $routes->get('sesi/(:num)/kode', 'Api\Sesi::kode/$1', ['filter' => 'auth:dosen']);
    $routes->get('sesi/(:num)/rekap', 'Api\Sesi::rekap/$1', ['filter' => 'auth:dosen']);
    $routes->post('presensi', 'Api\Presensi::simpan', ['filter' => 'auth:mahasiswa']);
});
