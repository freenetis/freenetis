<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\MonitorState;
use Database\Factories\MonitorHostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorHost extends Model
{
    /** @use HasFactory<MonitorHostFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'monitor_hosts';

    /** @var list<string> */
    protected $fillable = [
        'device_id',
        'state',
        'state_changed',
        'state_changed_date',
        'last_attempt_date',
        'last_notification_date',
    ];

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'state' => MonitorState::class,
            'state_changed' => 'boolean',
            'state_changed_date' => 'datetime',
            'last_attempt_date' => 'datetime',
            'last_notification_date' => 'datetime',
        ];
    }
}
