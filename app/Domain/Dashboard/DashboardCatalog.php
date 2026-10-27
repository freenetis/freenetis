<?php

declare(strict_types=1);

namespace App\Domain\Dashboard;

use App\Models\User;
use App\Models\UserDashboard;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;

/**
 * Úvodní stránka konkrétního uživatele (5.17).
 *
 * Výchozí rozložení je jedno pro všechny a skládá se z toho, co uživatel
 * smí vidět; jeho vlastní pořadí a skrytí jde přes to. Widget, který
 * v uloženém rozložení ještě není (přibyl s novou verzí), se přidá na
 * konec a je vidět — jinak by se o něm uživatel nedozvěděl.
 */
final readonly class DashboardCatalog
{
    public function __construct(
        private WidgetRegistry $registry,
        private Modules $modules,
    ) {}

    /** @return list<Placement> */
    public function for(User $user): array
    {
        $layout = $this->layoutOf($user);
        $available = $this->available($user);

        // Řazení je stabilní, takže widgety mimo uložené rozložení zůstanou
        // za ním ve výchozím pořadí.
        $order = static fn (WidgetDefinition $widget): int => $layout->position($widget->id) ?? PHP_INT_MAX;
        usort($available, static fn (WidgetDefinition $a, WidgetDefinition $b): int => $order($a) <=> $order($b));

        return array_map(
            static fn (WidgetDefinition $widget): Placement => new Placement($widget, $layout->hides($widget->id)),
            $available,
        );
    }

    public function allows(User $user, string $id): bool
    {
        foreach ($this->available($user) as $widget) {
            if ($widget->id === $id) {
                return true;
            }
        }

        return false;
    }

    /** @return list<WidgetDefinition> */
    private function available(User $user): array
    {
        return array_values(array_filter(
            $this->registry->all(),
            fn (WidgetDefinition $widget): bool => $this->visibleTo($widget, $user),
        ));
    }

    private function visibleTo(WidgetDefinition $widget, User $user): bool
    {
        if ($widget->module instanceof Module && ! $this->modules->enabled($widget->module)) {
            return false;
        }

        return $widget->permission === null || $user->can($widget->permission);
    }

    private function layoutOf(User $user): DashboardLayout
    {
        $stored = UserDashboard::query()->where('user_id', $user->id)->value('layout');

        return is_array($stored) ? DashboardLayout::fromArray($stored) : DashboardLayout::empty();
    }
}
