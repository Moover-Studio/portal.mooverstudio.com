<?php
// portal.mooverstudio.com - internal dashboard for the Moover Studio team.
// Front controller: .htaccess sends /{page}/{id} here as ?p=page&id=id.
//   /masuk          login            /             summary
//   /inbox[/{id}]   leads from the site (pricing calculator + contact form)
//   /blog           articles         /blog/baru    new article      /blog/{slug}   edit
//   /keluar         sign out (POST)
// Data lives on mooverstudio.com and is read/written through its API (includes/api.php).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/api.php';
require __DIR__ . '/includes/layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$page = preg_replace('/[^a-z-]/', '', $_GET['p'] ?? '');
$id = preg_replace('/[^a-z0-9-]/', '', $_GET['id'] ?? '');
$apiError = null;

if ($page === 'keluar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    logout();
    redirect('masuk');
}

if (!current_user()) {
    if ($page !== 'masuk') redirect('masuk');
    require __DIR__ . '/views/login.php';
    exit;
}
if ($page === 'masuk') redirect('');

$views = ['' => 'dashboard', 'inbox' => 'inbox', 'blog' => $id === '' ? 'blog-list' : 'blog-edit'];
if (!isset($views[$page])) {
    http_response_code(404);
    layout_start('Tidak ditemukan', '');
    echo '<div class="empty"><h1>Halaman tidak ditemukan</h1><p><a href="' . url() . '">Kembali ke ringkasan</a></p></div>';
    layout_end();
    exit;
}
require __DIR__ . '/views/' . $views[$page] . '.php';
