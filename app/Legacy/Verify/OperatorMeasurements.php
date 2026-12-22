<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

use App\Legacy\Schema\LegacySchema;
use App\Legacy\Schema\SplitMembers;
use Illuminate\Support\Facades\DB;

/** What the conversion owes the operator: one, every other member affiliated with it and their credit accounts too. */
final readonly class OperatorMeasurements
{
    /**
     * @param  list<string>  $tables  converted tables
     * @return list<Measurement>
     */
    public function all(array $tables): array
    {
        if (! in_array('affiliations', $tables, true)) {
            return [];
        }

        $measurements = [
            new Measurement('operator', 'operators', 1.0, $this->count('SELECT COUNT(*) AS n FROM operators WHERE member_id = '.SplitMembers::ASSOCIATION)),
            new Measurement('operator', 'members', 0.0, $this->count(
                'SELECT COUNT(*) AS n FROM members m WHERE NOT EXISTS (SELECT 1 FROM operators o WHERE o.member_id = m.id)'
                .' AND NOT EXISTS (SELECT 1 FROM affiliations a WHERE a.member_id = m.id)',
            )),
        ];

        if (in_array('accounts', $tables, true)) {
            $measurements[] = new Measurement('operator', 'accounts.affiliation_id', 0.0, $this->count(
                'SELECT COUNT(*) AS n FROM accounts c WHERE c.account_attribute_id = '.SplitMembers::CREDIT.' AND c.affiliation_id IS NULL'
                .' AND c.member_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM operators o WHERE o.member_id = c.member_id)',
            ));
        }

        if (in_array('bank_accounts', $tables, true)) {
            $legacy = DB::connection(LegacySchema::CONNECTION)->table('bank_accounts')->where('member_id', SplitMembers::ASSOCIATION)->count();
            $measurements[] = new Measurement('operator', 'bank_accounts.operator_id', (float) $legacy, $this->count(
                'SELECT COUNT(*) AS n FROM bank_accounts WHERE operator_id IS NOT NULL',
            ));
        }

        return $measurements;
    }

    private function count(string $sql): float
    {
        $row = DB::selectOne($sql);
        $count = is_object($row) ? ($row->n ?? null) : null;

        return is_numeric($count) ? (float) $count : 0.0;
    }
}
