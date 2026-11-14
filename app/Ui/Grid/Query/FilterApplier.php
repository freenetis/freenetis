<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use App\Support\Database\ColumnExpression;
use App\Ui\Grid\Filter\Condition;
use App\Ui\Grid\Filter\Filter;
use App\Ui\Grid\Filter\FilterMatch;
use App\Ui\Grid\Filter\FilterOperator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtr přiložený k dotazu.
 *
 * Přikládá se **nad** dotaz, který už respektuje oprávnění, nikdy místo
 * něj: uložený pohled umí výčet jen zúžit, nikdy rozšířit (kapitola
 * 5.2.4). Jména sloupců sem chodí ověřená proti deklaraci gridu a navíc
 * projdou uvozením přes gramatiku, takže se do SQL nedostane nic, co by
 * přišlo rovnou od klienta.
 */
final class FilterApplier
{
    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     */
    public static function apply(Builder $query, Filter $filter): void
    {
        if ($filter->isEmpty()) {
            return;
        }

        $boolean = $filter->match === FilterMatch::Any ? 'or' : 'and';

        $query->where(static function (Builder $nested) use ($filter, $boolean): void {
            foreach ($filter->conditions as $condition) {
                $nested->where(
                    static function (Builder $one) use ($condition): void {
                        self::condition($one, $condition);
                    },
                    boolean: $boolean,
                );
            }
        });
    }

    /** @param Builder<covariant \Illuminate\Database\Eloquent\Model> $query */
    private static function condition(Builder $query, Condition $condition): void
    {
        $column = QualifiedName::of($query, $condition->field);
        $value = $condition->value;

        match ($condition->operator) {
            FilterOperator::Eq => $query->where($column, '=', $value),
            FilterOperator::Neq => self::orEmpty($query, $column, static fn (Builder $one) => $one->where($column, '<>', $value)),
            FilterOperator::Lt => $query->where($column, '<', $value),
            FilterOperator::Lte => $query->where($column, '<=', $value),
            FilterOperator::Gt => $query->where($column, '>', $value),
            FilterOperator::Gte => $query->where($column, '>=', $value),
            FilterOperator::Contains => $query->where($column, 'ilike', LikePattern::contains(self::text($value))),
            FilterOperator::NotContains => self::orEmpty($query, $column, static fn (Builder $one) => $one->where($column, 'not ilike', LikePattern::contains(self::text($value)))),
            FilterOperator::StartsWith => $query->where($column, 'ilike', LikePattern::escape(self::text($value)).'%'),
            FilterOperator::EndsWith => $query->where($column, 'ilike', '%'.LikePattern::escape(self::text($value))),
            FilterOperator::In => $query->whereIn($column, self::values($value)),
            FilterOperator::NotIn => self::orEmpty($query, $column, static fn (Builder $one) => $one->whereNotIn($column, self::values($value))),
            FilterOperator::Between => $query->whereBetween($column, self::pair($value)),
            FilterOperator::IsNull => $query->whereNull($column),
            FilterOperator::NotNull => $query->whereNotNull($column),
            FilterOperator::BitSet => self::raw($query, $column, '(%s & ?) > 0', $value),
            FilterOperator::BitClear => self::raw($query, $column, '(%s & ?) = 0', $value),
            // `<<=` je „adresa leží v podsíti". V MySQL to bylo počítání
            // s `inet_aton` a maskou, protože typ pro adresu neexistoval.
            FilterOperator::InSubnet => self::raw($query, $column, '%s <<= ?', $value),
            FilterOperator::NotInSubnet => self::raw($query, $column, 'NOT (%s <<= ?)', $value),
            // Buňka, ve které je víc hodnot než jedna. Slitý text by
            // odpověděl i na podřetězec: `5` by našlo `15`.
            FilterOperator::HasAny => self::raw($query, $column, '? = ANY (%s)', $value),
        };
    }

    /**
     * Záporná podmínka platí i pro řádek, kde hodnota není.
     *
     * `NULL <> 'x'` i `NULL NOT ILIKE '%x%'` je v SQL `NULL`, takže
     * „nerovná se" a „neobsahuje" by řádky bez hodnoty tiše vyhodily. Ve
     * staré verzi se tomu předcházelo u zdroje — kontakty uživatele jsou
     * `IFNULL(…,'')` —, jenže to zase rozbíjí „je prázdné". Rozhodnout to
     * tady znamená, že na tom sloupec nemusí nic měnit.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  callable(Builder<covariant \Illuminate\Database\Eloquent\Model>): mixed  $condition
     */
    private static function orEmpty(Builder $query, string $column, callable $condition): void
    {
        $query->where(static function (Builder $nested) use ($column, $condition): void {
            $condition($nested);
            $nested->orWhereNull($column);
        });
    }

    /**
     * Operátor, pro který Eloquent nemá metodu.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  literal-string  $template
     */
    private static function raw(Builder $query, string $column, string $template, mixed $value): void
    {
        $query->whereRaw(new ColumnExpression($template, $column), [$value]);
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** @return list<mixed> */
    private static function values(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [$value];
    }

    /** @return array{0: mixed, 1: mixed} */
    private static function pair(mixed $value): array
    {
        $values = self::values($value);

        return [$values[0] ?? null, $values[1] ?? null];
    }
}
