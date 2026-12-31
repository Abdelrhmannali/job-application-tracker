<?php

namespace App\Support;

/**
 * Build LIKE patterns from user search terms.
 *
 * A raw term goes into the pattern as written, so a caller searching for
 * "50%" or "a_b" would otherwise hand the database a wildcard and match rows
 * that do not contain those characters at all. The term is escaped here and
 * the query adds the matching ESCAPE clause.
 */
class LikeSearch
{
    /**
     * The escape character, chosen because every driver the API runs on
     * accepts it as a plain one-character literal.
     */
    public const ESCAPE = '!';

    /**
     * Wrap a search term in wildcards, escaping the wildcard characters inside it.
     */
    public static function pattern(string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE, '%', '_'],
            [self::ESCAPE.self::ESCAPE, self::ESCAPE.'%', self::ESCAPE.'_'],
            $term,
        );

        return '%'.$escaped.'%';
    }

    /**
     * The SQL for a column comparison against a pattern from pattern().
     */
    public static function condition(string $column): string
    {
        return $column." like ? escape '".self::ESCAPE."'";
    }
}
