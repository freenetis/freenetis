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
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/** Checks that know the domain: balances, encoding, GPS axes and files. */
class DomainChecksTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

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
     * A difference made only by the conversion's rounding is found beforehand.
     *
     * Two transfers of 55.295999 round to 110.60 while the balance 110.591998
     * rounds to 110.59; the legacy data show no difference, so it would be
     * neither reported nor recomputed.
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
            // A doubly encoded `č`: the second byte is the control character U+008D.
            ['id' => 3, 'name' => "Ä\u{8D}ern\u{fd}"],
            // A German name is not double encoding even though it contains "Ä".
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

    /** The new form takes 1–4094; legacy took any number that is not negative. */
    public function test_a_vlan_tag_802_1q_has_no_room_for_is_reported(): void
    {
        $this->legacyTable('CREATE TABLE vlans (id int NOT NULL PRIMARY KEY, name varchar(250) NULL, tag_802_1q int NULL, comment text NULL)');
        $this->legacyRows('vlans', [
            ['id' => 1, 'name' => 'Výchozí', 'tag_802_1q' => 1],
            ['id' => 2, 'name' => 'Nula', 'tag_802_1q' => 0],
            ['id' => 3, 'name' => 'Velký', 'tag_802_1q' => 5000],
            ['id' => 4, 'name' => 'Poslední', 'tag_802_1q' => 4094],
        ]);

        $finding = $this->only('vlan.tag_out_of_range');

        $this->assertSame(Severity::Warning, $finding->severity);
        $this->assertSame([2, 3], $finding->sample);
    }

    public function test_vlan_tags_within_the_range_say_nothing(): void
    {
        $this->legacyTable('CREATE TABLE vlans (id int NOT NULL PRIMARY KEY, name varchar(250) NULL, tag_802_1q int NULL, comment text NULL)');
        $this->legacyRows('vlans', [['id' => 1, 'name' => 'Výchozí', 'tag_802_1q' => 1], ['id' => 2, 'name' => 'Bez tagu', 'tag_802_1q' => null]]);

        $this->assertSame([], $this->found('vlan.tag_out_of_range'));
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
