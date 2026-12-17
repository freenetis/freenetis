<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Domain\Dashboard\WidgetRegistry;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use RuntimeException;
use Tests\TestCase;

/**
 * A permission name the catalogue lacks behaves as "may not".
 *
 * spatie does not report an unknown name, it only refuses, so a typo in a
 * Policy looks like working authorization. Every name a Policy writes is
 * therefore read from its source and looked up in the catalogue; what each
 * method decides with it is proved by the Policy's own test.
 */
class PolicyCatalogueTest extends TestCase
{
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

        $this->assertNotSame([], $named, 'No Policy names a permission, so the test would measure nothing.');

        foreach ($named as $permission => $policy) {
            $this->assertContains($permission, $catalogue, "{$policy} asks for `{$permission}`, which the catalogue does not hold.");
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
                "Widget `{$widget->id}` asks for `{$widget->permission}`, which the catalogue does not hold.",
            );
        }
    }

    /**
     * Every Policy with the model whose records it decides about.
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
                throw new RuntimeException("No model `{$model}` is found for the Policy `{$policy}`.");
            }

            $policies[$policy] = $model;
        }

        return $policies;
    }
}
