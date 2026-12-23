<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\Actions\AgreeOnFees;
use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Members\Events\AffiliationOpened;
use App\Exceptions\Conflict;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Support\Facades\DB;

/** Affiliates a member with another operator of the tenant; a former member may log in again. */
final readonly class AddAffiliation
{
    public function __construct(
        private OpenAffiliation $affiliations,
        private GiveMemberRole $roles,
        private RecalculateFees $fees,
        private AgreeOnFees $agreement,
        private Modules $modules,
    ) {}

    /**
     * @param  Affiliation  $draft  says the operator
     * @param  array<string, mixed>  $values
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(Member $member, Affiliation $draft, array $values, ?string $agreed, User $author): Affiliation
    {
        return DB::transaction(function () use ($member, $draft, $values, $agreed, $author): Affiliation {
            $member = Member::query()->lockForUpdate()->findOrFail($member->id);

            if ($member->affiliations()->where('operator_id', $draft->operator_id)->exists()) {
                throw new Conflict((string) __('memberships.messages.affiliated'));
            }

            if ($member->isApplicant()) {
                throw new Conflict((string) __('memberships.messages.still_applicant'));
            }

            $former = $member->isFormer();
            $affiliation = $this->affiliations->handle($member, $draft, $values);

            if ($this->modules->enabled(Module::Finance)) {
                $this->agreement->handle([$this->fees->plan($affiliation, TransferKind::EntranceFee, TransferKind::MemberFee)], $agreed, $author->id);
            }

            if ($former) {
                $member->update(['locked' => false]);
            }

            $main = $member->mainUser()->first();

            if ($main instanceof User) {
                $this->roles->handle($main, $member->tenant_id);
            }

            AffiliationOpened::dispatch($affiliation);

            return $affiliation;
        });
    }
}
