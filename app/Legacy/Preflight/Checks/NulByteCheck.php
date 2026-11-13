<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Bajt NUL v textu. MySQL ho ve `varchar` i `text` dovolí, Postgres ne.
 *
 * Bez tohoto nálezu projede import osmdesát tabulek a spadne na jediném
 * řádku — v okně přepnutí je to hodina na opravu staré databáze. Rozhodnout
 * o něm musí správce: smysl toho textu kód neuhodne.
 */
final class NulByteCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! $pair->legacy->isText()) {
                continue;
            }

            $finding = ColumnSql::finding(
                $map,
                $pair,
                'INSTR('.ColumnSql::column($pair).', CHAR(0)) > 0',
                'value.nul_byte',
                Severity::Blocker,
                'Text s bajtem NUL, který Postgres v textu neunese.',
            );

            if ($finding instanceof Finding) {
                yield $finding;
            }
        }
    }
}
