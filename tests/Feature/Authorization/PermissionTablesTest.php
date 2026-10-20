<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migrace oprávnění má jména tabulek napevno, aby se dala přečíst
 * i staticky ověřit. Tenhle test je ta pojistka, že se nerozejdou
 * s konfigurací, podle které se spatie ptá.
 */
class PermissionTablesTest extends TestCase
{
    public function test_the_tables_the_migration_builds_are_the_ones_spatie_reads(): void
    {
        /** @var array<string, string> $names */
        $names = config('permission.table_names');

        foreach ($names as $key => $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Konfigurace `permission.table_names.{$key}` mluví o `{$table}`, ta ale nevznikla.",
            );
        }
    }

    public function test_it_does_not_use_the_teams_feature(): void
    {
        $this->assertFalse((bool) config('permission.teams'));
    }
}
