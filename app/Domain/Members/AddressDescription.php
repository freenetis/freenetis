<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;
use Illuminate\Support\Facades\DB;

/**
 * Přípojné místo tak, jak ho čte detail —
 * `Address_points_Controller::get_address_point_data`.
 *
 * Ulice, město a stát se dohledávají podle klíče, ne přes vazbu: klíč
 * ulice smí chybět a `whereKey(…)->first()` to řekne typem, zatímco vazba
 * tvrdí, že záznam je vždycky — přetypování na `integer` v modelu o tom,
 * že klíč smí být prázdný, nic neříká.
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

        $gps = $this->coordinates($point);

        return [
            'name' => $point->name,
            'address' => $address,
            'town' => $where,
            'town_name' => $town?->town,
            'zip_code' => $town?->zip_code,
            'country' => $country?->country_name,
            'gps' => '',
            'gpsx' => $gps['gpsx'],
            'gpsy' => $gps['gpsy'],
            'map_query' => $gps['gpsx'] === null
                ? trim($address.', '.$where, ', ')
                : $gps['gpsx'].', '.$gps['gpsy'],
        ];
    }

    /**
     * Souřadnice bodu, na který se dá ukázat na mapě.
     *
     * Karta adresy je čte jako `gpsx`/`gpsy`
     * (`shared/content/detail/memberAddressCard.tsx`) a bez nich mapu
     * nevystředí — v kopii produkce má souřadnice 4135 ze 4554
     * přípojných míst. Na stupně a minuty se nepřevádějí jako ve staré
     * verzi: `gps` je v Postgresu `geometry(Point, 4326)` a tvar pro
     * člověka je věc frontendu.
     *
     * **Osy jsou prohozené, a to je ta správná strana.** Stará verze má
     * v MySQL `POINT(gpsx, gpsy)`, kde `gpsx` je **zeměpisná šířka** —
     * `gps::degrees($x, $y)` vykresluje `$x` jako „N" a `$y` jako „E"
     * (`helpers/gps.php:43-47`) a frontend to čte stejně, `new Gps(lat,
     * lon)` a `getMapCoordinates()` vrací `[gpsx, gpsy]` v leafletovém
     * pořadí (`helpers/gps.ts:6-14, 33`). PostGIS v SRID 4326 ale čeká
     * X = délka, a import proto souřadnice při převodu prohazuje
     * (`Legacy\Import\ValueConverter::swapped()`). Uloženo je tedy
     * X = délka, Y = šířka, a stránka chce `gpsx = ST_Y`. Kdo ten import
     * změní, mění i tohle.
     *
     * @return array{gpsx: float|null, gpsy: float|null}
     */
    private function coordinates(AddressPoint $point): array
    {
        $row = DB::table('address_points')
            ->where('id', $point->id)
            ->whereNotNull('gps')
            ->selectRaw('ST_Y(gps::geometry) AS gpsx, ST_X(gps::geometry) AS gpsy')
            ->first();

        $x = $row->gpsx ?? null;
        $y = $row->gpsy ?? null;

        return [
            'gpsx' => is_numeric($x) ? (float) $x : null,
            'gpsy' => is_numeric($y) ? (float) $y : null,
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
