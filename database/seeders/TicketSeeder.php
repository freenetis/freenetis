<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketsChange;
use App\Models\TicketsChangesDetail;
use App\Models\TicketsComment;
use App\Models\TicketsReminder;
use App\Models\User;
use App\Models\Watcher;
use Illuminate\Database\Seeder;

/**
 * Tikety členů i s tím, co se na nich dělo.
 *
 * Část z nich zůstává bez termínu — takové hledá kalendář, aby jim nějaký
 * dal.
 */
class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $types = array_keys(CatalogueSeeder::TICKET_TYPES);

        foreach (Member::query()->orderBy('id')->limit(10)->get() as $index => $member) {
            $author = User::query()->where('member_id', $member->id)->value('id')
                ?? User::query()->value('id');

            $ticket = Ticket::factory()->createOne([
                'member_id' => $member->id,
                'user_id' => $author,
                'address_point_id' => $member->address_point_id,
                'type' => $types[$index % count($types)],
                'title' => 'Tiket '.($index + 1),
                'create_date' => now()->subDays($index)->toDateTimeString(),
                // Tiket bez termínu je ten, který kalendář nabízí
                // k naplánování.
                'planned_date_start' => $index % 3 === 0 ? null : now()->addDays($index)->toDateTimeString(),
                'planned_date_end' => $index % 3 === 0 ? null : now()->addDays($index)->addHour()->toDateTimeString(),
            ]);

            $ticket->assignees()->attach($author);

            TicketsComment::factory()->createOne([
                'ticket_id' => $ticket->id,
                'user_id' => $author,
                'comment' => 'Domluveno na příští týden.',
            ]);

            TicketsReminder::factory()->createOne(['ticket_id' => $ticket->id, 'user_id' => $author]);

            $change = TicketsChange::factory()->createOne(['ticket_id' => $ticket->id, 'user_id' => $author]);
            TicketsChangesDetail::factory()->createOne(['tickets_change_id' => $change->id]);

            Watcher::factory()->createOne(['fk_id' => $ticket->id]);
        }

        // Tiket bez člena: hlášení zvenčí, které teprve někdo převezme.
        Ticket::factory()->createOne([
            'member_id' => null,
            'user_id' => null,
            'address_point_id' => AddressPoint::query()->value('id'),
            'title' => 'Hlášení od nečlena',
        ]);
    }
}
