<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The values to pick under a filter of the users, among the users the rest of the address asks for. */
final class UserFilterValueController extends Controller
{
    public function index(Request $request, string $filter, UsersOverview $users, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(UserTable::for($user)->values($users->query(), $request, $filter));
    }
}
