<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Actions;

use App\Domain\Contacts\Events\ContactGiven;
use App\Domain\Contacts\Queries\ContactHolders;
use App\Models\Contact;
use App\Models\User;

/** Gives a user a phone number, an e-mail or another contact; the same one of somebody else is shared, not written twice. */
final readonly class GiveContact
{
    public function __construct(private ContactHolders $holders) {}

    /**
     * @param  int|null  $country  whose prefix the number has
     * @param  bool  $redirected  whether the inner mail is sent to this e-mail as well
     */
    public function handle(User $user, int $type, string $value, ?int $country = null, ?string $comment = null, bool $redirected = false): Contact
    {
        $contact = Contact::query()->same($type, $value, $country)->orderBy('id')->first()
            ?? Contact::query()->create(['type' => $type, 'value' => $value]);

        // One left behind by somebody was confirmed by them, not by who gets it now.
        if ($contact->verify && ! $this->holders->anyLiving($contact)) {
            $contact->update(['verify' => false]);
        }

        if ($country !== null) {
            $contact->countries()->syncWithoutDetaching([$country]);
        }

        $given = $user->contacts()->syncWithoutDetaching([$contact->id => [
            ...$comment === null ? [] : ['comment' => $comment],
            ...$redirected ? ['mail_redirection' => true] : [],
        ]]);

        if ($given['attached'] !== []) {
            ContactGiven::dispatch($contact, $user);
        }

        return $contact;
    }
}
