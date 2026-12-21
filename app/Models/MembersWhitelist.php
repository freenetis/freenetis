<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembersWhitelistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembersWhitelist extends Model
{
    /** @use HasFactory<MembersWhitelistFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'members_whitelists';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'permanent',
        'since',
        'until',
        'comment',
        'user_id',
    ];

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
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
            'member_id' => 'integer',
            'permanent' => 'boolean',
            'since' => 'date:Y-m-d',
            'until' => 'date:Y-m-d',
            'user_id' => 'integer',
        ];
    }
}
