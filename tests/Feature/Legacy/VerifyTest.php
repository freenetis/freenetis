<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\Protocol;
use App\Legacy\Import\StepResult;
use App\Legacy\Verify\Measurement;
use App\Legacy\Verify\Verifier;
use App\Models\Account;
use App\Models\Tenant;
use App\Models\Transfer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Verification after the conversion: the new database measured against the
 * legacy one.
 *
 * The import log says only how many rows the decisions were to drop;
 * everything else must match by itself, so that losses outside it show.
 */
class VerifyTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    private const string RECALCULATED = 'money.balance_drift accounts.balance (recalculate)';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
    }

    public function test_the_same_rows_on_both_sides_sit(): void
    {
        $this->probe([1, 2, 3], [1, 2, 3]);

        foreach ($this->measure() as $measurement) {
            $this->assertTrue($measurement->matches(), "{$measurement->subject} {$measurement->code} nesedí");
        }
    }

    public function test_a_row_of_another_tenant_is_a_difference(): void
    {
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
        $this->legacyRows('probe', [['id' => 1], ['id' => 2]]);
        $other = Tenant::factory()->createOne();
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tenant_id');
        });
        DB::table('probe')->insert([['id' => 1, 'tenant_id' => $this->tenant->id], ['id' => 2, 'tenant_id' => $other->id]]);

        $tenant = $this->measurement('tenant', 'probe');

        $this->assertFalse($tenant->matches());
        $this->assertSame(-1.0, $tenant->difference());
    }

    public function test_a_table_of_tenant_data_without_its_row_rules_is_a_difference(): void
    {
        $this->probe([1], [1]);
        $this->assertTrue($this->measurement('row_rules', 'tenants')->matches());

        DB::statement('ALTER TABLE vlans NO FORCE ROW LEVEL SECURITY');

        $this->assertSame(1.0, $this->measurement('row_rules', 'tenants')->difference());
    }

    public function test_a_row_that_did_not_arrive_is_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2]);

        $rows = $this->measurement('rows', 'probe');

        $this->assertFalse($rows->matches());
        $this->assertSame(-1.0, $rows->difference());
    }

    /**
     * As many rows are not yet the same rows: the sum of ids shows that one
     * was carried over instead of another.
     */
    public function test_the_same_count_of_other_rows_is_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2, 9]);

        $this->assertTrue($this->measurement('rows', 'probe')->matches());
        $this->assertFalse($this->measurement('ids', 'probe')->matches());
    }

    /** Rows dropped by the administrator's decision are subtracted from the expected count. */
    public function test_rows_a_decision_dropped_are_not_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2]);
        $this->protocol([new StepResult('probe', 3, 2, ['value.required_null probe.note (delete-rows)' => 1], 0.1)]);

        $this->assertTrue($this->measurement('rows', 'probe')->matches());
        $this->assertFalse($this->measurement('ids', 'probe')->measured());
    }

    /** Without the log there is no telling what was to be dropped, and it says so. */
    public function test_without_the_protocol_it_says_so(): void
    {
        $this->probe([1, 2, 3], [1, 2, 3]);

        $this->assertNotNull($this->measurement('rows', 'probe')->note);
    }

    /**
     * The legacy app keeps amounts in `double` and the conversion rounds them
     * per row, so the legacy side is summed rounded too, to compare what the
     * conversion really does.
     */
    public function test_money_adds_up_to_the_haler(): void
    {
        $this->money(['55.295999', '55.295999'], ['55.30', '55.30']);

        $this->assertTrue($this->measurement('money', 'transfers.amount')->matches());
    }

    public function test_a_haler_missing_from_a_transfer_is_a_difference(): void
    {
        $this->money(['100.00', '50.00'], ['100.00', '49.99']);

        $amounts = $this->measurement('money', 'transfers.amount');

        $this->assertFalse($amounts->matches());
        $this->assertSame(-0.01, round((float) $amounts->difference(), 2));
    }

    /** Recomputed balances must not differ from the sum of transfers by a single haléř. */
    public function test_a_recalculated_balance_that_drifts_is_a_difference(): void
    {
        $this->money(['100.00'], ['100.00'], targetBalance: 90.0);
        $this->protocol([new StepResult('accounts.balance', 1, 1, [self::RECALCULATED => 1], 0.1)]);

        $this->assertFalse($this->measurement('count', 'accounts.balance_drift')->matches());
    }

    /**
     * A balance that already differed in the legacy app may differ after the
     * conversion: the administrator decided to leave it.
     */
    public function test_a_balance_that_drifted_before_may_drift_afterwards(): void
    {
        $this->money(['100.00'], ['100.00'], legacyBalance: 90.0, targetBalance: 90.0);
        $this->protocol([new StepResult('accounts', 1, 1, [], 0.1), new StepResult('transfers', 1, 1, [], 0.1)]);

        $this->assertTrue($this->measurement('count', 'accounts.balance_drift')->matches());
    }

    /** After a recomputation not even a balance that differed before may differ. */
    public function test_a_recalculated_balance_answers_for_itself_not_for_the_old_one(): void
    {
        $this->money(['100.00'], ['100.00'], legacyBalance: 90.0);
        $this->protocol([new StepResult('accounts.balance', 1, 1, [self::RECALCULATED => 1], 0.1)]);

        $drift = $this->measurement('count', 'accounts.balance_drift');

        $this->assertSame(0.0, $drift->expected);
        $this->assertTrue($drift->matches());
    }

    /** Deleted transfers shift the sum the balance would be measured against. */
    public function test_a_drift_is_not_measured_after_transfers_were_deleted(): void
    {
        $this->money(['100.00', '50.00'], ['100.00']);
        $this->protocol([new StepResult('transfers', 2, 1, [], 0.1), new StepResult('accounts', 1, 1, [], 0.1)]);

        $this->assertFalse($this->measurement('count', 'accounts.balance_drift')->measured());
    }

    /**
     * The import rounds half a haléř up (PHP `round`) while MySQL's `ROUND`
     * goes to even; the check must count as the import does or it reports a
     * deviation where the conversion did exactly right.
     */
    public function test_a_half_haler_is_rounded_the_way_the_import_rounds_it(): void
    {
        $this->money(['1.005'], ['1.01']);

        $this->assertTrue($this->measurement('money', 'transfers.amount')->matches());
    }

    /** A target without the legacy tables is not a match but a question about the connection. */
    public function test_a_target_without_the_old_tables_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        $this->measure();
    }

    public function test_the_command_passes_when_the_databases_agree(): void
    {
        $this->probe([1, 2, 3], [1, 2, 3]);

        $this->verify()->expectsOutputToContain('Sedí')->assertSuccessful();
    }

    /** A deviation must not be overlooked: the command ends with an error. */
    public function test_the_command_fails_on_a_difference_and_writes_it_down(): void
    {
        $this->probe([1, 2, 3], [1, 2]);
        $directory = dirname(Config::string('freenetis.legacy_protocol'));
        mkdir($directory, 0o750, true);
        $json = $directory.'/verify.json';

        $this->verify(['--json' => $json])->assertFailed();

        $measurements = json_decode((string) file_get_contents($json), true);

        $this->assertIsArray($measurements);
        $this->assertNotEmpty(array_filter(
            is_array($measurements['measurements'] ?? null) ? $measurements['measurements'] : [],
            static fn (mixed $measurement): bool => is_array($measurement) && $measurement['matches'] === false,
        ));
    }

    /** A broken log is a reason to stop, not a stack trace. */
    public function test_a_broken_protocol_is_refused(): void
    {
        $this->probe([1], [1]);
        $path = Config::string('freenetis.legacy_protocol');
        mkdir(dirname($path), 0o750, true);
        file_put_contents($path, 'tohle není json {');

        $this->verify()->expectsOutputToContain('nejde přečíst')->assertFailed();
    }

    /** A typo in the path would otherwise look like a conversion that deleted nothing. */
    public function test_a_protocol_that_is_not_there_is_refused(): void
    {
        $this->probe([1], [1]);

        $this->verify(['--protocol' => '/tmp/freenetis-protokol-co-neni.json'])->assertFailed();
    }

    /** The measured values are printed even when they cannot be written. */
    public function test_the_numbers_are_printed_even_when_they_cannot_be_written_down(): void
    {
        $this->probe([1, 2], [1]);

        $this->verify(['--json' => '/dev/null/verify.json'])
            ->expectsOutputToContain('probe')
            ->assertFailed();
    }

    /** @param  array<string, string>  $arguments */
    private function verify(array $arguments = []): PendingCommand
    {
        $pending = $this->artisan('freenetis:legacy:verify', $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    /** @return list<Measurement> */
    private function measure(): array
    {
        return app(Verifier::class)->run(Protocol::load(Config::string('freenetis.legacy_protocol')));
    }

    private function measurement(string $code, string $subject): Measurement
    {
        foreach ($this->measure() as $measurement) {
            if ($measurement->code === $code && $measurement->subject === $subject) {
                return $measurement;
            }
        }

        $this->fail("Kontrola neměřila {$code} u {$subject}.");
    }

    /** @param  list<StepResult>  $results */
    private function protocol(array $results): void
    {
        Protocol::save(Config::string('freenetis.legacy_protocol'), $results);
    }

    /**
     * @param  list<int>  $legacy
     * @param  list<int>  $target
     */
    private function probe(array $legacy, array $target): void
    {
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, note text NULL)');
        $this->legacyRows('probe', array_map(static fn (int $id): array => ['id' => $id, 'note' => 'a'], $legacy));

        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('note')->nullable();
        });
        DB::table('probe')->insert(array_map(static fn (int $id): array => ['id' => $id, 'note' => 'a'], $target));
    }

    /**
     * One account and the transfers to it: unrounded `double` in the legacy
     * database, what the conversion would write in the new one.
     *
     * @param  list<string>  $legacy  amounts in the legacy database
     * @param  list<string>  $target  amounts as the conversion wrote them
     */
    private function money(array $legacy, array $target, ?float $legacyBalance = null, ?float $targetBalance = null): void
    {
        $account = Account::factory()->createOne(['balance' => $targetBalance ?? array_sum(array_map(floatval(...), $target))]);

        foreach ($target as $amount) {
            Transfer::factory()->createOne(['destination_id' => $account->id, 'origin_id' => null, 'amount' => $amount]);
        }

        $this->legacyTable('CREATE TABLE accounts (id int NOT NULL PRIMARY KEY, balance double NULL)');
        $this->legacyTable('CREATE TABLE transfers (id int NOT NULL PRIMARY KEY, origin_id int NULL, destination_id int NULL, amount double NOT NULL)');

        $this->legacyRows('accounts', [['id' => $account->id, 'balance' => $legacyBalance ?? array_sum(array_map(floatval(...), $legacy))]]);
        $this->legacyRows('transfers', array_map(
            static fn (string $amount, int $index): array => [
                'id' => $index + 1,
                'origin_id' => null,
                'destination_id' => $account->id,
                'amount' => (float) $amount,
            ],
            $legacy,
            array_keys($legacy),
        ));
    }
}
