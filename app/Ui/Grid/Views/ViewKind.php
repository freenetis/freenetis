<?php

declare(strict_types=1);

namespace App\Ui\Grid\Views;

/**
 * Pojmenovaný pohled, nebo poslední použitý stav bez názvu.
 *
 * Koncept je to, co měl uživatel naposled nastavené. Je na serveru proto,
 * aby měl na notebooku i na telefonu totéž (kapitola 5.2.5).
 */
enum ViewKind: string
{
    case Saved = 'saved';
    case Draft = 'draft';
}
