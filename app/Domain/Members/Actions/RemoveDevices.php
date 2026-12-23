<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Members\Queries\MembersDevices;
use App\Models\Device;
use App\Models\Member;

/**
 * Archives the devices of a member's users and sets their addresses and owned subnets free, which legacy deleted with
 * them; restoring the member or a device does not bring the addresses back. Runs in the transaction of its caller.
 */
final readonly class RemoveDevices
{
    public function __construct(private MembersDevices $devices) {}

    /** @return list<int> the devices archived */
    public function handle(Member $member, ?string $note): array
    {
        $this->devices->addresses($member)->delete();
        $this->devices->subnets($member)->delete();
        $devices = $this->devices->devices($member)->get();
        $devices->each(static fn (Device $device): bool => $device->archive($note));

        return array_values($devices->map(static fn (Device $device): int => $device->id)->all());
    }
}
