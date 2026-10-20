<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DhcpLeaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DhcpLease extends Model
{
    /** @use HasFactory<DhcpLeaseFactory> */
    use HasFactory;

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
