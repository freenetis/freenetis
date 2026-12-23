<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Members;

use App\Domain\Members\VariableSymbols\SymbolGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The symbols the legacy generators give (`Variable_Key_Generator` and its drivers). */
class SymbolGeneratorTest extends TestCase
{
    #[DataProvider('members')]
    public function test_a_symbol_is_the_legacy_one(int $member, string $pvfree, string $checksum): void
    {
        $this->assertSame((string) $member, SymbolGenerator::MemberId->make($member, 0));
        $this->assertSame($pvfree, SymbolGenerator::Pvfree->make($member, 0));
        $this->assertSame($checksum, SymbolGenerator::Checksum->make($member, 4321));
    }

    /** @return iterable<string, array{int, string, string}> */
    public static function members(): iterable
    {
        yield '1' => [1, '155', '1043210211'];
        yield '7' => [7, '767', '7043210277'];
        yield '123' => [123, '12312', '3253210276'];
        yield '5014' => [5014, '501482', '4148210352'];
        yield '98765' => [98765, '9876581', '5722110270'];
    }
}
