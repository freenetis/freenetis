<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

use App\Ui\Envelope\UiPayload;

/**
 * Jedna podmínka filtru: `{field, op, value}`.
 *
 * Stará verze držela čtyři souběžná pole (`on`, `types`, `opers`,
 * `values`), která spolu souvisela jen pořadím indexu — rozejít se mohla
 * a filtr pak tiše znamenal něco jiného (kapitola 5.2.4).
 */
final readonly class Condition implements UiPayload
{
    public function __construct(
        public string $field,
        public FilterOperator $operator,
        public mixed $value = null,
    ) {}

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return ['field' => $this->field, 'op' => $this->operator->value, 'value' => $this->value];
    }
}
