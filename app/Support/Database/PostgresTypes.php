<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Database\Schema\Grammars\PostgresGrammar;
use Illuminate\Database\Schema\PostgresBuilder;
use Illuminate\Support\Fluent;

/** `citext` and `cidr` are the two types the baseline schema needs and Blueprint lacks. */
final class PostgresTypes
{
    public static function register(): void
    {
        // Laravel drops fractional seconds for MySQL's sake; the schema's `timestamptz` columns keep them.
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
