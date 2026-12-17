<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Support\Settings\Settings;

/**
 * A module is on only when everything it depends on is on. The legacy `module::e()` answers by the single
 * switch, so an enabled monitoring would ask networks that are off.
 */
final readonly class Modules
{
    public function __construct(private Settings $settings) {}

    /**
     * Nothing is memoised here: `Settings` holds the values and forgets them on change, a second cache would go stale.
     * `ModulesTest` guards that the dependency graph has no cycle, so the recursion ends.
     */
    public function enabled(Module $module): bool
    {
        if (! $this->settings->bool($module->setting())) {
            return false;
        }

        foreach ($module->dependencies() as $dependency) {
            if (! $this->enabled($dependency)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, bool> */
    public function all(): array
    {
        $state = [];
        foreach (Module::cases() as $module) {
            $state[$module->value] = $this->enabled($module);
        }

        return $state;
    }
}
