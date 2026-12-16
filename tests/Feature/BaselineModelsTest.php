<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BaselineBrief;
use Tests\Support\ModelRelations;
use Tests\TestCase;

/**
 * The list of pivot tables is shared with BaselineRelationsTest, so that a
 * table cannot fall out of both tests by being added to one of them.
 */
final class BaselineModelsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function baselineModels(): array
    {
        $models = [];
        foreach (array_diff(BaselineBrief::tableNames(), ModelRelations::PIVOTS) as $name) {
            $class = 'App\\Models\\'.Str::studly(Str::singular($name));
            $models[$class] = [$class];
        }

        return $models;
    }

    #[DataProvider('baselineModels')]
    public function test_it_has_a_model_for_every_table_that_is_not_a_pivot(string $class): void
    {
        $this->assertTrue(class_exists($class));
    }

    /**
     * A factory that cannot save its row is of no use, so each one really
     * runs against the database, with the required foreign keys it pulls in.
     */
    #[DataProvider('baselineModels')]
    public function test_it_persists_a_record_from_every_factory_and_reads_it_back(string $class): void
    {
        /** @var class-string<Model> $class */
        $model = Factory::factoryForModel($class)->createOne();

        $this->assertNotNull($model->getKey());
        $this->assertNotNull($model->fresh());
    }

    /**
     * The brief leaves out a table without columns, so the tests above never
     * asked about the two models left behind by a migration that dropped their tables.
     */
    public function test_it_gives_every_model_a_table_the_schema_has(): void
    {
        $without = [];
        foreach (ModelRelations::classes() as $class) {
            $table = (new $class)->getTable();
            if (! Schema::hasTable($table)) {
                $without[] = class_basename($class).' -> '.$table;
            }
        }

        $this->assertSame([], $without);
    }
}
