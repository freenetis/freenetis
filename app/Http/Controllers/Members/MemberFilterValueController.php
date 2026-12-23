<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MembersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** The values of a column of the members to pick under its filter, among the members the rest of the address asks for. */
final class MemberFilterValueController extends Controller
{
    public function index(Request $request, string $filter, MembersOverview $members, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(MemberTable::for($user)->values($members->query(App::getLocale()), $request, $filter));
    }
}
