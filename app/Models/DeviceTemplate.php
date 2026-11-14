<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceTemplate extends Model
{
    /** @use HasFactory<DeviceTemplateFactory> */
    use HasFactory;

    protected $table = 'device_templates';

    /** @var list<string> */
    protected $fillable = [
        'enum_type_id',
        'name',
        'values',
        'default',
        'autobackup_type',
    ];

    /** @return BelongsTo<EnumType, $this> */
    public function enumType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class);
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enum_type_id' => 'integer',
            'values' => 'array',
            'default' => 'boolean',
            'autobackup_type' => 'integer',
        ];
    }
}
