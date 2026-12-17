<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Enums\SequenceKind;
use App\Models\Key;
use App\Models\KeyBorrowing;
use App\Models\Member;
use App\Models\Sequence;
use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Database\Seeder;

/** The keys to the places the network lives in, and who borrowed them. */
class KeySeeder extends Seeder
{
    /** @var list<array{string, string, string}> key, note on it, why it was borrowed */
    private const array KEYS = [
        ['Sokolovna - půda', 'Dva kusy, druhý má správce sokolovny.', 'Výměna antény na stožáru.'],
        ['Rozvaděč Mladotická', 'Univerzální klíč k rozvaděčům v panelových domech.', 'Zapojení nové přípojky.'],
        ['Hasičárna Rokytnice - věž', 'Vracet starostovi obce.', 'Servis zdroje.'],
    ];

    public function run(): void
    {
        $sequence = Sequence::query()->where('type', SequenceKind::Key)->value('id');
        $technician = User::query()->where('member_id', Member::ASSOCIATION)->firstOrFail();
        $borrowers = User::query()->where('id', '!=', $technician->id)->orderBy('id')->limit(count(self::KEYS))->get();

        foreach (self::KEYS as $index => [$name, $note, $reason]) {
            $key = Key::factory()->createOne([
                'name' => $name,
                'note' => $note,
                'sequence_id' => $sequence,
                'sequence_number' => sprintf('%03d', $index + 1),
                'address_point_id' => AddressPoint::query()->inRandomOrder()->value('id'),
                'user_id' => $technician->id,
            ]);

            KeyBorrowing::factory()->createOne([
                'key_id' => $key->id,
                'user_id' => ($borrowers[$index] ?? $technician)->id,
                'note' => $reason,
                'borrow_datetime' => now()->subDays(3 + 4 * $index),
                // One key stays out: that is how one tells who has it.
                'return_datetime' => $index === 0 ? null : now()->subDays(2 + 4 * $index),
            ]);
        }

        UsersKey::factory()->createOne(['user_id' => $technician->id]);
    }
}
