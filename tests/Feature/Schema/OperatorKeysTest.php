<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Sequence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The database itself lets nothing of one operator refer to a record of another. */
class OperatorKeysTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, string}> table, its column and the key that guards it */
    public static function references(): array
    {
        return [
            'a variable symbol of an account' => ['variable_symbols', 'account_id', 'variable_symbols_account_id_same_operator'],
            'a fee of a membership' => ['members_fees', 'fee_id', 'members_fees_fee_id_same_operator'],
            'a default fee' => ['operator_default_fees', 'fee_id', 'operator_default_fees_fee_id_same_operator'],
            'a transfer from an account' => ['transfers', 'origin_id', 'transfers_origin_id_same_operator'],
            'a transfer to an account' => ['transfers', 'destination_id', 'transfers_destination_id_same_operator'],
            'a membership of a fee' => ['members_fees', 'affiliation_id', 'members_fees_affiliation_id_same_operator'],
            'the number of an invoice' => ['invoices', 'sequence_id', 'invoices_sequence_id_same_operator'],
            'a transfer of a membership from' => ['membership_transfers', 'from_affiliation_id', 'membership_transfers_from_affiliation_id_same_operator'],
            'a transfer of a membership to' => ['membership_transfers', 'to_affiliation_id', 'membership_transfers_to_affiliation_id_same_operator'],
            'the number of an affiliation' => ['affiliations', 'sequence_id', 'affiliations_sequence_id_same_operator'],
        ];
    }

    #[DataProvider('references')]
    public function test_a_reference_to_a_record_of_another_operator_is_refused(string $table, string $column, string $key): void
    {
        $ours = Operator::factory()->createOne();
        $theirs = Operator::factory()->createOne();

        $this->insert($table, $column, $ours, $ours);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($key);

        $this->insert($table, $column, $ours, $theirs);
    }

    public function test_an_account_hangs_only_on_an_affiliation_of_its_own_member(): void
    {
        $affiliation = Affiliation::factory()->createOne();
        $other = Affiliation::factory()->createOne(['operator_id' => $affiliation->operator_id]);
        $account = Account::factory()->createOne([
            'operator_id' => $affiliation->operator_id,
            'member_id' => $affiliation->member_id,
            'affiliation_id' => $affiliation->id,
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('accounts_affiliation_id_same_member');

        DB::table('accounts')->where('id', $account->id)->update(['affiliation_id' => $other->id]);
    }

    /** The old version renames the account of a former member and deletes the member at once. */
    public function test_a_member_is_deleted_in_the_transaction_that_wrote_their_account(): void
    {
        $affiliation = Affiliation::factory()->createOne();
        $account = Account::factory()->createOne([
            'operator_id' => $affiliation->operator_id,
            'member_id' => $affiliation->member_id,
            'affiliation_id' => $affiliation->id,
        ]);

        DB::table('members')->where('id', $affiliation->member_id)->delete();
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'member_id' => null, 'affiliation_id' => null]);
    }

    public function test_only_the_sequence_of_keys_belongs_to_no_operator(): void
    {
        $sequence = Sequence::factory()->createOne(['operator_id' => Operator::factory()->createOne()->id, 'type' => 1]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('sequences_operator_id_check');

        DB::table('sequences')->where('id', $sequence->id)->update(['operator_id' => null]);
    }

    public function test_the_migration_is_not_taken_back_over_several_operators(): void
    {
        Operator::factory()->count(2)->create();
        $migration = require database_path('migrations/2026_12_22_110200_a_member_no_longer_carries_the_membership.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $this->assertTrue(method_exists($migration, 'down'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('several operators');

        $migration->down();
    }

    private function insert(string $table, string $column, Operator $operator, Operator $of): void
    {
        $referred = match ($column) {
            'fee_id' => Fee::factory()->createOne(['operator_id' => $of->id])->id,
            'affiliation_id', 'from_affiliation_id', 'to_affiliation_id' => $this->affiliation($of),
            'sequence_id' => Sequence::factory()->createOne(['operator_id' => $of->id, 'type' => 1])->id,
            default => Account::factory()->createOne(['operator_id' => $of->id])->id,
        };
        $day = now()->toDateString();

        // What the row needs besides the asked column is of the operator itself.
        DB::table($table)->insert([...match ($table) {
            'variable_symbols' => ['variable_symbol' => (string) $referred],
            'members_fees' => [
                'affiliation_id' => $this->affiliation($operator),
                'fee_id' => Fee::factory()->createOne(['operator_id' => $operator->id])->id,
                'activation_date' => $day,
                'comment' => '',
            ],
            'operator_default_fees' => ['activation_date' => $day, 'comment' => ''],
            'affiliations' => ['member_id' => Member::factory()->createOne()->id],
            'membership_transfers' => ['from_affiliation_id' => $this->affiliation($operator), 'to_affiliation_id' => $this->affiliation($operator)],
            'invoices' => array_diff_key(
                Invoice::factory()->makeOne(['operator_id' => $operator->id, 'sequence_id' => null])->getAttributes(),
                ['id' => true],
            ),
            default => ['datetime' => now(), 'amount' => 1, 'type' => 1],
        }, 'tenant_id' => $this->tenant->id, 'operator_id' => $operator->id, $column => $referred]);
    }

    private function affiliation(Operator $operator): int
    {
        return Affiliation::factory()->createOne(['operator_id' => $operator->id])->id;
    }
}
