<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Events;

use App\Models\Contact;
use App\Models\User;
use App\Support\Events\RecordEvent;

/** A user has a contact they did not have. */
final readonly class ContactGiven extends RecordEvent
{
    public int $userId;

    public function __construct(Contact $contact, User $user)
    {
        parent::__construct($contact);

        $this->userId = $user->id;
    }
}
