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
final readonly class Modules
{
    public function __construct(private Settings $settings) {}

    /**
     * Stav se tu nepamatuje: hodnoty drží `Settings` a zahodí je, jakmile
     * se nastavení změní. Druhá vrstva paměti by po přepnutí modulu
     * odpovídala podle starého stavu, a protože ji nikdo nezahazoval, drželo
     * by to až do konce požadavku. Že graf závislostí nemá cyklus — a tedy
     * že tahle rekurze skončí — hlídá `ModulesTest`.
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
}
