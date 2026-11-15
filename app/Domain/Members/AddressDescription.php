<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;

/**
 * Přípojné místo tak, jak ho čte detail —
 * `Address_points_Controller::get_address_point_data`.
 *
 * Ulice, město a stát se dohledávají podle klíče, ne přes vazbu: klíč
 * ulice smí chybět a `whereKey(…)->first()` to řekne typem, zatímco vazba
 * tvrdí, že záznam je vždycky — přetypování na `integer` v modelu o tom,
 * že klíč smí být prázdný, nic neříká.
 *
 * Souřadnice se tu nepřevádějí na stupně a minuty jako ve staré verzi:
 * `gps` je v Postgresu `geometry(Point, 4326)` a tvar pro člověka je věc
 * frontendu. `map_query` zůstává, protože je to jediné, co stránka pošle
 * do mapy.
 */
final readonly class AddressDescription
{
    /** @return array<string, mixed>|null */
    public function of(?AddressPoint $point): ?array
    {
        if (! $point instanceof AddressPoint) {
            return null;
        }

        $street = Street::query()->whereKey($point->street_id)->first();
        $town = Town::query()->whereKey($point->town_id)->first();
        $country = Country::query()->whereKey($point->country_id)->first();

        $address = trim(($street->street ?? '').' '.($point->street_number ?? ''));
        $where = $this->town($town);

        return [
            'name' => $point->name,
            'address' => $address,
            'town' => $where,
            'town_name' => $town?->town,
            'zip_code' => $town?->zip_code,
            'country' => $country?->country_name,
            'gps' => '',
            'map_query' => trim($address.', '.$where, ', '),
        ];
    }

    /** Město, městská část a PSČ v jednom řádku, jak to skládá stará verze. */
    private function town(?Town $town): string
    {
        if (! $town instanceof Town) {
            return '';
        }

        $name = (string) $town->town;

        if ($town->quarter !== null && $town->quarter !== '') {
            $name .= '-'.$town->quarter;
        }

        return $name.', '.$town->zip_code;
    }
}
