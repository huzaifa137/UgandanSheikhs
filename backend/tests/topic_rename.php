<?php
/* Run: php backend/tests/topic_rename.php   (no Laravel; needs php-sqlite3 only for the transaction check, skipped if missing)
   1. TopicRename::TARGETS must list EVERY column in the migration that holds a topic name (a forgotten one would keep the old name).
   2. The same "rewrite in one transaction, roll back on failure" shape the controller uses, run on SQLite.
   3. The catalog codec leaves trashed topics out. */
require __DIR__ . '/../app/Services/TopicRename.php';
require __DIR__ . '/../app/Services/CatalogCodec.php';

use App\Services\CatalogCodec;
use App\Services\TopicRename;

$fails = 0;
function ok(bool $c, string $m): void { global $fails; echo ($c ? 'PASS ' : 'FAIL ') . $m . PHP_EOL; if (!$c) { $fails++; } }

// 1) every genre/topic text column in the migration is covered
$mig = file_get_contents(__DIR__ . '/../database/migrations/2026_12_05_000001_create_catalog_tables.php');
$found = [];
foreach (['artists', 'albums', 'tracks', 'books'] as $table) {
    if (preg_match("/Schema::create\('$table'.*?\n        \}\);/s", $mig, $m) && preg_match_all("/\\\$t->string\('(genre|topic)'/", $m[0], $cols)) {
        foreach ($cols[1] as $c) { $found[] = [$table, $c]; }
    }
}
sort($found); $want = TopicRename::TARGETS; sort($want);
ok($found === $want, 'TARGETS = every topic column in the migration (' . implode(', ', array_map(fn ($p) => "$p[0].$p[1]", $found)) . ')');

// 2) the transaction
if (!extension_loaded('pdo_sqlite')) { echo "SKIP sqlite checks (pdo_sqlite missing)\n"; }
else {
    $db = new PDO('sqlite::memory:'); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    foreach (['artists' => 'genre', 'albums' => 'genre', 'tracks' => 'genre', 'books' => 'topic'] as $t => $c) {
        $db->exec("CREATE TABLE $t (id TEXT PRIMARY KEY, $c TEXT, deleted_at TEXT)");
        $db->exec("INSERT INTO $t VALUES ('$t-1','Fiqh',NULL), ('$t-2','Fiqh','2026-01-01'), ('$t-3','Aqeedah',NULL)");       // 2 = trashed row, 3 = another topic
    }
    $rewrite = fn (string $from, string $to) => fn (string $table, string $col) => $db->prepare("UPDATE $table SET $col = ? WHERE $col = ?")->execute([$to, $from]) ? $db->query('SELECT changes()')->fetchColumn() : 0;
    $count = fn (string $name) => (int) array_sum(array_map(fn ($p) => $db->query("SELECT COUNT(*) FROM $p[0] WHERE $p[1] = " . $db->quote($name))->fetchColumn(), TopicRename::TARGETS));

    $db->beginTransaction(); $moved = TopicRename::cascade($rewrite('Fiqh', 'Islamic Law')); $db->commit();
    ok($moved === ['artists' => 2, 'albums' => 2, 'tracks' => 2, 'books' => 2], 'rename rewrites sheikhs, series, lectures and books (trashed rows too)');
    ok($count('Fiqh') === 0 && $count('Islamic Law') === 8 && $count('Aqeedah') === 4, 'old name gone everywhere, other topics untouched');

    $n = 0;   // a failure half way must leave NOTHING renamed
    $db->beginTransaction();
    try { TopicRename::cascade(function ($table, $col) use (&$n, $rewrite) { if (++$n === 3) throw new RuntimeException('boom'); return $rewrite('Islamic Law', 'Fiqh 2')($table, $col); }); $db->commit(); }
    catch (RuntimeException $e) { $db->rollBack(); }
    ok($count('Fiqh 2') === 0 && $count('Islamic Law') === 8, 'failure half way: rolled back, no table is half renamed');
}

// 3) trashed topics are not exported
$rows = ['genres' => [['id' => 'fiqh', 'name' => 'Fiqh', 'color' => '#111111', 'sort' => 0, 'deleted_at' => null], ['id' => 'old', 'name' => 'Old', 'color' => '#222222', 'sort' => 1, 'deleted_at' => '2026-01-01 00:00:00']],
    'artists' => [], 'albums' => [], 'tracks' => [], 'album_track' => [], 'books' => [], 'book_series' => []];
$cat = CatalogCodec::toCatalog($rows, 1, true, '2026-12-05T00:00:00+00:00');
ok(array_column($cat['genres'], 'slug') === ['fiqh'], 'a topic in the trash is not in catalog.json');

echo PHP_EOL . ($fails ? "$fails FAILED" : 'all passed') . PHP_EOL;
exit($fails ? 1 : 0);
