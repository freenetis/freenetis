<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\StringKeys;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Envelope\UiView;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\FirstLoad;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\Query\GridQuery;
use App\Ui\Grid\RowAction;
use App\Ui\Page\Breadcrumbs;
use Illuminate\Http\Request;

/**
 * Uživatelé — `Users_Controller::show_all` staré verze.
 *
 * Tady se zavírá díra z kapitoly 5.2: stará verze čte výpis dotazem
 * `SELECT u.*` (`models/user.php:174`) a `Grid::_toArray()` pošle celý
 * řádek, takže hash hesla i `application_password` v otevřeném tvaru
 * odejdou do prohlížeče každému, kdo smí vidět seznam. Nová verze posílá
 * jen deklarované sloupce a žádný z nich heslo není.
 */
class UserController extends Controller
{
    public function showAll(
        Request $request,
        UsersOverview $users,
        FirstLoad $firstLoad,
        Modules $modules,
    ): UiView {
        $user = $this->userOf($request);
        $grid = $this->grid($user, $modules);
        $state = GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true);

        if ($firstLoad->hidesGrid($state)) {
            $grid->state($state);
        } else {
            $this->buttons($grid, $request->getQueryString());
            GridQuery::load($grid, $users->query(), $state);
        }

        return $this->page($grid);
    }

    /**
     * Nadpis nad tabulkou drží stará verze v samotném gridu
     * (`new Grid('users', __('List of all users'))`) a `headline` nechává
     * prázdný; `GridDefinition` titulek nemá, takže ho nese `headline` —
     * uživatel vidí tentýž text na témž místě.
     */
    private function page(GridDefinition $grid): UiView
    {
        return UiView::make('show_all', [
            'title' => __('users.list'),
            'headline' => __('users.list'),
            'breadcrumbs' => Breadcrumbs::start()->text(__('users.users')),
            'table' => $grid->wrapped(),
        ]);
    }

    private function grid(User $user, Modules $modules): GridDefinition
    {
        $grid = GridDefinition::for('users-show-all-grid', 'users/show_all')->defaultSort('id');

        $grid->column('id', __('users.id'))->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('name', __('users.name'))->orderable()->filterable()->searchable();
        $grid->column('surname', __('users.surname'))->orderable()->filterable()->searchable();
        $grid->column('login', __('users.login'))->orderable()->filterable()->searchable();
        $grid->column('member_name', __('users.member'))
            ->orderable()
            ->filterable()
            ->searchable()
            ->help(__('users.member_help'))
            ->callback(CallbackName::MemberField)
            ->reads('member_id');

        $this->filterOnlyColumns($grid);
        $this->actions($grid, $user, $modules);

        return $grid;
    }

    /**
     * Pole, podle kterých stará verze filtruje, ale sloupec pro ně nemá.
     *
     * Deklarované být musí, protože filtrovat smí jen deklarovaný sloupec
     * (5.2.4). Skryté jsou proto, že je výpis staré verze neukazuje; kdo
     * si je zapne, uvidí je.
     */
    private function filterOnlyColumns(GridDefinition $grid): void
    {
        $grid->column('member_id', __('users.member_id'))->type(ColumnType::Number)->filterable()->hiddenByDefault();
        $grid->column('type', __('users.type'))->type(ColumnType::SelectNumber)->filterable()->hiddenByDefault();
        $grid->column('birthday', __('users.birthday'))->type(ColumnType::Date)->filterable()->hiddenByDefault();

        foreach (['email', 'phone', 'jabber', 'icq'] as $contact) {
            $grid->column($contact, __('users.'.$contact))->filterable()->hiddenByDefault();
        }
    }

    /**
     * Export kontaktů — stará verze ho nad skrytou tabulkou nenabízí.
     *
     * Bere s sebou, podle čeho je výpis zúžený: stará verze k němu lepí
     * `server::query_string()` (`users.php:174`), aby vCard platila pro to,
     * co je vidět, ne pro všechny uživatele.
     */
    private function buttons(GridDefinition $grid, ?string $query): void
    {
        $narrowed = $query === null || $query === '' ? '' : '?'.$query;

        $grid->button('export/vcard/users'.$narrowed, __('users.export_contacts'))
            ->options(['title' => __('users.export_contacts'), 'class' => 'popup_link']);
    }

    private function actions(GridDefinition $grid, User $user, Modules $modules): void
    {
        $actions = $grid->actions(__('users.actions'));

        $actions->add((new RowAction('id', __('users.show'), 'users/show'))->icon('member'));

        if ($user->can('devices.view')) {
            $actions->add((new RowAction('id', __('users.show_devices'), 'devices/show_by_user'))->icon('devices'));
        }

        if ($modules->enabled(Module::Works) && $user->can('works.work.view')) {
            $actions->add((new RowAction('id', __('users.show_works'), 'works/show_by_user'))->icon('work'));
        }
    }
}
