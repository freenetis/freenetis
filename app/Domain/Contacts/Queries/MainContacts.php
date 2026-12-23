<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Queries;

use App\Domain\Contacts\ReachedBy;
use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use Illuminate\Database\Eloquent\Collection;

/** The phone and the e-mail a member is reached by: the oldest of the main user, else the oldest of the others. */
final class MainContacts
{
    public function of(Member $member): ReachedBy
    {
        $contacts = $this->contacts($member);
        $phone = $contacts->firstWhere('type', Contact::PHONE);
        $email = $contacts->firstWhere('type', Contact::EMAIL);
        // The page lists the contacts of the main user only.
        $listed = $contacts->where('of_main_user', true);

        return new ReachedBy($phone, $email, $listed->reject(
            static fn (Contact $contact): bool => $contact->is($phone) || $contact->is($email),
        )->unique('id')->count());
    }

    /** @return Collection<int, Contact> those of the main user first, each user's from the oldest */
    private function contacts(Member $member): Collection
    {
        return Contact::query()
            ->join('users_contacts', 'users_contacts.contact_id', '=', 'contacts.id')
            ->join('users', 'users.id', '=', 'users_contacts.user_id')
            ->where('users.member_id', $member->id)
            ->where('contacts.value', '<>', '')
            ->when(! $member->trashed(), static fn ($contacts) => $contacts->whereNull('users.deleted_at'))
            ->select('contacts.*')
            ->selectRaw('users.type = ? AS of_main_user', [UserKind::MainUser->value])
            ->orderByDesc('of_main_user')->orderBy('contacts.id')
            ->with('countries')
            ->get();
    }
}
