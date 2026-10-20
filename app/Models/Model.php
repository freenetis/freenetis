<?php

declare(strict_types=1);

namespace App\Models;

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
}
