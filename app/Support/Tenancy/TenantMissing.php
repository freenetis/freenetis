<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use LogicException;

/** A record of a tenant written where no single tenant is entered, or moved to another one. */
final class TenantMissing extends LogicException
{
    public static function forWrite(string $model): self
    {
        return new self(sprintf('A %s is written only within one tenant.', $model));
    }

    public static function forMove(string $model): self
    {
        return new self(sprintf('A %s stays in the tenant it was written in.', $model));
    }
}
