<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BaselineBrief;
use Tests\TestCase;

/**
 * The baseline is the source of truth for the conversion and the briefs in
 * `docs/schema-baseline/` are the decisions it came from, so a difference
 * between them would otherwise show only on a production dump.
 *
 * Column defaults are not compared, because the brief carries them in MySQL
 * notation and the conversion writes every column anyway.
 */
final class BaselineSchemaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function baselineTables(): array
    {
        $tables = [];
        foreach (BaselineBrief::tableNames() as $name) {
            $tables[$name] = [$name];
        }

        return $tables;
    }

    #[DataProvider('baselineTables')]
    public function test_it_builds_every_table_the_brief_describes(string $name): void
    {
        $this->assertTrue(Schema::hasTable($name));
    }

    #[DataProvider('baselineTables')]
    public function test_it_gives_every_column_the_type_and_nullability_the_brief_decided(string $name): void
    {
        $this->assertSame(BaselineBrief::columns($name), BaselineBrief::columnsInDatabase($name));
    }

    #[DataProvider('baselineTables')]
    public function test_it_gives_every_table_the_primary_key_the_brief_decided(string $name): void
    {
        $this->assertSame(BaselineBrief::primaryKey($name), BaselineBrief::primaryKeyInDatabase($name));
    }

    #[DataProvider('baselineTables')]
    public function test_it_declares_every_foreign_key_the_brief_lists(string $name): void
    {
        $this->assertEqualsCanonicalizing(
            BaselineBrief::foreignKeyColumns($name),
            BaselineBrief::foreignKeyColumnsInDatabase($name),
        );
    }

    /**
     * A key that exists but points at the wrong table would pass the test
     * above, as `requests.comments_thread_id` pointing at `comments` once did.
     */
    #[DataProvider('baselineTables')]
    public function test_it_points_every_foreign_key_at_the_table_the_brief_names(string $name): void
    {
        $this->assertSame(
            BaselineBrief::foreignKeyTargets($name),
            BaselineBrief::foreignKeyTargetsInDatabase($name),
        );
    }

    #[DataProvider('baselineTables')]
    public function test_it_keeps_every_index_the_brief_lists(string $name): void
    {
        $this->assertSame(
            [],
            $this->missingIndexes(BaselineBrief::indexes($name), BaselineBrief::indexesInDatabase($name)),
        );
    }

    /**
     * This also catches an index that adds nothing: the old `logs` carried a
     * plain index over `id`, which is the primary key in the baseline.
     */
    #[DataProvider('baselineTables')]
    public function test_it_builds_no_index_the_brief_does_not_list(string $name): void
    {
        $declared = [...BaselineBrief::indexes($name), ...BaselineBrief::uniqueIndexes($name)];

        $this->assertSame([], $this->missingIndexes(BaselineBrief::indexesInDatabase($name), $declared));
    }

    #[DataProvider('baselineTables')]
    public function test_it_declares_every_unique_index_the_brief_lists(string $name): void
    {
        $this->assertSame([], $this->missingIndexes(BaselineBrief::uniqueIndexes($name), BaselineBrief::uniqueIndexesInDatabase($name)));
    }

    public function test_it_is_locked_to_the_same_legacy_version_the_conversion_accepts(): void
    {
        $this->assertSame(SchemaVersionCheck::EXPECTED, BaselineBrief::schemaLock());
    }

    public function test_it_builds_nothing_the_brief_does_not_describe(): void
    {
        $framework = ['migrations', 'cache', 'cache_locks', 'queue_jobs', 'job_batches',
            'failed_jobs', 'sessions', 'password_reset_tokens', 'spatial_ref_sys',
            // spatie/laravel-permission: permissions, roles and their assignments.
            'permissions', 'roles', 'model_has_permissions', 'model_has_roles',
            'role_has_permissions',
            // Application settings, which replace the key-value table `config`.
            'settings',
            // Saved views of listings, which replace `filter_queries`, and the one each reader opens with.
            'table_views', 'table_view_defaults',
            // The layout of a user's dashboard.
            'user_dashboards',
            // The columns a user added to or hid from a listing.
            'table_column_choices',
            // The audit log, which replaces `logs`.
            'activity_log',
            // The tenants and their types.
            'tenants', 'tenant_types',
            // The operators, who is affiliated with them and the fees of whoever has none of their own.
            'operators', 'affiliations', 'operator_default_fees'];

        $this->assertEqualsCanonicalizing(
            BaselineBrief::tableNames(),
            array_values(array_diff(BaselineBrief::tablesInDatabase(), $framework)),
        );
    }

    /**
     * @param  list<list<string>>  $expected
     * @param  list<list<string>>  $actual
     * @return list<string>
     */
    private function missingIndexes(array $expected, array $actual): array
    {
        $built = array_map(static fn (array $columns): string => implode(', ', $columns), $actual);

        $missing = [];
        foreach ($expected as $columns) {
            $index = implode(', ', $columns);
            if (! in_array($index, $built, true)) {
                $missing[] = $index;
            }
        }

        return $missing;
    }
}
