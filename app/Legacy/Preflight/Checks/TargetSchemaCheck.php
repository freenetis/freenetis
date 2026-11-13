<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Cíl musí mít schéma nové verze, jinak není co s čím párovat.
 *
 * Tabulky se párují podle jména (5.8, O2), takže nad nezmigrovanou nebo
 * cizí databází je průnik prázdný — a bez tohoto nálezu by preflight řekl
 * „převod může začít" a import by bez jediného zápisu ohlásil, že je
 * hotový.
 */
final class TargetSchemaCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        if ($map->convertedTables() !== []) {
            return;
        }

        yield new Finding(
            'schema.target',
            Severity::Blocker,
            'Cílová databáze nemá ani jednu tabulku staré verze — chybí v ní schéma nové verze (`php artisan migrate`), nebo připojení míří jinam.',
        );
    }
}
