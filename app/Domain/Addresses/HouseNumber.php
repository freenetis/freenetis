<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

/** The number of a house as the register of addresses and the readers write it. */
final class HouseNumber
{
    /** Legacy `Address_points_Controller::STREET_NUMBER_MATCH_REGEX`: only its end is anchored, and the data hold such numbers. */
    private const string COMPLETE = '/((ev\.č\.)?[1-9][0-9]*(\/[1-9][0-9]*[a-zA-Z]*)*)$/mu';

    public static function isComplete(?string $number): bool
    {
        return preg_match(self::COMPLETE, trim((string) $number)) === 1;
    }

    /** `č.p. 12` is `12`; `ev. č. 12` and `č.ev. 12` are `ev.č.12`. */
    public static function tidy(string $number): string
    {
        $number = trim($number);
        $number = (string) preg_replace('/^č\.\s*p\.\s*/iu', '', $number);

        return (string) preg_replace('/^(?:č\.\s*ev\.|ev\.\s*č\.)\s*/iu', 'ev.č.', $number);
    }
}
