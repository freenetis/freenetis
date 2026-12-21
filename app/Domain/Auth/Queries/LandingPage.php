<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\Enums\UserKind;
use App\Models\User;
use App\Models\UserFavouritePage;

/** The order of the legacy login: the default favourite page, else the member's detail, and for a non-main user or one of no member their own detail. */
final class LandingPage
{
    public function for(User $user): string
    {
        $favourite = UserFavouritePage::query()
            ->where('user_id', $user->id)
            ->where('default_page', true)
            ->value('page');

        if (is_string($favourite) && $favourite !== '') {
            return $favourite;
        }

        return $user->type === UserKind::Other || $user->member_id === null
            ? 'users/show/'.$user->id
            : 'members/show/'.$user->member_id;
    }
}
