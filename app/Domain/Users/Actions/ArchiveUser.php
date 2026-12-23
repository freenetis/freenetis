<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Domain\Auth\Actions\EndSessions;
use App\Domain\Users\Events\UserArchived;
use App\Domain\Users\Queries\RolesElsewhere;
use App\Domain\Users\Queries\WhatHoldsUsers;
use App\Exceptions\Conflict;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Who owns or looks after devices or reported work is not archived, as in the old version; nor who works elsewhere. */
final readonly class ArchiveUser
{
    /** @var list<string> */
    private const array KEEPING = ['devices', 'device_admins', 'device_engineers', 'jobs'];

    public function __construct(
        private ArchiveRecord $archive,
        private WhatHoldsUsers $holds,
        private RolesElsewhere $roles,
        private EndSessions $sessions,
    ) {}

    public function handle(User $user, User $by, ?string $note): void
    {
        DB::transaction(function () use ($user, $by, $note): void {
            $held = $this->holds->of([$user->id], self::KEEPING);

            if ($held !== []) {
                throw new Conflict((string) __('users.messages.held', ['what' => implode(', ', $held)]));
            }

            $home = Member::withTrashed()->find($user->member_id)?->tenant_id;

            if ($home !== null && $this->roles->has([$user->id], $home)) {
                throw new Conflict((string) __('users.messages.works_elsewhere'));
            }

            $this->archive->handle($user, $by, $note);
            $this->sessions->handle($user);
            UserArchived::dispatch($user);
        });
    }
}
