<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_only_the_sequence_of_keys_belongs_to_no_operator(): void
    {
        $sequence = Sequence::factory()->createOne(['operator_id' => Operator::factory()->createOne()->id, 'type' => 1]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('sequences_operator_id_check');

        DB::table('sequences')->where('id', $sequence->id)->update(['operator_id' => null]);
    }

    private function insert(string $table, string $column, Operator $operator, Operator $of): void
    {
        $referred = match ($column) {
            'fee_id' => Fee::factory()->createOne(['operator_id' => $of->id])->id,
            'sequence_id' => Sequence::factory()->createOne(['operator_id' => $of->id, 'type' => 1])->id,
            default => Account::factory()->createOne(['operator_id' => $of->id])->id,
        };
        $day = now()->toDateString();

        DB::table($table)->insert(['tenant_id' => $this->tenant->id, 'operator_id' => $operator->id, $column => $referred, ...match ($table) {
            'variable_symbols' => ['variable_symbol' => (string) $referred],
            'members_fees' => ['affiliation_id' => Affiliation::factory()->createOne(['operator_id' => $operator->id])->id, 'activation_date' => $day, 'comment' => ''],
            'operator_default_fees' => ['activation_date' => $day, 'comment' => ''],
            'affiliations' => ['member_id' => Member::factory()->createOne()->id],
            default => ['datetime' => now(), 'amount' => 1, 'type' => 1],
        }]);
    }
}
