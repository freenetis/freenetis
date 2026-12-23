<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\WriteAnswer;
use App\Models\Contact;
use App\Models\User;

/** Says that an e-mail holds by hand; the message its owner confirms it from waits for the messages (phase 5.5). */
final class ContactVerificationController extends Controller
{
    public function update(User $user, Contact $contact): WriteAnswer
    {
        $contact->update(['verify' => true]);

        return WriteAnswer::of($contact, (string) __('contacts.messages.verified'));
    }
}
