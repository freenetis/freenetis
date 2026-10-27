<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

/** Widget na místě, kam ho uživatel dal, a jestli ho skryl. */
final readonly class Placement
{
    public function __construct(
        public WidgetDefinition $widget,
        public bool $hidden,
    ) {}
}
