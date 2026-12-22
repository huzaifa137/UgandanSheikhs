# Ugandan Sheikhs — Project Status & Handoff

> Read this first. Update it in every patch (roadmap, update log, known issues).

Last updated: 2026-12-22 · Owner: Huzaiphar (Windows + PowerShell)

## 1. What we are building

Lectures (audio) + Islamic books (PDF reader) app for sheikhs across Uganda.
The UI in `artistcamp/` is finished and approved: **do not redesign it**.

## 2. Architecture (decided 2026-12-22)

- **Now:** plain static HTML/CSS/JS in `artistcamp/`, sample data in `js/data.js`. No build step.
- **Next:** a Laravel + MySQL backend, implemented fresh.
- **Release:** host on the owner's paid domain, wrap that site with median.co (or similar) into an APK/AAB,
  publish from the owner's developer account.
- The app now **depends on the domain and server**. Offline use and "works without a domain" are no longer goals.
- The earlier Capacitor + GitHub Actions APK + bundled catalog system was removed. It is still in git history
  (last commit that has it: `18a11ee`), including the first Laravel admin kit in `backend/`.

## 3. Repo map

```
artistcamp/       the site (web root). *.html, admin/, css/, js/, img/, fonts/
docs/LARAVEL_PLAN.md  the 10 implementation patches and login design
artistcamp/README.md   pages, components, Laravel integration points and build order (sections 8 and 10)
vercel.json       static preview hosting of artistcamp/
```

## 4. Working agreement

- Changes are delivered as git patches, checked against a fresh clone.
- Windows PowerShell: give **all commands of a handover in one code block**, so they can be copied and pasted once.
  Wrap the steps after `git apply` so nothing is committed if the patch fails:

  ```powershell
  cd C:\Users\USER\Desktop\UgandanSheikhs
  git pull
  git apply --whitespace=nowarn NAME.patch
  if ($LASTEXITCODE -eq 0) {
      del NAME.patch
      git add -A
      git commit -m "MESSAGE"
      git push
  }
  ```
- Keep the UI visually identical. Say what was not tested.
- Repo is public: never commit `.env`, passwords, keys or keystores.

## 5. Roadmap (details: `docs/LARAVEL_PLAN.md`)

- [x] UI (listener + admin) as static HTML
- [x] Remove the offline / GitHub APK system (2026-12-22)
- [ ] 1. Laravel foundation
- [ ] 2. Shared layouts
- [ ] 3. All pages into Blade
- [ ] 4. Staff logins, roles, audit log
- [ ] 5. Listener accounts
- [ ] 6. Topics, sheikhs, series
- [ ] 7. Lectures and audio
- [ ] 8. Books and reader
- [ ] 9. Likes, playlists, history, comments, moderation, notifications
- [ ] 10. Featured, settings, deployment, median.co, Play testing

**Next:** patch 1.

## 6. Known issues

- All data is sample data. Listener sign in / register accept any input.
- The admin has **demo accounts** and keeps edits only in the browser. It is not secure: replace with
  Laravel sign-in before the site goes on the real domain.
- "Download PDF" / "Share" and audio downloads need testing inside the wrapped app.
- median.co shows its own launch splash; the old in-page splash (Capacitor only) was removed.

## 7. Update log

- **2026-12-22** — Added the 10-patch Laravel plan with SMASA-style logins; seeded test accounts and one-block handover commands; removed leftover `android/` build files.
- **2026-12-22** — Removed Capacitor, Android project, CI APK build, offline catalog layer, `backend/`, tests and
  the server wiring in the admin. Kept self-hosted fonts, screen transitions, loading buttons and reader top-bar fix.
