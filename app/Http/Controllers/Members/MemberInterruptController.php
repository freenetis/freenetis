<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberInterruptTable;
use App\Models\Member;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The interrupts of a member's membership.
 */
final class MemberInterruptController extends Controller
{
    public function index(Request $request, Member $member, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberInterruptTable::for($user, $member);

        $interrupts = $member->membershipInterrupts()
            ->select('membership_interrupts.*')
            ->with('membersFee')
            // The relation goes through the affiliations, so the operator is one step away in the same query.
            ->addSelect(['operator' => Operator::query()
                ->join('members as subjects', 'subjects.id', '=', 'operators.member_id')
                ->whereColumn('operators.id', 'affiliations.operator_id')
                ->select('subjects.name')]);

        return $table->answer($table->rows($interrupts, $request));
    }
}
