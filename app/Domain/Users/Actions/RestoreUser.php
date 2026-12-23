<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Users\Events\UserRestored;
use App\Exceptions\Conflict;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RestoreUser
{
    public function handle(User $user): User
    {
        return DB::transaction(static function () use ($user): User {
            $archived = User::onlyTrashed()->lockForUpdate()->findOrFail($user->id);

            if (Member::onlyTrashed()->whereKey($archived->member_id)->exists()) {
                throw new Conflict((string) __('users.messages.member_archived'));
            }

            $archived->restore();
            UserRestored::dispatch($archived);

            return $archived;
        });
    }
}
