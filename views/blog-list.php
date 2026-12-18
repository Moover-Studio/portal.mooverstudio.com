<?php
// views/blog-list.php - every article of the mooverstudio.com blog, filterable by state.
$posts = api_data('posts');
$state = in_array($_GET['state'] ?? '', ['published', 'scheduled', 'draft'], true) ? $_GET['state'] : '';
$counts = array_count_values(array_column($posts, 'state'));
$shown = $state ? array_values(array_filter($posts, fn($p) => $p['state'] === $state)) : $posts;

layout_start('Blog', 'blog');
page_head('Blog', 'Artikel di mooverstudio.com/id/blog. Artikel terbit langsung tampil di situs dan sitemap.',
    '<a class="btn btn-primary" href="' . url('blog/baru') . '">' . icon('plus') . 'Tulis artikel</a>');
?>

<div class="filters">
    <div class="segmented" role="group" aria-label="Status artikel">
        <?php foreach (['' => 'Semua', 'published' => 'Terbit', 'scheduled' => 'Terjadwal', 'draft' => 'Draft'] as $val => $label): ?>
        <a href="<?= url('blog' . ($val ? '?state=' . $val : '')); ?>" class="<?= $state === $val ? 'is-active' : ''; ?>"><?= $label; ?> <span><?= $val ? ($counts[$val] ?? 0) : count($posts); ?></span></a>
        <?php endforeach; ?>
    </div>
</div>

<section class="card card--flush">
    <?php if (!$shown): ?>
    <div class="empty">
        <?= icon('blog'); ?>
        <p><?= $posts ? 'Tidak ada artikel dengan status ini.' : 'Belum ada artikel.'; ?></p>
        <a class="btn btn-primary" href="<?= url('blog/baru'); ?>"><?= icon('plus'); ?>Tulis artikel</a>
    </div>
    <?php else: ?>
    <ul class="posts">
        <?php foreach ($shown as $p): ?>
        <li class="post-row">
            <a class="post-thumb" href="<?= url('blog/' . $p['slug']); ?>" tabindex="-1" aria-hidden="true">
                <?php if (!empty($p['image_urls']['thumb'])): ?><img src="<?= e($p['image_urls']['thumb']); ?>" alt="" width="160" height="90" loading="lazy"><?php endif; ?>
            </a>
            <div class="post-main">
                <a class="post-title" href="<?= url('blog/' . $p['slug']); ?>"><?= e($p['title']); ?></a>
                <p class="muted small">
                    <?= e($p['category']); ?> · <?= tgl($p['date']); ?>
                    <?php if (!empty($p['keyword'])): ?> · kata kunci: <strong><?= e($p['keyword']); ?></strong><?php endif; ?>
                    <?php if (!empty($p['goal'])): ?> · <?= e($p['goal']); ?><?php endif; ?>
                </p>
            </div>
            <div class="post-side">
                <?= state_badge($p['state']); ?>
                <a class="icon-btn" href="<?= e($p['state'] === 'published' ? $p['url'] : $p['preview_url']); ?>" target="_blank" rel="noopener" title="<?= $p['state'] === 'published' ? 'Buka di situs' : 'Pratinjau'; ?>" aria-label="<?= $p['state'] === 'published' ? 'Buka di situs' : 'Pratinjau'; ?>"><?= icon('ext'); ?></a>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<?php layout_end(); ?>
