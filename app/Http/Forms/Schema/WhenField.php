<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

/** The field a condition asks, waiting for what it compares with. */
final readonly class WhenField
{
    public function __construct(private string $name) {}

    public function equals(mixed $value): When
    {
        return When::compare('equals', $this->name, $value);
    }

    public function notEquals(mixed $value): When
    {
        return When::compare('not_equals', $this->name, $value);
    }

    /** @param  list<mixed>  $values */
    public function in(array $values): When
    {
        return When::compare('in', $this->name, $values);
    }

    /** @param  list<mixed>  $values */
    public function notIn(array $values): When
    {
        return When::compare('not_in', $this->name, $values);
    }

    /** `true`: the field holds nothing; `false`: it holds something. */
    public function empty(bool $empty = true): When
    {
        return When::compare('empty', $this->name, $empty);
    }
}
