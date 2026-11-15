<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * Typy kontaktů, které kód jmenuje (`Contact_Model`).
     *
     * `type` zůstává číslem, protože je to odkaz do `enum_types`, kam
     * správce přidává vlastní typy (F3.2). Konstanta pojmenovává jen
     * hodnotu, na kterou se kód ptá, a výčet tím neuzavírá.
     */
    public const int ICQ = 18;

    public const int JABBER = 19;

    public const int EMAIL = 20;

    public const int PHONE = 21;

    protected $table = 'contacts';

    /** @var list<string> */
    protected $fillable = [
        'type',
        'value',
        'verify',
    ];

    /** @return HasMany<PrivateUsersContact, $this> */
    public function privateUsersContacts(): HasMany
    {
        return $this->hasMany(PrivateUsersContact::class);
    }

    /** @return BelongsToMany<AddressPoint, $this> */
    public function addressPoints(): BelongsToMany
    {
        return $this->belongsToMany(AddressPoint::class, 'address_points_contacts')
            ->withPivot('comment');
    }

    /** @return BelongsToMany<Country, $this> */
    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'contacts_countries');
    }

    /** @return BelongsToMany<User, $this> */
    /**
     * The kind of contact — a row an administrator may add to.
     *
     * @return BelongsTo<EnumType, $this>
     */
    public function contactType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class, 'type');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'users_contacts')
            ->withPivot('mail_redirection', 'comment');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'verify' => 'boolean',
        ];
    }
}
