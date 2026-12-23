<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\Queries\UserTenants;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Auth\Access\Response;

/**
 * Everything about a user is asked in the tenant of their member; where they only work, as a guest, they are seen and
 * nothing more. `own` means a user of the reader's member, not the reader alone. What would let the reader into the
 * account - the password, the login, an e-mail - is kept from who may less than its owner.
 */
class UserPolicy
{
    use AnswersForModules;

    public function __construct(
        private readonly Modules $modules,
        private readonly Tenancy $tenancy,
        private readonly TenantPermissions $permissions,
        private readonly UserTenants $tenants,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    /** The users to choose from, also to who says by whom a member was added. */
    public function viewOptions(User $user): bool
    {
        return $this->viewAny($user) || $user->can('editAnyAddedBy', Member::class);
    }

    public function view(User $user, User $subject): Response
    {
        if (! $this->viewName($user, $subject)) {
            return Response::deny();
        }

        return ! $subject->trashed() || $this->allows($user, 'users.view_archived', null, $subject)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Who did something, such as archived a record, archived themselves or not. */
    public function viewName(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.view', 'users.view.own', $subject) || $this->seesGuest($user, $subject);
    }

    /** The parts of the page beside its base; an archived user has none. */
    public function viewParts(User $user, User $subject): bool
    {
        return ! $subject->trashed() && $this->allows($user, 'users.view', 'users.view.own', $subject);
    }

    public function viewHistory(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.view', null, $subject)
            && $this->view($user, $subject)->allowed()
            && $this->allows($user, 'logs.view', null, $subject);
    }

    public function update(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.edit', 'users.edit.own', $subject);
    }

    public function editLogin(User $user, User $subject): bool
    {
        return $this->update($user, $subject)
            && $this->allows($user, 'users.login.edit', 'users.login.edit.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    /** Whom the user belongs to; a member keeps its main user, and no `own` right gives a user away. */
    public function editMember(User $user, User $subject): bool
    {
        return $this->update($user, $subject) && $subject->type !== UserKind::MainUser
            && $this->allows($user, 'users.member.edit', null, $subject);
    }

    public function viewComment(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.comment.view', 'users.comment.view.own', $subject);
    }

    /** In the audit log, which is read by who may see any user. */
    public function viewAnyComment(User $user): bool
    {
        return $user->can('users.comment.view');
    }

    public function editComment(User $user, User $subject): bool
    {
        return $this->update($user, $subject)
            && $this->allows($user, 'users.comment.edit', 'users.comment.edit.own', $subject);
    }

    public function editPassword(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.password.edit', 'users.password.edit.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    /** Without the old password, and one generated for a single use: somebody else's, by the right to any. */
    public function resetPassword(User $user, User $subject): bool
    {
        return ! $user->is($subject) && $this->editPassword($user, $subject)
            && $this->allows($user, 'users.password.edit', null, $subject);
    }

    public function viewApplicationPassword(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.application_password.view', 'users.application_password.view.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    public function editApplicationPassword(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.application_password.edit', 'users.application_password.edit.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    public function viewContacts(User $user, User $subject): bool
    {
        return $this->viewParts($user, $subject)
            || $this->edits($user, 'users.additional_contacts.view', 'users.additional_contacts.view.own', $subject);
    }

    /** The private phone book, which is only read any more. */
    public function viewPrivateContacts(User $user, User $subject): bool
    {
        return $this->edits($user, 'private_phone_contacts.contacts.view', 'private_phone_contacts.contacts.view.own', $subject);
    }

    public function createContact(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.additional_contacts.new', 'users.additional_contacts.new.own', $subject);
    }

    /** An e-mail is where a forgotten password is sent. */
    public function createEmail(User $user, User $subject): bool
    {
        return $this->createContact($user, $subject) && $this->permissions->covers($user, $subject);
    }

    public function viewKeys(User $user, User $subject): bool
    {
        return $this->viewParts($user, $subject)
            || $this->edits($user, 'users.keys.view', 'users.keys.view.own', $subject);
    }

    public function createKey(User $user, User $subject): bool
    {
        return $this->edits($user, 'users.keys.new', 'users.keys.new.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    /** The devices the user administers or services; the old version asks the plain right only. */
    public function viewDevices(User $user, User $subject): Response
    {
        return $this->behind(
            Module::Networks,
            $this->viewParts($user, $subject) && $this->allows($user, 'devices.admin.view', null, $subject),
        );
    }

    public function viewRoles(User $user, User $subject): bool
    {
        return $this->viewParts($user, $subject);
    }

    /** Archives. A member keeps its main user, and nobody archives themselves or who may more than they. */
    public function delete(User $user, User $subject): bool
    {
        return $subject->type !== UserKind::MainUser && ! $user->is($subject)
            && $this->edits($user, 'users.delete', 'users.delete.own', $subject)
            && $this->permissions->covers($user, $subject);
    }

    public function viewTrashed(User $user): bool
    {
        return $user->can('users.view') && $user->can('users.view_archived');
    }

    public function restore(User $user, User $subject): Response
    {
        return $this->archived($user, $subject, 'users.restore');
    }

    /** Deletes for good, from the archive only. */
    public function forceDelete(User $user, User $subject): Response
    {
        return $this->archived($user, $subject, 'users.delete_permanently');
    }

    /** The user of an archived member comes back and is deleted with them. */
    private function archived(User $user, User $subject, string $right): Response
    {
        $may = $subject->type !== UserKind::MainUser
            && array_all(['users.view', 'users.view_archived', $right], fn (string $each): bool => $this->allows($user, $each, null, $subject));

        return match (true) {
            ! $may => Response::deny(),
            $subject->trashed() => Response::allow(),
            default => Response::denyAsNotFound(),
        };
    }

    private function edits(User $user, string $all, string $own, User $subject): bool
    {
        return ! $subject->trashed() && $this->allows($user, $all, $own, $subject);
    }

    /** Who works in a tenant read is seen there by who sees its users. */
    private function seesGuest(User $user, User $subject): bool
    {
        $home = $this->tenants->homeOf($subject);

        return ($home === null || ! $this->tenants->isRead($home)) && array_any(
            $this->tenants->guestIn($subject),
            fn (int $tenant): bool => $this->tenancy->about($tenant, static fn (): bool => $user->can('users.view')),
        );
    }

    /**
     * Asked in the tenant of the user's member. A user of no member - an administrator of the installation - is in no
     * tenant whose rights could be asked, so only they themselves have the `own` ones. Both names are written out at
     * the call so the catalogue test can check them.
     */
    private function allows(User $user, string $all, ?string $own, User $subject): bool
    {
        $home = $this->tenants->homeOf($subject);

        if ($home === null) {
            return $own !== null && $user->is($subject);
        }

        return $this->tenants->isRead($home) && $this->tenancy->about(
            $home,
            static fn (): bool => $user->can($all)
                || ($own !== null && $user->can($own) && $subject->member_id === $user->member_id),
        );
    }
}
