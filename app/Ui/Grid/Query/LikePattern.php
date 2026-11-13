<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

/**
 * Text, který uživatel napsal, jako vzor pro `ILIKE`.
 *
 * `%` a `_` jsou v `LIKE` zástupné znaky, ale uživatel je píše jako znaky:
 * `10_1` má najít `10_1`, ne `10.1` a `1001`, a `%` nemá vrátit celou
 * tabulku. Escape je zpětné lomítko, tedy to, co Postgres bere bez
 * `ESCAPE`.
 */
final class LikePattern
{
    public static function escape(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }

    public static function contains(string $term): string
    {
        return '%'.self::escape($term).'%';
    }
}
