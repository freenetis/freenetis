<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MemberDetail;
use App\Domain\Members\Queries\MemberSectionRows;
use App\Domain\Members\Queries\MembersOverview;
use App\Http\Controllers\Controller;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Členové — `Members_Controller::show_all` staré verze.
 *
 * Co výpis ukazuje, rozhodují moduly a nastavení: číselné řady, finance,
 * přesměrování a bílá listina si každé svůj sloupec přinesou, nebo ne.
 * Sloupec vypnutého modulu se **nedeklaruje**, takže se podle něj nedá ani
 * filtrovat — viditelnost je prezentace, oprávnění a moduly jsou něco
 * jiného (5.2).
 *
 * Dvě věci z téhle akce tu nejsou:
 *
 * * **režim `$regs`** — tlačítko „Upravit přihlášky“ promění výpis ve
 *   formulář se zatržítky a hromadně je uloží (`members.php:169` a `:304`).
 *   Kontrakt gridu drží `form` na `false` a je to zápis; patří k F4.5.
 * * **akce „Smazat člena“** — stará verze ji deklaruje pod podmínkou
 *   `is_former_for_more_than_limit_years`, jenže ta volá
 *   `test::object_has_attributes($item, 'type', 'leaving_date')` se dvěma
 *   řetězci místo pole, takže vrací `false` vždycky
 *   (`helpers/test.php:43`). Akce se tím ve staré verzi nikdy nevykreslí
 *   a `members/delete_former` se stejnou podmínkou odmítne i přímý
 *   přístup (`members.php:3587`). Mazání bývalého člena je tedy ve staré
 *   verzi nedosažitelné; jestli ho nová verze má oživit, rozhodne F4.5
 *   spolu s tou akcí.
 */
class MemberController extends Controller
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Modules $modules,
    ) {}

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

    /**
     * Detail člena — `Members_Controller::show`, 986 řádků v jedné metodě.
     *
     * Pět výpisů, které na detailu visí, má každý **svou adresu**
     * (`MemberSectionController`). Posílají se zatím i tady, protože
     * frontendová stránka `members/show/[id]` čeká jeden payload se vším;
     * DoD fáze je splněná, až si je začne načítat sama (plán, F4.3).
     */
    public function show(
        Request $request,
        Member $member,
        MemberPage $page,
        MemberSections $sections,
        MemberSectionRows $rows,
        MemberDetail $detail,
    ): UiView {
        $viewer = $this->userOf($request);
        $owner = $detail->mainUser($member);

        return UiView::make('members/show', [
            ...$page->of($viewer, $member, App::getLocale(), $owner),
            ...$this->embeddedSections($request, $viewer, $member, $owner, $sections, $rows),
            'breadcrumbs' => Breadcrumbs::start()
                ->link(__('members.members'), 'members/show_all', $viewer->can('viewAny', Member::class))
                ->text((string) $member->name),
        ]);
    }

    /**
     * Výpisy vložené do detailu — totéž, co pošlou jejich vlastní adresy.
     *
     * @return array<string, mixed>
     */
    private function embeddedSections(
        Request $request,
        User $viewer,
        Member $member,
        ?User $owner,
        MemberSections $sections,
        MemberSectionRows $rows,
    ): array {
        return [
            'ticket_grid' => $sections->showsTickets($viewer)
                ? $sections->tickets($viewer, $member)->rows($rows->tickets($member, App::getLocale())->get())->wrapped()
                : '',
            'users_grid' => $sections->users($viewer, $member)->rows($rows->users($member)->get())->wrapped(),
            'contacts_grid' => $sections->contacts($viewer, $member, $owner)
                ->rows($rows->contacts($owner, App::getLocale())->get())->wrapped(),
            'membership_interrupts_grid' => $sections->showsInterrupts()
                ? $sections->interrupts($viewer, $member)->rows($rows->interrupts($member)->get())->wrapped()
                : '',
            'redir_grid' => $sections->showsRedirections()
                ? $this->redirections($request, $viewer, $member, $sections, $rows)->wrapped()
                : '',
        ];
    }

    /**
     * Výpis přesměrování je ten jediný z pěti, který stránkuje.
     *
     * Bez načtení stavu by nesl všechny adresy člena najednou — u spolku
     * samotného jich je v kopii produkce 1962 — v pořadí, v jakém je
     * vrátila databáze, a stránkovač by k tomu tvrdil, že nejsou žádné.
     */
    private function redirections(
        Request $request,
        User $viewer,
        Member $member,
        MemberSections $sections,
        MemberSectionRows $rows,
    ): GridDefinition {
        $grid = $sections->redirections($viewer, $member, $rows->redirectionCount($member));

        GridQuery::load(
            $grid,
            $rows->redirections($member),
            GridRequest::stateFor($grid, StringKeys::of($request->query())),
        );

        return $grid;
    }

    /** Spojení na cloudy stojí šest tabulek — přidá se, jen když se podle nich filtruje. */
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

        // Řadit podle pořadového čísla stará verze umí (`members.php:70`),
        // filtrovat ne — formulář pro něj pole nemá. Je to tatáž data pod
        // týmž nastavením a týmž oprávněním, takže přibylo.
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
     * Pole, podle kterých stará verze filtruje, ale sloupec pro ně nemá.
     *
     * Deklarované být musí, protože filtrovat smí jen deklarovaný sloupec
     * (5.2.4). `applicant_connected_from` tu není: patřilo modulu
     * samoregistrace, který se zahazuje (kapitola 8, O5).
     */
    private function filterOnlyColumns(GridDefinition $grid, User $user): void
    {
        foreach (['entrance_date' => ColumnType::Date, 'leaving_date' => ColumnType::Date,
            'comment' => ColumnType::Text, 'organization_identifier' => ColumnType::Text,
            'vat_organization_identifier' => ColumnType::Text,
            'added_by_login' => ColumnType::Text] as $name => $type) {
            $grid->column($name, __('members.'.$name))->type($type)->filterable()->hiddenByDefault();
        }

        // Filtr na přihlašovací jméno uživatele člena odpovídá na otázku
        // „komu patří login X", a to nikde ve výpisu vidět není. Stará
        // verze ho sice deklaruje, ale přijde o něj: `Filter_form::add()`
        // klíčuje podle jména a druhé volání to první přepíše
        // (`members.php:4759`), takže jí zbude jen „Přidal (přihl. jméno)".
        // Tady jsou oba, a ten o uživatelích za právem je vidět.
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

    /** Přidat člena jde i nad skrytou tabulkou — stará verze to tlačítko mimo skrytí drží. */
    private function addButton(GridDefinition $grid, User $user): void
    {
        if ($user->can('create', Member::class)) {
            $grid->button('members/add', __('members.add_new'))->options(['title' => __('members.add_new')]);
        }
    }

    /**
     * Exporty a upozornění berou s sebou, podle čeho je výpis zúžený.
     *
     * Stará verze k nim lepí `server::query_string()`, aby vCard, CSV
     * i upozornění platily pro to, co je vidět, ne pro celou tabulku. Nové
     * zúžení je v `g[<grid>][…]`, takže se přikládá celý dotaz.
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
