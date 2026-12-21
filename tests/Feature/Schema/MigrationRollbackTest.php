<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use Illuminate\Testing\PendingCommand;
use Tests\Support\BaselineBrief;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Runs the `down()` of every migration at least once.
 *
 * The suite runs `migrate:fresh`, so only `up()`; four hundred lines of
 * hand-mirrored `down()` for foreign keys could drift unnoticed until a
 * manual rollback in production.
 *
 * No `RefreshDatabase` on purpose: the test moves the database itself and
 * leaves it freshly migrated.
 */
class MigrationRollbackTest extends TestCase
{
    use RunsAsMaintenance;

    /** What belongs to no migration: PostGIS's table and the migration log itself. */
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
