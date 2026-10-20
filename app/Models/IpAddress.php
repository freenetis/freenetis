<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IpAddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IpAddress extends Model
{
    /** @use HasFactory<IpAddressFactory> */
    use HasFactory;

    protected $table = 'ip_addresses';

    /** @var list<string> */
    protected $fillable = [
        'iface_id',
        'subnet_id',
        'speed_group_id',
        'speed_class_id',
        'member_id',
        'ip_address',
        'dhcp',
        'gateway',
        'service',
        'dns',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'iface_id' => 'integer',
            'subnet_id' => 'integer',
            'speed_group_id' => 'integer',
            'speed_class_id' => 'integer',
            'member_id' => 'integer',
            'dhcp' => 'boolean',
            'gateway' => 'boolean',
            'service' => 'boolean',
            'dns' => 'boolean',
        ];
    }
}
