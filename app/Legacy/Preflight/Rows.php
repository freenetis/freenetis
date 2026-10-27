<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * Které řádky staré tabulky nález postihuje — podmínka v SQL staré
 * databáze, vyhodnocená nad `FROM <tabulka>` bez aliasu.
 *
 * Preflight podle ní počítá, import (F2b.2) ji vyhodnotí ve stejném dotazu,
 * kterým data čte. Oba se tak shodnou na tom, kterých řádků se rozhodnutí
 * týká. Do reportu se nedostane — je to dotaz, ne údaj pro čtenáře.
 */
final readonly class Rows
{
    /** @param  list<string>  $bindings */
    public function __construct(
        public string $where,
        public array $bindings = [],
    ) {}
}
