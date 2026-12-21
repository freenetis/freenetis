<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\CommentsThreadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CommentsThread extends Model
{
    /** @use HasFactory<CommentsThreadFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'comments_threads';

    /** @var list<string> */
    protected $fillable = [
        'type',
    ];

    /**
     * A comment thread belongs to the one record that created it, as legacy
     * reads it.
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
