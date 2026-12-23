<?php

declare(strict_types=1);

namespace App\Domain\Users;

use App\Models\User;

/** A user just added; the generated password is known only now, and the role may not be named by the settings. */
final readonly class NewUser
{
    public function __construct(public User $user, public ?string $oneTimePassword, public bool $hasRole) {}
}
