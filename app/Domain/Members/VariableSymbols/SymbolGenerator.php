<?php

declare(strict_types=1);

namespace App\Domain\Members\VariableSymbols;

/** How variable symbols are made of the id of a member; the values are the legacy names of the generators. */
enum SymbolGenerator: string
{
    case MemberId = 'member_id';
    case Pvfree = 'pvfree';
    case Checksum = 'checksum';

    /** @var list<int> */
    private const array WEIGHTS = [11, 13, 17, 19, 23, 29];

    /** @param  int  $seed  what the checksum generator shifts the ids by */
    public function make(int $member, int $seed): string
    {
        return match ($this) {
            self::MemberId => (string) $member,
            self::Pvfree => $member.str_pad(substr((string) hexdec(substr(md5((string) $member), -2)), -2), 2, '0', STR_PAD_LEFT),
            self::Checksum => self::withChecksum($member, $seed),
        };
    }

    private static function withChecksum(int $member, int $seed): string
    {
        $key = sprintf('%06d', ((int) strrev(sprintf('%06d', $member)) + $seed) % 999_999);
        $sum = 0;

        foreach (self::WEIGHTS as $position => $weight) {
            $sum += (int) $key[$position] * $weight;
        }

        return $key.sprintf('%04d', $sum % 9999);
    }
}
