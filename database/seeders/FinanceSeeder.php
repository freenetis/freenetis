<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\BankAccount;
use App\Models\BankAccountsAutomaticalDownload;
use App\Models\BankStatement;
use App\Models\BankTransfer;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Enums\TransferKind;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Transfer;
use App\Models\User;
use App\Models\VariableSymbol;
use Illuminate\Database\Seeder;

/**
 * Peníze: účty členů, jejich zůstatky a doklady.
 *
 * Každý člen dostane kreditní účet s variabilním symbolem a pár převodů,
 * protože na nich stojí celý finanční blok detailu — zůstatek, zaplacený
 * vstupní příspěvek i komentáře u účtu.
 */
class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $bank = BankAccount::factory()->createOne();
        BankAccountsAutomaticalDownload::factory()->createOne(['bank_account_id' => $bank->id]);
        $statement = BankStatement::factory()->createOne(['bank_account_id' => $bank->id]);

        $operating = Account::factory()->createOne([
            'member_id' => Member::ASSOCIATION,
            'account_attribute_id' => AccountAttribute::query()->where('id', '!=', AccountAttribute::CREDIT)->value('id'),
            'name' => 'Provozní účet',
            'balance' => '125000.00',
        ]);
        $operating->bankAccounts()->attach($bank->id);

        foreach (Member::query()->orderBy('id')->get() as $index => $member) {
            $account = $this->accountOf($member, $index);
            $this->transfers($account, $operating, $statement, $index);
        }

        $invoice = Invoice::factory()->createOne();
        InvoiceItem::factory()->count(3)->create(['invoice_id' => $invoice->id]);
    }

    private function accountOf(Member $member, int $index): Account
    {
        $thread = CommentsThread::factory()->createOne(['type' => 'account']);

        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::CREDIT,
            'name' => (string) $member->name,
            // Část členů je v mínusu: bývalému členovi s dluhem se
            // nenabízí převod členství.
            'balance' => $index % 6 === 0 ? '-250.00' : (100 * $index).'.00',
            'comments_thread_id' => $thread->id,
        ]);

        Comment::factory()->createOne([
            'comments_thread_id' => $thread->id,
            'user_id' => User::query()->inRandomOrder()->value('id'),
            'text' => 'Platí pravidelně.',
        ]);

        VariableSymbol::factory()->createOne([
            'account_id' => $account->id,
            'variable_symbol' => str_pad((string) (900 + $member->id), 6, '0', STR_PAD_LEFT),
        ]);

        return $account;
    }

    private function transfers(Account $account, Account $operating, BankStatement $statement, int $index): void
    {
        $entrance = Transfer::factory()->createOne([
            'origin_id' => $account->id,
            'destination_id' => $operating->id,
            'type' => TransferKind::EntranceFee,
            'amount' => '1000.00',
            'user_id' => User::query()->inRandomOrder()->value('id'),
        ]);

        $payment = Transfer::factory()->createOne([
            'origin_id' => $operating->id,
            'destination_id' => $account->id,
            'type' => TransferKind::MemberFee,
            'amount' => '500.00',
            'previous_transfer_id' => $entrance->id,
        ]);

        if ($index % 4 !== 0) {
            return;
        }

        BankTransfer::factory()->createOne([
            'transfer_id' => $payment->id,
            'bank_statement_id' => $statement->id,
        ]);
    }
}
