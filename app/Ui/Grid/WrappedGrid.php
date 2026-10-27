<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;

/**
 * Grid v obálce `_instance` — takhle ho stránka nese v `table` a podle toho
 * ho generický router frontendu najde (kontrakt `wrappedGrid`).
 */
final readonly class WrappedGrid implements UiPayload
{
    public function __construct(private GridDefinition $grid) {}

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return ['_instance' => 'Grid', 'data' => $this->grid->toUiArray()];
    }
}
