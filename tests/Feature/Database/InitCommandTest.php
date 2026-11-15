<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * `php artisan freenetis:init`
 */
class InitCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Schéma se tu nechává stát (`--keep`): `migrate:fresh` by shodil
     * transakci, ve které test běží. Že se databáze postaví od nuly,
     * ověřuje sám `migrate:fresh`.
     */
    public function test_it_fills_the_database_with_something_to_work_with(): void
    {
        $this->assertSame(0, DB::table('members')->count());

        $this->withoutMockingConsoleOutput();
        $this->assertSame(0, $this->artisan('freenetis:init', ['--keep' => true]));

        $this->assertGreaterThan(10, DB::table('members')->count());
        $this->assertGreaterThan(0, DB::table('ip_addresses')->count());
        $this->assertGreaterThan(0, DB::table('tickets')->count());
    }

    public function test_it_refuses_to_touch_a_production_database(): void
    {
        app()->detectEnvironment(static fn (): string => 'production');

        $this->withoutMockingConsoleOutput();
        $this->assertSame(1, $this->artisan('freenetis:init', ['--force' => true]));

        $this->assertSame(0, DB::table('members')->count());
    }
}
