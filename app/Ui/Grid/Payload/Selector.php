<?php

declare(strict_types=1);

namespace App\Ui\Grid\Payload;

use App\Ui\Grid\GridState;

/**
 * Přepínač počtu řádků na stránku.
 *
 * Ve staré verzi záviselo na tom, že `items_per_page` je v URL
 * jedinečným segmentem; nově je to parametr pojmenovaný podle gridu.
 */
final class Selector
{
    public const int INCREASE = 50;

    public const int MINIMUM = 50;

    public const int MAX_MULTIPLIER = 4;

    /** @return array<string, mixed> */
    public static function of(GridState $state, GridLinks $links): array
    {
        return [
            'base_url' => $links->to($state, ['per_page' => null]),
            'current' => $state->perPage,
            'selector_increase' => self::INCREASE,
            'selector_min' => self::MINIMUM,
            'selector_max_multiplier' => self::MAX_MULTIPLIER,
        ];
    }
}
