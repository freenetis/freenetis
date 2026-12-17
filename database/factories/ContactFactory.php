<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Contact;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /** @var class-string<Contact> */
    protected $model = Contact::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = Czech::pick([Contact::PHONE, Contact::EMAIL]);

        return [
            'type' => $type,
            'value' => $type === Contact::PHONE ? Czech::phone() : Czech::email(),
        ];
    }
}
