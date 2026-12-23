<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

use App\Models\Country;
use Collator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Locale;

/** The name of a country in the language of the reader; the table holds the English ones. */
final class CountryName
{
    public static function of(Country $country): string
    {
        $region = '-'.trim($country->country_iso);
        $name = (string) Locale::getDisplayRegion($region, App::getLocale());

        // ICU answers a code it does not know with the code itself.
        return $name === '' || strcasecmp($name, ltrim($region, '-')) === 0 ? trim($country->country_name) : $name;
    }

    /**
     * @param  Collection<int, Country>  $countries
     * @return Collection<int, Country> ordered as the reader's language orders the names
     */
    public static function sort(Collection $countries): Collection
    {
        $collator = new Collator(App::getLocale());

        return $countries->sort(static fn (Country $one, Country $other): int => (int) $collator->compare(self::of($one), self::of($other)))->values();
    }
}
