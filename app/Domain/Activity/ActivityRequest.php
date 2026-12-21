<?php

declare(strict_types=1);

namespace App\Domain\Activity;

use Illuminate\Support\Str;

/** One request or job: the records it writes share `properties.request`, so a change of several records reads as one. */
final readonly class ActivityRequest
{
    public string $id;

    public function __construct()
    {
        $this->id = (string) Str::uuid7();
    }
}
