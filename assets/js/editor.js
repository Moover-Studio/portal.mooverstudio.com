/**
 * Moover Portal - article editor (views/blog-edit.php)
 * - Rich text editing (contenteditable) with an HTML source view; the HTML goes to the hidden
 *   <textarea name="body"> on submit. The main site cleans it again before saving.
 * - Slug follows the title until it is edited by hand (new articles only).
 * - Live SEO checks following the rules in mooverstudio/CLAUDE.md: keyword in the title, meta
 *   description, first paragraph and an H2; meta title 50-60 and description 140-160 characters;
 *   at least one internal link; no H1 in the body; keyword not used by another article.
 * - Photo preview with a marker for the "main subject" position.
 */
(() => {
    const form = document.querySelector('[data-post-editor]');
    if (!form) return;
    const $ = (sel) => form.querySelector(sel);
    const area = $('[data-area]');
    const source = $('[data-body]');
    const sourceBtn = $('[data-source]');
    let sourceMode = false;

    // ---- Editor ----------------------------------------------------------
    document.execCommand('defaultParagraphSeparator', false, 'p');
    if (area.innerHTML.trim() === '') area.innerHTML = '<p><br></p>';

    const bodyHtml = () => (sourceMode ? source.value : area.innerHTML)
        .replace(/<p><br><\/p>/g, '').replace(/&nbsp;/g, ' ').trim();

    const exec = (cmd, value = null) => {
        if (sourceMode) return;
        area.focus();
        document.execCommand(cmd, false, value);
        update();
    };

    form.querySelectorAll('[data-cmd]').forEach((btn) => btn.addEventListener('click', () => exec(btn.dataset.cmd)));
    $('[data-block]').addEventListener('change', (e) => {
        exec('formatBlock', '<' + e.target.value + '>');
        e.target.value = 'p';
    });
    $('[data-link]').addEventListener('click', () => {
        const href = window.prompt('Alamat tautan (https://…):', 'https://');
        if (href && href !== 'https://') exec('createLink', href.trim());
    });
    $('[data-internal]').addEventListener('change', (e) => {
        const slug = e.target.value;
        e.target.value = '';
        if (!slug) return;
        const sel = window.getSelection();
        if (sel && !sel.isCollapsed && area.contains(sel.anchorNode)) exec('createLink', '{url:' + slug + '}');
        else window.alert('Blok dulu teks yang mau dijadikan tautan, lalu pilih halamannya.');
    });
    sourceBtn.addEventListener('click', () => {
        sourceMode = !sourceMode;
        if (sourceMode) source.value = area.innerHTML.replace(/<p><br><\/p>/g, '');
        else area.innerHTML = source.value || '<p><br></p>';
        area.hidden = sourceMode;
        source.hidden = !sourceMode;
        sourceBtn.setAttribute('aria-pressed', String(sourceMode));
        form.querySelectorAll('.editor-toolbar [data-cmd], [data-block], [data-link], [data-internal]').forEach((el) => { el.disabled = sourceMode; });
        update();
    });
    // Paste as plain text: no fonts and colours from Word or Google Docs
    area.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, text);
    });
    area.addEventListener('input', () => update());
    source.addEventListener('input', () => update());

    // ---- Slug follows the title (new articles, until edited) --------------
    const title = $('[data-title]');
    const slug = $('[data-slug]');
    const slugify = (s) => s.toLowerCase().replace(/&/g, ' dan ').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
    let slugTouched = form.dataset.new !== '1' || slug.value !== '';
    slug.addEventListener('input', () => { slugTouched = true; slug.value = slugify(slug.value); });
    title.addEventListener('input', () => { if (!slugTouched) slug.value = slugify(title.value); update(); });

    // ---- Status hint ------------------------------------------------------
    const status = $('[data-status]');
    const date = $('[data-date]');
    const saveBtn = $('[data-save]');
    const statusHint = $('[data-status-hint]');
    const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    const updateStatus = () => {
        const pub = status.value === 'published';
        const future = date.value > today;
        statusHint.textContent = !pub ? 'Draft tidak tampil di situs. Gunakan Pratinjau untuk melihat hasilnya.'
            : future ? 'Artikel otomatis tampil di situs pada tanggal ini.' : 'Artikel langsung tampil di situs dan sitemap setelah disimpan.';
        saveBtn.textContent = !pub ? 'Simpan draft' : future ? 'Jadwalkan' : 'Simpan & terbitkan';
    };
    status.addEventListener('change', updateStatus);
    date.addEventListener('change', updateStatus);

    // ---- SEO checks ---------------------------------------------------------
    const keyword = $('[data-keyword]');
    const metaTitle = $('[data-meta-title]');
    const desc = $('[data-description]');
    const checks = $('[data-checks]');
    const score = $('[data-seo-score]');
    const words = $('[data-words]');
    const otherKeywords = JSON.parse(form.dataset.keywords || '[]').map((k) => k.toLowerCase());
    const has = (text, kw) => kw !== '' && text.toLowerCase().includes(kw);

    const counter = (name, value) => {
        const el = form.querySelector(`[data-count="${name}"]`);
        const n = value.length;
        el.textContent = `${n} / ${el.dataset.min}–${el.dataset.max}`;
        el.dataset.state = n === 0 ? '' : (n >= Number(el.dataset.min) && n <= Number(el.dataset.max) ? 'ok' : 'warn');
    };

    function update() {
        const kw = keyword.value.trim().toLowerCase();
        const html = bodyHtml();
        const doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html').body.firstChild;
        const text = doc.textContent.trim();
        const n = text ? text.split(/\s+/).length : 0;
        words.textContent = `${n} kata · ±${Math.max(1, Math.round(n / 200))} menit baca`;
        const mt = metaTitle.value.trim() || (title.value.trim() + ' | Moover Studio');
        counter('meta_title', metaTitle.value.trim() ? mt : '');
        counter('description', desc.value.trim());

        const firstP = doc.querySelector('p');
        const h2s = [...doc.querySelectorAll('h2')];
        const list = [
            [kw !== '', 'Kata kunci utama diisi'],
            [kw !== '' && !otherKeywords.includes(kw), 'Kata kunci belum dipakai artikel lain'],
            [has(title.value, kw), 'Kata kunci ada di judul'],
            [mt.length >= 50 && mt.length <= 60 && /\| Moover Studio$/.test(mt), 'Meta title 50–60 karakter, diakhiri "| Moover Studio"'],
            [has(mt, kw), 'Kata kunci ada di meta title'],
            [desc.value.trim().length >= 140 && desc.value.trim().length <= 160, 'Meta description 140–160 karakter'],
            [has(desc.value, kw), 'Kata kunci ada di meta description'],
            [!!firstP && has(firstP.textContent, kw), 'Kata kunci ada di paragraf pertama'],
            [h2s.some((h) => has(h.textContent, kw)), 'Kata kunci ada di minimal satu H2'],
            [!doc.querySelector('h1'), 'Tidak ada H1 di isi artikel'],
            [/\{url:[a-z0-9-]*\}/.test(html), 'Ada tautan ke halaman Moover Studio'],
            [n >= 600, 'Isi minimal 600 kata'],
        ];
        checks.innerHTML = '';
        list.forEach(([ok, label]) => {
            const li = document.createElement('li');
            li.className = ok ? 'is-ok' : '';
            li.textContent = label;
            checks.append(li);
        });
        const passed = list.filter(([ok]) => ok).length;
        score.textContent = `${passed}/${list.length}`;
        score.dataset.state = passed === list.length ? 'ok' : passed >= list.length - 3 ? 'mid' : 'low';
    }
    [keyword, metaTitle, desc].forEach((el) => el.addEventListener('input', update));

    // ---- Photo preview + focus marker ---------------------------------------
    const photo = $('[data-photo]');
    const preview = $('[data-photo-preview]');
    const focus = $('[data-focus]');
    const mark = $('[data-focus-mark]');
    photo.addEventListener('change', () => {
        const file = photo.files[0];
        if (!file) return;
        preview.querySelectorAll('img, span.muted').forEach((el) => el.remove());
        const img = document.createElement('img');
        img.alt = 'Foto baru';
        img.src = URL.createObjectURL(file);
        preview.prepend(img);
        mark.hidden = false;
        mark.style.left = (Number(focus.value) * 100) + '%';
    });
    focus.addEventListener('input', () => {
        if (!mark.hidden) mark.style.left = (Number(focus.value) * 100) + '%';
    });

    // ---- Submit -------------------------------------------------------------
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => {
        source.value = bodyHtml();
        dirty = false;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Menyimpan…';
    });
    window.addEventListener('beforeunload', (e) => {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });

    updateStatus();
    update();
})();
