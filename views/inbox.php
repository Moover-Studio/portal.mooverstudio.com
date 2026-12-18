<?php
// views/inbox.php - leads from mooverstudio.com: the pricing calculator (source "pricing") and the
// home contact form. List with filters on the left, the selected lead on the right (/inbox/{id}).
$meta = api_data('meta', [], ['lead_statuses' => [], 'services' => []]);
$statuses = $meta['lead_statuses'] ?? [];
$services = $meta['services'] ?? [];
$filters = [
    'source' => in_array($_GET['source'] ?? '', ['pricing', 'contact'], true) ? $_GET['source'] : '',
    'status' => array_key_exists($_GET['status'] ?? '', $statuses) ? $_GET['status'] : '',
    'q' => trim((string)($_GET['q'] ?? '')),
];
$qs = http_build_query(array_filter($filters));
$back = 'inbox' . ($qs ? '?' . $qs : '');

// ---- actions ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $leadId = preg_replace('/[^a-f0-9]/', '', (string)($_POST['id'] ?? ''));
    if (($_POST['action'] ?? '') === 'delete') {
        $res = api('lead.delete', [], ['id' => $leadId]);
        flash($res['ok'] ? 'Lead dihapus.' : $res['error'], $res['ok'] ? 'ok' : 'error');
        redirect($back);
    }
    $res = api('lead.update', [], [
        'id' => $leadId,
        'status' => (string)($_POST['status'] ?? 'new'),
        'note' => (string)($_POST['note'] ?? ''),
        'follow_up' => (string)($_POST['follow_up'] ?? ''),
    ]);
    flash($res['ok'] ? 'Perubahan disimpan.' : $res['error'], $res['ok'] ? 'ok' : 'error');
    redirect('inbox/' . $leadId . ($qs ? '?' . $qs : ''));
}

$leads = api_data('leads');
$source = fn($l) => ($l['source'] ?? '') === 'pricing' ? 'pricing' : 'contact';
$shown = array_values(array_filter($leads, function ($l) use ($filters, $source) {
    if ($filters['source'] && $source($l) !== $filters['source']) return false;
    if ($filters['status'] && ($l['status'] ?? 'new') !== $filters['status']) return false;
    if ($filters['q'] !== '') {
        $hay = mb_strtolower(implode(' ', [$l['name'] ?? '', $l['company'] ?? '', $l['email'] ?? '', $l['phone'] ?? '', $l['message'] ?? '', $l['note'] ?? '']));
        if (mb_strpos($hay, mb_strtolower($filters['q'])) === false) return false;
    }
    return true;
}));

// ---- CSV export of the filtered list ----
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads-mooverstudio-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // Excel reads UTF-8 with a BOM
    fputcsv($out, ['Waktu', 'Sumber', 'Nama', 'Perusahaan', 'Email', 'WhatsApp', 'Layanan', 'Estimasi', 'Pesan', 'Status', 'Follow-up', 'Catatan']);
    foreach ($shown as $l) {
        fputcsv($out, [
            $l['time'] ?? '', $source($l) === 'pricing' ? 'Kalkulator harga' : 'Form kontak', $l['name'] ?? '', $l['company'] ?? '', $l['email'] ?? '', $l['phone'] ?? '',
            implode(', ', array_map(fn($s) => $services[$s] ?? $s, $l['services'] ?? [])), $l['estimate']['total'] ?? '',
            $l['message'] ?? '', $statuses[$l['status']] ?? $l['status'], $l['follow_up'] ?? '', $l['note'] ?? '',
        ]);
    }
    exit;
}

$selected = null;
foreach ($leads as $l) if ($l['id'] === $id) $selected = $l;
$counts = ['pricing' => 0, 'contact' => 0];
foreach ($leads as $l) $counts[$source($l)]++;

// WhatsApp link: 08xx -> 628xx
$wa = function ($phone) {
    $d = preg_replace('/\D+/', '', (string)$phone);
    if ($d === '') return '';
    if (strpos($d, '0') === 0) $d = '62' . substr($d, 1);
    return 'https://wa.me/' . $d;
};

layout_start($selected ? ($selected['name'] ?: 'Lead tanpa nama') . ' · Inbox' : 'Inbox', 'inbox');
page_head('Inbox', 'Semua pesan dari form kontak dan kalkulator harga di mooverstudio.com.',
    '<a class="btn btn-ghost" href="' . url('inbox?' . http_build_query(array_filter($filters) + ['export' => 'csv'])) . '">' . icon('down') . 'Export CSV</a>');
?>

<form class="filters" method="get" action="<?= url('inbox'); ?>">
    <div class="segmented" role="group" aria-label="Sumber">
        <?php foreach (['' => ['Semua', count($leads)], 'pricing' => ['Kalkulator harga', $counts['pricing']], 'contact' => ['Form kontak', $counts['contact']]] as $val => [$label, $n]): ?>
        <a href="<?= url(rtrim('inbox?' . http_build_query(array_filter(['source' => $val] + $filters, 'strlen')), '?')); ?>" class="<?= $filters['source'] === $val ? 'is-active' : ''; ?>"<?= $filters['source'] === $val ? ' aria-current="true"' : ''; ?>><?= $label; ?> <span><?= $n; ?></span></a>
        <?php endforeach; ?>
    </div>
    <?php if ($filters['source']): ?><input type="hidden" name="source" value="<?= e($filters['source']); ?>"><?php endif; ?>
    <select name="status" aria-label="Status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k); ?>"<?= $filters['status'] === $k ? ' selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($filters['q']); ?>" placeholder="Cari nama, email, pesan…" aria-label="Cari">
</form>

<div class="inbox<?= $selected ? ' has-selection' : ''; ?>">
    <section class="inbox-list card card--flush" aria-label="Daftar lead">
        <?php if (!$shown): ?>
        <p class="muted pad">Tidak ada lead yang cocok dengan filter ini.</p>
        <?php endif; ?>
        <ul class="list list--inbox">
            <?php foreach ($shown as $l): $isCalc = $source($l) === 'pricing'; ?>
            <li>
                <a class="list-row<?= $selected && $selected['id'] === $l['id'] ? ' is-selected' : ''; ?><?= ($l['status'] ?? 'new') === 'new' ? ' is-unread' : ''; ?>" href="<?= url('inbox/' . $l['id'] . ($qs ? '?' . $qs : '')); ?>">
                    <span class="list-icon<?= $isCalc ? ' is-calc' : ''; ?>" title="<?= $isCalc ? 'Kalkulator harga' : 'Form kontak'; ?>"><?= icon($isCalc ? 'calc' : 'mail'); ?></span>
                    <span class="list-main">
                        <strong><?= ($l['name'] ?? '') !== '' ? e($l['name']) : '<em>Tanpa data kontak</em>'; ?><?php if (!empty($l['company'])): ?> <span class="muted">· <?= e($l['company']); ?></span><?php endif; ?></strong>
                        <small><?= $isCalc && !empty($l['estimate']) ? 'Estimasi ' . ($l['estimate']['from'] ? 'mulai ' : '') . rupiah((int)$l['estimate']['total']) : e(mb_strimwidth(preg_replace('/\s+/', ' ', $l['message'] ?? ''), 0, 80, '…')); ?></small>
                    </span>
                    <span class="list-side">
                        <small><?= ago($l['time'] ?? ''); ?></small>
                        <span class="badge badge-<?= e($l['status']); ?>"><?= e($statuses[$l['status']] ?? $l['status']); ?></span>
                    </span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="inbox-detail card" aria-label="Detail lead">
        <?php if (!$selected): ?>
        <div class="empty">
            <?= icon('inbox'); ?>
            <p>Pilih lead di sebelah kiri untuk melihat isinya.</p>
        </div>
        <?php else: $l = $selected; $isCalc = $source($l) === 'pricing'; $waUrl = $wa($l['phone'] ?? ''); ?>
        <a class="back-link" href="<?= url($back); ?>"><?= icon('back'); ?> Semua lead</a>
        <div class="detail-head">
            <div>
                <span class="tag<?= $isCalc ? ' tag--calc' : ''; ?>"><?= $isCalc ? 'Kalkulator harga' : 'Form kontak'; ?></span>
                <h2><?= ($l['name'] ?? '') !== '' ? e($l['name']) : '<em>Tanpa data kontak</em>'; ?></h2>
                <p class="muted"><?= !empty($l['company']) ? e($l['company']) . ' · ' : ''; ?><?= tgl($l['time'] ?? '', true); ?></p>
            </div>
        </div>

        <?php if (!empty($l['email']) || $waUrl): ?>
        <div class="contact-actions">
            <?php if (!empty($l['email'])): ?><a class="btn btn-ghost" href="mailto:<?= e($l['email']); ?>"><?= icon('mail'); ?><?= e($l['email']); ?></a><?php endif; ?>
            <?php if ($waUrl): ?><a class="btn btn-wa" href="<?= e($waUrl); ?>" target="_blank" rel="noopener"><?= icon('chat'); ?>WhatsApp <?= e($l['phone']); ?></a><?php endif; ?>
        </div>
        <?php elseif ($isCalc): ?>
        <p class="note">Pengunjung memilih mengirim estimasi tanpa data kontak, jadi lead ini tidak bisa dibalas. Gunakan sebagai gambaran minat layanan.</p>
        <?php endif; ?>

        <?php if ($isCalc && !empty($l['estimate'])): ?>
        <div class="estimate">
            <span class="muted">Total estimasi<?= $l['estimate']['from'] ? ' (mulai dari)' : ''; ?></span>
            <strong><?= rupiah((int)$l['estimate']['total']); ?></strong>
        </div>
        <?php endif; ?>

        <?php if (!empty($l['services'])): ?>
        <div class="chips"><?php foreach ($l['services'] as $s): ?><span><?= e($services[$s] ?? $s); ?></span><?php endforeach; ?></div>
        <?php endif; ?>

        <div class="message"><?= nl2br(e($l['message'] ?? '')); ?></div>

        <form method="post" class="detail-form" action="<?= url('inbox/' . $l['id'] . ($qs ? '?' . $qs : '')); ?>">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= e($l['id']); ?>">
            <div class="form-grid">
                <label class="field">
                    <span>Status</span>
                    <select name="status">
                        <?php foreach ($statuses as $k => $label): ?><option value="<?= e($k); ?>"<?= $l['status'] === $k ? ' selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Follow-up</span>
                    <input type="date" name="follow_up" value="<?= e($l['follow_up'] ?? ''); ?>">
                </label>
            </div>
            <label class="field">
                <span>Catatan internal</span>
                <textarea name="note" rows="3" placeholder="Misalnya: sudah ditelepon, minta proposal minggu depan."><?= e($l['note'] ?? ''); ?></textarea>
            </label>
            <div class="form-actions">
                <button type="submit" name="action" value="update" class="btn btn-primary">Simpan</button>
                <button type="submit" name="action" value="delete" class="btn btn-danger-ghost" data-confirm="Hapus lead ini? Lead tidak tampil lagi di inbox."><?= icon('trash'); ?>Hapus</button>
            </div>
            <?php if (!empty($l['updated'])): ?><p class="muted small">Terakhir diubah <?= ago($l['updated']); ?></p><?php endif; ?>
        </form>
        <?php endif; ?>
    </section>
</div>

<?php layout_end(); ?>
