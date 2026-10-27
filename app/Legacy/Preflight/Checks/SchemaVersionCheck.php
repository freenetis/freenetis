<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\QueryException;

/**
 * Převod umí jedinou verzi schématu — poslední ve staré řadě (5.8, O3).
 * Cokoliv jiného odmítne: kombinatorika „z libovolné verze" se nedělá.
 */
final class SchemaVersionCheck implements Check
{
    public const string EXPECTED = '1.2.0~alpha29';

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
