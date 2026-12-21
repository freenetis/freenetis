<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Queries;

use Illuminate\Support\Facades\DB;

/**
 * Whether the role the application connects as is held by the row rules: no superuser, no BYPASSRLS, and not the
 * owner of the tables, whom the rules let through unless forced.
 */
final readonly class RowRulesHold
{
    public const string WARNING = 'Aplikace se k databázi připojuje rolí, na kterou řádková pravidla nepůsobí: data tenantů hlídá jen aplikace. '
        .'Nastavte DB_USERNAME na roli aplikace a DB_MAINTENANCE_USERNAME na vlastníka schématu (docs/tenants.md).';

    public function check(): bool
    {
        $role = DB::selectOne(
            'SELECT rolsuper, rolbypassrls, EXISTS (SELECT 1 FROM pg_tables WHERE schemaname = current_schema() AND tableowner = current_user) AS owner
               FROM pg_roles WHERE rolname = current_user',
        );

        return is_object($role)
            && ($role->rolsuper ?? true) === false
            && ($role->rolbypassrls ?? true) === false
            && ($role->owner ?? true) === false;
    }
}
