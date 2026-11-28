# Moover Portal (portal.mooverstudio.com)

Internal portal for the Moover Studio team: all studio data and team activity. Not public.

Part of the Moover ecosystem (workspace `../moover.code-workspace`):
- `../mooverstudio`: public company site (mooverstudio.com)
- `../academy.mooverstudio`: Moover Academy landing page
- `./` (this folder): internal portal

## Rules
- Every page requires login. Nothing is visible without a session.
- Never indexed: `.htaccess` sends `X-Robots-Tag: noindex`, `robots.txt` disallows everything, and each page also has `<meta name="robots" content="noindex, nofollow">`.
- Secrets (DB credentials, API keys) go in `.env`, which is git-ignored. Never commit them.
- Uploaded and private files go in `storage/` (git-ignored, blocked from the web).
- UI text is in Indonesian.
- Brand tokens (colors, font, radius) follow mooverstudio.com: blue #315FF5, green #3EDEA6, light theme by default with dark mode, pill-shaped buttons.

## Stack
Plain PHP, same as mooverstudio.com (XAMPP locally: http://localhost/portal.mooverstudio/).
Deploy: push to `main` triggers FTP deploy (`.github/workflows/deploy.yml`), using the repo secrets `FTP_SERVER`, `FTP_USERNAME` and `FTP_PASSWORD` for the subdomain's folder.

## Status
Skeleton only (placeholder page). Features and data model not decided yet.
