<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

/** A service of somebody else did not answer, or answered what we do not read. */
final class ServiceUnavailable extends RuntimeException
{
    public function __construct(string $service, ?Throwable $previous = null)
    {
        parent::__construct("{$service} is unavailable.", 0, $previous);
    }
}
