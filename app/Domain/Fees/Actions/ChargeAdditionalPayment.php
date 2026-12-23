<?php

declare(strict_types=1);

namespace App\Domain\Fees\Actions;

use App\Domain\Fees\Balances;
use App\Exceptions\Conflict;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Transfer;
use Carbon\CarbonImmutable;

/** Takes the payment for the time before the membership from the credit account. Runs in the transaction of its caller. */
final readonly class ChargeAdditionalPayment
{
    public function __construct(private Balances $balances) {}

    public function handle(Affiliation $affiliation, Account $credit, string $amount, ?int $author): void
    {
        $operating = Account::query()->where('operator_id', $affiliation->operator_id)
            ->where('account_attribute_id', AccountAttribute::OPERATING)->orderBy('id')->first()
            ?? throw new Conflict((string) __('fees.no_account.'.AccountAttribute::OPERATING));

        Transfer::query()->create([
            'operator_id' => $affiliation->operator_id,
            'origin_id' => $credit->id,
            'destination_id' => $operating->id,
            'user_id' => $author,
            'datetime' => CarbonImmutable::parse((string) $affiliation->entrance_date?->toDateString()),
            'creation_datetime' => now(),
            'text' => __('fees.additional'),
            'amount' => $amount,
        ]);

        $this->balances->store([$credit->id, $operating->id]);
    }
}
