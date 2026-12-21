<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\IfaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Iface extends Model
{
    /** @use HasFactory<IfaceFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $table = 'ifaces';

    /** @var list<string> */
    protected $fillable = [
        'type',
        'device_id',
        'link_id',
        'mac',
        'name',
        'number',
        'wireless_mode',
        'wireless_antenna',
        'wireless_antenna_gain',
        'wireless_antenna_azimuth',
        'port_mode',
        'comment',
    ];

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<Link, $this> */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * Relationships in which this interface is the parent.
     *
     * @return HasMany<IfacesRelationship, $this>
     */
    public function childRelationships(): HasMany
    {
        return $this->hasMany(IfacesRelationship::class, 'parent_iface_id');
    }

    /** @return HasMany<IfacesVlan, $this> */
    public function ifacesVlans(): HasMany
    {
        return $this->hasMany(IfacesVlan::class);
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    /**
     * Relationships in which this interface is the child.
     *
     * @return HasMany<IfacesRelationship, $this>
     */
    public function parentRelationships(): HasMany
    {
        return $this->hasMany(IfacesRelationship::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'device_id' => 'integer',
            'link_id' => 'integer',
            'number' => 'integer',
            'wireless_mode' => 'integer',
            'wireless_antenna' => 'integer',
            'wireless_antenna_gain' => 'integer',
            'wireless_antenna_azimuth' => 'integer',
            'port_mode' => 'integer',
        ];
    }
}
