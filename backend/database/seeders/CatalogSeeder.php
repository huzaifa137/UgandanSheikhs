<?php

namespace Database\Seeders;

use App\Services\CatalogCodec;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** php artisan db:seed --class=CatalogSeeder   (safe to run again: it replaces the sample catalog rows) */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(__DIR__ . '/catalog.seed.json'), true, 512, JSON_THROW_ON_ERROR);
        $rows = CatalogCodec::toRows($catalog);
        $now = now();

        DB::transaction(function () use ($rows, $now) {
            foreach (['book_series', 'album_track', 'books', 'tracks', 'albums', 'artists', 'genres'] as $table) {
                DB::table($table)->delete();
            }
            foreach (['genres', 'artists', 'albums', 'tracks', 'books'] as $table) {
                foreach (array_chunk($rows[$table], 100) as $chunk) {
                    DB::table($table)->insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
                }
            }
            foreach (['album_track', 'book_series'] as $table) {
                foreach (array_chunk($rows[$table], 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });
    }
}
