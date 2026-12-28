<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A playlist made by staff and public to every listener. */
class OfficialCollection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    /** The pages print these as HTML, also inside click handlers, so markup characters are swapped out. */
    public static function safe(string $text): string
    {
        $text = strtr($text, ['<' => '‹', '>' => '›', '"' => '”', '\\' => '/']);

        return preg_replace('/&(?=#|\w+;)/', '＆', $text);
    }

    public function toClient(): array
    {
        return [
            'id' => $this->id, 'name' => self::safe($this->name), 'description' => self::safe($this->description),
            'items' => $this->items, 'updated' => $this->updated_at->toIso8601String(),
        ];
    }
}
