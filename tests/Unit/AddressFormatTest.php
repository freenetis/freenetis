<?php

declare(strict_types=1);

use App\Legacy\Preflight\Checks\AddressFormat;

it('accepts the MAC notations Postgres accepts', function (string $mac): void {
    expect(AddressFormat::isMac($mac))->toBeTrue();
})->with(['08:00:2b:01:02:03', '08-00-2B-01-02-03', '08002b:010203', '0800.2b01.0203', '08002b010203']);

it('refuses what is not a MAC address', function (string $mac): void {
    expect(AddressFormat::isMac($mac))->toBeFalse();
})->with(['win 98 neviim', '08:00:2b:01:02', '08:00-2b:01:02:03', '']);

it('takes a network whose host bits are clear', function (): void {
    expect(AddressFormat::isNetwork('10.143.48.224', '255.255.255.224'))->toBeTrue();
});

it('refuses a network with host bits set, as cidr does', function (): void {
    expect(AddressFormat::isNetwork('10.143.48.225', '255.255.255.224'))->toBeFalse();
});

it('refuses a mask that is not one run of ones', function (): void {
    expect(AddressFormat::isNetwork('91.202.4.0', '255.255.253.0'))->toBeFalse();
});
