<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Support\Modules\Module;

/**
 * Jeden widget úvodní stránky a kdo ho smí vidět (5.17).
 *
 * Vypnutý modul nebo chybějící oprávnění znamená, že widget **neexistuje**
 * — ne že je prázdný. `kind` říká, jaký tvar mají jeho data (kontrakt).
 */
final readonly class WidgetDefinition
{
    public function __construct(
        public string $id,
        public string $kind,
        public ?Module $module = null,
        public ?string $permission = null,
    ) {}
}
