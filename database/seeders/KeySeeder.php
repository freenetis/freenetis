<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Key;
use App\Models\KeyBorrowing;
use App\Models\Sequence;
use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Database\Seeder;

/** Klíče od přípojných míst a kdo si je půjčil. */
class KeySeeder extends Seeder
{
    public function run(): void
    {
        $sequence = Sequence::query()->value('id');
        $users = User::query()->orderBy('id')->limit(3)->get();

        foreach ($users as $index => $user) {
            $key = Key::factory()->createOne([
                'name' => 'Klíč od rozvaděče '.($index + 1),
                'sequence_id' => $sequence,
                'sequence_number' => (string) (10 + $index),
                'address_point_id' => AddressPoint::query()->inRandomOrder()->value('id'),
                'user_id' => $user->id,
            ]);

            KeyBorrowing::factory()->createOne([
                'key_id' => $key->id,
                'user_id' => $user->id,
                // Jeden klíč zůstane nevrácený: podle toho se pozná, kdo
                // ho má u sebe.
                'return_datetime' => $index === 0 ? null : now()->subDay(),
            ]);

            UsersKey::factory()->createOne(['user_id' => $user->id]);
        }
    }
}
