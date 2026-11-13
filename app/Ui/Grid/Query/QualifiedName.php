<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jméno deklarovaného sloupce s tabulkou, ze které grid čte.
 *
 * Deklarovaná jména jsou sloupce hlavní tabulky gridu — tak je skládá
 * i `GridQuery::narrow()`. Bez tabulky před jménem je `WHERE name ILIKE ?`
 * nad dotazem s `JOIN` chyba, ne výsledek: na výpisu VLANů mají `name`
 * i `id` všechny tři spojené tabulky a Postgres odpoví „column reference
 * is ambiguous“.
 */
final class QualifiedName
{
    /** @param  Builder<covariant Model>  $query */
    public static function of(Builder $query, string $name): string
    {
        if (str_contains($name, '.')) {
            return $name;
        }

        return $query->getModel()->getTable().'.'.$name;
    }
}
