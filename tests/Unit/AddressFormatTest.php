<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Preflight\Checks\AddressFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AddressFormatTest extends TestCase
{
    #[DataProvider('macAddresses')]
    public function test_it_accepts_the_mac_notations_postgres_accepts(string $mac): void
    {
        $this->assertTrue(AddressFormat::isMac($mac));
    }

    /** @return array<string, array{string}> */
    public static function macAddresses(): array
    {
        return [
            'colons' => ['08:00:2b:01:02:03'],
            'hyphens' => ['08-00-2B-01-02-03'],
            'two halves' => ['08002b:010203'],
            'dotted' => ['0800.2b01.0203'],
            'bare' => ['08002b010203'],
        ];
    }

    #[DataProvider('notMacAddresses')]
    public function test_it_refuses_what_is_not_a_mac_address(string $mac): void
    {
        $this->assertFalse(AddressFormat::isMac($mac));
    }

    /** @return array<string, array{string}> */
    public static function notMacAddresses(): array
    {
        return [
            'words' => ['win 98 neviim'],
            'five groups' => ['08:00:2b:01:02'],
            'mixed separators' => ['08:00-2b:01:02:03'],
            'empty' => [''],
        ];
    }

    public function test_it_takes_a_network_whose_host_bits_are_clear(): void
    {
        $this->assertTrue(AddressFormat::isNetwork('10.143.48.224', '255.255.255.224'));
    }

    public function test_it_refuses_a_network_with_host_bits_set_as_cidr_does(): void
    {
        $this->assertFalse(AddressFormat::isNetwork('10.143.48.225', '255.255.255.224'));
    }

    public function test_it_refuses_a_mask_that_is_not_one_run_of_ones(): void
    {
        $this->assertFalse(AddressFormat::isNetwork('91.202.4.0', '255.255.253.0'));
    }
}
