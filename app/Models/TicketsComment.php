<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TicketsCommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketsComment extends Model
{
    /** @use HasFactory<TicketsCommentFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'tickets_comments';

    /** @var list<string> */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'comment',
        'create_date',
    ];

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
