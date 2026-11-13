<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Pojistka na to, do které databáze smí testy.
 *
 * Testy migrují načisto. `phpunit.xml` jméno nastavuje bez `force`, aby si
 * ho CI mohlo přepsat, takže exportovaná `DB_DATABASE` vyhraje — a po
 * zkušebním běhu převodu (F2b.7) může mířit na převedenou kopii produkce.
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
