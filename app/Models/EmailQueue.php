<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\EmailState;
use Database\Factories\EmailQueueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailQueue extends Model
{
    /** @use HasFactory<EmailQueueFactory> */
    use BelongsToTenant, HasFactory;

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

    /** @return BelongsTo<EmailQueue, $this> */
    public function previousEmailQueue(): BelongsTo
    {
        return $this->belongsTo(EmailQueue::class, 'prev_email_queue_id');
    }

    /** @return HasMany<File, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /** @return HasMany<EmailQueue, $this> */
    public function followingEmailQueues(): HasMany
    {
        return $this->hasMany(EmailQueue::class, 'prev_email_queue_id');
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'prev_email_queue_id' => 'integer',
            'state' => EmailState::class,
            'access_time' => 'datetime',
            'create_date' => 'datetime',
        ];
    }
}
