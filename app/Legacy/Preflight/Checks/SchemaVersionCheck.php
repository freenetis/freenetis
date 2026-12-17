<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\QueryException;

/**
 * The conversion handles a single schema version, the one the baseline
 * is verified against, and refuses anything else.
 *
 * The legacy line lives on, so the lock moves: every `db_upgrades` above
 * it is first read for what it does to the schema, and only then is this
 * version raised. The baseline spec carries the same lock and
 * `BaselineSchemaTest` keeps the two numbers together.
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
