<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Archive\Actions\DeleteRecord;
use App\Domain\Contacts\Actions\TakeEveryContact;
use App\Domain\Members\Queries\WhatHoldsMember;
use App\Exceptions\Conflict;
use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Deletes a member with their users for good, unless something of theirs has to stay. */
final readonly class DeleteMember
{
    public function __construct(private DeleteRecord $delete, private WhatHoldsMember $holds, private TakeEveryContact $contacts) {}

    public function handle(Member $member): void
    {
        DB::transaction(function () use ($member): void {
            $member = Member::onlyTrashed()->lockForUpdate()->findOrFail($member->id);
            $held = $this->holds->of($member);

            if ($held !== []) {
                throw new Conflict((string) __('members.messages.held', ['what' => implode(', ', $held)]));
            }

            Account::query()->where('member_id', $member->id)->get()->each(static fn (Account $account): ?bool => $account->delete());
            $member->users()->withTrashed()->get()->each(fn (User $user) => $this->contacts->handle($user));
            $this->delete->handle($member);
        });
    }
}
