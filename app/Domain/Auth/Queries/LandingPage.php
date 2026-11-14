<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\Enums\UserKind;
use App\Models\User;
use App\Models\UserFavouritePage;

/**
 * Kam uživatele po přihlášení poslat — pořadí staré verze
 * (`controllers/login.php`): výchozí oblíbená stránka, jinak detail člena,
 * a běžného uživatele (ne hlavního) na jeho vlastní detail.
 *
 * Až bude ve frontendu úvodní stránka (5.17), stane se výchozím cílem
 * a oblíbená stránka ji dál přebije.
 */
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

        return $user->type === UserKind::Other
            ? 'users/show/'.$user->id
            : 'members/show/'.$user->member_id;
    }
}
