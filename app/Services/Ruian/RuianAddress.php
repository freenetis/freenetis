<?php

declare(strict_types=1);

namespace App\Services\Ruian;

use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;

/** One address of the register, its line taken apart. */
final readonly class RuianAddress
{
    public function __construct(
        public string $street,
        public string $streetNumber,
        public FoundTown $town,
        public ?Coordinates $coordinates,
    ) {}
}
