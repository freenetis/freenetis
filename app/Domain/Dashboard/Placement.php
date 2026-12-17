<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

final readonly class Placement
{
    public function __construct(
        public WidgetDefinition $widget,
        public bool $hidden,
    ) {}
}
