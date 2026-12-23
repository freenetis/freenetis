<?php

declare(strict_types=1);

namespace App\Domain\Contacts;

use App\Models\Contact;

/** How a member is reached, and how many more contacts their page lists. */
final readonly class ReachedBy
{
    public function __construct(public ?Contact $phone, public ?Contact $email, public int $others) {}
}
