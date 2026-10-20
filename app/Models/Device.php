<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, SoftDeletes;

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
            'buy_date' => 'date',
            'autobackup_type' => 'integer',
            'autobackup_state' => 'integer',
        ];
    }
}
