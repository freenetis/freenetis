<?php

declare(strict_types=1);

namespace App\Support\Modules;

use App\Support\Settings\Settings;

/**
 * Jestli je modul zapnutý — včetně toho, na čem stojí.
 *
 * Stará verze závislosti vyjmenovává (`controllers/settings.php:34`), ale
 * při dotazu je neprochází: `module::e('monitoring')` odpoví podle jediného
 * přepínače, i když `networks` běží vypnutý. Tady modul zapnutý **není**,
 * dokud neběží všechno, na čem stojí — jinak se zapnutý monitoring ptá sítí,
 * které neexistují.
 */
final class Modules
{
    /** @var array<string, bool> */
    private array $resolved = [];

    public function __construct(private readonly Settings $settings) {}

    public function enabled(Module $module): bool
    {
        if (isset($this->resolved[$module->value])) {
            return $this->resolved[$module->value];
        }

        // Rozepsané kvůli cyklu: závislost se ptá dřív, než se uloží výsledek.
        $this->resolved[$module->value] = false;

        $enabled = $this->settings->bool($module->setting());
        foreach ($module->dependencies() as $dependency) {
            $enabled = $enabled && $this->enabled($dependency);
        }

        return $this->resolved[$module->value] = $enabled;
    }

    /**
     * Stav všech modulů — tak ho dostane frontend v `/version` (5.3).
     *
     * @return array<string, bool>
     */
    public function all(): array
    {
        $state = [];
        foreach (Module::cases() as $module) {
            $state[$module->value] = $this->enabled($module);
        }

        return $state;
    }

    /** Zahodí zapamatovaný stav; používá se po změně nastavení. */
    public function forget(): void
    {
        $this->resolved = [];
    }
}
