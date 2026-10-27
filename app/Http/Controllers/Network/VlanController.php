<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Actions\CreateVlan;
use App\Domain\Network\Queries\VlansOverview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Network\StoreVlanRequest;
use App\Models\User;
use App\Models\Vlan;
use App\Support\StringKeys;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Envelope\StatusMessages;
use App\Ui\Envelope\UiRedirect;
use App\Ui\Envelope\UiView;
use App\Ui\Form\FieldType;
use App\Ui\Form\FormDefinition;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\Query\GridQuery;
use App\Ui\Grid\RowAction;
use App\Ui\Page\Breadcrumbs;
use Illuminate\Http\Request;

/**
 * VLANy — `Vlans_Controller::show_all` a `::add` staré verze, první
 * skutečný grid a formulář nové verze (DoD fáze 2).
 *
 * Cesty drží tvar staré verze (`vlans/show_all`, `vlans/add`), protože na
 * nich stojí generický router frontendu a uložené odkazy.
 */
class VlanController extends Controller
{
    public function showAll(Request $request, VlansOverview $vlans): UiView
    {
        $user = $this->userOf($request);
        $grid = $this->grid($user);

        GridQuery::load($grid, $vlans->query(), GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true));

        return UiView::make('show_all', [
            'title' => __('vlans.list'),
            'headline' => __('vlans.list'),
            'breadcrumbs' => Breadcrumbs::start()->text(__('vlans.vlans')),
            'table' => $grid->wrapped(),
        ]);
    }

    public function add(Request $request): UiView
    {
        return $this->form($this->userOf($request));
    }

    public function store(StoreVlanRequest $request, CreateVlan $create, StatusMessages $messages): UiView|UiRedirect
    {
        if ($request->isInvalid()) {
            return $this->form($this->userOf($request), $request->all(), $request->failures())->withStatus(422);
        }

        $vlan = $create(
            $request->string('name')->toString(),
            $request->integer('tag_802_1q'),
            $request->filled('comment') ? $request->string('comment')->toString() : null,
        );

        $messages->success(__('vlans.saved'));

        return UiRedirect::to('vlans/show/'.$vlan->id);
    }

    private function grid(User $user): GridDefinition
    {
        $grid = GridDefinition::for('vlans-show-all-grid', 'vlans/show_all')->defaultSort('tag_802_1q');

        if ($user->can('create', Vlan::class)) {
            $grid->button('vlans/add', __('vlans.add_new'));
        }

        $grid->column('id', __('vlans.id'))->orderable()->css('center')->type(ColumnType::Number);
        $grid->column('name', __('vlans.name'))->orderable();
        $grid->column('tag_802_1q', __('vlans.tag'))->orderable()->type(ColumnType::Number);
        $grid->column('devices_count', __('vlans.devices_count'))
            ->orderable()
            ->type(ColumnType::Number)
            ->callback(CallbackName::DevicesField)
            ->reads('devices');

        $this->actions($grid, $user);

        return $grid;
    }

    private function actions(GridDefinition $grid, User $user): void
    {
        $actions = $grid->actions(__('vlans.actions'));

        if ($user->can('viewAny', Vlan::class)) {
            $actions->add((new RowAction('id', __('vlans.show'), 'vlans/show'))->icon('show'));
        }

        if ($user->can('update', Vlan::class)) {
            $actions->add((new RowAction('id', __('vlans.edit'), 'vlans/edit'))->icon('edit'));
        }

        if ($user->can('delete', Vlan::class)) {
            $actions->add((new RowAction('id', __('vlans.delete'), 'vlans/delete'))
                ->icon('delete')
                ->confirm(__('vlans.delete_confirm'))
                ->post());
        }
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  array<string, array{rules: list<string>, messages: list<string>}>  $failures
     */
    private function form(User $user, array $values = [], array $failures = []): UiView
    {
        $form = FormDefinition::for(StoreVlanRequest::class, 'vlans/add')->group(__('vlans.basic_data'));
        $form->field('name')->label(__('vlans.name_field'));
        $form->field('tag_802_1q')->label(__('vlans.tag'))->css('increase_decrease_buttons');
        $form->field('comment', FieldType::Textarea)->label(__('vlans.comment'));
        $form->submit(__('vlans.save'))->fill($values)->invalidate($failures);

        return UiView::make('form', [
            'title' => __('vlans.add_new'),
            'headline' => __('vlans.add_new'),
            'breadcrumbs' => Breadcrumbs::start()
                ->link(__('vlans.vlans'), 'vlans/show_all', $user->can('viewAny', Vlan::class))
                ->text(__('vlans.add')),
            'form' => $form->wrapped(),
        ]);
    }

    private function userOf(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
