<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Fees\Deduction;
use App\Domain\Fees\DeductionDays;
use App\Domain\Fees\DeductionSchedule;
use App\Domain\Fees\FeePeriod;
use App\Domain\Fees\RegularFees;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The expected deductions are what `Accounts_Controller::recalculate_*` of the legacy version came to for the same input. */
class DeductionScheduleTest extends TestCase
{
    /** @param  list<string>  $days */
    #[DataProvider('days')]
    public function test_the_days_fees_are_deducted_on(int $day, string $entered, array $days): void
    {
        $deductions = new DeductionDays($day);
        $date = $deductions->firstFor(CarbonImmutable::parse($entered));

        foreach ($days as $expected) {
            $this->assertSame($expected, $date->toDateString());
            $date = $deductions->after($date);
        }
    }

    /** @return array<string, array{int, string, list<string>}> */
    public static function days(): array
    {
        return [
            'the day before' => [15, '2020-03-14', ['2020-03-15', '2020-04-15']],
            'on the day it waits for the next month' => [15, '2020-03-15', ['2020-04-15']],
            'over the end of a year' => [15, '2020-12-20', ['2021-01-15', '2021-02-15']],
            'a month that is shorter' => [31, '2020-01-31', ['2020-02-29', '2020-03-31', '2020-04-30']],
            'the last day of a shorter month' => [31, '2021-02-28', ['2021-03-31']],
            'no sensible day is the first one' => [0, '2020-01-01', ['2020-02-01']],
        ];
    }

    /**
     * @param  numeric-string  $fee
     * @param  numeric-string  $instalment
     * @param  list<array{string, string}>  $expected
     */
    #[DataProvider('entrances')]
    public function test_the_entrance_fee(string $fee, string $instalment, ?string $last, array $expected): void
    {
        $deductions = $this->schedule()->entrance(
            CarbonImmutable::parse('2026-01-20'),
            $fee,
            $instalment,
            $last === null ? null : CarbonImmutable::parse($last),
        );

        $this->assertSame($expected, $this->told($deductions));
    }

    /** @return array<string, array{string, string, string|null, list<array{string, string}>}> */
    public static function entrances(): array
    {
        return [
            'at once' => ['1000', '0', '2026-07-15', [['2026-02-15', '1000.00']]],
            'the last instalment is the rest' => ['1000', '400', '2026-07-15', [['2026-02-15', '400.00'], ['2026-03-15', '400.00'], ['2026-04-15', '200.00']]],
            'an instalment over the fee' => ['300', '400', '2026-07-15', [['2026-02-15', '300.00']]],
            'only up to the last day deducted' => ['1000', '400', '2026-03-15', [['2026-02-15', '400.00'], ['2026-03-15', '400.00']]],
            'without rounding away a part' => ['1.00', '0.33', '2026-07-15', [['2026-02-15', '0.33'], ['2026-03-15', '0.33'], ['2026-04-15', '0.33'], ['2026-05-15', '0.01']]],
            'no fee' => ['0', '100', '2026-07-15', []],
            'nothing deducted from anyone yet' => ['1000', '0', null, []],
        ];
    }

    public function test_the_regular_fee_is_ones_own_or_the_operators_and_a_free_month_is_left_out(): void
    {
        $fees = new RegularFees(
            [new FeePeriod('0', 'Přerušení', '2026-04-01', '2026-04-30'), new FeePeriod('175', 'Poloviční', '2026-03-01', '2026-05-15')],
            [new FeePeriod('350', 'Základní', '2005-01-01', null)],
        );

        $deductions = $this->schedule()->regular(CarbonImmutable::parse('2026-01-20'), null, $fees, CarbonImmutable::parse('2026-06-15'));

        $this->assertSame([
            ['2026-02-15', '350.00'], ['2026-03-15', '175.00'], ['2026-05-15', '175.00'], ['2026-06-15', '350.00'],
        ], $this->told($deductions));
        $this->assertSame(['Členský příspěvek', 'Poloviční'], [$deductions[0]->text, $deductions[1]->text]);
    }

    public function test_who_left_is_not_deducted_after_leaving(): void
    {
        $fees = new RegularFees([], [new FeePeriod('350', 'Základní', '2005-01-01', null)]);
        $until = fn (string $leaving): array => array_column($this->told($this->schedule()->regular(
            CarbonImmutable::parse('2026-01-20'),
            CarbonImmutable::parse($leaving),
            $fees,
            CarbonImmutable::parse('2026-06-15'),
        )), 0);

        $this->assertSame(['2026-02-15', '2026-03-15'], $until('2026-03-20'));
        $this->assertSame(['2026-02-15', '2026-03-15'], $until('2026-03-15'));
        $this->assertSame([], $until('2025-06-01'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('cs');
    }

    private function schedule(): DeductionSchedule
    {
        return new DeductionSchedule(new DeductionDays(15));
    }

    /**
     * @param  list<Deduction>  $deductions
     * @return list<array{string, string}>
     */
    private function told(array $deductions): array
    {
        return array_map(static fn (Deduction $deduction): array => [$deduction->day, $deduction->amount], $deductions);
    }
}
