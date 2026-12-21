<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ConnectionRequestState;
use Database\Factories\ConnectionRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectionRequest extends Model
{
    /** @use HasFactory<ConnectionRequestFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'connection_requests';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'added_user_id',
        'decided_user_id',
        'state',
        'created_at',
        'decided_at',
        'ip_address',
        'subnet_id',
        'mac_address',
        'device_id',
        'device_type_id',
        'device_template_id',
        'comment',
        'comments_thread_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function addedUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<CommentsThread, $this> */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decidedUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<DeviceTemplate, $this> */
    public function deviceTemplate(): BelongsTo
    {
        return $this->belongsTo(DeviceTemplate::class);
    }

    /** @return BelongsTo<EnumType, $this> */
    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<Subnet, $this> */
    public function subnet(): BelongsTo
    {
        return $this->belongsTo(Subnet::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'added_user_id' => 'integer',
            'decided_user_id' => 'integer',
            'state' => ConnectionRequestState::class,
            'created_at' => 'datetime',
            'decided_at' => 'datetime',
            'subnet_id' => 'integer',
            'device_id' => 'integer',
            'device_type_id' => 'integer',
            'device_template_id' => 'integer',
            'comments_thread_id' => 'integer',
        ];
    }
}
