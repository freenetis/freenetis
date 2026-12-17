<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\TicketState;
use App\Models\Ticket;
use Database\Factories\Support\Czech;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /** @var class-string<Ticket> */
    protected $model = Ticket::class;

    /** @var list<array{string, string}> title, what the reporter wrote */
    private const array REPORTS = [
        ['Nejde internet', 'Od včerejšího večera nám nejde internet, na routeru svítí jen jedna kontrolka.'],
        ['Pomalé připojení večer', 'Po osmé večer se stránky načítají velmi pomalu a video se seká.'],
        ['Výpadky signálu', 'Připojení několikrát za den na pár minut vypadne, hlavně když prší.'],
        ['Výměna routeru', 'Starý router už nestačí, prosím o výměnu za novější.'],
        ['Nová přípojka', 'Chtěl bych se připojit, bydlím v novostavbě na konci ulice.'],
        ['Přestěhování přípojky', 'Stěhujeme se o dvě ulice dál a chceme si přípojku vzít s sebou.'],
        ['Nastavení Wi-Fi', 'Potřebuji pomoct se změnou hesla k Wi-Fi a s připojením tiskárny.'],
        ['Anténa po bouřce nekomunikuje', 'Po sobotní bouřce anténa nesvítí, asi odešel zdroj.'],
        ['Žádost o vyšší rychlost', 'Rád bych přešel na rychlejší tarif, je to u nás možné?'],
        ['Poškozený kabel', 'Při výměně oken nám řemeslníci přeskřípli kabel od antény.'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$title, $comment] = Czech::pick(self::REPORTS);
        $person = Czech::person();

        return [
            'type' => Czech::pick(array_keys(CatalogueSeeder::TICKET_TYPES)),
            'title' => $title,
            'name' => $person['name'].' '.$person['surname'],
            'email' => Czech::email($person['name'], $person['surname']),
            'phone' => Czech::phone(),
            'comment' => $comment,
            'duration' => Czech::pick(['00:30', '01:00', '02:00', '02:00']),
            'state' => Czech::pick(TicketState::cases()),
            'priority' => Czech::pick([1, 1, 2, 3]),
        ];
    }
}
