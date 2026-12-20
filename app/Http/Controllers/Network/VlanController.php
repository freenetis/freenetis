<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Actions\CreateVlan;
use App\Domain\Network\Queries\DevicesOnVlan;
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
use App\Ui\Page\ModelInstance;
use App\Ui\Page\PageLinks;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;

/**
 * The paths keep the legacy shape (`vlans/show_all`, `vlans/add`): the
 * frontend's generic router and saved links depend on them.
 */
class VlanController extends Controller
{
    public function showAll(Request $request, VlansOverview $vlans, #[CurrentUser] User $user): UiView
    {
        $grid = $this->grid($user);

        GridQuery::load($grid, $vlans->query(), GridRequest::stateFor($grid, StringKeys::of($request->query()), primary: true));

        return UiView::make('show_all', [
            'title' => __('vlans.list'),
            'headline' => __('vlans.list'),
            'breadcrumbs' => Breadcrumbs::start()->text(__('vlans.vlans')),
            'table' => $grid->wrapped(),
        ]);
    }

    /** The VLAN and the devices with an interface on it (`Vlans_Controller::show`). */
    public function show(Vlan $vlan, DevicesOnVlan $devices, #[CurrentUser] User $user): UiView
    {
        $headline = __('vlans.detail').' - '.$vlan->name;

        return UiView::make('vlans/show', [
            'title' => $headline,
            'headline' => $headline,
            'breadcrumbs' => Breadcrumbs::start()
                ->link(__('vlans.vlans'), 'vlans/show_all')
                ->text((string) $vlan->name),
            'vlan' => new ModelInstance('Vlan_Model', [
                'id' => $vlan->id,
                'name' => $vlan->name,
                'tag_802_1q' => $vlan->tag_802_1q,
                'comment' => $vlan->comment,
            ]),
            'links' => PageLinks::start()
                ->link(__('vlans.edit'), 'vlans/edit/'.$vlan->id, $user->can('update', Vlan::class))
                ->deleteLink(__('vlans.delete'), 'vlans/delete/'.$vlan->id, $user->can('delete', Vlan::class))
                ->toList(),
            'grid' => $this->devicesGrid($user, $vlan)->rows($devices->of($vlan, __('vlans.port')))->wrapped(),
        ]);
    }

    public function add(#[CurrentUser] User $user): UiView
    {
        return $this->form($user);
    }

    public function store(StoreVlanRequest $request, CreateVlan $create, StatusMessages $messages, #[CurrentUser] User $user): UiView|UiRedirect
    {
        if ($request->isInvalid()) {
            return $this->form($user, $request->all(), $request->failures())->withStatus(422);
        }

        $vlan = $create->handle(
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

    private function devicesGrid(User $user, Vlan $vlan): GridDefinition
    {
        $grid = GridDefinition::for('vlans-show-grid', 'vlans/show/'.$vlan->id)->unpaged();

        $grid->column('id', __('vlans.id'))->css('center')->type(ColumnType::Number);
        $grid->column('name', __('vlans.device_name'));
        $grid->column('ports_count', __('vlans.ports_count'))
            ->type(ColumnType::Number)
            ->callback(CallbackName::PortsField)
            ->reads('ports');
        $grid->column('ip_address', __('vlans.ip_address'))
            ->callback(CallbackName::IpAddressField)
            ->reads('ip_address_id');

        $actions = $grid->actions(__('vlans.actions'));

        if ($user->can('devices.view')) {
            $actions->add((new RowAction('id', __('vlans.show'), 'devices/show'))->icon('show'));
        }

        if ($user->can('devices.edit')) {
            $actions->add((new RowAction('id', __('vlans.edit'), 'devices/edit'))->icon('edit'));
        }

        if ($user->can('devices.delete')) {
            $actions->add((new RowAction('id', __('vlans.delete'), 'devices/delete'))
                ->icon('delete')
                ->confirm(__('vlans.delete_confirm'))
                ->post());
        }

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
}
