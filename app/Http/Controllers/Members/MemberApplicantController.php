<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\ApplicantsOverview;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\User;
use App\Support\StringKeys;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Envelope\UiView;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\Query\GridQuery;
use App\Ui\Grid\RowAction;
use App\Ui\Page\Breadcrumbs;
use Illuminate\Http\Request;

/**
 * Zájemci o členství — `Members_Controller::applicants` staré verze.
 *
 * Tabulka se tu neskrývá při prvním načtení jako u členů: zájemců je
 * řádově méně a stará verze se `grid_hide_on_first_load` v téhle akci
 * neptá.
 *
 * Co z téhle akce **nejde** s F4.1: zatržítko „schválit“ a hromadné
 * schválení vybraných. Zatržítko je formulářový sloupec a kontrakt gridu
 * drží `form` na `false`, hromadná akce vede na `approve_multiple_applicants`,
 * které zapisuje — obojí patří k workflow členství (F4.5), kde schvalování
 * vzniká.
 */
class MemberApplicantController extends Controller
{
    public function index(Request $request, ApplicantsOverview $applicants): UiView
    {
        $user = $this->userOf($request);
        $grid = $this->grid($user);

        GridQuery::load(
            $grid,
            $applicants->query(),
            GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true),
        );

        return UiView::make('show_all', [
            'title' => __('members.applicants.list'),
            'headline' => __('members.applicants.list'),
            'description' => [__('members.applicants.how_to_approve'), __('members.applicants.how_to_refuse')],
            'breadcrumbs' => Breadcrumbs::start()
                ->link(__('members.members'), 'members/show_all', $user->can('viewAny', Member::class))
                ->text(__('members.applicants.list')),
            'table' => $grid->wrapped(),
        ]);
    }

    private function grid(User $user): GridDefinition
    {
        $grid = GridDefinition::for('members-applicants-grid', 'members/applicants')->defaultSort('id');

        $grid->column('id', __('members.id'))->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('name', __('members.name'))->orderable()->filterable()->searchable();
        $grid->column('street', __('members.street'))->orderable()->type(ColumnType::Select)->filterable()->searchable();
        // Číslo popisné je text: v kopii produkce je 169 adres tvaru
        // `86/9`. Filtrační formulář staré verze mu říká `number`, ale
        // žádnou podmínku na tvar hodnoty nemá, takže `= '86/9'` tam byl
        // platný dotaz; jako číslo deklarované by ho nová verze odmítla.
        $grid->column('street_number', __('members.street_number'))->orderable()->filterable();
        $grid->column('town', __('members.town'))->orderable()->type(ColumnType::Select)->filterable()->searchable();
        $grid->column('applicant_registration_datetime', __('members.applicants.registration_time'))
            ->orderable()->type(ColumnType::Date)->filterable();
        $grid->column('applicant_connected_from', __('members.applicants.connected_from'))
            ->orderable()->type(ColumnType::Date)->filterable();
        $grid->column('registration', __('members.registration'))
            ->orderable()->type(ColumnType::Boolean)->filterable()
            ->callback(CallbackName::RegistrationField);
        $grid->column('comment', __('members.comment'))
            ->orderable()->filterable()->searchable()
            ->callback(CallbackName::LimitedText);

        $this->actions($grid, $user);

        return $grid;
    }

    /**
     * Schválit jde zájemce, který podal přihlášku.
     *
     * Stará verze se ptá `condition::is_applicant_registration`, což je
     * „přihláška přišla, **nebo** to nastavení samoregistrace nevyžaduje“.
     * Modul samoregistrace se zahazuje (kapitola 8, O5) a s ním i to
     * nastavení, takže zbývá první polovina.
     */
    private function actions(GridDefinition $grid, User $user): void
    {
        $actions = $grid->actions(__('members.actions'));

        $actions->add((new RowAction('id', __('members.applicants.show'), 'members/show'))->icon('show'));

        if ($user->can('members.edit')) {
            $actions->add((new RowAction('id', __('members.applicants.approve'), 'members/approve_applicant'))
                ->icon('member')
                ->when(static fn (array $row): bool => (bool) ($row['registration'] ?? false)));
        }

        if ($user->can('members.delete')) {
            $actions->add((new RowAction('id', __('members.applicants.delete'), 'members/delete_applicant'))
                ->icon('delete')
                ->confirm(__('members.delete_confirm')));
        }
    }
}
