<?php

declare(strict_types=1);

namespace Tests\Feature\Modules;

use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Rozdíl proti staré verzi: ta závislosti vyjmenovává
 * (`controllers/settings.php:34`), ale při dotazu je neprochází —
 * `module::e('monitoring')` odpoví podle jediného přepínače, i když
 * `networks` běží vypnutý.
 */
class ModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_module_without_dependencies_follows_its_own_switch(): void
    {
        $this->enable(Module::Networks);

        $this->assertTrue($this->modules()->enabled(Module::Networks));
    }

    public function test_a_module_is_off_while_what_it_stands_on_is_off(): void
    {
        $this->enable(Module::Monitoring, Module::Email, Module::Notification);
        $this->disable(Module::Networks);

        $this->assertFalse($this->modules()->enabled(Module::Monitoring));
    }

    public function test_a_module_is_on_once_everything_it_stands_on_is_on(): void
    {
        $this->enable(Module::Monitoring, Module::Networks, Module::Email, Module::Notification);

        $this->assertTrue($this->modules()->enabled(Module::Monitoring));
    }

    public function test_it_follows_the_chain_further_than_one_step(): void
    {
        // allowed_subnets → redirection → networks
        $this->enable(Module::AllowedSubnets, Module::Notification, Module::Redirection);
        $this->disable(Module::Networks);

        $this->assertFalse($this->modules()->enabled(Module::AllowedSubnets));
    }

    public function test_every_module_switch_names_a_key_the_catalogue_knows(): void
    {
        $settings = app(Settings::class);

        foreach (Module::cases() as $module) {
            $settings->bool($module->setting());
        }

        $this->assertCount(19, Module::cases());
    }

    public function test_a_module_switched_on_is_on_for_the_next_question(): void
    {
        $modules = $this->modules();
        $this->disable(Module::Networks);

        $this->assertFalse($modules->enabled(Module::Networks));

        $this->enable(Module::Networks);

        $this->assertTrue($modules->enabled(Module::Networks));
    }

    /** Cyklus v závislostech by dotaz na modul zacyklil; graf je ručně psaný. */
    public function test_no_module_stands_on_itself(): void
    {
        foreach (Module::cases() as $module) {
            $cycle = $this->cycleFrom($module, []);

            $this->assertSame([], $cycle, 'Závislosti modulů se vracejí k sobě: '.implode(' → ', $cycle));
        }
    }

    public function test_a_route_naming_a_module_names_one_that_exists(): void
    {
        Route::middleware('module:finance')
            ->get('app/v1/test-module-name', fn (): null => null)
            ->withoutAuthorization('jen pro test jmen modulů');

        $named = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'module:')) {
                    $named[] = substr($middleware, strlen('module:'));
                }
            }
        }

        $this->assertNotSame([], $named);

        foreach ($named as $module) {
            $this->assertNotNull(
                Module::tryFrom($module),
                "Routa se odvolává na modul `{$module}`, který neexistuje.",
            );
        }
    }

    public function test_a_route_of_a_disabled_module_is_not_served(): void
    {
        Route::middleware('module:finance')
            ->get('app/v1/test-finance', fn (): string => 'ano')
            ->withoutAuthorization('jen pro test middlewaru');

        $this->disable(Module::Finance);
        $this->get('app/v1/test-finance')->assertNotFound();

        $this->enable(Module::Finance);
        $this->get('app/v1/test-finance')->assertOk();
    }

    /**
     * @param  list<string>  $path
     * @return list<string> cesta, na které se modul vrací k sobě; prázdná, když cyklus není
     */
    private function cycleFrom(Module $module, array $path): array
    {
        if (in_array($module->value, $path, true)) {
            return [...$path, $module->value];
        }

        foreach ($module->dependencies() as $dependency) {
            $cycle = $this->cycleFrom($dependency, [...$path, $module->value]);

            if ($cycle !== []) {
                return $cycle;
            }
        }

        return [];
    }

    private function modules(): Modules
    {
        return new Modules(app(Settings::class));
    }

    private function enable(Module ...$modules): void
    {
        foreach ($modules as $module) {
            app(Settings::class)->set($module->setting(), true);
        }
    }

    private function disable(Module ...$modules): void
    {
        foreach ($modules as $module) {
            app(Settings::class)->set($module->setting(), false);
        }
    }
}
