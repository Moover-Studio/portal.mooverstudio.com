# Moover Portal (portal.mooverstudio.com)

Internal dashboard for the Moover Studio team: leads from mooverstudio.com (contact form and pricing calculator) and the blog CMS. Not public.

Part of the Moover ecosystem (workspace `../moover.code-workspace`):
- `../mooverstudio`: public company site (mooverstudio.com). It owns the data; the portal reads and writes it through its API.
- `../academy.mooverstudio`: Moover Academy landing page
- `./` (this folder): internal portal

## Rules
- Every page requires login (`current_user()` in `index.php`). Nothing is visible without a session.
- Never indexed: `.htaccess` sends `X-Robots-Tag: noindex`, `robots.txt` disallows everything, each page has `<meta name="robots" content="noindex, nofollow">`.
- Secrets go in `.env` (git-ignored, see `.env.example`). Never commit them.
- Private files go in `storage/` (git-ignored, blocked from the web). Only login throttling lives there; leads and articles live on mooverstudio.com.
- Every POST form has `csrf_field()` and is checked with `csrf_check()`.
- UI text is in Indonesian.
- Brand follows the new Moover Studio logo and the landing page's dark look: always dark (no light theme), background #040A06 with a soft green glow at the top, translucent cards with green-tinted hairline borders. Accent from the logo: lime #8BF559 (primary buttons with deep green #0c2208 text, accent text, icons). Keep it soft: active and hover states use neutral white tints (--active, --hover) with only the icon or a thin line in lime; badges and tints use low-alpha lime, no glows. Logo: `assets/img/logo-mooverstudio-white.png` + `favicon.png`, copied from `../mooverstudio/assets/img/` (copy again if the logo changes). Tokens at the top of `assets/css/app.css`.

## Structure
- `index.php`: front controller. `.htaccess` rewrites `/{p}/{id}` to `index.php?p=&id=`. Pages: `masuk` (login), `keluar` (POST logout), `` (dashboard), `inbox`, `inbox/{id}`, `blog`, `blog/baru`, `blog/{slug}`.
- `includes/bootstrap.php`: `.env` reader `env()`, URLs, session, CSRF, flash messages, login (5 failed tries = 15 min lock), formatting helpers.
- `includes/api.php`: `api($route, $query, $post, $files)` calls `MOOVER_API_URL` with header `X-Portal-Token: MOOVER_API_TOKEN`.
- `includes/layout.php`: sidebar layout, icons, badges.
- `views/*.php`: one file per page. `assets/js/app.js` (nav drawer, confirm), `assets/js/editor.js` (article editor + SEO checklist).

## Users
`.env` `PORTAL_USERS="email|Name|bcrypt;email2|Name2|bcrypt"`. Make an entry with `php tools/make-user.php email "Name"` (prints a random password once). Passwords are never stored in plain text.

## API (mooverstudio.com/portal-api.php)
Routes: `meta`, `leads`, `lead.update`, `lead.delete`, `posts`, `post`, `post.save` (multipart, field `photo`), `post.delete`. Write routes are POST only. The main site keeps only the SHA-256 hash of the token (`mooverstudio/includes/portal-api-config.php`); to rotate it, generate a new token, put it in this `.env` and its hash in that file.

## Stack
Plain PHP 8, no database (XAMPP locally: http://localhost/portal.mooverstudio/).
Deploy: push to `main` triggers FTP deploy (`.github/workflows/deploy.yml`, secrets `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`). `storage/` and `tools/` are not uploaded. The live `.env` is written by the workflow from the repository secret `PORTAL_ENV` (the whole file, with the live URLs `https://mooverstudio.com/...`); to change a user or the token, update that secret and re-run the workflow (Actions > Deploy > Run workflow). The server's `.htaccess` blocks `.env` from the web.
