<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

/**
 * Filtr tak, jak se ho podařilo přečíst — i s tím, co z něj vypadlo.
 *
 * Uložený pohled se neodmítne celý a ani se tiše neořízne: načte se jako
 * **neúplný** a uživatel vidí, co z něj vypadlo a proč (kapitola 5.2.4).
 */
final readonly class ParsedFilter
{
    /** @param list<array{condition: mixed, reason: string}> $rejected */
    public function __construct(
        public Filter $filter,
        public array $rejected = [],
    ) {}

    public function isComplete(): bool
    {
        return $this->rejected === [];
    }

    /** @return list<array{condition: mixed, reason: string}> */
    public function rejected(): array
    {
        return $this->rejected;
    }
}
