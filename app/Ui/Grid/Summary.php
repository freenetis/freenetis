<?php

declare(strict_types=1);

namespace App\Ui\Grid;

/**
 * Souhrn sloupce pod tabulkou.
 *
 * Počítá se **nad celým odfiltrovaným výsledkem, ne nad stránkou**
 * (rozhodnuto 2026-10-02, kapitola 5.2.5) — součet na stránce by u financí
 * říkal něco jiného, než co uživatel vidí jako výsledek filtru.
 */
enum Summary: string
{
    case Sum = 'sum';
    case Avg = 'avg';
    case Min = 'min';
    case Max = 'max';
    case Count = 'count';
}
