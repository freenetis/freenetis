<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Database\Schema\Grammars\PostgresGrammar;
use Illuminate\Database\Schema\PostgresBuilder;
use Illuminate\Support\Fluent;

/**
 * Typy, které Postgres má a Blueprint ne.
 *
 * `inet`, `macaddr`, `jsonb` i PostGIS `geometry` Laravel umí; `citext`
 * a `cidr` ne, a baseline je obojí potřebuje — `citext` na identitu
 * (F1.3) a `cidr` na subnety.
 */
final class PostgresTypes
{
    public static function register(): void
    {
        // Laravel zahazuje zlomky sekund kvůli MySQL; Postgres je umí a
        // `timestamptz` je v zadání bez uvedené přesnosti (F1.2).
        PostgresBuilder::defaultTimePrecision(null);

        Blueprint::macro('citext', function (string $column): ColumnDefinition {
            /** @var Blueprint $this */
            return $this->addColumn('citext', $column);
        });

        Blueprint::macro('cidr', function (string $column): ColumnDefinition {
            /** @var Blueprint $this */
            return $this->addColumn('cidr', $column);
        });

        PostgresGrammar::macro('typeCitext', fn (Fluent $column): string => 'citext');
        PostgresGrammar::macro('typeCidr', fn (Fluent $column): string => 'cidr');
    }
}
