<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\QueryException;

/**
 * The conversion handles a single schema, the one the baseline is verified
 * against, and refuses anything else.
 *
 * The legacy line lives on, so the lock moves: every `db_upgrades` above
 * it is first read for what it does to the schema, and only then is this
 * version raised. The baseline spec carries the same lock and
 * `BaselineSchemaTest` keeps the two numbers together.
 */
final class SchemaVersionCheck implements Check
{
    public const string EXPECTED = '1.2.0~alpha35';

    /**
     * Other names of the same schema: the release merged all its alphas into
     * one upgrade, which declares itself equal to the last of them.
     *
     * @var list<string>
     */
    public const array EQUIVALENT = ['1.2.0'];

    public function findings(SchemaMap $map): iterable
    {
        try {
            $version = $map->legacy->schemaVersion();
        } catch (QueryException) {
            $version = null;
        }

        if (! in_array($version, [self::EXPECTED, ...self::EQUIVALENT], true)) {
            yield new Finding('schema.version', Severity::Blocker, $this->refusal($version));
        }
    }

    /** Only an older version can be upgraded; to the others the advice would be wrong. */
    private function refusal(?string $version): string
    {
        $refusal = sprintf(
            'Stará databáze je ve verzi %s, převod umí jen %s.',
            $version ?? 'neznámé',
            implode(' a ', [self::EXPECTED, ...self::EQUIVALENT]),
        );

        return $refusal.' '.($this->isOlder($version)
            ? sprintf('Dotáhni ji nejdřív vlastními db_upgrades staré verze; z vývojové verze 1.2.0~alpha to jde jen přes tag %s.', str_replace('~', '_', self::EXPECTED))
            : 'Tuhle verzi převod nezná: nejdřív je potřeba přečíst, co její db_upgrades dělají se schématem, a zvednout zámek.');
    }

    private function isOlder(?string $version): bool
    {
        return preg_match('/^\d+\.\d/', (string) $version) === 1 && version_compare((string) $version, self::EXPECTED, '<');
    }
}
