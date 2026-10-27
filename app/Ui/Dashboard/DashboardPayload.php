<?php

declare(strict_types=1);

namespace App\Ui\Dashboard;

use App\Ui\Envelope\UiPayload;

/**
 * Katalog úvodní stránky, jak ho frontend dostane (kontrakt `dashboard`).
 *
 * Úvodní stránka je ručně psaná frontendová stránka, ne server-driven UI
 * (5.17): backend neposílá, jak widget vypadá, jen které widgety uživatel
 * má, v jakém pořadí a kde jsou jejich data.
 */
final readonly class DashboardPayload implements UiPayload
{
    /** Kde leží data widgetu — relativně a bez jazyka, jako všechny cíle. */
    public const string SOURCE = 'dashboard/widgets/';

    /** @param  list<array{id: string, kind: string, hidden: bool}>  $widgets */
    public function __construct(private array $widgets) {}

    /** @return array{widgets: list<array{id: string, kind: string, source: string, hidden: bool}>} */
    public function toUiArray(): array
    {
        return ['widgets' => array_map(
            static fn (array $widget): array => [
                'id' => $widget['id'],
                'kind' => $widget['kind'],
                'source' => self::SOURCE.$widget['id'],
                'hidden' => $widget['hidden'],
            ],
            $this->widgets,
        )];
    }
}
