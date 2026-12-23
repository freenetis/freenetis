<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\SelfCancel;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * `type` stays an integer: two legacy constants share the number 20 and the
     * data hold both messages under it. Anything outside these values is listed
     * as a user message, as in legacy.
     */
    public const int USER = 0;

    public const int INTERRUPTED_MEMBERSHIP = 4;

    public const int DEBTOR = 5;

    public const int PAYMENT_NOTICE = 6;

    public const int UNALLOWED_CONNECTING_PLACE = 7;

    public const int CONNECTION_TEST_EXPIRED = 16;

    public const int FORMER_MEMBER = 19;

    public const int BIG_DEBTOR = 20;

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
