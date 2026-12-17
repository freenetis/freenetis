<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/** Text longer than the target column holds: Postgres would reject it, not truncate it. */
final class LengthCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            $length = $pair->target->length();

            if ($length === null || ! $pair->legacy->isText() || ($pair->legacy->maxLength !== null && $pair->legacy->maxLength <= $length)) {
                continue;
            }

            $finding = ColumnSql::finding(
                $map,
                $pair,
                'CHAR_LENGTH('.ColumnSql::column($pair).") > {$length}",
                'value.too_long',
                Severity::Blocker,
                "Text delší než {$length} znaků, které cílový sloupec unese.",
            );

            if ($finding instanceof Finding) {
                yield $finding;
            }
        }
    }
}
