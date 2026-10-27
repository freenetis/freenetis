<?php

declare(strict_types=1);

namespace App\Ui\Dashboard;

use App\Ui\Envelope\UiPayload;

/**
 * Data widgetu druhu `list`: řádky, z nichž každý někam vede (kontrakt
 * `dashboardListWidget`). `target` je relativní cesta bez jazyka — stejná,
 * jakou frontend používá ve svých adresách za `/{lang}/`.
 */
final readonly class ListWidgetPayload implements UiPayload
{
    public const string KIND = 'list';

    /** @param  list<array{label: string, target: string}>  $items */
    public function __construct(private array $items) {}

    /** @return array{kind: string, items: list<array{label: string, target: string}>} */
    public function toUiArray(): array
    {
        return ['kind' => self::KIND, 'items' => $this->items];
    }
}
