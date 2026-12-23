<?php

declare(strict_types=1);

namespace App\Domain\Activity\Actions;

use App\Domain\Activity\Queries\KeysOfUser;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Member;
use App\Models\TableView;
use App\Models\User;
use App\Models\UsersKey;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;

/**
 * A person deleted for good leaves the audit log anonymous: their records no longer say who did them, and the
 * values and notes of their own record are gone; what happened and when stay. A member takes its users and
 * affiliations along and a user their saved views, which the database deletes by its cascade, unseen by their
 * events. Runs before the deletion, inside its transaction (`DeleteRecord`), in every tenant: a user is everybody's.
 * The deletion itself is logged after that, and `silenceDeletion` takes the values of that record too.
 */
final readonly class ForgetPerson
{
    public function __construct(private Tenancy $tenancy, private KeysOfUser $keys) {}

    public function handle(User|Member $person): void
    {
        $this->tenancy->everywhere(fn () => $this->forget($person));
    }

    public function silenceDeletion(User|Member $person): void
    {
        $this->tenancy->everywhere(fn () => $this->silence($person->getMorphClass(), [$person->id]));
    }

    /** @param  list<int>  $contacts  deleted with the person, as nobody else had them */
    public function contacts(array $contacts): void
    {
        $this->tenancy->everywhere(fn () => $this->silence((new Contact)->getMorphClass(), $contacts));
    }

    private function forget(User|Member $person): void
    {
        if ($person instanceof Member) {
            $person->users()->withTrashed()->get()->each(fn (User $user) => $this->forget($user));
            $this->silence((new Affiliation)->getMorphClass(), $person->affiliations()->pluck('id')->all());
        }

        if ($person instanceof User) {
            Activity::withoutGlobalScope(Activity::TENANT_SCOPE)->causedBy($person)->update(['causer_type' => null, 'causer_id' => null]);
            Activity::withoutGlobalScope(Activity::TENANT_SCOPE)
                ->where('subject_type', (new TableView)->getMorphClass())
                ->whereIn('subject_id', TableView::query()->where('user_id', $person->getKey())->select('id'))
                ->update(['attribute_changes' => null]);
            $this->silence((new UsersKey)->getMorphClass(), $this->keys->ids($person));
        }

        $this->silence($person->getMorphClass(), [$person->id]);
    }

    /** @param  array<mixed>  $ids */
    private function silence(string $type, array $ids): void
    {
        Activity::withoutGlobalScope(Activity::TENANT_SCOPE)->where('subject_type', $type)->whereIn('subject_id', $ids)->update([
            'attribute_changes' => null,
            'properties' => DB::raw("properties - 'note'"),
        ]);
    }
}
