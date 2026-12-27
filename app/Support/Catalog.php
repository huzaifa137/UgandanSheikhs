<?php

namespace App\Support;

use App\Models\Series;
use App\Models\Sheikh;
use App\Models\Staff;
use App\Models\Topic;

/** The topics, sheikhs and series handed to the page scripts (window.CATALOG). */
class Catalog
{
    /** Listeners get published items only; a hidden sheikh hides their series too. */
    public static function forListeners(): array
    {
        $sheikhs = Sheikh::where('status', 'Published')->orderBy('id')->get();
        $series = Series::with(['sheikh', 'topic'])->where('status', 'Published')
            ->whereIn('sheikh_id', $sheikhs->pluck('id'))->orderBy('id')->get();

        return self::shape(Topic::orderBy('id')->get(), $sheikhs, $series);
    }

    /** Staff also get drafts and the trash. A sheikh account gets only its own records. */
    public static function forStaff(Staff $staff): array
    {
        $sheikhs = Sheikh::withTrashed()->orderBy('id');
        $series = Series::withTrashed()->with(['sheikh', 'topic'])->orderBy('id');

        if ($staff->role === 'sheikh') {
            $sheikhs->where('code', $staff->sheikh_ref);
            $series->whereHas('sheikh', fn ($q) => $q->withTrashed()->where('code', $staff->sheikh_ref));
        }

        return self::shape(Topic::withTrashed()->orderBy('id')->get(), $sheikhs->get(), $series->get());
    }

    private static function shape($topics, $sheikhs, $series): array
    {
        $trash = fn ($m) => $m->deleted_at
            ? ['deletedAt' => $m->deleted_at->toIso8601String(), 'deletedBy' => $m->deleted_by]
            : [];

        return [
            // False on a database that was never seeded or filled: the pages then keep their samples.
            'ready' => Sheikh::withTrashed()->exists(),
            'topics' => $topics->map(fn (Topic $t) => [
                'id' => $t->code, 'slug' => $t->slug, 'name' => $t->name, 'color' => $t->color, 'status' => 'Published',
            ] + $trash($t))->values()->all(),
            'sheikhs' => $sheikhs->map(fn (Sheikh $s) => [
                'id' => $s->code, 'name' => $s->name, 'city' => $s->city, 'country' => $s->country, 'bio' => (string) $s->bio,
                'img' => $s->image, 'status' => $s->status, 'featured' => $s->featured, 'verified' => $s->verified,
            ] + $trash($s))->values()->all(),
            'series' => $series->map(fn (Series $s) => [
                'id' => $s->code, 'title' => $s->title, 'artistId' => $s->sheikh->code, 'genre' => $s->topic?->name ?? '',
                'type' => $s->type, 'year' => $s->year, 'description' => (string) $s->description, 'label' => $s->publisher,
                'copyright' => $s->copyright, 'art' => $s->image, 'status' => $s->status, 'featured' => $s->featured,
                'bookIds' => $s->book_ids ?? [],
            ] + $trash($s))->values()->all(),
        ];
    }
}
