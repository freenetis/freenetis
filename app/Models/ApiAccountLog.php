<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ApiRequestKind;
use Database\Factories\ApiAccountLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiAccountLog extends Model
{
    /** @use HasFactory<ApiAccountLogFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'api_account_logs';

    /** @var list<string> */
    protected $fillable = [
        'api_account_id',
        'type',
        'date',
        'description',
        'responsible_user_id',
    ];

    /** @return BelongsTo<ApiAccount, $this> */
    public function apiAccount(): BelongsTo
    {
        return $this->belongsTo(ApiAccount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_account_id' => 'integer',
            'type' => ApiRequestKind::class,
            'date' => 'datetime',
            'responsible_user_id' => 'integer',
        ];
    }
}
