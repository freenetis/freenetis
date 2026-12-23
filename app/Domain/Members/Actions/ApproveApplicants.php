<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\FeeImpact;
use App\Domain\Members\BulkApproval;
use App\Domain\Members\Queries\NextSequenceNumber;
use App\Exceptions\Conflict;
use App\Exceptions\FeesWouldChange;
use App\Models\Affiliation;
use App\Models\Sequence;
use App\Models\User;
use App\Support\Settings\Settings;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Legacy `members/approve_multiple_applicants`: each applicant is approved on their own, so one that cannot be leaves
 * the others. A dry run comes first, so the reader agrees to the money of all of them at once.
 */
final readonly class ApproveApplicants
{
    public function __construct(private ApproveApplicant $approve, private NextSequenceNumber $numbers, private Settings $settings) {}

    /**
     * @param  Collection<int, Affiliation>  $applicants  with their members
     * @param  array<string, mixed>  $values
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(Collection $applicants, array $values, ?string $agreed, User $author): BulkApproval
    {
        $impacts = $this->impacts($applicants, $values, $author);
        $all = array_merge(...array_values($impacts));

        if ($all !== [] && $agreed !== FeeImpact::fingerprint($all)) {
            throw new FeesWouldChange($all);
        }

        $approved = 0;
        $warnings = [];

        foreach ($applicants as $applicant) {
            $expected = isset($impacts[$applicant->id]) ? FeeImpact::fingerprint($impacts[$applicant->id]) : null;
            $answer = $this->attempt(fn (): bool => $this->one($applicant, $values, $expected, $author));
            $approved += is_bool($answer) ? 1 : 0;
            $reason = is_bool($answer) ? ($answer ? null : (string) __('members.messages.without_role')) : $answer;

            if ($reason !== null) {
                $warnings[] = ($applicant->member->name ?? '').': '.$reason;
            }
        }

        return new BulkApproval($approved, $applicants->count(), $warnings);
    }

    /**
     * @param  Collection<int, Affiliation>  $applicants
     * @param  array<string, mixed>  $values
     * @return array<int, non-empty-list<FeeImpact>>
     */
    private function impacts(Collection $applicants, array $values, User $author): array
    {
        $impacts = [];

        foreach ($applicants as $applicant) {
            DB::beginTransaction();

            try {
                $this->one($applicant, $values, null, $author);
            } catch (FeesWouldChange $change) {
                $impacts[$applicant->id] = $change->impacts;
            } catch (Conflict|UniqueConstraintViolationException) {
                // The same comes again when it is approved, and is told then.
            } finally {
                DB::rollBack();
                $this->settings->forget();
            }
        }

        return $impacts;
    }

    /** @param  array<string, mixed>  $values */
    private function one(Affiliation $applicant, array $values, ?string $agreed, User $author): bool
    {
        $sequence = Sequence::query()->where('operator_id', $applicant->operator_id)->find($values['sequence_id'] ?? null);

        if ($sequence instanceof Sequence) {
            $values['sequence_number'] = $this->numbers->of($sequence, $applicant) ?? throw new Conflict((string) __('members.sequence_exhausted'));
        }

        $values['generate_variable_symbol'] = $applicant->creditAccount()->whereHas('variableSymbols')->doesntExist();

        return $this->approve->handle($applicant, $values, $agreed, $author);
    }

    /** @param  Closure(): bool  $approval */
    private function attempt(Closure $approval): bool|string
    {
        try {
            return $approval();
        } catch (FeesWouldChange) {
            return (string) __('memberships.messages.fees_moved');
        } catch (Conflict $conflict) {
            return $conflict->getMessage();
        } catch (UniqueConstraintViolationException) {
            return (string) __('memberships.messages.taken_meanwhile');
        }
    }
}
