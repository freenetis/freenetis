<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceEngineerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeviceEngineer extends Model
{
    /** @use HasFactory<DeviceEngineerFactory> */
    use HasFactory;

    protected $table = 'device_engineers';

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
