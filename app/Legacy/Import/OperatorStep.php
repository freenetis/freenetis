<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\LegacySchema;
use App\Legacy\Schema\SplitMembers;
use App\Models\Operator;

/** The association of the legacy installation becomes the first operator, founded the day it entered itself. */
final class OperatorStep
{
    public const string STEP = '@operator';

    public static function run(): StepResult
    {
        $started = microtime(true);

        Operator::query()->create(['member_id' => SplitMembers::ASSOCIATION, 'founded_on' => self::founded()]);

        return new StepResult(self::STEP, 1, 1, [], microtime(true) - $started);
    }

    /**
     * Before the first row is written: a decision that deletes the association would stop the import half-way.
     *
     * @param  list<Fate>  $fates
     */
    public static function refuseWithout(array $fates): void
    {
        $legacy = app(LegacySchema::class)->connection();

        foreach ($fates as $fate) {
            $association = 'SELECT `id` FROM `members` WHERE `id` = '.SplitMembers::ASSOCIATION." AND ({$fate->rows->where})";

            if ($fate->deletes() && $legacy->selectOne($association, $fate->rows->bindings) !== null) {
                throw new ImportFailure('Rozhodnutí '.$fate->key().' maže člena 1, samotné sdružení, takže by nebylo, čí jsou členové a účty. Změň ho.');
            }
        }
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
