<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

/**
 * An address as a form sends it: the town and the street are ids of ours, or signed offers (`PlaceOffer`). The name is
 * null where the form did not ask for one, and empty where it was left so.
 */
final readonly class AddressInput
{
    public function __construct(
        public int $countryId,
        public int|string $town,
        public int|string|null $street,
        public ?string $streetNumber,
        public ?Coordinates $coordinates,
        public ?string $name = null,
    ) {}
}
