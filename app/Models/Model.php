<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model as Eloquent;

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
     * Čas tak, jak ho posílala stará verze — `Y-m-d H:i:s`.
     *
     * Eloquent serializuje do ISO-8601 s mikrosekundami a `Z`
     * (`2026-03-01T08:30:00.000000Z`); stará verze posílala, co stálo
     * v MySQL, a frontend to tak čte dodnes: buňka bez callbacku hodnotu
     * vypíše, jak přišla, takže ISO tvar je v tabulce vidět i s těmi
     * mikrosekundami. Sloupce, které jsou jen datum, mají formát
     * u přetypování (`date:Y-m-d`).
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
