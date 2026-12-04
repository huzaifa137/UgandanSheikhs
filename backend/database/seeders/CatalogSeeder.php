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
                $this->insertRows($table, $rows[$table], 100, ['created_at' => $now, 'updated_at' => $now]);
            }
            foreach (['album_track', 'book_series'] as $table) {
                $this->insertRows($table, $rows[$table], 200);
            }
        });
    }

    /**
     * Laravel builds a multi-row INSERT from the FIRST row's columns, so rows with different
     * optional fields (e.g. one series has "art", the rest do not) must be inserted in groups
     * that share exactly the same columns.
     */
    private function insertRows(string $table, array $rows, int $chunk, array $extra = []): void
    {
        $groups = [];
        foreach ($rows as $r) {
            $r += $extra;
            ksort($r);
            $groups[implode('|', array_keys($r))][] = $r;
        }
        foreach ($groups as $group) {
            foreach (array_chunk($group, $chunk) as $part) {
                DB::table($table)->insert($part);
            }
        }
    }
}
