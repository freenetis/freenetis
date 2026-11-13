<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Domain\Dashboard\WidgetRegistry;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Jméno oprávnění, které v katalogu není, se chová jako „nesmí“.
 *
 * spatie neznámé jméno nehlásí, jen odmítne — překlep v Policy tedy vypadá
 * jako fungující autorizace a projde i testem, který si oprávnění vyrobí
 * sám. Tenhle test proto dá uživateli **celý katalog** a žádá, aby mu
 * každá Policy všechno dovolila: co se ptá na jméno mimo katalog, zůstane
 * zamčené i jemu.
 */
class PolicyCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_policy_asks_only_for_permissions_the_catalogue_holds(): void
    {
        $this->seed(PermissionSeeder::class);

        $user = $this->userWithTheWholeCatalogue();

        foreach ($this->policies() as $policy => $model) {
            foreach ((new ReflectionClass($policy))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isStatic() || $method->isConstructor()) {
                    continue;
                }

                $this->assertTrue(
                    $user->can($method->name, $this->subjectOf($method, $model)),
                    sprintf('%s::%s() nedovolí ani uživateli, který má celý katalog.', $policy, $method->name),
                );
            }
        }
    }

    public function test_every_permission_a_policy_names_is_in_the_catalogue(): void
    {
        $catalogue = app(PermissionSeeder::class)->catalogue();
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $finder = new NodeFinder;
        $named = [];

        foreach (array_keys($this->policies()) as $policy) {
            $path = app_path('Policies/'.class_basename($policy).'.php');
            $ast = $parser->parse((string) file_get_contents($path)) ?? [];

            /** @var list<String_> $strings */
            $strings = $finder->findInstanceOf($ast, String_::class);

            foreach ($strings as $string) {
                if (preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/', $string->value) === 1) {
                    $named[$string->value] = class_basename($policy);
                }
            }
        }

        $this->assertNotSame([], $named, 'Žádná Policy nejmenuje oprávnění — test by neměřil nic.');

        foreach ($named as $permission => $policy) {
            $this->assertContains($permission, $catalogue, "{$policy} se ptá na `{$permission}`, které v katalogu není.");
        }
    }

    public function test_every_widget_asks_for_a_permission_the_catalogue_holds(): void
    {
        $catalogue = app(PermissionSeeder::class)->catalogue();
        $widgets = app(WidgetRegistry::class)->all();

        $this->assertNotSame([], $widgets);

        foreach ($widgets as $widget) {
            $this->assertTrue(
                $widget->permission === null || in_array($widget->permission, $catalogue, true),
                "Widget `{$widget->id}` se ptá na `{$widget->permission}`, které v katalogu není.",
            );
        }
    }

    /**
     * Policy a model, o jehož záznamech rozhoduje.
     *
     * @return array<class-string, class-string<Model>>
     */
    private function policies(): array
    {
        $policies = [];

        foreach (glob(app_path('Policies/*.php')) ?: [] as $path) {
            $name = basename($path, '.php');
            $policy = 'App\\Policies\\'.$name;
            $model = 'App\\Models\\'.str_replace('Policy', '', $name);

            if (! class_exists($policy) || ! is_subclass_of($model, Model::class)) {
                throw new RuntimeException("K Policy `{$policy}` nejde najít model `{$model}`.");
            }

            $policies[$policy] = $model;
        }

        return $policies;
    }

    /**
     * Záznam, nad kterým se Policy rozhoduje, nebo jeho třída u metod bez něj.
     *
     * Záznam se nemusí ukládat: uživatel s celým katalogem má u každé akce
     * i právo na cizí záznamy, takže se na vlastnictví nikde nedojde.
     *
     * @param  class-string<Model>  $model
     * @return Model|class-string<Model>
     */
    private function subjectOf(ReflectionMethod $method, string $model): Model|string
    {
        return count($method->getParameters()) === 1 ? $model : new $model;
    }

    private function userWithTheWholeCatalogue(): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->createOne(['member_id' => Member::factory()]);
        $user->givePermissionTo(app(PermissionSeeder::class)->catalogue());

        return $user;
    }
}
