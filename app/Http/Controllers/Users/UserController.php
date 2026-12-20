<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Legacy `Users_Controller::show_all` sends the whole row, password hash and plain `application_password`
 * included; the listing sends only what `ListedUserResource` names.
 */
final class UserController extends Controller
{
    public function index(Request $request, UsersOverview $users, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = UserTable::for($user);

        return $table->answer($table->rows($users->query(), $request));
    }
}
