<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Schema\SchemaMap;

/** Jedna kontrola preflightu. Jen čte, nic nemění. */
interface Check
{
    /** @return iterable<Finding> */
    public function findings(SchemaMap $map): iterable;
}
