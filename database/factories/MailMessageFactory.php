<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MailMessage;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MailMessage>
 */
class MailMessageFactory extends Factory
{
    /** @var class-string<MailMessage> */
    protected $model = MailMessage::class;

    /** @var list<array{string, string}> subject, body */
    public const array MAILS = [
        ['Klíče od rozvaděče', 'Ahoj, můžeš mi v pátek půjčit klíče od rozvaděče na Nádražní? Potřebuju tam vyměnit zdroj.'],
        ['Výpadek na Sokolovně', 'Včera večer spadl spoj na Sokolovnu, restart pomohl. Mrkneš na to prosím o víkendu?'],
        ['Členská schůze', 'Připomínám schůzi v pátek v 18 hodin. Vezmi prosím prezenční listinu.'],
        ['Nová přípojka', 'Volal pan z Luhačovské, chce se připojit. Domluvíš se s ním na zaměření signálu?'],
        ['Výkaz práce', 'Poslal jsem výkaz za minulý měsíc ke schválení, díky za kontrolu.'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$subject, $body] = Czech::pick(self::MAILS);

        return [
            'from_id' => User::factory(),
            'to_id' => User::factory(),
            'subject' => $subject,
            'body' => $body,
            'time' => Czech::faker()->dateTimeBetween('-3 months'),
        ];
    }
}
