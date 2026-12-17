<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\SelfCancel;
use App\Models\Message;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /** @var class-string<Message> */
    protected $model = Message::class;

    /** @var list<array{string, string}> name, text */
    private const array MESSAGES = [
        ['Upomínka dluhu', 'Evidujeme u Vás nedoplatek na členských příspěvcích. Prosíme o úhradu.'],
        ['Odstávka sítě', 'Ve čtvrtek dopoledne proběhne plánovaná odstávka sítě.'],
        ['Pozvánka na členskou schůzi', 'Zveme Vás na členskou schůzi, která se koná v pátek v 18 hodin.'],
        ['Kancelář mimo provoz', 'Kancelář sdružení bude tento týden z důvodu dovolené zavřená.'],
        ['Změna výše příspěvků', 'Od nového roku se mění výše členských příspěvků. Podrobnosti najdete na webu.'],
        ['Chybí nám Váš e-mail', 'Nemáme Vaši e-mailovou adresu. Doplňte ji prosím ve svém profilu.'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $text] = Czech::pick(self::MESSAGES);

        return [
            'self_cancel' => Czech::pick(SelfCancel::cases()),
            'name' => $name,
            'text' => '<p>'.$text.'</p>',
            'email_text' => '<p>'.$text.'</p>',
            'sms_text' => $text,
        ];
    }
}
