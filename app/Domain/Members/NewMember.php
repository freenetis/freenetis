<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\Member;

/**
 * A member just created, with the password made for the main user where one was: it is told once and kept nowhere. A
 * main user without a role signs in and may do nothing.
 */
final readonly class NewMember
{
    public function __construct(public Member $member, public ?string $oneTimePassword, public bool $hasRole) {}
}
