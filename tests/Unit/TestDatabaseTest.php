<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use Tests\Support\TestDatabase;
use Tests\TestCase;

/**
 * Stejná pojistka, jakou má stará databáze v `LegacyTestDatabase`: po
 * zkušebním běhu převodu leží v Postgresu převedená kopie produkce a
 * `composer test` by ji jinak smazal bez slova.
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
