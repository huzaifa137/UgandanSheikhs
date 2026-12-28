# Ugandan Sheikhs — Project Status & Handoff

> Read this first. Update it in every patch (roadmap, update log, known issues).

Last updated: 2026-12-28 · Owner: Huzaiphar (Windows + PowerShell)

## Where we stopped (resume here)

- **Patches 1 to 10d** are applied and pushed. **10e** (`patch-10e-shared-admin.patch`) saves settings, featured lists,
  curated collections and listener warnings on the server. It adds a migration: run `php artisan migrate`.
- **Next:** dashboard figures, backups, PHP 8.3+ and Laravel 13, deploy guide, median.co.
- Waiting on the owner: which web host, SMTP and support e-mail.

### Demo data (local only, safe to run again)

    php artisan migrate
    php artisan db:seed --class=DemoSeeder

Every account uses `SEED_PASSWORD` from your `.env`.

| Sign in at | Account |
|---|---|
| `/login` | `listener@example.test`, `second@example.test`, `unverified@example.test`, `suspended@example.test` |
| `/admin/login` | `superadmin@example.test`, `editor@example.test`, `moderator@example.test`, `sheikh@example.test`, `disabled.staff@example.test` |

Seeded: Demo Test Series; a published, a draft and a scheduled lecture (90 second tone); Demo Test Book (6 pages);
for `listener` a like, history, follow and collection; approved, reply, reported, held and trashed comments;
banned word `badword`; a curated collection; a warning for `second`; a trashed sheikh and topic.

Not seedable (stored in the browser): shelf, bookmarks, notes.

### Browser checks already passed (2026-12-28)

Listener: register, verify, reset password, sign in and out, profile, delete account, play, resume, like, follow, search,
comment, reply, report, block, collections, shelf, book reader, bookmarks, notes, downloads of audio and PDF.
Admin: add, edit, trash, restore and delete forever for sheikhs and topics; the same except add for series, lectures and
books (add tested for series, lecture, book); comments, banned words, suspend, reinstate, delete listener, staff add and remove.
Not tested: bulk content actions, picture or cover replacement, exports, scheduled publishing going live, sheikh login created
with a new sheikh, a phone, real e-mail.

**Patch 7 (`patch-07-lectures.patch`) delivered 2026-12-28:** lectures table, audio upload, streaming with seek, scheduled
publishing, download switch. Not yet tried on a phone. Set PHP `upload_max_filesize=200M`, `post_max_size=210M`.
Still to do from patch 7: transcript, chapters, series reordering, book page links, play counts, draft preview.
`storage/app/private/lectures` is not in git: include it in backups.

**Patch 8 (`patch-08-books.patch`) delivered 2026-12-28:** books table, PDF and cover upload, streaming for the reader,
server-side download switch; audio limit 500 MB (PHP: `upload_max_filesize=500M`, `post_max_size=520M`). Patch 7 tests passed
on the owner's PC. Still to do from patch 8: chapters, lecture page links, replacing a PDF or cover, server-synced position,
bookmarks and notes. `storage/app/private/books` is not in git: include it in backups.

**Patch 9, part 1 (`patch-09a-engagement.patch`) delivered 2026-12-28:** likes, follows, listening history and resume
position saved to the listener account. Patch 8 tests passed on the owner's PC.
Still to do from patch 9: playlists, search, comments and replies, reports, moderation, notifications.

**Patch 9, part 2 (`patch-09b-comments.patch`) delivered 2026-12-28:** comments and replies, report, block, moderator
approve / reject / hide. Part 1 tests passed on the owner's PC.
Still to do from patch 9: playlists, search, notifications, suspending from the admin, server-side banned words, unblock screen.

**Patch 9, part 3 (`patch-09c-moderation.patch`) delivered 2026-12-28:** real listeners on the admin Users page, suspend and
reinstate, server-side banned words (a matching comment is held). Part 2 tests passed on the owner's PC.
Still to do from patch 9: playlists, search, notifications, warnings on the server, unblock screen.

**Patch 9, part 4 (`patch-09d-collections.patch`) delivered 2026-12-28:** private listener collections saved to the account.
Search already works on the database lectures, sheikhs and series. Part 3 tests passed on the owner's PC.
Still to do from patch 9: book search, notifications, renaming collections, warnings on the server, unblock screen.

**Patch 10, part 1 (`patch-10a-samples.patch`) delivered 2026-12-28:** `SAMPLE_DATA=false` hides sample content; sheikh page
no longer breaks when there are no sheikhs. Upload, publish, play, like, comment and collection were run in headless Chromium.
Still to do: featured lists and settings on the server, dashboard figures, backups, PHP 8.3+/Laravel 13, deploy guide, median.co.
Waiting on the owner: which web host.

**Patch 10, part 2 (`patch-10b-browser-fixes.patch`) delivered 2026-12-28:** browser test of series, lecture, listener actions,
book upload and reader. Fixed: reader opened the sample book for uploaded books; all request limits shared one counter (comments
refused after playback); Play and Download buttons only showed a message; second sample comment box; Clear History; Liked columns;
lecture description not shown. 55 tests passed (PHP 8.3, MariaDB); not yet run on the owner's PC or a phone.
Still mock: card play icons, Shuffle, Download All / Series, share, playlist "+" on the lecture page.

**Patch 10, part 3 (`patch-10c-admin-fixes.patch`) delivered 2026-12-28:** browser test of admin and listener areas. Fixed:
dashboard and Downloads page crashed with no lectures; admin could not delete a listener; trashed comments showed as "undefined"; wrong warning
when deleting a sheikh. 56 tests passed (PHP 8.3, MariaDB); not yet run on the owner's PC or a phone.
Still browser-only: curated playlists, featured lists, settings, warnings; shelf, bookmarks and notes stay on one device.
Trash says "Deleted forever" even when the server then refuses (sheikh with series).

## 1. What we are building

Lectures (audio) + Islamic books (PDF reader) app for sheikhs across Uganda.
The UI (now Blade, notes in `docs/FRONTEND.md`) is finished and approved: **do not redesign it**.

## 2. Architecture (decided 2026-12-22)

- **Now:** Laravel 12 (PHP 8.2) + MariaDB/MySQL at the repo root, being built patch by patch.
  All screens are Blade views; staff sign-in, roles and audit log are real, content is still sample data until patches 6 to 10.
- **Release:** host on the owner's paid domain, wrap that site with median.co (or similar) into an APK/AAB,
  publish from the owner's developer account.
- The app now **depends on the domain and server**. Offline use and "works without a domain" are no longer goals.
- The earlier Capacitor + GitHub Actions APK + bundled catalog system was removed. It is still in git history
  (last commit that has it: `18a11ee`), including the first Laravel admin kit in `backend/`.

## 3. Repo map

```
app/ bootstrap/ config/ database/ routes/ tests/   Laravel 12
public/           web root: css/, js/, img/, fonts/, files/books/ (sample PDF)
resources/views/  pages, auth/, admin/, layouts/, partials/, errors/
config/navigation.php  menu entries for all layouts
docs/LARAVEL_PLAN.md   the 10 implementation patches and login design
docs/FRONTEND.md       design notes: pages, components, data shapes
```

Never create a folder in `public/` with the same name as a page (`books`, `admin`, ...): the web server would
open the folder instead of the page. A test checks this.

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
- [x] 3. All pages into Blade (2026-12-26)
- [x] 4. Staff logins, roles, audit log (2026-12-26)
- [x] 5. Listener accounts
- [x] 6. Topics, sheikhs, series
- [x] 7. Lectures and audio (some extras open)
- [ ] 8. Books and reader
- [ ] 9. Likes, playlists, history, comments, moderation, notifications
- [ ] 10. Featured, settings, deployment, median.co, Play testing

**Next:** see "Where we stopped".

## 6. Known issues

- **PHP 8.2 security support ends 31 December 2026**: do the upgrade before going live.
- Settings saved but not yet enforced by the server: upload limits and audio formats (the server has its own fixed limits),
  "Review before publishing", audio quality (nothing is converted), e-mail templates (not used when sending).
  Maintenance mode covers the pages in the browser only: the server still answers requests and streams files.
- Warnings are recorded but no e-mail is sent, and listeners do not see them.
- Still kept in one browser: moderation decision history and report decisions, series, book and lecture editor extras, saved
  table views, shelf, bookmarks, notes. "Keep deleted items for" does not empty the server's trash.
- Use PHP **8.2.35 or newer** on any machine that serves web requests (earlier releases have critical remote-code flaws).
- **Before going live:** PHP 8.2 security support ends 31 Dec 2026 and for Laravel 12 on 24 Feb 2027. Plan the move to PHP 8.3+ and Laravel 13 (patch 10 at the latest).
- The Vercel static preview ended with patch 3 (`vercel.json` removed): Laravel needs a PHP host.
- Admin **content** edits (sheikhs, lectures, books, comments, users, settings) are still kept only in the browser and are
  not in the audit log. A sheikh account's "own content only" view is done in the browser until patches 6 to 8 filter in the database.
- The inactivity time and minimum password length come from `.env` (`STAFF_TIMEOUT_MINUTES`, `STAFF_MIN_PASSWORD`).
- All data is sample data. Listener sign in / register accept any input.
- "Download PDF" / "Share" and audio downloads need testing inside the wrapped app.
- median.co shows its own launch splash; the old in-page splash (Capacitor only) was removed.

## 7. Update log

- **2026-12-28** — Patch 10e: `settings`, `official_collections`, `warnings` tables; `window.SHARED`; audit log entries for
  each change; lecture picker on admin Collections (the old create button saved nothing); profanity filter and "hide after
  reports" now apply on the server (default 3); warnings and suspension in Moderation follow the account, not the name.
  Choices previously saved in a browser are not carried over: set them again once.
- **2026-12-27** — Patch 6: `topics`, `sheikhs`, `series` tables; admin create/edit/trash/restore with picture upload to
  `public/uploads` (not in git: include it in backups); sheikh accounts limited to their own records; pages read `window.CATALOG`;
  `CatalogSeeder`; `sheikh@example.test`. Lectures and books are still sample data (patches 7 and 8). Follower counts are sample figures.
- **2026-12-27** — Patch 5: listener register, sign-in by e-mail or username, per-device "Remember me", e-mail verification,
  password reset, profile editing, account deletion (Settings and `/delete-account`), `/privacy`, `/terms`, `ListenerSeeder`.
  Google and Apple placeholder buttons removed. Admin Users page still shows sample listeners until patch 9.
- **2026-12-26** — Patch 4: `staff` and `audit_logs` tables; staff sign-in/out, idle timeout, temporary passwords with forced
  change; `staff` and `staff.page` middleware; roles in `App\Support\Permissions`; Staff & roles and Audit log use the server;
  `php artisan staff:create`; `StaffSeeder`; demo accounts and "Preview as another role" removed.
- **2026-12-26** — Patch 3: every page is Blade with a clean address; JavaScript builds clean links; `.html` links still
  redirect; book PDF moved to `public/files/books/`; `artistcamp/` and `vercel.json` removed; notes moved to `docs/FRONTEND.md`;
  `tests/Feature/PagesTest.php` added.
- **2026-12-26** — Patch 2: `layouts/base, app, admin, auth`; header, sidebar, bottom menu, player and drawers as Blade
  partials; `public/js/shell.js` now only fills and wires them; `@icon()` reads `public/js/icons.js`; home, sign-in,
  admin sign-in and admin dashboard converted; old `.html` links redirect.
- **2026-12-26** — Added "Where we stopped" and brought the architecture notes up to date.
- **2026-12-22** — Patch 1: Laravel 12 skeleton (for PHP 8.2), MariaDB `.env.example`, assets in `public/`, six Blade error pages, security headers, `tests/Feature/FoundationTest.php`. Run `php artisan test`.
- **2026-12-22** — Added the 10-patch Laravel plan with SMASA-style logins; seeded test accounts and one-block handover commands; removed leftover `android/` build files.
- **2026-12-22** — Removed Capacitor, Android project, CI APK build, offline catalog layer, `backend/`, tests and
  the server wiring in the admin. Kept self-hosted fonts, screen transitions, loading buttons and reader top-bar fix.
