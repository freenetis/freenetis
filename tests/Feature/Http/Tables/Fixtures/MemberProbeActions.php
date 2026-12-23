<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables\Fixtures;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\ActionSection;
use App\Http\Tables\Schema\Icon;
use App\Http\Tables\Schema\RecordActions;
use App\Models\Member;

/**
 * The actions a member's page could declare, each on a method of `MemberPolicy`.
 *
 * @extends RecordActions<Member>
 */
final class MemberProbeActions extends RecordActions
{
    protected string $translations = 'members';

    protected function actions(): array
    {
        return [
            Action::make('edit')->icon(Icon::Edit)->section(ActionSection::Record)->prominent()->scope(Action::SCOPE_RECORD)
                ->form('members/{id}/edit')->can('update'),
            Action::make('end_membership')->icon(Icon::Cancel)->section(ActionSection::Membership)->scope(Action::SCOPE_RECORD)
                ->request('POST', 'members/{id}/membership-end')->confirm()->tone('danger')->after('reload')
                ->can('viewMembershipInterrupts'),
            Action::make('archive')->icon(Icon::Archive)->section(ActionSection::Archive)->scope(Action::SCOPE_RECORD)
                ->request('DELETE', 'members/{id}')->confirm()->can('viewComment'),
        ];
    }
}
