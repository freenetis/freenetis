<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\LegacySchema;
use App\Legacy\Schema\SplitMembers;
use App\Models\Member;
use App\Models\Operator;

/** The association of the legacy installation becomes the first operator, founded the day it entered itself. */
final class OperatorStep
{
    public const string STEP = '@operator';

    public static function run(): StepResult
    {
        $started = microtime(true);

        if (! Member::withTrashed()->whereKey(SplitMembers::ASSOCIATION)->exists()) {
            throw new ImportFailure('Člen 1 (samotné sdružení) se podle rozhodnutí nepřevedl, takže není, čí by byli členové a účty. Změň rozhodnutí, které ho maže.');
        }

        Operator::query()->create(['member_id' => SplitMembers::ASSOCIATION, 'founded_on' => self::founded()]);

        return new StepResult(self::STEP, 1, 1, [], microtime(true) - $started);
    }

    public static function id(): int
    {
        return Operator::query()->where('member_id', SplitMembers::ASSOCIATION)->first()->id
            ?? throw new ImportFailure('Převod nemá provozovatele: stará databáze nemá člena 1 (samotné sdružení).');
    }

    private static function founded(): ?string
    {
        $legacy = app(LegacySchema::class);

        if (! isset($legacy->columns('members')['entrance_date'])) {
            return null;
        }

        $date = $legacy->connection()->table('members')->where('id', SplitMembers::ASSOCIATION)->value('entrance_date');

        return is_string($date) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? $date
            : null;
    }
}
