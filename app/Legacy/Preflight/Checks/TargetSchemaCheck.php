<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Tables pair by name, so over an unmigrated or foreign database the
 * intersection is empty; without this finding preflight would say "the
 * conversion may start" and the import would report success without
 * a single write.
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
