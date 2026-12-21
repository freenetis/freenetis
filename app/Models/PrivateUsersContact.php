<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\PrivateUsersContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivateUsersContact extends Model
{
    /** @use HasFactory<PrivateUsersContactFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'private_users_contacts';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'contact_id',
        'description',
    ];

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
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
            'user_id' => 'integer',
            'contact_id' => 'integer',
        ];
    }
}
