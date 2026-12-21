<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFavouritePageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFavouritePage extends Model
{
    /** @use HasFactory<UserFavouritePageFactory> */
    use HasFactory;

    protected $table = 'user_favourite_pages';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'title',
        'page',
        'default_page',
        'tenant_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Tenant, $this> the tenant under whose address the page lies, none for "Vše" */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'tenant_id' => 'integer',
            'default_page' => 'boolean',
        ];
    }
}
