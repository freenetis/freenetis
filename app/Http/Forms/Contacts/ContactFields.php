<?php

declare(strict_types=1);

namespace App\Http\Forms\Contacts;

use App\Domain\Addresses\CountryName;
use App\Http\Forms\Schema\Field;
use App\Models\Country;
use App\Rules\PhoneOfCountry;
use App\Support\Settings\Settings;

/** A phone number as a form takes it: the country, chosen by its flag and prefix, and the national number. */
final class ContactFields
{
    /**
     * @param  list<mixed>  $rules  what else the number has to be
     * @param  int|null  $chosen  the country of the number stored, offered even where it is switched off
     * @return list<Field>
     */
    public static function phone(array $rules, ?int $chosen = null, ?string $stored = null): array
    {
        $default = (int) app(Settings::class)->string('default_country');
        $countries = CountryName::sort(Country::query()
            ->where(static fn ($offered) => $offered->where('enabled', true)->where('country_code', '<>', ''))
            ->orWhere('id', $chosen)
            ->get())
            ->sortByDesc(static fn (Country $country): bool => $country->id === $default)->values();
        $first = $chosen ?? $countries->firstWhere('id', $default)?->id;

        return [
            Field::select('phone_country_id')->texts('contacts.phone_country_id')->countries($countries, dialled: true)
                ->stored($first)->default($first)
                ->rules(['required', 'in:'.$countries->pluck('id')->implode(',')]),
            Field::phone('phone', 'phone_country_id')->texts('contacts.phone')->stored($stored)
                ->rules([...$rules, 'string', new PhoneOfCountry('phone_country_id')]),
        ];
    }
}
