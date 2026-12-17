<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Schema\SchemaMap;

/** A preflight check only reads. */
interface Check
{
    /** @return iterable<Finding> */
    public function findings(SchemaMap $map): iterable;
}
