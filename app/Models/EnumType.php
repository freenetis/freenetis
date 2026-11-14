<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EnumTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnumType extends Model
{
    /** @use HasFactory<EnumTypeFactory> */
    use HasFactory;

    protected $table = 'enum_types';

    /** @var list<string> */
    protected $fillable = [
        'type_id',
        'value',
        'read_only',
    ];

    /** @return BelongsTo<EnumTypeName, $this> */
    public function typeName(): BelongsTo
    {
        return $this->belongsTo(EnumTypeName::class, 'type_id');
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'device_type_id');
    }

    /** @return HasMany<DeviceTemplate, $this> */
    public function deviceTemplates(): HasMany
    {
        return $this->hasMany(DeviceTemplate::class);
    }

    /** @return HasMany<Fee, $this> */
    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class, 'type_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type_id' => 'integer',
            'read_only' => 'boolean',
        ];
    }
}
