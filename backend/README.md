# Ugandan Sheikhs — Laravel backend kit (Step 4, slice 1)

A drop-in for a **fresh Laravel 11/12 project**. It adds the catalog database and the command that publishes the
catalog the app reads. Nothing here is needed by the app at run time: the app only ever reads `catalog.json`.

## Quick install (one script)
From a PowerShell window opened in the folder that should contain the new project:
```
powershell -ExecutionPolicy Bypass -File C:\path\to\UgandanSheikhs\backend\setup.ps1 -MobileRepo "C:\path\to\UgandanSheikhs"
```
It creates the Laravel project, copies this kit, fills `.env`, then runs migrate, the seeder and the export. Or do it by hand:

## Install by hand (PowerShell, one command per line)
```
composer create-project laravel/laravel ugandan-sheikhs-admin
cd ugandan-sheikhs-admin
```
Copy the contents of this `backend/` folder over the new project (keep the folder structure):
`app/`, `config/`, `database/`. Then in `.env` set your MySQL details and the path of the mobile repo:
```
DB_CONNECTION=mysql
DB_DATABASE=ugandan_sheikhs
CATALOG_MOBILE_PATH=C:\path\to\UgandanSheikhs
```
```
php artisan migrate
php artisan db:seed --class=CatalogSeeder
php artisan catalog:export
```
`catalog:export` writes `public/catalog.json` (upload to every mirror) and
`<mobile repo>/artistcamp/js/catalog.bundle.js` (ships inside the APK). Commit + push the mobile repo to build a new APK.

## The app's own admin UI (Step 4c-2a)
```
php artisan migrate
php artisan admin:create you@example.com --name="Your Name" --role=super_admin
php artisan admin:ui
php artisan serve
```
Open http://127.0.0.1:8000/console. `admin:ui` copies `artistcamp/` (same design as the app) into `public/ui` and connects its sign-in to this server;
run it again whenever the UI changes in the mobile repo. Roles: `super_admin`, `editor`, `moderator`, `sheikh` (needs `--sheikh=<id>`).
Everything old is redirected here: `/`, `/login`, `/admin`, `/admin/sheikhs` all land in the new UI. **Sheikhs are saved to MySQL** (add, edit, publish/unpublish, trash/restore) and the **Publish catalog** button on the Sheikhs page runs `catalog:export`. **Series** and **lectures** (including which series a lecture is in, and its order) are saved too; run `php artisan migrate` after pulling the lectures stage. **Books** (details, which series they belong to, and lecture pages) are saved too; PDFs are not uploaded yet. Topics are still browser-only (next slice).
After pulling this update into an existing Laravel project you can delete the dead files `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/Admin/SheikhController.php` and `resources/views/admin/`, then run `php artisan route:clear` and `php artisan admin:ui`.

## Rules (do not break)
- **Ids are text** (`ssenjala`, `alb-21`, `trk-53`, `book-1`) and are permanent: phones store likes/history by id.
- Catalog field names only ever get **added**, never renamed (`schema` stays 1). See `PROJECT_STATUS.md` section 7.
- Only rows with `status = Published` (or `Scheduled` with `publish_at` in the past) and not soft-deleted are exported (a book also needs a `file`). Unpublishing a sheikh removes their series and lectures from the catalog too.
- `php backend/tests/lecture_order.php` checks where a lecture lands in a series.
- `php backend/tests/catalog_roundtrip.php` (no Laravel needed) proves seed → database rows → catalog gives back the same catalog. Run it after touching `CatalogCodec.php`.

## What is NOT built yet (next slices)
Server sync for topics, uploads and Opus pipeline (Step 5), users/comments/likes, hosting + mirrors.
Eloquent models are not needed for the export; add them with the admin CRUD slice.
