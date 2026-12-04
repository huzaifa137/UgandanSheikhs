<?php
/* Run: php backend/tests/lecture_order.php   (no Laravel, no database needed) */
require __DIR__ . '/../app/Services/LectureOrder.php';

use App\Services\LectureOrder;

$fails = 0;
function check(array $got, array $want, string $msg): void { global $fails; $ok = $got === $want; echo ($ok ? 'PASS ' : 'FAIL ') . $msg . ($ok ? '' : '  got ' . implode(',', $got)) . PHP_EOL; if (!$ok) { $fails++; } }

check(LectureOrder::place([], [], 'x', 0), ['x'], 'first lecture of an empty series');
check(LectureOrder::place(['a', 'b'], [], 'x', 0), ['x', 'a', 'b'], 'add at the top');
check(LectureOrder::place(['a', 'b'], [], 'x', 1), ['a', 'x', 'b'], 'add in the middle');
check(LectureOrder::place(['a', 'b'], [], 'x', 99), ['a', 'b', 'x'], 'position past the end = last');
check(LectureOrder::place(['a', 'x', 'b'], [], 'x', 2), ['a', 'b', 'x'], 'move down, never duplicated');
check(LectureOrder::place(['a', 'b', 'x'], [], 'x', 0), ['x', 'a', 'b'], 'move up');
check(LectureOrder::place(['t', 'a', 'b'], ['t'], 'x', 1), ['t', 'a', 'x', 'b'], 'hidden (trashed / other sheikh) lectures are kept and not counted');

echo PHP_EOL . ($fails ? "$fails FAILED" : 'all passed') . PHP_EOL;
exit($fails ? 1 : 0);
