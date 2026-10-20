<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tickets';

    /** @var list<string> */
    protected $fillable = [
        'remote_identifier',
        'user_id',
        'member_id',
        'address_point_id',
        'email_queue_id',
        'type',
        'title',
        'name',
        'email',
        'phone',
        'comment',
        'duration',
        'state',
        'priority',
        'planned_date_start',
        'planned_date_end',
        'agreed_date',
        'done_date',
        'auto_close_date',
        'create_date',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'member_id' => 'integer',
            'address_point_id' => 'integer',
            'email_queue_id' => 'integer',
            'type' => 'integer',
            'state' => 'integer',
            'priority' => 'integer',
            'planned_date_start' => 'date',
            'planned_date_end' => 'date',
            'agreed_date' => 'datetime',
            'done_date' => 'datetime',
            'auto_close_date' => 'date',
            'create_date' => 'datetime',
        ];
    }
}
