<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\ModelRelations;
use Tests\TestCase;

/**
 * A model either belongs to a tenant, filtered by it, or its table is shared
 * or global in `docs/schema-baseline/rules.py`; none is forgotten.
 */
final class TenantModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_model_is_filtered_by_the_tenant_exactly_where_its_table_has_one(): void
    {
        $wrong = [];
        foreach (ModelRelations::classes() as $class) {
            /** @var Model $model */
            $model = new $class;
            $hasColumn = Schema::hasColumn($model->getTable(), 'tenant_id') && ! in_array($model->getTable(), $this->teams(), true);
            $filtered = isset(class_uses_recursive($class)[BelongsToTenant::class]);

            if ($hasColumn !== $filtered) {
                $wrong[] = $class;
            }
        }

        $this->assertSame([], $wrong);
    }

    public function test_every_table_with_a_tenant_takes_it_from_the_connection(): void
    {
        /** @var list<object{table_name: string}> $rows */
        $rows = Schema::getConnection()->select(<<<'SQL'
            SELECT table_name FROM information_schema.columns
            WHERE table_schema = current_schema() AND column_name = 'tenant_id'
              AND (is_nullable = 'YES' OR column_default IS NULL OR column_default NOT LIKE '%freenetis.tenant%')
            SQL);

        // A setting of no tenant is the installation's.
        $optional = [...$this->teams(), 'settings'];

        $this->assertSame([], array_values(array_diff(array_map(static fn (object $row): string => (string) $row->table_name, $rows), $optional)));
    }

    /**
     * spatie's tables, where `tenant_id` is the team a role is given in, 0 for the installation.
     *
     * @return list<string>
     */
    private function teams(): array
    {
        /** @var array<string, string> $tables */
        $tables = config('permission.table_names');

        return array_values($tables);
    }
}
