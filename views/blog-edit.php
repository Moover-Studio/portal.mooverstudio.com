<?php
// views/blog-edit.php - write or edit an article (/blog/baru, /blog/{slug}). Saved on mooverstudio.com
// through the API, which also renders the banner images from the photo. Editor + SEO checks: assets/js/editor.js.
$isNew = $id === 'baru';
$meta = api_data('meta', [], ['goals' => [], 'categories' => [], 'services' => [], 'pages' => [], 'keywords' => []]);
$errors = [];
$apiFail = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete' && !$isNew) {
        $res = api('post.delete', [], ['slug' => $id]);
        flash($res['ok'] ? 'Artikel dipindahkan ke sampah.' : $res['error'], $res['ok'] ? 'ok' : 'error');
        redirect('blog');
    }
    $fields = ['title', 'slug', 'excerpt', 'body', 'status', 'date', 'category', 'goal', 'service', 'keyword',
        'meta_title', 'description', 'photo_alt', 'banner_title', 'photo_focus'];
    $form = [];
    foreach ($fields as $f) $form[$f] = (string)($_POST[$f] ?? '');
    $res = api('post.save', [], $form + ['old_slug' => $isNew ? '' : $id], ['photo' => $_FILES['photo'] ?? []]);
    if ($res['ok']) {
        $saved = $res['data'];
        $labels = ['published' => 'Artikel terbit dan sudah tampil di situs.', 'scheduled' => 'Artikel dijadwalkan terbit ' . tgl($saved['date']) . '.', 'draft' => 'Draft disimpan.'];
        flash($labels[$saved['state']] ?? 'Tersimpan.');
        redirect('blog/' . $saved['slug']);
    }
    $errors = $res['errors'] ?: [];
    $apiFail = $res['error'];
    $post = $isNew ? [] : (api_data('post', ['slug' => $id], []) ?: []);
    $post = array_merge($post, $form);
} elseif ($isNew) {
    $post = ['status' => 'draft', 'date' => date('Y-m-d'), 'category' => 'Panduan', 'goal' => 'Edukasi', 'photo_focus' => 0.5, 'body' => ''];
} else {
    $res = api('post', ['slug' => $id]);
    if (!$res['ok']) {
        flash($res['error'] ?: 'Artikel tidak ditemukan.', 'error');
        redirect('blog');
    }
    $post = $res['data'];
}

$v = fn($k, $d = '') => e($post[$k] ?? $d);
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
$otherKeywords = array_diff_key($meta['keywords'] ?? [], $isNew ? [] : [$id => true]);
$site = rtrim($meta['site'] ?? env('MOOVER_SITE_URL', 'https://mooverstudio.com'), '/');

layout_start($isNew ? 'Artikel baru' : ($post['title'] ?? 'Artikel'), 'blog');
?>

<a class="back-link" href="<?= url('blog'); ?>"><?= icon('back'); ?> Semua artikel</a>
<?php if ($apiFail): ?><div class="alert alert-error" role="alert"><?= e($apiFail); ?><?php if (isset($errors['_'])): ?> <?= e($errors['_']); ?><?php endif; ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="editor-page" id="post-form" data-post-editor
      data-keywords="<?= e(json_encode(array_values($otherKeywords))); ?>" data-new="<?= $isNew ? '1' : '0'; ?>">
    <?= csrf_field(); ?>
    <div class="editor-main">
        <label class="field field--title">
            <span class="sr-only">Judul</span>
            <input type="text" name="title" value="<?= $v('title'); ?>" placeholder="Judul artikel (H1)" maxlength="160" required data-title>
            <?= $err('title'); ?>
        </label>
        <div class="slug-row">
            <span class="muted"><?= e(preg_replace('#^https?://#', '', $site)); ?>/id/blog/</span>
            <input type="text" name="slug" value="<?= $v('slug'); ?>" placeholder="otomatis-dari-judul" pattern="[a-z0-9-]*" aria-label="Slug URL" data-slug>
        </div>
        <?= $err('slug'); ?>

        <label class="field">
            <span>Ringkasan <small class="muted">tampil di daftar artikel</small></span>
            <textarea name="excerpt" rows="2" maxlength="400" placeholder="Satu atau dua kalimat yang membuat orang ingin membaca."><?= $v('excerpt'); ?></textarea>
        </label>

        <div class="field">
            <span>Isi artikel</span>
            <div class="editor" data-editor>
                <div class="editor-toolbar" role="toolbar" aria-label="Format teks">
                    <select data-block aria-label="Jenis blok">
                        <option value="p">Paragraf</option>
                        <option value="h2">Judul bagian (H2)</option>
                        <option value="h3">Subjudul (H3)</option>
                        <option value="blockquote">Kutipan</option>
                    </select>
                    <span class="tb-sep"></span>
                    <button type="button" data-cmd="bold" title="Tebal (Ctrl+B)" aria-label="Tebal"><b>B</b></button>
                    <button type="button" data-cmd="italic" title="Miring (Ctrl+I)" aria-label="Miring"><i>I</i></button>
                    <button type="button" data-cmd="insertUnorderedList" title="Daftar berpoin" aria-label="Daftar berpoin">• ≡</button>
                    <button type="button" data-cmd="insertOrderedList" title="Daftar bernomor" aria-label="Daftar bernomor">1. ≡</button>
                    <span class="tb-sep"></span>
                    <button type="button" data-link title="Tautan ke situs lain" aria-label="Tambah tautan">Tautan</button>
                    <select data-internal aria-label="Tautan ke halaman Moover Studio">
                        <option value="">Link halaman situs…</option>
                        <?php foreach ($meta['pages'] ?? [] as $pg): ?><option value="<?= e($pg); ?>"><?= e($pg); ?></option><?php endforeach; ?>
                    </select>
                    <button type="button" data-cmd="unlink" title="Hapus tautan" aria-label="Hapus tautan">Lepas</button>
                    <span class="tb-spacer"></span>
                    <button type="button" data-source title="Edit sebagai HTML" aria-pressed="false">HTML</button>
                </div>
                <div class="editor-area prose" contenteditable="true" data-area aria-label="Isi artikel" role="textbox" aria-multiline="true"><?= $post['body'] ?? ''; ?></div>
                <textarea name="body" class="editor-source" data-body hidden><?= $v('body'); ?></textarea>
                <div class="editor-foot muted small"><span data-words>0 kata</span> · Judul artikel sudah H1, jadi mulai bagian dengan H2. Link ke halaman situs memakai format {url:slug}.</div>
            </div>
            <?= $err('body'); ?>
        </div>
    </div>

    <aside class="editor-side">
        <section class="card">
            <div class="card-head"><h2>Publikasi</h2><?php if (!$isNew && isset($post['state'])): ?><?= state_badge($post['state']); ?><?php endif; ?></div>
            <div class="form-grid">
                <label class="field">
                    <span>Status</span>
                    <select name="status" data-status>
                        <option value="draft"<?= ($post['status'] ?? '') !== 'published' ? ' selected' : ''; ?>>Draft</option>
                        <option value="published"<?= ($post['status'] ?? '') === 'published' ? ' selected' : ''; ?>>Terbit</option>
                    </select>
                </label>
                <label class="field">
                    <span>Tanggal</span>
                    <input type="date" name="date" value="<?= $v('date', date('Y-m-d')); ?>" data-date>
                </label>
            </div>
            <p class="muted small" data-status-hint></p>
            <div class="form-actions form-actions--stack">
                <button type="submit" class="btn btn-primary btn-block" data-save>Simpan</button>
                <?php if (!$isNew && !empty($post['url'])): ?>
                <a class="btn btn-ghost btn-block" href="<?= e(($post['state'] ?? '') === 'published' ? $post['url'] : $post['preview_url']); ?>" target="_blank" rel="noopener"><?= icon('ext'); ?><?= ($post['state'] ?? '') === 'published' ? 'Buka di situs' : 'Pratinjau'; ?></a>
                <?php endif; ?>
            </div>
            <?php if (!$isNew && !empty($post['updated'])): ?><p class="muted small">Terakhir disimpan <?= ago($post['updated']); ?></p><?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><h2>SEO</h2><span class="seo-score" data-seo-score></span></div>
            <label class="field">
                <span>Kata kunci utama</span>
                <input type="text" name="keyword" value="<?= $v('keyword'); ?>" placeholder="misalnya: biaya video animasi 2D" maxlength="120" data-keyword>
            </label>
            <label class="field">
                <span>Meta title <small class="counter" data-count="meta_title" data-min="50" data-max="60"></small></span>
                <input type="text" name="meta_title" value="<?= $v('meta_title'); ?>" placeholder="Kosong = judul + | Moover Studio" maxlength="120" data-meta-title>
            </label>
            <label class="field">
                <span>Meta description <small class="counter" data-count="description" data-min="140" data-max="160"></small></span>
                <textarea name="description" rows="3" maxlength="300" placeholder="Kata kunci di kalimat pertama, beri alasan untuk mengklik." data-description><?= $v('description'); ?></textarea>
                <?= $err('description'); ?>
            </label>
            <ul class="checks" data-checks aria-live="polite"></ul>
        </section>

        <section class="card">
            <div class="card-head"><h2>Kategori</h2></div>
            <label class="field">
                <span>Kategori</span>
                <input type="text" name="category" value="<?= $v('category'); ?>" list="categories" maxlength="60">
                <datalist id="categories"><?php foreach ($meta['categories'] ?? [] as $c): ?><option value="<?= e($c); ?>"><?php endforeach; ?></datalist>
            </label>
            <div class="form-grid">
                <label class="field">
                    <span>Tujuan konten</span>
                    <select name="goal">
                        <?php foreach ($meta['goals'] ?? [] as $g): ?><option<?= ($post['goal'] ?? '') === $g ? ' selected' : ''; ?>><?= e($g); ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Layanan terkait</span>
                    <select name="service">
                        <option value="">Tidak ada</option>
                        <?php foreach ($meta['services'] ?? [] as $k => $label): ?><option value="<?= e($k); ?>"<?= ($post['service'] ?? '') === $k ? ' selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?>
                    </select>
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Foto &amp; banner</h2></div>
            <div class="photo-preview" data-photo-preview>
                <?php if (!empty($post['image_urls']['cover'])): ?><img src="<?= e($post['image_urls']['cover']); ?>" alt="Banner saat ini" data-cover><?php else: ?><span class="muted small">Belum ada foto</span><?php endif; ?>
                <span class="focus-mark" data-focus-mark hidden></span>
            </div>
            <label class="field">
                <span>Ganti foto <small class="muted">JPG/PNG, maks. <?= e($meta['upload_max'] ?? '2M'); ?></small></span>
                <input type="file" name="photo" accept="image/jpeg,image/png" data-photo>
                <?= $err('photo'); ?>
            </label>
            <label class="field">
                <span>Posisi objek utama di foto</span>
                <input type="range" name="photo_focus" min="0" max="1" step="0.05" value="<?= $v('photo_focus', '0.5'); ?>" data-focus>
                <small class="muted">Kiri – tengah – kanan. Objek ini dipindah ke sisi kanan banner agar tidak tertutup overlay.</small>
            </label>
            <label class="field">
                <span>Teks di banner</span>
                <input type="text" name="banner_title" value="<?= $v('banner_title'); ?>" maxlength="120" placeholder="Kosong = judul artikel">
            </label>
            <label class="field">
                <span>Alt text foto</span>
                <input type="text" name="photo_alt" value="<?= $v('photo_alt'); ?>" maxlength="200" placeholder="Gambarkan apa yang terlihat di foto">
            </label>
            <p class="muted small">Banner (cover, thumbnail, gambar share, dan versi media sosial) dibuat ulang otomatis saat disimpan.</p>
        </section>

        <?php if (!$isNew): ?>
        <button type="submit" form="delete-form" class="btn btn-danger-ghost btn-block" data-confirm="Hapus artikel ini? Artikel hilang dari situs dan dipindah ke folder sampah di server."><?= icon('trash'); ?>Hapus artikel</button>
        <?php endif; ?>
    </aside>
</form>
<?php if (!$isNew): ?>
<form method="post" id="delete-form"><?= csrf_field(); ?><input type="hidden" name="action" value="delete"></form>
<?php endif; ?>

<?php layout_end(['editor.js']); ?>
