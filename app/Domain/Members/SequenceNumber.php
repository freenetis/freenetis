<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\Sequence;

/** A number of a sequence as it is written: the prefix, then so many digits as the sequence has. */
final class SequenceNumber
{
    public static function write(Sequence $sequence, int $value): string
    {
        return $sequence->prefix.str_pad((string) $value, $sequence->num_length, '0', STR_PAD_LEFT);
    }

    public static function fits(string $number, Sequence $sequence): bool
    {
        $digits = str_starts_with($number, $sequence->prefix) ? substr($number, strlen($sequence->prefix)) : '';

        return strlen($digits) === $sequence->num_length && ctype_digit($digits) && (int) $digits >= $sequence->starting_value;
    }
}
