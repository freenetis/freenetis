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

    /** What Laravel's TrimStrings takes off the ends of a value (`Str::trim`), as a class of a PostgreSQL pattern. */
    private const string TRIMMED = '[\u0009-\u000D\u0020\u0085\u00A0\u00AD\u034F\u061C\u115F\u1160\u1680\u17B4\u17B5'
        .'\u180E\u2000-\u200F\u2028\u2029\u202F\u205F\u2060-\u2065\u206A-\u206F\u2800\u3000\u3164\uFEFF'
        .'\uFFA0\U0001D159\U0001D173-\U0001D17A\U000E0020]';

    /** The text of the column without what Laravel trims off a value the reader sends. */
    public static function trimmed(string $column): ColumnExpression
    {
        // An escape string reads the same whatever `standard_conforming_strings` says.
        /** @var literal-string $class */
        $class = str_replace('\\', '\\\\', self::TRIMMED);

        return new ColumnExpression("regexp_replace(%s::text, E'^{$class}+|{$class}+\$', '', 'g')", $column);
    }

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
