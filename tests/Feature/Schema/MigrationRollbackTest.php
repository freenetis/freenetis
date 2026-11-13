<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use Illuminate\Testing\PendingCommand;
use Tests\Support\BaselineBrief;
use Tests\TestCase;

/**
 * `down()` každé migrace, spuštěné aspoň jednou.
 *
 * Šestnáct migrací ho má a nikdy neběželo: suita jede `migrate:fresh`,
 * tedy jen `up()`. Čtyři sta řádků ručně zrcadleného `down()` u cizích
 * klíčů se tak mohlo rozejít s `up()` a poznalo by se to až při ručním
 * vracení na produkci.
 *
 * Schválně bez `RefreshDatabase`: tenhle test databází hýbe sám a nechává
 * ji po sobě čerstvě zmigrovanou.
 */
class MigrationRollbackTest extends TestCase
{
    /** Co nepatří žádné migraci: tabulka PostGISu a protokol migrací samotných. */
    private const array FOREIGN = ['spatial_ref_sys', 'migrations'];

    public function test_every_migration_can_be_taken_back_and_run_again(): void
    {
        $this->artisanSucceeds('migrate:fresh');
        $this->artisanSucceeds('migrate:reset');

        $left = array_values(array_diff(BaselineBrief::tablesInDatabase(), self::FOREIGN));

        $this->assertSame([], $left, 'Po vrácení migrací zůstaly tabulky: '.implode(', ', $left));

        $this->artisanSucceeds('migrate');

        $this->assertNotEmpty(array_diff(BaselineBrief::tablesInDatabase(), self::FOREIGN));
    }

    private function artisanSucceeds(string $command): void
    {
        $pending = $this->artisan($command, ['--force' => true]);

        $this->assertInstanceOf(PendingCommand::class, $pending);
        $pending->assertSuccessful();
    }
}
