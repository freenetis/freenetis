<?php

declare(strict_types=1);

namespace App\Ui\Page;

use App\Ui\Envelope\UiPayload;

/**
 * Záznam v obálce `_instance`, jak ho stará verze posílá u detailu
 * (`{_instance: "Vlan_Model", data: {…}}`) a jak ho čtou ručně psané stránky
 * frontendu. Nese jen vyjmenovaná pole — celý řádek ORM, jak to dělala stará
 * verze, ne.
 */
final readonly class ModelInstance implements UiPayload
{
    /** @param  array<string, mixed>  $fields */
    public function __construct(
        private string $instance,
        private array $fields,
    ) {}

    /** @return array{_instance: string, data: array<string, mixed>} */
    public function toUiArray(): array
    {
        return ['_instance' => $this->instance, 'data' => $this->fields];
    }
}
