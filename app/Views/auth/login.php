<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <?= view('partials/pwa') ?>
</head>
<body class="login-bg d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-11 col-sm-8 col-md-6 col-lg-4">
            <div class="text-center text-white mb-4">
                <i class="bi bi-person-check-fill display-4"></i>
                <h1 class="h3 fw-bold mt-2 mb-0">FacePresensi</h1>
                <div class="opacity-75">Presensi kuliah dengan pengenalan wajah</div>
                <div class="small opacity-75">Politeknik Negeri Medan</div>
            </div>
            <div class="card border-0 shadow-lg">
                <div class="card-body p-4">
                    <?= view('partials/flash') ?>
                    <form action="<?= site_url('login') ?>" method="post" autocomplete="on">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username / NIM</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username"
                                       value="<?= esc(old('username')) ?>" maxlength="50" required autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="text-center mt-3">
                <button type="button" class="btn btn-light btn-sm btn-pasang d-none"><i class="bi bi-download"></i> Pasang aplikasi di perangkat ini</button>
            </div>
            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" maxlength="100" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk
                        </button>
                    </form>
                </div>
            </div>
            <p class="text-center text-white-50 small mt-3">
                Akun uji: admin, kaprodi.tk, dosen1, 202531001 · password: password123
            </p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
