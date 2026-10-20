<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceActiveLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeviceActiveLink extends Model
{
    /** @use HasFactory<DeviceActiveLinkFactory> */
    use HasFactory;

    protected $table = 'device_active_links';

    /** @var list<string> */
    protected $fillable = [
        'url_pattern',
        'name',
        'title',
        'show_in_user_grid',
        'show_in_grid',
        'as_form',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'show_in_user_grid' => 'boolean',
            'show_in_grid' => 'boolean',
            'as_form' => 'boolean',
        ];
    }
}
