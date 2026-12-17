<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use PHPUnit\Framework\TestCase;

/**
 * The conversion lock and the legacy branch in the repository must name the
 * same version.
 *
 * "alpha29 is the last" did not hold: `alpha30` and `alpha31` came a day or
 * two after the schema snapshot. So this fails as soon as the legacy app
 * adds a `db_upgrades` file, which must be read and decided on before the
 * lock is raised.
 */
class SchemaVersionLockTest extends TestCase
{
    public function test_the_lock_names_the_newest_upgrade_of_the_old_series(): void
    {
        $this->assertSame(SchemaVersionCheck::EXPECTED, $this->newestUpgrade());
    }

    /** `DatabaseInitService` writes `db_schema_version` from this constant. */
    public function test_the_old_application_in_the_repository_is_at_the_locked_version(): void
    {
        $version = file_get_contents($this->legacyPath().'/version.php');

        if ($version === false) {
            $this->markTestSkipped('Stará aplikace v repu není.');
        }

        preg_match("/define\('FREENETIS_VERSION', '([^']+)'\)/", $version, $found);

        $this->assertSame(SchemaVersionCheck::EXPECTED, $found[1] ?? null);
    }

    /**
     * The dev stack starts from the seed, not from upgrades, and must be on
     * the lock too; otherwise the conversion refuses its own development
     * database.
     */
    public function test_the_development_seed_is_at_the_locked_version(): void
    {
        $seed = @file_get_contents($this->legacyPath().'/docker/init.sql');

        if ($seed === false) {
            $this->markTestSkipped('Seed vývojové databáze v repu není.');
        }

        $this->assertStringContainsString("('db_schema_version','".SchemaVersionCheck::EXPECTED."')", $seed);
    }

    /** The highest `db_upgrades` the legacy branch in the repository has. */
    private function newestUpgrade(): string
    {
        $files = glob($this->legacyPath().'/db_upgrades/upgrade_*.php');

        if ($files === false || $files === []) {
            $this->markTestSkipped('Upgrady staré verze v repu nejsou.');
        }

        $newest = '';

        foreach ($files as $path) {
            $version = substr(basename($path, '.php'), strlen('upgrade_'));

            if (version_compare($version, $newest, '>')) {
                $newest = $version;
            }
        }

        return $newest;
    }

    private function legacyPath(): string
    {
        return dirname(__DIR__, 2);
    }
}
