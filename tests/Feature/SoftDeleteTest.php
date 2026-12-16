<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BaselineBrief;
use Tests\TestCase;

/**
 * The old version deletes for good and keeps the deleted row nowhere, so the
 * parents whose deletion cascades further are soft deleted.
 */
final class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function softDeletedModels(): array
    {
        $models = [];
        foreach (BaselineBrief::softDeletedTables() as $name) {
            $class = 'App\\Models\\'.Str::studly(Str::singular($name));
            $models[$class] = [$class];
        }

        return $models;
    }

    #[DataProvider('softDeletedModels')]
    public function test_it_keeps_the_row_when_a_record_is_deleted(string $class): void
    {
        /** @var class-string<Model> $class */
        $model = Factory::factoryForModel($class)->createOne();
        $table = $model->getTable();
        $key = $model->getKey();

        $model->delete();

        $this->assertNull($class::find($key));
        $this->assertTrue(DB::table($table)->where('id', $key)->exists());
    }

    public function test_it_brings_a_deleted_record_back(): void
    {
        $device = Device::factory()->createOne();
        $device->delete();

        $deleted = Device::withTrashed()->where('id', $device->getKey())->firstOrFail();
        $deleted->restore();

        $this->assertNotNull(Device::find($device->getKey()));
    }

    #[DataProvider('softDeletedModels')]
    public function test_it_uses_the_trait_on_every_table_the_brief_marks(string $class): void
    {
        $this->assertTrue(in_array(SoftDeletes::class, class_uses_recursive($class), true));
    }

    public function test_it_keeps_a_deleted_login_reserved(): void
    {
        $login = 'jan.novak';

        // The login is nullable, so the factory does not fill it by itself.
        User::factory()->createOne(['login' => $login])->delete();

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->createOne(['login' => $login]);
    }
}
