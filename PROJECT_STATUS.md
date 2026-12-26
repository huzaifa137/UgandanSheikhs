# Ugandan Sheikhs — Project Status & Handoff

> Read this first. Update it in every patch (roadmap, update log, known issues).

Last updated: 2026-12-26 · Owner: Huzaiphar (Windows + PowerShell)

## Where we stopped (resume here)

- **Patch 1** is applied, pushed (`fa1e322`); 4 tests passed on the owner's PC.
- **Patch 2** (`patch-02-layouts.patch`) is delivered. It counts as done once `php artisan test` passes there (9 tests)
  and `/`, `/login`, `/admin/login`, `/admin/dashboard` look right. Ask for that result first.
- **Then:** patch 3, the remaining pages into Blade. Follow `resources/views/home.blade.php` and
  `resources/views/admin/dashboard.blade.php`; lift markup from `artistcamp/`.

## 1. What we are building

Lectures (audio) + Islamic books (PDF reader) app for sheikhs across Uganda.
The UI in `artistcamp/` is finished and approved: **do not redesign it**.

## 2. Architecture (decided 2026-12-22)

- **Now:** Laravel 12 (PHP 8.2) + MariaDB/MySQL at the repo root, being built patch by patch.
  The screens are still static HTML in `artistcamp/` with sample data until patches 2 and 3 move them.
- **Release:** host on the owner's paid domain, wrap that site with median.co (or similar) into an APK/AAB,
  publish from the owner's developer account.
- The app now **depends on the domain and server**. Offline use and "works without a domain" are no longer goals.
- The earlier Capacitor + GitHub Actions APK + bundled catalog system was removed. It is still in git history
  (last commit that has it: `18a11ee`), including the first Laravel admin kit in `backend/`.

## 3. Repo map

```
app/ bootstrap/ config/ database/ routes/ tests/   Laravel 12
public/           web root: css/, js/, img/, fonts/ (copied from artistcamp/)
resources/views/  layouts/, partials/ (header, sidebar, player, menus), pages, errors/
config/navigation.php  menu entries for all layouts
artistcamp/       original static design. Until patch 3 removes it, change an asset in BOTH places
docs/LARAVEL_PLAN.md  the 10 implementation patches and login design
artistcamp/README.md   pages, components, Laravel integration points and build order (sections 8 and 10)
vercel.json       static preview hosting of artistcamp/
```

## 4. Working agreement

- Changes are delivered as git patches, checked against a fresh clone.
- Windows PowerShell: give each handover as **one short line**, pasted once. Long multi-line blocks crashed the
  owner's PSReadLine. Run nothing after `git apply` unless it succeeded:
  `cd C:\Users\USER\Desktop\UgandanSheikhs; git pull; git apply --whitespace=nowarn NAME.patch; if ($?) { del NAME.patch; git add -A; git commit -m "MESSAGE"; git push }`
- Keep the UI visually identical. Say what was not tested.
- Repo is public: never commit `.env`, passwords, keys or keystores.

## 5. Roadmap (details: `docs/LARAVEL_PLAN.md`)

- [x] UI (listener + admin) as static HTML
- [x] Remove the offline / GitHub APK system (2026-12-22)
- [x] 1. Laravel foundation (2026-12-22)
- [x] 2. Shared layouts (2026-12-26)
- [ ] 3. All pages into Blade
- [ ] 4. Staff logins, roles, audit log
- [ ] 5. Listener accounts
- [ ] 6. Topics, sheikhs, series
- [ ] 7. Lectures and audio
- [ ] 8. Books and reader
- [ ] 9. Likes, playlists, history, comments, moderation, notifications
- [ ] 10. Featured, settings, deployment, median.co, Play testing

**Next:** patch 3 (all pages into Blade).

## 6. Known issues

- Use PHP **8.2.35 or newer** on any machine that serves web requests (earlier releases have critical remote-code flaws).
- **Before going live:** PHP 8.2 security support ends 31 Dec 2026 and for Laravel 12 on 24 Feb 2027. Plan the move to PHP 8.3+ and Laravel 13 (patch 10 at the latest).
- Only `/`, `/login`, `/admin/login` and `/admin/dashboard` exist in Laravel; other links show the 404 page until patch 3.
- `/admin/*` answers only when `APP_ENV` is `local` or `testing` (`LocalOnly` middleware) until patch 4.
- Demo "sheikh" role: the dashboard script fails with "reading 'sheikhId'" (same in `artistcamp/`). Fix with patch 4.
- `public/js/admin-core.js` still holds demo accounts: do not deploy before patch 4.
- All data is sample data. Listener sign in / register accept any input.
- The admin has **demo accounts** and keeps edits only in the browser. It is not secure: replace with
  Laravel sign-in before the site goes on the real domain.
- "Download PDF" / "Share" and audio downloads need testing inside the wrapped app.
- median.co shows its own launch splash; the old in-page splash (Capacitor only) was removed.

## 7. Update log

- **2026-12-26** — Patch 2: `layouts/base, app, admin, auth`; header, sidebar, bottom menu, player and drawers as Blade
  partials; `public/js/shell.js` now only fills and wires them; `@icon()` reads `public/js/icons.js`; home, sign-in,
  admin sign-in and admin dashboard converted; old `.html` links redirect.
- **2026-12-26** — Added "Where we stopped" and brought the architecture notes up to date.
- **2026-12-22** — Patch 1: Laravel 12 skeleton (for PHP 8.2), MariaDB `.env.example`, assets in `public/`, six Blade error pages, security headers, `tests/Feature/FoundationTest.php`. Run `php artisan test`.
- **2026-12-22** — Added the 10-patch Laravel plan with SMASA-style logins; seeded test accounts and one-block handover commands; removed leftover `android/` build files.
- **2026-12-22** — Removed Capacitor, Android project, CI APK build, offline catalog layer, `backend/`, tests and
  the server wiring in the admin. Kept self-hosted fonts, screen transitions, loading buttons and reader top-bar fix.
