<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberTicketTable;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The tickets of a member.
 */
final class MemberTicketController extends Controller
{
    public function index(Request $request, Member $member, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberTicketTable::for($user, $member);

        return $table->answer($table->rows($member->tickets()->with('ticketType.translations'), $request));
    }
}
