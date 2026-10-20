<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceAdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeviceAdmin extends Model
{
    /** @use HasFactory<DeviceAdminFactory> */
    use HasFactory;

    protected $table = 'device_admins';

    /** @var list<string> */
    protected $fillable = [
        'device_id',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'user_id' => 'integer',
        ];
    }
}
