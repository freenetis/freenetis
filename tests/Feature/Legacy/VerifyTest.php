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
        $this->money(['100.00'], ['100.00']);
        DB::table('accounts')->update(['balance' => 90]);
        $this->protocol([new StepResult('accounts.balance', 1, 1, [], 0.1)]);

        $this->assertFalse($this->measurement('money', 'accounts.balance_drift')->matches());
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
     * @param  list<string>  $legacy
     * @param  list<string>  $target
     */
    private function money(array $legacy, array $target): void
    {
        $account = Account::factory()->createOne(['balance' => array_sum(array_map(floatval(...), $target))]);

        foreach ($target as $amount) {
            Transfer::factory()->createOne(['destination_id' => $account->id, 'origin_id' => null, 'amount' => $amount]);
        }

        $this->legacyTable('CREATE TABLE accounts (id int NOT NULL PRIMARY KEY, balance double NULL)');
        $this->legacyTable('CREATE TABLE transfers (id int NOT NULL PRIMARY KEY, origin_id int NULL, destination_id int NULL, amount double NOT NULL)');

        $this->legacyRows('accounts', [['id' => $account->id, 'balance' => array_sum(array_map(floatval(...), $legacy))]]);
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
