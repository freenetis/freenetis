<?php

declare(strict_types=1);

namespace App\Domain\Navigation;

/** A number beside a menu item; `tone` says whether it asks for attention. */
final readonly class NavigationCount
{
    public function __construct(
        public string $name,
        public int $count,
        public ?string $tone = null,
    ) {}
}
