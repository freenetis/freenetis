<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Fees\FeeImpact;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;

/** What a member is to each operator, and the deductions that follow from it. Runs in the transaction of its caller. */
final readonly class UpdateAffiliations
{
    /** @var list<string> */
    private const array COLUMNS = [
        'type', 'sequence_id', 'sequence_number', 'entrance_date', 'entrance_fee', 'debt_payment_rate', 'registration',
    ];

    public function __construct(private RecalculateFees $fees, private Modules $modules) {}

    /**
     * @param  array<int, array<string, mixed>>  $changes  the affiliation => what the form held of it
     * @param  string|null  $agreed  the fingerprint of the impact on the money the reader agreed to
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(Member $member, array $changes, ?string $agreed, ?int $author): void
    {
        $impacts = [];

        foreach ($member->affiliations()->whereKey(array_keys($changes))->orderBy('id')->lockForUpdate()->get() as $affiliation) {
            $affiliation->fill(array_intersect_key($changes[$affiliation->id], array_flip(self::COLUMNS)));
            $kinds = $this->touched($affiliation);
            $affiliation->save();
            $impact = $kinds === [] ? null : $this->fees->plan($affiliation, ...$kinds);

            if ($impact instanceof FeeImpact) {
                $impacts[] = $impact;
            }
        }

        if ($impacts === []) {
            return;
        }

        if ($agreed !== FeeImpact::fingerprint($impacts)) {
            throw new FeesWouldChange($impacts);
        }

        $this->fees->write($impacts, $author);
    }

    /** @return list<TransferKind> the deductions that hang on what changed */
    private function touched(Affiliation $affiliation): array
    {
        return match (true) {
            ! $this->modules->enabled(Module::Finance) => [],
            $affiliation->isDirty('entrance_date') => [TransferKind::EntranceFee, TransferKind::MemberFee],
            $affiliation->isDirty(['entrance_fee', 'debt_payment_rate']) => [TransferKind::EntranceFee],
            default => [],
        };
    }
}
