<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Queries;

use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\CountryName;
use App\Domain\Addresses\FoundAddress;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\HouseNumber;
use App\Domain\Addresses\PlaceOffer;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;
use App\Services\Ruian\RuianAddress;
use App\Services\Ruian\RuianClient;
use App\Services\ServiceUnavailable;

/** Addresses for one line of text: the points we have and the Czech register. */
final readonly class AddressLookup
{
    private const string CZECH = 'CZE';

    private const int OFFERED = 10;

    public function __construct(
        private AddressPoints $points,
        private Places $places,
        private PlaceOffer $offers,
        private RuianClient $register,
    ) {}

    /** @return list<FoundAddress> */
    public function ours(string $search): array
    {
        return array_values($this->points->search($search)->map(static function (AddressPoint $point): FoundAddress {
            $town = $point->town instanceof Town ? FoundTown::of($point->town)->label() : '';
            $line = trim($point->street?->street.' '.$point->street_number);
            $address = implode(', ', array_filter([$line, $town]));

            return new FoundAddress((string) $point->name === '' ? $address : "{$point->name} ({$address})", FoundAddress::OURS, [
                'point_name' => ['value' => $point->name],
                'town_id' => ['value' => $point->town_id, 'label' => $town],
                'street_id' => $point->street instanceof Street ? ['value' => $point->street->id, 'label' => $point->street->street] : ['value' => null],
                'street_number' => ['value' => $point->street_number],
                'country_id' => ['value' => $point->country_id, 'label' => $point->country instanceof Country ? CountryName::of($point->country) : ''],
                'gps' => ['value' => Coordinates::of($point)?->toText()],
                'allow_invalid' => ['value' => $point->street_id === null || ! HouseNumber::isComplete($point->street_number)],
            ]);
        })->all());
    }

    /**
     * @return list<FoundAddress>
     *
     * @throws ServiceUnavailable
     */
    public function register(string $search): array
    {
        $country = Country::query()->where('country_iso', self::CZECH)->first();

        return $country instanceof Country
            ? array_map(fn (RuianAddress $address): FoundAddress => $this->offered($address, $country), array_slice($this->register->addresses($search), 0, self::OFFERED))
            : [];
    }

    private function offered(RuianAddress $address, Country $country): FoundAddress
    {
        $town = $this->places->townLike($address->town, $address->street);
        $street = $town instanceof Town ? $this->places->streetLike($town, $address->street) : null;
        $named = $town instanceof Town ? FoundTown::of($town) : $address->town;

        return new FoundAddress("{$address->street} {$address->streetNumber}, {$named->label()}", FoundAddress::REGISTER, [
            'point_name' => ['value' => null],
            'town_id' => ['value' => $town instanceof Town ? $town->id : $this->offers->town($address->town), 'label' => $named->label()],
            'street_id' => ['value' => $street instanceof Street ? $street->id : $this->offers->street($address->street, $named), 'label' => $address->street],
            'street_number' => ['value' => $address->streetNumber],
            'country_id' => ['value' => $country->id, 'label' => CountryName::of($country)],
            'gps' => ['value' => $address->coordinates?->toText()],
            'allow_invalid' => ['value' => false],
        ]);
    }
}
