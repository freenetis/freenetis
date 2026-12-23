<?php

declare(strict_types=1);

namespace App\Services\Ares;

use App\Domain\Addresses\FoundTown;

/** A subject of the Czech register of businesses. Where the seat is on no street, the part of the town stands for it. */
final readonly class AresSubject
{
    public function __construct(
        public string $organizationIdentifier,
        public string $name,
        public ?string $vatIdentifier,
        public ?string $firstName,
        public ?string $surname,
        public ?FoundTown $town,
        public ?string $street,
        public ?string $streetNumber,
    ) {}
}
