<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;

/**
 * Kus SQL, který Eloquent neumí vyjádřit metodou — bitové operátory
 * a `<<=` nad `inet` —, se jménem sloupce uvozeným gramatikou.
 *
 * Šablona je `literal-string`, takže do ní nemůže vstoupit nic od
 * klienta, a jméno sloupce se uvozuje až ve chvíli, kdy je gramatika
 * známá. Tím je tohle jediné místo, kde se jméno sloupce dostává do SQL.
 */
final readonly class ColumnExpression implements Expression
{
    /** @param literal-string $template `%s` je místo pro jméno sloupce */
    public function __construct(
        private string $template,
        private string $column,
    ) {}

    public function getValue(Grammar $grammar): string
    {
        return sprintf($this->template, $grammar->wrap($this->column));
    }
}
