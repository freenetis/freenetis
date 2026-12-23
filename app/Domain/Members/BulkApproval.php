<?php

declare(strict_types=1);

namespace App\Domain\Members;

/** How the approval of several applicants came out. */
final readonly class BulkApproval
{
    /** @param  list<string>  $warnings  who was not approved and why, and who has got no role */
    public function __construct(public int $approved, public int $selected, public array $warnings) {}
}
