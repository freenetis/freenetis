<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * `accounts.balance` is a cache legacy recalculates in PHP, and it may
 * have drifted from the sum of transfers. It is clean today, but preflight
 * runs right before the conversion, not once.
 *
 * A drifted balance blocks: the conversion must not carry it silently and
 * the verification to the haléř would then fail. The admin decides to
 * recalculate or to keep. One-sided transfers (one side NULL) are by
 * design, not an error; they are only listed, because the global sum
 * differs by them.
 */
final class BalanceCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        if (array_diff(['accounts', 'transfers'], $map->convertedTables()) !== []) {
            return;
        }

        // The state after the conversion is measured: the import rounds the
        // balance and every transfer to the haléř separately
        // (`ValueConverter`), so the difference may arise only then: two
        // transfers of 55,295999 give 110,60 while the balance 110,591998
        // rounds to 110,59.
        // Rounding is by cast, not `ROUND`: the import rounds in PHP (half
        // up) while MySQL `ROUND` rounds to the even digit, and the
        // verification after the conversion must ask the same way.
        $sums = 'SELECT account, SUM(delta) AS total FROM ('
            .'SELECT destination_id AS account, CAST(amount AS DECIMAL(20,2)) AS delta FROM transfers WHERE destination_id IS NOT NULL '
            .'UNION ALL SELECT origin_id, -CAST(amount AS DECIMAL(20,2)) FROM transfers WHERE origin_id IS NOT NULL'
            .') moves GROUP BY account';
        $drift = 'ABS(CAST(COALESCE(a.balance, 0) AS DECIMAL(20,2)) - COALESCE(s.total, 0)) >= 0.005';
        $from = "accounts a LEFT JOIN ({$sums}) s ON s.account = a.id WHERE {$drift}";

        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM {$from}");

        if ($count > 0) {
            yield new Finding('money.balance_drift', Severity::Blocker, 'Zůstatek účtu nesouhlasí se součtem jeho převodů (N2).', 'accounts', 'balance', $count, Sample::column($map->legacy->connection()->select("SELECT a.id AS v FROM {$from} ORDER BY a.id LIMIT ".Sample::SIZE)));
        }

        $where = 'origin_id IS NULL OR destination_id IS NULL';
        $oneSided = Sample::count($map, "SELECT COUNT(*) AS n FROM transfers WHERE {$where}");

        if ($oneSided > 0) {
            yield new Finding('money.one_sided', Severity::Info, 'Převod s jednou stranou NULL — o ně se liší globální součet zůstatků; kontrola po převodu s nimi počítá.', 'transfers', null, $oneSided, Sample::ids($map, 'transfers', $where));
        }
    }
}
