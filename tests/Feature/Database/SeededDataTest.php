<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Database\Seeders\TestDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Po `freenetis:init` se dá aplikace proklikat.
 *
 * Prázdná tabulka znamená stránku, na které není co ukázat — a stránka,
 * nad kterou nikdo nic neviděl, se těžko portuje. Pojistka je tenhle test,
 * ne kázeň: tabulka, která vznikne a nikdo jí data nedá, tady spadne.
 */
class SeededDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Co data nepotřebuje, protože to není agenda aplikace.
     *
     * Rámec si fronty, cache a sezení plní sám; `spatial_ref_sys` přináší
     * PostGIS; `migrations` je historie. `model_has_permissions` zůstává
     * prázdná záměrně — oprávnění se udělují rolím, ne uživatelům přímo
     * (5.5).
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
