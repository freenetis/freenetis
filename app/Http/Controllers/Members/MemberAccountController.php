<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberAccountResource;
use App\Models\Member;

final class MemberAccountController extends Controller
{
    public function show(Member $member): MemberAccountResource
    {
        $member->load(['creditAccount' => fn ($query) => $query
            ->with([
                'variableSymbols',
                'commentsThread.comments' => fn ($comments) => $comments
                    ->with('user')
                    ->latest('datetime')
                    ->latest('id'),
            ])
            ->withSum('entranceFeeTransfers as entrance_fee_paid', 'amount')]);

        return MemberAccountResource::make($member);
    }
}
