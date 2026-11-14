<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\Member;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Bývalý člen, kterého už jde smazat —
 * `condition::is_former_for_more_than_limit_years`.
 *
 * Kolik let, rozhoduje `member_former_limit_years`; akce
 * `members/delete_former` si tutéž podmínku ověří ještě sama, takže
 * tohle rozhoduje jen o tom, jestli se ve řádku nabídne.
 */
final readonly class FormerMembers
{
    public function __construct(private Settings $settings) {}

    /**
     * Chybějící datum odchodu se počítá jako „dost dávno“.
     *
     * Není to opomenutí, ale tvar staré verze: ta porovnává
     * `$item->leaving_date <= '2021-11-14'`, a PHP u `null` porovnává
     * prázdný řetězec, který je menší než jakékoli datum. V kopii
     * produkce není bývalý člen bez data odchodu ani jeden, takže se tím
     * nic nemaže navíc — a rozcházet se se starou verzí u mazání je
     * horší než ten případ nést dál.
     *
     * @param  array<string, mixed>  $row
     */
    public function mayBeDeleted(array $row): bool
    {
        if (($row['type'] ?? null) !== Member::FORMER) {
            return false;
        }

        $leaving = $row['leaving_date'] ?? null;

        return $leaving === null || $this->leftBefore($leaving);
    }

    private function leftBefore(mixed $leaving): bool
    {
        if (! is_string($leaving) && ! is_int($leaving)) {
            return false;
        }

        try {
            $left = CarbonImmutable::parse($leaving);
        } catch (Throwable) {
            return false;
        }

        return $left->startOfDay()->lessThanOrEqualTo($this->limit());
    }

    private function limit(): CarbonImmutable
    {
        return CarbonImmutable::today()->subYears($this->settings->int('member_former_limit_years'));
    }
}
