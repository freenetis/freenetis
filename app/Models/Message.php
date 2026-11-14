<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\SelfCancel;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $table = 'messages';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'text',
        'email_text',
        'sms_text',
        'type',
        'self_cancel',
        'ignore_whitelist',
    ];

    /** @return HasMany<MessagesAutomaticalActivation, $this> */
    public function messagesAutomaticalActivations(): HasMany
    {
        return $this->hasMany(MessagesAutomaticalActivation::class);
    }

    /** @return BelongsToMany<IpAddress, $this> */
    public function ipAddresses(): BelongsToMany
    {
        return $this->belongsToMany(IpAddress::class, 'messages_ip_addresses')
            ->withPivot('user_id', 'comment', 'datetime');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'self_cancel' => SelfCancel::class,
            'ignore_whitelist' => 'boolean',
        ];
    }
}
