<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Domain\Members\Queries\ApplicantsOverview;
use App\Http\Resources\ApplicantRowResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Icon;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;
use Illuminate\Support\Facades\App;

/**
 * The applicants for membership, read from `ApplicantsOverview`; each is approved or refused as what they are to one
 * operator.
 *
 * @extends Table<null>
 */
final class MemberApplicantTable extends Table
{
    use TellsOperators;

    protected string $key = 'applicants';

    protected string $translations = 'applicants';

    protected string $resource = ApplicantRowResource::class;

    protected int $perPage = 40;

    protected array $perPageOptions = MemberTable::PAGES;

    protected array $with = ['listedAffiliation'];

    public static function listing(): string
    {
        return Member::class;
    }

    /** One applicant has a row for each operator. */
    protected function defaultSort(): array
    {
        return ['id', ...$this->operatorLine()];
    }

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::link('name')->to('members')->sortable()->searchable(),
            Column::text('operator')->sortable()->when($this->tellsOperators())->hideable(),
            Column::text('street')->sortable()->searchable()->hideable(),
            Column::text('street_number')->sortable()->hideable(),
            Column::text('town')->sortable()->searchable()->hideable(),
            Column::datetime('applicant_registration_datetime')->sortable()->hideable(),
            Column::date('applicant_connected_from')->sortable()->hideable(),
            Column::badge('registration')->options(RegistrationState::class)->sortable()->hideable(),
            Column::text('comment')->searchable()->sortable()->hideable(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::number('id'),
            Filter::text('name')->negatable(),
            Filter::select('operator')->column('operator_id')->options($this->operators()->names())->negatable()
                ->when($this->tellsOperators()),
            Filter::text('street')->negatable()->emptiable(),
            Filter::text('street_number')->negatable()->emptiable(),
            Filter::select('town')->ofText()->options($this->towns())->negatable(),
            Filter::date('applicant_registration_datetime')->emptiable(),
            Filter::date('applicant_connected_from')->emptiable(),
            Filter::boolean('registration'),
            Filter::text('comment')->negatable()->emptiable(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::show('members')->can('view'),
            Action::make('approve')->icon(Icon::Approve)->form('affiliations/{affiliation_id}/approval/create')
                ->target('dialog')->after('open_record', 'members')->on('listedAffiliation')->can('approveApplicant'),
            Action::make('refuse')->icon(Icon::Cancel)->form('affiliations/{affiliation_id}/refusal/create')
                ->target('dialog')->after('reload')->tone('danger')->on('listedAffiliation')->can('refuseApplicant'),
            Action::make('approve_selected')->icon(Icon::Approve)->ofSelected('affiliation_id')
                ->form('approvals/create?affiliations={selected}')->target('dialog')->after('reload')->tone('primary')
                ->on('listedAffiliation')->can('approveAmongOthers'),
            Action::make('mark_registration')->icon(Icon::Edit)->ofSelected('affiliation_id')
                ->form('registrations/edit?affiliations={selected}')->target('dialog')->after('reload')
                ->on('listedAffiliation')->can('markRegistration'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'name', identifier: 'id')->lines(...$this->operatorLine(), ...['town', 'applicant_registration_datetime']);
    }

    /** @return array<string, string> */
    private function towns(): array
    {
        $names = App::make(ApplicantsOverview::class)->towns();

        return array_combine($names, $names);
    }
}
