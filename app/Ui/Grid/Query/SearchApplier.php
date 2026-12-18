<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use App\Support\Database\TextMatch;
use App\Ui\Grid\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jedno pole nad tabulkou, do kterého se píše a výsledky se zužují.
 *
 * Nenahrazuje filtr — je to zkratka pro běžný případ a oba se skládají,
 * protože hledá uvnitř odfiltrovaného. Lidé v téhle aplikaci nehledají
 * věty, ale **části identifikátorů**: kus jména, kus IP adresy, MAC,
 * variabilní symbol. Na to je `ILIKE '%x%'`, který běžný index nepoužije,
 * a proto baseline zapíná `pg_trgm`; index nad konkrétním sloupcem
 * přidává port té domény (kapitola 5.2.5).
 */
final class SearchApplier
{
    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<Column>  $columns
     */
    public static function apply(Builder $query, array $columns, string $term): void
    {
        if ($term === '' || $columns === []) {
            return;
        }

        $names = array_map(
            static fn (Column $column): string => QualifiedName::of($query, $column->name),
            $columns,
        );

        $query->where(static function (Builder $nested) use ($names, $term): void {
            foreach ($names as $name) {
                TextMatch::like($nested, $name, $term, boolean: 'or');
            }
        });
    }
}
