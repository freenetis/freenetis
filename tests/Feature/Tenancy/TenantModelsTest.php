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
            $hasColumn = Schema::hasColumn($model->getTable(), 'tenant_id');
            $filtered = isset(class_uses_recursive($class)[BelongsToTenant::class]);

            if ($hasColumn !== $filtered) {
                $wrong[] = $class;
            }
        }

        $this->assertSame([], $wrong);
    }

    public function test_every_table_with_a_tenant_takes_it_from_the_connection(): void
    {
        $rows = Schema::getConnection()->select(<<<'SQL'
            SELECT table_name FROM information_schema.columns
            WHERE table_schema = current_schema() AND column_name = 'tenant_id'
              AND (is_nullable = 'YES' OR column_default IS NULL OR column_default NOT LIKE '%freenetis.tenant%')
            SQL);

        $this->assertSame([], array_column($rows, 'table_name'));
    }
}
