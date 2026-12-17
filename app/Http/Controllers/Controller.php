<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * `/app/v1` runs behind `auth`, but the type does not know it; without this
     * check policies would get an `Authenticatable`.
     */
    protected function userOf(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
