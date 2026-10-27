<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Queries;

use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Database\Eloquent\Collection;

/**
 * Oblíbené stránky uživatele, seřazené podle názvu jako ve staré verzi
 * (`User_favourite_pages_Model::get_users_favourites`). Uživatel vidí jen
 * svoje.
 */
final class FavouritePages
{
    /** @return Collection<int, UserFavouritePage> */
    public function of(User $user): Collection
    {
        return UserFavouritePage::query()
            ->where('user_id', $user->id)
            ->orderBy('title')
            ->orderBy('id')
            ->get();
    }
}
