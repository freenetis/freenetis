<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\Actions\AgreeOnFees;
use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Members\Events\MembershipEndCalledOff;
use App\Domain\Members\Events\MembershipRestored;
use App\Exceptions\Conflict;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Legacy `members/restore_membership`: the same affiliation goes on as if it had never ended, so the fees of the time
 * between are deducted. A planned end is only called off.
 */
final readonly class RestoreMembership
{
    public function __construct(
        private LockMembership $membership,
        private RecalculateFees $fees,
        private AgreeOnFees $agreement,
        private Modules $modules,
    ) {}

    /**
     * @param  int  $type  what a former member becomes; who has not left yet keeps their own
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(Affiliation $affiliation, int $type, ?string $agreed, int $author): void
    {
        DB::transaction(function () use ($affiliation, $type, $agreed, $author): void {
            [$member, $affiliation] = $this->membership->handle($affiliation);

            if ($affiliation->isApplicant() || $affiliation->leaving_date === null) {
                throw new Conflict((string) __($affiliation->isCustomer() ? 'memberships.messages.relation_not_ended' : 'memberships.messages.not_ended'));
            }

            $this->callOff($affiliation);

            if (! $affiliation->isFormer()) {
                $affiliation->update(['leaving_date' => null]);
                MembershipEndCalledOff::dispatch($affiliation);

                return;
            }

            $affiliation->update(['leaving_date' => null, 'type' => $type]);
            $member->update(['locked' => false]);
            MembershipRestored::dispatch($affiliation);

            if ($this->modules->enabled(Module::Finance)) {
                $this->agreement->handle([$this->fees->plan($affiliation, TransferKind::MemberFee)], $agreed, $author);
            }
        });
    }

    /** What the end hung on: the interrupt that was to bring it, and the transfer of the membership to another. */
    private function callOff(Affiliation $affiliation): void
    {
        $affiliation->membershipInterrupts()
            ->whereHas('membersFee', static fn (Builder $fee): Builder => $fee->whereDate('deactivation_date', '>=', now()))
            ->get()->each(static fn (MembershipInterrupt $interrupt): bool => $interrupt->update(['end_after_interrupt_end' => 0]));
        $affiliation->outgoingMembershipTransfers()->get()->each(static fn (MembershipTransfer $transfer): ?bool => $transfer->delete());
    }
}
