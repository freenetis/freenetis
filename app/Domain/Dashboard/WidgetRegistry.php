<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

/** The order here is the default order on the dashboard; a widget is added when its domain is ported. */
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
