<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return redirect()->to(site_url('login'));
    }

    /** Halaman uji coba kamera + face-api.js (milestone minggu 10). */
    public function tesKamera()
    {
        return view('tes_kamera');
    }
}
