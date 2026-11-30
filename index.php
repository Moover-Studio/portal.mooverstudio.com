<?php
// portal.mooverstudio.com - internal portal for the Moover Studio team.
// Login screen (UI only). Authentication is not wired up yet: the form does
// not send anything until a backend exists (see CLAUDE.md).
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk | Moover Portal</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/app.css?v=2">
</head>
<body>
    <main class="auth">
        <section class="auth-card" aria-labelledby="auth-title">
            <img src="assets/img/logo-mooverstudio.png" alt="Moover Studio" class="logo" width="500" height="225">

            <header class="auth-head">
                <h1 id="auth-title">Masuk ke Moover Portal</h1>
                <p>Ruang kerja internal tim Moover Studio.</p>
            </header>

            <form class="auth-form" id="login-form" method="post" action="" novalidate>
                <label class="field">
                    <span>Email</span>
                    <input type="email" name="email" autocomplete="username" placeholder="nama@mooverstudio.com" required>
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
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <p class="form-note" id="form-note" role="status" hidden></p>

                <button type="submit" class="btn-primary">Masuk</button>
            </form>

            <p class="auth-foot">Belum punya akun? Hubungi admin Moover Studio.</p>
        </section>
    </main>

    <script>
    (function () {
        var form = document.getElementById('login-form');
        var note = document.getElementById('form-note');
        var pwd = document.getElementById('password');
        var toggle = document.querySelector('.toggle-password');

        toggle.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Sembunyikan' : 'Lihat';
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        });

        // UI only for now: validate, then explain that login isn't active yet.
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            form.classList.add('was-validated');
            note.hidden = false;
            if (!form.checkValidity()) {
                note.className = 'form-note is-error';
                note.textContent = 'Isi email dan kata sandi dengan benar.';
                return;
            }
            note.className = 'form-note';
            note.textContent = 'Login belum aktif. Sistem akun sedang disiapkan.';
        });
    })();
    </script>
</body>
</html>
