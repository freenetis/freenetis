<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\DeviceAdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceAdmin extends Model
{
    /** @use HasFactory<DeviceAdminFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'device_admins';

    /** @var list<string> */
    protected $fillable = [
        'device_id',
        'user_id',
    ];

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'user_id' => 'integer',
        ];
    }
}
