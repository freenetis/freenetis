<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Members\Queries\MembersDevices;
use App\Models\Affiliation;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * What the legacy scheduler did each night in one tenant: memberships whose last day has passed end, and former members
 * lose their devices. Days a run was missed are caught up; one that fails is reported and leaves the others.
 */
final readonly class EndMemberships
{
    public function __construct(
        private LockMembership $membership,
        private CloseMembership $close,
        private MembersDevices $devices,
        private RemoveDevices $remove,
    ) {}

    /** @return array{ended: int, stripped: int, failed: int} */
    public function handle(CarbonImmutable $today): array
    {
        $done = ['ended' => 0, 'stripped' => 0, 'failed' => 0];

        $over = Affiliation::query()->whereHas('member')
            ->where('leaving_date', '<', $today->toDateString())
            ->where(static fn ($any) => $any->whereNull('type')->orWhereNotIn('type', [Affiliation::APPLICANT, Affiliation::FORMER]))
            ->orderBy('id')->get();

        foreach ($over as $affiliation) {
            $done[$this->attempt(fn () => $this->end($affiliation, $today)) ? 'ended' : 'failed']++;
        }

        $former = $this->devices->formerWithAny()->with(['operator', 'affiliations'])->orderBy('id')->get()
            ->filter(fn (Member $member): bool => $this->devices->areDue($member, $today));

        foreach ($former as $member) {
            $done[$this->attempt(fn () => $this->strip($member, $today)) ? 'stripped' : 'failed']++;
        }

        return $done;
    }

    private function end(Affiliation $affiliation, CarbonImmutable $today): void
    {
        [$member, $affiliation] = $this->membership->handle($affiliation);

        if ($affiliation->leaving_date !== null && $affiliation->leaving_date->lessThan($today) && ! $affiliation->isFormer()) {
            $this->close->handle($member, $affiliation, $today);
        }
    }

    /** Read anew under the lock: the member may have come back since the run began. */
    private function strip(Member $member, CarbonImmutable $today): void
    {
        $affiliation = $member->affiliations->first();
        $locked = $affiliation instanceof Affiliation ? $this->membership->handle($affiliation)[0] : null;

        if ($locked instanceof Member && $this->devices->areDue($locked, $today)) {
            $this->remove->handle($locked, (string) __('memberships.devices_note'));
        }
    }

    /** @param  Closure(): mixed  $work */
    private function attempt(Closure $work): bool
    {
        try {
            DB::transaction(static function () use ($work): void {
                $work();
            });
        } catch (Throwable $failure) {
            report($failure);

            return false;
        }

        return true;
    }
}
