<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SubnetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subnet extends Model
{
    /** @use HasFactory<SubnetFactory> */
    use HasFactory, SoftDeletes;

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
