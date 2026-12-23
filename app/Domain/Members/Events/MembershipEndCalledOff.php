<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

/** A membership whose end was only planned goes on. */
final readonly class MembershipEndCalledOff extends MembershipEvent {}
