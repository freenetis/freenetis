<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Contact;
use App\Models\PrivateUsersContact;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrivateUsersContact>
 */
class PrivateUsersContactFactory extends Factory
{
    /** @var class-string<PrivateUsersContact> */
    protected $model = PrivateUsersContact::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'contact_id' => Contact::factory(),
            'description' => Czech::pick(['Soused', 'Správce domu', 'Technik', 'Manželka', 'Do práce']),
        ];
    }
}
