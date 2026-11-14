<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Config;

/**
 * Společný předek modelů nad převedeným schématem.
 *
 * Stará verze si časy záznamů nevedla — `created_at`/`updated_at` mají jen
 * `connection_requests` a `log_queues`, a to jako vlastní sloupce, ne jako
 * dvojici, kterou Eloquent plní sám. Zapnuté `$timestamps` by se proto
 * pokoušelo psát sloupce, které nikde nejsou.
 */
abstract class Model extends Eloquent
{
    public $timestamps = false;

    /**
     * Čas jde do databáze i s posunem.
     *
     * Bez něj Eloquent zformátuje `Y-m-d H:i:s` v tom pásmu, které ta
     * hodnota zrovna nese, a Postgres naivní řetězec přečte v pásmu
     * sezení: správně ozónovaný `Carbon` by při zápisu o svůj posun
     * přišel a okamžik by se tím posunul. S posunem v řetězci je zápis
     * i čtení týž okamžik, ať hodnota přijde odkudkoli.
     */
    protected $dateFormat = 'Y-m-d H:i:sP';

    /**
     * Čas tak, jak ho posílala stará verze — `Y-m-d H:i:s`.
     *
     * Eloquent serializuje do ISO-8601 s mikrosekundami a `Z`
     * (`2026-03-01T08:30:00.000000Z`); stará verze posílala, co stálo
     * v MySQL, a frontend to tak čte dodnes: buňka bez callbacku hodnotu
     * vypíše, jak přišla, takže ISO tvar je v tabulce vidět i s těmi
     * mikrosekundami. Sloupce, které jsou jen datum, mají formát
     * u přetypování (`date:Y-m-d`).
     *
     * Tvar sám nestačí — čte se i **které** hodiny. Ukládá se v UTC,
     * ale stará verze psala i zobrazovala pražský čas a převod z MySQL
     * naivní hodnoty jako pražské vykládá (N3), takže bez převodu zpátky
     * by každý importovaný údaj byl o hodinu nebo dvě dřív, než co stojí
     * ve staré verzi. Pásmo je `app.timezone` a dostává ho i sezení
     * Postgresu; převádí se tu znovu a výslovně, aby na hodnotě
     * nezáleželo, jak se Carbon k té hodnotě dostal.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)
            ->setTimezone(Config::string('app.timezone'))
            ->format('Y-m-d H:i:s');
    }
}
