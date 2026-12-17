<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UserFavouritePage;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserFavouritePage>
 */
class UserFavouritePageFactory extends Factory
{
    /** @var class-string<UserFavouritePage> */
    protected $model = UserFavouritePage::class;

    /** @var list<array{string, string}> title, page */
    private const array PAGES = [
        ['Členové', 'members/show_all'],
        ['Zařízení', 'devices/show_all'],
        ['Tikety', 'tickets/show_all'],
        ['VLANy', 'vlans/show_all'],
        ['Podsítě', 'subnets/show_all'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$title, $page] = Czech::pick(self::PAGES);

        return [
            'user_id' => User::factory(),
            'title' => $title,
            'page' => $page,
        ];
    }
}
