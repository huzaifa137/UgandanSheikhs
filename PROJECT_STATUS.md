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
  js/data.js           mock data layer (global arrays; verify exact names before Step 3)
  js/theme.js          themes: ocean (default, blue), dark (Emerald Night, green), light (Ivory). Also syncs theme to the Android shell
  index.html           contains the themed launch splash (Android app only)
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
- CI facts learned the hard way: Capacitor CLI 9 needs **Node 24**; Java **21**; use the runner's **preinstalled Android SDK** (do NOT use `android-actions/setup-android`, it fails); `gradlew` must run with `working-directory: android`.
- **Changes are delivered as git patches**: owner runs `git pull`, `git apply --check --whitespace=nowarn X.patch`, `git apply --whitespace=nowarn X.patch`, deletes the patch, `git add .`, commits, pushes. Add `--ignore-whitespace` if Windows line endings complain. Patches must be verified against a fresh clone before handing over.
- Repo is **public**: never commit keystores (`*.jks`, `*.keystore` are git-ignored), passwords, or API keys.
- After any web-file change CI re-syncs automatically (`npx cap sync android` runs in CI).

---

## 5. Roadmap (tick as done; keep order)

- [x] **Step 1 — Capacitor shell + CI APK build** (UI unchanged, runs from inside the APK).
- [x] **Step 2 — Offline-proof UI**: self-hosted fonts (Inter, Amiri latin+arabic), reader top-bar fix (removed `viewport-fit=cover` from `reader.html`), safe areas, app icon, light status-bar icons.
- [~] **Step 2b — Themed splash + handoff file** *(this patch; **not yet verified on a real device**)*
  - Splash follows saved theme: ocean → blue bg + blue logo; dark/light → that theme's bg + **green** logo. Shown once per app start, Android app only.
  - Native splash is intentionally plain colour (no logo) — the old native logo was blurry (low-res icon upscaled).
  - `ThemeBridge` native plugin colours the status-bar strip per theme and restores it on next launch.
  - **Owner to confirm**: splash colour/logo per theme, sharpness, status-bar strip colour, icon legible in light theme.
- [ ] **Step 3 — Catalog layer**: `js/catalog.boot.js` (sync, before `data.js`: newest of cached/bundled), `js/catalog.refresh.js` (background refresh across mirror endpoints, versioned), wrap `data.js` arrays so real catalog wins and mock is fallback. Add `<script>` tags to every page (admin pages use `../js/`).
- [ ] **Step 4 — Laravel + MySQL backend**: migrations (artists, albums/series, tracks, books, genres, users…), admin panel wiring, API for optional features, `php artisan catalog:export` (writes `public/catalog.json` + `mobile/artistcamp/js/catalog.bundle.js`), hosting + mirrors. JSON field names must match what the UI pages already read.
- [ ] **Step 5 — Audio & files**: Opus pipeline; `js/media.js` (resolve local file → bundled → mirrors); download manager with `@capacitor/filesystem` (`downloads.html`); import lecture from file (WhatsApp/Bluetooth sharing); fix **Download PDF / Share this page** in `reader.html` (WebView ignores normal download links → use Filesystem + Share).
- [ ] **Step 6 — Release prep**: signing keystore (backed up in 3+ places, **never committed**), signed **AAB** workflow with GitHub Secrets, Play App Signing, Play Console listing (privacy policy, Data safety form, screenshots), **Play Asset Delivery** packs for core audio.
- [ ] **Step 7 — Longevity & succession**: organisation Play account with multiple owners (e.g. UMSC), yearly **targetSdk update runbook** (Google hides apps that fall behind), keystore custody plan, public repo + Internet Archive copy of content, signed APK on GitHub Releases as sideload backup, written bus-factor doc.
- [ ] *Optional polish*: API 33+ `setSplashScreenTheme` so even the very first OS-drawn splash frame matches the theme.

---

## 6. Known issues / limitations

- The OS draws a very brief system splash before our themed splash; it is a plain navy colour (default theme). Android does not let us recolour it dynamically on all versions.
- Reader **Download PDF** / **Share this page** will not work inside the app yet (Step 5).
- Debug APK only so far (not signed for Play).
- Not yet verified on device: everything marked `[~]` above.
- Nothing has been tested on Android < 12 for the splash fallback.

---

## 7. Working agreement (how the owner wants to work)

- Be **direct**: lead with the ready-to-use solution; keep explanations short and secondary.
- Deliver **complete files or verified git patches**, not partial snippets. Verify patches with `git apply --check` on a fresh clone first.
- Owner is on **Windows PowerShell**: give commands one per line (no `&&`).
- Tokens are limited: don't repeat settled decisions; read this file instead of re-asking.
- Keep the UI **visually identical**; fix behaviour, not design.
- Be honest about what was **not** tested (no Android SDK in the assistant's sandbox; CI is the real test).

---

## 8. Update log (newest first)

- **2026-12-04** — Step 2b: themed splash (`index.html`), `ThemeBridge` native plugin + `theme.js` sync, neutral native splash, added this file.
- **2026-12-03** — Step 2: self-hosted fonts, reader top-bar fix, icon/splash assets, `capacitor.config.json` system-bar settings.
- **2026-12-03** — Step 1: Capacitor shell; CI fixed (Node 24, preinstalled Android SDK, `working-directory: android`).
