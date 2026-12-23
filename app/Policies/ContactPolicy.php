<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Auth\Access\Response;

/**
 * A contact is reached through the user who has it, so changing it is asked with them: `own` is a contact of a user of
 * the reader's member. An e-mail is where a forgotten password is sent, so it is kept from who may less than its owner.
 */
class ContactPolicy
{
    use AnswersForModules;

    public function __construct(
        private readonly Modules $modules,
        private readonly TenantPermissions $permissions,
    ) {}

    public function update(User $user, Contact $contact, User $owner): bool
    {
        return $this->changes($user, 'users.additional_contacts.edit', 'users.additional_contacts.edit.own', $contact, $owner);
    }

    public function delete(User $user, Contact $contact, User $owner): bool
    {
        return $this->changes($user, 'users.additional_contacts.delete', 'users.additional_contacts.delete.own', $contact, $owner);
    }

    /** The last phone or e-mail of somebody, without which nobody reaches them. */
    public function deleteLast(User $user, Contact $contact): bool
    {
        return $user->can('users.additional_contacts_admin_delete.delete');
    }

    /** Says that the contact holds, without the message the owner would confirm it from; so never of one's own. */
    public function verify(User $user, Contact $contact, User $owner): bool
    {
        return $contact->type === Contact::EMAIL && ! $contact->verify && ! $user->is($owner)
            && $user->can('users.additional_contacts.edit') && $this->update($user, $contact, $owner);
    }

    public function sendEmail(User $user, Contact $contact): Response
    {
        return $this->behind(
            Module::Email,
            $contact->type === Contact::EMAIL && $user->can('email_queues.email_queue.edit'),
        );
    }

    public function sendSms(User $user, Contact $contact): Response
    {
        return $this->behind(Module::Sms, $contact->type === Contact::PHONE && $user->can('sms.edit'));
    }

    private function changes(User $user, string $all, string $own, Contact $contact, User $owner): bool
    {
        return ! $owner->trashed()
            && match (true) {
                $owner->member_id === null => $user->is($owner),
                $user->can($all) => true,
                default => $owner->member_id === $user->member_id && $user->can($own),
            }
        && ($contact->type !== Contact::EMAIL || $this->permissions->covers($user, $owner));
    }
}
