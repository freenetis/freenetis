<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * The conversion pairs the legacy database with the target schema by
 * name; nothing is renamed, and what has no place in the target is not
 * carried over.
 */
class SchemaMapTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
    }

    public function test_a_table_the_target_has_is_converted_and_one_it_does_not_stays_behind(): void
    {
        $this->legacyTable('CREATE TABLE vlans (id int(11) NOT NULL PRIMARY KEY, name varchar(254))');
        $this->legacyTable('CREATE TABLE iptv (id int(11) NOT NULL)');

        $map = app(SchemaMap::class);

        $this->assertContains('vlans', $map->convertedTables());
        $this->assertSame(['iptv'], $map->leftBehind());
    }

    public function test_columns_pair_by_name_and_one_the_target_dropped_is_not_carried(): void
    {
        $this->legacyTable('CREATE TABLE vlans (id int(11) NOT NULL PRIMARY KEY, name varchar(254), obsolete tinyint(1) NOT NULL)');

        $pairs = app(SchemaMap::class)->columns('vlans');

        $this->assertSame(['id', 'name'], array_map(static fn (ColumnPair $pair): string => $pair->name(), $pairs));
        $this->assertSame('int8', $pairs[0]->target->typeName);
        $this->assertSame('varchar(254)', $pairs[1]->legacy->columnType);
    }

    public function test_it_reads_the_schema_version_the_old_upgrades_left(): void
    {
        $this->legacySchemaVersion('1.2.0~alpha28');

        $this->assertSame('1.2.0~alpha28', app(SchemaMap::class)->legacy->schemaVersion());
    }

    public function test_it_refuses_any_database_but_a_test_one(): void
    {
        Config::set('database.connections.legacy.database', 'freenetis');

        $this->expectException(RuntimeException::class);

        $this->setUpLegacyDatabase();
    }

    /**
     * A production copy lies on the same server, so the cleanup must touch
     * nothing outside the test database: `getTableListing()` without a schema
     * returns the tables of all databases, and one version of the helper
     * deleted them.
     */
    public function test_cleaning_up_never_touches_another_database_on_the_server(): void
    {
        $legacy = DB::connection('legacy');
        $legacy->statement('CREATE DATABASE IF NOT EXISTS freenetis_neighbour_guard');
        $legacy->statement('CREATE TABLE IF NOT EXISTS freenetis_neighbour_guard.keep_me (id int)');

        try {
            $this->setUpLegacyDatabase();

            $this->assertSame(1, count($legacy->select(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = 'freenetis_neighbour_guard' AND table_name = 'keep_me'",
            )));
        } finally {
            $legacy->statement('DROP DATABASE freenetis_neighbour_guard');
        }
    }
}
