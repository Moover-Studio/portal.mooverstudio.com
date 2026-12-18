<?php
// views/login.php - sign-in screen. Users are listed in .env (PORTAL_USERS).
$error = null;
$email = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    $error = try_login($email, (string)($_POST['password'] ?? ''), !empty($_POST['remember']));
    if ($error === null) redirect('');
}
$noUsers = !portal_users();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk | Moover Portal</title>
    <link rel="icon" type="image/png" href="<?= asset('img/favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png'); ?>">
    <meta name="theme-color" content="#040A06">
    <link rel="stylesheet" href="<?= asset('css/app.css'); ?>">
</head>
<body>
    <main class="auth">
        <section class="auth-card" aria-labelledby="auth-title">
            <div class="brand brand--auth">
                <img src="<?= asset('img/logo-mooverstudio-white.png'); ?>" alt="Moover Studio" width="613" height="120">
            </div>

            <header class="auth-head">
                <h1 id="auth-title">Masuk ke Moover Portal</h1>
                <p>Inbox lead, artikel blog, dan data situs Moover Studio.</p>
            </header>

            <?php if ($noUsers): ?>
            <div class="alert alert-error">Belum ada akun. Tambahkan PORTAL_USERS di file .env (lihat .env.example).</div>
            <?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error); ?></div><?php endif; ?>

            <form class="auth-form" method="post" action="<?= url('masuk'); ?>">
                <?= csrf_field(); ?>
                <label class="field">
                    <span>Email</span>
                    <input type="email" name="email" value="<?= e($email); ?>" autocomplete="username" placeholder="nama@mooverstudio.com" required autofocus>
                </label>
                <label class="field">
                    <span>Kata sandi</span>
                    <span class="field-password">
                        <input type="password" name="password" id="password" autocomplete="current-password" placeholder="Kata sandi kamu" required>
                        <button type="button" class="toggle-password" aria-controls="password" aria-pressed="false">Lihat</button>
                    </span>
                </label>
                <label class="check">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya di perangkat ini (30 hari)</span>
                </label>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="auth-foot">Belum punya akun? Hubungi admin Moover Studio.</p>
        </section>
    </main>
    <script>
    (function () {
        var pwd = document.getElementById('password');
        var toggle = document.querySelector('.toggle-password');
        toggle.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Sembunyikan' : 'Lihat';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    })();
    </script>
</body>
</html>
