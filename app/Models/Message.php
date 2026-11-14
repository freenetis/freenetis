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

    /**
     * Typy přesměrování, které výpis členů umí pojmenovat
     * (`Message_Model`).
     *
     * `type` zůstává číslem: dvě konstanty staré verze si berou totéž
     * číslo 20 a v datech jsou pod ním obě zprávy, takže výčet by na něj
     * nestačil (F3.2). Co pod žádnou z těchhle hodnot nepadne, je ve
     * výpisu „zpráva uživatele", stejně jako ve staré verzi.
     */
    public const int USER = 0;

    public const int INTERRUPTED_MEMBERSHIP = 4;

    public const int DEBTOR = 5;

    public const int PAYMENT_NOTICE = 6;

    public const int UNALLOWED_CONNECTING_PLACE = 7;

    public const int CONNECTION_TEST_EXPIRED = 16;

    public const int FORMER_MEMBER = 19;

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
