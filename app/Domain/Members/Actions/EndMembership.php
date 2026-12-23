<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\Actions\AgreeOnFees;
use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Members\Events\MembershipEndPlanned;
use App\Exceptions\Conflict;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Legacy `members/end_membership`: a last day in the past ends the membership at once, any other the day after it
 * ({@see EndMemberships}).
 */
final readonly class EndMembership
{
    public function __construct(
        private LockMembership $membership,
        private CloseMembership $close,
        private RecalculateFees $fees,
        private AgreeOnFees $agreement,
        private Modules $modules,
    ) {}

    /** @throws FeesWouldChange when the money moves otherwise than agreed */
    public function handle(Affiliation $affiliation, CarbonImmutable $leaving, ?string $agreed, int $author): void
    {
        DB::transaction(function () use ($affiliation, $leaving, $agreed, $author): void {
            [$member, $affiliation] = $this->membership->handle($affiliation);

            if ($affiliation->isApplicant() || $affiliation->isFormer()) {
                throw new Conflict((string) __($affiliation->isCustomer() ? 'memberships.messages.relation_over' : 'memberships.messages.not_member'));
            }

            $today = CarbonImmutable::today();
            $affiliation->fill(['leaving_date' => $leaving->toDateString()]);

            if (! $leaving->lessThan($today)) {
                $affiliation->save();

                if ($affiliation->wasChanged('leaving_date')) {
                    MembershipEndPlanned::dispatch($affiliation, $leaving->toDateString());
                }

                return;
            }

            $this->close->handle($member, $affiliation, $today);

            if ($this->modules->enabled(Module::Finance)) {
                $this->agreement->handle([$this->fees->plan($affiliation, TransferKind::MemberFee)], $agreed, $author);
            }
        });
    }
}
