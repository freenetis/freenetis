<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\VoteChoice;
use App\Models\Enums\VotedKind;
use Database\Factories\VoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    /** @use HasFactory<VoteFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'votes';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'type',
        'fk_id',
        'aro_group_id',
        'priority',
        'vote',
        'time',
        'comment',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'type' => VotedKind::class,
            'fk_id' => 'integer',
            'aro_group_id' => 'integer',
            'priority' => 'integer',
            'vote' => VoteChoice::class,
            'time' => 'datetime',
        ];
    }
}
