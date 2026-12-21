<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What the conversion owes the tenants: every converted row in the first one, every table of their data ruled. */
final readonly class TenantMeasurements
{
    /** A user's own rows that name a tenant only to lead there, read by the user wherever they are. */
    private const array OWN_OF_A_USER = ['user_favourite_pages'];

    /**
     * Everything converted belongs to the first tenant.
     *
     * @return list<Measurement>
     */
    public function of(string $table, float $rows): array
    {
        if (! Schema::hasColumn($table, 'tenant_id')) {
            return [];
        }

        [$first] = $this->count("SELECT COUNT(*) AS n FROM \"{$table}\" WHERE tenant_id = (SELECT MIN(id) FROM tenants)");

        return [new Measurement('tenant', $table, $rows, $first)];
    }

    /** No table of tenant data the application could read past its row rules; spatie's `tenant_id` is a team. */
    public function rowRules(): Measurement
    {
        /** @var array<string, string> $teams */
        $teams = config('permission.table_names');
        $excluded = implode(', ', array_map(
            static fn (string $table): string => DB::getPdo()->quote($table),
            [...array_values($teams), ...self::OWN_OF_A_USER],
        ));

        [$unruled] = $this->count(<<<SQL
            SELECT COUNT(*) AS n
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace AND n.nspname = current_schema()
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'tenant_id' AND NOT a.attisdropped
            WHERE c.relkind = 'r' AND NOT (c.relrowsecurity AND c.relforcerowsecurity)
                AND c.relname NOT IN ({$excluded})
            SQL);

        return new Measurement('row_rules', 'tenants', 0.0, $unruled);
    }

    /** @return array{float} */
    private function count(string $sql): array
    {
        $row = DB::selectOne($sql);
        $count = is_object($row) ? ($row->n ?? null) : null;

        return [is_numeric($count) ? (float) $count : 0.0];
    }
}
