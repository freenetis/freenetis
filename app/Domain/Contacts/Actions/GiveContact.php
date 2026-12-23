<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Actions;

use App\Models\Contact;
use App\Models\User;

/** Gives a user a phone number, an e-mail or another contact; the same one of somebody else is shared, not written twice. */
final class GiveContact
{
    /** @param  int|null  $country  whose prefix the number has */
    public function handle(User $user, int $type, string $value, ?int $country = null, ?string $comment = null): Contact
    {
        $contact = Contact::query()->same($type, $value, $country)->orderBy('id')->first()
            ?? Contact::query()->create(['type' => $type, 'value' => $value]);

        if ($country !== null) {
            $contact->countries()->syncWithoutDetaching([$country]);
        }

        $user->contacts()->syncWithoutDetaching([$contact->id => $comment === null ? [] : ['comment' => $comment]]);

        return $contact;
    }
}
