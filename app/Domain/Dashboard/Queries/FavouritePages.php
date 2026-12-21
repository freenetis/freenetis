<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Queries;

use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sorted by title as in the legacy `User_favourite_pages_Model::get_users_favourites`; a user's own in every tenant. */
final class FavouritePages
{
    /** @return Collection<int, UserFavouritePage> */
    public function of(User $user): Collection
    {
        return UserFavouritePage::query()
            ->with(['tenant' => static fn (BelongsTo $tenant) => $tenant->select(['id', 'slug'])])
            ->where('user_id', $user->id)
            ->orderBy('title')
            ->orderBy('id')
            ->get();
    }
}
