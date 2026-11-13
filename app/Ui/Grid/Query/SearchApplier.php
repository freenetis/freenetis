<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use App\Support\Database\ColumnExpression;
use App\Ui\Grid\Column;
use App\Ui\Grid\ColumnType;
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

        $pattern = LikePattern::contains($term);
        $names = array_map(
            static fn (Column $column): string => QualifiedName::of($query, $column->name),
            $columns,
        );

        $query->where(static function (Builder $nested) use ($columns, $names, $pattern): void {
            foreach ($columns as $index => $column) {
                $name = $names[$index];

                if ($column->columnType() === ColumnType::Text) {
                    $nested->orWhere($name, 'ilike', $pattern);

                    continue;
                }

                // `10.143` ve fulltextu nenajde `10.143.20.5`; přetypování
                // na text je u adres a čísel jediné, co podřetězec najde.
                $nested->whereRaw(new ColumnExpression('%s::text ILIKE ?', $name), [$pattern], 'or');
            }
        });
    }
}
