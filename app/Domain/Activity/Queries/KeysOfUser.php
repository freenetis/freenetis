<?php

declare(strict_types=1);

namespace App\Domain\Activity\Queries;

use App\Models\Activity;
use App\Models\User;
use App\Models\UsersKey;

/** The SSH keys of a user by their ids, those deleted since too: whose they were only the log still says. */
final class KeysOfUser
{
    /** @return list<int> */
    public function ids(User $user): array
    {
        $deleted = Activity::withoutGlobalScope(Activity::TENANT_SCOPE)
            ->where('subject_type', (new UsersKey)->getMorphClass())
            ->whereRaw("COALESCE(attribute_changes->'old'->>'user_id', attribute_changes->'attributes'->>'user_id') = ?", [(string) $user->id])
            ->distinct()->pluck('subject_id');

        return array_values(array_unique(array_filter([...$user->usersKeys()->pluck('id'), ...$deleted], is_int(...))));
    }
}
