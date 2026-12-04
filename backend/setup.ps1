# Ugandan Sheikhs - Laravel admin project setup (Step 4b). Run from the folder that should CONTAIN the new project.
# Usage (PowerShell):  .\setup.ps1 -MobileRepo "C:\path\to\UgandanSheikhs" -DbName ugandan_sheikhs
param(
  [Parameter(Mandatory=$true)][string]$MobileRepo,
  [string]$Project = "ugandan-sheikhs-admin",
  [string]$DbName = "ugandan_sheikhs",
  [string]$DbUser = "root",
  [string]$DbPass = ""
)
$ErrorActionPreference = "Stop"
$kit = Join-Path $MobileRepo "backend"
if (-not (Test-Path $kit)) { throw "backend kit not found at $kit" }

composer create-project laravel/laravel $Project
if ($LASTEXITCODE -ne 0) { throw "composer create-project failed" }
Set-Location $Project

Copy-Item -Recurse -Force (Join-Path $kit "app\*") "app\"
Copy-Item -Recurse -Force (Join-Path $kit "config\*") "config\"
Copy-Item -Recurse -Force (Join-Path $kit "database\*") "database\"
Copy-Item -Recurse -Force (Join-Path $kit "routes\*") "routes\"
Copy-Item -Recurse -Force (Join-Path $kit "resources\*") "resources\"

$env = Get-Content .env -Raw
function Set-Env($text, $key, $value) {
  if ($text -match "(?m)^#?\s*$key=.*$") { return ($text -replace "(?m)^#?\s*$key=.*$", "$key=$value") }
  return $text + "`n$key=$value"
}
$env = Set-Env $env "DB_CONNECTION" "mysql"
$env = Set-Env $env "DB_HOST" "127.0.0.1"
$env = Set-Env $env "DB_PORT" "3306"
$env = Set-Env $env "DB_DATABASE" $DbName
$env = Set-Env $env "DB_USERNAME" $DbUser
$env = Set-Env $env "DB_PASSWORD" $DbPass
$env = Set-Env $env "CATALOG_MOBILE_PATH" $MobileRepo
Set-Content .env $env -NoNewline

Write-Host "Create the empty MySQL database '$DbName' first (phpMyAdmin or: mysql -u $DbUser -e 'CREATE DATABASE $DbName CHARACTER SET utf8mb4')." -ForegroundColor Yellow
Read-Host "Press Enter when the database exists"

php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw "migrate failed" }
php artisan db:seed --class=CatalogSeeder --force
if ($LASTEXITCODE -ne 0) { throw "seeder failed" }
php artisan catalog:export
if ($LASTEXITCODE -ne 0) { throw "catalog:export failed" }
php artisan admin:ui
if ($LASTEXITCODE -ne 0) { throw "admin:ui failed" }
Write-Host "Next: php artisan admin:create you@example.com --name=YourName --role=super_admin   then   php artisan serve   then open http://127.0.0.1:8000/console" -ForegroundColor Yellow
Write-Host "Done. public\catalog.json and the app bundle were written." -ForegroundColor Green
