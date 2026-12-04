<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * php artisan admin:ui [--mobile=PATH]
 * Copies the app's own admin UI (<mobile repo>/artistcamp, same design) to public/ui and switches it to "server mode":
 * `window.US_ADMIN_API` is put in front of js/admin-core.js, so sign-in is checked by this Laravel project.
 * Run it again after every change to the UI in the mobile repo. Open http://127.0.0.1:8000/console
 */
class AdminUi extends Command
{
    protected $signature = 'admin:ui {--mobile= : Path of the UgandanSheikhs (mobile) repo; default CATALOG_MOBILE_PATH in .env}';
    protected $description = 'Copy the app admin UI into public/ui and connect it to this server';

    public function handle(): int
    {
        $mobile = $this->option('mobile') ?: config('catalog.mobile_path');
        if (!$mobile) {
            $this->error('Set CATALOG_MOBILE_PATH in .env or pass --mobile=.');
            return self::FAILURE;
        }
        $src = rtrim($mobile, '/\\') . DIRECTORY_SEPARATOR . 'artistcamp';
        if (!is_file($src . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'login.html')) {
            $this->error("Admin UI not found in $src");
            return self::FAILURE;
        }
        $dst = public_path('ui');
        File::deleteDirectory($dst);
        File::copyDirectory($src, $dst);

        $core = $dst . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'admin-core.js';
        file_put_contents($core, "window.US_ADMIN_API = \"/api/admin\";\n" . file_get_contents($core));

        $gi = base_path('.gitignore');
        if (is_file($gi) && !str_contains(file_get_contents($gi), '/public/ui')) {
            file_put_contents($gi, "\n/public/ui\n", FILE_APPEND);     // generated copy: never commit it
        }
        $this->info('Admin UI copied to public/ui');
        $this->line('Open http://127.0.0.1:8000/console');
        return self::SUCCESS;
    }
}
