<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

/**
 * Widgety, které úvodní stránka zná, ve výchozím pořadí.
 *
 * Další přibývají s portem své domény (9.1): monitoring s fází 5.3, práce
 * a tikety s fází 5.4. Kostra (F2.8) má jen Oblíbené stránky, které ověří,
 * že katalog, rozložení i data widgetu projdou kontraktem.
 */
final readonly class WidgetRegistry
{
    public const string FAVOURITE_PAGES = 'favourite_pages';

    /** @param  list<WidgetDefinition>  $widgets */
    public function __construct(private array $widgets) {}

    public static function standard(): self
    {
        return new self([
            new WidgetDefinition(self::FAVOURITE_PAGES, 'list'),
        ]);
    }

    /** @return list<WidgetDefinition> */
    public function all(): array
    {
        return $this->widgets;
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_map(static fn (WidgetDefinition $widget): string => $widget->id, $this->widgets);
    }
}
