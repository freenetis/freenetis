<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

/**
 * Cokoliv, co umí popsat samo sebe v tvaru, který frontend vykreslí.
 *
 * Implementují to `GridDefinition`, `FormDefinition` i `UiView` — díky
 * tomu se smí vnořovat do sebe, aniž by o sobě musely vědět.
 */
interface UiPayload
{
    /** @return array<string, mixed> */
    public function toUiArray(): array;
}
