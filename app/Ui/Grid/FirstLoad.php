<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Support\Settings\Settings;

/**
 * Tabulka, kterou si správce nechal skrýt, dokud se uživatel nezeptá.
 *
 * `grid_hide_on_first_load` zapínají velké instalace, kde výpis bez
 * zúžení znamená dotaz nad celou tabulkou (#442). Stará verze se ptá
 * `Filter_form::is_first_load()`, což je „nepřišel filtr“ — a navíc
 * „přišel z výchozího uloženého pohledu“ (`libraries/Filter_form.php:452`),
 * takže tabulku skryje i tehdy, když se podle něčeho filtruje. Uložené
 * pohledy jsou tu `grid_views` a filtr z nich chodí stejnou cestou jako
 * z adresy, takže se ten druhý případ nerozlišuje: skrývá se, dokud
 * zúžení není žádné. Hledání je totéž zúžení jinou cestou, takže se
 * počítá taky — ve staré verzi nebylo.
 */
final readonly class FirstLoad
{
    public function __construct(private Settings $settings) {}

    public function hidesGrid(GridState $state): bool
    {
        return $this->settings->bool('grid_hide_on_first_load')
            && $state->filter->filter->isEmpty()
            && $state->search === '';
    }
}
