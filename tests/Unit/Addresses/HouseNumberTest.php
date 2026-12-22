<?php

declare(strict_types=1);

namespace Tests\Unit\Addresses;

use App\Domain\Addresses\HouseNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HouseNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_it_tells_a_complete_number(?string $number, bool $complete): void
    {
        $this->assertSame($complete, HouseNumber::isComplete($number));
    }

    /** @return array<string, array{string|null, bool}> */
    public static function numbers(): array
    {
        return [
            'a number' => ['367', true],
            'with an orientation number' => ['367/5', true],
            'with a letter' => ['1409/12a', true],
            'a registration number' => ['ev.č.12', true],
            'a letter after a bare number, refused by the old version too' => ['12a', false],
            'zero' => ['0', false],
            'a word' => ['bez čísla', false],
            'nothing' => ['', false],
            'none' => [null, false],
        ];
    }

    #[DataProvider('spellings')]
    public function test_it_is_written_one_way(string $number, string $tidy): void
    {
        $this->assertSame($tidy, HouseNumber::tidy($number));
    }

    /** @return array<string, array{string, string}> */
    public static function spellings(): array
    {
        return [
            'of the register' => ['č.p. 12', '12'],
            'a registration number of the register' => ['č.ev. 1', 'ev.č.1'],
            'the other way round' => ['ev. č. 12', 'ev.č.12'],
            'as it should be' => ['ev.č.12', 'ev.č.12'],
            'a plain one' => [' 367/5 ', '367/5'],
        ];
    }
}
