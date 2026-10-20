<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UserFavouritePage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserFavouritePage>
 */
class UserFavouritePageFactory extends Factory
{
    /** @var class-string<UserFavouritePage> */
    protected $model = UserFavouritePage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => Str::limit(fake()->sentence(), 50, ''),
            'page' => Str::limit(fake()->sentence(), 255, ''),
        ];
    }
}
