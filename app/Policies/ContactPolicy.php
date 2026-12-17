<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/** Editing the note beside a contact is not here: no rule of the old catalogue could grant it. */
class ContactPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    /** Ungated in the old version, whose form then refuses. */
    public function create(User $user): bool
    {
        return $user->can('users.additional_contacts.new');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('users.additional_contacts.edit');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('users.additional_contacts.delete');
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
}
