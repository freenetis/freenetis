<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use Tests\Support\TestDatabase;
use Tests\TestCase;

/**
 * The same guard `LegacyTestDatabase` gives the legacy database: after a
 * trial conversion Postgres holds a converted copy of production, which
 * `composer test` would otherwise delete without a word.
 */
class TestDatabaseTest extends TestCase
{
    public function test_a_database_that_is_not_a_test_one_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        TestDatabase::guard('freenetis');
    }

    public function test_a_test_database_passes(): void
    {
        TestDatabase::guard('freenetis_test');

        $this->expectNotToPerformAssertions();
    }
}
