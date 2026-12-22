<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\BankAccount;
use App\Models\BankAccountsAutomaticalDownload;
use App\Models\BankStatement;
use App\Models\BankTransfer;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Enums\ActivityRule;
use App\Models\Enums\BankAccountKind;
use App\Models\Enums\InvoiceDirection;
use App\Models\Enums\TransferKind;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Transfer;
use App\Models\User;
use App\Models\VariableSymbol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Money, booked the way the legacy app books it: a payment enters the bank account from the member fees account and is
 * then assigned to the member's credit account; a fee is deducted from the credit account to the operating account.
 */
class FinanceSeeder extends Seeder
{
    private const int MONTHS = 6;

    private const int FEE = 350;

    private const int ENTRANCE_FEE = 1000;

    /** @var list<string> */
    private const array DEBT_COMMENTS = [
        'Domluvený splátkový kalendář do konce roku.',
        'Dvakrát upomínán e-mailem, zatím bez reakce.',
        'Slíbil doplatit po výplatě.',
        'Dluh řeší správní rada, do rozhodnutí neodpojovat.',
    ];

    /** @var list<string> */
    private const array COMMENTS = [
        'Platí trvalým příkazem vždy pátého v měsíci.',
        'Platbu za červen poslal dvakrát, přeplatek ponechán na účtu.',
        'Platí čtvrtletně dopředu.',
        'Změnil banku, nové číslo účtu nahlásil.',
        'Příspěvky hradí zaměstnavatel.',
    ];

    private Operator $operator;

    private BankAccount $bankAccount;

    private Account $bank;

    private Account $fees;

    private Account $operating;

    private BankStatement $statement;

    public function run(): void
    {
        $this->operator = Operator::query()->where('member_id', OperatorSeeder::ASSOCIATION)->firstOrFail();
        $this->books();

        foreach ($this->operator->affiliations()->with('member')->orderBy('member_id')->get() as $index => $affiliation) {
            $account = $this->accountOf($affiliation, $index);

            if (! $affiliation->isApplicant()) {
                $this->transfers($account, $affiliation, $index);
            }
        }

        self::balances();
        $this->invoice();
    }

    /** A balance is what came to the account less what left it, as the legacy app recalculates it. */
    public static function balances(): void
    {
        DB::update(
            'update accounts set balance = '
            .'coalesce((select sum(amount) from transfers where destination_id = accounts.id), 0) - '
            .'coalesce((select sum(amount) from transfers where origin_id = accounts.id), 0)',
        );
    }

    /** The association's side: its bank account, the account that mirrors it, the member fees and the operating account. */
    private function books(): void
    {
        $bank = $this->bankAccount = BankAccount::factory()->createOne([
            'name' => 'Fio banka - běžný účet',
            'type' => BankAccountKind::Fio,
            'operator_id' => $this->operator->id,
            'member_id' => $this->operator->member_id,
            'account_nr' => '2600456789',
            'bank_nr' => '2010',
        ]);
        BankAccountsAutomaticalDownload::factory()->createOne(['bank_account_id' => $bank->id, 'type' => ActivityRule::Daily]);

        $this->statement = BankStatement::factory()->createOne([
            'bank_account_id' => $bank->id,
            'statement_number' => (int) now()->subMonth()->format('n'),
            'from' => now()->subMonth()->startOfMonth(),
            'to' => now()->subMonth()->endOfMonth(),
            'opening_balance' => '118450.00',
            'closing_balance' => '125800.00',
        ]);

        $this->bank = Account::factory()->createOne([
            'operator_id' => $this->operator->id,
            'member_id' => $this->operator->member_id,
            'account_attribute_id' => 221000,
            'name' => 'Fio banka - běžný účet',
            'balance' => '0.00',
        ]);
        $this->bank->bankAccounts()->attach($bank->id);

        $this->fees = Account::factory()->createOne([
            'operator_id' => $this->operator->id,
            'member_id' => $this->operator->member_id,
            'account_attribute_id' => 684000,
            'name' => 'Přijaté členské příspěvky',
            'balance' => '0.00',
        ]);

        $this->operating = Account::factory()->createOne([
            'operator_id' => $this->operator->id,
            'member_id' => $this->operator->member_id,
            'account_attribute_id' => 221101,
            'name' => 'Provozní účet',
            'balance' => '0.00',
        ]);
    }

    private function accountOf(Affiliation $affiliation, int $index): Account
    {
        $thread = CommentsThread::factory()->createOne(['type' => 'account']);

        $account = Account::factory()->createOne([
            'member_id' => $affiliation->member_id,
            'affiliation_id' => $affiliation->id,
            'account_attribute_id' => AccountAttribute::CREDIT,
            'name' => (string) $affiliation->member?->name,
            'balance' => '0.00',
            'comments_thread_id' => $thread->id,
        ]);

        VariableSymbol::factory()->createOne([
            'account_id' => $account->id,
            'variable_symbol' => sprintf('26%04d', $affiliation->member_id),
        ]);

        if ($this->owes($index) || $index % 5 === 0) {
            $texts = $this->owes($index) ? self::DEBT_COMMENTS : self::COMMENTS;

            Comment::factory()->createOne([
                'comments_thread_id' => $thread->id,
                'user_id' => User::query()->where('member_id', OperatorSeeder::ASSOCIATION)->value('id'),
                'text' => $texts[intdiv($index, 5) % count($texts)],
                'datetime' => now()->subDays(10 + $index),
            ]);
        }

        return $account;
    }

    /** Every sixth member stopped paying, so that there is a former member with a debt among them. */
    private function owes(int $index): bool
    {
        return $index % 6 === 3;
    }

    /** The entrance fee and the last months of payments and fees. */
    private function transfers(Account $account, Affiliation $affiliation, int $index): void
    {
        $member = $affiliation->member()->firstOrFail();
        $entered = Carbon::parse($affiliation->entrance_date ?? now()->subYears(3));
        $counter = BankAccount::factory()->createOne(['name' => (string) $member->name, 'member_id' => $member->id]);

        $this->payment($account, $member, $counter, self::ENTRANCE_FEE + (1 + $index % 4) * self::FEE, $entered->copy()->addDays(2));
        $this->fee($account, $member, TransferKind::EntranceFee, self::ENTRANCE_FEE, 'Vstupní příspěvek', $entered->copy()->addDays(3));

        foreach (range(self::MONTHS, 1) as $ago) {
            $month = now()->subMonths($ago)->startOfMonth();

            if ($this->paused($affiliation, $month)) {
                continue;
            }

            if (! $this->owes($index)) {
                $this->payment($account, $member, $counter, self::FEE, $month->copy()->addDays(4 + $index % 9), $ago === 1);
            }

            $this->fee($account, $member, TransferKind::MemberFee, self::FEE, 'Členský příspěvek '.$month->format('m/Y'), $month->copy()->addDays(14));
        }
    }

    /** A deduction from the member's credit to the operating account (`Account_attribute_Model::OPERATING`). */
    private function fee(Account $account, Member $member, TransferKind $kind, int $amount, string $text, Carbon $when): void
    {
        Transfer::factory()->createOne([
            'origin_id' => $account->id,
            'destination_id' => $this->operating->id,
            'member_id' => $member->id,
            'type' => $kind,
            'amount' => $amount,
            'text' => $text,
            'datetime' => $when,
            'creation_datetime' => $when,
        ]);
    }

    /** No fee is due once the member left or while their membership is interrupted. */
    private function paused(Affiliation $affiliation, Carbon $month): bool
    {
        if ($affiliation->leaving_date !== null && $month->greaterThan($affiliation->leaving_date)) {
            return true;
        }

        return $affiliation->membersFees()
            ->whereRelation('fee', 'special_type_id', CatalogueSeeder::INTERRUPT_FEE)
            ->whereDate('activation_date', '<=', $month->copy()->endOfMonth())
            ->whereDate('deactivation_date', '>=', $month)
            ->exists();
    }

    /**
     * A payment under the member's variable symbol: member fees to the bank with the row of the statement, then the
     * bank to the member's credit as the assignment that follows it.
     */
    private function payment(Account $account, Member $member, BankAccount $counter, int $amount, Carbon $when, bool $onStatement = false): void
    {
        $received = Transfer::factory()->createOne([
            'origin_id' => $this->fees->id,
            'destination_id' => $this->bank->id,
            'member_id' => $member->id,
            'type' => null,
            'amount' => $amount,
            'text' => 'Členský příspěvek',
            'datetime' => $when,
            'creation_datetime' => $when,
        ]);

        BankTransfer::factory()->createOne([
            'transfer_id' => $received->id,
            'origin_id' => $counter->id,
            'destination_id' => $this->bankAccount->id,
            'bank_statement_id' => $onStatement ? $this->statement->id : null,
            'variable_symbol' => (int) sprintf('26%04d', $member->id),
            'comment' => (string) $member->name,
        ]);

        Transfer::factory()->createOne([
            'origin_id' => $this->bank->id,
            'destination_id' => $account->id,
            'previous_transfer_id' => $received->id,
            'member_id' => $member->id,
            'type' => null,
            'amount' => $amount,
            'text' => 'Přiřazení platby',
            'datetime' => $when,
            'creation_datetime' => $when,
        ]);
    }

    /** An invoice the association received for material. */
    private function invoice(): void
    {
        $invoice = Invoice::factory()->createOne([
            'operator_id' => $this->operator->id,
            'partner_company' => 'Elektro Šustek s.r.o.',
            'invoice_type' => InvoiceDirection::Received,
            'vat' => true,
            'note' => 'Materiál na rozšíření optiky',
        ]);

        foreach ([
            ['Kabel UTP Cat5e venkovní, 1 m', 'ZB-2001', 305, 9.5],
            ['Konektor RJ45', 'ZB-2002', 100, 3.0],
            ['Router MikroTik hAP ac²', 'ZB-1001', 4, 1490.0],
        ] as [$name, $code, $quantity, $price]) {
            InvoiceItem::factory()->createOne([
                'invoice_id' => $invoice->id,
                'name' => $name,
                'code' => $code,
                'quantity' => $quantity,
                'price' => $price,
                'service' => false,
            ]);
        }
    }
}
