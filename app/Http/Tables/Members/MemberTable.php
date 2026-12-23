<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Domain\Members\Queries\MembersOverview;
use App\Domain\Members\Queries\MemberTypes;
use App\Http\Resources\MemberRowResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Icon;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Affiliation;
use App\Models\Cloud;
use App\Models\Enums\SequenceKind;
use App\Models\Member;
use App\Models\Message;
use App\Models\Sequence;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

/**
 * Every member, read from `MembersOverview`. A filter named as a column is asked from that column's header;
 * the others have no column of their own.
 *
 * @extends Table<null>
 */
final class MemberTable extends Table
{
    use TellsOperators;

    protected string $key = 'members';

    protected string $translations = 'members';

    protected string $resource = MemberRowResource::class;

    /** @var list<int> some of those of the old version, up to its most */
    public const array PAGES = [40, 80, 120, 160, 200, 400, 600, 800, 1000];

    protected int $perPage = 40;

    protected array $perPageOptions = self::PAGES;

    protected array $with = ['listedAffiliation'];

    public static function listing(): string
    {
        return Member::class;
    }

    protected function archive(): string
    {
        return Member::class;
    }

    protected function columns(): array
    {
        $numbered = $this->may('viewAnySequenceNumber');
        $finance = $this->may('viewAnyBalance');

        return [
            Column::number('id')->sortable(),
            Column::text('sequence_name')->sortable()->when($numbered)->hideable(),
            Column::text('sequence_number')->sortable()->when($numbered)->hideable(),
            Column::badge('registration')->options(RegistrationState::class)->sortable()->hideable(),
            Column::text('type_name')->sortable()->hideable(),
            Column::text('operator')->sortable()->when($this->tellsOperators())->hideable(),
            Column::link('name')->to('members')->sortable()->searchable(),
            Column::text('street')->sortable()->searchable()->hideable(),
            Column::text('street_number')->sortable()->hideable(),
            Column::text('town')->sortable()->searchable()->hideable(),
            Column::text('quarter')->sortable()->hideable(),
            Column::money('balance')->sortable()->when($finance)->hideable(),
            Column::text('redirect')->sortable()->when($this->may('viewAnyRedirection'))->hideable(),
            Column::badge('whitelisted')->options(WhitelistState::class)->sortable()
                ->when($this->may('viewAnyWhitelistState'))->hideable(),
            Column::date('entrance_date')->sortable()->hiddenByDefault()
                ->when($this->may('viewAnyEntranceDate')),
            Column::date('leaving_date')->sortable()->hiddenByDefault()
                ->when($this->may('viewAnyLeavingDate')),
            Column::money('entrance_fee')->sortable()->hiddenByDefault()->when($finance),
            Column::text('variable_symbol')->searchable()->hiddenByDefault()->when($finance),
            Column::text('comment')->hiddenByDefault()->when($this->may('viewAnyComment')),
            Column::text('organization_identifier')->hiddenByDefault()
                ->when($this->may('viewOrganizationIdentifier')),
            Column::text('vat_organization_identifier')->hiddenByDefault()
                ->when($this->may('viewVatOrganizationIdentifier')),
        ];
    }

    protected function filters(): array
    {
        $numbered = $this->may('viewAnySequenceNumber');
        $finance = $this->may('viewAnyBalance');

        return [
            Filter::number('id'),
            Filter::select('sequence_name')->column('sequence_id')->options($this->sequences())->negatable()->when($numbered),
            Filter::text('sequence_number')->negatable()->emptiable()->when($numbered),
            Filter::boolean('registration'),
            Filter::select('type_name')->column('type')->options(app(MemberTypes::class)->all(App::getLocale()))->negatable(),
            Filter::select('operator')->column('operator_id')->options($this->operators()->names())->negatable()
                ->via($this->affiliatedWith(...))->when($this->tellsOperators()),
            Filter::text('name')->negatable()->offersValues(),
            Filter::text('street')->negatable()->emptiable()->offersValues(),
            Filter::text('street_number')->negatable()->emptiable(),
            Filter::select('town')->ofText()->options($this->towns())->negatable(),
            Filter::text('quarter')->negatable()->emptiable()->offersValues(),
            Filter::number('balance')->when($finance),
            Filter::select('redirect')->options($this->redirects())->negatable()->via($this->redirected(...))
                ->when($this->may('viewAnyRedirection')),
            Filter::select('whitelisted')->options(WhitelistState::class)->negatable()
                ->when($this->may('viewAnyWhitelistState')),
            Filter::date('entrance_date')->when($this->may('viewAnyEntranceDate')),
            Filter::date('leaving_date')->emptiable()->when($this->may('viewAnyLeavingDate')),
            Filter::number('entrance_fee')->when($finance),
            Filter::text('variable_symbol')->partOnly()->negatable()->emptiable()->when($finance),
            Filter::text('comment')->negatable()->emptiable()->when($this->may('viewAnyComment')),
            Filter::text('organization_identifier')->negatable()->emptiable()->offersValues()
                ->when($this->may('viewOrganizationIdentifier')),
            Filter::text('vat_organization_identifier')->negatable()->emptiable()->offersValues()
                ->when($this->may('viewVatOrganizationIdentifier')),
            Filter::boolean('membership_interrupt')->when($this->may('viewAnyMembershipInterrupt')),
            Filter::select('cloud')->options($this->clouds())->negatable()->via($this->inClouds(...))
                ->when($this->may('viewAnyCloud')),
            Filter::text('login')->partOnly()->negatable()->when($this->user->can('viewAny', User::class)),
            Filter::text('added_by_login')->negatable()->emptiable()->when($this->user->can('viewAny', User::class)),
            Filter::boolean('former_past_limit')->via($this->formerPastLimit(...))->when($this->may('deleteAny')),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::create('members/create')->target('page')->can('create', Member::class),
            Action::show('members')->can('view'),
            Action::make('mark_registration')->icon(Icon::Edit)->ofSelected('affiliation_id')
                ->form('registrations/edit?affiliations={selected}')->target('dialog')->after('reload')
                ->on('listedAffiliation')->can('markRegistration'),
            Action::restore('members')->can('restore'),
            Action::delete('members')->can('forceDelete'),
        ];
    }

    protected function mobile(): Mobile
    {
        $shown = fn (string $ability, string $column): array => $this->may($ability) ? [$column] : [];

        return Mobile::card(title: 'name', identifier: 'id')
            ->badges('type_name', ...$shown('viewAnyRedirection', 'redirect'))
            ->lines(
                ...$this->operatorLine(),
                ...$shown('viewAnySequenceNumber', 'sequence_number'),
                ...['town'],
                ...$shown('viewAnyBalance', 'balance'),
                ...$shown('viewAnyWhitelistState', 'whitelisted'),
            );
    }

    /**
     * "Is" leaves the row of that operator, so the other conditions are asked of it; "is not" is asked of the person.
     *
     * @param  Builder<Model>  $query
     * @param  list<string>  $operators
     */
    private function affiliatedWith(Builder $query, string $operation, array $operators): void
    {
        $operators = array_map(intval(...), $operators);

        $operation === 'is_not'
            ? $query->whereNotIn('members.id', Affiliation::query()->whereIn('operator_id', $operators)->select('member_id'))
            : $query->whereIn('members.operator_id', $operators);
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $types
     */
    private function redirected(Builder $query, string $operation, array $types): void
    {
        App::make(MembersOverview::class)->redirectedBy($query, array_map(intval(...), $types), not: $operation === 'is_not');
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $clouds
     */
    private function inClouds(Builder $query, string $operation, array $clouds): void
    {
        $query->whereExists(
            App::make(MembersOverview::class)->addressesInClouds(array_map(intval(...), $clouds)),
            not: $operation === 'is_not',
        );
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $flag
     */
    private function formerPastLimit(Builder $query, string $operation, array $flag): void
    {
        $past = Member::query()->formerPastLimit($this->settings()->int('member_former_limit_years'))->select('id');

        $flag === ['1']
            ? $query->whereIn('members.id', $past)
            : $query->whereNotIn('members.id', $past);
    }

    /** @return Builder<Member>|null */
    protected function merged(Builder $rows): ?Builder
    {
        return $this->tellsOperators() ? App::make(MembersOverview::class)->leading($rows) : null;
    }

    /** @return array<int, string> the message types a member is redirected by, as `MembersOverview` names them */
    private function redirects(): array
    {
        $types = [
            Message::INTERRUPTED_MEMBERSHIP => 'interrupted_membership',
            Message::DEBTOR => 'debtor',
            Message::BIG_DEBTOR => 'big_debtor',
            Message::PAYMENT_NOTICE => 'payment_notice',
            Message::UNALLOWED_CONNECTING_PLACE => 'unallowed_connecting_place',
            Message::CONNECTION_TEST_EXPIRED => 'connection_test_expired',
            Message::FORMER_MEMBER => 'former_member',
            Message::USER => 'user',
        ];

        return array_map(static fn (string $key): string => (string) __('members.redirect.'.$key.'.text'), $types);
    }

    /** @return array<int, string> */
    private function sequences(): array
    {
        /** @var array<int, string> */
        return Sequence::query()->where('type', SequenceKind::Member)->where('active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    private function clouds(): array
    {
        /** @var array<int, string> */
        return Cloud::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<string, string> the names members live in; a town is filtered by its name, since one name has a row per quarter */
    private function towns(): array
    {
        $names = App::make(MembersOverview::class)->towns();

        return array_combine($names, $names);
    }

    private function may(string $ability): bool
    {
        return $this->user->can($ability, Member::class);
    }

    private function settings(): Settings
    {
        return App::make(Settings::class);
    }
}
