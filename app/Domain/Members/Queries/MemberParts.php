<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Kusy, které mají výpis členů i výpis zájemců společné.
 *
 * Nejsou to dva náhodně podobné dotazy: adresu a komentáře účtu čtou oba
 * stejně a stará verze je v obou místech taky opsala slovo za slovem
 * (`Member_Model::get_all_members` a `::get_registered_applicants`).
 */
final class MemberParts
{
    /** Adresa přípojného místa — ulice, číslo, město, městská část. */
    public function address(QueryBuilder $query): void
    {
        $query->leftJoin('address_points', 'address_points.id', '=', 'members.address_point_id')
            ->leftJoin('streets', 'streets.id', '=', 'address_points.street_id')
            ->leftJoin('towns', 'towns.id', '=', 'address_points.town_id')
            ->addSelect([
                'streets.street',
                'address_points.street_number',
                'towns.town',
                'towns.quarter',
            ]);
    }

    public function symbolsOfAccount(): QueryBuilder
    {
        return DB::table('variable_symbols')
            ->select('variable_symbols.account_id')
            ->selectRaw(
                "string_agg(DISTINCT variable_symbols.variable_symbol, ', '"
                .' ORDER BY variable_symbols.variable_symbol) AS variable_symbol'
            )
            ->groupBy('variable_symbols.account_id');
    }

    /**
     * Komentáře účtu v jednom poli, nejnovější první.
     *
     * Tvar je ze staré verze včetně toho, že komentář autora bez příjmení
     * zmizí: `CONCAT()` je v MySQL `NULL`, jakmile je `NULL` kterýkoli
     * díl, a `||` v Postgresu se chová stejně — proto tu není `concat()`,
     * které by `NULL` tiše přeskočilo.
     *
     * Oddělovač si každý výpis nese svůj: `show_all` slepuje komentáře
     * prázdným řádkem, výpis zájemců navíc čárkou.
     *
     * @param  literal-string  $separator
     */
    public function commentsOfThread(string $separator): QueryBuilder
    {
        return DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->select('comments.comments_thread_id')
            ->selectRaw(
                "string_agg(users.surname || ' ' || users.name || ' ('"
                ." || to_char(comments.datetime, 'YYYY-MM-DD') || '):' || chr(10) || comments.text, "
                .$separator
                .' ORDER BY comments.datetime DESC) AS a_comment'
            )
            ->groupBy('comments.comments_thread_id');
    }
}
