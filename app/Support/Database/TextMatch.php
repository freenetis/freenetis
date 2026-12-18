<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every search for text a user typed: the case and the accents of either side do not matter,
 * so `nova` finds `Novák` and `cerna` finds `Černá`. What was typed is a literal, `%` and `_`
 * included. A column of another type is compared as its text, so a part of an address or a
 * number is found too.
 */
final class TextMatch
{
    /** @var array<string, array{string, string}> where the typed text may stand => the pattern around it */
    private const array AROUND = [
        'anywhere' => ['%', '%'],
        'start' => ['', '%'],
        'end' => ['%', ''],
        'whole' => ['', ''],
    ];

    /**
     * @template TBuilder of Builder<covariant Model>
     *
     * @param  TBuilder  $query
     * @param  'anywhere'|'start'|'end'|'whole'  $at
     * @param  'and'|'or'  $boolean
     * @return TBuilder
     */
    public static function like(Builder $query, string $column, string $term, string $at = 'anywhere', string $boolean = 'and'): Builder
    {
        return self::compare($query, 'ILIKE', $column, $term, $at, $boolean);
    }

    /**
     * @template TBuilder of Builder<covariant Model>
     *
     * @param  TBuilder  $query
     * @param  'anywhere'|'start'|'end'|'whole'  $at
     * @return TBuilder
     */
    public static function notLike(Builder $query, string $column, string $term, string $at = 'anywhere'): Builder
    {
        return self::compare($query, 'NOT ILIKE', $column, $term, $at, 'and');
    }

    /**
     * @template TBuilder of Builder<covariant Model>
     *
     * @param  TBuilder  $query
     * @param  'ILIKE'|'NOT ILIKE'  $operator
     * @param  'anywhere'|'start'|'end'|'whole'  $at
     * @param  'and'|'or'  $boolean
     * @return TBuilder
     */
    private static function compare(Builder $query, string $operator, string $column, string $term, string $at, string $boolean): Builder
    {
        [$before, $after] = self::AROUND[$at];
        $template = $operator === 'ILIKE'
            ? 'unaccented(%s::text) ILIKE (? || like_literal(?) || ?)'
            : 'unaccented(%s::text) NOT ILIKE (? || like_literal(?) || ?)';

        return $query->whereRaw(new ColumnExpression($template, $column), [$before, $term, $after], $boolean);
    }
}
