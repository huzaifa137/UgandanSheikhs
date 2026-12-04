<?php

namespace App\Services;

/**
 * Sheikhs, series, lectures and books store a topic as its NAME (text), not as an id.
 * Renaming a topic therefore has to rewrite that text everywhere it is used. This list is the one place that says where.
 * ApiTopicController runs it inside the same DB transaction as the topic's own update, so either everything changes or nothing does.
 * `php backend/tests/topic_rename.php` checks this list against the migration, so a new "genre"/"topic" column cannot be forgotten.
 */
final class TopicRename
{
    /** [table, column] pairs that hold a topic name */
    public const TARGETS = [['artists', 'genre'], ['albums', 'genre'], ['tracks', 'genre'], ['books', 'topic']];

    /**
     * @param callable(string $table, string $column): int $rewrite  rewrites one column from the old name to the new one, returns the rows changed
     * @return array<string,int> rows changed per table
     */
    public static function cascade(callable $rewrite): array
    {
        $moved = [];
        foreach (self::TARGETS as [$table, $column]) {
            $moved[$table] = (int) $rewrite($table, $column);
        }
        return $moved;
    }
}
