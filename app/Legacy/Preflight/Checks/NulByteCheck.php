<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * A NUL byte in text: MySQL allows it in `varchar` and `text`, Postgres
 * does not.
 *
 * Without this finding the import passes eighty tables and fails on
 * a single row, which in the switch-over window costs an hour of fixing
 * the legacy database. The admin must decide: code cannot guess what the
 * text means.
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
