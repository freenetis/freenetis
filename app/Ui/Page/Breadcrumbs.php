<?php

declare(strict_types=1);

namespace App\Ui\Page;

use App\Ui\Envelope\UiPayload;

/**
 * Drobečková navigace stránky (kontrakt `breadcrumbs`).
 *
 * Odkaz je relativní cesta bez jazyka jako všechny cíle; položka bez
 * odkazu je místo, kde čtenář stojí, nebo stránka, na kterou nesmí.
 */
final class Breadcrumbs implements UiPayload
{
    /** @var list<array{label: string, url: string|null}> */
    private array $items = [];

    public static function start(): self
    {
        return new self;
    }

    public function link(string $label, string $url, bool $allowed = true): self
    {
        $this->items[] = ['label' => $label, 'url' => $allowed ? $url : null];

        return $this;
    }

    public function text(string $label): self
    {
        $this->items[] = ['label' => $label, 'url' => null];

        return $this;
    }

    /** @return array{_instance: string, data: list<array{label: string, url: string|null}>} */
    public function toUiArray(): array
    {
        return ['_instance' => 'breadcrumbs', 'data' => $this->items];
    }
}
