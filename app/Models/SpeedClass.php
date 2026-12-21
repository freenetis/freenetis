<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SpeedClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpeedClass extends Model
{
    /** @use HasFactory<SpeedClassFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'speed_classes';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'd_ceil',
        'd_rate',
        'u_ceil',
        'u_rate',
    ];

    /** @return HasMany<Subnet, $this> */
    public function applicantSubnets(): HasMany
    {
        return $this->hasMany(Subnet::class, 'applicant_speed_class_id');
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    /** @return HasMany<Subnet, $this> */
    public function regularMemberSubnets(): HasMany
    {
        return $this->hasMany(Subnet::class, 'regular_member_speed_class_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'd_ceil' => 'integer',
            'd_rate' => 'integer',
            'u_ceil' => 'integer',
            'u_rate' => 'integer',
        ];
    }
}
