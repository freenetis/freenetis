<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ApiAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiAccount extends Model
{
    /** @use HasFactory<ApiAccountFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'api_accounts';

    /** @var list<string> */
    protected $fillable = [
        'username',
        'token',
        'notification_token',
        'enabled',
        'readonly',
        'allowed_paths',
        'user_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ApiAccountLog, $this> */
    public function apiAccountLogs(): HasMany
    {
        return $this->hasMany(ApiAccountLog::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'readonly' => 'boolean',
            'user_id' => 'integer',
        ];
    }
}
