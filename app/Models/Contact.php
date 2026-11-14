<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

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
