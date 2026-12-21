<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * The row that puts a message on an address, and says when it was put
 * there.
 *
 * It is a pivot with a class of its own only so that `datetime` is cast:
 * an attribute of a plain pivot keeps whatever the driver returned, which
 * for a Postgres timestamp is a string with microseconds and an offset.
 */
class MessageIpAddress extends Pivot
{
    use BelongsToTenant;

    protected $table = 'messages_ip_addresses';

    public $incrementing = false;

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'datetime' => 'datetime',
        ];
    }
}
