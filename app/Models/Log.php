<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\LogAction;
use Database\Factories\LogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Log extends Model
{
    /** @use HasFactory<LogFactory> */
    use HasFactory;

    protected $table = 'logs';

    /** @var list<string> */
    protected $fillable = [
        'table_name',
        'values',
        'time',
        'action',
        'object_id',
        'user_id',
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
            'values' => 'array',
            'time' => 'datetime',
            'action' => LogAction::class,
            'object_id' => 'integer',
            'user_id' => 'integer',
        ];
    }
}
