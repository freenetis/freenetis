<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IfaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Iface extends Model
{
    /** @use HasFactory<IfaceFactory> */
    use HasFactory, SoftDeletes;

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
