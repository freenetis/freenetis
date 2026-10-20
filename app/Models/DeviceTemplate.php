<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeviceTemplate extends Model
{
    /** @use HasFactory<DeviceTemplateFactory> */
    use HasFactory;

    protected $table = 'device_templates';

    /** @var list<string> */
    protected $fillable = [
        'enum_type_id',
        'name',
        'values',
        'default',
        'autobackup_type',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enum_type_id' => 'integer',
            'values' => 'array',
            'default' => 'boolean',
            'autobackup_type' => 'integer',
        ];
    }
}
