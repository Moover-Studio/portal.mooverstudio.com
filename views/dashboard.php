<?php
// views/dashboard.php - summary: new leads, follow-ups due, estimates from the pricing calculator, blog state.
$leads = api_data('leads');
$posts = api_data('posts');
$meta = api_data('meta', [], ['lead_statuses' => []]);
$statuses = $meta['lead_statuses'] ?? [];

$since = date('c', strtotime('-30 days'));
$recent = array_filter($leads, fn($l) => ($l['time'] ?? '') >= $since);
$pricing = array_filter($recent, fn($l) => ($l['source'] ?? '') === 'pricing');
$estimateSum = array_sum(array_map(fn($l) => (int)($l['estimate']['total'] ?? 0), $pricing));
$new = array_filter($leads, fn($l) => ($l['status'] ?? 'new') === 'new');
$today = date('Y-m-d');
$due = array_filter($leads, fn($l) => !empty($l['follow_up']) && $l['follow_up'] <= $today && !in_array($l['status'] ?? '', ['won', 'lost', 'spam'], true));
usort($due, fn($a, $b) => strcmp($a['follow_up'], $b['follow_up']));
$states = array_count_values(array_column($posts, 'state'));

$user = current_user();
$hour = (int)date('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));

layout_start('Ringkasan', 'home');
page_head($greet . ', ' . explode(' ', $user['name'])[0], 'Ini yang masuk dari mooverstudio.com dan kondisi blog hari ini.');
?>

<section class="stats" aria-label="Angka utama">
    <a class="stat stat--accent" href="<?= url('inbox?status=new'); ?>">
        <span class="stat-label">Lead baru</span>
        <span class="stat-value"><?= count($new); ?></span>
        <span class="stat-note">belum ditindaklanjuti</span>
    </a>
    <a class="stat" href="<?= url('inbox'); ?>">
        <span class="stat-label">Lead 30 hari</span>
        <span class="stat-value"><?= count($recent); ?></span>
        <span class="stat-note"><?= count($recent) - count($pricing); ?> form kontak · <?= count($pricing); ?> kalkulator</span>
    </a>
    <a class="stat" href="<?= url('inbox?source=pricing'); ?>">
        <span class="stat-label">Nilai estimasi 30 hari</span>
        <span class="stat-value stat-value--sm"><?= rupiah($estimateSum); ?></span>
        <span class="stat-note">total dari kalkulator harga</span>
    </a>
    <a class="stat" href="<?= url('blog'); ?>">
        <span class="stat-label">Artikel terbit</span>
        <span class="stat-value"><?= $states['published'] ?? 0; ?></span>
        <span class="stat-note"><?= $states['draft'] ?? 0; ?> draft · <?= $states['scheduled'] ?? 0; ?> terjadwal</span>
    </a>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <h2>Lead terbaru</h2>
            <a href="<?= url('inbox'); ?>" class="link">Buka inbox</a>
        </div>
        <?php if (!$leads): ?>
        <p class="muted">Belum ada lead masuk.</p>
        <?php else: ?>
        <ul class="list">
            <?php foreach (array_slice($leads, 0, 6) as $l): ?>
            <li>
                <a class="list-row" href="<?= url('inbox/' . $l['id']); ?>">
                    <span class="list-icon<?= ($l['source'] ?? '') === 'pricing' ? ' is-calc' : ''; ?>"><?= icon(($l['source'] ?? '') === 'pricing' ? 'calc' : 'mail'); ?></span>
                    <span class="list-main">
                        <strong><?= ($l['name'] ?? '') !== '' ? e($l['name']) : '<em>Tanpa data kontak</em>'; ?></strong>
                        <small><?= ($l['source'] ?? '') === 'pricing' && !empty($l['estimate']) ? 'Estimasi ' . rupiah((int)$l['estimate']['total']) : e(mb_strimwidth(preg_replace('/\s+/', ' ', $l['message'] ?? ''), 0, 70, '…')); ?></small>
                    </span>
                    <span class="list-side">
                        <span class="badge badge-<?= e($l['status']); ?>"><?= e($statuses[$l['status']] ?? $l['status']); ?></span>
                        <small><?= ago($l['time'] ?? ''); ?></small>
                    </span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Follow-up jatuh tempo</h2></div>
            <?php if (!$due): ?>
            <p class="muted">Tidak ada follow-up untuk hari ini.</p>
            <?php else: ?>
            <ul class="list">
                <?php foreach (array_slice($due, 0, 5) as $l): ?>
                <li>
                    <a class="list-row" href="<?= url('inbox/' . $l['id']); ?>">
                        <span class="list-main">
                            <strong><?= e($l['name'] !== '' ? $l['name'] : 'Tanpa data kontak'); ?></strong>
                            <small><?= e($l['note'] !== '' ? mb_strimwidth($l['note'], 0, 60, '…') : 'Tanpa catatan'); ?></small>
                        </span>
                        <span class="list-side"><small class="<?= $l['follow_up'] < $today ? 'text-danger' : ''; ?>"><?= $l['follow_up'] < $today ? 'Lewat ' : ''; ?><?= tgl($l['follow_up']); ?></small></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Artikel terakhir diubah</h2>
                <a href="<?= url('blog/baru'); ?>" class="link">Tulis artikel</a>
            </div>
            <?php $byUpdate = $posts; usort($byUpdate, fn($a, $b) => strcmp($b['updated'] ?? '', $a['updated'] ?? '')); ?>
            <ul class="list">
                <?php foreach (array_slice($byUpdate, 0, 4) as $p): ?>
                <li>
                    <a class="list-row" href="<?= url('blog/' . $p['slug']); ?>">
                        <span class="list-main"><strong><?= e($p['title']); ?></strong><small><?= e($p['category']); ?> · diubah <?= ago($p['updated'] ?? ''); ?></small></span>
                        <span class="list-side"><?= state_badge($p['state']); ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<?php layout_end(); ?>
