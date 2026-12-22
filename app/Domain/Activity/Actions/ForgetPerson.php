<?php

declare(strict_types=1);

namespace App\Domain\Activity\Actions;

use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Member;
use App\Models\TableView;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;

/**
 * A person deleted for good leaves the audit log anonymous: their records no longer say who did them, and the
 * values and notes of their own record are gone; what happened and when stay. A member takes its users and
 * affiliations along and a user their saved views, which the database deletes by its cascade, unseen by their
 * events. Runs before the deletion, inside its transaction (`DeleteRecord`), in every tenant: a user is everybody's.
 */
final readonly class ForgetPerson
{
    public function __construct(private Tenancy $tenancy) {}

    public function handle(User|Member $person): void
    {
        $this->tenancy->everywhere(fn () => $this->forget($person));
    }

    private function forget(User|Member $person): void
    {
        if ($person instanceof Member) {
            $person->users()->withTrashed()->get()->each(fn (User $user) => $this->forget($user));
            $person->affiliations()->get()->each(fn (Affiliation $affiliation) => $this->silence($affiliation));
        }

        if ($person instanceof User) {
            Activity::withoutGlobalScope(Activity::TENANT_SCOPE)->causedBy($person)->update(['causer_type' => null, 'causer_id' => null]);
            Activity::withoutGlobalScope(Activity::TENANT_SCOPE)
                ->where('subject_type', (new TableView)->getMorphClass())
                ->whereIn('subject_id', TableView::query()->where('user_id', $person->getKey())->select('id'))
                ->update(['attribute_changes' => null]);
        }

        $this->silence($person);
    }

    private function silence(User|Member|Affiliation $subject): void
    {
        Activity::withoutGlobalScope(Activity::TENANT_SCOPE)->forSubject($subject)->update([
            'attribute_changes' => null,
            'properties' => DB::raw("properties - 'note'"),
        ]);
    }
}
