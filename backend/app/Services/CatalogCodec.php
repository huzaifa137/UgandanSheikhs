<?php

namespace App\Services;

/**
 * Pure PHP (no Laravel, no database): converts between catalog.json (schema 1) and table rows.
 *   toRows($catalog)   -> rows ready to insert (used by the seeder, also by the tests)
 *   toCatalog($rows)   -> the public catalog (used by `php artisan catalog:export`)
 * Only Published (or Scheduled and due), not-deleted rows (books also need a file) whose parents exist reach the catalog. Field names in the catalog
 * are the ones the app already reads (see artistcamp/js/data.js): NEVER rename, only add.
 */
class CatalogCodec
{
    public const SCHEMA = 1;

    /** catalog field => table column (only where they differ) */
    private const MAP = [
        'artists' => [],
        'albums' => ['artistId' => 'artist_id'],
        'tracks' => ['artistId' => 'artist_id', 'bookRef' => 'book_ref', 'syncPoints' => 'sync_points'],
        'books' => ['titleAr' => 'title_ar', 'subtitleAr' => 'subtitle_ar', 'authorAr' => 'author_ar', 'pageOffset' => 'page_offset',
            'fileSize' => 'file_size', 'sheikhId' => 'sheikh_id'],
    ];
    private const JSON_COLS = ['tracks' => ['audio', 'book_ref', 'sync_points'], 'books' => ['chapters']];
    /** catalog fields that are NOT plain columns (handled by hand) */
    private const SKIP = ['albums' => ['trackIds', 'bookIds'], 'books' => ['seriesIds']];
    private const BOOLS = ['verified', 'explicit', 'downloadable', 'scanned', 'featured'];
    private const INTS = ['duration', 'plays', 'downloads', 'likes', 'year', 'pages', 'page_offset', 'file_size', 'readers'];

    public static function toRows(array $c): array
    {
        $rows = ['genres' => [], 'artists' => [], 'albums' => [], 'tracks' => [], 'album_track' => [], 'books' => [], 'book_series' => []];

        foreach (($c['genres'] ?? []) as $i => $g) {
            $rows['genres'][] = ['id' => $g['slug'], 'name' => $g['name'], 'color' => $g['color'] ?? '#0E7F5C', 'sort' => $i];
        }
        foreach (['artists', 'albums', 'tracks', 'books'] as $table) {
            foreach (($c[$table] ?? []) as $i => $item) {
                $row = [];
                foreach ($item as $field => $value) {
                    if (in_array($field, self::SKIP[$table] ?? [], true) || str_starts_with((string) $field, '_')) {
                        continue;     // '_xxx' = runtime flags of the prototype UI, never stored
                    }
                    $col = self::MAP[$table][$field] ?? $field;
                    if (in_array($col, self::JSON_COLS[$table] ?? [], true)) {
                        $value = $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    $row[$col] = $value;
                }
                $row['sort'] = $i;
                $row['status'] = $row['status'] ?? 'Published';
                $rows[$table][] = $row;
            }
        }
        foreach (($c['albums'] ?? []) as $a) {
            foreach (($a['trackIds'] ?? []) as $n => $tid) {
                $rows['album_track'][] = ['album_id' => $a['id'], 'track_id' => $tid, 'sort' => $n];
            }
            foreach (($a['bookIds'] ?? []) as $n => $bid) {
                $rows['book_series'][] = ['book_id' => $bid, 'album_id' => $a['id'], 'sort' => $n];
            }
        }
        return $rows;
    }

    public static function toCatalog(array $rows, int $version, bool $complete, string $generatedAt, ?string $now = null): array
    {
        $now = $now ?? gmdate('Y-m-d H:i:s');
        $live = static function (array $r) use ($now): bool {
            if (!empty($r['deleted_at'])) {
                return false;
            }
            $status = $r['status'] ?? 'Published';
            if ($status === 'Scheduled') {                              // goes live by itself once its time has passed
                return !empty($r['publish_at']) && $r['publish_at'] <= $now;
            }
            if ($status !== 'Published') {
                return false;
            }
            return empty($r['publish_at']) || $r['publish_at'] <= $now;
        };
        $bySort = static function (array $list): array {
            usort($list, static fn ($a, $b) => [(int) ($a['sort'] ?? 0), (string) ($a['id'] ?? '')] <=> [(int) ($b['sort'] ?? 0), (string) ($b['id'] ?? '')]);
            return array_values($list);
        };

        $genres = [];
        foreach ($bySort($rows['genres'] ?? []) as $g) {
            if (!empty($g['deleted_at'])) {                              // a topic in the trash is no tile or filter
                continue;
            }
            $genres[] = ['slug' => $g['id'], 'name' => $g['name'], 'color' => $g['color']];
        }

        $artists = array_values(array_filter($bySort($rows['artists'] ?? []), $live));
        $artistIds = array_column($artists, 'id');
        $tracks = array_values(array_filter($bySort($rows['tracks'] ?? []), fn ($r) => $live($r) && in_array($r['artist_id'], $artistIds, true)));
        $trackIds = array_column($tracks, 'id');
        $albums = array_values(array_filter($bySort($rows['albums'] ?? []), fn ($r) => $live($r) && in_array($r['artist_id'], $artistIds, true)));
        $albumIds = array_column($albums, 'id');
        $books = array_values(array_filter($bySort($rows['books'] ?? []), fn ($r) => $live($r) && !empty($r['file']) && (empty($r['sheikh_id']) || in_array($r['sheikh_id'], $artistIds, true))));
        $bookIds = array_column($books, 'id');

        $trackOrder = [];
        foreach ($bySort($rows['album_track'] ?? []) as $p) {
            $trackOrder[$p['album_id']][] = $p;
        }
        $bookOrder = [];
        $seriesOfBook = [];
        foreach (($rows['book_series'] ?? []) as $p) {
            $bookOrder[$p['album_id']][] = $p;
            $seriesOfBook[$p['book_id']][] = $p;
        }
        $order = static function (array $pairs): array {
            usort($pairs, static fn ($a, $b) => (int) $a['sort'] <=> (int) $b['sort']);
            return $pairs;
        };

        $out = ['schema' => self::SCHEMA, 'version' => $version, 'generatedAt' => $generatedAt, 'complete' => $complete,
            'genres' => $genres, 'artists' => [], 'albums' => [], 'tracks' => [], 'books' => []];

        foreach ($artists as $r) {
            $out['artists'][] = self::item('artists', $r);
        }
        foreach ($albums as $r) {
            $item = self::item('albums', $r);
            $item['trackIds'] = array_values(array_filter(array_column($order($trackOrder[$r['id']] ?? []), 'track_id'), fn ($id) => in_array($id, $trackIds, true)));
            $bids = array_values(array_filter(array_column($order($bookOrder[$r['id']] ?? []), 'book_id'), fn ($id) => in_array($id, $bookIds, true)));
            if ($bids) {
                $item['bookIds'] = $bids;
            }
            $out['albums'][] = $item;
        }
        foreach ($tracks as $r) {
            $item = self::item('tracks', $r);
            if (isset($item['bookRef']['bookId']) && !in_array($item['bookRef']['bookId'], $bookIds, true)) {
                unset($item['bookRef'], $item['syncPoints']);          // never point at a book that is not published
            }
            $out['tracks'][] = $item;
        }
        foreach ($books as $r) {
            $item = self::item('books', $r);
            $item['seriesIds'] = array_values(array_filter(array_column($order($seriesOfBook[$r['id']] ?? []), 'album_id'), fn ($id) => in_array($id, $albumIds, true)));
            $out['books'][] = $item;
        }
        return $out;
    }

    /** one table row -> one catalog object (columns that are null are left out, so "no art" stays "no art") */
    private static function item(string $table, array $r): array
    {
        $flip = array_flip(self::MAP[$table]);
        $item = [];
        foreach ($r as $col => $value) {
            if (in_array($col, ['sort', 'status', 'publish_at', 'created_at', 'updated_at', 'deleted_at'], true) || $value === null) {
                continue;
            }
            if (in_array($col, self::JSON_COLS[$table] ?? [], true) && is_string($value)) {
                $value = json_decode($value, true);
                if ($value === null) {
                    continue;
                }
            }
            if (in_array($col, self::BOOLS, true)) {
                $value = (bool) $value;
            } elseif (in_array($col, self::INTS, true)) {
                $value = (int) $value;           // some MySQL drivers return numbers as strings
            }
            $item[$flip[$col] ?? $col] = $value;
        }
        return $item;
    }
}
