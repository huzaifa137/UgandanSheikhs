# Ugandan Sheikhs — Project Status & Handoff

> **READ THIS FIRST** (any Claude session or developer continuing this project).
> **UPDATE THIS FILE IN EVERY PATCH/COMMIT** that changes behaviour: tick the roadmap, add a line to the
> *Update log*, and edit *Known issues*. If this file is stale, the next person starts blind.

Last updated: 2026-12-04 · Owner: Huzaiphar (Uganda, Windows + PowerShell, works in short sessions with limited AI tokens)

---

## 1. What we are building

**Ugandan Sheikhs** — a lectures (audio) + Islamic books (PDF reader) app for sheikhs across Uganda.
The UI is **finished and approved** (static HTML/CSS/JS in `artistcamp/`). Do **not** redesign it; keep it looking exactly as is.

### The goal (the reason for every decision below)
1. Published on **Google Play** and usable by everyone like a normal app.
2. **Must keep working for decades**, even if the owner is gone and even if the paid **domain expires**.
   → The app must **never depend on a domain or a running server** to be useful.
3. **Online and offline**: people without data can still browse the catalog, read books, and play downloaded lectures.
4. Backend (Laravel + MySQL) is an **admin/publishing tool and optional extras**, not a runtime dependency.

---

## 2. Architecture (decided — don't change without asking the owner)

| Layer | Where it lives | Needs domain/server? |
|---|---|---|
| UI (HTML/CSS/JS, fonts, images, PDF.js) | Bundled **inside the APK** via **Capacitor** (replaces median.co, which loads a URL) | No |
| Catalog (sheikhs, series, lectures, books) | `catalog.json` bundled in app; silently refreshed from mirrors when online | No |
| Audio | Play Asset Delivery packs + in-app downloads + import-from-file | No |
| Likes, history, bookmarks, notes, downloads | On the device | No |
| Accounts, comments, admin panel, uploads | Laravel + MySQL | Yes — and must fail gracefully |

- Laravel/MySQL = source of truth for content. `php artisan catalog:export` produces `catalog.json` (+ `catalog.bundle.js`) that ships in the app.
- Free static mirrors (Vercel `*.vercel.app`, GitHub Pages, Cloudflare Pages) host `catalog.json` and audio — no domain renewal needed.
- Audio format: speech-quality **Opus**, 32–48 kbps mono (`ffmpeg -i in.mp3 -c:a libopus -b:a 40k -ac 1 -vbr on out.opus`).

---

## 3. Repo map

```
artistcamp/            the app UI (webDir for Capacitor)  -> css/, js/, img/, fonts/, *.html, admin/
  js/data.js           SAMPLE data layer. Globals: GENRES, ARTISTS, SERIES, ALBUMS, TRACKS, BOOKS (+ PLAYLISTS, COMMENTS… derived). Right after BOOKS it calls USCatalog.apply() so a real catalog replaces them IN PLACE
  js/catalog.bundle.js catalog shipped inside the app (`window.US_CATALOG_BUNDLE`, null until Step 4 generates it)
  js/catalog.boot.js   sync, loads BEFORE data.js: picks newest valid of cached/bundled catalog; defines USCatalog.apply()
  js/catalog.refresh.js background refresh from mirrors (every 6 h max, only when online, applied on NEXT page load)
  js/theme.js          themes: ocean (default, blue), dark (Emerald Night, green), light (Ivory). Also syncs theme to the Android shell
  index.html           contains the themed launch splash (Android app only)
tools/test-catalog.js    `node tools/test-catalog.js` — runs the real boot + data.js in a fake browser (12 checks). Run it after touching data.js/catalog.*
tools/catalog-sample.json  tiny example catalog (schema 1) used by the test
tools/catalog-seed.json    FULL catalog made from the sample data (`node tools/export-sample-catalog.js`); loaded by the Laravel seeder
tools/validate-catalog.js  `node tools/validate-catalog.js file.json` checks ids and links before publishing
tools/test-admin-auth.js    `node tools/test-admin-auth.js` — runs the real admin-core.js in a fake browser (12 checks: demo sign-in vs real server sign-in). Run it after touching `AdminAuth` / `login.html`
tools/test-admin-sync.js    `node tools/test-admin-sync.js` — same fake browser, 23 checks on `AdminSync` (push, offline queue, refusals, pull). Run it after touching `Admin.*` or `AdminSync`
tools/test-admin-staff.js   `node tools/test-admin-staff.js` — 15 checks on `StaffApi` (Staff & roles page: list, create, edit, remove, reset/change password, refusals, 401). Run it after touching `StaffApi` or `roles.html`
tools/test-admin-audit.js   `node tools/test-admin-audit.js` — 31 checks on `AuditApi` + server settings (queued/de-duplicated audit pushes, never under someone else's name, settings load/save/refusals). Run it after touching `Audit`, `AuditApi` or `AdminSettings`
backend/tests/settings_schema.php   `php backend/tests/settings_schema.php` — the rules the server enforces on admin settings (ranges, known fields only, no svg/script logos)
backend/tests/staff_guard.php   `php backend/tests/staff_guard.php` — there is always at least one active super admin
backend/tests/topic_rename.php   `php backend/tests/topic_rename.php` — topic rename covers every topic column in the migration, rolls back as one, trashed topics are not exported
backend/                   Laravel drop-in kit (migration, CatalogCodec, catalog:export, seeder, tests) — read backend/README.md
android/               Capacitor Android project (committed)
  app/src/main/java/com/ugandansheikhs/app/
     MainActivity.java       registers ThemeBridge, applies saved theme colour at start
     ThemeBridgePlugin.java  JS -> native: colours window/status-bar strip + remembers it
capacitor.config.json  appId com.ugandansheikhs.app (PERMANENT once published), webDir artistcamp
.github/workflows/android.yml   CI: builds debug APK on push to main -> Actions > Artifacts
PROJECT_STATUS.md      this file
```

---

## 4. How we build & ship (no Android Studio — the owner's machine is too slow)

- **CI builds the APK**: push to `main` → GitHub Actions → download artifact `ugandan-sheikhs-debug-apk` → install on phone (uninstall old one first if icons/signing changed).
- CI strips `artistcamp/admin` + `js/admin-core.js` before `cap sync` (and fails if a page still points at them; the check matches `src=`/`href=` only, comments are fine). CI facts learned the hard way: Capacitor CLI 9 needs **Node 24**; Java **21**; use the runner's **preinstalled Android SDK** (do NOT use `android-actions/setup-android`, it fails); `gradlew` must run with `working-directory: android`.
- **Changes are delivered as git patches**: owner runs `git pull`, `git apply --check --whitespace=nowarn X.patch`, `git apply --whitespace=nowarn X.patch`, deletes the patch, `git add .`, commits, pushes. Add `--ignore-whitespace` if Windows line endings complain. Patches must be verified against a fresh clone before handing over.
- Repo is **public**: never commit keystores (`*.jks`, `*.keystore` are git-ignored), passwords, or API keys.
- After any web-file change CI re-syncs automatically (`npx cap sync android` runs in CI).

---

## 5. Roadmap (tick as done; keep order)

> **NEXT IN LINE: Step 4d** (hosting + mirrors for `catalog.json`, fill `MIRRORS`, catalog signing), then Step 5 (audio/PDF uploads, downloads, backup file), then optional user accounts + sync (see section 10). All of Step 4c (the admin on Laravel) is finished: sheikhs, series, lectures, books, topics, staff, audit log and settings were run in real Laravel by the owner (2026-12-05: "everything passed"), and 4c-3c removed the demo accounts and keeps the admin out of the APK.

- [x] **Step 1 — Capacitor shell + CI APK build** (UI unchanged, runs from inside the APK).
- [x] **Step 2 — Offline-proof UI**: self-hosted fonts (Inter, Amiri latin+arabic), reader top-bar fix (removed `viewport-fit=cover` from `reader.html`), safe areas, app icon, light status-bar icons.
- [x] **Step 2b/2c — Themed splash + flicker fix** *(verified on device 2026-12-04)*
- [~] **Step 2b (old note) — Themed splash + handoff file** *(2b applied; flicker fix in the 2c patch below; **not yet verified on a real device**)*
  - Splash follows saved theme: ocean → blue bg + blue logo; dark/light → that theme's bg + **green** logo. Shown once per app start, Android app only.
  - Native splash is intentionally plain colour (no logo) — the old native logo was blurry (low-res icon upscaled).
  - `ThemeBridge` native plugin colours the status-bar strip per theme and restores it on next launch.
  - **Owner to confirm**: splash colour/logo per theme, sharpness, status-bar strip colour, icon legible in light theme.
  - **2c fix (flicker/shake)**: logo now fixed 160px, NO scale animation, fades in only after the window stops resizing + image decoded; page underneath hidden while splash shows; native theme/system-bar sync is held back until the splash is gone and never sent twice (`theme.js`). If it still moves, look at `insetsHandling` in `capacitor.config.json` next.
- [x] **Step 3 — Catalog layer** *(verified on device 2026-12-04; shows sample data until a real catalog is shipped)*
  - `catalog.boot.js` / `catalog.refresh.js` / `catalog.bundle.js` added; `data.js` wraps its arrays; tags added to the 39 pages that load `data.js` (admin pages use `../js/`). **Any NEW page that loads `data.js` must also load `catalog.bundle.js` + `catalog.boot.js` before it and `catalog.refresh.js` (defer) after.**
  - Rules: real catalog replaces artists+albums+tracks **together** (all-or-nothing; needs ≥1 artist and ≥1 lecture); books/genres replaced if present; otherwise sample data stays. Higher `version` wins; catalogs with a higher `schema` than the app supports are ignored.
  - Catalog text is sanitised on load (`<` `>` stripped, `javascript:` URLs dropped).
  - **Still to do**: put real mirror URLs in `catalog.refresh.js` (`MIRRORS`) once Step 4 hosts exist; set `"complete": true` in the production catalog so sample data can never show.
- [~] **Step 4 — Laravel + MySQL backend** *(in slices)*
  - [x] **4a (done, tested without Laravel)**: `backend/` drop-in kit: migration for catalog tables (string ids), `CatalogCodec` (catalog.json <-> rows, publishing rules), `php artisan catalog:export` (writes `public/catalog.json` + `artistcamp/js/catalog.bundle.js`), `CatalogSeeder` (loads the sample catalog), `tools/export-sample-catalog.js`, `tools/validate-catalog.js`, `backend/tests/catalog_roundtrip.php`. See `backend/README.md`.
  - [x] **4b (done 2026-12-04, run for real by the owner)**: Laravel project `ugandan-sheikhs-admin` created, migrate + seed + `catalog:export` work (10 sheikhs, 21 series, 60 lectures, 1 book). Still to do by owner: put the project in its own **private** repo; never commit `.env`.
  - [x] **4c — admin = the app's OWN admin UI (`artistcamp/admin/`, same design), served by Laravel** *(decided by the owner 2026-12-04; the plain Blade admin at `/admin` is only a temporary stop-gap and will be deleted when 4c-3 lands)*
    - **How it works**: `php artisan admin:ui` copies `artistcamp/` to the Laravel project's `public/ui` and puts `window.US_ADMIN_API = "/api/admin"` in front of `js/admin-core.js` = **server mode** (real sign-in, no demo accounts). Without that line (static hosting/prototype) the demo accounts still work. The app never talks to Laravel: it only reads `catalog.json`; the admin is a publishing tool, so it may die without hurting installed apps.
    - [x] **4c-1** Blade login + sheikhs CRUD (stop-gap). **Removed in 4c-2b (sheikhs)**: `/`, `/login`, `/admin`, `/admin/sheikhs…` now redirect into the new UI (`/ui/admin/…`).
    - [x] **4c-2a (this patch, untested in Laravel by the assistant; JS auth tested with `tools/test-admin-auth.js`)**: users get `role/sheikh_id/status` (migration `..000002`), `admin:create --role=`, JSON `/api/admin/login|logout|me` (session cookie + CSRF + throttle), `admin:ui`, `/console` shortcut, `admin-core.js` + `login.html` server mode. **Edits made in this UI are still saved only in the browser (localStorage) — not in MySQL yet.**
    - [x] **4c-2b (sheikhs DONE 2026-12-04, tested with `tools/test-admin-sync.js`; PHP side not run by the assistant)**: `ApiSheikhController` (`GET/POST /api/admin/sheikhs`, `PATCH/DELETE /api/admin/sheikhs/{id}`, `POST …/restore`, `POST /api/admin/export`; role + sheikh scope re-checked server-side) and `AdminSync` in `admin-core.js` (push on every `Admin.patch/create/remove/restore`, offline queue in `us_admin_pending`, pull on every admin page load, refused changes dropped + list re-pulled). 'Publish catalog' button on the Sheikhs page. **Laravel steps for this stage:** `Copy-Item` `backend\app` and `backend\routes` into the Laravel project; `Remove-Item` `app\Http\Controllers\AuthController.php`, `app\Http\Controllers\Admin\SheikhController.php`, `resources\views\admin` (recurse); `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; open `/` (lands on the new login) and `/admin/sheikhs` (lands on the new Sheikhs page). **Series, lectures and books done in later stages (below).** **Still local-only:** topics, `featured`, inline photos (`data:` images are never sent; real uploads = Step 5), staff accounts created from 'Add sheikh', trash list. Original plan for the rest: pull the full admin catalog (drafts, trash) from Laravel; push every `Admin.patch/create/remove/restore/setStatus` to `/api/admin/{kind}/{id}` (server re-checks role + sheikh scope); start with sheikhs, then series, lectures, books, genres. Reuse `CatalogCodec` + `USCatalog.apply()`; clear stale `AdminDB` overlays after a successful pull.
    - [x] **4c-2b (series DONE 2026-12-05, tested with `tools/test-admin-sync.js`, 32 checks; PHP side not run by the assistant, no PHP in its sandbox)**: `ApiSeriesController` (`GET/POST /api/admin/series`, `PATCH/DELETE /api/admin/series/{id}`, `POST …/restore`), `Album` model, `album` kind in `SYNC` (`admin-core.js`). Synced fields: title, artistId, type, genre, year, art, description, label, copyright, status. Rules checked on the server: sheikh accounts only touch/add series of their own sheikh and cannot delete/restore; moderators get nothing; `artistId` must be a live sheikh; ids are permanent (409 on reuse); inline `data:` artwork is never stored. **Still local-only (series books and lecture lists are synced by later stages):** series `featured`, the `artist` display name (re-derived from `artistId` on every pull). No new migration. **Laravel steps for this stage:** `Copy-Item` `backend\app` and `backend\routes`; nothing to `Remove-Item`; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; open `/ui/admin/albums.html`, add/edit a series, reload: it must still be there (and in MySQL `albums`).
      - [x] **4c-2b (lectures, 2026-12-04; PHP written but NOT run inside Laravel; JS tested with `tools/test-admin-sync.js` and in Chromium against a mock server)**: `ApiLectureController` (`GET/POST /api/admin/lectures`, `PATCH/DELETE …/{id}`, `POST …/restore`, `PUT/DELETE /api/admin/series/{id}/lectures/{trackId}`), `Track` model, `LectureOrder` (plain PHP, `php backend/tests/lecture_order.php`), migration `..000003` (`tracks.description`), `track` kind in `SYNC`. Synced: title, artistId, genre, year, duration, description, downloadable, explicit, status + publish date, series membership and order. **Membership is sent one lecture at a time** (`Admin.placeLecture/unplaceLecture`), only when the editor changes series or position, so a stale screen cannot wipe a list and lectures in two series stay in both unless moved. Rules on the server: sheikh accounts touch only their own lectures/series, cannot delete/restore, and **cannot publish or schedule** (`SHEIKH_NEEDS_REVIEW`, matches the UI default; make it a stored setting in 4c-3). The server's copy is cached in `AdminDB.cache` so the lecture editor opens with current data. `catalog:export` now includes **Scheduled lectures whose time has passed**. Also fixed: edits made while a create was in flight were lost; ids for new series/lectures are now random in server mode (counting up collided for sheikh accounts); expired session no longer drops the change; opening the lecture editor no longer leaves a fake 'unsaved draft'; sheikh 'Schedule' now becomes a draft for review. **Laravel steps for this stage:** `Copy-Item` `backend\app`, `backend\database`, `backend\routes`; nothing to `Remove-Item`; `php artisan migrate`; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; open `/ui/admin/tracks.html`, create a lecture in a series, reload: it must still be there (MySQL `tracks` + `album_track`).
    - [x] **4c-2b (books, 2026-12-04; PHP NOT run inside Laravel by the assistant; JS tested with `tools/test-admin-sync.js` and in Chromium against a mock server)**: `ApiBookController` (`GET/POST /api/admin/books`, `PATCH/DELETE …/{id}`, `POST …/restore`, `PUT/DELETE /api/admin/series/{id}/books/{bookId}`), `Book` model, `book` kind in `SYNC`, lecture `bookRef` + `syncPoints` in `ApiLectureController`. **No new migration.** Series-book links go one at a time through `Admin.setSeriesBooks`; lecture pages through `Admin.linkLecture` (used by the books page mapper, the lecture editor and the series panel). **PDFs and uploaded covers are not sent** (`idb:`/`data:` stay on the device until Step 5), so **a book without a `file` is left out of the catalog**. Sheikh accounts: own books only, no publish/feature/delete. Relative image/PDF paths from the server are now resolved against the app folder (they broke on admin pages). Mapper 'Reset all book links' is hidden in server mode. **Laravel steps:** `Copy-Item` `backend\app`, `backend\routes`; nothing to `Remove-Item`; no migrate; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; open `/ui/admin/books.html`.
    - [x] **4c-2b (topics, 2026-12-04; PHP NOT run inside Laravel by the assistant, no Packagist in its sandbox; PHP linted, JS tested with `tools/test-admin-sync.js` (now 71 checks), rename logic tested on SQLite with `backend/tests/topic_rename.php`)**: `ApiTopicController` (`GET/POST /api/admin/topics`, `PATCH/DELETE …/{id}`, `POST …/restore`), `Genre` model, `TopicRename` (the one list of tables/columns that hold a topic NAME: `artists.genre`, `albums.genre`, `tracks.genre`, `books.topic`), migration `..000004` (`genres.deleted_at`), `genre` kind in `SYNC` (last, so a topics problem can never block the other lists). **A rename is ONE request**: the server renames the topic and rewrites the text on sheikhs, series, lectures and books (trashed rows too) in a single DB transaction (`lockForUpdate`, old name read from the DB row, not from the browser); the screen updates at once through `Admin.renameTopicOnScreen` (no per-item requests). Rules: super admin/editor only for changes (sheikh and moderator accounts can read); names unique ignoring letter case among live topics (409); **the address (slug = id) is permanent**, so in server mode the Web address field is read-only on an existing topic; delete = trash (items keep the name text), restore refuses if another live topic took the name; the catalog export leaves trashed topics out. **Still local-only:** the topic list is complete; what remains browser-only is `featured`, inline photos, chapters/transcripts and the audit/staff/settings data (4c-3). **Laravel steps for this stage:** `Copy-Item` `backend\app`, `backend\database`, `backend\routes`; nothing to `Remove-Item`; `php artisan migrate`; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; open `/ui/admin/genres.html`, rename a topic, reload: the new name must still be there, and in MySQL `genres`, `artists`, `albums`, `tracks`, `books` must all show it.
  - [x] **4c-3**: Export-catalog button (done earlier, Sheikhs page), staff management, audit log + settings on the server; then delete the old temporary pieces. The Blade admin is already gone.
    - [x] **4c-3a (staff accounts, 2026-12-04; PHP NOT run inside Laravel by the assistant, linted; JS tested with `tools/test-admin-staff.js`, guard rule with `backend/tests/staff_guard.php`)**: `ApiStaffController` (`GET/POST /api/admin/staff`, `PATCH/DELETE …/{id}`, `POST …/{id}/password`), `POST /api/admin/password` (change my own password, in `ApiAuthController`), `StaffGuard`, `StaffApi` in `admin-core.js`, `roles.html` server mode. **No new migration** (uses the `users` columns from `..000002`). Rules (server-side, super admin only, every request): you cannot change your own role/status or remove yourself; **there is always at least one active super admin** (checked inside a transaction with the user rows locked); email unique; a sheikh account needs a live sheikh, other roles have none. There is **no mail service yet**, so 'Add staff' and 'Reset password' return a random 14-character temporary password **once** (shown in a dialog, never stored in the browser or the list); the person changes it with 'Change my password' (own row in Staff & roles; min 10 characters, must differ). A disabled account is refused on its next request. **Still local-only:** the audit trail entries for these actions (4c-3b); staff created from 'Add sheikh'. **Laravel steps:** `Copy-Item` `backend\\app`, `backend\\routes`; nothing to `Remove-Item`; no migrate; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; sign in as super admin, open `/ui/admin/roles.html`: the list must show the real users; add a moderator (note the temporary password), sign in as them in a private window, change the password; try to disable yourself or the last super admin: it must be refused.
    - [x] **4c-3b (audit log + settings on the server, 2026-12-04; PHP NOT run inside Laravel by the assistant, linted; schema rules run as plain PHP with `backend/tests/settings_schema.php`, JS tested with `tools/test-admin-audit.js`, the other JS suites still pass)**: `ApiAuditController` (`POST /api/admin/audit` any signed-in account, batches of up to 50, `GET /api/admin/audit` super admin only), `ApiSettingsController` (`GET /api/admin/settings` any signed-in account, `PUT /api/admin/settings/{section}` super admin; moderators may save the `moderation` section only), `SettingsSchema` (the one list of sections/fields/limits; unknown fields and out-of-range values are REFUSED, not fixed), `AdminSettings` service, migration `..000005` (`audit_logs`, `admin_settings`), `AuditApi` + server-mode `AdminSettings` in `admin-core.js`, `audit.html` loads the server's log, `settings.html` shows 'saved' only when the server accepted it (and hides 'Backup & reset', which only concerns browser demo data). **Audit rules:** the admin app reports each entry; the SERVER stamps who (name + role from the session) and refuses an implausible time; a retried entry cannot be stored twice (`client_id` is unique); entries queue offline and are only ever sent while the SAME person is signed in; append-only (no edit/delete). **Settings now enforced by the server:** `uploads.requireReview` (sheikh accounts may only save drafts; was a constant in the lecture/book controllers) and `security.minPassword` (own-password change uses `max(10, setting)`). The rest (timeout, trash days, upload limits, branding, audio, email templates, maintenance) are stored on the server and read by the admin UI; nothing in the app depends on them. Old browser-only settings and audit entries are NOT migrated (prototype data): a super admin re-enters settings once; defaults apply until then. **Laravel steps:** `Copy-Item` `backend\\app`, `backend\\database`, `backend\\routes`; nothing to `Remove-Item`; `php artisan migrate`; `php artisan route:clear`; `php artisan admin:ui`; `php artisan serve`; sign in as super admin; open `/ui/admin/settings.html`, change 'Security → session timeout', Save, reload: it must still be there (MySQL `admin_settings`); open `/ui/admin/audit.html`: the 'Changed settings' entry must be listed with your name (MySQL `audit_logs`); sign in as a moderator in a private window: `/ui/admin/settings.html` must say no access, and an edit made on a lecture must appear in the super admin's log.
    - [x] **4c-3c (2026-12-05; JS tested, CI step simulated; no PHP changed, so NO Laravel steps)**: the demo accounts are gone (`seedStaff`, the demo list on `login.html`, the 'Preview as another role' menu in `shell.js`, Settings → 'Backup & reset' of browser demo data). Without `window.US_ADMIN_API` nobody can sign in and the login page says the admin only works from the server; at sign-in the old demo staff/settings stored in the browser are deleted. **CI now removes `artistcamp/admin/` and `js/admin-core.js` before `cap sync` and FAILS the build if any remaining page still has a `src`/`href` to them**, so the admin console no longer ships in the APK. Tests updated (`test-admin-auth/-staff/-sync/-audit`).
  - [ ] **4d**: hosting + mirrors (Vercel/GitHub Pages/Cloudflare) serving `catalog.json`; fill `MIRRORS` in `js/catalog.refresh.js`; catalog signing (see section 7.2).
  - Optional extras later: users, comments, likes sync (must fail gracefully offline).
- [ ] **Step 5 — Audio & files**: Opus pipeline; `js/media.js` (resolve local file → bundled → mirrors); download manager with `@capacitor/filesystem` (`downloads.html`); import lecture from file (WhatsApp/Bluetooth sharing); fix **Download PDF / Share this page** in `reader.html` (WebView ignores normal download links → use Filesystem + Share).
- [ ] **Step 6 — Release prep**: signing keystore (backed up in 3+ places, **never committed**), signed **AAB** workflow with GitHub Secrets, Play App Signing, Play Console listing (privacy policy, Data safety form, screenshots), **Play Asset Delivery** packs for core audio.
- [ ] **Step 7 — Longevity & succession**: organisation Play account with multiple owners (e.g. UMSC), yearly **targetSdk update runbook** (Google hides apps that fall behind), keystore custody plan, public repo + Internet Archive copy of content, signed APK on GitHub Releases as sideload backup, written bus-factor doc.
- [ ] *Optional polish*: API 33+ `setSplashScreenTheme` so even the very first OS-drawn splash frame matches the theme.

---

## 6. Known issues / limitations

- **Audit log trust level:** the admin app reports the wording of each entry (action/label/detail); the server only guarantees WHO (from the session), WHEN (plausible time) and that nothing is edited or deleted. Treat it as a record of what the app reported, not a tamper-proof ledger. Entries made while signed out, or by a different person than the one now signed in, wait in the browser (max 300) until that same person signs in again. 'System' entries (automatic trash emptying) are not sent. Nothing trims the `audit_logs` table yet (add a yearly cleanup if it grows).
- **Settings:** `maintenance`, `branding`, `audio` and email templates are stored but nothing consumes them yet (the app never talks to the server; the audio pipeline is Step 5; no mail service yet). Timeout, trash days and confirm-destructive are applied by the admin UI only (from the next page load after a change). The server never auto-purges its trash by `trashDays` yet. Changing a setting in another browser shows here after the next page load (the settings page reloads itself once if the server's values differ).

- **Laravel stages verified by the owner (2026-12-05):** series, lectures, books, topics, staff, audit log and settings all passed the check list. Only what was not on the check list is untested there: moderator-scoped paths beyond the ones listed in the 4c-3b steps, and very large audit logs (nothing trims `audit_logs`).
- **Staff passwords:** with no mail service, a new account's temporary password is handed over by the super admin (shown once). A lost password = the super admin resets it, or `php artisan admin:create <email> --role=super_admin` (asks for a new password). There is no 'forgot password' e-mail yet (needs a mail service). Changing your own name/email on the Staff page does not refresh the name shown in the top bar until you sign in again.
- Topic **address (slug)** cannot be changed once a topic is saved in server mode (it is the topic's permanent id). Items keep the topic as text, so a topic deleted and re-added under a new name does not re-link old items (rename instead).
- A book uploaded in the admin has its PDF only in that browser: it is saved to MySQL but **stays out of the catalog until Step 5 uploads exist**. Other devices see its details without the PDF.
- Books made in the admin before the books stage exist only in that browser: upload them again (linking them says 'not found' / 'invalid').
- Lectures made in the admin **before** the lectures stage exist only in that browser: re-create them (editing them says 'not found').
- A Scheduled lecture enters the catalog at the **next Publish** after its time, not by itself on phones.
- Publishing a lecture publishes its details only: **no audio** until Step 5. Chapters, transcript, audio file name, featured stay in the browser. A lecture made on one device passes the 'audio attached' check on another.
- Moderator accounts get 'no access' from the server if they try to unpublish a lecture from Moderation.
- The OS draws a very brief system splash before our themed splash; it is a plain navy colour (default theme). Android does not let us recolour it dynamically on all versions.
- Reader **Download PDF** / **Share this page** will not work inside the app yet (Step 5).
- Debug APK only so far (not signed for Play).
- Not yet verified on device: everything marked `[~]` above.
- Nothing has been tested on Android < 12 for the splash fallback.
- `MIRRORS` in `js/catalog.refresh.js` is empty, so nothing refreshes yet (by design until Step 4 hosting exists).
- The catalog cache lives in `localStorage` (~5 MB). A big catalog needs IndexedDB/Filesystem caching (boot must stay synchronous, so keep a small index in localStorage).
- A refreshed catalog is used from the next page load, not instantly.
- The admin console is removed from the APK by a CI step (Step 4c-3c). If you ever add a link from an app page into `admin/` or load `admin-core.js` there, the build fails on purpose. `data.js` still carries the `AdminDB`/`ADMIN_USERS` prototype data the admin pages read; it is harmless in the app but is dead weight (optional cleanup later).
- Sample data (fake follower counts, placeholder lectures/comments) is still what users see until the real catalog ships.

---

## 7. Serious things to consider while developing (read before every step)

1. **Never depend on a domain/server at runtime.** Keep ≥3 independent mirrors (Vercel, GitHub Pages/raw, Cloudflare Pages); mirrors must send CORS headers (`vercel.json` does for `/catalog.json`). No custom domain may be the only source.
2. **Catalog is untrusted input.** Pages build HTML from it, so a hacked mirror = script injection. Today we strip `<`/`>` and bad URL schemes. **Before launch (Step 4/6): sign `catalog.json` (e.g. Ed25519), embed the public key in the APK, verify before caching.** Never put secrets/keys/passwords in a catalog or the repo (public).
3. **Schema is forever.** Only ADD fields. A breaking change = bump `schema` and publish a new file name; keep serving the old schema file so old installs keep working for years. Old apps ignore catalogs with a newer schema.
4. **Identity is permanent.** `appId` `com.ugandansheikhs.app` and the signing keystore can never change once published; losing the keystore = app can't be updated. Back it up in 3+ places, never commit it.
5. **Sample data must not ship.** Fake followers/listeners, placeholder lectures, comments and the demo Bidayat series are prototype content. Production catalog = `complete:true`. Google Play rejects deceptive content, so remove it.
6. **Content rights and Play policy.** Get written permission from each sheikh/publisher for audio and books; privacy policy + Data safety form; comments/user content need moderation + report tools (Play UGC policy).
7. **Size limits.** Play base AAB ≈ 200 MB → core audio via Play Asset Delivery; Opus 32–48 kbps; keep PDFs reasonable; the two big zips in the repo root (`NoSVGlogos.zip`, `Sheikhs Images.zip`, ~23 MB) should move to GitHub Releases, not git history.
8. **Android WebView rules.** No `alert/confirm/prompt` reliance, normal download links don't work (use Filesystem + Share), splash must stay animation-free and native calls must not run during it, every page must keep the safe-area/viewport settings already fixed in Step 2.
9. **Every page loads the catalog tags** (see Step 3) and code must tolerate a SMALL real catalog (1 sheikh, 1 lecture, no books): never hard-code `ARTISTS[5]`, `BOOKS[0]`, `SERIES[1]`. `node tools/test-catalog.js` guards this.
10. **Yearly upkeep.** Raise `targetSdk` every year or Google hides the app; keep CI (Node 24, Java 21, preinstalled SDK) green; test on a real low-end phone, not only the latest.
11. **Token/session safety (for Claude).** Estimate the remaining budget at the START of each session and say it. Deliver the patch in slices: land the smallest working slice first, verify it on a fresh clone, hand it over, then continue. If the budget is running low, STOP and hand over what is done (patch + updated this file) instead of starting something big. Never end a session without a patch the owner can apply.
12. **Settings schema is shared by two files.** `SETTING_DEFAULTS` in `artistcamp/js/admin-core.js` and `SettingsSchema::defaults()` in `backend/app/Services/SettingsSchema.php` must list the same sections and fields; add a field in BOTH (and in `backend/tests/settings_schema.php`). The server refuses unknown fields, so a field added only in the UI cannot be saved.

---

## 8. Working agreement (how the owner wants to work)

- Be **direct**: lead with the ready-to-use solution; keep explanations short and secondary.
- Deliver **complete files or verified git patches**, not partial snippets. Verify patches with `git apply --check` on a fresh clone first.
- Owner is on **Windows PowerShell**: give commands one per line (no `&&`).
- Tokens are limited: don't repeat settled decisions; read this file instead of re-asking. **Always end a session with an applicable patch** (even partial) and an updated copy of this file.
- **Every handover has TWO command blocks, each command in its own code block (PowerShell, one per line):**
  1. **Mobile repo** (`C:\Users\USER\Desktop\UgandanSheikhs`): `git pull`, `git apply --check --whitespace=nowarn X.patch`, `git apply --whitespace=nowarn X.patch`, `del X.patch`, `node tools/test-<name>.js`, `git add .`, `git commit -m "Step ...: ..."`, `git push`.
  2. **Laravel project** (`C:\Users\USER\Desktop\ugandan-sheikhs-admin`), whenever `backend/` changed: one `Copy-Item -Recurse -Force C:\Users\USER\Desktop\UgandanSheikhs\backend\<folder>\* C:\Users\USER\Desktop\ugandan-sheikhs-admin\<folder>\` per changed folder (`app`, `config`, `database`, `routes`), then `Remove-Item` for files the stage made dead, then the `php artisan` commands (`migrate` if a migration is new, `route:clear`, `admin:ui` if `artistcamp/` changed, `serve`), then what to open and what the owner should see.
  Each stage also ships its own `.patch`, and this file is updated in the same patch.
  Every reply ends with: what to open and expect, and **the next implementation in line** (so a patch that arrives with no follow-up message still gets a clear next step). If a patch was shared without a message, read the repo's latest commits first: it may already be applied.
- Keep the UI **visually identical**; fix behaviour, not design.
- Be honest about what was **not** tested (no Android SDK in the assistant's sandbox; CI is the real test).

---

## 9. Update log (newest first)

- **2026-12-05** — Step 4c-3c (demo leftovers): demo accounts, demo login list, 'Preview as another role' menu and the browser backup/reset removed; no server = no sign-in; CI strips the admin console from the APK and fails if an app page still links to it. Step 4c marked done (owner ran the Laravel check list: all passed).
- **2026-12-04** — Step 4c-3b (audit + settings): audit log and settings stored in MySQL (`ApiAuditController`, `ApiSettingsController`, `SettingsSchema`, `AdminSettings`, migration `..000005`, `AuditApi` + server-mode settings in `admin-core.js`); `uploads.requireReview` and `security.minPassword` are enforced by the server. New `tools/test-admin-audit.js` (31 checks), `backend/tests/settings_schema.php` (25 checks); `tools/test-admin-sync.js` stub ignores the separate audit channel.

- **2026-12-04** — Step 4c-3a (staff): the Staff & roles page uses real server accounts (`ApiStaffController`, `StaffGuard`, `StaffApi`, own-password change, temporary passwords shown once); always at least one active super admin. New `tools/test-admin-staff.js` (15 checks), `backend/tests/staff_guard.php` (8 checks).
- **2026-12-04** — Step 4c-2b (topics): topics write through to MySQL; a rename is one request and the server rewrites the topic text on sheikhs, series, lectures and books in one transaction (`ApiTopicController`, `Genre`, `TopicRename`, migration `..000004`, `genre` in `AdminSync`, 14 new checks in `tools/test-admin-sync.js`, `backend/tests/topic_rename.php`). Catalog export now skips trashed topics. Last kind of the admin's Content area that was browser-only.
- **2026-12-04** — Step 4c-2b (books): books, series-book links and lecture book pages write through to MySQL; books without a file are not exported.
- **2026-12-04** — Step 4c-2b (lectures): lectures + series membership/order write through to MySQL; scheduled lectures exported when due; sync queue fixes (see roadmap).
- **2026-12-05** — Step 4c-2b (series): admin UI writes series to MySQL (`ApiSeriesController`, `Album` model, `album` in `AdminSync`, 9 new checks in `tools/test-admin-sync.js`). Handover format in section 8 now numbered (git block, Laravel block with Copy-Item per folder, Remove-Item, artisan, what to open).
- **2026-12-04** — Handover convention added to section 8 (git block + Laravel Copy-Item block every time).
- **2026-12-04** — Step 4c-2b (sheikhs): admin UI writes sheikhs through to MySQL (`ApiSheikhController`, `AdminSync`, `tools/test-admin-sync.js`); old Blade admin (`AuthController`, `SheikhController`, `resources/views`) deleted; `/`, `/login`, `/admin*` redirect to the new UI; 'Publish catalog' button added to `admin/artists.html`.
- **2026-12-04** — Step 4c-2a: the app's own admin UI served by Laravel with REAL sign-in: migration (users.role/sheikh_id/status), `admin:create --role`, `ApiAuthController` (`/api/admin/me|login|logout`), `admin:ui` (copies UI to `public/ui`, server mode), `admin-core.js`/`login.html` server mode, `tools/test-admin-auth.js`. Edits still not saved to MySQL (4c-2b).
- **2026-12-04** — Step 4c slice 1: admin login + sheikhs CRUD in `backend/` (Artist model, AuthController, SheikhController, Blade views, `admin:create`). 4b verified by the owner.
- **2026-12-04** — Step 4b fix 2: seed catalog contained a runtime flag `_del` on the book (not a column) -> books insert failed. Exporter drops it, `CatalogCodec::toRows` ignores any `_`-prefixed field, seed regenerated.
- **2026-12-04** — Step 4b fix: first real Laravel run found `CatalogSeeder` crashing (multi-row insert with differing columns; `alb-21` has `art`). Rows are now inserted in groups with identical columns; `setup.ps1` stops on any failed command instead of printing "Done".
- **2026-12-04** — Step 4b (prep): `backend/setup.ps1` one-script Laravel setup; `catalog:export` now reads `config('catalog.mobile_path')` (works with `config:cache`). Still NOT run inside real Laravel by the assistant (no Composer/Packagist in its sandbox) — owner's first run is the real test.
- **2026-12-04** — Step 4a: `backend/` Laravel kit (catalog tables, `CatalogCodec`, `catalog:export`, seeder), full seed catalog from the sample data, validator, PHP round-trip test, 3 more app tests. Steps 2c + 3 verified on device by the owner.
- **2026-12-04** — Step 2c + Step 3: splash flicker fix (static logo, no animation, wait for window to settle, native sync deferred + deduped); catalog layer (`catalog.boot/refresh/bundle.js`, `data.js` wrapper, tags on 39 pages, small-catalog crash fixes in `data.js`/`admin-core.js`/`admin/dashboard.html`), `tools/test-catalog.js`, CORS header for `/catalog.json`, new section 7 "Serious things to consider".
- **2026-12-04** — Step 2b: themed splash (`index.html`), `ThemeBridge` native plugin + `theme.js` sync, neutral native splash, added this file.
- **2026-12-03** — Step 2: self-hosted fonts, reader top-bar fix, icon/splash assets, `capacitor.config.json` system-bar settings.
- **2026-12-03** — Step 1: Capacitor shell; CI fixed (Node 24, preinstalled Android SDK, `working-directory: android`).

## 10. Decisions by the owner (2026-12-04)

- Admin panel = the existing admin UI in `artistcamp/admin/` (same look), wired to Laravel. Must never make the app depend on the server.
- **User sign-in is wanted, but OPTIONAL and additive** (later step, after Step 5): the app works fully without an account; an account only adds cross-device sync/backup of likes, history, bookmarks, reading position. Sync = local queue that fails quietly. Plan: (1) local **backup/restore file** first (no server), (2) accounts later; API base URL may be carried in `catalog.json` (additive field) **only after catalog signing exists**, so a moved domain needs no app update. Play needs in-app account deletion, privacy policy, Data safety form; email verification/reset needs a mail service.
