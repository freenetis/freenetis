<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Contact;
use App\Models\Enums\ReminderState;
use App\Models\Enums\TicketState;
use App\Models\Enums\WatchedKind;
use App\Models\Enums\WatcherSubject;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketsChange;
use App\Models\TicketsChangesDetail;
use App\Models\TicketsComment;
use App\Models\TicketsReminder;
use App\Models\User;
use App\Models\Watcher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * The members' tickets with what happened on them: new ones, planned ones and ones already done.
 */
class TicketSeeder extends Seeder
{
    /**
     * Every third ticket is new and undated, the next planned, the next done.
     *
     * @var list<array{int, string, string, list<string>}> type, title, what the member wrote, what was said on it since
     */
    private const array TICKETS = [
        [114, 'Nejde internet', 'Od včerejšího večera nám nejde internet, na routeru svítí jen jedna kontrolka.', [
            'Volal jsem, nikdo to nebral, zkusím to zítra dopoledne.',
        ]],
        [114, 'Pomalé připojení večer', 'Po osmé večer se stránky načítají velmi pomalu a video se seká.', [
            'Na AP je večer hodně klientů, zkusíme Vás přepojit na druhý sektor.',
            'Dobře, ve čtvrtek odpoledne budu doma.',
        ]],
        [114, 'Výpadky signálu', 'Připojení několikrát za den na pár minut vypadne, hlavně když prší.', [
            'Podle záznamů padá signál na -82 dBm, podíváme se na konektor u antény.',
            'Konektor byl zkorodovaný, vyměněn a přeměřeno. Signál -61 dBm.',
            'Děkuji, od výměny to drží.',
        ]],
        [112, 'Výměna routeru', 'Starý router už nestačí, prosím o výměnu za novější.', [
            'Máme skladem hAP ac², cena 1 490 Kč. Vyhovuje?',
        ]],
        [110, 'Druhá přípojka', 'Rádi bychom připojili i sklad přes dvůr, je to možné?', [
            'Přes dvůr půjde natáhnout kabel, přijdeme to zaměřit.',
            'Děkujeme, ve středu jsme tu do pěti.',
        ]],
        [123, 'Přestěhování přípojky', 'Stěhujeme se o dvě ulice dál a chceme si přípojku vzít s sebou.', [
            'Na nové adrese je signál ze Sokolovny dobrý, anténu přesuneme.',
            'Anténa přemontována, adresa přípojného místa změněna.',
        ]],
        [127, 'Nastavení Wi-Fi', 'Potřebuji pomoct se změnou hesla k Wi-Fi a s připojením tiskárny.', [
            'Zavolám Vám zítra po páté a projdeme to po telefonu.',
        ]],
        [111, 'Anténa po bouřce nekomunikuje', 'Po sobotní bouřce anténa nesvítí, asi odešel zdroj.', [
            'Zdroj máme skladem, přivezeme ho.',
            'Doma budu ve středu po čtvrté.',
        ]],
        [127, 'Žádost o vyšší rychlost', 'Rád bych přešel na rychlejší tarif, je to u nás možné?', [
            'Na Vaší adrese jde nejvýš WIFI M (30/15), tarif jsme Vám změnili od prvního.',
        ]],
        [111, 'Poškozený kabel', 'Při výměně oken nám řemeslníci přeskřípli kabel od antény.', [
            'Pošlete prosím fotku, ať víme, kolik kabelu vzít s sebou.',
        ]],
    ];

    /**
     * One member with years behind them, so that their listing has every state, priority and age to filter by.
     *
     * @var list<array{int, string, string, TicketState, int, int}> type, title, what the member wrote, state, priority, days ago
     */
    private const array LONG_HISTORY = [
        [114, 'Internet padá při dešti', 'Kdykoliv začne pršet, připojení do pár minut spadne.', TicketState::InProgress, 3, 1],
        [127, 'Veřejná IP adresa', 'Potřeboval bych veřejnou IP adresu kvůli kamerám.', TicketState::Waiting, 2, 6],
        [112, 'Nabídka na nový router', 'Prosím o nabídku routeru s lepším pokrytím do patra.', TicketState::Agreed, 1, 12],
        [110, 'Připojení dílny', 'Chtěl bych připojit i dílnu na zahradě.', TicketState::MakeContract, 2, 20],
        [111, 'Utržená anténa', 'Vítr utrhl držák antény, visí na kabelu.', TicketState::ForInvoicing, 3, 33],
        [114, 'Nejde internet po výpadku proudu', 'Po výpadku proudu se router nepřipojí.', TicketState::Done, 3, 47],
        [127, 'Změna hesla k Wi-Fi', 'Zapomněl jsem heslo k Wi-Fi, prosím o nové.', TicketState::Done, 1, 75],
        [114, 'Pomalé nahrávání', 'Odesílání souborů je mnohem pomalejší než stahování.', TicketState::Done, 2, 110],
        [123, 'Přesun antény na komín', 'Po zateplení domu je potřeba anténu přesunout.', TicketState::Done, 2, 180],
        [112, 'Výměna zdroje', 'Zdroj od antény bzučí a hřeje.', TicketState::Planned, 2, 3],
        [127, 'Dotaz na vyúčtování', 'Nesedí mi poslední platba, můžete se na to podívat?', TicketState::New, 1, 0],
        [114, 'Vysoká odezva ve hrách', 'Večer mám odezvu přes 200 ms.', TicketState::New, 2, 9],
        [111, 'Voda v konektoru', 'V krabičce u antény je voda.', TicketState::Done, 3, 260],
        [110, 'Připojení souseda přes můj dům', 'Soused by se rád připojil, šlo by to od nás?', TicketState::Waiting, 1, 400],
    ];

    public function run(): void
    {
        $technician = User::query()->where('member_id', Member::ASSOCIATION)->firstOrFail();
        $members = Member::query()->where('type', 2)->where('id', '!=', Member::ASSOCIATION)->orderBy('id')->get();

        foreach (self::TICKETS as $index => [$type, $title, $comment, $replies]) {
            $member = $members[$index] ?? $members->firstOrFail();
            $author = User::query()->where('member_id', $member->id)->first() ?? $technician;

            $ticket = Ticket::factory()->createOne([
                'member_id' => $member->id,
                'user_id' => $author->id,
                'address_point_id' => $member->address_point_id,
                'type' => $type,
                'title' => $title,
                'comment' => $comment,
                'name' => $author->name.' '.$author->surname,
                'email' => $author->contacts()->where('type', Contact::EMAIL)->first()->value ?? '',
                'phone' => $author->contacts()->where('type', Contact::PHONE)->first()?->value,
                'create_date' => $created = now()->subDays(2 + 3 * $index),
                ...$this->progress($index),
            ]);

            $ticket->assignees()->attach($technician->id);
            $this->history($ticket, $technician, $replies, $created);
        }

        $this->longHistory($members->firstOrFail(), $technician);
        $this->fromOutside();
    }

    private function longHistory(Member $member, User $technician): void
    {
        $author = User::query()->where('member_id', $member->id)->first() ?? $technician;

        foreach (self::LONG_HISTORY as [$type, $title, $comment, $state, $priority, $daysAgo]) {
            $created = now()->subDays($daysAgo)->setTime(8 + $daysAgo % 10, 15);
            $planned = $state === TicketState::New ? null : $created->copy()->addDays(3)->toDateString();

            $ticket = Ticket::factory()->createOne([
                'member_id' => $member->id,
                'user_id' => $author->id,
                'address_point_id' => $member->address_point_id,
                'type' => $type,
                'title' => $title,
                'comment' => $comment,
                'name' => $author->name.' '.$author->surname,
                'email' => $author->contacts()->where('type', Contact::EMAIL)->first()->value ?? '',
                'create_date' => $created,
                'state' => $state,
                'priority' => $priority,
                'duration' => null,
                'planned_date_start' => $planned,
                'planned_date_end' => $planned,
                'done_date' => $state === TicketState::Done ? $created->copy()->addDays(3)->setTime(16, 30) : null,
            ]);

            $ticket->assignees()->attach($technician->id);
            $this->history($ticket, $technician, [], $created);
        }
    }

    /** A report from outside: nobody's member yet, so nobody's ticket either. */
    private function fromOutside(): void
    {
        Ticket::factory()->createOne([
            'member_id' => null,
            'user_id' => null,
            'address_point_id' => AddressPoint::query()->value('id'),
            'type' => 110,
            'title' => 'Zájem o připojení',
            'name' => 'Roman Vaculík',
            'email' => 'roman.vaculik@example.com',
            'comment' => 'Dobrý den, koupili jsme dům v Nevšové a rádi bychom se připojili. Je to u nás možné?',
            'duration' => null,
            'state' => TicketState::New,
            'priority' => 1,
        ]);
    }

    /**
     * A third of the tickets has no date yet - those are the ones the calendar offers for planning.
     *
     * @return array<string, mixed>
     */
    private function progress(int $index): array
    {
        return match ($index % 3) {
            0 => ['state' => TicketState::New, 'priority' => 1 + $index % 3, 'duration' => null],
            1 => [
                'state' => TicketState::Planned,
                'priority' => 2,
                'planned_date_start' => now()->addDays($index)->toDateString(),
                'planned_date_end' => now()->addDays($index)->toDateString(),
                'agreed_date' => now()->addDays($index)->setTime(15, 0),
            ],
            default => [
                'state' => TicketState::Done,
                'priority' => 1 + $index % 2,
                'planned_date_start' => now()->subDays(2 * $index)->toDateString(),
                'planned_date_end' => now()->subDays(2 * $index)->toDateString(),
                'done_date' => now()->subDays(2 * $index)->setTime(16, 30),
            ],
        };
    }

    /** @param  list<string>  $replies the technician speaks first and the member answers */
    private function history(Ticket $ticket, User $technician, array $replies, Carbon $created): void
    {
        foreach ($replies as $step => $reply) {
            TicketsComment::factory()->createOne([
                'ticket_id' => $ticket->id,
                'user_id' => $step === 0 || ($step === 1 && $ticket->state === TicketState::Done) ? $technician->id : $ticket->user_id,
                'comment' => $reply,
                'create_date' => $created->copy()->addHours(3 + 20 * $step),
            ]);
        }

        TicketsReminder::factory()->createOne([
            'ticket_id' => $ticket->id,
            'user_id' => $technician->id,
            'state' => $ticket->state === TicketState::Done ? ReminderState::Done : ReminderState::Pending,
        ]);

        if ($ticket->state !== TicketState::New) {
            $change = TicketsChange::factory()->createOne(['ticket_id' => $ticket->id, 'user_id' => $technician->id]);
            TicketsChangesDetail::factory()->createOne([
                'tickets_change_id' => $change->id,
                'attribute' => 'state',
                'old_value' => (string) TicketState::New->value,
                'new_value' => (string) $ticket->state->value,
            ]);
        }

        Watcher::factory()->createOne([
            'aro_type' => WatcherSubject::User,
            'aro_id' => $technician->id,
            'type' => WatchedKind::Ticket,
            'fk_id' => $ticket->id,
        ]);
    }
}
