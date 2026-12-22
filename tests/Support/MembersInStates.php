<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Affiliation;
use App\Models\Member;
use App\Models\MembershipTransfer;

/** Members made from the words that name their state, for the tables of cases in the tests of policies. */
trait MembersInStates
{
    /** A member in the state the words name: a kind first, then what happened to it. */
    protected function memberIn(string $state): Member
    {
        $parts = array_map(trim(...), explode(',', $state));
        $kind = array_shift($parts);

        $member = match ($kind) {
            'regular', 'with an account', 'interrupted' => $this->member(['type' => null, 'registration' => false]),
            'regular who applied' => $this->member(['type' => null, 'registration' => true]),
            'leaving' => $this->member(['type' => null, 'leaving_date' => '2025-06-30']),
            'former' => $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2025-06-30']),
            'applicant' => $this->member(['type' => Affiliation::APPLICANT, 'registration' => false]),
            'applicant who applied' => $this->member(['type' => Affiliation::APPLICANT, 'registration' => true]),
            'applicant with an account' => $this->member(['type' => Affiliation::APPLICANT]),
            'former with an account' => $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2025-06-30']),
            'applicant with an end' => $this->member(['type' => Affiliation::APPLICANT, 'leaving_date' => '2025-06-30']),
            'association' => $this->association(),
            default => $this->fail("Unknown state `{$state}`."),
        };

        if (str_ends_with($kind, 'with an account')) {
            $this->creditAccountOf($member);
        }

        if ($kind === 'interrupted') {
            $this->interrupt($member, endsMembership: in_array('ending with the interrupt', $parts, true));
        }

        if (in_array('in debt', $parts, true)) {
            $this->creditAccountOf($member, '-250.00');
        }

        if (in_array('in credit', $parts, true)) {
            $this->creditAccountOf($member, '100.00');
        }

        if (in_array('transferred', $parts, true)) {
            MembershipTransfer::factory()->createOne([
                'from_affiliation_id' => $this->affiliationOf($member)->id,
                'to_affiliation_id' => $this->affiliationOf($this->member())->id,
            ]);
        }

        return $member->refresh();
    }
}
