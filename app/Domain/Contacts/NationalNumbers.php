<?php

declare(strict_types=1);

namespace App\Domain\Contacts;

use App\Models\Country;

/**
 * The phone numbers of a country as they are written after its prefix. A country the table does not know, or with a
 * prefix of its own, takes any number E.164 allows.
 */
final class NationalNumbers
{
    /** An E.164 number has at most fifteen digits, the prefix included. */
    private const int LONGEST = 15;

    private const int SHORTEST = 4;

    /** The prefix of a country of the North American plan written with its area code. */
    private const string AREA_CODE = '/^1\d{3}$/';

    /** @var array<string, string> a code of the legacy table => the one of ISO 3166 */
    private const array MISNAMED = ['CRC' => 'CRI'];

    /** @var array<string, array{iso: string, trunk: string|null, pattern: string}>|null */
    private static ?array $table = null;

    /** The two letters of ISO 3166 the flag of the country goes by, in lower case. */
    public static function flagOf(Country $country): ?string
    {
        $known = self::known($country);

        return $known === null ? null : strtolower($known['iso']);
    }

    /** @return array{code: string, trunk: string|null, pattern: string} what the frontend checks a number by */
    public static function describe(Country $country): array
    {
        $known = self::known($country);
        $code = trim($country->country_code);

        // The prefix holds the area code already: `1684` of American Samoa is `1` and `684`.
        if (preg_match(self::AREA_CODE, $code) === 1) {
            return ['code' => $code, 'trunk' => null, 'pattern' => '^(?:\d{7})$'];
        }

        return [
            'code' => $code,
            'trunk' => $known['trunk'] ?? null,
            'pattern' => '^(?:'.($known['pattern'] ?? '\d{'.self::SHORTEST.','.(self::LONGEST - strlen($code)).'}').')$',
        ];
    }

    public static function fits(string $number, Country $country): bool
    {
        return preg_match('/'.self::describe($country)['pattern'].'/D', $number) === 1;
    }

    /**
     * The digits of a number people write in groups, without the prefix of the country chosen and without the zero it
     * is dialled with at home. What does not fit the country is left for the rule to refuse.
     */
    public static function tidy(string $number, mixed $country): string
    {
        $digits = (string) preg_replace('/[\s().\/\x{00A0}\x{2010}-\x{2015}-]+/u', '', $number);
        $chosen = is_numeric($country) ? Country::query()->find((int) $country) : null;

        if (! $chosen instanceof Country) {
            return $digits;
        }

        ['code' => $code, 'trunk' => $trunk] = self::describe($chosen);
        $digits = (string) preg_replace('/^(?:\+|00)'.preg_quote($code, '/').'/', '', $digits);

        return ! self::fits($digits, $chosen) && $trunk !== null && str_starts_with($digits, $trunk)
            && self::fits(substr($digits, strlen($trunk)), $chosen)
                ? substr($digits, strlen($trunk))
                : $digits;
    }

    /** @return array{iso: string, trunk: string|null, pattern: string}|null */
    private static function known(Country $country): ?array
    {
        $iso = trim($country->country_iso);

        return self::table()[self::MISNAMED[$iso] ?? $iso] ?? null;
    }

    /** @return array<string, array{iso: string, trunk: string|null, pattern: string}> */
    private static function table(): array
    {
        if (self::$table === null) {
            /** @var array<string, array{iso: string, trunk: string|null, pattern: string}> $table */
            $table = require __DIR__.'/data/national-numbers.php';
            self::$table = $table;
        }

        return self::$table;
    }
}
