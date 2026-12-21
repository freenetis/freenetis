<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Domain\Tenants\Queries\OfferedModules;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;

/**
 * A module is on only when everything it depends on is on. The legacy `module::e()` answers by the single
 * switch, so an enabled monitoring would ask networks that are off.
 *
 * A feature of the installation is switched in its settings. Any other module the type of a tenant offers and
 * the tenant switches, as legacy did; it is asked in the tenant the question is about, and in the view "Vše" of
 * several tenants it is on where it is on in any of them.
 */
final class Modules
{
    /** @var array<int, array<string, true>>|null */
    private ?array $offered = null;

    public function __construct(
        private readonly Settings $settings,
        private readonly Tenancy $tenancy,
        private readonly OfferedModules $offers,
    ) {}

    /**
     * `Settings` holds the switches and forgets them on change, so only the offer of the types is memoised here.
     * `ModulesTest` guards that the dependency graph has no cycle, so the recursion ends.
     */
    public function enabled(Module $module): bool
    {
        if ($module->ofInstallation()) {
            return $this->settings->bool($module->setting())
                && array_all($module->dependencies(), fn (Module $dependency): bool => $this->enabled($dependency));
        }

        $current = $this->tenancy->current();
        $tenants = $current !== null ? [$current] : ($this->tenancy->visible() ?? []);

        return $tenants !== [] && array_all($tenants, fn (int $tenant): bool => $this->tenancy->about(
            $tenant,
            fn (): bool => $this->enabledIn($tenant, $module),
        ));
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

    /** The type of a tenant changed what it offers. */
    public function forget(): void
    {
        $this->offered = null;
    }

    private function enabledIn(int $tenant, Module $module): bool
    {
        if (! $module->ofInstallation() && ! isset(($this->offered ??= $this->offers->all())[$tenant][$module->value])) {
            return false;
        }

        if (! $this->settings->bool($module->setting())) {
            return false;
        }

        return array_all($module->dependencies(), fn (Module $dependency): bool => $this->enabledIn($tenant, $dependency));
    }
}
