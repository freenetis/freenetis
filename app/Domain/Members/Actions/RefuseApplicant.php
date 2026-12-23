<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Domain\Members\Events\ApplicantRefused;
use App\Domain\Users\Queries\RolesElsewhere;
use App\Exceptions\Conflict;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Device;
use App\Models\Member;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Legacy `members/delete_applicant` deletes the applicant with their users, devices and accounts; here they are
 * archived together. Who is something to another operator too loses the application only.
 */
final readonly class RefuseApplicant
{
    public function __construct(
        private LockMembership $membership,
        private ArchiveRecord $archive,
        private RemoveDevices $devices,
        private RolesElsewhere $roles,
        private LockOut $lock,
    ) {}

    /** @return bool whether the member was archived */
    public function handle(Affiliation $affiliation, ?string $note, User $by): bool
    {
        return DB::transaction(function () use ($affiliation, $note, $by): bool {
            [$member, $affiliation] = $this->membership->handle($affiliation);

            if (! $affiliation->isApplicant()) {
                throw new Conflict((string) __('memberships.messages.not_applicant'));
            }

            if ($member->affiliations->count() > 1 || $member->isOperator()) {
                $this->withdraw($member, $affiliation);
                ApplicantRefused::dispatch($affiliation, false);

                return false;
            }

            $this->archive($member, $note, $by);
            ApplicantRefused::dispatch($affiliation, true);

            return true;
        });
    }

    private function archive(Member $member, ?string $note, User $by): void
    {
        $users = $member->users()->get();

        if ($this->roles->has($users->modelKeys(), $member->tenant_id)) {
            throw new Conflict((string) __('memberships.messages.role_elsewhere'));
        }

        $devices = $this->devices->handle($member, $note);
        $users->each(fn (User $user) => $this->archive->handle($user, $by, $note));
        $this->archive->handle($member, $by, $note);

        // One moment, by which restoring the member knows who and what went with them.
        User::withTrashed()->whereKey($users->modelKeys())->update(['deleted_at' => $member->deleted_at]);
        Device::withTrashed()->whereKey($devices)->update(['deleted_at' => $member->deleted_at]);
    }

    private function withdraw(Member $member, Affiliation $affiliation): void
    {
        $accounts = $affiliation->accounts()->get();
        $moved = Transfer::query()->whereIn('origin_id', $accounts->modelKeys())->orWhereIn('destination_id', $accounts->modelKeys())->exists();

        if ($moved) {
            throw new Conflict((string) __('memberships.messages.has_transfers'));
        }

        $accounts->each(static fn (Account $account): ?bool => $account->delete());
        $affiliation->delete();

        if ($member->load('affiliations')->isFormer()) {
            $this->lock->handle($member);
        }
    }
}
