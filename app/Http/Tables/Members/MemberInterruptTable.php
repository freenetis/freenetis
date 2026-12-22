<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\MembershipInterruptResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;

/**
 * The dates live on the fee the interrupt is kept as, so the listing does not sort by them.
 *
 * @extends Table<Member>
 */
final class MemberInterruptTable extends Table
{
    use TellsOperators;

    protected string $key = 'members.membership_interrupts';

    protected string $translations = 'membership_interrupts';

    protected string $resource = MembershipInterruptResource::class;

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('operator')->when($this->tellsOperators()),
            Column::date('from'),
            Column::date('to')->hideable(),
            Column::boolean('end_after_interrupt_end')->sortable()->hideable(),
            Column::text('comment')->searchable()->hideable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'from', identifier: 'id')->lines(...$this->operatorLine(), ...['to', 'comment']);
    }
}
