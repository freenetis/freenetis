<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Addresses\Coordinates;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;

trait MakesAddresses
{
    protected function country(): Country
    {
        return Country::query()->where('country_iso', 'CZE')->first()
            ?? Country::factory()->createOne(['country_name' => 'Czech Republic', 'country_iso' => 'CZE', 'country_code' => '420', 'enabled' => true]);
    }

    protected function town(string $town, string $zip, string $quarter = ''): Town
    {
        return Town::query()->where(['town' => $town, 'zip_code' => $zip, 'quarter' => $quarter ?: $town])->first()
            ?? Town::factory()->createOne(['town' => $town, 'zip_code' => $zip, 'quarter' => $quarter ?: $town]);
    }

    protected function street(Town $town, string $street): Street
    {
        return Street::query()->where(['town_id' => $town->id, 'street' => $street])->first()
            ?? Street::factory()->createOne(['town_id' => $town->id, 'street' => $street]);
    }

    /** A point in Horní náměstí of Slavičín. */
    protected function point(?string $number = '367/5', ?Coordinates $place = null, ?string $street = 'Horní náměstí', ?string $name = null): AddressPoint
    {
        $town = $this->town('Slavičín', '76321');

        return AddressPoint::factory()->createOne([
            'name' => $name,
            'country_id' => $this->country()->id,
            'town_id' => $town->id,
            'street_id' => $street === null ? null : $this->street($town, $street)->id,
            'street_number' => $number,
            'gps' => $place?->toEwkt(),
        ]);
    }

    protected function placeOf(AddressPoint $point): ?string
    {
        return Coordinates::of(AddressPoint::query()->withCoordinates()->findOrFail($point->id))?->toText();
    }
}
