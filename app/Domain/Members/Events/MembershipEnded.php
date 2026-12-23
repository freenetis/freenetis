<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

/** The last day has passed; the affiliation is over. */
final readonly class MembershipEnded extends MembershipEvent {}
