<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\SmsDirection;
use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsMessage extends Model
{
    /** @use HasFactory<SmsMessageFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'sms_messages';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'sms_message_id',
        'stamp',
        'send_date',
        'text',
        'sender',
        'receiver',
        'driver',
        'type',
        'state',
        'message',
    ];

    /** @return BelongsTo<SmsMessage, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(SmsMessage::class, 'sms_message_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SmsMessage, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sms_message_id' => 'integer',
            'stamp' => 'datetime',
            'send_date' => 'datetime',
            'driver' => 'integer',
            'type' => SmsDirection::class,
            'state' => 'integer',
        ];
    }
}
