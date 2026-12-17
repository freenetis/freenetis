<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * An enum whose cases a listing can offer as options.
 */
interface Labelled
{
    /** The translated name of the case. */
    public function label(): string;

    /** How the case is tinted as a badge: `success`, `warning`, `danger` or null. */
    public function tone(): ?string;
}
