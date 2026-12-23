<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Archive\Actions\DeleteRecord;
use App\Domain\Contacts\Actions\TakeEveryContact;
use App\Domain\Users\Queries\WhatHoldsUsers;
use App\Exceptions\Conflict;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Deletes an archived user for good with their contacts, unless something still names them. */
final readonly class DeleteUser
{
    public function __construct(private DeleteRecord $delete, private WhatHoldsUsers $holds, private TakeEveryContact $contacts) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user = User::onlyTrashed()->lockForUpdate()->findOrFail($user->id);
            $held = $this->holds->of([$user->id]);

            if ($held !== []) {
                throw new Conflict((string) __('users.messages.held_for_good', ['what' => implode(', ', $held)]));
            }

            $this->contacts->handle($user);

            $this->delete->handle($user);
        });
    }
}
