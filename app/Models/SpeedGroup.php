<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SpeedGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpeedGroup extends Model
{
    /** @use HasFactory<SpeedGroupFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'speed_groups';

    /** @var list<string> */
    protected $fillable = [
        'speed_group_id',
        'name',
        'd_ceil',
        'u_ceil',
    ];

    /** @return BelongsTo<SpeedGroup, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SpeedGroup::class, 'speed_group_id');
    }

    /** @return HasMany<SpeedGroup, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(SpeedGroup::class);
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    /** @return HasMany<Subnet, $this> */
    public function subnets(): HasMany
    {
        return $this->hasMany(Subnet::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'speed_group_id' => 'integer',
            'd_ceil' => 'integer',
            'u_ceil' => 'integer',
        ];
    }
}
