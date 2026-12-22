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
artistcamp/README.md   pages, components, Laravel integration points and build order (sections 8 and 10)
vercel.json       static preview hosting of artistcamp/
```

## 4. Working agreement

- Changes are delivered as git patches, checked against a fresh clone.
- Windows PowerShell: one command per line.
- Keep the UI visually identical. Say what was not tested.
- Repo is public: never commit `.env`, passwords, keys or keystores.

## 5. Roadmap

- [x] UI (listener + admin) as static HTML
- [x] Remove the offline / GitHub APK system (2026-12-22)
- [ ] Laravel backend: real sign-in and roles first, then sheikhs, series, lectures, books, topics, uploads
- [ ] Connect the pages to Laravel (Blade or API), replacing `js/data.js`
- [ ] Domain + PHP hosting with HTTPS
- [ ] Listener accounts, account deletion, privacy policy
- [ ] median.co build, device testing, store listing

## 6. Known issues

- All data is sample data. Listener sign in / register accept any input.
- The admin has **demo accounts** and keeps edits only in the browser. It is not secure: replace with
  Laravel sign-in before the site goes on the real domain.
- "Download PDF" / "Share" and audio downloads need testing inside the wrapped app.
- median.co shows its own launch splash; the old in-page splash (Capacitor only) was removed.

## 7. Update log

- **2026-12-22** — Removed Capacitor, Android project, CI APK build, offline catalog layer, `backend/`, tests and
  the server wiring in the admin. Kept self-hosted fonts, screen transitions, loading buttons and reader top-bar fix.
