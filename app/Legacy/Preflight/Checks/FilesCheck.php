<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Soupis souborů k přenosu (N4): kolik jich je a kolik zaberou. Soubory se
 * kopírují předem a v okně se dorovná jen rozdíl (F2b.3, 5.15). Smíření
 * s diskem dělá až F2b.3 — preflight disk nevidí.
 */
final class FilesCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        if (! in_array('files', $map->convertedTables(), true)) {
            return;
        }

        $row = $map->legacy->connection()->selectOne('SELECT COUNT(*) AS n, COALESCE(SUM(size), 0) AS b, SUM(hash IS NULL) AS h FROM files');
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;
        $bytes = is_object($row) && is_numeric($row->b ?? null) ? (int) $row->b : 0;
        $withoutHash = is_object($row) && is_numeric($row->h ?? null) ? (int) $row->h : 0;

        yield new Finding('files.inventory', Severity::Info, sprintf('Souborů k přenosu: %d, celkem %.1f GB — kopírují se předem (F2b.3).', $count, $bytes / 1_000_000_000), 'files', count: $count);

        if ($withoutHash > 0) {
            yield new Finding('files.without_hash', Severity::Warning, 'Soubor bez kontrolního součtu — po přenosu ho nepůjde ověřit proti databázi.', 'files', 'hash', $withoutHash, Sample::ids($map, 'files', 'hash IS NULL'));
        }
    }
}
