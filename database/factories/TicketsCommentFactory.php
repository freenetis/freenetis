<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketsComment;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketsComment>
 */
class TicketsCommentFactory extends Factory
{
    /** @var class-string<TicketsComment> */
    protected $model = TicketsComment::class;

    /** @var list<string> */
    private const array COMMENTS = [
        'Volal jsem, nikdo to nebral, zkusím to zítra.',
        'Domluveno na čtvrtek odpoledne.',
        'Router restartován na dálku, zatím drží.',
        'Vyměněn napájecí adaptér, funguje.',
        'Čekáme na dodání antény.',
        'Člen potvrdil, že už je vše v pořádku.',
        'Na místě zjištěn poškozený kabel, bude potřeba natáhnout nový.',
        'Signál v pořádku, problém byl v domácí Wi-Fi.',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'comment' => Czech::pick(self::COMMENTS),
        ];
    }
}
