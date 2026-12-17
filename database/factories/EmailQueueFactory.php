<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EmailQueue;
use App\Models\Enums\EmailState;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EmailQueue>
 */
class EmailQueueFactory extends Factory
{
    /** @var class-string<EmailQueue> */
    protected $model = EmailQueue::class;

    /** @var list<array{string, string}> subject, body */
    public const array MAILS = [
        ['Potvrzení přijaté platby', 'Dobrý den, Vaše platba 350 Kč byla připsána na Váš kreditní účet. Děkujeme.'],
        ['Upozornění na nízký kredit', 'Dobrý den, stav Vašeho kreditu nestačí na příspěvek za příští měsíc. Prosíme o úhradu.'],
        ['Váš požadavek byl přijat', 'Dobrý den, Váš požadavek jsme přijali a technik se Vám ozve do dvou pracovních dnů.'],
        ['Plánovaná odstávka sítě', 'Dobrý den, ve čtvrtek mezi 8. a 12. hodinou proběhne odstávka z důvodu výměny zařízení.'],
        ['Pozvánka na členskou schůzi', 'Zveme Vás na členskou schůzi, která se koná v pátek v 18 hodin v sokolovně.'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$subject, $body] = Czech::pick(self::MAILS);

        return [
            'from' => 'kancelar@spolek.example',
            'to' => Czech::email(),
            'subject' => $subject,
            'body' => '<p>'.$body.'</p>',
            'body_plain_text' => $body,
            'state' => Czech::pick(EmailState::cases()),
            'hash' => Str::random(32),
        ];
    }
}
