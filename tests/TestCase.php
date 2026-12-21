<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Support\TestDatabase;

abstract class TestCase extends BaseTestCase
{
    /** The tenant a test of the database runs in. */
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $connection = Config::string('database.default');

        TestDatabase::guard(Config::string('database.connections.'.$connection.'.database'));

        $traits = class_uses_recursive(static::class);
        if (isset($traits[RefreshDatabase::class]) || isset($traits[DatabaseMigrations::class])) {
            $this->tenant = Tenant::factory()->createOne(['slug' => 'sdruzeni', 'name' => 'Sdružení']);
            app(Tenancy::class)->enter($this->tenant);
        }
    }
}
