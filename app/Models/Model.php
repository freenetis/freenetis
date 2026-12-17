<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Config;

/**
 * Legacy kept no record times: only `connection_requests` and `log_queues`
 * have `created_at`/`updated_at`, as their own columns, so `$timestamps`
 * would write columns that do not exist.
 */
abstract class Model extends Eloquent
{
    public $timestamps = false;

    /**
     * With the offset: Postgres reads a naive string in the session time zone, so
     * a zoned `Carbon` would shift the instant on write.
     */
    protected $dateFormat = 'Y-m-d H:i:sP';

    /**
     * `Y-m-d H:i:s` as legacy sent it; the frontend prints a cell without a
     * callback as it came. Date-only columns carry their format in the cast.
     *
     * Stored in UTC, but legacy wrote and showed Prague time and the conversion
     * reads naive MySQL values as Prague time, so the value is converted back to
     * `app.timezone` explicitly, however Carbon came by it.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)
            ->setTimezone(Config::string('app.timezone'))
            ->format('Y-m-d H:i:s');
    }
}
