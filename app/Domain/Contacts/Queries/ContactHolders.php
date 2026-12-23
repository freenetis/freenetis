<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Queries;

use App\Models\Contact;
use App\Models\PrivateUsersContact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Who has a contact: several people may share one, and an address point or a private phone book holds one too. */
final class ContactHolders
{
    public function any(Contact $contact): bool
    {
        return DB::table('users_contacts')->where('contact_id', $contact->id)->exists()
            || PrivateUsersContact::query()->where('contact_id', $contact->id)->exists()
            || $contact->addressPoints()->exists();
    }

    /** Whether somebody not archived has it, or a place does. */
    public function anyLiving(Contact $contact): bool
    {
        return $contact->users()->exists() || $contact->addressPoints()->exists();
    }

    /** The only phone or e-mail somebody is reached by. */
    public function isLast(User $owner, Contact $contact): bool
    {
        return in_array($contact->type, [Contact::PHONE, Contact::EMAIL], true)
            && $owner->contacts()->where('contacts.type', $contact->type)->whereKeyNot($contact->id)->doesntExist();
    }
}
