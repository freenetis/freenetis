<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\LogQueueSeverity;
use App\Models\Enums\LogQueueState;
use Database\Factories\LogQueueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogQueue extends Model
{
    /** @use HasFactory<LogQueueFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'log_queues';

    /** @var list<string> */
    protected $fillable = [
        'type',
        'state',
        'created_at',
        'closed_by_user_id',
        'closed_at',
        'description',
        'exception_backtrace',
        'comments_thread_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<CommentsThread, $this> */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => LogQueueSeverity::class,
            'state' => LogQueueState::class,
            'created_at' => 'datetime',
            'closed_by_user_id' => 'integer',
            'closed_at' => 'datetime',
            'comments_thread_id' => 'integer',
        ];
    }
}
