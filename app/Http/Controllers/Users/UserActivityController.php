<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Activity\Queries\ActivityOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserActivityTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The history of a user and of their SSH keys. */
final class UserActivityController extends Controller
{
    public function index(Request $request, User $user, ActivityOverview $activities, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserActivityTable::for($reader, $user);

        return $table->answer($table->rows($activities->ofUser($user), $request));
    }
}
