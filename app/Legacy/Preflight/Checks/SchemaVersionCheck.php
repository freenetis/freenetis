<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\QueryException;

/**
 * Převod umí jedinou verzi schématu (5.8, O3) — tu, proti které je ověřená
 * baseline. Cokoliv jiného odmítne: kombinatorika „z libovolné verze" se
 * nedělá.
 *
 * Stará řada žije dál, než se předpokládalo, takže zámek se posouvá: každý
 * `db_upgrades` nad ním se nejdřív přečte a rozhodne, co se schématem dělá,
 * a teprve pak se tahle verze zvedne. Zadání baseline nese u sebe tentýž
 * zámek a `BaselineSchemaTest` hlídá, že se ta dvě čísla nerozejdou.
 */
final class SchemaVersionCheck implements Check
{
    public const string EXPECTED = '1.2.0~alpha32';

    public function findings(SchemaMap $map): iterable
    {
        try {
            $version = $map->legacy->schemaVersion();
        } catch (QueryException) {
            $version = null;
        }

        if ($version !== self::EXPECTED) {
            yield new Finding(
                'schema.version',
                Severity::Blocker,
                sprintf(
                    'Stará databáze je ve verzi %s, převod umí jen %s. Dotáhni ji nejdřív vlastními db_upgrades staré verze.',
                    $version ?? 'neznámé',
                    self::EXPECTED,
                ),
            );
        }
    }
}
