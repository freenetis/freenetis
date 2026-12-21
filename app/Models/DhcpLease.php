<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DhcpLeaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DhcpLease extends Model
{
    /** @use HasFactory<DhcpLeaseFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'dhcp_leases';

    /** @var list<string> */
    protected $fillable = [
        'device_id',
        'ip_address',
        'mac_address',
        'hostname',
        'start',
        'end',
        'count',
    ];

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'start' => 'datetime',
            'end' => 'datetime',
            'count' => 'integer',
        ];
    }
}
