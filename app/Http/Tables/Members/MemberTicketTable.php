<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\TicketResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Enums\TicketState;
use App\Models\Member;

/**
 * The tickets of a member, newest first.
 *
 * @extends Table<Member>
 */
final class MemberTicketTable extends Table
{
    protected string $key = 'members.tickets';

    protected string $translations = 'tickets';

    protected string $resource = TicketResource::class;

    protected array $defaultSort = ['-create_date', '-id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::badge('state')->options(TicketState::class)->sortable()->hideable(),
            Column::text('type_name')->sortable(by: 'type')->hideable(),
            Column::text('title')->sortable()->searchable(),
            Column::text('comment')->searchable()->hiddenByDefault(),
            Column::datetime('create_date')->sortable()->hideable(),
            Column::badge('priority')->options($this->priorities())->sortable()->hideable(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('state')->options(TicketState::class)->negatable(),
            Filter::select('priority')->options($this->priorities()),
            Filter::date('create_date'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'title', identifier: 'id')->badges('state', 'priority')->lines('type_name', 'create_date');
    }

    /** @return array<int, string> the three levels of `Ticket_Model` */
    private function priorities(): array
    {
        return [
            1 => (string) __('tickets.priorities.low'),
            2 => (string) __('tickets.priorities.medium'),
            3 => (string) __('tickets.priorities.high'),
        ];
    }
}
