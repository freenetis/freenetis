<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Support\Modules\Module;

/** A disabled module or a missing permission means the widget does not exist, not that it is empty; `kind` names the shape of its data. */
final readonly class WidgetDefinition
{
    public function __construct(
        public string $id,
        public string $kind,
        public ?Module $module = null,
        public ?string $permission = null,
    ) {}
}
