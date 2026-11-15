<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MemberDetail;
use App\Domain\Members\Queries\MemberSectionRows;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\StringKeys;
use App\Ui\Envelope\UiView;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\GridState;
use App\Ui\Grid\Query\GridQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Pět výpisů detailu člena, každý na své adrese.
 *
 * Stará verze je staví všechny v jediné metodě o 986 řádcích a pošle je
 * v jednom balíku, i když se čtenář dívá na jednu záložku
 * (`Members_Controller::show`). Tady se zeptá ten, kdo se dívá.
 *
 * Detail je zatím posílá v sobě **taky** — dokud je frontendová stránka
 * `members/show/[id]` čeká v jednom payloadu, byl by rozpad jen na
 * serveru změnou, kterou by nikdo nevyužil (plán, F4.3).
 */
class MemberSectionController extends Controller
{
    public function __construct(
        private readonly MemberSections $sections,
        private readonly MemberSectionRows $rows,
        private readonly MemberDetail $detail,
    ) {}

    public function tickets(Request $request, Member $member): UiView
    {
        $viewer = $this->userOf($request);

        if (! $this->sections->showsTickets($viewer)) {
            return UiView::refused(__('members.tickets.refused'), 403);
        }

        $grid = $this->sections->tickets($viewer, $member);

        return $this->answer($grid->rows($this->rows->tickets($member, App::getLocale())->get()));
    }

    public function users(Request $request, Member $member): UiView
    {
        $viewer = $this->userOf($request);
        $grid = $this->sections->users($viewer, $member);

        GridQuery::load($grid, $this->rows->users($member), $this->stateOf($request, $grid));

        return $this->answer($grid);
    }

    public function contacts(Request $request, Member $member): UiView
    {
        $viewer = $this->userOf($request);
        $owner = $this->detail->mainUser($member);
        $grid = $this->sections->contacts($viewer, $member, $owner);

        return $this->answer($grid->rows($this->rows->contacts($owner, App::getLocale())->get()));
    }

    public function interrupts(Request $request, Member $member): UiView
    {
        $viewer = $this->userOf($request);

        if (! $this->sections->showsInterrupts()) {
            return UiView::refused(__('members.interrupts.refused'), 403);
        }

        $grid = $this->sections->interrupts($viewer, $member);

        return $this->answer($grid->rows($this->rows->interrupts($member)->get()));
    }

    public function redirections(Request $request, Member $member): UiView
    {
        $viewer = $this->userOf($request);

        if (! $this->sections->showsRedirections()) {
            return UiView::refused(__('members.redirections.refused'), 403);
        }

        $grid = $this->sections->redirections($viewer, $member, $this->rows->redirectionCount($member));

        GridQuery::load($grid, $this->rows->redirections($member), $this->stateOf($request, $grid));

        return $this->answer($grid);
    }

    private function stateOf(Request $request, GridDefinition $grid): GridState
    {
        return GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true);
    }

    /** Jeden výpis sám o sobě — stránka, na které není nic jiného než tabulka. */
    private function answer(GridDefinition $grid): UiView
    {
        return UiView::make('show_all', ['table' => $grid->wrapped()]);
    }
}
