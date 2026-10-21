<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

/**
 * Jak se podmínky skládají.
 *
 * Vnořené skupiny (A a zároveň B nebo C) přijdou novou verzí tvaru `v` —
 * dnes je nepotřebuje nikdo, ani dnešní `Filter_form` je neumí.
 */
enum FilterMatch: string
{
    case All = 'all';
    case Any = 'any';
}
