<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EmailQueueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EmailQueue extends Model
{
    /** @use HasFactory<EmailQueueFactory> */
    use HasFactory;

    protected $table = 'email_queues';

    /** @var list<string> */
    protected $fillable = [
        'message_id',
        'prev_email_queue_id',
        'from',
        'from_name',
        'to',
        'to_name',
        'subject',
        'body',
        'body_plain_text',
        'state',
        'access_time',
        'create_date',
        'hash',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'prev_email_queue_id' => 'integer',
            'state' => 'integer',
            'access_time' => 'datetime',
            'create_date' => 'datetime',
        ];
    }
}
