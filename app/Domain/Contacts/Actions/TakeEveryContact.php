<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Actions;

use App\Domain\Activity\Actions\ForgetPerson;
use App\Models\Contact;
use App\Models\User;

/** Takes from a user who goes for good their contacts and private phone book, and from the log what is gone with them. */
final readonly class TakeEveryContact
{
    public function __construct(private TakeContact $take, private ForgetPerson $forget) {}

    public function handle(User $user): void
    {
        $contacts = $user->contacts()->get()->merge($user->privateContacts()->get());
        $user->privateContacts()->detach();
        $contacts->each(fn (Contact $contact) => $this->take->handle($user, $contact));

        $ids = array_values($contacts->map(static fn (Contact $contact): int => $contact->id)->all());
        $kept = Contact::query()->whereKey($ids)->pluck('id')->all();

        $this->forget->contacts(array_values(array_diff($ids, array_filter($kept, is_int(...)))));
    }
}
