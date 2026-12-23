<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archives;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Contracts\Archivable;
use App\Models\Enums\DeviceLinkTarget;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model implements Archivable
{
    /** @use HasFactory<DeviceFactory> */
    use Archives, BelongsToTenant, HasFactory;

    protected $table = 'devices';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'address_point_id',
        'name',
        'type',
        'trade_name',
        'operating_system',
        'PPPoE_logging_in',
        'login',
        'password',
        'access_time',
        'price',
        'payment_rate',
        'buy_date',
        'comment',
        'autobackup_type',
        'autobackup_state',
    ];

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class);
    }

    /** @return HasMany<DeviceAdmin, $this> */
    public function deviceAdmins(): HasMany
    {
        return $this->hasMany(DeviceAdmin::class);
    }

    /** @return HasMany<DeviceEngineer, $this> */
    public function deviceEngineers(): HasMany
    {
        return $this->hasMany(DeviceEngineer::class);
    }

    /** @return HasMany<DhcpLease, $this> */
    public function dhcpLeases(): HasMany
    {
        return $this->hasMany(DhcpLease::class);
    }

    /** @return HasMany<Iface, $this> */
    public function ifaces(): HasMany
    {
        return $this->hasMany(Iface::class);
    }

    /** @return HasMany<MonitorHost, $this> */
    public function monitorHosts(): HasMany
    {
        return $this->hasMany(MonitorHost::class);
    }

    /**
     * Device rows only: for type 2 `device_id` holds a template id
     * (`DeviceLinkTarget::Template`).
     *
     * @return BelongsToMany<DeviceActiveLink, $this>
     */
    public function activeLinks(): BelongsToMany
    {
        return $this->belongsToMany(DeviceActiveLink::class, 'device_active_links_map')
            ->withPivot('type')
            ->wherePivot('type', DeviceLinkTarget::Device);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'address_point_id' => 'integer',
            'type' => 'integer',
            'operating_system' => 'integer',
            'PPPoE_logging_in' => 'boolean',
            'access_time' => 'datetime',
            'price' => 'decimal:2',
            'payment_rate' => 'decimal:2',
            'buy_date' => 'date:Y-m-d',
            'autobackup_type' => 'integer',
            'autobackup_state' => 'integer',
        ];
    }
}
