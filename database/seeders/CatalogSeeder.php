<?php

namespace Database\Seeders;

use App\Models\Series;
use App\Models\Sheikh;
use App\Models\Topic;
use Illuminate\Database\Seeder;

/** Topics, plus the sample sheikhs and series (never on the live site). Re-running keeps admin edits. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/catalog.json'), true);

        foreach ($data['topics'] as $row) {
            Topic::withTrashed()->firstOrCreate(['code' => $row['code']], $row);
        }

        if (app()->isProduction()) {
            $this->command?->warn('CatalogSeeder: sample sheikhs and series are not added on the live site.');

            return;
        }

        foreach ($data['sheikhs'] as $row) {
            Sheikh::withTrashed()->firstOrCreate(['code' => $row['code']], $row);
        }

        foreach ($data['series'] as $row) {
            $row['sheikh_id'] = Sheikh::withTrashed()->where('code', $row['sheikh'])->value('id');
            $row['topic_id'] = Topic::withTrashed()->where('name', $row['topic'])->value('id');
            unset($row['sheikh'], $row['topic']);
            Series::withTrashed()->firstOrCreate(['code' => $row['code']], $row);
        }
    }
}
