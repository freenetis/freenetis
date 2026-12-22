<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\SplitMembers;

/**
 * The accounts, the fees and the memberships belong to an operator, which
 * is the legacy member with id 1. Without it nobody can say whose they are,
 * and no decision helps: the member has to be put back.
 */
final class OperatorCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        $owned = array_filter($map->convertedTables(), static fn (string $table): bool => SplitMembers::derivedColumns($table) !== []);

        if ($owned === [] || ! in_array('members', $map->convertedTables(), true)) {
            return;
        }

        if (Sample::count($map, 'SELECT COUNT(*) AS n FROM `members` WHERE `id` = '.SplitMembers::ASSOCIATION) === 0) {
            yield new Finding(
                'operator.missing',
                Severity::Blocker,
                'Chybí člen 1, samotné sdružení: bez něj není, komu patří účty, tarify a členství.',
                'members',
                'id',
            );
        }
    }
}
