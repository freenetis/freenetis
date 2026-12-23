<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Fees\Actions\AgreeOnFees;
use App\Domain\Fees\Actions\ChargeAdditionalPayment;
use App\Domain\Fees\Actions\RecalculateFees;
use App\Domain\Members\Events\ApplicantApproved;
use App\Domain\Members\VariableSymbols\GenerateSymbol;
use App\Domain\Members\VariableSymbols\SymbolGenerator;
use App\Exceptions\Conflict;
use App\Exceptions\FeesWouldChange;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Support\Facades\DB;

/** Legacy `members/approve_applicant`. */
final readonly class ApproveApplicant
{
    /** @var list<string> */
    private const array COLUMNS = ['entrance_date', 'sequence_id', 'sequence_number', 'registration'];

    public function __construct(
        private LockMembership $membership,
        private OpenCreditAccount $accounts,
        private GenerateSymbol $symbols,
        private GiveMemberRole $roles,
        private RecalculateFees $fees,
        private AgreeOnFees $agreement,
        private ChargeAdditionalPayment $payment,
        private Modules $modules,
    ) {}

    /**
     * @param  array<string, mixed>  $values  what the form held
     * @return bool whether the main user has got a role
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(Affiliation $affiliation, array $values, ?string $agreed, User $author): bool
    {
        return DB::transaction(function () use ($affiliation, $values, $agreed, $author): bool {
            [$member, $affiliation] = $this->membership->handle($affiliation);

            if (! $affiliation->isApplicant()) {
                throw new Conflict((string) __('memberships.messages.not_applicant'));
            }

            $user = $member->mainUser()->first() ?? throw new Conflict((string) __('memberships.messages.no_main_user'));
            $affiliation->update([...array_intersect_key($values, array_flip(self::COLUMNS)), 'type' => Affiliation::REGULAR]);
            $member->update(['locked' => false, ...array_intersect_key($values, ['comment' => true])]);

            if ($this->modules->enabled(Module::Finance)) {
                $this->settle($member, $affiliation, $values, $agreed, $author);
            }

            ApplicantApproved::dispatch($affiliation);

            return $this->roles->handle($user, $member->tenant_id);
        });
    }

    /** @param  array<string, mixed>  $values */
    private function settle(Member $member, Affiliation $affiliation, array $values, ?string $agreed, User $author): void
    {
        $account = $this->accounts->handle($affiliation, $member->name);
        $this->giveSymbol($member, $account, $values);
        $this->agreement->handle([$this->fees->plan($affiliation, TransferKind::EntranceFee, TransferKind::MemberFee)], $agreed, $author->id);
        $payment = $values['additional_payment'] ?? null;

        if (($values['allow_additional_payment'] ?? false) && is_numeric($payment) && bccomp((string) $payment, '0', 2) > 0) {
            $this->payment->handle($affiliation, $account, (string) $payment, $author->id);
        }
    }

    /** @param  array<string, mixed>  $values */
    private function giveSymbol(Member $member, Account $account, array $values): void
    {
        $typed = $values['variable_symbol'] ?? null;
        $generator = ($values['generate_variable_symbol'] ?? false) ? $this->symbols->generator() : null;
        $symbol = $generator instanceof SymbolGenerator
            ? $this->symbols->handle($generator, $member, $account->operator_id, $account->id)
            : (is_scalar($typed) ? (string) $typed : '');

        if ($symbol !== '') {
            $account->variableSymbols()->firstOrCreate(['variable_symbol' => $symbol]);
        }
    }
}
