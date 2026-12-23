<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Members\Events\MemberRestored;
use App\Models\Device;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** A member comes back with the users and devices archived at the same moment; what was archived on its own before stays. */
final class RestoreMember
{
    public function handle(Member $member): Member
    {
        return DB::transaction(static function () use ($member): Member {
            $archived = Member::onlyTrashed()->lockForUpdate()->findOrFail($member->id);
            $moment = $archived->getRawOriginal('deleted_at');
            $users = User::onlyTrashed()->where('member_id', $archived->id)->where('deleted_at', $moment)->get();
            $devices = Device::onlyTrashed()->whereIn('user_id', $users->modelKeys())->where('deleted_at', $moment)->get();

            $archived->restore();
            $users->each(static fn (User $user): bool => $user->restore());
            $devices->each(static fn (Device $device): bool => $device->restore());
            MemberRestored::dispatch($archived);

            return $archived;
        });
    }
}
