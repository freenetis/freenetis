<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DnsZoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DnsZone extends Model
{
    /** @use HasFactory<DnsZoneFactory> */
    use HasFactory;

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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ip_address_id' => 'integer',
            'access_time' => 'datetime',
        ];
    }
}
