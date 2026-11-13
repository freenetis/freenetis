<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\LegacyTestDatabase;
use Tests\TestCase;

/**
 * Kontroly, které znají doménu: zůstatky (N2), kódování (N12), osy GPS
 * (9.1, P0-18) a soubory (N4).
 */
class DomainChecksTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
    }

    public function test_a_balance_that_does_not_match_its_transfers_blocks(): void
    {
        $this->accountsAndTransfers();
        $this->legacyRows('accounts', [['id' => 1, 'balance' => 100.0], ['id' => 2, 'balance' => -60.0]]);
        $this->legacyRows('transfers', [['id' => 1, 'origin_id' => 2, 'destination_id' => 1, 'amount' => 100.0]]);

        $drift = $this->only('money.balance_drift');

        $this->assertSame(Severity::Blocker, $drift->severity);
        $this->assertSame([2], $drift->sample);
    }

    public function test_balances_that_match_their_transfers_say_nothing(): void
    {
        $this->accountsAndTransfers();
        $this->legacyRows('accounts', [['id' => 1, 'balance' => 100.0], ['id' => 2, 'balance' => -100.0]]);
        $this->legacyRows('transfers', [['id' => 1, 'origin_id' => 2, 'destination_id' => 1, 'amount' => 100.0]]);

        $this->assertSame([], $this->found('money.balance_drift'));
    }

    /**
     * Rozdíl, který udělá až zaokrouhlení převodu, se pozná předem.
     *
     * Dva převody po 55,295999 dají po zaokrouhlení 110,60, zůstatek
     * 110,591998 se zaokrouhlí na 110,59 — ve starých datech rozdíl není
     * a bez rozhodnutí správce by se neohlásil ani nepřepočítal.
     */
    public function test_a_drift_the_rounding_of_the_conversion_makes_blocks_too(): void
    {
        $this->accountsAndTransfers();
        $this->legacyRows('accounts', [['id' => 1, 'balance' => 110.591998], ['id' => 2, 'balance' => -110.591998]]);
        $this->legacyRows('transfers', [
            ['id' => 1, 'origin_id' => 2, 'destination_id' => 1, 'amount' => 55.295999],
            ['id' => 2, 'origin_id' => 2, 'destination_id' => 1, 'amount' => 55.295999],
        ]);

        $this->assertSame([1, 2], $this->only('money.balance_drift')->sample);
    }

    public function test_a_one_sided_transfer_is_counted_not_blocked(): void
    {
        $this->accountsAndTransfers();
        $this->legacyRows('accounts', [['id' => 1, 'balance' => 50.0]]);
        $this->legacyRows('transfers', [['id' => 7, 'origin_id' => null, 'destination_id' => 1, 'amount' => 50.0]]);

        $this->assertSame([7], $this->only('money.one_sided')->sample);
        $this->assertSame([], $this->found('money.balance_drift'));
    }

    public function test_text_encoded_twice_is_flagged(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, name varchar(255))');
        $this->legacyRows('probe', [
            ['id' => 1, 'name' => 'Šimek'],
            ['id' => 2, 'name' => 'Å imek Å¡'],
            // `č` dvakrát zakódované: druhý bajt je řídicí U+008D.
            ['id' => 3, 'name' => "Ä\u{8D}ern\u{fd}"],
            // Německé jméno není dvojí zakódování, i když „Ä" obsahuje.
            ['id' => 4, 'name' => 'Käse'],
        ]);

        $this->assertSame([2, 3], $this->only('text.double_encoded')->sample);
    }

    public function test_gps_points_are_sorted_into_what_converts_and_what_does_not(): void
    {
        $this->legacyTable('CREATE TABLE address_points (id int NOT NULL PRIMARY KEY, gps point NULL)');
        DB::connection('legacy')->insert('INSERT INTO address_points VALUES
            (1, POINT(49.082983, 17.885947)), (2, POINT(0, 0)), (3, POINT(498911.36, 1177968.02)),
            (4, POINT(17.885947, 49.082983)), (5, NULL)');

        $this->assertSame([2], $this->only('gps.zero_point')->sample);
        $this->assertSame([3], $this->only('gps.not_wgs84')->sample);
        $this->assertSame([4], $this->only('gps.swapped')->sample);
        $this->assertSame(Severity::Blocker, $this->only('gps.swapped')->severity);
    }

    public function test_the_files_to_carry_are_counted_and_a_missing_checksum_is_flagged(): void
    {
        $this->legacyTable('CREATE TABLE files (id int NOT NULL PRIMARY KEY, path varchar(255) NOT NULL, size bigint NULL, hash binary(20) NULL)');
        $this->legacyRows('files', [['id' => 1, 'path' => 'a.jpg', 'size' => 2_000_000_000, 'hash' => str_repeat('a', 20)], ['id' => 2, 'path' => 'b.jpg', 'size' => 500, 'hash' => null]]);

        $this->assertSame(2, $this->only('files.inventory')->count);
        $this->assertSame([2], $this->only('files.without_hash')->sample);
    }

    private function accountsAndTransfers(): void
    {
        $this->legacyTable('CREATE TABLE accounts (id int NOT NULL PRIMARY KEY, balance double NULL)');
        $this->legacyTable('CREATE TABLE transfers (id int NOT NULL PRIMARY KEY, origin_id int NULL, destination_id int NULL, amount double NULL)');
    }

    /** @return list<Finding> */
    private function found(string $code): array
    {
        $report = app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none());

        return array_values(array_filter($report->findings, static fn (Finding $f): bool => $f->code === $code));
    }

    private function only(string $code): Finding
    {
        $found = $this->found($code);
        $this->assertCount(1, $found, "Čekal jsem právě jeden nález {$code}.");

        return $found[0];
    }
}
