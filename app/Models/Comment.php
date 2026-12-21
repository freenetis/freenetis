<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'comments';

    /** @var list<string> */
    protected $fillable = [
        'comments_thread_id',
        'user_id',
        'text',
        'datetime',
    ];

    /** @return BelongsTo<CommentsThread, $this> */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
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
            'comments_thread_id' => 'integer',
            'user_id' => 'integer',
            'datetime' => 'datetime',
        ];
    }
}
