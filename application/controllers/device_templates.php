<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * Manages device templates.
 * 
 * PHP8.1-tested
 * 
 * @package Controller
 * @author Ondřej Fibich
 */
class Device_templates_Controller extends Controller
{
	/**
	 * Constructor, only test if networks is enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if (!Settings::get('networks_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		url::redirect('device_templates/show_all');
	}

	/**
	 * Shows all templates
	 */
	public function show_all()
	{
		// access check
		if (!$this->acl_check_view('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}

		// model
		$device_templates = new Device_template_Model();

		// gets data
		$query = $device_templates->get_all_templates();

		// grid
		$grid = new Grid('clouds', null, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));

		if ($this->acl_check_new('Device_templates_Controller', 'device_template'))
		{
			$grid->add_new_button('device_templates/add', 'Add new template');
			$grid->add_new_button('device_templates/import_from_file', 'Import device templates');
		}
		
		$grid->add_new_button('device_templates/export_to_json', 'Export device templates');

		$grid->field('id')
				->label('ID');
		
		$grid->field('enum_type_translated')
				->label('Type');
		
		$grid->field('name');
		
		$grid->callback_field('default')
				->callback('callback::boolean');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->url('device_templates/show');
		
		if ($this->acl_check_edit('Device_templates_Controller', 'device_template'))
		{
			$actions->add_action()
					->icon_action('edit')
					->url('device_templates/edit');
		}
		
		if ($this->acl_check_delete('Device_templates_Controller', 'device_template'))
		{			
			$actions->add_action()
					->icon_action('delete')
					->url('device_templates/delete')
					->class('delete_link');
		}
		
		// load datasource
		$grid->datasource($query);
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->text('Device templates')
				->html();

		// main view
		$view = new View('main');
		$view->title = __('List of all device templates');
		$view->content = new View('show_all');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = __('List of all device templates');
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Show device template with given ID
	 *
	 * @param integer $device_template_id 
	 */
	public function show($device_template_id = NULL)
	{
		// param check
		if (!$device_template_id || !is_numeric($device_template_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check acess
		if (!$this->acl_check_view('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}

		$device_templates_model = new Device_template_Model($device_template_id);
		
		// exist record
		if (!$device_templates_model->id)
		{
			Controller::error(RECORD);
		}		
		
		$device_active_link = new Device_active_link_Model();
		$active_links = $device_active_link->get_device_active_links(
				$device_template_id,
				Device_active_link_Model::TYPE_TEMPLATE
		);
		
		$active_links_grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> $active_links->count()
		));
		
		$active_links_grid->Field('id')
				->label('ID');
		
		$active_links_grid->Field('url_pattern')
				->label('URL pattern');
		
		$active_links_grid->Field('name');
		
		$active_links_grid->Field('title');
		
		if ($this->acl_check_view('Device_active_links_Controller', 'active_links'))
		{
			$actions = $active_links_grid->grouped_action_field();
			
			$actions->add_action('id')
					->icon_action('show')
					->url('device_active_links/show');
		}
		
		$active_links_grid->datasource($active_links);
		
		$headline = $device_templates_model->name . ' (' . $device_template_id . ')';
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('device_templates/show_all', 'Devices templates',
						$this->acl_check_view('Device_templates_Controller', 'device_template'))
				->disable_translation()
				->text($headline)
				->html();

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('device_templates/show');
		$view->content->device_template = $device_templates_model;
		$view->content->iface_model = new Iface_Model();
		$view->content->ivals = $device_templates_model->get_value();
		$view->content->active_links_grid = $active_links_grid;

		$ivals = $view->content->ivals;
		$device_template = $device_templates_model;

		$links = array();

		if ($this->acl_check_edit('Devices_Controller', 'devices'))
		{
			$links[] = html::anchor(
					'device_templates/edit/' . $device_template->id, __('Edit')
			);
		}

		if ($this->acl_check_delete('Devices_Controller', 'devices'))
		{
			$links[] = html::anchor(
					'device_templates/delete/' . $device_template->id, __('Delete'),
					array('class' => 'delete_link')
			);
		}

		$names_of = function ($items)
		{
			$names = array();

			foreach ($items as $item)
			{
				if (!empty($item['name']))
				{
					$names[] = $item['name'];
				}
			}

			return $names;
		};

		$wireless_rows = array();

		foreach ($ivals[Iface_Model::TYPE_WIRELESS]['items'] as $item)
		{
			$wireless_rows[] = array(
				$item['name'],
				Iface_Model::get_wireless_mode(@$item['wireless_mode']),
				Iface_Model::get_wireless_antenna(@$item['wireless_antenna']),
				@$item['wireless_antenna_gain'],
				@$item['wireless_antenna_azimuth']
			);
		}

		$port_rows = array();

		foreach ($ivals[Iface_Model::TYPE_PORT]['items'] as $item)
		{
			$port_rows[] = array(
				$item['name'],
				__('Port') . ' ' . $item['number'],
				Iface_Model::get_port_mode($item['port_mode'])
			);
		}

		$default_iface = (preg_match('/^(\d+):(\d+)$/', (string) @$ivals['default_iface'], $r))
				? @$ivals[$r[1]]['items'][$r[2]]['name']
				: __('Not set');

		$view->content->headline = $headline;
		$view->content->links = $links;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'rows' => array
					(
						array('label' => __('Trade name'), 'value' => $device_template->name),
						array(
							'label' => __('Type'),
							'value' => $device_template->enum_type->get_value()
						),
						array(
							'label' => __('Default'),
							'value' => $device_template->default ? __('Yes') : __('No')
						),
						array(
							'label'	=> __('Default interface'),
							'help'	=> help::hint(__(
									'Default iface is used as filled iface in permitting of the connection request'
							)),
							'value'	=> $default_iface
						),
					)
				),
				array
				(
					'title'	=> __('Ethernet interfaces'),
					'rows'	=> array
					(
						array(
							'label' => __('Count'),
							'value' => $ivals[Iface_Model::TYPE_ETHERNET]['count']
						),
						array(
							'label' => __('Names'),
							'value' => $names_of($ivals[Iface_Model::TYPE_ETHERNET]['items'])
						),
					)
				),
				array
				(
					'title'	=> __('Wireless interfaces'),
					'rows'	=> array
					(
						array(
							'label' => __('Minimal count'),
							'value' => $ivals[Iface_Model::TYPE_WIRELESS]['min_count']
						),
						array(
							'label' => __('Maximal count'),
							'value' => $ivals[Iface_Model::TYPE_WIRELESS]['max_count']
						),
					),
					'table'	=> array
					(
						'columns'	=> array(
							__('Name'), __('Wireless mode'), __('Antenna type'),
							__('Antenna gain'), __('Antenna azimuth')
						),
						'rows'		=> $wireless_rows
					)
				),
				array
				(
					'title'	=> __('Ports'),
					'rows'	=> array
					(
						array(
							'label' => __('Count'),
							'value' => $ivals[Iface_Model::TYPE_PORT]['count']
						),
					),
					'table'	=> array
					(
						'columns'	=> array(__('Name'), __('Port number'), __('Port mode')),
						'rows'		=> $port_rows
					)
				),
				array
				(
					'title'	=> __('Internal interfaces'),
					'rows'	=> array
					(
						array(
							'label' => __('Count'),
							'value' => $ivals[Iface_Model::TYPE_INTERNAL]['count']
						),
						array(
							'label' => __('Names'),
							'value' => $names_of($ivals[Iface_Model::TYPE_INTERNAL]['items'])
						),
					)
				)
			)
		);

		if ($this->acl_check_view('Device_active_links_Controller', 'active_links'))
		{
			$view->content->tables = array('active_links' => $active_links_grid);
			$view->content->labels = array('active_links' => __('Device active links'));
		}

		$view->render(TRUE);
	}

	/**
	 * Adds device template
	 * 
	 * @param integer $enum_type_id		Prefilled enum type
	 */
	/**
	 * Builds the per-interface rows of the template form from the counts.
	 *
	 * views/js/device_templates_add.php builds these in the browser, adding
	 * and dropping a row on every keystroke in a count field
	 * (make_ethernet_inputs and friends, ~486 lines). The counts are known
	 * here, so the rows are built here instead and the count fields ask for
	 * the form to be rebuilt when they change - the same turn devices/add
	 * took with its device template (JS-06, and JS-05 before it).
	 *
	 * Field names are the ones validate_form_value() and the save read:
	 * `values[type][items][i][name]`, and per kind the port's number and
	 * mode or the wireless mode, antenna, gain and azimuth.
	 *
	 * @param array $groups iface type => Form_Group to fill
	 * @param array $counts iface type => how many rows
	 * @param array $items  iface type => the rows a saved template holds
	 * @return array        default_iface options, as "type:index" => label
	 */
	private function create_template_item_rows($groups, $counts, $items = array())
	{
		$candidates = array();

		// The legacy page builds these itself, on every keystroke in a count
		// field; two inputs of every name is worse than none.
		if (!$this->builds_generated_rows())
		{
			return $candidates;
		}

		foreach ($groups as $type => $group)
		{
			// The legacy script caps a count at 99 whatever is typed, and so
			// does the field's own length rule.
			$count = min(99, max(0, intval(@$counts[$type])));
			$saved = isset($items[$type]) ? array_values($items[$type]) : array();
			$prefix = 'values[' . $type . '][items][';

			for ($row = 0; $row < $count; $row++)
			{
				$item = isset($saved[$row]) ? $saved[$row] : array();
				$name = isset($item['name'])
						? $item['name']
						: Iface_Model::get_default_name($type) .
								($type == Iface_Model::TYPE_PORT ? ' ' : '') .
								// An internal interface is numbered from zero
								// in the legacy script; the rest from one.
								($type == Iface_Model::TYPE_INTERNAL
										? $row : $row + 1);

				$group->row($row, $name
						? $name
						: __('Interface') . ' ' . ($row + 1));

				$group->input($prefix . $row . '][name]')
						->label(__('Name'))
						->value($name);

				if ($type == Iface_Model::TYPE_PORT)
				{
					$group->input($prefix . $row . '][number]')
							->label(__('Port number'))
							->value(isset($item['number']) ? $item['number'] : $row + 1)
							->rules('valid_numeric');
					// The legacy script offers the modes with none marked, so
					// the browser preselects the first - which is what a
					// port ends up with unless someone picks another.
					$group->dropdown($prefix . $row . '][port_mode]')
							->label(__('Mode'))
							->options(Iface_Model::get_port_modes())
							->selected(isset($item['port_mode'])
									? $item['port_mode']
									: Iface_Model::PORT_MODE_ACCESS);
				}

				if ($type == Iface_Model::TYPE_WIRELESS)
				{
					$group->dropdown($prefix . $row . '][wireless_mode]')
							->label(__('Wireless mode'))
							->options(Iface_Model::get_wireless_modes())
							->selected(isset($item['wireless_mode'])
									? $item['wireless_mode']
									: Iface_Model::WIRELESS_MODE_CLIENT);
					$group->dropdown($prefix . $row . '][wireless_antenna]')
							->label(__('Antenna type'))
							->options(Iface_Model::get_wireless_antennas())
							->selected(isset($item['wireless_antenna'])
									? $item['wireless_antenna']
									: Iface_Model::WIRELESS_ANTENNA_SECTIONAL);
					$group->input($prefix . $row . '][wireless_antenna_gain]')
							->label(__('Antenna gain'))
							->value(isset($item['wireless_antenna_gain'])
									? $item['wireless_antenna_gain'] : '');
					$group->input($prefix . $row . '][wireless_antenna_azimuth]')
							->label(__('Antenna azimuth'))
							->value(isset($item['wireless_antenna_azimuth'])
									? $item['wireless_antenna_azimuth'] : '');
				}

				// An internal interface cannot be the default one - the
				// legacy script gives every other kind's row a radio and
				// leaves the internal rows without.
				if ($type != Iface_Model::TYPE_INTERNAL)
				{
					$candidates[$type . ':' . $row] = $name;
				}
			}

			$group->row(NULL);
		}

		return $candidates;
	}

	/**
	 * The rows the form should show for each kind, given what was posted.
	 *
	 * Wireless is described by a range, and the rows follow the maximum -
	 * raised to the minimum when someone types a maximum below it, which is
	 * what both the legacy script and validate_form_value() do.
	 *
	 * @param array $posted the `values` the form came back with
	 * @return array iface type => count
	 */
	private static function template_item_counts($posted)
	{
		$min = intval(@$posted[Iface_Model::TYPE_WIRELESS]['min_count']);
		$max = intval(@$posted[Iface_Model::TYPE_WIRELESS]['max_count']);

		return array
		(
			Iface_Model::TYPE_ETHERNET	=> intval(@$posted[Iface_Model::TYPE_ETHERNET]['count']),
			Iface_Model::TYPE_WIRELESS	=> max($min, $max),
			Iface_Model::TYPE_PORT		=> intval(@$posted[Iface_Model::TYPE_PORT]['count']),
			Iface_Model::TYPE_INTERNAL	=> intval(@$posted[Iface_Model::TYPE_INTERNAL]['count'])
		);
	}

	public function add($enum_type_id = NULL)
	{
		// check access
		if (!$this->acl_check_new('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}
		
		// enum types dropdown model
		$et_model = new Enum_type_Model();
		$enum_types = array
		(
			NULL => '---- ' . __('Select type') . ' ----'
		) + $et_model->get_values(Enum_type_Model::DEVICE_TYPE_ID);

		// Device active links
		$device_active_links_model = new Device_active_link_Model();
		
		$all_active_links = $device_active_links_model->get_all_active_links();
		
		$active_links = array();
		
		foreach($all_active_links AS $active_link)
		{
			if (!$active_link->name)
				$active_links[$active_link->id] = $active_link->title;
			else
				$active_links[$active_link->id] = $active_link->name.' ('.$active_link->title.')';
		}
		
		// form
		$form = new Forge();

		$group_basic = $form->group('Basic information');

		$group_basic->input('name')
				->label('Trade name')
				->rules('required')
				->autocomplete('json/device_trade_name');

		$group_basic->dropdown('enum_types')
				->label('Type')
				->options($enum_types)
				->selected($enum_type_id)
				->rules('required')
				->style('width: 200px');

		$group_basic->checkbox('default')
				->label('Default for this device type?');

		$group_basic->dropdown('active_links_select[]')
				->label('Device active links')
				->options($active_links)
				->multiple('multiple')
				->size(10);
		
		// eth
		
		$eth_form = $form->group('Ethernet interfaces');
		
		$eth_form->input('values[' . Iface_Model::TYPE_ETHERNET . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->rebuild_on_change();

		// wlan
		
		$wlan_form = $form->group('Wireless interfaces');
		
		$wlan_form->input('values[' . Iface_Model::TYPE_WIRELESS . '][min_count]')
				->label('Minimal count')
				->rules('valid_numeric|length[0,2]')
				->rebuild_on_change();
		
		$wlan_form->input('values[' . Iface_Model::TYPE_WIRELESS . '][max_count]')
				->label('Maximal count')
				->rules('valid_numeric|length[0,2]')
				->rebuild_on_change();

		// ports
		
		$port_form = $form->group('Ports');
		
		$port_form->input('values[' . Iface_Model::TYPE_PORT . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->rebuild_on_change();

		// internal
		
		$internal_form = $form->group('Internal interfaces')->visible(FALSE);
		
		$internal_form->input('values[' . Iface_Model::TYPE_INTERNAL . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->rebuild_on_change();

		// One row per interface, out of the counts above (JS-06).
		$posted_values = $this->input->post('values');
		$candidates = $this->create_template_item_rows(array
		(
			Iface_Model::TYPE_ETHERNET	=> $eth_form,
			Iface_Model::TYPE_WIRELESS	=> $wlan_form,
			Iface_Model::TYPE_PORT		=> $port_form,
			Iface_Model::TYPE_INTERNAL	=> $internal_form
		), self::template_item_counts(is_array($posted_values) ? $posted_values : array()));

		// The legacy script puts a radio on every row it generates; one
		// dropdown says the same thing and posts the same "type:index" the
		// save reads. It belongs to the generated rows, so it appears only
		// where they do.
		if ($this->builds_generated_rows())
		{
			$group_basic->dropdown('default_iface')
					->label(__('Default interface') . ' ' . html::image(array
					(
						'src'	=> 'media/images/icons/help.png',
						'title'	=> __('Default iface is used as filled iface in permitting of the connection request')
					)))
					->options($candidates)
					->selected($this->input->post('default_iface'));
		}
		
		$form->submit('Add');

		// Rebuilding the rows around a new count is not a save (JS-06).
		$is_rebuild = (bool) $this->input->post('rebuild_on_change');

		// validate form and save data
		if (!$is_rebuild && $form->validate())
		{
			// data
			$form_data = $form->as_array(FALSE);
			$vals = $_POST['values'];
			$vals['default_iface'] = @$_POST['default_iface'];
			
			// parse values
			$this->validate_form_value($vals);
			$default = isset($form_data['default']) && $form_data['default'];
			
			// model
			$device_template_model = new Device_template_Model();
			$device_template_model->name = htmlspecialchars($form_data['name']);
			$device_template_model->enum_type_id = intval($form_data['enum_types']);
			$device_template_model->values = json_encode($vals);
			$device_template_model->default = $default;
			$device_template_model->save();
			
			// remove old defauts
			if ($default)
			{
				$tdefaults = $device_template_model->where(array
				(
					'id <>'			=> $device_template_model->id,
					'enum_type_id'	=> $device_template_model->enum_type_id,
					'default'		=> 1
				))->find_all();
				
				foreach ($tdefaults as $tdefault)
				{
					$tdefault->default = 0;
					$tdefault->save();
				}
			}
			
			// map to device active links
			$device_active_links_model->map_device_to_active_links(
					$device_template_model,
					$form_data['active_links_select'],
					Device_active_link_Model::TYPE_TEMPLATE
			);
			
			// clean
			unset($vals);
			unset($form_data);
			
			// message
			status::success('Device template has been successfully added.');
			// redirection
			$this->redirect('device_templates/show/', $device_template_model->id);
		}
		else
		{
			$headline = __('Add new device template');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
					->link('device_templates/show_all', 'Device templates',
							$this->acl_check_view('Device_templates_Controller', 'device_template'))
					->disable_translation()
					->text($headline)
					->html();								

			// view
			$view = new View('main');
			$view->title = $headline;
			$view->content = new View('form');
			$view->breadcrumbs = $breadcrumbs;
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits device template
	 *
	 * @param integer $device_templates_id 
	 */
	public function edit($device_templates_id = NULL)
	{
		// check param
		if (!$device_templates_id || !is_numeric($device_templates_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_edit('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$device_template_model = new Device_template_Model($device_templates_id);
		
		// check exists
		if (!$device_template_model->id)
		{
			Controller::error(RECORD);
		}
		
		// enum types dropdown model
		$et_model = new Enum_type_Model();
		$enum_types = array
		(
			NULL => '---- ' . __('Select type') . ' ----'
		) + $et_model->get_values(Enum_type_Model::DEVICE_TYPE_ID);
		
		// values
		$ivals = $device_template_model->get_value();
		
		// Device active links
		$device_active_links_model = new Device_active_link_Model();
		
		$all_active_links = $device_active_links_model->get_all_active_links();
		$all_selected_active_link = $device_active_links_model->get_device_active_links(
						$device_templates_id,
						Device_active_link_Model::TYPE_TEMPLATE
		);
		
		$active_links = array();
		
		foreach($all_active_links AS $active_link)
		{
			if (!$active_link->name)
				$active_links[$active_link->id] = $active_link->title;
			else
				$active_links[$active_link->id] = $active_link->name.' ('.$active_link->title.')';
		}
		
		$selected_active_links = array();
		
		foreach ($all_selected_active_link AS $active_link)
		{
			$selected_active_links[] = $active_link->id;
		}
		
		// form
		$form = new Forge('device_templates/edit/' . $device_templates_id);

		$group_basic = $form->group('Basic information');

		$group_basic->input('name')
				->label('Trade name')
				->rules('required')
				->value($device_template_model->name)
				->autocomplete('json/device_trade_name');

		$group_basic->dropdown('enum_types')
				->label('Type')
				->options($enum_types)
				->rules('required')
				->selected($device_template_model->enum_type_id)
				->style('width: 200px');

		$group_basic->checkbox('default')
				->label('Default for this device type?')
				->checked($device_template_model->default);

		$group_basic->dropdown('active_links[]')
				->label('Device active links')
				->options($active_links)
				->selected($selected_active_links)
				->multiple('multiple')
				->size(10);
		
		
		// eth
		
		$eth_form = $form->group('Ethernet interfaces');
		
		$eth_form->input('values[' . Iface_Model::TYPE_ETHERNET . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->value($ivals[Iface_Model::TYPE_ETHERNET]['count'])
				->rebuild_on_change();

		// wlan
		
		$wlan_form = $form->group('Wireless interfaces');
		
		$wlan_form->input('values[' . Iface_Model::TYPE_WIRELESS . '][min_count]')
				->label('Minimal count')
				->rules('valid_numeric|length[0,2]')
				->value($ivals[Iface_Model::TYPE_WIRELESS]['min_count'])
				->rebuild_on_change();
		
		$wlan_form->input('values[' . Iface_Model::TYPE_WIRELESS . '][max_count]')
				->label('Maximal count')
				->rules('valid_numeric|length[0,2]')
				->value($ivals[Iface_Model::TYPE_WIRELESS]['max_count'])
				->rebuild_on_change();

		// ports
		
		$port_form = $form->group('Ports');
		
		$port_form->input('values[' . Iface_Model::TYPE_PORT . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->value($ivals[Iface_Model::TYPE_PORT]['count'])
				->rebuild_on_change();

		// internal
		
		$internal_form = $form->group('Internal interfaces');
		
		if (!$ivals[Iface_Model::TYPE_INTERNAL]['count'])
		{
			$internal_form->visible(FALSE);
		}
		
		$internal_form->input('values[' . Iface_Model::TYPE_INTERNAL . '][count]')
				->label('Count')
				->rules('valid_numeric|length[0,2]')
				->value($ivals[Iface_Model::TYPE_INTERNAL]['count'])
				->rebuild_on_change();

		// One row per interface. On the way in they come from the record; on
		// a rebuild, from the counts that came back with the form (JS-06).
		$posted_values = $this->input->post('values');
		$is_rebuild = (bool) $this->input->post('rebuild_on_change');
		$counts = self::template_item_counts(
				is_array($posted_values) ? $posted_values : $ivals
		);
		$saved_items = array();

		foreach (array(Iface_Model::TYPE_ETHERNET, Iface_Model::TYPE_WIRELESS,
				Iface_Model::TYPE_PORT, Iface_Model::TYPE_INTERNAL) as $type)
		{
			$saved_items[$type] = isset($ivals[$type]['items'])
					? $ivals[$type]['items'] : array();
		}

		$candidates = $this->create_template_item_rows(array
		(
			Iface_Model::TYPE_ETHERNET	=> $eth_form,
			Iface_Model::TYPE_WIRELESS	=> $wlan_form,
			Iface_Model::TYPE_PORT		=> $port_form,
			Iface_Model::TYPE_INTERNAL	=> $internal_form
		), $counts, $saved_items);

		if ($this->builds_generated_rows())
		{
			$group_basic->dropdown('default_iface')
					->label(__('Default interface') . ' ' . html::image(array
					(
						'src'	=> 'media/images/icons/help.png',
						'title'	=> __('Default iface is used as filled iface in permitting of the connection request')
					)))
					->options($candidates)
					->selected($this->input->post('default_iface')
							? $this->input->post('default_iface')
							: @$ivals['default_iface']);
		}
		
		$form->submit('Edit');

		//validate form and save data
		if (!$is_rebuild && $form->validate())
		{
			// data
			$form_data = $form->as_array(FALSE);
			$vals = $_POST['values'];
			$vals['default_iface'] = @$_POST['default_iface'];
			
			// parse values
			$this->validate_form_value($vals);
			$default = isset($form_data['default']);
			
			// model
			$device_template_model->name = htmlspecialchars($form_data['name']);
			$device_template_model->enum_type_id = intval($form_data['enum_types']);
			$device_template_model->values = json_encode($vals);
			$device_template_model->default = $default;
			$device_template_model->save();
			
			// remove old defauts
			if ($default)
			{
				$tdefaults = $device_template_model->where(array
				(
					'id <>'			=> $device_template_model->id,
					'enum_type_id'	=> $device_template_model->enum_type_id,
					'default'		=> 1
				))->find_all();
				
				foreach ($tdefaults as $tdefault)
				{
					$tdefault->default = 0;
					$tdefault->save();
				}
			}
			
			$device_active_links_model->unmap_device_from_active_links(
					$device_templates_id,
					Device_active_link_Model::TYPE_TEMPLATE
			);
			
			$device_active_links_model->map_device_to_active_links(
					$device_templates_id,
					$form_data['active_links'],
					Device_active_link_Model::TYPE_TEMPLATE
			);

			// clean
			unset($vals);
			unset($form_data);
			
			// message
			status::success('Device template has been successfully updated.');
			// redirection
			$this->redirect_json_aware('device_templates/show/' . $device_template_model->id);
		}
		
		$headline = __('Edit device template');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('device_templates/show_all', 'Device templates',
						$this->acl_check_view('Device_templates_Controller', 'device_template'))
				->disable_translation()
				->link('device_templates/show/' . $device_templates_id,
						$device_template_model->name . ' (' . $device_templates_id . ')',
						$this->acl_check_view('Device_templates_Controller', 'device_template'))
				->text($headline)
				->html();

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Deletes device template and its records in pivot tables 
	 *
	 * @param integer $device_template_id 
	 */
	public function delete($device_template_id = NULL)
	{
		// check param
		if (!$device_template_id || !is_numeric($device_template_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_delete('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$device_template_model = new Device_template_Model($device_template_id);
		
		// check exists
		if (!$device_template_model->id)
		{
			Controller::error(RECORD);
		}
		
		// delete (pivot tables are deleted by forein keys)
		if ($device_template_model->delete())
		{
			status::success('Device template has been successfully deleted.');
		}
		else
		{
			status::error('Error - cant delete this template.');
		}

		// redirect to show all
		$this->redirect_plain_for_legacy('device_templates/show_all');
	}
	
	/**
	 * Function shows upload dialog
	 * 
	 * @author David Raška 
	 */
	public function import_from_file()
	{
		// check acess
		if (!$this->acl_check_new('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}
		
		$upload_form = new Forge();
		
		$upload_form->upload('file')
				->label('File')
				->new_name('device_templates.json');
		
		$upload_form->submit('Send');
		
		$headline = __('Upload device templates');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('device_templates/show_all', 'Device templates',
						$this->acl_check_view('Device_templates_Controller', 'device_template'))
				->disable_translation()
				->text($headline)
				->html();
		
		if ($upload_form->validate())
		{
			$form_data = $upload_form->as_array(FALSE);
			
			//load data from uploaded file
			$handle = @fopen($form_data['file'], 'r');
			
			$data = stream_get_contents($handle);
			
			@fclose($handle);
			
			//get array
			$data = json_decode($data);
			
			if ($data)
			{
				$imported = 0;
				$skipped = 0;
				$bad = 0;

				// model
				$device_templates = new Device_template_Model();
				
				foreach ($data AS $template)
				{
					if (
						!isset($template->name) ||
						!isset($template->enum_type_id) ||
						!isset($template->values) ||
						!isset($template->default)
						)
					{
						$bad++;
						continue;
					}
					
					if (ORM::factory('device_template')
							->where(array
								(
									'name' => $template->name,
									'enum_type_id' => $template->enum_type_id
								))
							->count_all())
					{
						//Device template already exist
						$skipped++;
					}
					else
					{
						$device_templates->transaction_start();
						
						try
						{
							//New device template
							$device_template_model = new Device_template_Model();
							
							$device_template_model->name = $template->name;
							$device_template_model->enum_type_id = $template->enum_type_id;
							$device_template_model->values = json_encode($template->values);
							$device_template_model->default = $template->default;
							
							$device_template_model->save_throwable();
							
							// remove old defauts
							if ($template->default)
							{
								$tdefaults = $device_template_model->where(array
								(
									'id <>'			=> $device_template_model->id,
									'enum_type_id'	=> $device_template_model->enum_type_id,
									'default'		=> 1
								))->find_all();

								foreach ($tdefaults as $tdefault)
								{
									$tdefault->default = 0;
									$tdefault->save_throwable();
								}
							}

							$device_templates->transaction_commit();
							$imported++;
						}
						catch (Exception $e)
						{
							$device_templates->transaction_rollback();
							Log::add_exception($e);
							$bad++;
						}
					}
				}
				
				$content = html::image(array
					(
						'src' => 'media/images/icons/status/success.png',
						'class' => 'status_icon'
					)
					).'<b>'.__('Imported').': '.$imported.'</b><br>';
				$content .= html::image(array
					(
						'src' => 'media/images/icons/status/warning.png',
						'class' => 'status_icon'
					)
					).'<b>'.__('Skipped').': '.$skipped.'</b><br>';
				$content .= html::image(array
					(
						'src' => 'media/images/icons/status/error.png',
						'class' => 'status_icon'
					)
					).'<b>'.__('Bad').': '.$bad.'</b><br>';
				
				
				$headline = __('Import results');
				// bread crumbs
				$breadcrumbs = breadcrumbs::add()
						->link('device_templates/show_all', 'Device templates',
								$this->acl_check_view('Device_templates_Controller', 'device_template'))
						->link('device_templates/import_from_file', 'Upload device templates',
								$this->acl_check_view('Device_templates_Controller', 'device_template'))
						->text('Import results')
						->html();
			}
			else
			{
				//Error
				$upload_form->file->add_error('requied', __('Error - can\'t read file'));
				$content = $upload_form->html();
			}
		}
		else
		{
			$content = $upload_form->html();
		}

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = $headline;
		$view->content->form = $content;
		$view->render(TRUE);

	}
	
	/**
	 * Function returns all device templates in JSON format
	 * 
	 * @author David Raška
	 */
	public function export_to_json()
	{
		// check acess
		if (!$this->acl_check_view('Device_templates_Controller', 'device_template'))
		{
			Controller::error(ACCESS);
		}
		
		// model
		$device_templates = new Device_template_Model();
		
		// gets data
		$result = $device_templates->find_all();
		
		$templates_array = array();
		
		foreach ($result AS $template)
		{
			$templates_array[] = array
			(
				'enum_type_id' => $template->enum_type_id,
				'name' => $template->name,
				'values' => json_decode($template->values),
				'default' => $template->default
			);
		}
		
		$data = json_encode($templates_array);
		
		//JSON headers
		Json_Controller::send_json_headers();
		
		@header('Content-Disposition: attachment; filename="device_templates.json"');
		@header('Content-Transfer-Encoding: binary');
		@header('Content-Length: '.  strlen($data));
		@header('Pragma: no-cache');

		echo $data;
	}
	
	/**
	 * Validate form value
	 *
	 * @param array $vals		Reference to value
	 */
	private function validate_form_value(&$vals)
	{
		$vals[Iface_Model::TYPE_WIRELESS]['type'] = Iface_Model::TYPE_WIRELESS;
		$vals[Iface_Model::TYPE_WIRELESS]['has_ip'] = Iface_Model::type_has_ip_address(Iface_Model::TYPE_WIRELESS);
		$vals[Iface_Model::TYPE_WIRELESS]['has_link'] = Iface_Model::type_has_link(Iface_Model::TYPE_WIRELESS);
		$vals[Iface_Model::TYPE_WIRELESS]['has_mac'] = Iface_Model::type_has_mac_address(Iface_Model::TYPE_WIRELESS);
		$vals[Iface_Model::TYPE_WIRELESS]['min_count'] = intval($vals[Iface_Model::TYPE_WIRELESS]['min_count']);
		$vals[Iface_Model::TYPE_WIRELESS]['max_count'] = intval($vals[Iface_Model::TYPE_WIRELESS]['max_count']);

		if (!isset($vals[Iface_Model::TYPE_WIRELESS]['items']))
		{
			$vals[Iface_Model::TYPE_WIRELESS]['items'] = array();
		}
		else
		{
			foreach ($vals[Iface_Model::TYPE_WIRELESS]['items'] as $k => $v)
			{
				$vals[Iface_Model::TYPE_WIRELESS]['items'][$k]['name'] = htmlspecialchars($v['name']);
			}
		}

		$vals[Iface_Model::TYPE_ETHERNET]['type'] = Iface_Model::TYPE_ETHERNET;
		$vals[Iface_Model::TYPE_ETHERNET]['has_ip'] = Iface_Model::type_has_ip_address(Iface_Model::TYPE_ETHERNET);
		$vals[Iface_Model::TYPE_ETHERNET]['has_link'] = Iface_Model::type_has_link(Iface_Model::TYPE_ETHERNET);
		$vals[Iface_Model::TYPE_ETHERNET]['has_mac'] = Iface_Model::type_has_mac_address(Iface_Model::TYPE_ETHERNET);
		$vals[Iface_Model::TYPE_ETHERNET]['count'] = intval($vals[Iface_Model::TYPE_ETHERNET]['count']);

		if (!isset($vals[Iface_Model::TYPE_ETHERNET]['items']))
		{
			$vals[Iface_Model::TYPE_ETHERNET]['items'] = array();
		}
		else
		{
			foreach ($vals[Iface_Model::TYPE_ETHERNET]['items'] as $k => $v)
			{
				$vals[Iface_Model::TYPE_ETHERNET]['items'][$k]['name'] = htmlspecialchars($v['name']);
			}
		}
		
		$vals[Iface_Model::TYPE_PORT]['type'] = Iface_Model::TYPE_PORT;
		$vals[Iface_Model::TYPE_PORT]['has_ip'] = Iface_Model::type_has_ip_address(Iface_Model::TYPE_PORT);
		$vals[Iface_Model::TYPE_PORT]['has_link'] = Iface_Model::type_has_link(Iface_Model::TYPE_PORT);
		$vals[Iface_Model::TYPE_PORT]['has_mac'] = Iface_Model::type_has_mac_address(Iface_Model::TYPE_PORT);
		$vals[Iface_Model::TYPE_PORT]['count'] = intval($vals[Iface_Model::TYPE_PORT]['count']);

		if (!isset($vals[Iface_Model::TYPE_PORT]['items']))
		{
			$vals[Iface_Model::TYPE_PORT]['items'] = array();
		}
		else
		{
			foreach ($vals[Iface_Model::TYPE_PORT]['items'] as $k => $v)
			{
				$vals[Iface_Model::TYPE_PORT]['items'][$k]['number'] = intval($v['number']);
				$vals[Iface_Model::TYPE_PORT]['items'][$k]['name'] = htmlspecialchars($v['name']);
			}
		}
		
		$vals[Iface_Model::TYPE_INTERNAL]['type'] = Iface_Model::TYPE_INTERNAL;
		$vals[Iface_Model::TYPE_INTERNAL]['has_ip'] = Iface_Model::type_has_ip_address(Iface_Model::TYPE_INTERNAL);
		$vals[Iface_Model::TYPE_INTERNAL]['has_link'] = Iface_Model::type_has_link(Iface_Model::TYPE_INTERNAL);
		$vals[Iface_Model::TYPE_INTERNAL]['has_mac'] = Iface_Model::type_has_mac_address(Iface_Model::TYPE_INTERNAL);
		$vals[Iface_Model::TYPE_INTERNAL]['count'] = intval(@$vals[Iface_Model::TYPE_INTERNAL]['count']);

		if (!isset($vals[Iface_Model::TYPE_INTERNAL]['items']))
		{
			$vals[Iface_Model::TYPE_INTERNAL]['items'] = array();
		}
		else
		{
			foreach ($vals[Iface_Model::TYPE_INTERNAL]['items'] as $k => $v)
			{
				$vals[Iface_Model::TYPE_INTERNAL]['items'][$k]['name'] = htmlspecialchars($v['name']);
			}
		}

		// check min and max
		if ($vals[Iface_Model::TYPE_WIRELESS]['min_count'] > $vals[Iface_Model::TYPE_WIRELESS]['max_count'])
		{
			$vals[Iface_Model::TYPE_WIRELESS]['max_count'] = $vals[Iface_Model::TYPE_WIRELESS]['min_count'];
		}
	}

}
