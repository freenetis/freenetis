<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MembersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberTable;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use App\Support\StringKeys;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Envelope\UiView;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\FirstLoad;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\GridState;
use App\Ui\Grid\MobileLayout;
use App\Ui\Grid\Query\GridQuery;
use App\Ui\Grid\RowAction;
use App\Ui\Page\Breadcrumbs;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;

/**
 * `index` is the listing of the new table layer; `showAll` is legacy `Members_Controller::show_all` on the old
 * one and leaves with it. The column of a disabled module is
 * not declared at all, so it cannot be filtered by either.
 *
 * Left out on purpose:
 *
 * - the `$regs` mode, which turns the listing into a form of checkboxes: the
 *   grid contract keeps `form` at `false` and it is a write;
 * - the "Delete member" action: its legacy condition
 *   `is_former_for_more_than_limit_years` calls `test::object_has_attributes()`
 *   with two strings instead of an array and is always false, so legacy never
 *   renders it and `members/delete_former` refuses direct access too.
 */
class MemberController extends Controller
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Modules $modules,
    ) {}

    public function index(Request $request, MembersOverview $members, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberTable::for($user);

        return $table->answer($table->rows($members->query(App::getLocale()), $request));
    }

    public function showAll(Request $request, MembersOverview $members, FirstLoad $firstLoad): UiView
    {
        $user = $this->userOf($request);
        $grid = $this->grid($user);
        $state = GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true);

        $this->addButton($grid, $user);

        if ($firstLoad->hidesGrid($state)) {
            $grid->state($state);
        } else {
            $this->buttons($grid, $user, $request->getQueryString());
            GridQuery::load($grid, $members->query(App::getLocale(), $this->asksForCloud($state)), $state);
        }

        return UiView::make('show_all', [
            'title' => __('members.list'),
            'headline' => __('members.list'),
            'breadcrumbs' => Breadcrumbs::start()->text(__('members.members')),
            'table' => $grid->wrapped(),
        ]);
    }

    /** The cloud join costs six tables, so it is added only when filtered by. */
    private function asksForCloud(GridState $state): bool
    {
        foreach ($state->filter->filter->conditions as $condition) {
            if ($condition->field === 'cloud') {
                return true;
            }
        }

        return false;
    }

    private function grid(User $user): GridDefinition
    {
        $grid = GridDefinition::for('members-show-all-grid', 'members/show_all')->defaultSort('id');

        $grid->column('id', __('members.id'))->orderable()->type(ColumnType::Number)->filterable();

        $this->sequenceColumns($grid);

        $grid->column('registration', __('members.registration'))
            ->orderable()
            ->css('center')
            ->type(ColumnType::Boolean)
            ->filterable()
            ->callback(CallbackName::RegistrationField);

        $grid->column('type', __('members.type'))
            ->sortBy('type_name')
            ->type(ColumnType::SelectNumber)
            ->filterable()
            ->callback(CallbackName::MemberTypeField)
            ->reads('type_name');

        $this->addressColumns($grid);
        $this->stateColumns($grid);
        $this->filterOnlyColumns($grid, $user);
        $this->actions($grid, $user);

        return $grid->mobileLayout((new MobileLayout)
            ->title('name')
            ->badges(['type', 'redirect', 'whitelisted'])
            ->meta(['sequence_number', 'town', 'balance']));
    }

    private function sequenceColumns(GridDefinition $grid): void
    {
        if (! $this->settings->bool('member_sequence_numbers_enabled')) {
            return;
        }

        $grid->column('sequence_id', __('members.sequence'))
            ->orderable()
            ->type(ColumnType::SelectNumber)
            ->filterable()
            ->link('sequences/show', 'sequence_name');

        // Legacy orders by the sequence number and cannot filter by it; the filter is added on purpose, as the same data
        // under the same setting and permission.
        $grid->column('sequence_number', __('members.sequence_number'))->orderable()->filterable();
    }

    private function addressColumns(GridDefinition $grid): void
    {
        $grid->column('name', __('members.name'))->orderable()->filterable()->searchable();
        $grid->column('street', __('members.street'))->orderable()->type(ColumnType::Select)->filterable()->searchable();
        $grid->column('street_number', __('members.street_number'))->orderable()->filterable();
        $grid->column('town', __('members.town'))->orderable()->type(ColumnType::Select)->filterable()->searchable();
        $grid->column('quarter', __('members.quarter'))->orderable()->filterable();
    }

    private function stateColumns(GridDefinition $grid): void
    {
        if ($this->modules->enabled(Module::Finance)) {
            $grid->column('balance', __('members.balance'))
                ->orderable()
                ->type(ColumnType::Number)
                ->filterable()
                ->callback(CallbackName::BalanceField)
                ->reads('a_comment', 'a_comments_thread_id', 'aid', 'member_id');
        }

        if ($this->settings->bool('redirection_enabled')) {
            $grid->column('redirect', __('members.redirection'))
                ->orderable()
                ->callback(CallbackName::RedirectField)
                ->reads('redirect_text');
        }

        if ($this->modules->enabled(Module::Notification)) {
            $grid->column('whitelisted', __('members.whitelist'))
                ->orderable()
                ->type(ColumnType::SelectNumber)
                ->filterable()
                ->callback(CallbackName::WhitelistedField);
        }
    }

    /**
     * Fields legacy filters by without a column; only a declared column may be
     * filtered. `applicant_connected_from` belonged to the dropped
     * self-registration module.
     */
    private function filterOnlyColumns(GridDefinition $grid, User $user): void
    {
        foreach (['entrance_date' => ColumnType::Date, 'leaving_date' => ColumnType::Date,
            'comment' => ColumnType::Text, 'organization_identifier' => ColumnType::Text,
            'vat_organization_identifier' => ColumnType::Text,
            'added_by_login' => ColumnType::Text] as $name => $type) {
            $grid->column($name, __('members.'.$name))->type($type)->filterable()->hiddenByDefault();
        }

        // Legacy declares both login filters, but `Filter_form::add()` keys by name
        // and the second overwrites the first; here both exist.
        if ($user->can('users.view')) {
            $grid->column('login', __('members.login'))->filterable()->hiddenByDefault();
        }

        if ($this->settings->bool('membership_interrupt_enabled')) {
            $grid->column('membership_interrupt', __('members.membership_interrupt'))
                ->type(ColumnType::Boolean)->filterable()->hiddenByDefault();
        }

        if ($this->modules->enabled(Module::Finance)) {
            $grid->column('variable_symbol', __('members.variable_symbol'))->filterable()->hiddenByDefault();
            $grid->column('entrance_fee', __('members.entrance_fee'))
                ->type(ColumnType::Number)->filterable()->hiddenByDefault();
        }

        if ($this->settings->bool('redirection_enabled')) {
            $grid->column('redirect_types', __('members.redirection'))
                ->type(ColumnType::ValueList)->filterable()->hiddenByDefault();
        }

        if ($this->settings->bool('networks_enabled')) {
            $grid->column('cloud', __('members.cloud'))
                ->type(ColumnType::ValueList)->filterable()->hiddenByDefault();
        }
    }

    /** Legacy keeps the add button outside the hiding of the table. */
    private function addButton(GridDefinition $grid, User $user): void
    {
        if ($user->can('create', Member::class)) {
            $grid->button('members/add', __('members.add_new'))->options(['title' => __('members.add_new')]);
        }
    }

    /**
     * Exports and notifications carry the query that narrows the listing, as
     * legacy appends `server::query_string()`; the narrowing lives in
     * `g[<grid>][…]`, so the whole query goes along.
     */
    private function buttons(GridDefinition $grid, User $user, ?string $query): void
    {
        $narrowed = $query === null || $query === '' ? '' : '?'.$query;

        $grid->button('export/vcard/members'.$narrowed, __('members.export_contacts'))
            ->options(['title' => __('members.export_contacts'), 'class' => 'popup_link']);

        $grid->button('export/csv/members'.$narrowed, __('members.export_csv'))
            ->options(['title' => __('members.export_csv'), 'class' => 'popup_link']);

        if ($this->modules->enabled(Module::Notification) && $user->can('notifications.members.new')) {
            $grid->button('notifications/members'.$narrowed, __('members.notifications'));
        }
    }

    private function actions(GridDefinition $grid, User $user): void
    {
        $actions = $grid->actions(__('members.actions'));

        $actions->add((new RowAction('id', __('members.show'), 'members/show'))->icon('member'));

        if ($this->modules->enabled(Module::Finance) && $user->can('accounts.transfers.view')) {
            $actions->add((new RowAction('aid', __('members.show_transfers'), 'transfers/show_by_account'))->icon('money'));
        }
    }
}
