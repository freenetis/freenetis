<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Contacts;

use App\Domain\Contacts\NationalNumbers;
use App\Models\Country;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NationalNumbersTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_a_number_fits_its_country(string $iso, string $code, string $number, bool $fits): void
    {
        $this->assertSame($fits, NationalNumbers::fits($number, $this->country($iso, $code)));
    }

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function numbers(): iterable
    {
        yield 'a Czech mobile' => ['CZE', '420', '777123456', true];
        yield 'a Czech landline' => ['CZE', '420', '577123456', true];
        yield 'no Czech number starts with one' => ['CZE', '420', '177123456', false];
        yield 'a Czech number is nine digits' => ['CZE', '420', '7771234567', false];
        yield 'a Slovak mobile' => ['SVK', '421', '905123456', true];
        yield 'a Slovak number has no leading zero' => ['SVK', '421', '0905123456', false];
        yield 'an American number' => ['USA', '1', '2125550123', true];
        yield 'a country the table does not have' => ['XXX', '999', '123456', true];
        yield 'at most fifteen digits together' => ['XXX', '999', '1234567890123', false];
        yield 'the prefix holds the area code already' => ['ASM', '1684', '7331234', true];
        yield 'the area code is not written twice' => ['ASM', '1684', '6847331234', false];
        yield 'a country the old table misnames' => ['CRC', '506', '22123456', true];
        yield 'only digits' => ['XXX', '999', '12345a', false];
        yield 'nothing after the number' => ['CZE', '420', "777123456\n", false];
    }

    public function test_every_pattern_of_the_table_is_one_the_frontend_reads_too(): void
    {
        /** @var array<string, array{iso: string, trunk: string|null, pattern: string}> $table */
        $table = require __DIR__.'/../../../../app/Domain/Contacts/data/national-numbers.php';

        foreach ($table as $iso => $country) {
            $this->assertNotFalse(@preg_match("/^(?:{$country['pattern']})$/", ''), $iso);
            $this->assertDoesNotMatchRegularExpression('/\(\?(?!:)|[+*?}]\+|\\\\[AzZ]/', $country['pattern'], $iso);
            $this->assertMatchesRegularExpression('/^[A-Z]{2}$/', $country['iso'], $iso);
        }
    }

    private function country(string $iso, string $code): Country
    {
        return new Country(['country_iso' => $iso, 'country_code' => $code]);
    }
}
