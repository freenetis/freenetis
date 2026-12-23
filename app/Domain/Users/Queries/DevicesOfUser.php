<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** The devices somebody administers or services, each with whose it is. */
final class DevicesOfUser
{
    /** @return Builder<Device> */
    public function administered(User $user): Builder
    {
        return $this->devices()->whereHas('deviceAdmins', static fn (Builder $admins): Builder => $admins->where('user_id', $user->id));
    }

    /** @return Builder<Device> */
    public function serviced(User $user): Builder
    {
        return $this->devices()->whereHas('deviceEngineers', static fn (Builder $engineers): Builder => $engineers->where('user_id', $user->id));
    }

    /** @return Builder<Device> */
    private function devices(): Builder
    {
        $owned = Device::query()
            ->leftJoin('users as owners', 'owners.id', '=', 'devices.user_id')
            ->select(['devices.id', 'devices.name', 'devices.user_id', 'devices.tenant_id', 'devices.deleted_at'])
            ->selectRaw("concat_ws(' ', nullif(owners.surname, ''), nullif(owners.name, '')) AS owner_name");

        return Device::query()->fromSub($owned, 'devices');
    }
}
