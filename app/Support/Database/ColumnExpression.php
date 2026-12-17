<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;

/**
 * SQL Eloquent has no method for (bitwise operators, `<<=` over `inet`). The template is a `literal-string`,
 * so nothing from the client enters it, and the column name is quoted by the grammar.
 */
final readonly class ColumnExpression implements Expression
{
    /** @param literal-string $template `%s` stands for the column name */
    public function __construct(
        private string $template,
        private string $column,
    ) {}

    public function getValue(Grammar $grammar): string
    {
        return sprintf($this->template, $grammar->wrap($this->column));
    }
}
