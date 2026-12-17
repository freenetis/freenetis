<?php

declare(strict_types=1);

namespace Tests\Feature\Modules;

use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unlike the old version, which lists the dependencies of a module
 * (`controllers/settings.php`) and never walks them, a module is off
 * here while anything it stands on is off.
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

    /** A cycle would make the question about a module loop, and the graph is written by hand. */
    public function test_no_module_stands_on_itself(): void
    {
        foreach (Module::cases() as $module) {
            $cycle = $this->cycleFrom($module, []);

            $this->assertSame([], $cycle, 'The dependencies of the modules come back to themselves: '.implode(' → ', $cycle));
        }
    }

    /**
     * @param  list<string>  $path
     * @return list<string> the path a module comes back to itself by; empty when there is no cycle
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
