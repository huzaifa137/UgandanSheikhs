# Laravel implementation plan (10 patches)

Written 2026-12-22. One patch at a time, in order. A patch starts only after the previous one is applied and checked.

## Ground rules
- Laravel 12 on PHP 8.2 (8.2.35 or newer), MariaDB or MySQL, Blade. Laravel lives at the repo root (same repo).
- The design does not change. Converted pages were compared with the original static design (git history, `cbc6b40`).
- Custom logins in the style of SMASA: own controllers, session keys, own middleware. No Breeze, Jetstream or Fortify.
- Listening and reading need no account. An account adds sync (likes, history, bookmarks, notes).
- Public repo: no `.env`, passwords, keys or real user data.
- Every patch: git patch checked on a fresh clone, one paste-ready PowerShell block (format in `PROJECT_STATUS.md` section 4), what to open and expect, status file updated.
- The assistant cannot download Composer packages: `composer install` / `php artisan` on the owner's PC is the real test.
  What was not run is stated in each handover.

## Logins (used by patches 4 and 5)
Taken from SMASA (`UserController`, `AdminAuth`, `AdminAccess`, rate limiters in `AppServiceProvider`):
- Two separate doors and session keys: staff (`LoggedStaff`) and listeners (`LoggedUser`).
- Form posts by AJAX and gets JSON errors; `throttle:login` per IP and per account; session regenerated on sign-in.
- Middleware re-checks the account on every request, so a disabled account is signed out at once.
- One permission class for roles: super admin, editor, moderator, sheikh (sees only own content).

Changed from SMASA on purpose:
- One message for a wrong email or password, so nobody can test which accounts exist.
- Sign-out is POST with CSRF, not a GET link.
- Password reset tables store only the token hash, never the plain token.
- Listeners get a long-lived "remember me" token so the phone app does not keep asking them to sign in.

## Seeded test accounts
For trying each login while building. All share one password, read from `SEED_PASSWORD` in `.env` (never committed).
The seeders refuse to run when `APP_ENV=production`, and re-running them does not create duplicates.

| Account | E-mail | Added in | Used to check |
|---|---|---|---|
| Super admin | `superadmin@example.test` | 4 | everything |
| Editor | `editor@example.test` | 4 | content only, no staff or settings |
| Moderator | `moderator@example.test` | 4 | comments, reports, listeners |
| Disabled staff | `disabled.staff@example.test` | 4 | sign-in is refused |
| Listener | `listener@example.test` | 5 | normal verified account |
| Unverified listener | `unverified@example.test` | 5 | asked to verify e-mail |
| Suspended listener | `suspended@example.test` | 5 | sign-in is refused |
| Sheikh account | `sheikh@example.test` | 6 | sees only the linked sheikh's content |

`php artisan db:seed` runs them all. The live site gets its first super admin from `php artisan staff:create` instead.

## The patches

### 1. Foundation
Laravel skeleton, `.env.example`, MySQL config, `css/ js/ img/ fonts/` copied to `public/`, base routes, error pages
(403, 404, 419, 429, 500, 503), security headers.
**Done when:** `php artisan serve` shows the app's own 404 page with the right styling.

### 2. Layouts (inherit head, header, sidebar, bottom menu, player, footer scripts)
`layouts/app`, `layouts/admin`, `layouts/auth` and partials. Today `js/shell.js` draws these; their markup moves to
Blade, behaviour stays in JS. Active menu item comes from the route. There is no page footer in the design: the bottom
menu, mini player and footer scripts are the shared bottom parts.
**Done when:** `index` renders from Blade and looks the same on phone and desktop widths, all three themes.

### 3. All pages into Blade (still sample data): done 2026-12-26
- Listener: index, discover, search, artist, album, track, books, book, reader, library, liked, playlist, following,
  history, downloads, profile, settings, help, offline (becomes the "no connection" screen).
- Auth screens: login, register, forgot-password, reset-password, verify-email.
- Admin: login, dashboard, artists, albums, tracks, tracks-upload, lecture-editor, books, genres, playlists, featured,
  comments, moderation, reports, users, roles, settings, audit, trash, downloads.
- `states.html` is a design preview: local environment only.
- Old `.html` links redirect to the new routes. `artistcamp/` is removed once screenshots match.
- Admin routes work only on a local machine until patch 4.
**Done when:** every page opens without errors.

### 4. Staff logins and roles: done 2026-12-26
`staff` table, admin sign-in and sign-out, change password, `StaffAuth` middleware, permission class, Staff & roles page,
audit log, `StaffSeeder` (test accounts above), `php artisan staff:create` for the first super admin. Demo accounts and "Preview as another role" removed.
**Done when:** no admin page or action works without signing in with the right role.

### 5. Listener accounts: done 2026-12-27
Register, sign in, verify e-mail, forgot/reset password, profile, remember me, delete account (in the app and on a web
page, which Google Play asks for), privacy policy and terms pages, `ListenerSeeder`.
**Needs from owner:** an SMTP mail service.
**Done when:** a new listener can register, verify, reset a password and delete the account.

### 6. Core content: topics, sheikhs, series: done 2026-12-27
Migrations, models, seeders from the sample data, admin create/edit/delete with image upload, sheikh accounts limited to
their own records, listener pages read these from the database, sheikh test account added to `StaffSeeder`.
**Done when:** a sheikh added in admin appears on the site.

### 7. Lectures and audio
Lectures, series order, draft / review / scheduled / published (scheduler task), audio upload with size and type checks,
range streaming, player and seek, download switch, play and download counts.
**Done when:** an uploaded lecture plays and seeks on a phone.

### 8. Books and reader
Books, chapters, PDF and cover upload, links to series and lectures (page follow-along), PDF streaming with range
support, "download not allowed" enforced by the server, shelf, reading position, bookmarks, notes.
**Done when:** an uploaded PDF opens in the reader and the position is remembered.

### 9. Engagement
Likes, follows, playlists, listening history, resume position, search, comments and replies, reports, moderation
(warn, suspend, banned words), notifications.
**Done when:** these survive signing out and in on another device.

### 10. Featured, settings, launch
Featured lists, admin settings, dashboard figures, trash and restore, remove `js/data.js` sample data, backups, tests,
upgrade to PHP 8.3+ and Laravel 13 before launch, deploy guide (domain, HTTPS, storage link, scheduler, queue), then median.co: splash, icons, offline screen, push
notifications, file download behaviour, store listing and closed testing.
**Done when:** the app from the Play testing track works against the live domain.

## Reuse from the old kit
The removed admin backend is in history at `18a11ee` under `backend/`. Its table designs, controllers and rules
(staff guard, settings schema, topic rename, lecture order) can be borrowed in patches 4 to 10:

    git show 18a11ee:backend/README.md
