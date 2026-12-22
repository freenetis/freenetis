<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

/** An address as a form sends it: the town and the street are ids of ours, or signed offers (`PlaceOffer`). */
final readonly class AddressInput
{
    public function __construct(
        public int $countryId,
        public int|string $town,
        public int|string|null $street,
        public ?string $streetNumber,
        public ?Coordinates $coordinates,
    ) {}
}
