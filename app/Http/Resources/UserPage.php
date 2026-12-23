<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Activity\Queries\LastChange;
use App\Domain\Contacts\Queries\MainContacts;
use App\Http\Tables\Users\UserActions;
use App\Models\Member;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/** The base of a user's page with all it reads. */
final readonly class UserPage
{
    public function __construct(private MainContacts $contacts, private LastChange $changes) {}

    public function of(User $user, User $reader): UserPageResource
    {
        $user->load([
            'member' => static fn ($member) => $member->withTrashed(),
            ...$user->trashed() ? ['archival.causer'] : [],
            // A user of no member is open in a view of all tenants too, where a role belongs to none of them.
            ...$reader->can('viewRoles', $user) && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null ? ['roles'] : [],
        ]);

        if ($reader->can('viewPrivateContacts', $user)) {
            $user->loadExists('privateContacts');
        }

        // Of a guest the member stays unread: it is of a tenant the reader does not read.
        if ($user->member instanceof Member) {
            $user->member->loadAddresses();
        }

        $actions = UserActions::for($reader, $user);

        return UserPageResource::make($user)
            ->reachedBy($user->member instanceof Member ? $this->contacts->of($user->member) : null)
            ->lastChangedAt($this->changes->of($user))
            ->withActions($actions->names())
            ->additional(['meta' => ['actions' => $actions->meta()]]);
    }
}
