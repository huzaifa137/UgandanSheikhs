<?php
/* Run: php backend/tests/catalog_roundtrip.php      (no Laravel, no database needed)
   seed catalog.json -> table rows -> catalog again must give the SAME catalog; plus the publishing rules. */
require __DIR__ . '/../app/Services/CatalogCodec.php';

use App\Services\CatalogCodec;

$fails = 0;
function check(bool $ok, string $msg): void { global $fails; echo ($ok ? 'PASS ' : 'FAIL ') . $msg . PHP_EOL; if (!$ok) { $fails++; } }
function canon($v) { if (is_array($v)) { if (array_keys($v) !== range(0, count($v) - 1)) { ksort($v); } return array_map('canon', $v); } return $v; }
function strip(array $c): array { unset($c['version'], $c['generatedAt'], $c['sample']); return canon($c); }

$seed = json_decode(file_get_contents(__DIR__ . '/../database/seeders/catalog.seed.json'), true);
$rows = CatalogCodec::toRows($seed);
$out = CatalogCodec::toCatalog($rows, 5, false, '2026-12-05T00:00:00Z');

check(count($rows['tracks']) === 60 && count($rows['album_track']) > 60, 'seed becomes rows (60 lectures, links in the pivot table)');
foreach (['genres', 'artists', 'albums', 'tracks', 'books'] as $k) {
    check(canon($seed[$k]) == canon($out[$k]), "round trip keeps every $k field exactly");
}
check(strip($seed) == strip($out), 'whole catalog identical after rows -> catalog');

$r = $rows; $r['tracks'][0]['status'] = 'Draft'; $r['tracks'][1]['deleted_at'] = '2026-01-01 00:00:00'; $r['tracks'][2]['publish_at'] = '2099-01-01 00:00:00';
$o = CatalogCodec::toCatalog($r, 1, true, 'x', '2026-12-05 00:00:00');
$ids = array_column($o['tracks'], 'id');
check(count($o['tracks']) === 57 && !in_array($rows['tracks'][0]['id'], $ids, true), 'draft, deleted and not-yet-scheduled lectures are left out');
$inAlbums = array_merge(...array_column($o['albums'], 'trackIds'));
check(!in_array($rows['tracks'][0]['id'], $inAlbums, true), 'left-out lectures also disappear from series');

$r = $rows;
$r['tracks'][0]['status'] = 'Scheduled'; $r['tracks'][0]['publish_at'] = '2026-12-01 00:00:00';
$r['tracks'][1]['status'] = 'Scheduled'; $r['tracks'][1]['publish_at'] = '2099-01-01 00:00:00';
$r['tracks'][2]['status'] = 'Scheduled'; $r['tracks'][2]['publish_at'] = null;
$r['tracks'][3]['description'] = 'About this lecture';
$o = CatalogCodec::toCatalog($r, 1, true, 'x', '2026-12-05 00:00:00');
$ids = array_column($o['tracks'], 'id');
check(in_array($rows['tracks'][0]['id'], $ids, true) && !in_array($rows['tracks'][1]['id'], $ids, true) && !in_array($rows['tracks'][2]['id'], $ids, true), 'scheduled lecture is exported only once its time has passed');
check(($o['tracks'][array_search($rows['tracks'][3]['id'], $ids, true)]['description'] ?? '') === 'About this lecture', 'lecture description reaches the catalog');

$r = $rows; $r['books'][0]['file'] = null;
$o = CatalogCodec::toCatalog($r, 1, true, 'x');
check(count($o['books']) === 0 && !array_filter($o['tracks'], fn ($t) => isset($t['bookRef'])), 'a book with no file (PDF not uploaded yet) stays out of the catalog');

$r = $rows; $r['artists'][0]['status'] = 'Draft';   // first sheikh unpublished
$o = CatalogCodec::toCatalog($r, 1, true, 'x');
$gone = $rows['artists'][0]['id'];
check(!in_array($gone, array_column($o['artists'], 'id'), true) && !in_array($gone, array_column($o['tracks'], 'artistId'), true) && !in_array($gone, array_column($o['albums'], 'artistId'), true), 'unpublishing a sheikh removes their series and lectures too');

$r = $rows; $r['books'][0]['status'] = 'Draft';
$o = CatalogCodec::toCatalog($r, 1, true, 'x');
$noRef = array_filter($o['tracks'], fn ($t) => isset($t['bookRef']));
check(count($o['books']) === 0 && count($noRef) === 0, 'unpublished book: lecture links to it are dropped');
check(json_encode($out) !== false && json_decode(json_encode($out), true)['schema'] === 1, 'output is valid JSON, schema 1');

echo PHP_EOL . ($fails ? "$fails FAILED" : 'all passed') . PHP_EOL;
exit($fails ? 1 : 0);
