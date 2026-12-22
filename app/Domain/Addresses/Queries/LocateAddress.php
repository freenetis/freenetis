<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Queries;

use App\Domain\Addresses\AddressInput;
use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\HouseNumber;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;
use App\Services\Nominatim\NominatimClient;
use App\Services\ServiceUnavailable;

/** Where an address lies: as a point of ours says, else as OpenStreetMap does. */
final readonly class LocateAddress
{
    public function __construct(private AddressPoints $points, private Places $places, private NominatimClient $map) {}

    /** @throws ServiceUnavailable */
    public function find(AddressInput $address, bool $ours): ?Coordinates
    {
        $town = $this->places->chosenTown($address->town);
        $street = $this->places->chosenStreet($address->street, $town);
        $number = HouseNumber::tidy((string) $address->streetNumber);
        $country = Country::query()->find($address->countryId);

        if ($town === null || $street === null || $number === '' || ! $country instanceof Country) {
            return null;
        }

        if ($ours && $town instanceof Town && $street instanceof Street) {
            $place = $this->points->at($country->id, $town->id, $street->id, $number)
                ->map(static fn (AddressPoint $point): ?Coordinates => Coordinates::of($point))->first(static fn (?Coordinates $place): bool => $place instanceof Coordinates);

            if ($place instanceof Coordinates) {
                return $place;
            }
        }

        return $this->map->locate($this->line($town instanceof Town ? FoundTown::of($town) : $town, $street instanceof Street ? $street->street : $street, $number, $country));
    }

    /** A village without streets has its own name for one, and the map knows it by the post code. */
    private function line(FoundTown $town, string $street, string $number, Country $country): string
    {
        return implode(', ', ["{$street} {$number}", $street === $town->quarter ? $town->zipCode : $town->town, $country->country_name]);
    }
}
