<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\UsersKeyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsersKey extends Model
{
    /** @use HasFactory<UsersKeyFactory> */
    use Audited, BelongsToTenant, HasFactory;

    protected $table = 'users_keys';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'key',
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
        ];
    }
}
