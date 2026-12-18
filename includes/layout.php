<?php
// includes/layout.php - page frame: sidebar navigation, top bar, flash messages.

function icon(string $name): string {
    $paths = [
        'home'   => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
        'inbox'  => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'blog'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'site'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu'   => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'calc'   => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h4"/>',
        'mail'   => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'chat'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'ext'    => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'trash'  => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'down'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'back'   => '<path d="m15 18-6-6 6-6"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

// Number of new leads for the sidebar badge (one API call, cached for the request)
function new_lead_count(): int {
    $leads = api_data('leads');
    return count(array_filter($leads, fn($l) => ($l['status'] ?? 'new') === 'new'));
}

function layout_start(string $title, string $active): void {
    global $apiError;
    $user = current_user();
    $site = env('MOOVER_SITE_URL', 'https://mooverstudio.com');
    $badge = new_lead_count();
    $nav = [['', 'home', 'Ringkasan'], ['inbox', 'inbox', 'Inbox'], ['blog', 'blog', 'Blog']];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title); ?> | Moover Portal</title>
    <link rel="icon" type="image/png" href="<?= asset('img/favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png'); ?>">
    <meta name="theme-color" content="#040A06">
    <link rel="stylesheet" href="<?= asset('css/app.css'); ?>">
</head>
<body class="app">
    <aside class="sidebar" id="sidebar">
        <a href="<?= url(); ?>" class="brand">
            <img src="<?= asset('img/logo-mooverstudio-white.png'); ?>" alt="Moover Studio" width="613" height="120">
        </a>
        <nav class="nav" aria-label="Menu utama">
            <?php foreach ($nav as [$path, $ic, $label]): ?>
            <a href="<?= url($path); ?>" class="nav-link<?= $active === $ic ? ' is-active' : ''; ?>"<?= $active === $ic ? ' aria-current="page"' : ''; ?>>
                <?= icon($ic); ?><span><?= $label; ?></span>
                <?php if ($ic === 'inbox' && $badge): ?><span class="nav-badge" title="Lead baru"><?= $badge; ?></span><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <a href="<?= e($site); ?>" class="nav-link" target="_blank" rel="noopener"><?= icon('site'); ?><span>Lihat situs</span></a>
            <div class="user">
                <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))); ?></span>
                <span class="user-text"><strong><?= e($user['name']); ?></strong><small><?= e($user['email']); ?></small></span>
                <form method="post" action="<?= url('keluar'); ?>"><?= csrf_field(); ?><button type="submit" class="icon-btn" title="Keluar" aria-label="Keluar"><?= icon('logout'); ?></button></form>
            </div>
        </div>
    </aside>
    <div class="sidebar-scrim" data-nav-close></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn" data-nav-open aria-label="Buka menu" aria-controls="sidebar"><?= icon('menu'); ?></button>
            <span class="topbar-title"><?= e($title); ?></span>
        </header>
        <main class="content">
            <?php if ($apiError): ?><div class="alert alert-error" role="alert"><?= e($apiError); ?></div><?php endif; ?>
            <?php foreach (flashes() as [$type, $msg]): ?>
            <div class="alert alert-<?= e($type); ?>" role="status"><?= e($msg); ?></div>
            <?php endforeach; ?>
<?php
}

function layout_end(array $scripts = []): void { ?>
        </main>
    </div>
    <script src="<?= asset('js/app.js'); ?>"></script>
    <?php foreach ($scripts as $s): ?><script src="<?= asset('js/' . $s); ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}

// Article state from the API: published, scheduled (published with a future date) or draft
function state_badge(string $state): string {
    $labels = ['published' => 'Terbit', 'scheduled' => 'Terjadwal', 'draft' => 'Draft'];
    return '<span class="badge badge-' . e($state) . '">' . ($labels[$state] ?? e($state)) . '</span>';
}

// Page heading with optional actions on the right
function page_head(string $title, string $desc = '', string $actions = ''): void { ?>
    <div class="page-head">
        <div>
            <h1><?= e($title); ?></h1>
            <?php if ($desc): ?><p><?= $desc; ?></p><?php endif; ?>
        </div>
        <?php if ($actions): ?><div class="page-actions"><?= $actions; ?></div><?php endif; ?>
    </div>
<?php }
