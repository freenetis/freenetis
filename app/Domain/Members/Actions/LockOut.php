<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Users\Queries\RolesElsewhere;
use App\Models\Member;
use App\Models\User;

/** Who is nobody's member any more does not log in, unless one of their users works in another tenant: a lock holds in all. */
final readonly class LockOut
{
    public function __construct(private RolesElsewhere $roles) {}

    public function handle(Member $member): void
    {
        if (! $this->roles->has(array_values(array_filter(User::query()->where('member_id', $member->id)->pluck('id')->all(), is_int(...))), $member->tenant_id)) {
            $member->update(['locked' => true]);
        }
    }
}
