<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\LinkMedium;
use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'links';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'medium',
        'bitrate',
        'duplex',
        'wireless_ssid',
        'wireless_norm',
        'wireless_frequency',
        'wireless_channel',
        'wireless_channel_width',
        'wireless_polarization',
        'comment',
        'gps',
    ];

    /** @return HasMany<Iface, $this> */
    public function ifaces(): HasMany
    {
        return $this->hasMany(Iface::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'medium' => LinkMedium::class,
            'bitrate' => 'integer',
            'duplex' => 'boolean',
            'wireless_norm' => 'integer',
            'wireless_frequency' => 'integer',
            'wireless_channel' => 'integer',
            'wireless_channel_width' => 'integer',
            'wireless_polarization' => 'integer',
        ];
    }
}
