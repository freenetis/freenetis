<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\Protocol;
use App\Legacy\Import\StepResult;
use App\Legacy\Verify\Measurement;
use App\Legacy\Verify\Verifier;
use App\Models\Account;
use App\Models\Transfer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\TestCase;

/**
 * Kontrola po převodu (F2b.5, 5.8).
 *
 * Měří se nová databáze proti staré. Protokol importu říká jen to, kolik
 * řádků se rozhodnutím zahodit mělo; všechno ostatní musí sedět samo,
 * aby se poznalo i to, co se ztratilo mimo něj.
 */
class VerifyTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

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

    public function test_a_row_that_did_not_arrive_is_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2]);

        $rows = $this->measurement('rows', 'probe');

        $this->assertFalse($rows->matches());
        $this->assertSame(-1.0, $rows->difference());
    }

    /**
     * Tolik řádků ještě neznamená tytéž řádky: součet identifikátorů
     * pozná, že se jeden přenesl místo druhého.
     */
    public function test_the_same_count_of_other_rows_is_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2, 9]);

        $this->assertTrue($this->measurement('rows', 'probe')->matches());
        $this->assertFalse($this->measurement('ids', 'probe')->matches());
    }

    /** Řádky, které rozhodnutí správce zahodilo, se od čekaného počtu odečtou. */
    public function test_rows_a_decision_dropped_are_not_a_difference(): void
    {
        $this->probe([1, 2, 3], [1, 2]);
        $this->protocol([new StepResult('probe', 3, 2, ['value.required_null probe.note (delete-rows)' => 1], 0.1)]);

        $this->assertTrue($this->measurement('rows', 'probe')->matches());
        $this->assertFalse($this->measurement('ids', 'probe')->measured());
    }

    /** Bez protokolu se nemá odkud dozvědět, co se zahodit mělo — a řekne to. */
    public function test_without_the_protocol_it_says_so(): void
    {
        $this->probe([1, 2, 3], [1, 2, 3]);

        $this->assertNotNull($this->measurement('rows', 'probe')->note);
    }

    /**
     * Stará verze drží částky v `double` a převod je zaokrouhluje po
     * řádcích, takže se i stará strana sčítá zaokrouhlená — jinak by se
     * porovnávalo něco jiného, než co převod dělá.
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

    /** Přepočítané zůstatky se nesmějí rozcházet se součtem převodů ani o haléř. */
    public function test_a_recalculated_balance_that_drifts_is_a_difference(): void
    {
        $this->money(['100.00'], ['100.00'], targetBalance: 90.0);
        $this->protocol([new StepResult('accounts.balance', 1, 1, [self::RECALCULATED => 1], 0.1)]);

        $this->assertFalse($this->measurement('count', 'accounts.balance_drift')->matches());
    }

    /**
     * Zůstatek, který se rozcházel už ve staré verzi, se po převodu
     * rozcházet smí — správce se rozhodl ho nechat být.
     */
    public function test_a_balance_that_drifted_before_may_drift_afterwards(): void
    {
        $this->money(['100.00'], ['100.00'], legacyBalance: 90.0, targetBalance: 90.0);
        $this->protocol([new StepResult('accounts', 1, 1, [], 0.1), new StepResult('transfers', 1, 1, [], 0.1)]);

        $this->assertTrue($this->measurement('count', 'accounts.balance_drift')->matches());
    }

    /** Po přepočtu se nesmí rozcházet ani ten, který se rozcházel dřív. */
    public function test_a_recalculated_balance_answers_for_itself_not_for_the_old_one(): void
    {
        $this->money(['100.00'], ['100.00'], legacyBalance: 90.0);
        $this->protocol([new StepResult('accounts.balance', 1, 1, [self::RECALCULATED => 1], 0.1)]);

        $drift = $this->measurement('count', 'accounts.balance_drift');

        $this->assertSame(0.0, $drift->expected);
        $this->assertTrue($drift->matches());
    }

    /** Smazané převody posunou součet, proti kterému by se zůstatek měřil. */
    public function test_a_drift_is_not_measured_after_transfers_were_deleted(): void
    {
        $this->money(['100.00', '50.00'], ['100.00']);
        $this->protocol([new StepResult('transfers', 2, 1, [], 0.1), new StepResult('accounts', 1, 1, [], 0.1)]);

        $this->assertFalse($this->measurement('count', 'accounts.balance_drift')->measured());
    }

    /**
     * Půlhaléř zaokrouhluje import nahoru (PHP `round`), zatímco `ROUND`
     * v MySQL k sudé číslici — kontrola musí počítat jako import, jinak
     * ohlásí odchylku tam, kde převod udělal přesně to, co má.
     */
    public function test_a_half_haler_is_rounded_the_way_the_import_rounds_it(): void
    {
        $this->money(['1.005'], ['1.01']);

        $this->assertTrue($this->measurement('money', 'transfers.amount')->matches());
    }

    /** Cíl bez tabulek staré verze není „sedí", ale otázka na připojení. */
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

    /** Odchylka se nesmí dát přehlédnout: příkaz skončí chybou. */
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

    /** Rozbitý protokol je důvod skončit, ne výpis zásobníku. */
    public function test_a_broken_protocol_is_refused(): void
    {
        $this->probe([1], [1]);
        $path = Config::string('freenetis.legacy_protocol');
        mkdir(dirname($path), 0o750, true);
        file_put_contents($path, 'tohle není json {');

        $this->verify()->expectsOutputToContain('nejde přečíst')->assertFailed();
    }

    /** Překlep v cestě by jinak vypadal jako převod, který nic nesmazal. */
    public function test_a_protocol_that_is_not_there_is_refused(): void
    {
        $this->probe([1], [1]);

        $this->verify(['--protocol' => '/tmp/freenetis-protokol-co-neni.json'])->assertFailed();
    }

    /** Naměřené hodnoty se vypíšou, i když se je nepodaří zapsat. */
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
     * Jeden účet a převody na něj: ve staré databázi nezaokrouhlené
     * `double`, v nové to, co by tam převod zapsal.
     *
     * @param  list<string>  $legacy  částky ve staré databázi
     * @param  list<string>  $target  částky, jak je zapsal převod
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
