<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CommentsThreadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CommentsThread extends Model
{
    /** @use HasFactory<CommentsThreadFactory> */
    use HasFactory;

    protected $table = 'comments_threads';

    /** @var list<string> */
    protected $fillable = [
        'type',
    ];

    /**
     * Vlákno komentářů patří jednomu záznamu, který ho založil — stará verze
     * to tak čte (`models/comments_thread.php:28`).
     *
     * @return HasOne<Account, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(Account::class);
    }

    /** @return HasOne<ConnectionRequest, $this> */
    public function connectionRequest(): HasOne
    {
        return $this->hasOne(ConnectionRequest::class);
    }

    /** @return HasOne<Job, $this> */
    public function job(): HasOne
    {
        return $this->hasOne(Job::class);
    }

    /** @return HasOne<LogQueue, $this> */
    public function logQueue(): HasOne
    {
        return $this->hasOne(LogQueue::class);
    }

    /** @return HasOne<Request, $this> */
    public function request(): HasOne
    {
        return $this->hasOne(Request::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
