<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\SmsDirection;
use App\Models\SmsMessage;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    /** @var class-string<SmsMessage> */
    protected $model = SmsMessage::class;

    /** @var list<string> */
    public const array TEXTS = [
        'Dobrý den, evidujeme u Vás nedoplatek 300 Kč. Prosíme o úhradu.',
        'Zítra mezi 8. a 12. hodinou proběhne odstávka sítě v ulici Nádražní.',
        'Technik dorazí ve čtvrtek mezi 14. a 16. hodinou.',
        'Platba 350 Kč byla připsána na Váš účet. Děkujeme.',
        'Vaše žádost o připojení zařízení byla schválena.',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $sent = Czech::faker()->dateTimeBetween('-3 months');

        return [
            'user_id' => User::factory(),
            'stamp' => $sent,
            'send_date' => $sent,
            'text' => Czech::pick(self::TEXTS),
            'sender' => '420'.Czech::phone(),
            'receiver' => '420'.Czech::phone(),
            // The gateways the legacy app knows (`Sms::SOUNDWINV100`, `KLIKNIAVOLEJ`, `SMSOPERATOR`).
            'driver' => Czech::pick([2, 3, 5]),
            'type' => Czech::pick(SmsDirection::cases()),
            'state' => Czech::pick([0, 0, 1, 2]),
        ];
    }
}
