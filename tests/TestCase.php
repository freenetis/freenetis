<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Support\RunsAsMaintenance;
use Tests\Support\TestDatabase;

abstract class TestCase extends BaseTestCase
{
    /** The tenant a test of the database runs in. */
    protected Tenant $tenant;

    /** @var list<string> */
    protected array $connectionsToTransact = ['pgsql'];

    /** The migrations run as the owner of the schema; the test itself as `connection()` says. */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app->make('config')->set('database.default', 'maintenance');

        return $app;
    }

    protected function setUp(): void
    {
        $this->connectionsToTransact = [$this->connection()];

        parent::setUp();

        Config::set('database.default', $this->connection());

        Http::preventStrayRequests();

        TestDatabase::guard(Config::string('database.connections.'.$this->connection().'.database'));

        $traits = class_uses_recursive(static::class);
        if (isset($traits[RefreshDatabase::class]) || isset($traits[DatabaseMigrations::class])) {
            $this->tenant = Tenant::factory()->createOne(['slug' => 'sdruzeni', 'name' => 'Sdružení']);
            app(Tenancy::class)->enter($this->tenant);
        }
    }

    private function connection(): string
    {
        $traits = class_uses_recursive(static::class);

        return isset($traits[RunsAsMaintenance::class]) || isset($traits[DatabaseMigrations::class]) ? 'maintenance' : 'pgsql';
    }
}
