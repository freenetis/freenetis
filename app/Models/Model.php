<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Eloquent;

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
}
