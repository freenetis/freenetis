<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Actions;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Another value is another contact, not confirmed yet: the old one may be shared, and who shares it keeps it. The note
 * and the redirection belong to the user, so changing only them leaves the contact as it is.
 */
final readonly class ChangeContact
{
    public function __construct(private GiveContact $give, private TakeContact $take) {}

    public function handle(User $user, Contact $contact, string $value, ?int $country, ?string $comment, bool $redirected): Contact
    {
        return DB::transaction(function () use ($user, $contact, $value, $country, $comment, $redirected): Contact {
            if ($value !== $contact->value || ! $this->isOf($contact, $country)) {
                $this->take->handle($user, $contact);
                $contact = $this->give->handle($user, $contact->type, $value, $country);
            }

            $user->contacts()->updateExistingPivot($contact->id, ['comment' => $comment, 'mail_redirection' => $redirected]);

            return $contact;
        });
    }

    private function isOf(Contact $contact, ?int $country): bool
    {
        return $country === null || $contact->countries()->whereKey($country)->exists();
    }
}
