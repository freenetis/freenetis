<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Přihlášený uživatel jako `User`, ne jako „něco přihlášeného“.
     *
     * Routy `/app/v1` běží za `auth`, takže uživatel tu je; typ to ale
     * neví a bez téhle kontroly by Policy dostaly `Authenticatable`.
     */
    protected function userOf(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
