<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use PHPUnit\Framework\TestCase;

/**
 * Zámek převodu a stará řada v repu musí ukazovat na tutéž verzi.
 *
 * Předpoklad „alpha29 je poslední" nevydržel: `alpha30` a `alpha31` přišly
 * den a dva po tom, co se vzal snímek schématu. Tenhle test proto spadne,
 * jak stará verze přidá další `db_upgrades` — ten se má přečíst a rozhodnout,
 * co dělá se schématem, a teprve pak se zámek zvedne. Bez toho je pravidlo
 * jen próza v dokumentaci.
 */
class SchemaVersionLockTest extends TestCase
{
    public function test_the_lock_names_the_newest_upgrade_of_the_old_series(): void
    {
        $this->assertSame(SchemaVersionCheck::EXPECTED, $this->newestUpgrade());
    }

    /** `DatabaseInitService` zapisuje `db_schema_version` z téhle konstanty. */
    public function test_the_old_application_in_the_repository_is_at_the_locked_version(): void
    {
        $version = file_get_contents($this->legacyPath().'/version.php');

        if ($version === false) {
            $this->markTestSkipped('Stará aplikace v repu není.');
        }

        preg_match("/define\('FREENETIS_VERSION', '([^']+)'\)/", $version, $found);

        $this->assertSame(SchemaVersionCheck::EXPECTED, $found[1] ?? null);
    }

    /** Nejvyšší `db_upgrades`, který stará řada v repu má. */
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
