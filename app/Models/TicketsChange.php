<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TicketsChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TicketsChange extends Model
{
    /** @use HasFactory<TicketsChangeFactory> */
    use HasFactory;

    protected $table = 'tickets_changes';

    /** @var list<string> */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'create_date',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ticket_id' => 'integer',
            'user_id' => 'integer',
            'create_date' => 'datetime',
        ];
    }
}
