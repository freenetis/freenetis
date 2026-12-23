<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Actions;

use App\Domain\Contacts\Queries\ContactHolders;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Takes a contact from a user; one nobody else has is deleted, one they share stays with the others. */
final readonly class TakeContact
{
    public function __construct(private ContactHolders $holders) {}

    public function handle(User $user, Contact $contact): void
    {
        DB::transaction(function () use ($user, $contact): void {
            Contact::query()->whereKey($contact->id)->lockForUpdate()->firstOrFail();
            $user->contacts()->detach($contact->id);

            if (! $this->holders->any($contact)) {
                $contact->delete();
            }
        });
    }
}
