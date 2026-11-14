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

    /**
     * `device_active_links_map.type` rozhoduje, na co `device_id` míří:
     * na zařízení, nebo na šablonu. Stará verze podle toho mění join
     * (`models/device_active_link.php:203`) a tytéž konstanty používá
     * při každém zápisu i mazání.
     */
    public const int TYPE_DEVICE = 1;

    public const int TYPE_TEMPLATE = 2;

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

    /**
     * Jen řádky typu „zařízení". Bez toho by se mezi zařízení připletly
     * šablony: `device_id` je u typu 2 id z `device_templates` a rozsahy
     * id se překrývají, takže by join tiše vrátil cizí řádek.
     *
     * @return BelongsToMany<Device, $this>
     */
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_active_links_map')
            ->withPivot('type')
            ->wherePivot('type', self::TYPE_DEVICE);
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
