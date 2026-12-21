<?php

declare(strict_types=1);

namespace Tests\Feature\Activity;

use App\Models\User;
use App\Support\Database\MorphMap;
use Illuminate\Database\ClassMorphViolationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** A model is named by its table in polymorphic columns, so no class name reaches the data. */
class MorphMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_model_is_named_by_its_table(): void
    {
        $expected = [];

        foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');

            if (is_subclass_of($class, Model::class) && ! new ReflectionClass($class)->isAbstract()) {
                $expected[(new $class)->getTable()] = $class;
            }
        }

        ksort($expected);
        $mapped = MorphMap::MODELS;
        ksort($mapped);

        $this->assertSame($expected, $mapped);
    }

    public function test_a_model_outside_the_map_is_refused(): void
    {
        $this->expectException(ClassMorphViolationException::class);

        (new class extends Model {})->getMorphClass();
    }

    public function test_a_role_assigned_under_the_class_name_holds_after_the_rename(): void
    {
        $user = User::factory()->createOne();
        $role = Role::findOrCreate('Správce', 'web');
        DB::table('model_has_roles')->insert(['tenant_id' => $this->tenant->id, 'role_id' => $role->id, 'model_type' => 'App\Models\User', 'model_id' => $user->id]);

        $migration = require database_path('migrations/2026_12_21_100100_a_user_holds_roles_under_the_name_of_its_table.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $this->assertTrue(method_exists($migration, 'up'));
        $migration->up();

        $this->assertTrue($user->fresh()?->hasRole('Správce'));
        $this->assertSame(['users'], DB::table('model_has_roles')->pluck('model_type')->all());
    }
}
