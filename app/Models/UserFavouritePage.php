<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFavouritePageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'default_page' => 'boolean',
        ];
    }
}
