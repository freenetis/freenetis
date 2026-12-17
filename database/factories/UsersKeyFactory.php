<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UsersKey;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UsersKey>
 */
class UsersKeyFactory extends Factory
{
    /** @var class-string<UsersKey> */
    protected $model = UsersKey::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI'.Str::random(43).' '.Czech::faker()->userName().'@notebook',
        ];
    }
}
