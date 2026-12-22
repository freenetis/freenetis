<?php

declare(strict_types=1);

namespace App\Domain\Fees\Actions;

use App\Domain\Fees\Deduction;
use App\Domain\Fees\DeductionDays;
use App\Domain\Fees\DeductionSchedule;
use App\Domain\Fees\FeeChange;
use App\Domain\Fees\FeeImpact;
use App\Domain\Fees\Queries\FeesOfAffiliation;
use App\Exceptions\Conflict;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Transfer;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deductions follow the entrance date, the entrance fee, its instalment and the fees of the affiliation. Legacy
 * deletes all of a member and writes them again; here a deduction of the same day, amount and account stands.
 */
final readonly class RecalculateFees
{
    public function __construct(private FeesOfAffiliation $fees, private Settings $settings, private LogRecalculation $log) {}

    /**
     * What the affiliation as it is now, saved or not, does to its deductions of the kinds; null when nothing
     * changes. Asked in the transaction that writes it: the account stays locked until its end.
     */
    public function plan(Affiliation $affiliation, TransferKind ...$kinds): ?FeeImpact
    {
        $account = $affiliation->creditAccount()->first();

        if (! $account instanceof Account) {
            return null;
        }

        $account = Account::query()->lockForUpdate()->findOrFail($account->id);
        $changes = [];

        foreach ($kinds as $kind) {
            $change = $this->change($affiliation, $account, $kind);

            if ($change instanceof FeeChange) {
                $changes[] = $change;
            }
        }

        if ($changes === []) {
            return null;
        }

        $after = array_reduce(
            $changes,
            static fn (string $balance, FeeChange $change): string => bcsub(bcadd($balance, $change->removedAmount(), 2), $change->addedAmount(), 2),
            $this->balance($account->id),
        );

        return new FeeImpact($affiliation, $account, $changes, $this->money($account->balance), $after);
    }

    /**
     * Every account is locked before the first deduction names one: two writers would otherwise wait for each other.
     *
     * @param  list<FeeImpact>  $impacts
     */
    public function write(array $impacts, ?int $author): void
    {
        $accounts = Account::query()
            ->whereKey(array_unique(array_merge(...array_map(static fn (FeeImpact $impact): array => $impact->accounts(), $impacts))))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($impacts as $impact) {
            foreach ($impact->changes as $change) {
                $this->book($impact->account, $change, $author);
            }

            $this->log->write($impact);
        }

        foreach ($accounts as $account) {
            $account->update(['balance' => $this->balance($account->id)]);
        }
    }

    private function book(Account $account, FeeChange $change, ?int $author): void
    {
        Transfer::query()->whereKey(array_map(static fn (Transfer $transfer): int => $transfer->id, $change->removed))->delete();

        foreach ($change->added as $deduction) {
            Transfer::query()->create([
                'operator_id' => $account->operator_id,
                'origin_id' => $account->id,
                'destination_id' => $change->destination,
                'user_id' => $author,
                'type' => $change->kind,
                'datetime' => CarbonImmutable::parse($deduction->day),
                'creation_datetime' => now(),
                'text' => $deduction->text,
                'amount' => $deduction->amount,
            ]);
        }
    }

    private function change(Affiliation $affiliation, Account $account, TransferKind $kind): ?FeeChange
    {
        $stored = $account->outgoingTransfers()->where('type', $kind)->orderBy('datetime')->orderBy('id')->get();
        $due = $this->due($affiliation, $kind);
        $destination = $due === [] ? 0 : $this->destination($affiliation, $kind);
        [$removed, $added] = $this->difference($stored, $due, $destination);

        return $removed === [] && $added === [] ? null : new FeeChange($kind, $removed, $added, $destination);
    }

    /** @return list<Deduction> */
    private function due(Affiliation $affiliation, TransferKind $kind): array
    {
        $entered = $affiliation->entrance_date;

        if ($affiliation->isApplicant() || ! $entered instanceof CarbonInterface) {
            return [];
        }

        $schedule = new DeductionSchedule(new DeductionDays($this->settings->int('deduct_day')));
        $entered = CarbonImmutable::parse($entered->toDateString());
        $last = $this->lastDeducted($affiliation->operator_id, $kind);

        return $kind === TransferKind::EntranceFee
            ? $schedule->entrance($entered, $this->money($affiliation->entrance_fee), $this->money($affiliation->debt_payment_rate), $last)
            : $schedule->regular($entered, $this->leaving($affiliation), $this->fees->of($affiliation), $last);
    }

    private function leaving(Affiliation $affiliation): ?CarbonImmutable
    {
        return $affiliation->isFormer() && $affiliation->leaving_date !== null
            ? CarbonImmutable::parse($affiliation->leaving_date->toDateString())
            : null;
    }

    /** Up to which day the operator has deducted that kind of fee from anyone. */
    private function lastDeducted(int $operator, TransferKind $kind): ?CarbonImmutable
    {
        $last = Transfer::query()->where('operator_id', $operator)->where('type', $kind)->whereNotNull('datetime')->orderByDesc('datetime')->first()?->datetime;

        return $last instanceof CarbonInterface ? CarbonImmutable::parse($last->toDateString()) : null;
    }

    private function destination(Affiliation $affiliation, TransferKind $kind): int
    {
        $code = $kind === TransferKind::EntranceFee ? AccountAttribute::INFRASTRUCTURE : AccountAttribute::OPERATING;

        return Account::query()
            ->where('operator_id', $affiliation->operator_id)
            ->where('account_attribute_id', $code)
            ->orderBy('id')
            ->first()->id ?? throw new Conflict((string) __("fees.no_account.{$code}"));
    }

    /**
     * @param  Collection<int, Transfer>  $stored
     * @param  list<Deduction>  $due
     * @return array{list<Transfer>, list<Deduction>} the stored that go and the due that are missing
     */
    private function difference(Collection $stored, array $due, int $destination): array
    {
        $missing = [];

        foreach ($due as $deduction) {
            $missing["{$deduction->day}|{$deduction->amount}|{$destination}"][] = $deduction;
        }

        $removed = [];

        foreach ($stored as $transfer) {
            $key = "{$transfer->datetime?->toDateString()}|{$this->money($transfer->amount)}|{$transfer->destination_id}";

            if (($missing[$key] ?? []) === []) {
                $removed[] = $transfer;
            } else {
                array_shift($missing[$key]);
            }
        }

        return [$removed, array_merge(...array_values($missing))];
    }

    /** @return numeric-string what came to the account less what left it */
    private function balance(int $account): string
    {
        return bcsub(
            $this->money(Transfer::query()->where('destination_id', $account)->sum('amount')),
            $this->money(Transfer::query()->where('origin_id', $account)->sum('amount')),
            2,
        );
    }

    /** @return numeric-string */
    private function money(mixed $amount): string
    {
        return bcadd(is_numeric($amount) ? (string) $amount : '0', '0', 2);
    }
}
