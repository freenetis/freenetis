<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TicketsChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketsChange extends Model
{
    /** @use HasFactory<TicketsChangeFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'tickets_changes';

    /** @var list<string> */
    protected $fillable = [
        'ticket_id',
        'user_id',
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

    /** @return HasMany<TicketsChangesDetail, $this> */
    public function ticketsChangesDetails(): HasMany
    {
        return $this->hasMany(TicketsChangesDetail::class);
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
