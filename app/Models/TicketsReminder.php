<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ReminderState;
use Database\Factories\TicketsReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketsReminder extends Model
{
    /** @use HasFactory<TicketsReminderFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'tickets_reminders';

    /** @var list<string> */
    protected $fillable = [
        'ticket_id',
        'user_id',
        'minutes',
        'hours',
        'days',
        'state',
        'self_created',
        'create_date',
        'update_date',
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
            'minutes' => 'integer',
            'hours' => 'integer',
            'days' => 'integer',
            'state' => ReminderState::class,
            'self_created' => 'boolean',
            'create_date' => 'datetime',
            'update_date' => 'datetime',
        ];
    }
}
