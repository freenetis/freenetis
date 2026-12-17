<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use Illuminate\Support\Facades\DB;

/**
 * Decision `recalculate` on drifted balances: after the transfers are
 * loaded the account balance is computed from them the way preflight does.
 */
final class BalanceRecalculation
{
    private const string SQL = <<<'SQL'
        UPDATE accounts a SET balance = COALESCE(s.total, 0)
        FROM accounts x
        LEFT JOIN (
            SELECT account, SUM(delta) AS total FROM (
                SELECT destination_id AS account, amount AS delta FROM transfers WHERE destination_id IS NOT NULL
                UNION ALL SELECT origin_id, -amount FROM transfers WHERE origin_id IS NOT NULL
            ) moves GROUP BY account
        ) s ON s.account = x.id
        WHERE a.id = x.id AND ABS(COALESCE(a.balance, 0) - COALESCE(s.total, 0)) >= 0.005
        SQL;

    public static function run(): StepResult
    {
        $started = microtime(true);
        $updated = DB::update(self::SQL);

        return new StepResult('accounts.balance', $updated, $updated, ['money.balance_drift accounts.balance (recalculate)' => $updated], microtime(true) - $started);
    }
}
