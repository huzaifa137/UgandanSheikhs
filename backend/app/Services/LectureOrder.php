<?php

namespace App\Services;

/** Pure PHP (tested by backend/tests/lecture_order.php): where a lecture lands inside a series. */
class LectureOrder
{
    /**
     * @param string[] $current  every lecture id in the series, in order
     * @param string[] $hidden   ids the person in the admin cannot see (in the trash, or another sheikh's): they are kept, not counted
     * @param int      $position 0-based place among the VISIBLE lectures; too large = at the end
     * @return string[] the new order
     */
    public static function place(array $current, array $hidden, string $id, int $position): array
    {
        $list = array_values(array_filter($current, static fn ($x) => $x !== $id));
        $position = max(0, $position);
        $seen = 0;
        foreach ($list as $i => $x) {
            if (in_array($x, $hidden, true)) {
                continue;
            }
            if ($seen === $position) {
                array_splice($list, $i, 0, [$id]);
                return $list;
            }
            $seen++;
        }
        $list[] = $id;
        return $list;
    }
}
