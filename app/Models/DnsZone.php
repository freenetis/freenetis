<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DnsZoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DnsZone extends Model
{
    /** @use HasFactory<DnsZoneFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'dns_zones';

    /** @var list<string> */
    protected $fillable = [
        'zone',
        'fqdn',
        'ttl',
        'nameserver',
        'email',
        'sn',
        'refresh',
        'retry',
        'expire',
        'nx',
        'ip_address_id',
        'access_time',
    ];

    /** @return BelongsTo<IpAddress, $this> */
    public function ipAddress(): BelongsTo
    {
        return $this->belongsTo(IpAddress::class);
    }

    /** @return HasMany<DnsRecord, $this> */
    public function dnsRecords(): HasMany
    {
        return $this->hasMany(DnsRecord::class);
    }

    /** @return BelongsToMany<IpAddress, $this> */
    public function mappedIpAddresses(): BelongsToMany
    {
        return $this->belongsToMany(IpAddress::class, 'dns_zones_map');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ip_address_id' => 'integer',
            'access_time' => 'datetime',
        ];
    }
}
