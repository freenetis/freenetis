<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Database\Seeders\TestDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * After `freenetis:init` the application can be clicked through.
 *
 * An empty table means a page with nothing to show, and such a page is
 * hard to port; a table that is created and given no data fails here.
 */
class SeededDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tables that need no data because they are not the application's agenda.
     *
     * The framework fills queues, cache and sessions itself; PostGIS brings
     * `spatial_ref_sys`; `migrations` is history. `model_has_permissions`
     * stays empty on purpose: permissions are granted to roles, not to users.
     *
     * @var list<string>
     */
    private const array WITHOUT_DATA = [
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'migrations',
        'model_has_permissions',
        'password_reset_tokens',
        'queue_jobs',
        'sessions',
        'spatial_ref_sys',
    ];

    public function test_every_table_of_the_application_gets_data(): void
    {
        $this->seed(TestDataSeeder::class);

        $empty = [];

        foreach ($this->tables() as $table) {
            if (DB::table($table)->count() === 0) {
                $empty[] = $table;
            }
        }

        $this->assertSame([], $empty, implode("\n", array_merge(
            ['Tabulky, které po naplnění databáze zůstaly prázdné:'],
            $empty,
        )));
    }

    /** @return list<string> */
    private function tables(): array
    {
        $tables = [];

        foreach (DB::select("select tablename from pg_tables where schemaname = 'public' order by tablename") as $row) {
            $name = is_object($row) ? ($row->tablename ?? null) : null;

            if (is_string($name) && ! in_array($name, self::WITHOUT_DATA, true)) {
                $tables[] = $name;
            }
        }

        return $tables;
    }
}
