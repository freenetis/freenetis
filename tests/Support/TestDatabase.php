<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Guards which database the tests may use.
 *
 * Tests migrate from scratch. `phpunit.xml` sets the name without `force`
 * so CI can override it, which lets an exported `DB_DATABASE` win, and
 * after a trial conversion that may point at a converted production copy.
 */
final class TestDatabase
{
    public static function guard(string $name): void
    {
        if (! str_ends_with($name, '_test')) {
            throw new RuntimeException("Testy smí jen do databáze *_test, ne do `{$name}`.");
        }
    }
}
