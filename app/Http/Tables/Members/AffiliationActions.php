<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\ActionSection;
use App\Http\Tables\Schema\Icon;
use App\Http\Tables\Schema\RecordActions;
use App\Models\Affiliation;
use App\Models\Member;

/**
 * What is done with one membership on the member's page.
 *
 * @extends RecordActions<Affiliation>
 */
final class AffiliationActions extends RecordActions
{
    protected string $translations = 'memberships';

    protected function actions(): array
    {
        $dialog = static fn (string $name, string $part, Icon $icon): Action => Action::make($name)->icon($icon)->section(ActionSection::Membership)
            ->scope(Action::SCOPE_RECORD)->form("affiliations/{id}/{$part}/create")->target('dialog')->after('reload');

        $gone = $this->record->member instanceof Member && $this->record->member->affiliations->count() === 1
            && ! $this->user->can('viewTrashed', Member::class);

        $isMembership = ! $this->record->isCustomer();

        $export = static fn (string $format): Action => Action::make("export_{$format}")->icon(Icon::Download)
            ->section(ActionSection::Membership)->scope(Action::SCOPE_RECORD)
            ->download("affiliations/{id}/registration-export?format={$format}")->target('new_tab')->can('viewRegistrationExport');

        return [
            $dialog('approve', 'approval', Icon::Approve)->tone('primary')->can('approveApplicant'),
            $dialog('refuse', 'refusal', Icon::Cancel)->tone('danger')->can('refuseApplicant')
                ->after(...$gone ? ['open_listing', 'applicants'] : ['reload']),
            $dialog($isMembership ? 'end' : 'end_relation', 'termination', Icon::Cancel)->tone('danger')->can('endMembership'),
            $dialog($isMembership ? 'restore' : 'restore_relation', 'reinstatement', Icon::Restore)->can('restoreMembership'),
            $export('pdf'),
            $export('html'),
        ];
    }
}
