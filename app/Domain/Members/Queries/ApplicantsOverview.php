<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Zájemci o členství — `Member_Model::get_registered_applicants`.
 *
 * Je to týž výpis jako členové, zúžený na typ „zájemce“ a bez toho, co
 * u zájemce nic neznamená: přesměrování, bílá listina, číselná řada.
 * Zúžení je **uvnitř** odvozené tabulky, aby ho filtr ani uložený pohled
 * nemohly rozšířit (5.2.4).
 *
 * Účet, jeho variabilní symboly a komentáře tu nejsou, přestože je dotaz
 * staré verze vybírá: její grid pro ně nemá sloupec, takže čtyři spojení
 * platila za hodnoty, které nikdo neuvidí. Do odpovědi jde jen to, co je
 * deklarované (5.2), a tím zmizela i ta spojení.
 */
final readonly class ApplicantsOverview
{
    public function __construct(private MemberParts $parts) {}

    /** @return Builder<Member> */
    public function query(): Builder
    {
        return Member::query()->fromSub($this->flattened(), 'members');
    }

    private function flattened(): QueryBuilder
    {
        $query = DB::table('members')
            ->where('members.type', Member::APPLICANT)
            ->select($this->ownColumns());

        $this->parts->address($query);

        return $query;
    }

    /** @return list<string> */
    private function ownColumns(): array
    {
        return array_map(static fn (string $column): string => 'members.'.$column, [
            'id', 'name', 'registration', 'type', 'comment',
            'applicant_registration_datetime', 'applicant_connected_from',
            'entrance_date', 'leaving_date', 'deleted_at',
        ]);
    }
}
