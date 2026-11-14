<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DeviceActiveLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    /** @return BelongsToMany<Device, $this> */
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_active_links_map')
            ->withPivot('type');
    }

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
