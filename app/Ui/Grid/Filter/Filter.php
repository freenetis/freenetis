<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

use App\Ui\Envelope\UiPayload;

/**
 * Plochý seznam podmínek — tentýž objekt v URL (`g[<id>][filter]`),
 * v uloženém pohledu i v exportu (K7).
 */
final readonly class Filter implements UiPayload
{
    /** @param list<Condition> $conditions */
    public function __construct(
        public array $conditions = [],
        public FilterMatch $match = FilterMatch::All,
    ) {}

    public function isEmpty(): bool
    {
        return $this->conditions === [];
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            'match' => $this->match->value,
            'conditions' => array_map(
                static fn (Condition $condition): array => $condition->toUiArray(),
                $this->conditions,
            ),
        ];
    }
}
