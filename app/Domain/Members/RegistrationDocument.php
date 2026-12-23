<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Models\Member;
use Carbon\CarbonInterface;

/** What the application for membership with one operator says; `null` where the module it comes from is off. */
final readonly class RegistrationDocument
{
    /**
     * @param  list<string>|null  $symbols
     * @param  list<string>  $phones
     * @param  list<string>  $otherContacts
     * @param  list<string>|null  $subnets
     * @param  list<string>|null  $engineers
     */
    public function __construct(
        public Member $operator,
        public Member $member,
        public ?CarbonInterface $entranceDate,
        public ?string $bankAccount,
        public ?array $symbols,
        public ?string $email,
        public array $phones,
        public array $otherContacts,
        public ?array $subnets,
        public ?array $engineers,
    ) {}
}
