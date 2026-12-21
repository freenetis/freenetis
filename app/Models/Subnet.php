<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SubnetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subnet extends Model
{
    /** @use HasFactory<SubnetFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $table = 'subnets';

    /** @var list<string> */
    protected $fillable = [
        'speed_group_id',
        'regular_member_speed_class_id',
        'applicant_speed_class_id',
        'OSPF_area_id',
        'name',
        'network_address',
        'redirect',
        'dhcp',
        'dhcp_expired',
        'dns',
    ];

    /** @return BelongsTo<SpeedClass, $this> */
    public function applicantSpeedClass(): BelongsTo
    {
        return $this->belongsTo(SpeedClass::class);
    }

    /** @return BelongsTo<SpeedClass, $this> */
    public function regularMemberSpeedClass(): BelongsTo
    {
        return $this->belongsTo(SpeedClass::class);
    }

    /** @return BelongsTo<SpeedGroup, $this> */
    public function speedGroup(): BelongsTo
    {
        return $this->belongsTo(SpeedGroup::class);
    }

    /**
     * A subnet has one owner, as legacy declares it.
     *
     * @return HasOne<SubnetsOwner, $this>
     */
    public function subnetsOwner(): HasOne
    {
        return $this->hasOne(SubnetsOwner::class);
    }

    /** @return HasMany<AllowedSubnet, $this> */
    public function allowedSubnets(): HasMany
    {
        return $this->hasMany(AllowedSubnet::class);
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class);
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    /** @return BelongsToMany<Cloud, $this> */
    public function clouds(): BelongsToMany
    {
        return $this->belongsToMany(Cloud::class, 'clouds_subnets');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'speed_group_id' => 'integer',
            'regular_member_speed_class_id' => 'integer',
            'applicant_speed_class_id' => 'integer',
            'OSPF_area_id' => 'integer',
            'redirect' => 'boolean',
            'dhcp' => 'boolean',
            'dhcp_expired' => 'boolean',
            'dns' => 'boolean',
        ];
    }
}
