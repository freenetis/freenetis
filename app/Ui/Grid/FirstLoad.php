<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Support\Settings\Settings;

/**
 * Tabulka, kterou si správce nechal skrýt, dokud se uživatel nezeptá.
 *
 * `grid_hide_on_first_load` zapínají velké instalace, kde výpis bez
 * zúžení znamená dotaz nad celou tabulkou (#442). Stará verze se ptá
 * `Filter_form::is_first_load()`, což je ve skutečnosti „přišel filtr?“
 * (`libraries/Filter_form.php:452`). Hledání je totéž zúžení, jen jinou
 * cestou, takže se počítá stejně — ve staré verzi nebylo.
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
