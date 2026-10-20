<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TicketsCommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TicketsComment extends Model
{
    /** @use HasFactory<TicketsCommentFactory> */
    use HasFactory;

    protected $table = 'tickets_comments';

    /** @var list<string> */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'comment',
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
