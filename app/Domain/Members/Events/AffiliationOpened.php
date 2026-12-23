<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

/** A member the tenant already has is affiliated with another operator. */
final readonly class AffiliationOpened extends MembershipEvent {}
