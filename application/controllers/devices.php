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
 */

/**
 * Controller performs devices actions.
 * Device is located at specified address point and owned by user.
 * 
 * PHP8.1-tested
 *  
 * @package Controller
 */
class Devices_Controller extends Controller
{
	/** @var Selector */
	public $selector;
	/** @var Pagination */
	public $pagination;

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
		url::redirect('devices/show_all');
	}
		
	/**
	 * Function shows all devices.
	 * 
	 * @param integer $limit_results devices per page
	 * @param string $order_by sorting column
	 * @param string $order_by_direction sorting direction
	 */
	public function show_all($limit_results = 50, $order_by = 'device_id',
			$order_by_direction = 'ASC', $page_word = null, $page = 1)
	{	
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
			Controller::error(ACCESS);

		$device_model = new Device_Model();

		$autobackup_types = array_map("__", $device_model->get_autobackup_states());
		
		$filter_form = new Filter_form('d');
		
		$filter_form->add('name')
			->callback('json/device_name');
		
		$filter_form->add('type')
			->type('select')
			->values(ORM::factory('Enum_type')
			->get_values(Enum_type_model::DEVICE_TYPE_ID));
		
		$filter_form->add('trade_name')
			->callback('json/device_trade_name');
		
		$filter_form->add('autobackup_state')
			->label('Autobackup')
			->type('select')
			->values($autobackup_types);
		
		$filter_form->add('user_name')
			->type('combo')
			->label('Firstname of user')
			->callback('json/user_name');
		
		$filter_form->add('user_surname')
			->type('combo')
			->label('Surname of user')
			->callback('json/user_surname');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('login')
			->label('Username')
			->callback('json/device_login');
		
		$filter_form->add('password')
			->callback('json/device_password');
		
		$filter_form->add('price')
			->type('number');
		
		$filter_form->add('payment_rate')
			->label('Monthly payment rate')
			->type('number');
		
		$filter_form->add('buy_date')
			->type('date');
		
		$filter_form->add('town')
			->type('combo')
			->callback('json/town_name');
		
		$filter_form->add('quarter')
			->callback('json/quarter_name');
		
		$filter_form->add('street')
			->type('combo')
			->callback('json/street_name');
		
		$filter_form->add('street_number')
			->type('number');
		
		$filter_form->add('mac')
				->label('MAC address')
				->class('mac')
				->callback('json/iface_mac');
		
		$filter_form->add('comment');
		
		$filter_form->add('cloud')
			->type('select')
			->values(ORM::factory('cloud')->select_list());
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		$total_devices = $device_model->count_all_devices($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_devices)
			$sql_offset = 0;	
		
		// query
		$devices = $device_model->get_all_devices(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'filter_sql'				=> $filter_form->as_sql()
		));
		
		// headline
		$headline = __('Devices list');
		
		// grid of devices
		$grid = new Grid('devices', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/devices/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_devices,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_new('Devices_Controller', 'devices'))
		{
			$grid->add_new_button('devices/add', __('Add new device'));
		}
		
		if (Settings::get('syslog_ng_mysql_api_enabled'))
		{
			$grid->add_new_button('device_logs/show_all', 'Show logs');
		}
		
		$grid->add_new_button('devices/map', __('Show device map'));
		
		if (Settings::get('monitoring_enabled') &&
			count(explode('&', server::query_string())) > 1)
		{
			$grid->add_new_button('monitoring/action'.server::query_string(), 'Monitoring', array
			(
				'title' => __('Monitoring'),
				'class' => 'popup_link'
			));
		}
		
		if (module::e('notification') &&
			$this->acl_check_new('Notifications_Controller', 'devices'))
		{
			$grid->add_new_button('notifications/devices'.server::query_string(), 'Notifications', array
			(
				'title' => __('Set notification to devices admins'),
			));
		}

		$grid->order_field('device_id')
				->label('ID')
				->class('center');
		
		if (Request::$accept_type == 'application/json')
		{
			$grid->order_callback_field('device_name')
					->label('Device name')
					->callback('callback::device_field');
		}
		else
		{
			$grid->order_field('device_name')
					->link('devices/show', 'device_name');
		}
		
		$grid->order_field('type_name')
				->label('Type');

		$grid->order_link_field('member_id')
				->link('members/show', 'member_name');

		$grid->order_field('service_ip_address')
				->label('Service IP address')
				->help(help::hint('service_ip_address'));

		if(Settings::get('device_autobackup_enabled'))
		{
			$grid->order_callback_field('autobackup_type')
				->label('Autobackup')
				->callback('callback::autobackup_type_state');
		}
		
		// The new frontend shows active links in the device quick-preview
		// drawer, so the column is kept for the legacy views only.
		if (Request::$accept_type != 'application/json' &&
			$this->acl_check_view('Device_active_links_Controller', 'display_device_active_links'))
		{
			$grid->callback_field('device_grid')
				->label('Device active links')
				->callback('callback::device_active_links');
		}

		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_view('Devices_Controller', 'devices'))
		{
			$actions->add_action('device_id')
					->icon_action('show')
					->url('devices/show');
		}
		
		if ($this->acl_check_edit('Devices_Controller', 'devices'))
		{
			$actions->add_action('device_id')
					->icon_action('edit')
					->url('devices/edit');
		}
			
		if ($this->acl_check_delete('Devices_Controller', 'devices'))
		{	
			$actions->add_action('device_id')
					->icon_action('delete')
					->url('devices/delete')
					->class('delete_link');
		}
			
		$grid->datasource($devices);
		
		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = breadcrumbs::add()->text( __('Devices'));
		$view->content = new View('show_all');
		$view->content->headline = $headline;
		$view->content->table = $grid;
		$view->render(TRUE);
	} // end of show_all function
	
	/**
	 * Shows all DHCP servers with their access times
	 * 
	 * @param int $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param int $page
	 */
	public function show_all_dhcp_servers($limit_results = 50,
			$order_by = 'access_time', $order_by_direction = 'ASC',
			$page_word = null, $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
			Controller::error(ACCESS);
		
		// check if subnets with DHCP server has set uped gateway
		$subnets = ORM::factory('subnet')->get_all_dhcp_subnets_without_gateway();
		
		if (count($subnets))
		{
			$subnet_links = array();
			foreach ($subnets as $s)
			{
				$subnet_links[] = html::anchor_html('subnets/show/' . $s->id, $s->name);
			}
			
			$m = 'These subnets have not configured gateway (%s), set them please.';
			status::mwarning($m, TRUE, implode(', ', $subnet_links));
		}
		
		$filter_form = new Filter_form('d');
		
		$filter_form->add('access_time')
			->type('date')
			->label('Last access time');
		
		$filter_form->add('name')
			->callback('json/device_name');
		
		$filter_form->add('type')
			->type('select')
			->values(ORM::factory('Enum_type')->get_values(Enum_type_model::DEVICE_TYPE_ID));
		
		$filter_form->add('trade_name')
			->callback('json/device_trade_name');
		
		$filter_form->add('subnet_id')
			->type('select')
			->values(ORM::factory('subnet')->select_list())
			->label('Subnet');
		
		$filter_form->add('ip_address')
			->callback('json/ip_address');
		
		$filter_form->add('town')
			->type('combo')
			->callback('json/town_name');
		
		$filter_form->add('street')
			->type('combo')
			->callback('json/street_name');
		
		$filter_form->add('street_number')
			->type('number');
		
		$filter_form->add('comment');
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		$device_model = new Device_Model();		
		$total_devices = $device_model->count_all_dhcp_servers($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_devices)
			$sql_offset = 0;	
		
		// query
		$devices = $device_model->get_all_dhcp_servers(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'filter_sql'				=> $filter_form->as_sql()
		));
		
		// headline
		$headline = __('DHCP servers');
		
		// grid of devices
		$grid = new Grid('ddhcp_servers', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/devices/show_all_dhcp_servers/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_devices,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

		$grid->order_field('device_id')
				->label('ID')
				->class('center');
		
		if (Request::$accept_type == 'application/json')
		{
			$grid->order_callback_field('device_name')
					->label('Device name')
					->callback('callback::device_field');
		}
		else
		{
			$grid->order_field('device_name')
					->link('devices/show', 'device_name');
		}
		
		$grid->order_field('type_name')
				->label('Type');
		
		$grid->order_callback_field('access_time')
				->callback('callback::dhcp_servers_last_access_diff_field')
				->label('Last access time');
		
		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_view('Devices_Controller', 'devices'))
		{
			$actions->add_action('device_id')
					->icon_action('show')
					->url('devices/show');
		}
			
		$grid->datasource($devices);
		
		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = breadcrumbs::add()->text($headline);
		$view->content = new View('show_all');
		$view->content->headline = $headline;
		$view->content->table = $grid;
		$view->render(TRUE);
	} // end of show_all_dhcp_servers


	/**
	 * Returns the device basic info that the given device is connected to.
	 * - Work only for frontend requests!
	 *
	 * @param integer $device_id ID of the device to check
	 * @return string JSON encoded string containing the connected device ID, or null if not connected
	 */
	public function get_connected_to_device($device_id = NULL)
	{
		$device = new Device_Model($device_id);

		// Only for frontend access
		if(!$device->id || Request::$accept_type !== 'application/json')
		{
			$this->error(RECORD);
		}

		$record = $device->get_all_connected_to_device($device->id);

		if(!$record)
		{
			echo json_encode(['connected_to_device_id' => null]);
		}
		else
			echo json_encode(array
			(
				'acl' => array
				(
					'can_view_devices' => Controller::instance()->acl_check_view('Devices_Controller', 'devices'),
					'can_view_ifaces' => Controller::instance()->acl_check_view('Ifaces_Controller', 'iface')
				),
				'data' => $record
			));
		die;
	}

	/**
	 * Returns the devices connected to the device, for the list behind
	 * "More devices".
	 * - Work only for frontend requests!
	 *
	 * @param integer $device_id ID of the device
	 * @return string JSON encoded devices and what the reader may open
	 */
	public function get_connected_devices($device_id = NULL)
	{
		$this->answer_connected_devices(new Device_Model($device_id));
	}

	/**
	 * Returns the devices connected to one interface of a device, for the
	 * list behind "More devices" in its interfaces.
	 * - Work only for frontend requests!
	 *
	 * @param integer $iface_id ID of the interface
	 * @return string JSON encoded devices and what the reader may open
	 */
	public function get_iface_connected_devices($iface_id = NULL)
	{
		$iface = new Iface_Model($iface_id);

		if (!$iface->id)
		{
			Controller::error(RECORD);
		}

		$this->answer_connected_devices($iface->device, $iface->id);
	}

	/**
	 * Answers with the devices connected to the device, or to one of its
	 * interfaces, if the reader may see the device.
	 *
	 * @param Device_Model $device
	 * @param integer $iface_id
	 */
	private function answer_connected_devices($device, $iface_id = NULL)
	{
		if (!$device->id || Request::$accept_type !== 'application/json')
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
		{
			Controller::error(ACCESS);
		}

		$devices = array();

		foreach ($device->get_devices_connected_through($device->id, $iface_id) as $row)
		{
			$devices[] = array
			(
				'id'			=> (int) $row->id,
				'name'			=> $row->name,
				'iface_id'		=> (int) $row->iface_id,
				'iface_name'	=> $row->iface_name
			);
		}

		echo json_encode(array
		(
			'acl' => array
			(
				'can_view_devices' => $this->acl_check_view('Devices_Controller', 'devices'),
				'can_view_ifaces' => $this->acl_check_view('Ifaces_Controller', 'iface')
			),
			'devices' => $devices
		));
		die;
	}

	/**
	 * Returns what is needed to reach the device without opening its detail:
	 * its service IP address and its active links with the URL filled in.
	 * - Work only for frontend requests!
	 *
	 * @param integer $device_id ID of the device
	 * @return string JSON encoded device ID, name, service IP address and active links
	 */
	public function get_quick_actions($device_id = NULL)
	{
		$device = new Device_Model($device_id);

		if (!$device->id || Request::$accept_type !== 'application/json')
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
		{
			Controller::error(ACCESS);
		}

		$active_links = array();

		if ($this->acl_check_view('Device_active_links_Controller', 'display_device_active_links'))
		{
			$active_links_model = new Device_active_link_Model();

			foreach ($active_links_model->get_device_active_links($device->id) as $a_link)
			{
				$active_links[] = array
				(
					'title' => $a_link->title,
					'name' => $a_link->name,
					'url' => callback::device_active_link_url_prepare(htmlspecialchars_decode($a_link->url_pattern), $device->id),
					'as_form' => (bool) $a_link->as_form
				);
			}
		}

		echo json_encode(array
		(
			'id' => (int) $device->id,
			'name' => $device->name,
			'service_ip_address' => $device->get_service_ip_address() ?: NULL,
			'active_links' => $active_links
		));
		die;
	}


	/**
	 * Function shows all devices of user.
	 */
	public function show_by_user($user_id = null, $limit_results = 10,
			$order_by = 'ip_address', $order_by_direction = 'asc', $page_word = 'page',
			$page = 1)
	{
		// bad parameter
		if (!$user_id || !is_numeric ($user_id))
			Controller::warning(PARAMETER);

		$user = new User_Model($user_id);

		// user doesn't exist
		if (!$user->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $user->member_id))
			Controller::error(ACCESS);

		$device_model = new Device_Model();

		$total_devices = $device_model->count_devices_of_user($user->id);

		$allowed_order_by = array
		(
			'id'			=> __('Device ID'),
			'name'			=> __('Device name') ,
			'type'			=> __('Device type'),
			'mac'			=> __('MAC address'),
			'ip_address'	=> __('IP address')
		);

		$allowed_order_by_direction = array
		(
			'asc'	=> __('Ascending'),
			'desc'	=> __('Descending'),
		);

		if (!in_array($order_by, array_keys($allowed_order_by)))
			$order_by = 'id';

		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		if (($sql_offset = ($page - 1) * $limit_results) > $total_devices)
			$sql_offset = 0;

		$order_form = new Forge(
				url::base(TRUE) . url::current(TRUE) . '#user-devices-advanced-grid'
		);
		
		$order_form->dropdown('order_by')
				->options($allowed_order_by)
				->rules('required')
				->selected($order_by);
		
		$order_form->dropdown('order_by_direction')
				->label('Direction')
				->options($allowed_order_by_direction)
				->rules('required')
				->selected($order_by_direction);
		
		$order_form->submit('Send');
		
		$devices = $device_model->get_devices_of_user(
				$user_id, FALSE, 0, NULL, $order_by, $order_by_direction
		);
		
		$base_grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> $total_devices
		));
		
		$base_grid->field('id');
		
		if ($this->builds_generated_rows())
		{
			$base_grid->callback_field('name')
					->label('Name')
					->callback('callback::device_field');
		}
		else
		{
			$base_grid->field('name');
		}
		
		$base_grid->field('type');
	
		$base_grid->link_field('iface_id')
				->link('ifaces/show', 'mac');
		
		$base_grid->callback_field('connected_to_device')
				->callback('callback::device_connected_to_device')
				->class('center');
		
		$base_grid->callback_field('ip_address')
			->callback('callback::ip_address_field');
		
		if ($this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			$base_grid->link_field('subnet_id')
					->link('subnets/show', 'subnet_name')
					->label('Subnet');
		}
		else
		{
			$base_grid->field('subnet_name')
					->label('Subnet');
		}

		$base_grid->link_field('speed_class_id')
			->link('speed_classes/show', 'speed_class_name')
			->label('Speed class');
		
		// The new frontend shows active links in the quick actions beside
		// the device's name, which every reader of this page may open, so
		// the column is kept for the legacy views only.
		if (Request::$accept_type != 'application/json' &&
			$this->acl_check_view('Device_active_links_Controller', 'display_device_active_links'))
		{
			$base_grid->callback_field('show_by_user')
				->label('Device active links')
				->callback('callback::device_active_links');
		}

		$actions = $base_grid->grouped_action_field()->inline_actions();
		
		if ($this->acl_check_view('Devices_Controller', 'devices', $user->member_id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('devices/show');
		}
		
		if ($this->acl_check_edit('Devices_Controller', 'devices', $user->member_id))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('devices/edit');
		}

		if ($this->acl_check_delete('Devices_Controller', 'devices', $user->member_id))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('devices/delete')
					->class('delete_link');
		}
		
		if ($this->builds_generated_rows())
		{
			$rows = array();
			
			foreach ($devices as $device)
			{
				$device->device_id = $device->id;
				$device->device_name = $device->name;
				$device->device_quick_actions = TRUE;
				$rows[] = $device;
			}
			
			$base_grid->datasource($rows);
		}
		else
		{
			$base_grid->datasource($devices);
		}
		
		$devices = $device_model->get_devices_of_user(
				$user_id, TRUE, $sql_offset, $limit_results, 
				$order_by, $order_by_direction
		);

		$this->selector = new Selector(array
		(
			'selector_max_multiplier' => 20,
			'current'			=> $limit_results,
			'base_url'			=> Config::get('lang').'/devices/show_by_user/'
								. $user->id.'/'.$limit_results.'/'.$order_by.'/'
								. $order_by_direction.'/'.$page_word.'/'.$page
								. '#user-devices-advanced-grid'
		));

		$this->pagination = new Pagination (array
		(
			'base_url'			=> Config::get('lang').'/devices/show_by_user/'
								. $user->id.'/'.$limit_results.'/'.$order_by.'/'
								. $order_by_direction.'/'.$page_word.'/'.$page
								. '#user-devices-advanced-grid',
			'total_items'		=> $total_devices,
			'items_per_page'	=> $limit_results,
			'uri_segment'		=> 'page'
		));

		$arr_devices = array();
		
		foreach ($devices as $device)
		{
			$arr_devices[$device->id] = array
			(
				'type'			=> $device->type,
				'name'			=> $device->name,
				'buy_date'		=> $device->buy_date,
				'grids'			=> array()
			);

			$grids = $this->create_device_grids(new Device_Model($device->id));
			$arr_devices[$device->id]['grids']['vlan interfaces'] = $grids;
		}

		$links = [];

		if ($this->acl_check_new('Devices_Controller', 'devices', $user->member_id))
			$links[] = html::anchor('devices/add/' . $user_id, __('Add new device'));

		$headline =  __('Device list of user');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->disable_translation()
				->link('members/show/' . $user->member->id,
						$user->member,
						$this->acl_check_view('Members_Controller','members', $user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $user->member_id))
				->disable_translation()
				->link('users/show/' . $user->id, 
						$user->name . ' ' . $user->surname . ' (' . $user->login . ')',
						$this->acl_check_view('Users_Controller', 'users',$user->member_id))
				->enable_translation()
				->text('Devices');

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('devices/show_by_user');
		$view->content->acl = array
		(
			'can_edit_devices' => $this->acl_check_edit('Devices_Controller', 'devices', $user->member_id),
			'can_delete_devices' => $this->acl_check_delete('Devices_Controller', 'devices', $user->member_id),
			'can_view_ip_addresses' => $this->acl_check_view('Ip_addresses_Controller', 'ip_address', $user->member_id),
			'can_view_ifaces' => $this->acl_check_view('Ifaces_Controller', 'iface', $user->member_id)
		);
		$view->content->links = $links;
		$view->content->table = $base_grid;
		$view->content->user = $user;
		$view->content->user_id = $user->id;
		$view->content->member_id = $user->member_id;
		$view->content->total_devices = $total_devices;
		$view->content->order_form = $order_form;
		$view->content->headline = $headline;
		$view->content->devices = $arr_devices;
		$view->render(TRUE);
	}

	/**
	 * Function shows device.
	 * 
	 * @param integer $device_id
	 */
	public function show($device_id = null)
	{	
		if (!isset($device_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$device = new Device_Model($device_id);
		
		if ($device->id == 0)
		{
			Controller::error(RECORD);
		}
		
		$member_id = $device->user->member_id;
		
		if (!$this->acl_check_view('Devices_Controller', 'devices', $member_id))
		{
			Controller::error(ACCESS);
		}

		// Check if autobackup is enabled
		$enabled_autobackup = $device->autobackup_type ? True : False;
		
		$device_type = ORM::factory('enum_type')->get_value($device->type);

		// device engineers
		$de = ORM::factory('device_engineer')->get_device_engineers($device_id);
		
		$grid_device_engineers = new Grid('devices', null, array
		(
			'use_paginator'				=> false,
			'use_selector'				=> false,
			'total_items'				=> count($de)
		));
		
		if ($this->acl_check_new('Devices_Controller', 'engineer', $member_id))
		{
			$grid_device_engineers->add_new_button(
					'device_engineers/add/' . $device_id,
					'Add new device engineer',
					array
					(
						'class' => 'popup_link'
					)
			);
		}
		
		$grid_device_engineers->field('name');
		
		$grid_device_engineers->field('surname');
		
		$grid_device_engineers->field('login')
				->label('Login name');
		
		if ($this->acl_check_delete('Devices_Controller', 'engineer', $member_id))
		{
			
			$grid_device_engineers->grouped_action_field()
					->add_action('id')
					->icon_action('delete')
					->url('device_engineers/delete')
					->class('delete_link');
		}
			
		$grid_device_engineers->datasource($de);
		
		$active_links_model = new Device_active_link_Model();
		
		$active_links = $active_links_model->get_device_active_links($device_id);

		// Tickets
		$show_tickets_grid = $this->acl_check_view('Ticket_system_Controller', 'ticket')
				&& Settings::get('ticket_system_enabled');

		if($show_tickets_grid)
		{
			$ticket_model = new Ticket_Model();
			
			//Get all member's tickets
			$tickets = $ticket_model->get_tickets_by_address_point($device->address_point_id, 10);
			
			$tickets_total = $ticket_model->count_tickets_by_address_point($device->address_point_id);
			
			$tickets_grid = new Grid('members', NULL, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false,
				'total_items'			=> $tickets_total	
			));
			
			$tickets_grid->add_new_button(
						'ticket_system/show_by_address_point/'. $device->address_point_id,
						__('Show all tickets'),
						array
						(
							'title' => __('Show all tickets'),
							'class' => 'popup_link'
						)
				);

			if ($this->acl_check_new('Ticket_system_Controller', 'ticket'))
			{
				$tickets_grid->add_new_button(
						'ticket_system/add/'. $device->id . '/' . Ticket_system_Controller::T_DEVICE,
						__('Add new ticket'),
						array
						(
							'title' => __('Add new ticket'),
							'class' => 'popup_link'
						)
				);
			}

			$tickets_grid->order_field('id')
					->label('ID');
			
			$tickets_grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field')
				->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));
				
			$tickets_grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');

			$tickets_grid->order_callback_field('comment')
				->label('Subject/comment')
				->callback('callback::ticket_comment_title');

			$tickets_grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime', 'user_friendly');
			
			$tickets_grid->order_callback_field('priority')
				->label('Priority')
				->callback('callback::ticket_priority_field');
				
			$tickets_grid->order_callback_field('member_id')
				->label('Member')
				->callback('callback::member_field');

			$tickets_grid->order_callback_field('user_id')
				->label('Added by')
				->callback('callback::user_field');
			
			// action fields
			$actions = $tickets_grid->grouped_action_field();
			
			$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'))
				->class("popup_link");
			
			if($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
			{
				$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket');

				$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
			}
			
			$tickets_grid->datasource($tickets);
		}
		
		// device admins
		$device_admin_model = new Device_admin_Model();
		$da = $device_admin_model->get_device_admins($device_id);
		
		$grid_device_admins = new Grid('devices', null, array
		(
			'use_paginator'				=> false,
			'use_selector'				=> false,
			'total_items'				=> count($da)
		));
		
		if (!Request::accepts_json())
		{
			if ($this->acl_check_edit('Devices_Controller', 'admin', $member_id))
			{
				$grid_device_admins->add_new_button(
						'device_admins/edit/' . $device_id, 'Edit device admins'
				);
			}
		}
		else if ($this->acl_check_new('Devices_Controller', 'admin', $member_id))
		{
			$grid_device_admins->add_new_button(
					'device_admins/add/' . $device_id,
					'Add new device admin',
					array(
						'class' => 'popup_link'
					)
			);
		}

		$grid_device_admins->field('name');

		$grid_device_admins->field('surname');

		$grid_device_admins->field('login')
				->label('Login name');

		if ($this->acl_check_delete('Devices_Controller', 'admin', $member_id))
		{
			$grid_device_admins->grouped_action_field()
					->add_action('id')
					->icon_action('delete')
					->url('device_admins/delete')
					->class('delete_link');
		}
		
		$grid_device_admins->datasource($da);
		
		// iface grids
		$grids = $this->create_device_grids($device);

		$address_point_data = Address_points_Controller::get_address_point_data(
			$device->address_point
		);

		$monitor_host_model = new Monitor_host_Model();
		$monitor_host = $monitor_host_model->get_host($device_id);
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller','members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view(
								get_class($this), 'devices',
								$device->user->member_id
						)
				)->disable_translation()
				->text(($device->name != '') ? $device->name : $device_type);

		// Prepare active links for frontend
		$als = [];
		foreach($active_links as $a_link)
		{
			$als[] = array
			(
				'title' => $a_link->title,
				'name' => $a_link->name,
				'url' => callback::device_active_link_url_prepare(htmlspecialchars_decode($a_link->url_pattern), $device->id),
				'as_form' => (bool) $a_link->as_form
			);
		}

		$links = array();

		if ($this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
			$links[] = html::anchor('devices/edit/'.$device->id, __('Edit'), array('class' => 'popup_link'));

		if ($this->acl_check_delete('Devices_Controller', 'devices', $device->user->member_id))
			$links[] = html::anchor('devices/delete/'.$device->id, __('Delete'), array('class' => 'delete_link'));

		if (Settings::get('syslog_ng_mysql_api_enabled') &&
			$this->acl_check_view('Device_logs_Controller', 'device_log', $device->user->member_id))
		{
			$links[] = html::anchor('device_logs/show_by_device/'.$device->id, __('Show logs'), array('class' => 'popup_link'));
		}

		if (module::e('notification') &&
			$this->acl_check_new('Notifications_Controller', 'device'))
		{
			$links[] = html::anchor(
					'notifications/device/'.$device->id, __('Notifications'),
					array(
						'title' => __('Set notification to device admins'),
						'class' => 'popup_link'
					)
			);
		}

		if ($this->acl_check_view('Devices_Controller', 'export', $device->user->member_id))
			$links[] = html::anchor('devices/export/'.$device->id, __('Export'));

		if ($this->acl_check_view('Devices_Controller', 'map', $device->user->member_id))
			$links[] = html::anchor('devices/map/'.$device->id, __('Show subdevices tree'));

		$links[] = html::anchor('devices/topology/'.$device->id, __('Show topology'));

		if (Settings::get('monitoring_enabled'))
		{
			if ($monitor_host == NULL)
			{
				$links[] = html::anchor(
						'monitoring/enable_monitoring/' . $device->id,
						__('Enable monitoring'),
						array('class' => 'async_link')
				);
			}
			else
			{
				$links[] = html::anchor(
						'monitoring/disable_monitoring/' . $device->id,
						__('Disable monitoring'),
						array('class' => 'async_link')
				);
			}
		}

		// view
		$view = new View('main');
		$view->title = __('Device').' '.$device->name;
		$view->breadcrumbs = $breadcrumbs;
		$view->action_logs = action_logs::object_last_modif($device, $device_id);
		$view->mapycz_enabled = TRUE;
		$view->content = new View('devices/show');
		$view->content->finance_enabled = (bool) Settings::get('finance_enabled');
		$view->content->autobackup_enabled = (bool) Settings::get('device_autobackup_enabled');
		$view->content->acl = array
		(
			'can_view_active_links' => $this->acl_check_view('Device_active_links_Controller', 'display_device_active_links'),
			'can_view_device_admin' => $this->acl_check_view('Devices_Controller', 'admin',$device->user->member_id),
			'can_view_device_engineer' => $this->acl_check_view('Devices_Controller', 'engineer',$device->user->member_id),
			'can_view_ifaces' => $this->acl_check_view('Ifaces_Controller', 'iface', $device->user->member_id),
			'can_view_ip_addresses' => $this->acl_check_view('Ip_addresses_Controller', 'ip_address', $device->user->member_id),
			'can_view_login' => $this->acl_check_view('Devices_Controller', 'login'),
			'can_view_password' => $this->acl_check_view('Devices_Controller', 'password'),
			'can_view_other_devices' => $this->acl_check_view('Devices_Controller', 'devices'),
			'can_view_other_ifaces' => $this->acl_check_view('Ifaces_Controller', 'iface'),
			'can_view_vlans' => $this->acl_check_view('Vlans_Controller', 'vlan'),
			'can_view_speed_classes' => $this->acl_check_view('Speed_classes_Controller', 'speed_classes'),
		);
		// The legacy page shows the bare service IP address to anyone who
		// may see the device, and what is beside it here only with the
		// rights to its interfaces and addresses - the new frontend gets no
		// more. The legacy page does not read this.
		$service_ip = NULL;

		if (Request::accepts_json())
		{
			$service_ip = $this->service_ip_summary($device);

			if ($service_ip && !$view->content->acl['can_view_ifaces'])
			{
				$service_ip['iface'] = NULL;
				$service_ip['mac'] = NULL;
				$service_ip['vlan'] = NULL;
				$service_ip['connected_to'] = NULL;
			}

			if ($service_ip && !$view->content->acl['can_view_ip_addresses'])
			{
				$service_ip['speed_class'] = NULL;
			}
		}

		$view->content->service_ip = $service_ip;
		$view->connection_request = $device->connection_requests->count() ? $device->connection_requests->current() : null;
		$view->content->links = $links;
		$view->content->device = $device;
		$view->content->device_type = $device_type;
		$view->content->ticket_grid = $show_tickets_grid ? $tickets_grid : '';
		$view->content->show_ticket_grid = $show_tickets_grid;
		$view->content->count_engineers = count($de);
		$view->content->count_admins = count($da);
		$view->content->ifaces = $device->ifaces;
		$view->content->table_device_engineers = $grid_device_engineers;
		$view->content->table_device_admins	= $grid_device_admins;
		$view->content->grids = $grids;
		$view->content->enabled_autobackup = $enabled_autobackup;
		$view->content->table_ip_addresses = isset($grids['ip_addresses']) ? $grids['ip_addresses'] : '';
		$view->content->ifaces = $grids['ifaces'];
		$view->content->vlan_ifaces = $grids['vlan_ifaces'];
		$view->content->port_ifaces = $grids['ports'];
		$view->content->ethernet_ifaces = $grids['ethernet_ifaces'];
		$view->content->internal_ifaces = $grids['internal_ifaces'];
		$view->content->wireless_ifaces = $grids['wireless_ifaces'];
		$view->content->bridge_ifaces = $grids['bridge_ifaces'];
		$view->content->special_ifaces = $grids['special_ifaces'];
		$view->content->address_point_data = $address_point_data;
        $view->content->lang = Config::get('lang');
		$view->content->active_links = $als;
		$view->content->monitor_host = $monitor_host;
		$view->render(TRUE);
	} // end of show

	/**
	 * The service IP address of the device with what the new frontend shows
	 * beside it: the MAC address it is reached by (the parent's for a VLAN),
	 * its VLAN, its speed class and what it is connected to.
	 *
	 * @param Device_Model $device
	 * @return array|null NULL when the device has no IP address
	 */
	private function service_ip_summary(Device_Model $device)
	{
		$ip = $device->get_service_ip_address($device->id, FALSE);

		if (!$ip)
		{
			return NULL;
		}

		$ifaces = array();

		foreach (ORM::factory('iface')->get_all_ifaces_of_device($device->id) as $row)
		{
			$ifaces[$row->id] = $row;
		}

		$iface = isset($ifaces[$ip->iface_id]) ? $ifaces[$ip->iface_id] : NULL;
		$carrier = $iface;
		$vlan = NULL;

		if ($iface && $iface->type == Iface_Model::TYPE_VLAN)
		{
			$iface_vlan = ORM::factory('ifaces_vlan')
					->where('iface_id', $iface->id)
					->find();

			if ($iface_vlan->id && $iface_vlan->vlan->id)
			{
				$vlan = array
				(
					'id' => (int) $iface_vlan->vlan->id,
					'name' => $iface_vlan->vlan->name,
					'tag_802_1q' => (int) $iface_vlan->vlan->tag_802_1q,
				);
			}

			$carrier = NULL;
			$relationships = ORM::factory('ifaces_relationship')
					->where('iface_id', $iface->id)
					->find_all();

			foreach ($relationships as $relationship)
			{
				$parent_id = $relationship->parent_iface_id;

				if (!isset($ifaces[$parent_id]))
				{
					continue;
				}

				if (!$carrier || $carrier->type == Iface_Model::TYPE_BRIDGE)
				{
					$carrier = $ifaces[$parent_id];
				}
			}
		}

		$connected_to = NULL;
		$through_iface_id = NULL;

		if ($carrier && $carrier->link_id)
		{
			$connected = $carrier->connected_to_device_id ? $carrier : NULL;
			$through_iface_id = (int) $carrier->id;
		}
		else
		{
			$connected = $device->get_all_connected_to_device($device->id);

			if (!$connected || !$connected->connected_to_device_id)
			{
				$connected = NULL;
			}
		}

		if ($connected)
		{
			$connected_to = array
			(
				'device_id' => (int) $connected->connected_to_device_id,
				'device_name' => $connected->connected_to_device_name,
				'iface_id' => (int) $connected->connected_to_iface_id,
				'iface_name' => $connected->connected_to_iface_name,
				'devices_count' => (int) $connected->connected_to_devices_count,
				'devices' => $connected->connected_to_devices,
				'through_iface_id' => $through_iface_id,
			);
		}

		$speed_class = NULL;

		if ($ip->speed_class_id)
		{
			$class = new Speed_class_Model($ip->speed_class_id);

			if ($class->id)
			{
				$speed_class = array
				(
					'id' => (int) $class->id,
					'name' => $class->name,
				);
			}
		}

		return array
		(
			'ip_address_id' => (int) $ip->id,
			'ip_address' => $ip->ip_address,
			'iface' => $iface ? array
			(
				'id' => (int) $iface->id,
				'name' => $iface->name,
			) : NULL,
			'mac' => ($carrier && $carrier->mac) ? array
			(
				'mac' => $carrier->mac,
				'iface_id' => (int) $carrier->id,
				'iface_name' => $carrier->name,
			) : NULL,
			'vlan' => $vlan,
			'speed_class' => $speed_class,
			'connected_to' => $connected_to,
		);
	}
	

	/**
	 * Shows config backup detail
	 * 
	 * @param int $device_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_config_backup($device_id = NULL)
	{
		// Access control
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$device = new Device_Model($device_id);

		if(!$device->id)
		{
			Controller::error(RECORD);
		}

		// Config autobackup
		$autobackup = new Device_autobackup($device->id);
		
		if(!$autobackup->is_connected())
		{
			status::error('Cannot connect to autobackup server.');
			$this->redirect('devices/show/', $device->id);
		}

		try
		{
			if($device->autobackup_state == Device_Model::AB_REQUESTED)
			{
				// Checks if autobackup is active and working
				$autobackup->is_valid();
			}

			try
			{
				// Get logs
				$logs = $autobackup->get_log();
			}
			catch (Exception $e)
			{
				$logs = NULL;
			}
			try
			{
				// Last attemp # NOT REQUIRED
				$last_attemp = $autobackup->get_last_attemp();
			}
			catch (Exception $e)
			{
				$last_attemp = NULL;
			}
			try
			{
				// Get all config versions # NOT REQUIRED
				$versions = $autobackup->get_all_versions();
			}
			catch (Exception $e)
			{
				$versions = [];
			}

			if(!$logs && !$last_attemp && !$versions)
			{
				throw new Exception();
			}
				
			// If everything is OK, then set STATE of device autoconfig to OK
			if($versions && !empty($versions))
			{
				$device->autobackup_state = Device_Model::AB_OK;
			}
			else
			{
				$device->autobackup_state = Device_Model::AB_ERROR;
			}
			
			$device->save_throwable();

		}
		catch (Exception $e)
		{
			status::error('Cannot get device backup info.', $e);
			$this->redirect('devices/show/' . $device->id);
		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						'ID ' . $device->user->member->id . ' - ' . $device->user->member->name,
						$this->acl_check_view('Members_Controller','members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view(
								get_class($this), 'devices',
								$device->user->member_id
						)
				)->disable_translation()
				->link('devices/show/' . $device->id, $device->name,
					$this->acl_check_view(
						get_class($this), 'devices',
						$device->user->member_id
					))
				->text(__('Config'));

		$view = new View('main');
		$view->title = __('Device configs') . " - " . $device->name;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('devices/configs');
		$view->content->device = $device;
		$view->content->logs = $logs;
		$view->content->update = $last_attemp;
		$view->content->versions = $versions;

		$version_rows = array();

		foreach ($versions as $v)
		{
			$version_rows[] = array(
				$v->datetime,
				html::anchor(
						'devices/get_config_backup/' . $device->id . '/' . $v->hash,
						__('Download'), array('target' => '_blank')
				)
			);
		}

		$view->content->headline = __('Device') . ' ' . $device->name;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'rows' => array
					(
						array('label' => __('Device ID'), 'value' => $device->id),
						array(
							'label' => __('Member'),
							'value' => html::anchor(
									'members/show/' . $device->user->member_id,
									$device->user->member->name . ' (' .
									$device->user->member_id . ')'
							)
						),
						array(
							'label' => __('User'),
							'value' => html::anchor(
									'users/show/' . $device->user_id,
									$device->user->get_full_name()
							)
						),
						array('label' => __('Trade name'), 'value' => $device->trade_name),
						array(
							'label' => ucfirst(__('Last attempt')),
							'value' => $last_attemp
									? date('H:i:s d. m. Y', $last_attemp) : __('Never')
						),
					)
				),
				array
				(
					'title'	=> __('Versions'),
					'table'	=> array
					(
						'columns'	=> array(__('Date and time'), ''),
						'rows'		=> $version_rows
					)
				),
				array
				(
					'title'		=> __('Logs'),
					'content'	=> $logs
				)
			)
		);
		$view->render(TRUE);
	}

	/**
	 * Returns file with config backup
	 * 
	 * @param int $device_id
	 * @param string $hash
	 * 
	 * @author Jakub Juracka
	 */
	public function get_config_backup($device_id = NULL, $hash = NULL)
	{
		// Access control
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$device = new Device_Model($device_id);

		if(!$device->id)
		{
			Controller::error(RECORD);
		}

		// Config autobackup
		$autobackup = new Device_autobackup($device->id);
		
		if(!$autobackup->is_connected())
		{
			status::error('Cannot connect to autobackup server.');
			$this->redirect('devices/show/', $device->id);
		}

		$has_type = $device->autobackup_type ? True : FALSE;

		try
		{
			if(!$has_type)
			{
				$all_types = $autobackup->get_types(TRUE);

				$form = new Forge('');
				
				$form->dropdown('config_type')
					->label('Choose type')
					->options($all_types);

				$form->submit('Download');

				if ($form->validate())
				{
					$data = $form->as_array();

					if(!isset($data['config_type']))
					{
						throw new Exception();
					}

					$data = $autobackup->download_current_config(NULL, $data['config_type']);

					// set headers
					header('Content-Type: text');
					header('Content-Length: ' . strlen($data));
					header('Content-Disposition: attachment; filename="config.cfg"');
					header('Connection: close');

					// send file data
					echo $data;
				}
			}
			else
			{
				// get file data
				$data = $autobackup->get_config(NULL, $hash); 

				// set headers
				header('Content-Type: text');
				header('Content-Length: ' . strlen($data));
				header('Content-Disposition: attachment; filename="config.cfg"');
				header('Connection: close');

				// send file data
				echo $data;
			}
			
		}
		catch (Exception $e)
		{
			status::error('Cannot get device config.', $e);
			$this->redirect('devices/show/' . $device->id);
		}

		if(!$has_type)
		{
			$view = new View('main');
			$view->title = __('Download device config');
			$view->content = new View('form');
			$view->content->headline = __('Download device config');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Adds whole device. It means it creates new device, new interface assigned to this device
	 * and new ip address assigned to this interface.
	 * 
	 * @param integer $user_id
	 * @param integer $connection_request_id If device added from connection request
	 */
	/**
	 * Builds the interface rows of devices/add from the chosen template.
	 *
	 * views/js/devices_add.php builds these in the browser
	 * (create_form_from_device_template), which is why the four interface
	 * groups arrived empty in the new frontend and a device could only be
	 * created without a single interface. The template says how many rows
	 * each kind has, what they are called, and which of them carry a MAC, an
	 * IP or a link; the field names are the ones the POST branch below reads
	 * (`use[i]`, `name[i]`, `mac[i]`, `ip[i]`, …), so both frontends save the
	 * same way (JS-05).
	 *
	 * The interface the template calls the device's main one goes first, in
	 * a group of its own, with the first interface that takes an IP address
	 * when it takes none itself - a switch's main one is a port, its
	 * address is on its internal interface. Those rows are numbered first,
	 * so a value a rebuild carries over by name stays with them. The groups
	 * of the four kinds hold the rest, folded, unless one holds a row
	 * connected by a suggestion, which is not to be made unseen.
	 *
	 * @param array $groups  iface type => Form_Group to fill
	 * @param mixed $device_template_id
	 * @param mixed $request the connection request this device comes from
	 * @param mixed $selected_user_id the device's user, when the page knows
	 * @param string $device_name what the device is called so far
	 * @param Form_Group $main_group the group for the main interface
	 * @return integer|NULL the index of the first row that takes an IP address
	 */
	private function create_iface_rows($groups, $device_template_id,
			$request = NULL, $selected_user_id = NULL, $device_name = '',
			$main_group = NULL)
	{
		// The legacy page builds these itself; two inputs of every name is
		// worse than none.
		if (!$device_template_id || !$this->builds_generated_rows())
		{
			return;
		}

		$template = new Device_template_Model($device_template_id);

		if (!$template->id)
		{
			return;
		}

		$values = $template->get_value();

		if (!is_array($values))
		{
			return;
		}

		// Everything the row fields choose from, gathered once rather than
		// per row - the detail fields below need most of what the legacy
		// dialogs offered.
		$options = array
		(
			'yes_no' => arr::rbool(),
			'wireless_modes' => Iface_Model::get_wireless_modes(),
			'wireless_antennas' => array(NULL => '----- ' . __('Select antenna') . ' -----')
					+ Iface_Model::get_wireless_antennas(),
			'wireless_norms' => Link_Model::get_wireless_norms(),
			'wireless_polarizations' => Link_Model::get_wireless_polarizations(),
			'port_modes' => array(NULL => '----- ' . __('Select mode') . ' -----')
					+ Iface_Model::get_port_modes(),
			'mediums' => array
			(
				Iface_Model::TYPE_ETHERNET => Iface_Model::get_types_has_link_with_medium(
						Iface_Model::TYPE_ETHERNET
				),
				Iface_Model::TYPE_WIRELESS => Iface_Model::get_types_has_link_with_medium(
						Iface_Model::TYPE_WIRELESS
				),
				Iface_Model::TYPE_PORT => Iface_Model::get_types_has_link_with_medium(
						Iface_Model::TYPE_PORT
				)
			)
		);

		$default = self::default_iface_of($values, array_keys($groups));
		$suggestions = $this->connecting_suggestions(
				$values, $default, $selected_user_id
		);

		$main = $main_group ? self::main_iface_rows($values, $default, $groups) : array();

		// One counter across all groups: the POST branch walks `use[]` by
		// index, so every row needs a number of its own.
		$index = 0;
		$first_ip_row = NULL;

		foreach ($main as $type => $rows)
		{
			if ($first_ip_row === NULL && !empty($values[$type]['has_ip']))
			{
				$first_ip_row = $index;
			}

			$index = $this->create_iface_rows_of_type(
					$main_group, $values[$type], $type, $index, $options,
					$default['type'] == $type ? $default['row'] : -1,
					$request,
					isset($suggestions[$type]) ? $suggestions[$type] : NULL,
					$device_name, $rows, TRUE
			);
		}

		foreach ($groups as $type => $group)
		{
			if (empty($values[$type]))
			{
				continue;
			}

			$spec = $values[$type];
			$count = isset($spec['count'])
					? intval($spec['count']) : intval(@$spec['max_count']);
			$rows = array_values(array_diff(
					$count > 0 ? range(0, $count - 1) : array(),
					isset($main[$type]) ? $main[$type] : array()
			));

			// The suggestion goes on a kind's first row, ports excepted.
			$suggested = !empty($suggestions[$type]) &&
					$type != Iface_Model::TYPE_PORT && in_array(0, $rows);

			$group->visible(!count($main) || $suggested);

			if ($first_ip_row === NULL && count($rows) && !empty($spec['has_ip']))
			{
				$first_ip_row = $index;
			}

			$index = $this->create_iface_rows_of_type(
					$group, $spec, $type, $index, $options,
					$default['type'] == $type ? $default['row'] : -1,
					$request,
					isset($suggestions[$type]) ? $suggestions[$type] : NULL,
					$device_name, $rows
			);
		}

		return $first_ip_row;
	}

	/**
	 * The rows create_iface_rows() puts first, as iface type => row numbers:
	 * the template's main interface, and the first one that takes an IP
	 * address when the main one takes none.
	 *
	 * @param array $values  template values
	 * @param array $default from default_iface_of()
	 * @param array $groups  iface type => Form_Group, in the order offered
	 * @return array
	 */
	private static function main_iface_rows($values, $default, $groups)
	{
		$count_of = function ($type) use ($values)
		{
			if (empty($values[$type]) || !is_array($values[$type]))
			{
				return 0;
			}

			return isset($values[$type]['count'])
					? intval($values[$type]['count'])
					: intval(@$values[$type]['max_count']);
		};

		$type = $default['type'];
		$row = $default['row'];

		if (!isset($groups[$type]) || $row < 0 || $row >= $count_of($type))
		{
			return array();
		}

		$main = array($type => array($row));

		if (empty($values[$type]['has_ip']))
		{
			foreach (array_keys($groups) as $ip_type)
			{
				if (!empty($values[$ip_type]['has_ip']) && $count_of($ip_type) > 0)
				{
					$main[$ip_type][] = 0;
					break;
				}
			}
		}

		return $main;
	}

	/**
	 * The speed class each subnet gives out, as subnet id => class id.
	 *
	 * A subnet names two - one for a member, one for an applicant - and which
	 * applies depends on whose device this is. js.php builds the same table
	 * for views/js/devices_add.php the same way.
	 *
	 * @param mixed $user_id
	 * @return array
	 */
	private static function subnet_speed_classes($user_id)
	{
		$user = new User_Model($user_id);
		$column = ($user->id && $user->member->type == Member_Model::TYPE_APPLICANT)
				? 'applicant_speed_class_id' : 'regular_member_speed_class_id';

		return ORM::factory('subnet')->select_list('id', $column);
	}

	/**
	 * What the save of add() may do to the interfaces the rows of the new
	 * device are connected to, which are those of other devices, often of
	 * another member. Connecting to one leaves it as it is, or gives a free
	 * one a link, and is allowed to anyone adding the device. Changing it
	 * is not: writing the link it has, which every interface on it shares,
	 * taking it off that link, or taking its partner off a cable link, needs
	 * the right to edit the interfaces of its owner. A row that would do so
	 * without the right is refused - except the legacy form's write of the
	 * link, which it always does with the values the link already has; the
	 * link is left as it is then.
	 *
	 * A link only the picked interface is on is not shared, and is changed
	 * for nobody else. The conditions are those under which the save
	 * connects a row.
	 *
	 * @return array	indexes of the rows whose existing link is not written
	 */
	private function check_connected_ifaces()
	{
		$keep_link = array();
		$post_use = isset($_POST['use']) && is_array($_POST['use'])
				? $_POST['use'] : array();
		$roaming_id = ORM::factory('link')->get_roaming();

		foreach ($post_use as $i => $v)
		{
			if ($v != 1 || empty($_POST['connected_iface'][$i]) ||
				!isset($_POST['type'][$i]))
			{
				continue;
			}

			$type = intval($_POST['type'][$i]);

			if (!Iface_Model::type_has_link($type))
			{
				continue;
			}

			// the save leaves such a row unconnected
			if (Iface_Model::type_has_ip_address($type) &&
				Iface_Model::type_has_mac_address($type) &&
				empty($_POST['mac'][$i]) && (
					empty($_POST['ip'][$i]) ||
					!valid::ip_address($_POST['ip'][$i])
				))
			{
				continue;
			}

			// the ORM takes an array for conditions, which would load
			// another interface than the one checked here
			if (!is_scalar($_POST['connected_iface'][$i]))
			{
				Controller::error(ACCESS);
			}

			$picked = new Iface_Model(intval($_POST['connected_iface'][$i]));

			if (!$picked->id)
			{
				continue;
			}

			// The link of the picked interface counts only when it is shared
			// - a link nothing else is on, such as the one a port keeps once
			// the device at the other end is deleted, or one that no longer
			// exists, is the interface's alone, and the port is free.
			$picked_link_id = NULL;

			if ($picked->link_id && $picked->link_id != $roaming_id)
			{
				$others = Database::instance()->query("
						SELECT COUNT(*) AS count
						FROM ifaces
						WHERE link_id = ? AND id <> ?
				", $picked->link_id, $picked->id)->current();

				if ($others && $others->count > 0)
				{
					$picked_link_id = intval($picked->link_id);
				}
			}

			if ($this->builds_generated_rows())
			{
				$link_id = $picked->link_id;
			}
			else
			{
				$link_id = isset($_POST['link_id'][$i]) ? $_POST['link_id'][$i] : '';

				// the legacy form sends the link of the interface it picked,
				// the roaming one or none - never a link of somewhere else
				if ($link_id != '' && $link_id != $roaming_id &&
					$link_id != $picked->link_id)
				{
					Controller::error(ACCESS);
				}
			}

			$link_id = ($link_id && $link_id != $roaming_id)
					? intval($link_id) : NULL;

			// whatever the save does to an interface on a link of its own,
			// it does to no one else
			if (!$picked_link_id)
			{
				continue;
			}

			$may_edit = $this->acl_check_edit(
					'Ifaces_Controller', 'iface',
					$picked->device->user->member_id
			);

			if ($may_edit)
			{
				continue;
			}

			// taken off its link for a new one
			if ($picked_link_id && $link_id != $picked_link_id)
			{
				Controller::error(ACCESS);
			}

			if ($link_id)
			{
				// a cable link takes everything else off it
				if (Link_Model::get_max_ifaces_count($type) <= 2)
				{
					Controller::error(ACCESS);
				}

				if ($this->builds_generated_rows())
				{
					if (!empty($_POST['edit_link'][$i]))
					{
						Controller::error(ACCESS);
					}
				}
				else
				{
					$keep_link[$i] = TRUE;
				}
			}
		}

		return $keep_link;
	}

	/**
	 * How the "connected to" of devices/add names an interface: with its
	 * device, which the field picks together with it.
	 *
	 * @param Device_Model $device
	 * @param Iface_Model $iface
	 * @return string
	 */
	public static function connection_label($device, $iface)
	{
		$name = $iface->name;

		if ($name === NULL || $name === '')
		{
			$name = ($iface->type == Iface_Model::TYPE_PORT)
					? __('Port') . ' ' . $iface->number
					: (string) $iface->mac;
		}

		return $device->name . ' · ' . $name;
	}

	/**
	 * Whether a template has any interface that takes an IP address.
	 *
	 * @param mixed $device_template_id
	 * @return boolean
	 */
	private static function template_gives_ip_address($device_template_id)
	{
		if (!$device_template_id)
		{
			return FALSE;
		}

		$template = new Device_template_Model($device_template_id);
		$values = $template->id ? $template->get_value() : NULL;

		if (!is_array($values))
		{
			return FALSE;
		}

		foreach (array(Iface_Model::TYPE_ETHERNET, Iface_Model::TYPE_WIRELESS,
				Iface_Model::TYPE_PORT, Iface_Model::TYPE_INTERNAL) as $type)
		{
			if (!empty($values[$type]['has_ip']))
			{
				$count = isset($values[$type]['count'])
						? intval($values[$type]['count'])
						: intval(@$values[$type]['max_count']);

				if ($count > 0)
				{
					return TRUE;
				}
			}
		}

		return FALSE;
	}

	/**
	 * The interface a template says is the device's main one, as
	 * array(type, row).
	 *
	 * A template can name it outright ("2:0" - the first ethernet); most do.
	 * Otherwise the first row of the first kind that has a fixed count wins,
	 * which is what views/js/devices_add.php picks too - note that it reads
	 * `count`, so a kind described only by min_count/max_count is passed over
	 * rather than chosen.
	 *
	 * @param array $values template values
	 * @param array $types  interface types, in the order they are offered
	 * @return array
	 */
	private static function default_iface_of($values, $types)
	{
		if (!empty($values['default_iface']) &&
			strpos($values['default_iface'], ':') !== FALSE)
		{
			list($type, $row) = explode(':', $values['default_iface'], 2);

			return array('type' => intval($type), 'row' => intval($row));
		}

		foreach ($types as $type)
		{
			if (!empty($values[$type]['count']))
			{
				return array('type' => $type, 'row' => 0);
			}
		}

		return array('type' => -1, 'row' => -1);
	}

	/**
	 * The interface each kind's first row should be connected to, keyed by
	 * type - or an empty list when the setting is off or there is nobody to
	 * suggest for.
	 *
	 * json/get_suggestion_for_connecting_to answers this for the legacy view,
	 * which asks for it while building the rows and then selects it on the
	 * first row of each kind (ports excluded - they connect inside the same
	 * device). The rows are built here now, so the suggestion is looked up
	 * here as well. A template that names its main interface gets a
	 * suggestion only for that kind, same as the legacy script.
	 *
	 * @param array $values  template values
	 * @param array $default from default_iface_of()
	 * @param mixed $selected_user_id the device's user, when the page knows
	 * @return array type => array('device_id', 'iface_id')
	 */
	private function connecting_suggestions($values, $default,
			$selected_user_id = NULL)
	{
		if (!Settings::get('device_add_auto_link_enabled'))
		{
			return array();
		}

		// On a rebuild the chosen user comes back with the form; on the way
		// in, it is whoever the page was opened for (a connection request
		// names them) - the legacy script reads the same field either way.
		$user_id = $this->input->post('user_id');

		if (!$user_id)
		{
			$user_id = $selected_user_id;
		}

		if (!$user_id)
		{
			return array();
		}

		$gpsx = $this->input->post('gpsx');
		$gpsy = $this->input->post('gpsy');
		$gps = ($gpsx && $gpsy) ? array('x' => $gpsx, 'y' => $gpsy) : array();
		$named = !empty($values['default_iface']);
		$types = array(Iface_Model::TYPE_WIRELESS, Iface_Model::TYPE_ETHERNET);
		$iface_model = new Iface_Model();
		$suggestions = array();

		foreach ($types as $type)
		{
			if ($named && $default['type'] != $type)
			{
				continue;
			}

			$wmode = ($type == Iface_Model::TYPE_WIRELESS)
					? $this->input->post('wireless_mode') : NULL;

			if (is_array($wmode))
			{
				$wmode = reset($wmode);
			}

			$suggestion = $iface_model->get_iface_for_connecting_to_iface(
					$user_id, $type, $gps, '', $wmode
			);

			if (!empty($suggestion->device_id) && !empty($suggestion->iface_id))
			{
				$suggestions[$type] = array
				(
					'device_id'	=> $suggestion->device_id,
					'iface_id'	=> $suggestion->iface_id
				);
			}
		}

		return $suggestions;
	}

	/**
	 * Builds the rows of one interface kind, and answers with the next free
	 * row index.
	 *
	 * @param Form_Group $group
	 * @param array $spec   the template's entry for this kind
	 * @param integer $type
	 * @param integer $index
	 * @param array $options        what the row's fields choose from
	 * @param integer $default_row  the row the connection request fills, or -1
	 * @param mixed $request        the connection request, when there is one
	 * @param mixed $suggestion     what this kind's first row connects to
	 * @param string $device_name   what the device is called so far
	 * @param array $rows           the rows to build, all of them when NULL
	 * @param boolean $named_kind   whether the row's title names its kind
	 * @return integer
	 */
	private function create_iface_rows_of_type($group, $spec, $type, $index,
			$options, $default_row = -1, $request = NULL, $suggestion = NULL,
			$device_name = '', $rows = NULL, $named_kind = FALSE)
	{
		// A kind either has a fixed count, or a range where everything from
		// min_count up is the user's to switch on.
		$fixed = isset($spec['count']);
		$count = $fixed ? intval($spec['count']) : intval(@$spec['max_count']);
		$required = $fixed ? $count : intval(@$spec['min_count']);
		$items = isset($spec['items']) ? array_values($spec['items']) : array();
		$link_model = new Link_Model();
		$roaming_id = (string) $link_model->get_roaming();
		$subnet_model = new Subnet_Model();

		if ($rows === NULL)
		{
			$rows = ($count > 0) ? range(0, $count - 1) : array();
		}

		foreach ($rows as $row)
		{
			$item = isset($items[$row]) ? $items[$row] : array();
			$name = isset($item['name']) ? $item['name'] : '';
			// What the row is called on screen. A port has no name of its
			// own - the legacy view titles it by number and mode instead,
			// and without that the port rows are four identical pairs of
			// dropdowns.
			$row_title = $name;

			if ($type == Iface_Model::TYPE_PORT)
			{
				$port_modes = $options['port_modes'];
				$port_mode = isset($item['port_mode']) ? $item['port_mode'] : '';
				$row_title = __('Port') . ' ' . (isset($item['number'])
						? $item['number'] : $row + 1);

				if (isset($port_modes[$port_mode]))
				{
					$row_title .= ', ' . __('Mode') . ' ' . $port_modes[$port_mode];
				}
			}

			$row_title = $row_title
					? $row_title
					: __('Interface') . ' ' . ($row + 1);

			if ($named_kind && $type != Iface_Model::TYPE_PORT)
			{
				$row_title .= ' (' . Iface_Model::get_type($type) . ')';
			}

			$group->row($index, $row_title);

			// Rows beyond the required ones are optional, and the checkbox is
			// what says whether they are wanted. The required ones say so
			// without asking.
			if ($row < $required)
			{
				$group->hidden('use[' . $index . ']')->value('1');
			}
			else
			{
				// Filling anything in the row ticks it, as use_row() does in
				// views/js/devices_add.php.
				$filled = array();

				foreach (array('has_mac' => 'mac', 'has_ip' => 'ip',
						'has_link' => 'connected') as $has => $field)
				{
					if (!empty($spec[$has]))
					{
						$filled[] = array
						(
							'field' => $field . '[' . $index . ']',
							'empty' => FALSE
						);
					}
				}

				$use = $group->checkbox('use[' . $index . ']')
						->label(__('Use') . '?')
						->value('1')
						->callback(array($this, 'valid_used_iface_row'));

				if (count($filled))
				{
					$use->default_if(array('any' => $filled, 'set' => 1));
				}
			}

			// The legacy view keeps the rest of the row behind a settings
			// icon that opens a dialog - one for the interface, one for its
			// IP address, one for its link. The new frontend has no dialog
			// per row, so the same fields sit in the row itself behind a
			// switch. They are posted either way (reveal_if, not visible_if):
			// the save reads every one of them by row index.
			$detail = 'detail[' . $index . ']';
			$reveal = array('field' => $detail, 'equals' => 1);

			$group->checkbox($detail)
					->label(__('Details'))
					->value('1');

			$group->input('name[' . $index . ']')
					->label(__('Interface name'))
					->value($name)
					->rules('length[3,250]')
					->reveal_if($reveal);
			$group->textarea('comment[' . $index . ']')
					->label(__('Comment'))
					->value('')
					->reveal_if($reveal);
			$group->hidden('type[' . $index . ']')->value($type);

			if ($type == Iface_Model::TYPE_PORT)
			{
				$group->input('number[' . $index . ']')
						->label(__('Number'))
						->value(isset($item['number']) ? $item['number'] : $row + 1)
						->rules('valid_numeric')
						->reveal_if($reveal);
				$group->dropdown('port_mode[' . $index . ']')
						->label(__('Port mode'))
						->options($options['port_modes'])
						->selected(isset($item['port_mode']) ? $item['port_mode'] : NULL)
						->reveal_if($reveal);
			}

			if ($type == Iface_Model::TYPE_WIRELESS)
			{
				$group->dropdown('wireless_mode[' . $index . ']')
						->label(__('Wireless mode'))
						->options($options['wireless_modes'])
						->selected(isset($item['wireless_mode'])
								? $item['wireless_mode'] : NULL)
						->reveal_if($reveal);
				$group->dropdown('wireless_antenna[' . $index . ']')
						->label(__('Antenna type'))
						->options($options['wireless_antennas'])
						->selected(isset($item['wireless_antenna'])
								? $item['wireless_antenna'] : NULL)
						->reveal_if($reveal);
				$group->input('wireless_antenna_gain[' . $index . ']')
						->label(__('Antenna gain'))
						->class('number')
						->value(isset($item['wireless_antenna_gain'])
								? $item['wireless_antenna_gain'] : '')
						->reveal_if($reveal);
				$group->input('wireless_antenna_azimuth[' . $index . ']')
						->label(__('Antenna azimuth'))
						->class('number azimuth')
						->value(isset($item['wireless_antenna_azimuth'])
								? $item['wireless_antenna_azimuth'] : '')
						->reveal_if($reveal);
			}

			// A device added from a connection request starts with what the
			// request asked for, on the interface the template calls the
			// device's main one - the legacy view fills the same three
			// fields on the same row.
			$is_default_row = ($request && $request->id && $row == $default_row);

			if (!empty($spec['has_mac']))
			{
				$mac = $group->input('mac[' . $index . ']')
						->label('MAC')
						->value($is_default_row ? $request->mac_address : '')
						->rules('valid_mac_address')
						->callback(array($this, 'valid_iface_row_mac'))
						->class('mac_address');

				if (!empty($spec['has_ip']) && !empty($spec['has_link']))
				{
					$mac->rules_if('required', array('all' => array
					(
						array('field' => 'connected[' . $index . ']', 'empty' => FALSE),
						array('field' => 'ip[' . $index . ']', 'empty' => TRUE)
					)))->error_messages('required', __(
							'Fill in MAC or IP address, otherwise the link to the connected device cannot be created'
					));
				}

				// A device already on the network can say its own MAC, once
				// it is known where to ask.
				if (!empty($spec['has_ip']))
				{
					$mac->fill_from(array
					(
						'url'		=> 'json/obtain_mac_address',
						'params'	=> array
						(
							'ip_address'	=> 'ip[' . $index . ']',
							'subnet_id'		=> 'subnet[' . $index . ']'
						),
						'targets'	=> array
						(
							array('field' => 'mac[' . $index . ']', 'value' => 'mac')
						),
						'title'		=> __('Automatically load mac address'),
						'failure'	=> __('Cannot load mac address, reason')
					));
				}
			}

			if (!empty($spec['has_ip']))
			{
				$group->input('ip[' . $index . ']')
						->label(__('IP address'))
						->value($is_default_row ? $request->ip_address : '')
						->rules('valid_ip_address')
						->rules_if('required', array
						(
							'field' => 'subnet[' . $index . ']', 'empty' => FALSE
						))
						->error_messages('required', __(
								'Fill in IP address, or clear the subnet'
						))
						->callback(array($this, 'valid_iface_row_ip'))
						// views/js/__pieces/ip_addresses_complete.php offers
						// the free addresses, and views/js/base.php picks the
						// subnet the typed address belongs to - or none.
						->script('autocomplete', array
						(
							'url'					=> 'json/get_free_ip_addresses',
							'minimum_input_length'	=> 1,
							'placeholder'			=> __('Start typing IP address')
						))
						->script('auto_select', array
						(
							'target'				=> 'subnet[' . $index . ']',
							'url'					=> 'json/subnet_for_ip',
							'param'					=> 'ip_address',
							'minimum_input_length'	=> 1,
							'clear_on_miss'			=> TRUE
						));

				// The subnet follows from the address and cannot be picked by
				// hand, so a request's own subnet, which may not hold its
				// address, is not taken.
				$requested_subnet = ($is_default_row && $request->ip_address)
						? $subnet_model->get_subnet_containing_ip($request->ip_address)
						: NULL;

				$group->dropdown('subnet[' . $index . ']')
						->label(__('Subnet'))
						->options($requested_subnet ? array
						(
							$requested_subnet->id => $requested_subnet->network_address
									. '/' . $requested_subnet->mask
									. ': ' . $requested_subnet->name
						) : array())
						->selected($requested_subnet ? $requested_subnet->id : NULL)
						->rules_if('required', array
						(
							'field' => 'ip[' . $index . ']', 'empty' => FALSE
						))
						->error_messages('required', __(
								'The IP address belongs to no subnet'
						))
						->summary(array
						(
							'source'	=> 'ip[' . $index . ']',
							'under'		=> 'ip[' . $index . ']',
							'empty'		=> __('Chosen by the IP address'),
							'missing'	=> __('The IP address belongs to no subnet'),
							'taken'		=> __('The IP address is already assigned')
						));

				// The IP dialog offers these two and the speed, which the
				// Speed group of add() sets for every address at once; DHCP is
				// not among them and stays as it was.
				$group->hidden('dhcp[' . $index . ']')->value('0');

				$group->dropdown('gateway[' . $index . ']')
						->label(__('Gateway'))
						->options($options['yes_no'])
						->selected(0)
						->reveal_if($reveal);
				$group->dropdown('service[' . $index . ']')
						->label(__('Service'))
						->options($options['yes_no'])
						->selected(0)
						->reveal_if($reveal);
			}

			if (!empty($spec['has_link']))
			{
				// The suggestion goes on the first row of the kind, and the
				// two records go in as the field's only option - a searching
				// dropdown has no way to look up a label for a key it never
				// fetched, so a bare selected() would show the id.
				$suggest_here = ($suggestion && $row == 0 &&
						$type != Iface_Model::TYPE_PORT);
				$suggested_device = $suggest_here
						? new Device_Model($suggestion['device_id']) : NULL;
				$suggested_iface = $suggest_here
						? new Iface_Model($suggestion['iface_id']) : NULL;
				$has_suggestion = $suggested_device && $suggested_device->id &&
						$suggested_iface && $suggested_iface->id;

				// A form rebuilt around another template keeps the
				// interface picked in it, but connected[] is hidden, and a
				// hidden field takes no posted value on a rebuild - the
				// device and the link of the row would be lost, and with
				// them the link part and its lock. They are the pick's.
				// Rows are numbered per template, so a pick posted for this
				// number belongs to this row only if the row posted was of
				// the same kind; and it holds only if the search of the row
				// would offer it - see json/connection_options.
				$posted_pick = $this->input->post('connected_iface');
				$posted_types = $this->input->post('type');
				$posted_modes = $this->input->post('wireless_mode');

				if (is_array($posted_pick) && is_array($posted_types) &&
					array_key_exists($index, $posted_pick) &&
					isset($posted_types[$index]) &&
					is_scalar($posted_types[$index]) &&
					$posted_types[$index] == $type)
				{
					// a pick cleared is not the suggestion again
					$has_suggestion = FALSE;
					$pick = $posted_pick[$index];
					$picked_iface = (is_scalar($pick) && $pick)
							? new Iface_Model(intval($pick)) : NULL;

					$fits = $picked_iface && $picked_iface->id && in_array(
							$picked_iface->type,
							Iface_Model::get_can_connect_to($type)
					);

					if ($fits && $type == Iface_Model::TYPE_WIRELESS &&
						is_array($posted_modes) &&
						isset($posted_modes[$index]) &&
						is_numeric($posted_modes[$index]))
					{
						$opposite = ($posted_modes[$index] == Iface_Model::WIRELESS_MODE_AP)
								? Iface_Model::WIRELESS_MODE_CLIENT
								: Iface_Model::WIRELESS_MODE_AP;
						$fits = ($picked_iface->wireless_mode == $opposite);
					}

					if ($fits && $this->acl_check_view(
							'Devices_Controller', 'devices',
							$picked_iface->device->user->member_id))
					{
						$suggested_iface = $picked_iface;
						$suggested_device = $picked_iface->device;
						$has_suggestion = TRUE;
					}
				}

				$is_wireless = ($type == Iface_Model::TYPE_WIRELESS);
				$link = self::initial_link_values(
						$type,
						$has_suggestion ? $suggested_iface : NULL,
						$device_name
				);

				// What picking an interface does next, in
				// views/js/devices_add.php's change_connected_iface(): the
				// link becomes the one that interface has, or a new one named
				// after both devices.
				$field_names = array();

				foreach (array_keys($link) as $key)
				{
					$field_names[$key] = $key . '[' . $index . ']';
				}

				$iface_effect = array
				(
					'type'						=> 'iface_link_defaults',
					'device_field'				=> 'connected[' . $index . ']',
					'iface_type_field'			=> 'type[' . $index . ']',
					'local_device_name_field'	=> 'device_name',
					'field_names'				=> $field_names,
					'air_label'					=> __('air'),
					'cable_label'				=> __('cable')
				);

				// The legacy view asks for a device and then for one of its
				// interfaces. Here it is one field that searches interfaces
				// together with their devices, and the device it picks goes
				// into connected[], which the row's rules read.
				$group->hidden('connected[' . $index . ']')
						->value($has_suggestion ? $suggested_device->id : '');

				$search_params = array('itype' => 'type[' . $index . ']');

				if (!empty($spec['has_ip']))
				{
					$search_params['subnet_id'] = 'subnet[' . $index . ']';
				}

				// A wireless interface connects to the opposite mode - an AP
				// to clients and the other way round - so a pick made for one
				// mode does not hold for the other.
				if ($is_wireless)
				{
					$search_params['wmode'] = 'wireless_mode[' . $index . ']';
				}

				$connected = $group->dropdown('connected_iface[' . $index . ']')
						->label(__('Connected to'))
						->options($has_suggestion ? array
						(
							$suggested_iface->id => self::connection_label(
									$suggested_device, $suggested_iface
							)
						) : array())
						->selected($has_suggestion ? $suggested_iface->id : NULL)
						->rules_if('required', array
						(
							'field' => 'connected[' . $index . ']', 'empty' => FALSE
						))
						->connection_picker(array
						(
							'url'				=> 'json/connection_options',
							'params'			=> $search_params,
							'device_field'		=> 'connected[' . $index . ']',
							'reset_by'			=> $is_wireless
									? array('wireless_mode[' . $index . ']')
									: array(),
							'reload_by'			=> array('edit_link[' . $index . ']'),
							'add_url'			=> 'ifaces/add/:device/null/1/' . $type,
							'placeholder'		=> __('Search device by name, interface or owner'),
							'placeholder_by'	=> $is_wireless ? array
							(
								'field'		=> 'wireless_mode[' . $index . ']',
								'values'	=> array
								(
									Iface_Model::WIRELESS_MODE_AP
											=> __('Search clients by device name, interface or owner'),
									Iface_Model::WIRELESS_MODE_CLIENT
											=> __('Search APs by device name, interface or owner')
								)
							) : NULL,
							'selection_effect'	=> $iface_effect
						))
						->show_button(
								'devices/show/:connected[' . $index . ']',
								__('Show selected device')
						);

				// Which device this one hangs off can be worked out from its
				// MAC and subnet - the lookup walks up from the subnet's
				// gateway.
				if (!empty($spec['has_mac']) && !empty($spec['has_ip']))
				{
					$connected->fill_from(array
					(
						'url'		=> 'json/get_connected_to_device_and_iface',
						'params'	=> array
						(
							'mac_address'	=> 'mac[' . $index . ']',
							'subnet_id'		=> 'subnet[' . $index . ']'
						),
						'targets'	=> array
						(
							array
							(
								'field' => 'connected[' . $index . ']',
								'value' => 'device_id'
							),
							array
							(
								'field' => 'connected_iface[' . $index . ']',
								'value' => 'iface_id',
								'label' => 'connection_label'
							)
						),
						'after'		=> array
						(
							'key'				=> 'iface_id',
							'selection_effect'	=> $iface_effect
						),
						'title'		=> __('Get Connected to device and iface'),
						'failure'	=> __('Error - cannot find device')
					));
				}

				$group->hidden('link_id[' . $index . ']')->value($link['link_id']);

				// Saving the legacy link dialog is what sets this - it makes
				// a link out of the details below even for a row that is not
				// connected to anything. A row that is connected gets its
				// link from the details regardless, so it is not asked then.
				$not_connected = array
				(
					'field' => 'connected[' . $index . ']', 'empty' => TRUE
				);

				$group->checkbox('link_autosave[' . $index . ']')
						->label(__('Create link even without a connection'))
						->value('1')
						->reveal_if($not_connected);

				// The link is the row's own business only once there is one:
				// a connection, or the box above.
				$link_section = __('Link');
				$link_reveal = array('any' => array
				(
					array('field' => 'connected[' . $index . ']', 'empty' => FALSE),
					array('field' => 'link_autosave[' . $index . ']', 'equals' => 1)
				));

				// An interface that already has a link brings it along, and
				// the save writes these fields into it - into the link every
				// other interface on it shares, the clients of an AP among
				// them. It is changed only on purpose.
				$existing_link = array('all' => array
				(
					array('field' => 'link_id[' . $index . ']', 'empty' => FALSE),
					array('field' => 'link_id[' . $index . ']', 'not_equals' => $roaming_id)
				));
				$link_locked = array('all' => array
				(
					$existing_link,
					array('field' => 'edit_link[' . $index . ']', 'not_equals' => 1)
				));

				$group->checkbox('edit_link[' . $index . ']')
						->label(__('Edit the existing link, for every interface on it'))
						->value('1')
						->class('checkbox span_full')
						->subsection($link_section)
						->visible_if(array('all' => array
						(
							$existing_link,
							array('field' => 'connected[' . $index . ']', 'empty' => FALSE)
						)))
						->reset_on_change('connected_iface[' . $index . ']');

				$group->input('link_name[' . $index . ']')
						->label(__('Name'))
						->class('textbox span_full')
						->value($link['link_name'])
						->subsection($link_section)
						->reveal_if($link_reveal)
						->readonly_if($link_locked);
				$group->textarea('link_comment[' . $index . ']')
						->label(__('Comment'))
						->value($link['link_comment'])
						->subsection($link_section)
						->reveal_if($link_reveal)
						->readonly_if($link_locked);
				$group->dropdown('medium[' . $index . ']')
						->label(__('Medium'))
						->options(isset($options['mediums'][$type])
								? $options['mediums'][$type] : array())
						->selected($link['medium'])
						->subsection($link_section)
						->reveal_if($link_reveal)
						->readonly_if($link_locked);
				// One field rather than the dialog's number and unit pair -
				// this is what gets posted either way.
				$group->input('bitrate[' . $index . ']')
						->label(__('Bitrate'))
						->value($link['bitrate'])
						->subsection($link_section)
						->reveal_if($link_reveal)
						->readonly_if($link_locked);
				$group->dropdown('duplex[' . $index . ']')
						->label(__('Duplex'))
						->options($options['yes_no'])
						->selected($link['duplex'])
						->subsection($link_section)
						->reveal_if($link_reveal)
						->readonly_if($link_locked);

				if ($is_wireless)
				{
					$group->dropdown('wireless_norm[' . $index . ']')
							->label(__('Norm'))
							->options($options['wireless_norms'])
							->selected($link['wireless_norm'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
					$group->input('wireless_ssid[' . $index . ']')
							->label(__('SSID'))
							->value($link['wireless_ssid'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
					$group->input('wireless_frequency[' . $index . ']')
							->label(__('Frequency'))
							->class('number')
							->value($link['wireless_frequency'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
					$group->input('wireless_channel[' . $index . ']')
							->label(__('Channel'))
							->class('number')
							->value($link['wireless_channel'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
					$group->input('wireless_channel_width[' . $index . ']')
							->label(__('Channel width'))
							->class('number')
							->value($link['wireless_channel_width'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
					$group->dropdown('wireless_polarization[' . $index . ']')
							->label(__('Polarization'))
							->options($options['wireless_polarizations'])
							->selected($link['wireless_polarization'])
							->subsection($link_section)
							->reveal_if($link_reveal)
							->readonly_if($link_locked);
				}
				else
				{
					// The save reads these by index for every row, whatever
					// its kind.
					foreach (array('wireless_ssid', 'wireless_norm',
							'wireless_frequency', 'wireless_channel',
							'wireless_channel_width',
							'wireless_polarization') as $key)
					{
						$group->hidden($key . '[' . $index . ']')->value('');
					}
				}
			}

			$index++;
		}

		$group->row(NULL);

		return $index;
	}

	/**
	 * What a row's link fields start with.
	 *
	 * Without a suggestion, what views/js/devices_add.php writes into the
	 * row's hidden fields. With one, what its change_connected_iface() fills
	 * in once the suggested interface is selected: the link that interface
	 * already has, or a new one named after both devices.
	 *
	 * @param integer $type
	 * @param Iface_Model $connected_iface  the suggested interface, if any
	 * @param string $device_name
	 * @return array
	 */
	private static function initial_link_values($type, $connected_iface,
			$device_name)
	{
		$is_wireless = ($type == Iface_Model::TYPE_WIRELESS);

		$values = array
		(
			'link_id'				=> '',
			'medium'				=> $is_wireless
					? Link_Model::MEDIUM_AIR : Link_Model::MEDIUM_CABLE,
			'link_name'				=> '',
			'link_comment'			=> '',
			'bitrate'				=> $is_wireless
					? Link_Model::get_wireless_max_bitrate(
							Link_Model::NORM_802_11_G) . 'M'
					: '100M',
			'duplex'				=> 0,
			'wireless_ssid'			=> '',
			'wireless_norm'			=> $is_wireless
					? Link_Model::NORM_802_11_G : '',
			'wireless_frequency'	=> '',
			'wireless_channel'		=> '',
			'wireless_channel_width'	=> '',
			'wireless_polarization'	=> ''
		);

		if (!$connected_iface || !$connected_iface->id)
		{
			return $values;
		}

		if ($connected_iface->link_id && $connected_iface->link->id)
		{
			$link = $connected_iface->link;

			return array
			(
				'link_id'				=> $link->id,
				'medium'				=> $link->medium,
				'link_name'				=> $link->name,
				'link_comment'			=> $link->comment,
				'bitrate'				=> network::bytes2str($link->bitrate, 'M'),
				'duplex'				=> $link->duplex ? 1 : 0,
				'wireless_ssid'			=> $link->wireless_ssid,
				'wireless_norm'			=> $link->wireless_norm,
				'wireless_frequency'	=> $link->wireless_frequency,
				'wireless_channel'		=> $link->wireless_channel,
				'wireless_channel_width'	=> $link->wireless_channel_width,
				'wireless_polarization'	=> $link->wireless_polarization
			);
		}

		$values['link_name'] = ($is_wireless ? __('air') : __('cable')) .
				' ' . $connected_iface->device->name . ' - ' . $device_name;
		$values['duplex'] = ($type != Iface_Model::TYPE_WIRELESS &&
				$type != Iface_Model::TYPE_VIRTUAL_AP) ? 1 : 0;

		return $values;
	}

	/**
	 * views/js/__pieces/device_autobackup.php will not let the backup be
	 * switched on before the device's login and password are filled in.
	 *
	 * @return array
	 */
	private static function autobackup_requirement()
	{
		return array
		(
			'fields'	=> array('login', 'login_password'),
			'message'	=> __('Login and password must be filled in.')
		);
	}

	/**
	 * Taking the owner's own address, as views/js/__pieces/devices.php offers
	 * it whenever the device changes hands - and asks first, because it
	 * overwrites whatever is in the address fields (JS-16).
	 *
	 * @return array
	 */
	private static function owner_address_effect()
	{
		return array
		(
			'type'		=> 'fill_fields',
			'url'		=> 'json/get_address_point',
			'param'		=> 'user_id',
			'confirm_title'	=> __('Update device address') . '?',
			'confirm'	=> __('Do you want to set the device address by the address of the user (parent member)') . '?',
			'fields'	=> array
			(
				array('field' => 'address_point_name', 'value' => 'name'),
				array('field' => 'town_id', 'value' => 'town_id', 'when' => 'id'),
				array('field' => 'street_id', 'value' => 'street_id', 'when' => 'id'),
				array('field' => 'street_number', 'value' => 'street_number', 'when' => 'id'),
				array('field' => 'country_id', 'value' => 'country_id', 'when' => 'id'),
				array('field' => 'gpsx', 'value' => 'gpsx', 'when' => 'id'),
				array('field' => 'gpsy', 'value' => 'gpsy', 'when' => 'id'),
				array('field' => 'allow_invalid', 'empty' => 'street_number', 'when' => 'id')
			)
		);
	}

	public function add($user_id = null, $connection_request_id = NULL)
	{
		$selected_engineer = $this->session->get('user_id');
		
		if (isset($user_id))
		{
			$um = new User_Model($user_id);
			
			if (!$um->id)
			{
				Controller::error(RECORD);
			}
			
			$member_id = $um->member_id;
			
			if (!$this->acl_check_new('Devices_Controller', 'devices', $member_id))
			{
				Controller::error(ACCESS);
			}
			
			$device_name = $um->surname;
			$selected = $um->id;
			
			$arr_users[$um->id] = $um->get_name_with_login();
			
			// connection request
			if (!empty($connection_request_id))
			{
				$cr_model = new Connection_request_Model($connection_request_id);
				
				if (!$cr_model->id)
					Controller::error(RECORD);
				
				// device name
				$device_name = $um->surname . '_' . $cr_model->device_type->get_value();
				// all device templates
				$arr_device_templates = array
				(
					NULL => '----- '.__('Select template').' -----'
				) + ORM::factory('device_template')
						->where('enum_type_id', $cr_model->device_type_id)
						->select_list();
			}
			else
			{
				// all device templates
				$arr_device_templates = array
				(
					NULL => '----- '.__('Select template').' -----'
				) + ORM::factory('device_template')->select_list();
			}
		}
		else
		{
			if (!$this->acl_check_new('Devices_Controller', 'devices'))
			{
				Controller::error(ACCESS);
			}
			
			$member_id = NULL;
			
			$um = new User_Model();
			$selected = 0;

			$device_name = '';
			
			$arr_users = array
			(
				NULL => '----- '.__('select user').' -----'
			) + $um->select_list_grouped();
		
			// all device templates
			$arr_device_templates = array
			(
				NULL => '----- '.__('Select template').' -----'
			) + ORM::factory('device_template')->select_list();
		}
		
		// enum types for device
		$enum_type_model = new Enum_type_Model();
		$types = $enum_type_model->get_values(Enum_type_Model::DEVICE_TYPE_ID);
		$types[NULL] = '----- '.__('select type').' -----';
		asort($types);
		
		$arr_unit = array
		(
			'K'		=> 'kbps',
			'M'		=> 'Mbps',
			'G'		=> 'Gbps',
			'T'		=> 'Tbps'
		);
		
		// wireless modes
		$arr_wireless_modes = Iface_Model::get_wireless_modes();
		
		// wireless antenna types
		$arr_wireless_antennas = array
		(
			NULL => '----- '.__('Select antenna').' -----'
		) + Iface_Model::get_wireless_antennas();
		
		// wireless norms
		$arr_wireless_norms = Link_Model::get_wireless_norms();
		
		// wireless polarizations
		$arr_wireless_polarizations = Link_Model::get_wireless_polarizations();
		
		// ports
		$port_modes = array
		(
			NULL => '----- '.__('Select mode').' -----'
		) + Iface_Model::get_port_modes();
		
		// ethernet mediums
		$eth_mediums = Iface_Model::get_types_has_link_with_medium(Iface_Model::TYPE_ETHERNET);
		// wireless mediums
		$wl_mediums = Iface_Model::get_types_has_link_with_medium(Iface_Model::TYPE_WIRELESS);
		// port mediums
		$port_mediums = Iface_Model::get_types_has_link_with_medium(Iface_Model::TYPE_PORT);

		// list of engineers
		$engineers_searchable = FALSE;

		if ($this->acl_check_edit('Devices_Controller', 'engineer', $member_id))
		{
			$arr_engineers = $um->select_list_grouped();
			$engineers_searchable = TRUE;
		}
		else
		{
			$engineer = new User_Model($this->session->get('user_id'));
			$arr_engineers[$engineer->id] = $engineer->get_full_name_with_login();
		}
		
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

		// Autoconfig
		$autoconfig = new Device_autobackup();
		$autoconfig_enabled = Settings::get('device_autobackup_enabled') && $autoconfig->is_connected();
		
		$speed_groups = array
		(
			NULL => '---- ' . __('Select group') . ' -----'
		) + ORM::factory('speed_group')->tree_select_list();

		$speed_classes = array
		(
			NULL => '---- ' . __('Select class') . ' -----'
		) + ORM::factory('speed_class')->select_list();
		
		// forge form
		$form = new Forge();
		
		$form->set_attr('id', 'device_add_form');
		
		$group_device = $form->group('Device');
		
		$group_device->input('device_name')
				->label('Device name')
				->value($device_name)
				->rules('required|length[2,200]')
				// views/js/devices_add.php puts the type's name after the
				// owner's surname whenever the type changes.
				->derive_value(array
				(
					'from'			=> 'device_type',
					'url'			=> 'json/device_name_for_type',
					'param'			=> 'type',
					'current_param'	=> 'name'
				))
				->style('width: 520px');
		
		$group_device->dropdown('user_id')
				->label('User')
				->rules('required')
				->options(whisper::from_list($arr_users, $selected))
				->selected($selected)
				->search_options(
						'json/device_owner_options', 2,
						__('Search user by name or login')
				)
				// views/js/__pieces/devices.php offers the owner's own address
				// when the owner changes (JS-16).
				->selection_effect(self::owner_address_effect())
				->style('width: 200px');
		
		$group_device->dropdown('device_type')
				->options($types)
				->rules('required')
				->selected(isset($cr_model) ? $cr_model->device_type_id : NULL)
				->style('width: 200px');
		
		// views/js/devices_add.php reloads this list whenever the type
		// changes; without it the new frontend offered every template there
		// is, including ones that do not belong to the chosen type (JS-05).
		$group_device->dropdown('device_template_id')
				->options(whisper::from_list(
						$arr_device_templates,
						isset($cr_model) ? $cr_model->device_template_id : NULL
				))
				->label('Device template')
				->rules('required')
				->selected(isset($cr_model) ? $cr_model->device_template_id : NULL)
				->search_options(
						'json/device_template_options', 0, __('Select template'),
						array('type' => 'device_type')
				)
				// ...and selects the type's default template in it.
				->derive_value(array
				(
					'from'				=> 'device_type',
					'url'				=> 'json/device_default_template',
					'param'				=> 'type',
					'clear_on_empty'	=> TRUE
				))
				// Picking a template sends the form back here so the four
				// interface groups can be rebuilt around it; the guard on
				// validate() below keeps that from saving the device (JS-05).
				->rebuild_on_change()
				->style('width: 200px')
				->add_button('device_templates');
		
		$group_device_details = $form->group('Device detail')->visible(FALSE);
		
		$group_device_details->dropdown('PPPoE_logging_in')
				->label('PPPoE')
				->options(arr::rbool());
		
		if ($this->acl_check_new('Devices_Controller', 'login'))
		{
			$group_device_details->input('login')
					->label('Username')
					->rules('length[0,30]')
					->autocomplete('json/device_login');
		}
		
		if ($this->acl_check_new('Devices_Controller', 'password'))
		{
			$group_device_details->input('login_password')
					->label('Password')
					->rules('length[0,30]')
					->autocomplete('json/device_password');
		}

		if($this->acl_check_new('Devices_Controller', 'password') && $this->acl_check_new('Devices_Controller', 'login') &&
			$autoconfig_enabled)
		{
			$group_device_details->checkbox('autobackup_enabled')
				->label('Enable autobackup')
				->check_requires(self::autobackup_requirement());

			// Set autobackup types
			$autobackup_types = $autoconfig->get_types(TRUE);

			// views/js/__pieces/device_autobackup.php shows the type only
			// while autobackup is on (JS-16).
			$group_device_details->dropdown('config_type')
				->label('Choose autobackup type')
				->options($autobackup_types)
				->visible_if(array(
						'field' => 'autobackup_enabled',
						'equals' => 1
				))
				// A template that names a backup type switches the backup
				// on with it (views/js/devices_add.php).
				->derive_value(array
				(
					'from'	=> 'device_template_id',
					'url'	=> 'json/get_device_template_autobackup_type',
					'param'	=> 'device_template_id',
					'value'	=> 'type',
					'also'	=> array('autobackup_enabled' => 1)
				));
		}
		
		$engineer_dropdown = $group_device_details->dropdown('first_engineer_id')
				->label(__('Engineer').help::hint('engineer'))
				->options($engineers_searchable
						? whisper::from_list($arr_engineers, $selected_engineer)
						: $arr_engineers)
				->rules('required')
				->selected($selected_engineer)
				->style('width: 200px');

		if ($engineers_searchable)
		{
			$engineer_dropdown->search_options(
					'json/device_engineer_user_options', 2,
					__('Search user by name or login')
			);
		}
		
		$group_device_details->html_textarea('device_comment')
				->mode('simple')
				->label('Comment');
		
		$group_device_details->dropdown('active_links[]')
				->label('Device active links')
				->options($active_links)
				->multiple('multiple')
				// The template's active links become the device's.
				->derive_value(array
				(
					'from'	=> 'device_template_id',
					'url'	=> 'json/get_device_template_active_links',
					'param'	=> 'template',
					'list'	=> 'id'
				))
				->size(10);
		
		if (Settings::get('finance_enabled'))
		{
			$group_payment = $form->group('Device repayments')->visible(FALSE);

			$group_payment->input('price')
					->rules('valid_numeric');

			$group_payment->input('payment_rate')
					->label('Monthly payment rate')
					->rules('valid_numeric')
					->callback(array($this, 'valid_repayment'));

			$group_payment->date('buy_date')
					->label('Buy date')
					->years(date('Y')-100, date('Y'));
		}
		
		$group_address = $form->group('Address');
		
		if (!empty($user_id))
		{
			$group_address->visible(!$um->id);
		}
		
		Address_points_Controller::create_address_point_form($group_address, $um->member->address_point);

		// The template is what the interface rows below are built from.
		// views/js/devices_add.php builds them in the browser instead.
		$selected_template_id = $this->input->post('device_template_id');

		if (!$selected_template_id)
		{
			$selected_template_id = isset($cr_model)
					? $cr_model->device_template_id : NULL;
		}

		// The speed of every IP address of the device at once, where the
		// legacy view has a pair of fields in the dialog of each address. A
		// class left to the subnet is the one the subnet gives the owner, as
		// views/js/devices_add.php fills in per address. Declared for the new
		// frontend only: the legacy script finds the interface groups below
		// by their position in the form.
		if ($this->builds_generated_rows() &&
			self::template_gives_ip_address($selected_template_id))
		{
			$group_speed = $form->group('Speed')
					->message(__('Applies to every IP address of the device'));

			$group_speed->dropdown('speed_group_all')
					->label(__('Speed group'))
					->options($speed_groups);

			$speed_class_all = $group_speed->dropdown('speed_class_all')
					->label(__('Speed class'))
					->options(array
					(
						NULL => __('By subnet')
					) + ORM::factory('speed_class')->select_list());
		}

		// The template's main interface first, in a group of its own; the
		// rest are folded below it (create_iface_rows()). The new frontend
		// only: the legacy script finds the interface groups by position.
		$group_main = $this->builds_generated_rows()
				? $form->group('Default interface')
				: NULL;

		$group_eth = $form->group(html::image(array
		(
			'src' => '/media/images/icons/ifaces/ethernet.png')
		) . ' ' . __('Ethernet interfaces'));
		
		$group_wireless = $form->group(html::image(array
		(
			'src' => '/media/images/icons/ifaces/wireless.png')
		) . ' ' . __('Wireless interfaces'));
		
		$group_port = $form->group(html::image(array
		(
			'src' => '/media/images/icons/ifaces/port.png')
		) . ' ' . __('Ports'));
		
		$group_internal = $form->group(html::image(array
		(
			'src' => '/media/images/icons/ifaces/internal.png')
		) . ' ' . __('Internal interfaces'));

		// The rows of those four groups come from the chosen device template.
		// views/js/devices_add.php builds them in the browser, which is why
		// they arrived empty in the new frontend and a device could only be
		// created without a single interface (JS-05). The template is known
		// here, so they are built here instead; picking a template submits
		// the form back to this action, which rebuilds them rather than
		// saving (see the submit_on_change guard below).
		$first_ip_row = $this->create_iface_rows(array
		(
			Iface_Model::TYPE_ETHERNET	=> $group_eth,
			Iface_Model::TYPE_WIRELESS	=> $group_wireless,
			Iface_Model::TYPE_PORT		=> $group_port,
			Iface_Model::TYPE_INTERNAL	=> $group_internal
		), $selected_template_id, isset($cr_model) ? $cr_model : NULL,
				isset($selected) ? $selected : NULL,
				$this->input->post('device_name') !== NULL
						? $this->input->post('device_name') : $device_name,
				$group_main);

		// An empty class is filled in with the one the subnet of the first
		// address gives a member, and follows that subnet until it is
		// changed by hand.
		if (isset($speed_class_all) && $first_ip_row !== NULL)
		{
			$speed_class_all->derive_value(array
			(
				'from'			=> 'subnet[' . $first_ip_row . ']',
				'map'			=> array_filter(ORM::factory('subnet')->select_list(
						'id', 'regular_member_speed_class_id'
				)),
				'keep_edited'	=> TRUE,
				'on_arrival'	=> TRUE
			));
		}

		// Shown as they always were, unless create_iface_rows() folded them.
		foreach (array($group_eth, $group_wireless, $group_port,
				$group_internal) as $group)
		{
			$group->visible(TRUE);
		}

		// submit button
		$form->submit('Confirm');
		
		$default_filter_user = User_Model::ASSOCIATION;
		
		// count of users devices
		if ($um->id)
		{
			if ($um->devices->count())
			{
				$default_filter_user = $um->id;
			}
		}
		
		// A submit that only came from picking a template is not a save: the
		// form has just been rebuilt around the new one and is handed back
		// with whatever was already filled in (JS-05).
		$is_rebuild = (bool) $this->input->post('rebuild_on_change');

		// validates form and saves data 
		if(!$is_rebuild && $form->validate())
		{
			$form_data = $form->as_array();
			$dm = new Device_Model();

			// the rows whose existing link the save leaves as it is
			$keep_link = $this->check_connected_ifaces();

			$update_allowed_params = array();
			$expired_subnets = array(); // #465
			
			// gets number of maximum of acceptable repeating of operation
			// after reaching of deadlock and time of waiting between
			// other attempt to make transaction (#254)
			$transaction_attempt_counter = 0;
			$max_attempts = max(1, abs(Settings::get('db_trans_deadlock_repeats_count')));
			$timeout = abs(Settings::get('db_trans_deadlock_repeats_timeout'));
			
			// try to delete
			while (TRUE)
			{
				try
				{
					$dm->transaction_start();
					$subnet_warnings = array();

					// device //////////////////////////////////////////////////////
					$device = new Device_Model();
					$device->user_id = $form_data['user_id'];

					if (!isset($user_id))
					{
						$um = new User_Model($device->user_id);
					}

					if (empty($form_data['device_name']))
					{
						$device->name = $um->login.'_'.$types[$form_data['device_type']];
					}
					else 
					{
						$device->name = $form_data['device_name'];
					}

					$device_template = new Device_template_Model($form_data['device_template_id']);

					if ($device_template && $device_template->id)
					{
						$device->trade_name = $device_template->name;
					}

					$device->type = $form_data['device_type'];
					$device->PPPoE_logging_in = $form_data['PPPoE_logging_in'];

					if ($this->acl_check_new('Devices_Controller', 'login'))
					{
						$device->login = $form_data['login'];
					}

					if ($this->acl_check_new('Devices_Controller', 'password'))
					{
						$device->password = $form_data['login_password'];
					}

					if (Settings::get('finance_enabled'))
					{
						$device->price = $form_data['price'];	
						$device->payment_rate = $form_data['payment_rate'];
						$device->buy_date = date('Y-m-d', $form_data['buy_date']);	
					}

					$device->comment = html::purify($group_device_details->device_comment->value);

					// address point ///////////////////////////////////////////////////

					$device->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
					$device->save_throwable();

					// device engineer ////////////////////////////////////////////

					$device_engineer = new Device_engineer_Model();
					$device_engineer->device_id = $device->id;
					$device_engineer->user_id = $form_data['first_engineer_id'];
					$device_engineer->save_throwable();

					// ifaces //////////////////////////////////////////////////////

					$update_allowed_params = array();// reset
					$post_use = isset($_POST['use']) ? $_POST['use'] : array();
					$speed_classes_by_subnet = NULL;

					foreach ($post_use as $i => $v)
					{
						// skip not used
						if ($v != 1)
						{
							continue;
						}
						// save iface
						$im = new Iface_Model();
						$im->device_id = $device->id;
						$im->name = htmlspecialchars($_POST['name'][$i]);
						$im->comment = htmlspecialchars($_POST['comment'][$i]);
						$im->type = intval($_POST['type'][$i]);

						if ($im->type == Iface_Model::TYPE_PORT)
						{
							$im->number = intval($_POST['number'][$i]);
							$im->port_mode = intval($_POST['port_mode'][$i]);
						}
						else
						{
							$im->mac = htmlspecialchars($_POST['mac'][$i]);
						}

						if ($im->type == Iface_Model::TYPE_WIRELESS)
						{
							$im->wireless_antenna = intval($_POST['wireless_antenna'][$i]);
							$im->wireless_antenna_gain = intval($_POST['wireless_antenna_gain'][$i]);
							$im->wireless_antenna_azimuth = intval($_POST['wireless_antenna_azimuth'][$i]);
							$im->wireless_mode = intval($_POST['wireless_mode'][$i]);
						}

						// can autosave?
						$autosave_may = TRUE;
						$connected_device = NULL;

						if (isset($_POST['connected_iface'][$i]))
						{
							// restrict blank fields
							if (!(Iface_Model::type_has_ip_address($im->type) &&
								Iface_Model::type_has_mac_address($im->type) &&
								empty($im->mac) && (
										!isset($_POST['ip'][$i]) ||
										empty($_POST['ip'][$i]) ||
										!valid::ip_address($_POST['ip'][$i])
								)))
							{
								// connected iface
								$im_connect_to = new Iface_Model(intval($_POST['connected_iface'][$i]));

								// save link
								if (Iface_Model::type_has_link($im->type) &&
									$im_connect_to && $im_connect_to->id)
								{
									// disable autosave
									$autosave_may = FALSE;

									$roaming = new Link_Model();
									$link_id = $this->builds_generated_rows()
											? $im_connect_to->link_id
											: $_POST['link_id'][$i];
									$roaming_id = $roaming->get_roaming();
									$roaming = $roaming->find($roaming_id);
									$name = $_POST['link_name'][$i];
									$medium = $_POST['medium'][$i];

									// don not connect to roaming
									if ($link_id == $roaming_id)
									{
										$link_id = NULL;
										// fix name
										if (trim($name) == trim($roaming->name))
										{
											if ($im->type == Iface_Model::TYPE_WIRELESS)
											{
												$name = __('air') . ' ';
											}
											else
											{
												$name = __('cable') . ' ';
											}

											if ($im_connect_to->type == Iface_Model::TYPE_WIRELESS &&
												$im_connect_to->wireless_mode == Iface_Model::WIRELESS_MODE_AP)
											{
												$name .= $im_connect_to->device->name;
												$name .= ' - ' . $device->name;
											}
											else
											{
												$name .= $device->name . ' - ';
												$name .= $im_connect_to->device->name;
											}

											// fix medium
											if ($medium == Link_Model::MEDIUM_ROAMING)
											{
												if ($im->type == Iface_Model::TYPE_WIRELESS)
												{
													$medium = Link_Model::MEDIUM_AIR;
												}
												else
												{
													$medium = Link_Model::MEDIUM_CABLE;
												}
											}
										}
									}

									$lm = new Link_Model($link_id);

									if (!$lm->id || (empty($keep_link[$i]) && (
											!$this->builds_generated_rows() ||
											!empty($_POST['edit_link'][$i]))))
									{
										$lm->name = htmlspecialchars($name);
										$lm->medium = intval($medium);
										$lm->comment = htmlspecialchars($_POST['link_comment'][$i]);
										$lm->bitrate = network::str2bytes($_POST['bitrate'][$i]);
										$lm->duplex = ($_POST['duplex'][$i] == 1);

										if ($im->type == Iface_Model::TYPE_WIRELESS)
										{
											$lm->wireless_ssid = htmlspecialchars($_POST['wireless_ssid'][$i]);
											$lm->wireless_norm = intval($_POST['wireless_norm'][$i]);
											$lm->wireless_frequency = intval($_POST['wireless_frequency'][$i]);
											$lm->wireless_channel = intval($_POST['wireless_channel'][$i]);
											$lm->wireless_channel_width = intval($_POST['wireless_channel_width'][$i]);
											$lm->wireless_polarization = intval($_POST['wireless_polarization'][$i]);
										}

										$lm->save_throwable();
									}

									// restrict count of connected devices to link
									$max = Link_Model::get_max_ifaces_count($im->type);

									if ($lm->id != $roaming_id &&
										$max <= 2) // delete connected (port, eth)
									{
										foreach ($lm->ifaces as $i_del)
										{
											$i_del->link_id = null;
											$i_del->save_throwable();
										}
									}

									$im->link_id = $lm->id;
									$im_connect_to->link_id = $lm->id;
									$im_connect_to->save_throwable();
									$connected_device = $im_connect_to->device;
								}
							}
						}

						// autosave (add) link
						if (isset($_POST['link_autosave'][$i]) &&
							$_POST['link_autosave'][$i] && $autosave_may)
						{
							$lm = new Link_Model();
							$lm->name = htmlspecialchars($_POST['link_name'][$i]);
							$lm->medium = intval($_POST['medium'][$i]);
							$lm->comment = htmlspecialchars($_POST['link_comment'][$i]);
							$lm->bitrate = network::str2bytes($_POST['bitrate'][$i]);
							$lm->duplex = ($_POST['duplex'][$i] == 1);

							if ($im->type == Iface_Model::TYPE_WIRELESS)
							{
								$lm->wireless_ssid = htmlspecialchars($_POST['wireless_ssid'][$i]);
								$lm->wireless_norm = intval($_POST['wireless_norm'][$i]);
								$lm->wireless_frequency = intval($_POST['wireless_frequency'][$i]);
								$lm->wireless_channel = intval($_POST['wireless_channel'][$i]);
								$lm->wireless_channel_width = intval($_POST['wireless_channel_width'][$i]);
								$lm->wireless_polarization = intval($_POST['wireless_polarization'][$i]);
							}

							$lm->save_throwable();
							$im->link_id = $lm->id;
						}

						$im->save_throwable();

						if (isset($_POST['ip'][$i]) && valid::ip_address($_POST['ip'][$i]))
						{
							$subnet_id = intval($_POST['subnet'][$i]);

							$gateway = ($_POST['gateway'][$i] == 1);

							// ip address is gatewayof subnet
							if ($gateway)
							{
								$subnet = new Subnet_Model($subnet_id);

								$gateway = $subnet->get_gateway();

								// subnet has already have gateway
								if ($gateway && $gateway->id)
									throw new Exception(__('Error').': '.__('Subnet has already have gateway'));
							}

							// save IP address
							$ipm = new Ip_address_Model();
							$ipm->iface_id = $im->id;
							$ipm->subnet_id = $subnet_id;
							$ipm->member_id = NULL;
							$ipm->ip_address = htmlspecialchars($_POST['ip'][$i]);
							$ipm->dhcp = ($_POST['dhcp'][$i] == 1);
							$ipm->gateway = $gateway;
							$ipm->service = ($_POST['service'][$i] == 1);
							// The new frontend sets the speed of every address
							// at once, and leaves the class to the subnet the
							// way views/js/devices_add.php fills it in per
							// address: the subnet's class for the owner.
							if ($this->builds_generated_rows())
							{
								if ($speed_classes_by_subnet === NULL)
								{
									$speed_classes_by_subnet = self::subnet_speed_classes(
											$device->user_id
									);
								}

								$speed_group_id = $this->input->post('speed_group_all');
								$speed_class_id = $this->input->post('speed_class_all');

								if (!$speed_class_id &&
									isset($speed_classes_by_subnet[$subnet_id]))
								{
									$speed_class_id = $speed_classes_by_subnet[$subnet_id];
								}
							}
							else
							{
								$speed_group_id = $_POST['speed_group'][$i];
								$speed_class_id = $_POST['speed_class'][$i];
							}

							$ipm->speed_group_id = $speed_group_id ? $speed_group_id : NULL;
							$ipm->speed_class_id = $speed_class_id ? $speed_class_id : NULL;
							$ipm->save_throwable();

							$device->set_service_ip_address($_POST['service'][$i] ? $ipm->id : NULL);

							if ($connected_device && $connected_device->id)
							{
								$connected_subnets = array();

								foreach ($connected_device->ifaces as $connected_iface)
								{
									foreach ($connected_iface->ip_addresses as $connected_ip)
									{
										$connected_subnets[] = $connected_ip->subnet_id;
									}
								}

								if (count($connected_subnets) &&
									!in_array($ipm->subnet_id, $connected_subnets))
								{
									$subnet_warnings[] = array
									(
										$ipm->ip_address, $connected_device->name
									);
								}
							}

							// expired subnet
							$expired_subnets[] = $ipm->subnet_id;
							// allowed subnet to added IP
							$update_allowed_params[] = array
							(
								'member_id' => $device->user->member_id,
								'to_enable' => array($ipm->subnet_id)
							);
						}
					}
					
					// Autobackup settings
					if($this->acl_check_new('Devices_Controller', 'password') && $this->acl_check_new('Devices_Controller', 'login') &&
						$autoconfig_enabled && $form_data['autobackup_enabled'])
					{
						$device->autobackup_type = $form_data['config_type'];
						
						if(!$autoconfig->is_device_valid($device))
						{
							if(!$device->login || !$device->password)
							{
								status::warning(__('Autoconfig backup was not enabled.') . " " . __("Missing username or password."));
							}
							else if(!$device->get_service_ip_address())
							{
								status::warning(__('Autoconfig backup was not enabled.') . " " . __("Missing ip address."));
							}
							else
							{
								status::warning(__('Autoconfig backup was not enabled.'));
							}

							$device->autobackup_type = NULL;
						}
						else
						{
							$autoconfig->add_device($device);
						}

						$device->save_throwable();
					}

					// connection request //////////////////////////////////////////

					if (isset($cr_model))
					{
						// change connection request
						$cr_model->state = Connection_request_Model::STATE_APPROVED;
						$cr_model->decided_user_id = $this->user_id;
						$cr_model->device_id = $device->id;
						$cr_model->decided_at = date('Y-m-d H:i:s');
						$cr_model->save_throwable();
					}

					// change connected from if member is applicant and if 
					// he is not connected yet
					if ($device->user->member->type == Member_Model::TYPE_APPLICANT && (
							empty($device->user->member->applicant_connected_from) ||
							$device->user->member->applicant_connected_from == '0000-00-00'
						))
					{
						// connected from now
						$device->user->member->applicant_connected_from = date('Y-m-d');
						$device->user->member->save_throwable();
					}

					// expired subnets (#465)
					ORM::factory('subnet')->set_expired_subnets($expired_subnets);

					// connection request - notice /////////////////////////////////

					// only if request made by owner of device and ovner not
					// decided the request by him self
					if (module::e('notification') && isset($cr_model) &&
						$cr_model->member_id == $cr_model->added_user->member_id &&
						$cr_model->member_id != $this->member_id)
					{
						// create comment for user
						$link = html::anchor_html('devices/show/' . $cr_model->device_id,
												$cr_model->device->name);
						$comment = '<table>'
									. '<tr><th>' . __('Approved by') . ':</th>'
									. '<td>' . $cr_model->decided_user->get_full_name() . '</td></tr>'
									. '<tr><th>' . __('Date') . ':</th>'
									. '<td>' . $cr_model->decided_at . '</td></tr>'
									. '<tr><th>' . __('Device') . ':</th>'
									. '<td>' . $link . '</td></tr>'
									. '</table>';

						// trigger notice for member
						Message_Model::activate_special_notice(
								Message_Model::CONNECTION_REQUEST_APPROVE,
								$cr_model->member_id, $this->session->get('user_id'),
								Notifications_Controller::ACTIVATE,
								Notifications_Controller::KEEP, $comment
						);
					}

					// saves active links
					if ($form_data['active_links'])
					{
						$active_links = $form_data['active_links'];

						foreach ($active_links AS $al)
						{
							$device_active_links_model->map_devices_to_active_link(array($device->id), $al);
						}
					}

					// done ////////////////////////////////////////////////////
					$dm->transaction_commit();

					// Update allowed subnets after transaction is successfully commited
					$error_added = TRUE; // throw error?

					foreach ($update_allowed_params as $params)
					{
						try
						{
							Allowed_subnets_Controller::update_enabled(
									$params['member_id'], $params['to_enable'],
									array(), array(), $error_added
							);
						}
						catch (Exception $e)
						{
							$error_added = FALSE;
							status::warning('Error - cannot update allowed subnets of member.');
						}
					}

					if (isset($cr_model))
					{
						status::success('Connection request has been succesfully approved.');
					}
					else
					{
						status::success('Device has been successfully saved.');
					}

					foreach ($subnet_warnings as $warning)
					{
						status::warning(
								'Subnet of IP address %s is not among the subnets of the connected device %s.',
								TRUE, $warning
						);
					}

					$this->redirect_json_aware('devices/show/'.$device->id);
				}
				catch (Exception $e) // failed => rollback and wait 100ms before next attempt
				{
					$dm->transaction_rollback();

					if (++$transaction_attempt_counter >= $max_attempts) // this was last attempt?
					{
						Log::add_exception($e);
						status::error('Device has not been successfully saved.', $e);
						break;
					}

					usleep($timeout);
				}
			}
		}
		
		if (isset($user_id))
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/' . $um->member->id,
							$um->member,
							$this->acl_check_view('Members_Controller', 'members', $um->member->id))
					->enable_translation()
					->link('users/show_by_member/' . $um->member_id, 'Users',
							$this->acl_check_view('Users_Controller', 'users', $um->member_id))
					->disable_translation()
					->link('users/show/' . $um->id, 
							$um->name . ' ' . $um->surname . ' (' . $um->login . ')',
							$this->acl_check_view('Users_Controller', 'users', $um->member_id))
					->enable_translation()
					->link('devices/show_by_user/' . $um->id, 'Devices',
							$this->acl_check_view('Devices_Controller', 'devices', $um->member_id))
					->text('Add new whole device');
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('devices/show_all', 'Devices',
							$this->acl_check_view('Devices_Controller','devices'))
					->text('Add new whole device');
		}
		
		$view = new View('main');
		$view->title = __('Add new whole device');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('devices/add');
		$view->content->form = $form->html();
		$view->content->headline = __('Add new whole device');
		$view->content->yes_no_option = arr::rbool();
		$view->content->port_modes = $port_modes;
		$view->content->wireless_modes = $arr_wireless_modes;
		$view->content->wireless_antennas = $arr_wireless_antennas;
		$view->content->norms = $arr_wireless_norms;
		$view->content->polarizations = $arr_wireless_polarizations;
		$view->content->bit_units = $arr_unit;
		$view->content->eth_mediums = $eth_mediums;
		$view->content->wl_mediums = $wl_mediums;
		$view->content->port_mediums = $port_mediums;
		$view->content->speed_groups = $speed_groups;
		$view->content->speed_classes = $speed_classes;
		$view->content->filter = self::device_filter_form($default_filter_user);
		$view->render(TRUE);
	} // end of function add

	/**
	 * Function adds simple device without any interfaces, IP addresses ...
	 * 
	 * @author David Raška
	 * @param int $user_id
	 */
	public function add_simple($user_id = null)
	{
		if (!$this->acl_check_new('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}
		
		$selected_engineer = $this->session->get('user_id');
		
		if (isset($user_id))
		{
			$um = new User_Model($user_id);
			
			if (!$um->id)
			{
				Controller::error(RECORD);
			}
			
			$selected = $um->id;
			
			$found_engineer = ORM::factory('device_engineer')->get_engineer_of_user($um->id);
			
			if ($found_engineer)
			{
				$selected_engineer = $found_engineer->id;
			}
		}
		else
		{
			$um = new User_Model();
			$selected = 0;
		}
		
		$arr_users = array
		(
			NULL => '----- '.__('select user').' -----'
		) + $um->select_list_grouped();
		
		// enum types for device
		$enum_type_model = new Enum_type_Model();
		$types = $enum_type_model->get_values(Enum_type_Model::DEVICE_TYPE_ID);
		$types[NULL] = '----- '.__('select type').' -----';
		asort($types);
		
		// list of engineers
		$engineers_searchable = FALSE;

		if ($this->acl_check_edit('Devices_Controller', 'engineer'))
		{
			$arr_engineers = $um->select_list_grouped();
			$engineers_searchable = TRUE;
		}
		else
		{
			$engineer = new User_Model($this->session->get('user_id'));
			$arr_engineers[$engineer->id] = $engineer->get_full_name_with_login();
		}
		
		// forge form
		$form = new Forge('devices/add_simple');
		
		$form->set_attr('id', 'device_add_form');
		
		$group_device = $form->group('Device');
		
		$group_device->input('device_name')
				->value(($user_id) ? $um->surname : '')
				->rules('required|length[2,200]')
				->style('width: 520px');
				
		$group_device->input('trade_name')
				->style('width: 520px');
		
		$group_device->dropdown('user_id')
				->label('User')
				->rules('required')
				->options(whisper::from_list($arr_users, $selected))
				->selected($selected)
				->search_options(
						'json/device_owner_options', 2,
						__('Search user by name or login')
				)
				->style('width: 200px');
		
		$group_device->dropdown('device_type')
				->options($types)
				->rules('required')
				->style('width: 200px');
		
		$group_device_details = $form->group('Device detail')->visible(FALSE);
		
		$group_device_details->dropdown('PPPoE_logging_in')
				->label('PPPoE')
				->options(arr::rbool());
		
		if ($this->acl_check_new('Devices_Controller', 'login'))
		{
			$group_device_details->input('login')
					->label('Username')
					->rules('length[0,30]')
					->autocomplete('json/device_login');
		}
		
		if ($this->acl_check_new('Devices_Controller', 'password'))
		{
			$group_device_details->input('login_password')
					->label('Password')
					->rules('length[0,30]')
					->autocomplete('json/device_password');
		}
		
		$engineer_dropdown = $group_device_details->dropdown('first_engineer_id')
				->label('Engineer')
				->options($engineers_searchable
						? whisper::from_list($arr_engineers, $selected_engineer)
						: $arr_engineers)
				->rules('required')
				->selected($selected_engineer)
				->style('width: 200px');

		if ($engineers_searchable)
		{
			$engineer_dropdown->search_options(
					'json/device_engineer_user_options', 2,
					__('Search user by name or login')
			);
		}
		
		$group_device_details->html_textarea('device_comment')
				->mode('simple')
				->label('Comment');
		
		$group_payment = $form->group('Device repayments')->visible(FALSE);
		
		$group_payment->input('price')
				->rules('valid_numeric');
		
		$group_payment->input('payment_rate')
				->label('Monthly payment rate')
				->rules('valid_numeric')
				->callback(array($this, 'valid_repayment'));
		
		$group_payment->date('buy_date')
				->label('Buy date')
				->years(date('Y')-100, date('Y'));
		
		$group_address = $form->group('Address');
		
		if (!empty($user_id))
		{
			$group_address->visible(!$um->id);
		}
		
		Address_points_Controller::create_address_point_form($group_address, $um->member->address_point);
		
		$form->submit('Send');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			$dm = new Device_Model();
		
			try
			{
				$dm->transaction_start();
				
				$dm->user_id = $form_data['user_id'];
				$dm->name = $form_data['device_name'];
				$dm->type = $form_data['device_type'];
				$dm->trade_name = $form_data['trade_name'];
				$dm->PPPoE_logging_in = $form_data['PPPoE_logging_in'];

				if ($this->acl_check_new('Devices_Controller', 'login'))
				{
					$dm->login = $form_data['login'];
				}

				if ($this->acl_check_new('Devices_Controller', 'password'))
				{
					$dm->password = $form_data['login_password'];
				}

				$dm->comment = html::purify($group_device_details->device_comment->value);
				$dm->price = $form_data['price'];
				$dm->payment_rate = $form_data['payment_rate'];
				$dm->buy_date = date('Y-m-d', $form_data['buy_date']);

				$dm->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
				$dm->save_throwable();

				unset($form_data);

				$dm->transaction_commit();

				$this->redirect('devices/show/', $dm->id);
			}
			catch (Exception $e)
			{
				$dm->transaction_rollback();
				Log::add_exception($e);
			}
		}
		
		if (isset($user_id))
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/' . $um->member->id,
							$um->member,
							$this->acl_check_view('Members_Controller', 'members', $um->member->id))
					->enable_translation()
					->link('users/show_by_member/' . $um->member_id, 'Users',
							$this->acl_check_view('Users_Controller', 'users', $um->member_id))
					->disable_translation()
					->link('users/show/' . $um->id, 
							$um->name . ' ' . $um->surname . ' (' . $um->login . ')',
							$this->acl_check_view('Users_Controller', 'users', $um->member_id))
					->enable_translation()
					->link('devices/show_by_user/' . $um->id, 'Devices',
							$this->acl_check_view('Devices_Controller', 'devices', $um->member_id))
					->text('Add new whole device');
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('devices/show_all', 'Devices',
							$this->acl_check_view('Devices_Controller','devices'))
					->text('Add new whole device');
		}

		$headline = __('Add new device');

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = $headline;
		$view->render(TRUE);
	}
	
	/**
	 * Help redirect for approving of connection request
	 * 
	 * @param integer $connection_request_id
	 */
	public function add_from_connection_request($connection_request_id = NULL)
	{
		$connection_request = new Connection_request_Model($connection_request_id);
		
		if (!$connection_request || !$connection_request->id)
		{
			Controller::error(RECORD);
		}
		
		$uid = ORM::factory('member')->get_main_user($connection_request->member_id);
		
		// redirect
		status::info('Add device for acception of connection request.');
		url::redirect('devices/add/' . $uid . '/' . $connection_request->id);
	}
        
	/**
	 * Function edits device.
	 * 	
	 * @param integer $device_id
	 */
	public function edit($device_id = null)
	{
		if (!isset($device_id) || !is_numeric($device_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$device	= new Device_Model($device_id);
		
		if ($device->id == 0)
		{
			Controller::error(RECORD);
		}
		
		$member_id = $device->user->member_id;
		
		if (!$this->acl_check_edit('Devices_Controller', 'devices', $member_id))
		{
			Controller::error(ACCESS);
		}

		// gps
		$gpsx = '';
		$gpsy = '';
		
		if ($device->address_point->gps != NULL)
		{
		    $gps_result = $device->address_point->get_gps_coordinates();

		    if (!empty($gps_result))
		    {
				$gpsx = gps::real2degrees($gps_result->gpsx, false);
				$gpsy = gps::real2degrees($gps_result->gpsy, false);
		    }
		}

		// Autoconfig
		$autoconfig = new Device_autobackup();
		$autoconfig_enabled = Settings::get('device_autobackup_enabled') && $autoconfig->is_connected();
		
		// users
		$arr_users = array();

		if (!whisper::searches())
		{
			$arr_users = array
			(
				NULL => '----- '.__('select user').' -----'
			) + ORM::factory('user')->select_list_grouped();
		}
		else if ($device->user_id && $device->user->id)
		{
			$arr_users[$device->user_id] = trim(
				$device->user->surname.' '.$device->user->name
			).' ('.$device->user->login.')';
		}
		
		// types
		$arr_types = ORM::factory('enum_type')->get_values(Enum_type_Model::DEVICE_TYPE_ID);
		
		// Device active links
		$device_active_links_model = new Device_active_link_Model();
		
		$all_active_links = $device_active_links_model->get_all_active_links();
		
		$device_active_links = $device_active_links_model->get_device_active_links($device_id);
		
		$active_links = array();
		
		foreach($all_active_links AS $active_link)
		{
			if (!$active_link->name)
				$active_links[$active_link->id] = $active_link->title;
			else
				$active_links[$active_link->id] = $active_link->name.' ('.$active_link->title.')';
		}
		
		$selected_active_links = array();
		
		foreach ($device_active_links as $active_link)
		{
			$selected_active_links[] = $active_link->id;
		}
		
		// form
		$form = new Forge('devices/edit/' . $device_id);
		
		$group_device = $form->group('Basic data', 'group span_full');
		
		$group_device->input('device_name')
				->label('Device name')
				->rules('length[2,200]')
				->value($device->name)
				->style('width: 520px');
		
		$group_device->dropdown('user_id')
				->label('User')
				->options($arr_users)
				->rules('required')
				->selected($device->user_id)
				->style('width: 200px')
				->search_options('json/device_owner_options', 2, __('Search user by name or login'))
				// see devices/add - the same offer on the same change (JS-16).
				->selection_effect(self::owner_address_effect())
				->filter_button('users');
		
		$group_device->dropdown('type')
				->label('Type')
				->options($arr_types)
				->rules('required')
				->selected($device->type)
				->style('width: 200px');
		
		$group_device_details = $form->group('Device detail', 'group span_full');
		
		$group_device_details->input('trade_name')
				->label('Trade name')
				->rules('length[1,200]')
				->value($device->trade_name)
				->autocomplete('json/device_trade_name');
		
		$group_device_details->dropdown('PPPoE_logging_in')
				->label('PPPoE')
				->options(arr::rbool())
				->selected($device->PPPoE_logging_in);
		
		if ($this->acl_check_edit('Devices_Controller', 'login'))
		{
			$group_device_details->input('login')
					->label('Username')
					->rules('length[0,30]')
					->value($device->login)
					->autocomplete('json/device_login');
		}
		
		if ($this->acl_check_edit('Devices_Controller', 'password'))
		{
			$group_device_details->input('login_password')
					->label('Password')
					->rules('length[0,30]')
					->value($device->password)
					->autocomplete('json/device_password');
		}

		if($this->acl_check_edit('Devices_Controller', 'password') && $this->acl_check_edit('Devices_Controller', 'login') &&
			$autoconfig_enabled)
		{
			$group_device_details->checkbox('autobackup_enabled')
				->label('Enable autobackup')
				->check_requires(self::autobackup_requirement())
				->checked($device->autobackup_type ? True : False);

			// Set autobackup types
			$autobackup_types = $autoconfig->get_types(TRUE);

			// see devices/add - the same pair (JS-16).
			$group_device_details->dropdown('config_type')
				->label('Choose autobackup type')
				->options($autobackup_types)
				->selected($device->autobackup_type)
				->visible_if(array(
						'field' => 'autobackup_enabled',
						'equals' => 1
				));
		}
		
		$group_device_details->html_textarea('comment')
				->mode('simple')
				->label('Comment')
				->value($device->comment);
		
		$group_device_details->dropdown('active_links[]')
				->label('Device active links')
				->options($active_links)
				->selected($selected_active_links)
				->multiple('multiple')
				->size(10);
		
		
		if (Settings::get('finance_enabled'))
		{
			$group_payment = $form->group('Device repayments', 'group span_full')->visible($device->price > 0);

			$group_payment->input('price')
					->rules('valid_numeric')
					->value($device->price ? $device->price : '');

			$group_payment->input('payment_rate')
					->label('Monthly payment rate')
					->rules('valid_numeric')
					->value($device->payment_rate ? $device->payment_rate : '')
					->callback(array($this, 'valid_repayment'));

			$group_payment->date('buy_date')
					->label('Buy date')
					->years(date('Y')-100, date('Y'))
					->value(strtotime($device->buy_date ?? ""));
		}
		
		$group_address = $form->group('Address', 'group span_full');

		Address_points_Controller::create_address_point_form($group_address, $device->address_point);
		
		$form->submit('Edit');
		
		// validation
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$device->transaction_start();

				$old_member_id = $device->user->member_id;
				
				$user = new User_Model($form_data['user_id']);
				
				$device->user_id = $form_data['user_id'];
				$device->name = $form_data['device_name'];
				$device->type = $form_data['type'];
				$device->trade_name = $form_data['trade_name'];
				$device->PPPoE_logging_in = $form_data['PPPoE_logging_in'];

				if ($this->acl_check_new('Devices_Controller', 'login'))
				{
					$device->login = $form_data['login'];
				}

				if ($this->acl_check_new('Devices_Controller', 'password'))
				{
					$device->password = $form_data['login_password'];
				}

				$device->comment = html::purify($group_device_details->comment->value);

				if (Settings::get('finance_enabled'))
				{
					$device_payment_changed = FALSE;

					if ($device->price != $form_data['price'] || 
						$device->payment_rate != $form_data['payment_rate'] || 
						$device->buy_date != date('Y-m-d', $form_data['buy_date']))
					{
						$device_payment_changed = TRUE;
					}

					$device->price = $form_data['price'];
					$device->payment_rate = $form_data['payment_rate'];
					$device->buy_date = date('Y-m-d', $form_data['buy_date']);
				}

				$address_point_id = Address_points_Controller::get_address_point_from_form($form_data);

				Address_point_Model::update_address_point($device, $address_point_id);

				// Autobackup settings
				if($this->acl_check_edit('Devices_Controller', 'password') && $this->acl_check_edit('Devices_Controller', 'login') &&
				$autoconfig_enabled)
				{
					if($form_data['autobackup_enabled'])
					{
						$device->autobackup_type = $form_data['config_type'];
						
						if(!$autoconfig->is_device_valid($device))
						{
							if(!$device->login || !$device->password)
							{
								status::warning(__('Autoconfig backup was not enabled.') . " " . __("Missing username or password."));
							}
							else if(!$device->get_service_ip_address())
							{
								status::warning(__('Autoconfig backup was not enabled.') . " " . __("Missing ip address."));
							}
							else
							{
								status::warning(__('Autoconfig backup was not enabled.'));
							}

							$device->autobackup_type = NULL;
						}
						else
						{
							$autoconfig->add_device($device);
						}
					}
					else
					{
						$device->autobackup_type = NULL;
						$device->autobackup_state = NULL;
					}
					
					$device->save_throwable();
				}
				
				$device->save_throwable();

				// member changed
				if ($user->member_id != $old_member_id)
				{
					$ip_address_model = new Ip_address_Model();
					$ip_addresses = $ip_address_model->get_ip_addresses_of_device($device_id);

					foreach ($ip_addresses as $ip_address)
					{
						// ip address was the only one of this member
						// from this subnet -> deletes subnet from allowed subnets of member
						if (!$ip_address_model->count_all_ip_addresses_by_member_and_subnet(
								$old_member_id, $ip_address->subnet_id
							))
						{
							Allowed_subnets_Controller::update_enabled(
								$old_member_id, NULL, NULL, array($ip_address->subnet_id)
							);
						}

						Allowed_subnets_Controller::update_enabled(
							$user->member_id, array($ip_address->subnet_id)
						);
					}
					
					// change connected from if owner has changed to an applicant 
					// and if he is not connected yet
					if ($user->member->type == Member_Model::TYPE_APPLICANT && (
							empty($user->member->applicant_connected_from) ||
							$user->member->applicant_connected_from == '0000-00-00'
						))
					{
						// connected from now
						$user->member->applicant_connected_from = date('Y-m-d');
						$user->member->save_throwable();
					}
				}

				// device's payment has been changed
				if (Settings::get('finance_enabled') && $device_payment_changed)
				{
					Accounts_Controller::recalculate_device_fees(
						$user->member->get_credit_account()->id
					);
				}

				// update device active links
				$device_active_links_model->unmap_device_from_active_links($device_id);
				$device_active_links_model->map_device_to_active_links($device_id, $form_data['active_links']);

				unset($form_data);

				$device->transaction_commit();
				status::success('Device has been successfully updated.');
				$previous_uri = Path::instance()->previous();
				$this->redirect_plain_for_legacy($previous_uri ? $previous_uri : 'devices/show/'.$device_id);
			}
			catch (Exception $e)
			{
				$device->transaction_rollback();
				Log::add_exception($e);
				status::error('Device has not been updated.', $e);
			}
		} // end of validation
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Edit device');
		
		// view
		$view = new View('main');
		$view->title = __('Edit device');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = __('Edit device').': '.$device->name;
		$view->render(TRUE);
	} // end of function edit
		
	/**
	 * Deletes device including all its interfaces and ip adresses, etc. (using FK)
	 * 
	 * @author Ondrej Fibich
	 * @param integer $device_id
	 */
	public function delete($device_id = null)
	{
		if (!isset($device_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$device = new Device_Model($device_id);
		
		if (!$device->id)
		{
			Controller::error(RECORD);
		}
		
		$mid = $device->user->member_id;
		
		if (!$this->acl_check_delete('Devices_Controller', 'devices', $mid))
		{
			Controller::error(ACCESS);
		}
		
		$linkback = Path::instance()->previous();

		if (url::slice(url_lang::uri($linkback), 1, 1) == 'show')
		{
			$linkback = 'devices/show_all';
		}
		
		$all_subnets = ORM::factory('subnet')
			->get_all_unique_subnets_by_device($device->id);
		
		$subnets = array();
		
		foreach ($all_subnets AS $subnet)
		{
			$subnets[] = $subnet->id;
		}
		
		$subnets = array_unique($subnets);

		// expired subnets (#465)
		$expired = array();
		foreach ($device->ifaces as $i)
		{
			foreach ($i->ip_addresses as $ip)
			{
				$expired[] = $ip->subnet_id;
			}
		}

		// gets number of maximum of acceptable repeating of operation
		// after reaching of deadlock and time of waiting between
		// other attempt to make transaction (#254)
		$transaction_attempt_counter = 0;
		$max_attempts = max(1, abs(Settings::get('db_trans_deadlock_repeats_count')));
		$timeout = abs(Settings::get('db_trans_deadlock_repeats_timeout'));
		
		// try to delete
		while (TRUE)
		{
			try // try to make DB transaction
			{
				$device->transaction_start();
				
				// expired subnets (#465)
				ORM::factory('subnet')->set_expired_subnets($expired);
				
				Address_point_Model::update_address_point($device, NULL);
				
				try
				{
					Allowed_subnets_Controller::update_enabled($mid, NULL, NULL, $subnets, TRUE);
				}
				catch (Exception $e)
				{
					throw new Exception('Error - cannot update allowed subnets of member.');
				}
				
				$device->transaction_commit();
				status::success('Device has been successfully deleted.');

				break;
				
			}
			catch (Exception $e) // failed => rollback and wait 100ms before next attempt
			{
				$device->transaction_rollback();
				if (++$transaction_attempt_counter >= $max_attempts) // this was last attempt?
				{
					Log::add_exception($e);
					status::error(__($e->getMessage()), $e);
					break;
				}
				
				usleep($timeout);
			}
		}
		
		$this->redirect($linkback);
	}
	
	/**
	 * Generate export of device
	 * 
	 * @author Michal Kliment
	 * @param type $device_id 
	 */
	public function export($device_id = NULL, $format = '', $output = '', $forced = 0)
	{
		// bad parameter
		if (!$device_id || !is_numeric($device_id))
			Controller::warning(PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// device doesn't exist
		if (!$device->id)
		{
			// user is not logged
			if (!$this->user_id)
			{
				@header('HTTP/1.0 404 Not found');
				die();
			}
			else
			{
				Controller::error(RECORD);
			}
		}
		
		// it is device itself?
		$from_device = $device->is_ip_address_of_device(server::remote_addr());
		
		if ($from_device)
		{	
			// update access time of device
			try
			{
				$device->transaction_start();
				$device->access_time = date('Y-m-d H:i:s');
				$device->save_throwable();
				$device->transaction_commit();
			}
			catch(Exception $e)
			{
				$device->transaction_rollback();
				Log::add_exception($e);
				Log_queue_Model::error(
					'Error in device export: Cannot update access time', $e
				);
			}
		}
		else
		{
			// user is not logged
			if (!$this->user_id)
			{
				// @header('HTTP/1.0 403 Forbidden');
				// die();
			}
			else
			{
				if (!$this->acl_check_view('Devices_Controller', 'export', $device->user->member_id))
					Controller::error(ACCESS);
			}
		}
		
		// definition of formats of export
		$formats = array
		(
			'debian-etc-dhcp-dhcpd'				=> 'Debian /etc/dhcp/dhcpd.conf',
			'debian-etc-kea-kea-dhcp4'			=> 'Debian /etc/kea/kea-dhcp4.conf',
			'debian-etc-network-interfaces'		=> 'Debian /etc/network/interfaces',
			'linux-tc'							=> 'Linux TC',
			'mikrotik-all'						=> 'Mikrotik',
			'mikrotik-ip-dhcp-server'			=> 'Mikrotik /ip dhcp-server',
			'mikrotik-ip-dhcp-server-lease'		=> 'Mikrotik /ip dhcp-server lease',
			'mikrotik-queue-simple'				=> 'Mikrotik /queue simple'
		);
		
		// type of outputs
		$outputs = array
		(
			'text' => __('Text'),
			'file' => __('File')
		);
		
		// format and output is set
		if ($format != '' && $output != '')
		{
			// bad format or output
			if (!isset($formats[$format]) || !isset($outputs[$output]))
				Controller::error(RECORD);
			
			// it is device itself?
			if ($from_device)
			{
				// generating of DHCP server's config
				if (strstr($format, 'dhcp') !== FALSE)
				{
					$subnet_model = new Subnet_Model();
					
					// no forced download and no change (#474)
					if (!$forced && !$subnet_model->is_any_subnet_of_device_expired($device_id))
					{
						/*if (!text::starts_with($format, 'mikrotik'))
						{
							@header('HTTP/1.0 304 Not Modified');
						}
						die();*/
					}
				}
			}
			
			try
			{
				// get full export of device
				$device_export = $device->get_export();
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				Log_queue_Model::error($e->getMessage(), print_r ($device, TRUE));

				if ($from_device)
				{
					if (!text::starts_with($format, 'mikrotik'))
					{
						@header('HTTP/1.0 500 Internal Server Error');
					}
					die();
				}
			}
			
			// it is device itself?
			if ($from_device)
			{
				// generating of DHCP server's config
				if (strstr($format, 'dhcp') !== FALSE)
				{
					// update DHCP expire flag
					$subnet_model->set_expired_subnets_of_device($device_id, 0);
				}
			}

			if ($output == 'file')	
			{
				switch ($format)
				{
					case "mikrotik":
						$ext = '.rsc';
						break;

					default:
						$ext = '';
						break;
				}

				header ("Content-disposition: attachment; filename=".url::title($device->name)."-".$format."-export".$ext);
			}

			$view = new View('device_export_templates/'.$format);
			$view->result = $device_export;
			$view->render(TRUE);
		}
		// form to choose format and output
		else if (!$from_device)
		{
			$title = __('Export of device');
			
			$form = new Forge();

			// format of export
			$form->dropdown('format')
				->rules('required')
				->options(array
				(
					NULL => '----- '.__('Choose format of export').' -----'
				) + $formats);

			// result format - text or file
			$form->dropdown('output')
				->rules('required')
				->label('Download as')
				->options(array
				(
					NULL => '----- '.__('Choose').' -----'
				) + $outputs);

			$form->submit('Export');
			
			// form is validate
			if ($form->validate())
			{	
				$form_data = $form->as_array();

				$this->redirect('devices/export/'.$device_id.'/'.$form_data['format'].'/'.$form_data['output']);
			}
			
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/' . $device->user->member->id,
							$device->user->member,
							$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
					->enable_translation()
					->link('users/show_by_member/' . $device->user->member_id, 'Users',
							$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
					->disable_translation()
					->link('users/show/' . $device->user->id, 
							$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
							$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
					->enable_translation()
					->link('devices/show_by_user/' . $device->user->id, 'Devices',
							$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
					->disable_translation()
					->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
							$device->name,
							$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
					->enable_translation()
					->text('Export of device');
			
			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->form = $form;
			$view->content->headline = $title;
			$view->render(TRUE);
		}
	}

	/**
	 * Shows page for device map
	 * 
	 * @author David Raška
	 * @param type $device_id 
	 */
	public function map($device_id = NULL)
	{		
		$device_model = new Device_Model();
		
		$devices = array
		(
			NULL => '--- ' . __('Select device') . ' ---'
		) + whisper::options($device_model, 'id', 'name', $device_id, 'user_id');
		
		$form = new Forge();
		
		$form->dropdown('device_id')
				->label('Device')
				->options($devices)
				->selected($device_id)
				->search_options(
						'json/device_options', 2,
						__('Search device by name or ID')
				);
		
		// headline
		$headline = __('Device map');
		
		// breadcrumbs navigation
		$device = new Device_Model($device_id);
		
		if (!$device->id)
		{
			if (!$this->acl_check_view('Devices_Controller', 'map'))
					Controller::error(ACCESS);
			
			$breadcrumbs = breadcrumbs::add()
					->link('devices/show_all/', 'Devices',
							$this->acl_check_view('Devices_Controller', 'devices'));
		}
		else
		{
			if (!$this->acl_check_view('Devices_Controller', 'map', $device->user->member_id))
					Controller::error(ACCESS);
			
			$breadcrumbs = breadcrumbs::add()
					->link('devices/show_all/', 'Devices',
							$this->acl_check_view('Devices_Controller', 'devices'))
					->disable_translation()
					->link('devices/show/' . $device_id, $device->name,
							$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
					->enable_translation()
					->text('Map');
		}
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('devices/map');
		$view->content->form = $form->html();
		$view->content->headline = $headline;
		$view->render(TRUE);
	}
	
	/**
	 * Prints array of devices in JSON format
	 * 
	 * @author David Raška
	 */
	public function get_map()
	{
		if (!$this->input->get('from') || $this->input->get('from') == 'null')
			return;
		
		if (!$this->input->get('depth'))
			$depth = 2;
		else
			$depth = intval ($this->input->get('depth'));
		
		$device_id = intval ($this->input->get('from'));
		
		if ($this->input->get('root') != 'true')
		{
			$result = $this->_dependent_device($device_id, $depth+1);
			echo json_encode($result['children']);
		}
		else
		{
			echo json_encode(array($this->_dependent_device($device_id, $depth)));
		}
	}
	
	/**
	 * Return array with device name and its device's children 
	 * or false when $depth <= 0
	 * 
	 * @author Michal Kliment, David Raška
	 * @param int $device_id
	 * @param int $depth
	 * @return array 
	 */
	private function _dependent_device($device_id, $depth)
	{		
		if ($depth <= 0)
			return false;
		
		$device = new Device_Model($device_id);
		
		$result = array
		(
			'data' => $device->name,
			'attr' => array
			(
				'id' => $device->id,
				'rel' => $device->type
			),
			'state' => 'closed',
			'children' => array()
		);
		
		if ($depth == 1)
		{			
			return $result;
		}
		
		$subnets = $device->get_all_dependent_subnets($device->id, FALSE);
		
		$dependent_devices = arr::from_objects($device->get_all_service_devices_of_subnets($subnets), 'name');
		
		$children = array();
		foreach ($dependent_devices as $dependent_device_id => $dependent_device_name)
		{
			$child = $this->_dependent_device($dependent_device_id, $depth-1);
			array_push($children, $child);
		}
		
		$result['children'] = $children;
		$result['state'] = 'open';
		return $result;
	}
	
	/**
	 * Create grids of interfaces and ip addresses of given device.
	 * 
	 * @param Device_Model $device
	 * @return array			Grids
	 * @TODO bridges and special interfaces
	 */
	private function create_device_grids($device, $only_grids = NULL)
	{
		$grids = array();
		$iface_model = new Iface_Model();
		$member_id = $device->user->member_id;
		
		/** IP ADDRESSES ******************************************************/
		
		if (is_null($only_grids) || in_array('ip_addresses', $only_grids))
		{		
			$grids['ip_addresses'] = '';

			if ($this->acl_check_view('Ip_addresses_Controller', 'ip_address', $member_id))
			{
				$ip_address_model = new Ip_address_Model();
				$ips = $ip_address_model->get_ip_addresses_of_device($device->id);

				$grids['ip_addresses'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($ips)
				));

				if ($this->acl_check_new('Ip_addresses_Controller', 'ip_address', $member_id))
				{
					$grids['ip_addresses']->add_new_button(
							'ip_addresses/add/'.$device->id, 'Add new ip address', array
							(
								'title' => __('Add new ip address'),
								'class' => 'popup_link'
							)
					);
				}

				if ($device->is_router() &&
						$this->acl_check_view(
								'Devices_Controller', 'devices', $member_id
						) && module::e('snmp'))
				{
					$grids['ip_addresses']->add_new_button(
							'devices/show_arp_table/'.$device->id, 'Show ARP table'
					);
				}

				$grids['ip_addresses']->callback_field('ip_address')
						->label('IP address')
						->callback('callback::ip_address_field', TRUE, FALSE, FALSE);

				if ($this->acl_check_new('Subnets_Controller', 'subnet', $member_id))
				{
					$grids['ip_addresses']->link_field('subnet_id')
							->link('subnets/show', 'subnet_name')
							->label('Subnet');
				}

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['ip_addresses']->link_field('iface_id')
							->link('ifaces/show', 'iface_name')
							->label('Interface');
				}

				$grids['ip_addresses']->callback_field('gateway')
					->callback('boolean')
					->class('center');

				$grids['ip_addresses']->callback_field('service')
					->callback('boolean')
					->label('Service IP address')
					->help(help::hint('service_ip_address'))
					->class('center');

				$grids['ip_addresses']->link_field('speed_class_id')
							->link('speed_classes/show', 'speed_class_name')
							->label('Speed class');

				$actions = $grids['ip_addresses']->grouped_action_field();

				$actions->add_action('id')
						->icon_action('show')
						->url('ip_addresses/show')
						->class('popup_link');

				if ($this->acl_check_edit('Ip_addresses_Controller', 'ip_address', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ip_addresses/edit')
							->class('popup_link');
				}

				if ($this->acl_check_delete('Ip_addresses_Controller', 'ip_address', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ip_addresses/delete')
							->class('delete_link');
				}

				$grids['ip_addresses']->datasource($ips);
			}
		}
		
		if (is_null($only_grids) || in_array('dhcp_servers', $only_grids))
		{
			if ($device->is_router())
			{
				$grids['dhcp_servers'] = '';
				
				$subnet_model = new Subnet_Model();
				
				$subnets = $subnet_model->get_all_subnets_by_device($device->id, TRUE, TRUE);
				
				$grids['dhcp_servers'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($subnets)
				));
				
				if ($this->acl_check_view(
						'Devices_Controller', 'devices', $member_id
					) && module::e('snmp'))
				{
					$grids['dhcp_servers']->add_new_button(
						'devices/show_dhcp_leases/' . $device->id, 'Show DHCP leases'
					);
				}
			
				if ($this->acl_check_new(
						'Subnets_Controller', 'subnet', $member_id
					))
				{
					$grids['dhcp_servers']->link_field('subnet_id')
							->link('subnets/show', 'subnet_name')
							->label('Subnet');
				}
				
				if ($this->acl_check_new(
						'Ifaces_Controller', 'iface', $member_id
					))
				{
					$grids['dhcp_servers']->link_field('iface_id')
							->link('ifaces/show', 'iface_name')
							->label('Interface');
				}
				
				$grids['dhcp_servers']->datasource($subnets);
			}
		}
		
		/** INTERFACES ********************************************************/
		
		if (is_null($only_grids) || in_array('ifaces', $only_grids))
		{
			// interfaces of device (all) //////////////////////////////////////////
			$ifaces = $iface_model->get_all_ifaces_of_device($device->id);

			// grid
			$grids['ifaces'] = new Grid('devices', null, array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false,
				'total_items'				=> count($ifaces)
			));

			if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
			{
				$grids['ifaces']->add_new_button(
						'ifaces/add/' . $device->id, 'Add new interface',
						html::with_frontend_class(array(), 'popup_link')
				);
			}

			$grids['ifaces']->callback_field('type')
					->callback('callback::iface_type_field')
					->class('center');

			$grids['ifaces']->field('name');

			$grids['ifaces']->callback_field('mac')
					->callback('callback::not_empty')
					->label('MAC')
					->class('center');

			$grids['ifaces']->callback_field('connected_to_device')
					->callback('callback::connected_to_device')
					->class('center');

			$actions = $grids['ifaces']->grouped_action_field();

			if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
			{
				$actions->add_action('id')
						->icon_action('show')
						->url('ifaces/show')
						->class('popup_link');
			}

			if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
			{
				$actions->add_action('id')
						->icon_action('edit')
						->url('ifaces/edit')
						->class(html::frontend_class('popup_link'));
			}

			if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
			{
				$actions->add_action('id')
						->icon_action('delete')
						->url('ifaces/delete')
						->class('delete_link');
			}

			$grids['ifaces']->datasource($ifaces);
		}
		
		if (is_null($only_grids) || in_array('internal_ifaces', $only_grids))
		{
			// internal interfaces of device ///////////////////////////////////////
			$internal_ifaces = $iface_model->get_all_ifaces_of_device(
					$device->id, Iface_Model::TYPE_INTERNAL
			);

			if (!count($internal_ifaces))
			{
				$grids['internal_ifaces'] = '';
			}
			else
			{
				// grid
				$grids['internal_ifaces'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($internal_ifaces)
				));

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['internal_ifaces']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_INTERNAL,
							'Add new internal interface',
							html::with_frontend_class(array(), 'popup_link')
					);
				}

				$grids['internal_ifaces']->field('name');

				$grids['internal_ifaces']->field('mac')
						->label('MAC');

				$actions = $grids['internal_ifaces']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['internal_ifaces']->datasource($internal_ifaces);
			}
		}
		
		if (is_null($only_grids) || in_array('ethernet_ifaces', $only_grids))
		{
			// ethernet interfaces of device ///////////////////////////////////////
			$ethernet_ifaces = $iface_model->get_all_ifaces_of_device(
					$device->id, Iface_Model::TYPE_ETHERNET
			);

			if (!count($ethernet_ifaces))
			{
				$grids['ethernet_ifaces'] = '';
			}
			else
			{
				// grid
				$grids['ethernet_ifaces'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($ethernet_ifaces)
				));

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['ethernet_ifaces']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_ETHERNET,
							'Add new ethernet interface',
							html::with_frontend_class(array(), 'popup_link')
					);
				}

				$grids['ethernet_ifaces']->field('name');

				$grids['ethernet_ifaces']->field('mac')
						->label('MAC');

				$grids['ethernet_ifaces']->callback_field('connected_to_device')
						->callback('callback::connected_to_device');

				$actions = $grids['ethernet_ifaces']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['ethernet_ifaces']->datasource($ethernet_ifaces);
			}
		}
		
		if (is_null($only_grids) || in_array('wireless_ifaces', $only_grids))
		{
			// wireless interfaces of device ///////////////////////////////////////
			$wireless_ifaces = $iface_model->get_all_wireless_ifaces_of_device($device->id);

			if (!count($wireless_ifaces))
			{
				$grids['wireless_ifaces'] = '';
			}
			else
			{
				// grid
				$grids['wireless_ifaces'] = new Grid(url_lang::base().'devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($wireless_ifaces)
				));

				if ($this->acl_check_new('Ifaces_Controller','iface',$member_id))
				{
					$grids['wireless_ifaces']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_WIRELESS,
							'Add new wireless interface',
							html::with_frontend_class(array(), 'popup_link')
					);
				}
				
				if ($this->acl_check_view(
						'Devices_Controller', 'devices', $member_id
					) && module::e('snmp'))
				{
					$grids['wireless_ifaces']->add_new_button(
						'devices/show_wireless_info/'.$device->id,
						'Show wireless info',
						html::with_frontend_class(array(), 'popup_link')
					);
				}

				$grids['wireless_ifaces']->callback_field('wireless_mode')
						->callback('callback::wireless_mode')
						->label('Mode');

				$grids['wireless_ifaces']->field('name')
						->label('Name');

				$grids['wireless_ifaces']->field('wireless_ssid')
						->label('SSID');

				$grids['wireless_ifaces']->field('mac')
						->label('MAC');

				$grids['wireless_ifaces']->callback_field('connected_to_device')
						->callback('callback::connected_to_device');

				$actions = $grids['wireless_ifaces']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['wireless_ifaces']->mobile_layout(array
				(
					'meta' => array('wireless_mode', 'wireless_ssid', 'connected_to_device')
				));

				$grids['wireless_ifaces']->datasource($wireless_ifaces);
			}
		}
		
		if (is_null($only_grids) || in_array('vlan_ifaces', $only_grids))
		{
			// vlans ///////////////////////////////////////////////////////////////
			$vlan_ifaces = $iface_model->get_all_vlan_ifaces_of_device($device->id);

			if (!count($vlan_ifaces))
			{
				$grids['vlan_ifaces'] = '';
			}
			else
			{
				$grids['vlan_ifaces'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($vlan_ifaces)
				));

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['vlan_ifaces']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_VLAN,
							'Add new VLAN interface',
							html::with_frontend_class(array(), 'popup_link')
					);
				}

				$grids['vlan_ifaces']->field('name');

				$grids['vlan_ifaces']->link_field('vlan_id')
						->link('vlans/show', 'name')
						->label('VLAN name');

				$grids['vlan_ifaces']->field('tag_802_1q')
						->label('tag_802_1q')
						->class('center');

				$grids['vlan_ifaces']->link_field('iface_id')
						->link('ifaces/show', 'iface_name')
						->label('Interface');

				$actions = $grids['vlan_ifaces']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['vlan_ifaces']->datasource($vlan_ifaces);
			}
		}
		
		if (is_null($only_grids) || in_array('ports', $only_grids))
		{
			// ports of device /////////////////////////////////////////////////////
			$ports = $iface_model->get_all_ifaces_of_device(
					$device->id, Iface_Model::TYPE_PORT
			);

			if (!count($ports))
			{
				$grids['ports'] = '';
			}
			else
			{
				$grids['ports'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($ports)
				)); 

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['ports']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_PORT,
							'Add new port', html::with_frontend_class(array
							(
								'title' => __('Add new port')
							), 'popup_link')
					);
				}

				if ($this->acl_check_edit('Devices_Controller', 'ports_vlans_settings', $member_id))
				{
					$grids['ports']->add_new_button(
								'devices/ports_vlans_settings/'.$device->id,
								'Ports and VLANs settings', html::with_frontend_class(array
								(
									'title' => __('Ports and VLANs settings')
								), 'popup_link')
						);
				}
				
				if ($this->acl_check_view(
						'Devices_Controller', 'devices', $member_id
					) && module::e('snmp'))
				{
					$grids['ports']->add_new_button(
						'devices/show_port_states/'.$device->id,
						'Show port states',
						array('class' => 'popup_link')
					);
				}

				if ($this->acl_check_view(
						'Devices_Controller', 'devices', $member_id
					) && module::e('snmp'))
				{
					$grids['ports']->add_new_button(
						'devices/show_mac_table/'.$device->id,
						'Show MAC table',
						html::with_frontend_class(array(), 'popup_link')
					);
				}

				$grids['ports']->callback_field('medium')
						->callback('callback::link_medium_icon_field')
						->label('Medium')
						->class('center');

				$grids['ports']->field('number')
						->label('Number')
						->class('center');

				$grids['ports']->field('name')
						->label('Name')
						->class('center');

				$grids['ports']->callback_field('mode')
						->callback('callback::port_mode_field');

				$grids['ports']->callback_field('port_vlan')
						->callback('callback::port_vlan_field')
						->label('Port VLAN')
						->class('center');

				$grids['ports']->callback_field('bitrate')
						->callback('callback::bitrate_field', FALSE)
						->class('center');

				$grids['ports']->callback_field('connected_to_device')
						->callback('callback::connected_to_device');

				$actions = $grids['ports']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['ports']->mobile_layout(array
				(
					'meta' => array('medium', 'number', 'connected_to_device')
				));

				$grids['ports']->datasource($ports);
			}
		}
		
		if (is_null($only_grids) || in_array('bridge_ifaces', $only_grids))
		{
			// bridge interfaces /////////////////////////////////////////////////////
			$bridges = $iface_model->get_all_ifaces_of_device(
					$device->id, Iface_Model::TYPE_BRIDGE
			);

			if (!count($bridges))
			{
				$grids['bridge_ifaces'] = '';
			}
			else
			{
				$grids['bridge_ifaces'] = new Grid('devices', null, array
				(
					'use_paginator'	   			=> false,
					'use_selector'	   			=> false,
					'total_items'				=> count($bridges)
				)); 

				if ($this->acl_check_new('Ifaces_Controller', 'iface', $member_id))
				{
					$grids['bridge_ifaces']->add_new_button(
							'ifaces/add/'.$device->id.'/'.Iface_Model::TYPE_BRIDGE,
							'Add new bridge interface', html::with_frontend_class(array
							(
								'title' => __('Add new bridge interface')
							), 'popup_link')
					);
				}

				$grids['bridge_ifaces']->field('name')
						->label('Name')
						->class('center');

				$grids['bridge_ifaces']->field('mac')
						->label('MAC');

				$actions = $grids['bridge_ifaces']->grouped_action_field();

				if ($this->acl_check_view('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('show')
							->url('ifaces/show')
							->class('popup_link');
				}

				if ($this->acl_check_edit('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('edit')
							->url('ifaces/edit')
							->class(html::frontend_class('popup_link'));
				}

				if ($this->acl_check_delete('Ifaces_Controller', 'iface', $member_id))
				{
					$actions->add_action('id')
							->icon_action('delete')
							->url('ifaces/delete')
							->class('delete_link');
				}

				$grids['bridge_ifaces']->datasource($bridges);
			}
		}
		
		// here @TODO bridges and special interfaces
		$grids['special_ifaces'] = '';
		
		return $grids;
	}
	
	/**
	 * Gets filter form fo devices
	 * 
	 * @param integer $default_filter_user Pre-select default user
	 * @author Ondřej Fibich
	 * @see Devices_Controller#add
	 * @see Ifaces_Controller#add
	 * @return Filter_form
	 */
	public static function device_filter_form($default_filter_user = NULL)
	{
		$filter_form = new Filter_form();
        
		$filter_form->add('subnet')
			->type('select')
			->values(ORM::factory('subnet')->select_list_by_net())
			->css_class('filter_field_subnet');
		
		$filter_form->add('type')
			->type('select')
			->values(ORM::factory('enum_type')->get_values(Enum_type_model::DEVICE_TYPE_ID));
        
		$user_col = $filter_form->add('user')
			->type('select')
			->values(ORM::factory('user')->select_list(
					'id', 'CONCAT(surname, \' \', name, \' - \', login)',
					'surname'
			));
		
		if (!empty($default_filter_user))
		{
			$user_col->default(Filter_form::OPER_IS, $default_filter_user);
		}
		
		$filter_form->add('device_name')
			->callback('json/device_name');
		
		$filter_form->add('town')
			->type('select')
			->values(array_unique(ORM::factory('town')->select_list('id', 'town')));
		
		$filter_form->add('quarter')
			->table('t')
			->callback('json/quarter_name');
		
		$filter_form->add('street')
			->type('select')
			->values(array_unique(ORM::factory('street')->select_list('id', 'street')));
		
		$filter_form->add('street_number')
			->type('number');
		
		$filter_form->add('ip_address');
		
		return $filter_form;
	}
	
	/**
	 * An optional interface row that is not ticked is skipped on save, so
	 * anything filled in it would be lost without a word.
	 *
	 * @param Form_Field $input
	 */
	public function valid_used_iface_row($input = NULL)
	{
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!preg_match('/\[(\d+)\]$/', $input->name, $matches))
		{
			return;
		}

		$index = $matches[1];
		$use = $this->input->post('use');

		if (is_array($use) && isset($use[$index]) && $use[$index] == 1)
		{
			return;
		}

		foreach (array('connected', 'connected_iface', 'mac', 'ip', 'subnet') as $field)
		{
			$values = $this->input->post($field);

			if (is_array($values) && isset($values[$index]) &&
				trim((string) $values[$index]) !== '')
			{
				$input->add_error('required', __(
						'This interface is not ticked to be used, what is filled in it would not be saved'
				));
				return;
			}
		}
	}

	/**
	 * The row index of an interface row's field - `ip[3]` is row 3.
	 *
	 * @param Form_Field $input
	 * @return mixed  the index, or NULL for a field that is not in a row
	 */
	private static function iface_row_index($input)
	{
		if (!preg_match('/\[(\d+)\]$/', $input->name, $matches))
		{
			return NULL;
		}

		return $matches[1];
	}

	/**
	 * Whether another interface row holds the same value in this field -
	 * the legacy form refuses to send two of the same IP or MAC.
	 *
	 * @param string $field
	 * @param integer $index
	 * @param string $value
	 * @return boolean
	 */
	private function iface_row_value_repeats($field, $index, $value)
	{
		$values = $this->input->post($field);

		if (!is_array($values))
		{
			return FALSE;
		}

		foreach ($values as $other_index => $other)
		{
			if ($other_index != $index && trim((string) $other) === $value)
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	/**
	 * What views/js/devices_add.php checks of an interface row's IP before
	 * it lets the form go: the ip_address_check validator of
	 * views/js/base.php (json/ip_address_check), that no two rows share an
	 * address, and that a gateway goes only into a subnet without one.
	 *
	 * @param Form_Field $input
	 */
	public function valid_iface_row_ip($input = NULL)
	{
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$ip = trim((string) $input->value);
		$index = self::iface_row_index($input);

		if ($ip === '' || $index === NULL || !valid::ip_address($ip))
		{
			return;
		}

		if ($this->iface_row_value_repeats('ip', $index, $ip))
		{
			$input->add_error('ip_repeats', __(
					'Some IP addresses are same, please change them'
			));
			return;
		}

		$subnets = $this->input->post('subnet');
		$subnet_id = is_array($subnets) && isset($subnets[$index])
				? intval($subnets[$index]) : 0;

		if ($subnet_id)
		{
			$subnet = new Subnet_Model($subnet_id);

			if (!$subnet->id)
			{
				$input->add_error('ip_subnet', __('Subnet not exists.'));
				return;
			}

			$net = $subnet->get_net_and_mask_of_subnet();

			if (!valid::ip_check_subnet(ip2long($ip), $net->net + 0,
					ip2long($net->netmask)))
			{
				$input->add_error('ip_subnet', __(
						'IP address does not match the subnet/mask.'
				));
				return;
			}

			$gateways = $this->input->post('gateway');

			if (is_array($gateways) && !empty($gateways[$index]))
			{
				$gateway = $subnet->get_gateway();

				if ($gateway && $gateway->id)
				{
					$input->add_error('ip_gateway', __(
							'Subnet has already have gateway'
					));
					return;
				}
			}
		}

		$existing = ORM::factory('ip_address')->where(array
		(
			'ip_address'	=> $ip,
			'member_id'		=> NULL
		))->count_all();

		if ($existing)
		{
			$input->add_error('ip_exists', __('IP address already exists.'));
		}
	}

	/**
	 * What views/js/devices_add.php checks of an interface row's MAC: the
	 * mac_address_check validator of views/js/base.php - unique in the row's
	 * subnet - and that no two rows share it.
	 *
	 * @param Form_Field $input
	 */
	public function valid_iface_row_mac($input = NULL)
	{
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$mac = trim((string) $input->value);
		$index = self::iface_row_index($input);

		if ($mac === '' || $index === NULL)
		{
			return;
		}

		if ($this->iface_row_value_repeats('mac', $index, $mac))
		{
			$input->add_error('mac_repeats', __(
					'Some MAC addresses are same, please change them'
			));
			return;
		}

		$subnets = $this->input->post('subnet');
		$subnet = new Subnet_Model(is_array($subnets) && isset($subnets[$index])
				? intval($subnets[$index]) : 0);

		if ($subnet->id && !$subnet->is_mac_unique_in_subnet($mac))
		{
			$link = html::anchor(
					'/subnets/show/' . $subnet->id,
					__('subnet', NULL, 1), 'target="_blank"'
			);

			$input->add_error('mac_exists', __(
					'MAC address of this interface is already in the '
					. 'selected %s assigned to another interface', $link
			));
		}
	}

	/**
	 * Validate repayment of device
	 * 
	 * @param Form_Field $input
	 */
	public function valid_repayment($input = NULL)
	{
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$price = $this->input->post('price');
		$rate = $input->value;
		
		if (!empty($price) && doubleval($rate) <= 0)
		{
			$input->add_error('required', __('Must be greater than zero'));
		}
	}
	
	/**
	 * Describes a device's topology for the frontend: a node per interface,
	 * the devices behind it nested underneath. Mirrors what
	 * views/devices/topology.php walks, including the permission check that
	 * decides whether a neighbour's name is a link onward or just a name.
	 *
	 * @param object $device_topology
	 * @return array
	 */
	private function declare_topology($device_topology)
	{
		$nodes = array();

		foreach ($device_topology->ifaces as $iface)
		{
			$children = array();

			foreach (($iface->connected_devices ?: array()) as $connected)
			{
				$may_follow = $this->acl_check_view(
						'Devices_Controller', 'topology', $connected->member_id
				);

				$children[] = array
				(
					'label' => $may_follow
							? html::anchor(
									'devices/topology/' . $connected->id,
									$connected->name
							)
							: $connected->name,
					'values' => array(array('value' => html::anchor(
							'devices/show/' . $connected->id, __('Detail')
					)))
				);
			}

			$nodes[] = array
			(
				'label' => html::anchor('ifaces/show/' . $iface->id, $iface->name),
				'values' => $children
						? array()
						: array(array('value' => __('Not connected'))),
				'children' => $children
			);
		}

		return $nodes;
	}

	/**
	 * Displays topology of device in network
	 * 
	 * @author Michal Kliment
	 * @param integer $device_id
	 */
	public function topology($device_id = NULL)
	{
		// bad parameter
		if (!$device_id || !is_numeric($device_id))
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view(get_class($this), 'topology', $device->user->member_id))
			Controller::error(ACCESS);
		
		$device_topology = new stdClass();
		
		$device_topology->ifaces = array();
		
		$numbers = array();
		$names = array();
		
		// iterate over all ifaces of device
		foreach ($device->ifaces as $iface)
		{
			// only iface which can be connected to other
			if (!Iface_Model::type_has_link($iface->type))
			{
				continue;
			}
			
			$numbers[] = $iface->number;
			$names[] = $iface->name;
			
			$device_topology->ifaces[$iface->id] = arr::to_object(array
			(
				'id' => $iface->id,
				'name' => $iface->name,
				'type' => $iface->type,
				'mac' => $iface->mac,
			));
			
			$device_topology->ifaces[$iface->id]->connected_devices = NULL;
			
			// find all ifaces which are connected to this iface
			$connected_ifaces = $iface->get_ifaces_connected_to_iface();
			
			if (count($connected_ifaces))
			{
				$connected_devices = array();
				
				$device_names = array();
						
				foreach ($connected_ifaces as $connected_iface)
				{
					$connected_devices[] = arr::to_object(array
					(
						'id' => $connected_iface->device_id,
						'name' => $connected_iface->device->name,
						'type' => $connected_iface->device->type,
						'member_id' => $connected_iface->device->user->member_id
					));
					
					$device_names[] = $connected_iface->device->name;
				}
				
				// sort connected devices by name
				array_multisort($device_names, $connected_devices);
				
				$device_topology->ifaces[$iface->id]->connected_devices = $connected_devices;
			}
			
			// sort ifaces by port number, then by name
			array_multisort($numbers, $names, $device_topology->ifaces);
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
					$this->acl_check_view('Members_Controller','members'))
			->disable_translation()
			->link('members/show/' . $device->user->member->id,
					$device->user->member,
					$this->acl_check_view('Members_Controller','members', $device->user->member->id))
			->enable_translation()
			->link('users/show_by_member/' . $device->user->member_id, 'Users',
					$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
			->disable_translation()
			->link('users/show/' . $device->user->id, 
					$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
					$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
			->enable_translation()
			->link('devices/show_by_user/' . $device->user->id, 'Devices',
					$this->acl_check_view(
							get_class($this), 'devices',
							$device->user->member_id
					)
			)->disable_translation()
			->link('devices/show/' . $device_id, $device->name,
					$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
			->enable_translation()
			->text('Topology');
		
		$title = __('Topology of device').' '.$device->name;
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('devices/topology');
		$view->content->headline = $title;
		$view->content->device = $device;
		$view->content->device_topology = $device_topology;
		$view->content->detail = array('sections' => array(array(
			'tree' => array('nodes' => $this->declare_topology($device_topology))
		)));
		$view->render(TRUE);
	}
	
	/**
	 * Ports and VLANs settings of given device
	 * 
	 * @author Michal Kliment
	 * @param int $device_id
	 * @param int $vlan_id
	 */
	public function ports_vlans_settings ($device_id = NULL, $vlan_id = NULL)
	{
		// bad parameter
		if (!$device_id || !is_numeric($device_id))
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// device doesn't exist
		if (!$device->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Devices_Controller', 'ports_vlans_settings', $device->user->member_id))
			Controller::error(ACCESS);
		
		$form = new Forge();
		
		$form->set_attr('id', 'vlan-form');
		
		$vlan_model = new Vlan_Model();

		$vlans = array(NULL => '----- '.__('Select VLAN').' -----') + $vlan_model->select_list();

		$form->dropdown('vlan_id')
			->options($vlans)
			->selected($vlan_id)
			->label('VLAN')
			->submit_on_change()
			->add_button('vlans');

		$form->submit('submit');

		if ($form->validate() && !isset($_POST['id']))
		{
			$form_data = $form->as_array();

			$this->dialog_redirect_json_aware(
					'devices/ports_vlans_settings/'.$device_id.'/'.$form_data['vlan_id']
			);
		}
		
		if ($vlan_id)
		{
			$vlan = new Vlan_Model($vlan_id);
			
			// VLAN doesn't exist
			if (!$vlan->id)
				Controller::error (RECORD);
			
			if ($_POST)
			{
				$ifaces_vlan_model = new Ifaces_vlan_Model();
				
				try
				{
					$ifaces_vlan_model->transaction_start();
					
					foreach ($_POST['id'] as $number => $iface_id)
					{
						$iface = new Iface_Model($iface_id);
						$iface->port_mode = $_POST['mode'][$number];
						$iface->save_throwable();
						
						$ifaces_vlan = $ifaces_vlan_model->where(array
						(
							'iface_id'	=> $iface_id,
							'vlan_id'	=> $vlan_id
						))->find();

						if ($ifaces_vlan->id)
						{
							if (!$_POST['type'][$number])
							{
								if (!$ifaces_vlan->port_vlan)
									$ifaces_vlan->delete_throwable();
								
								continue;
							}
						}
						else
						{
							if (!$_POST['type'][$number])
							{
								continue;
							}

							$ifaces_vlan->clear();
							$ifaces_vlan->iface_id	= $iface_id;
							$ifaces_vlan->vlan_id	= $vlan_id;
							$ifaces_vlan->save_throwable();
						}

						$ifaces_vlan->tagged = ($_POST['type'][$number] == Iface_Model::PORT_VLAN_TAGGED);
						$ifaces_vlan->save_throwable();
						
						$ifaces_vlans = $ifaces_vlan_model->where(array
						(
							'iface_id'	=> $iface_id,
						))->find_all();
						
						foreach ($ifaces_vlans as $ifaces_vlan)
						{
							$ifaces_vlan->port_vlan = FALSE;
							
							if (isset($_POST['pvid'][$number]) && $ifaces_vlan->vlan_id == $_POST['pvid'][$number])
								$ifaces_vlan->port_vlan = TRUE;
							
							if ($iface->port_mode == Iface_Model::PORT_MODE_TRUNK)
								$ifaces_vlan->tagged = TRUE;
							else if ($iface->port_mode == Iface_Model::PORT_MODE_ACCESS)
								$ifaces_vlan->tagged = FALSE;
							
							$ifaces_vlan->save_throwable();
						}
					}
					
					$ifaces_vlan_model->transaction_commit();
					status::success('Ports and VLANs settings has been successfully updated.');
				}
				catch (Exception $e)
				{
					$ifaces_vlan_model->transaction_rollback();
					status::error('Error - cannot update ports and VLANs settings.');
				}
				
				$this->redirect('devices/ports_vlans_settings/'.$device->id.'/'.$vlan_id);
			}
			
			$ports = array();
			
			foreach ($device->ifaces as $iface)
			{
				if ($iface->type != Iface_Model::TYPE_PORT)
					continue;
				
				$pvid	= NULL;
				
				$type = NULL;
				
				$vlans = array();
				
				foreach ($iface->ifaces_vlans as $ifaces_vlan)
				{
					$vlans[$ifaces_vlan->vlan_id] = $ifaces_vlan->vlan->tag_802_1q.' ('.$ifaces_vlan->vlan->name.')';
					
					if ($ifaces_vlan->port_vlan)
						$pvid = $ifaces_vlan->vlan_id;
					
					if ($ifaces_vlan->vlan_id != $vlan_id)
						continue;
					
					$type = ($ifaces_vlan->tagged) ? Iface_Model::PORT_VLAN_TAGGED : Iface_Model::PORT_VLAN_UNTAGGED;
				}
				
				$ports[$iface->number] = array
				(
					'id'		=> $iface->id,
					'mode'		=> $iface->port_mode,
					'vlans'		=> $vlans,
					'pvid'		=> $pvid,
					'type'		=> $type
				);
			}
			
			ksort($ports);
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Ports and VLANs settings');
		
		$title = __('Ports and VLANs settings');
			
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('devices/ports_vlans_settings');
		$view->content->form = $form;
		
		if ($vlan_id)
		{
			$view->content->vlan = $vlan;
			$view->content->ports = $ports;
		}

		if (Request::accepts_json())
		{
			$view->content->form_renderer = 'ports_vlans_settings';
			$view->content->port_modes = Iface_Model::get_port_modes();
		}
		
		$view->render(TRUE);
	}
	
	/**
	 * Shows ARP table from device from SNMP protocol
	 * 
	 * @author Michal Kliment
	 * @param int $device_id
	 */
	public function show_arp_table($device_id = NULL)
	{
		// SNMP is not enabled
		if (!module::e('snmp'))
			Controller::error (RECORD);
		
		// bad parameter
		if (!$device_id)
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
			Controller::error(ACCESS);
		
		$service_ip_address = $device->get_service_ip_address();
		
		// service IP address doesn't exist
		if ($service_ip_address == '')
			Controller::error (RECORD);
		
		$iface_model = new Iface_Model();
		$ip_address_model = new Ip_address_Model();
		$subnet_model = new Subnet_Model();
		
		$subnets = $subnet_model->get_all_subnets_by_device($device->id);
		
		$subnets_ifaces = $arr_subnets = array();
		foreach ($subnets as $subnet)
		{
			$arr_subnets[$subnet->subnet_id] = $subnet->subnet_name;
			$subnets_ifaces[$subnet->subnet_id] = $subnet;
		}
		
		asort($arr_subnets);
		
		$filter_form = new Filter_form();
		
		$filter_form->add('ip_address')
			->type('network_address');
		
		$filter_form->add('subnet_id')
			->type('select')
			->label('Subnet')
			->values($arr_subnets);
		
		$filter_form->add('mac_address')
			->label('MAC address')
			->callback('json/iface_mac');
		
		$filter_form->add('device_name')
			->callback('json/device_name');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('device_iface_id')
			->type('select')
			->values(
				arr::from_objects(
					$iface_model->get_all_ifaces_of_device(
						$device->id
					)
				))
			->label('Interface');
		
		try
		{
			$snmp = Snmp_Factory::factoryForDevice($service_ip_address);
			
			// load whole ARP table from SNMP
			$items = $snmp->getArpTable();
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);
		}
		
		foreach ($items as $i => $item)
		{
			$item->id = NULL;
			$item->iface_id = NULL;			
			$item->device_iface_id = NULL;
			$item->device_iface_name = NULL;
			$item->device_id = NULL;
			$item->device_name = NULL;
			$item->member_id = NULL;
			$item->member_name = NULL;
			$item->subnet_id = NULL;
			$item->subnet_name = NULL;
			
			// try find iface in database
			$iface = $iface_model
				->where('mac', $item->mac_address)
				->find();
			
			if ($iface->id)
			{
				$item->iface_id = $iface->id;
				$item->device_id = $iface->device_id;
				$item->device_name = $iface->device->name;
			}
			
			// try find iface of device in database
			$device_iface = $iface_model
				->where(array
				(
				    'name'	=> $item->iface_name,
				    'device_id'	=> $device->id
				))
				->find();
			
			if ($device_iface->id)
			{
				$item->device_iface_id = $device_iface->id;
				$item->device_iface_name = $device_iface->name;
			}
			
			// try find IP address in database
			$ip_address = $ip_address_model
				->where('ip_address', $item->ip_address)
				->find();
			
			if ($ip_address->id)
			{
				$item->id = $ip_address->id;
				$item->member_id = $ip_address->iface->device->user->member_id;
				$item->member_name = $ip_address->iface->device->user->member->name;
			}
			
			$subnet = $subnet_model->get_subnet_of_ip_address(
				$item->ip_address
			);
			
			if ($subnet)
			{
				$item->subnet_id = $subnet->id;
				$item->subnet_name = $subnet->name;
			}
			
			// evaluate item against filter form
			if ($filter_form->evaluate($item))
			{
				$items[$i] = $item;
			}
			else
			{
				unset ($items[$i]);
			}
		}
		
		$grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($items),
			'filter'				=> $filter_form
		));
		
		$grid->field('ip_address');
		
		$grid->link_field('subnet_id')
			->link('subnets/show', 'subnet_name')
			->label('Subnet')
			->class('popup_link');
		
		$grid->link_field('iface_id')
			->link('ifaces/show', 'mac_address')
			->label('MAC address')
			->class('popup_link');
		
		$grid->link_field('device_id')
			->link('devices/show', 'device_name')
			->label('Device')
			->class('popup_link');
		
		$grid->link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member')
			->class('popup_link');
		
		$grid->link_field('device_iface_id')
			->link('ifaces/show', 'device_iface_name')
			->label('Interface')
			->class('popup_link');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('ip_addresses/show')
			->label('Show IP address')
			->class('popup_link');
		
		$grid->datasource($items);
		
		$title = __('ARP table on device').' '.$device->name;
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Show ARP table');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows DHCP leases from SNMP protocol
	 * 
	 * @author Michal Kliment
	 * @param type $device_id
	 */
	public function show_dhcp_leases ($device_id = NULL)
	{
		// SNMP is not enabled
		if (!module::e('snmp'))
			Controller::error (RECORD);
		
		// bad parameter
		if (!$device_id)
			Controller::warning(PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
			Controller::error(ACCESS);
		
		$service_ip_address = $device->get_service_ip_address();
		
		// service IP address doesn't exist
		if ($service_ip_address == '')
			Controller::error (RECORD);
		
		$ip_address_model = new Ip_address_Model();
		$iface_model = new Iface_Model();
		$subnet_model = new Subnet_Model();
		
		$subnets = $subnet_model->get_all_subnets_by_device($device->id);
		
		$subnets_ifaces = $arr_subnets = array();
		foreach ($subnets as $subnet)
		{
			$arr_subnets[$subnet->subnet_id] = $subnet->subnet_name;
			$subnets_ifaces[$subnet->subnet_id] = $subnet;
		}
		
		asort($arr_subnets);
		
		$filter_form = new Filter_form();
		
		$filter_form->add('ip_address')
			->type('network_address');
		
		$filter_form->add('subnet_id')
			->type('select')
			->label('Subnet')
			->values($arr_subnets);
		
		$filter_form->add('mac_address')
			->label('MAC address')
			->callback('json/iface_mac');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('device_iface_id')
			->type('select')
			->values(
				arr::from_objects(
					$iface_model->get_all_ifaces_of_device(
						$device->id
					)
				))
			->label('Interface');
		
		try
		{
			$snmp = Snmp_Factory::factoryForDevice($service_ip_address);
		
			// load DHCP leases from SNMP
			$items = $snmp->getDHCPLeases();
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);
		}
		
		foreach ($items as $i => $item)
		{
			$item->id = NULL;
			$item->member_id = NULL;
			$item->member_name = NULL;
			$item->iface_id = NULL;
			$item->subnet_id = NULL;
			$item->subnet_name = NULL;
			$item->device_iface_id = NULL;
			$item->device_iface_name = NULL;
				
			// try find IP address in database
			$ip_address = $ip_address_model
				->where('ip_address', $item->ip_address)
				->find();
			
			// try find iface in database
			$iface = $iface_model
				->where('mac', $item->mac_address)
				->find();
			
			$subnet = $subnet_model->get_subnet_of_ip_address($item->ip_address);
			
			if ($ip_address->id)
			{
				$item->id = $ip_address->id;
				$item->member_id = $ip_address->iface->device->user->member_id;
				$item->member_name = $ip_address->iface->device->user->member->name;
			}
			
			if ($iface->id)
			{
				$item->iface_id = $iface->id;
			}
			
			if ($subnet)
			{
				$item->subnet_id = $subnet->id;
				$item->subnet_name = $subnet->name;
				
				if (array_key_exists($subnet->id, $subnets_ifaces))
				{
					$item->device_iface_id = $subnets_ifaces[$subnet->id]->iface_id;
					$item->device_iface_name = $subnets_ifaces[$subnet->id]->iface_name;
				}
			}
			
			// evaluate item against filter form
			if ($filter_form->evaluate($item))
			{
				$items[$i] = $item;
			}
			else
			{
				unset ($items[$i]);
			}
		}
		
		$grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($items),
			'filter'				=> $filter_form
		));
		
		$grid->field('ip_address');
		
		$grid->link_field('subnet_id')
			->link('subnets/show', 'subnet_name')
			->label('Subnet')
			->class('popup_link');
		
		$grid->link_field('iface_id')
			->link('ifaces/show', 'mac_address')
			->label('MAC address')
			->class('popup_link');
		
		$grid->link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member')
			->class('popup_link');
		
		$grid->link_field('device_iface_id')
			->link('ifaces/show', 'device_iface_name')
			->label('Interface')
			->class('popup_link');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('ip_addresses/show')
			->class('popup_link');
		
		$grid->datasource($items);
		
		$title = __('List of all DHCP leases on device').' '.$device->name;
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Show DHCP leases');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows wireless info from SNMP protocol
	 * 
	 * @author Michal Kliment
	 * @param type $device_id
	 */
	public function show_wireless_info($device_id = NULL)
	{
		// SNMP is not enabled
		if (!module::e('snmp'))
			Controller::error (RECORD);
		
		// bad parameter
		if (!$device_id)
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
			Controller::error(ACCESS);
		
		$service_ip_address = $device->get_service_ip_address();
		
		// service IP address doesn't exist
		if ($service_ip_address == '')
			Controller::error (RECORD);
		
		$iface_model = new Iface_Model();
		
		$filter_form = new Filter_form();
		
		$filter_form->add('mac_address')
			->label('MAC address')
			->callback('json/iface_mac');
		
		$filter_form->add('device_name')
			->callback('json/device_name');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('signal')
			->type('number');
		
		$filter_form->add('ip_address')
			->type('network_address');
		
		$filter_form->add('subnet_name')
			->callback('json/subnet_name');
		
		$filter_form->add('iface_id')
			->label('Interface')
			->type('select')
			->values(
				arr::from_objects(
					$iface_model->get_all_ifaces_of_device(
						$device->id,
						Iface_Model::TYPE_WIRELESS
					)
				)
			);
		
		$device_model = new Device_Model();
		
		try
		{
			$snmp = Snmp_Factory::factoryForDevice($service_ip_address);
		
			// load wireless info from SNMP
			$items = $snmp->getWirelessInfo();
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);
		}
		
		$devices = $ip_addresses = array();
		foreach ($items as $i => $item)
		{			
			// try find iface of device in database
			$device_iface = $iface_model
				->where(array
				(
				    'name' => $item->iface_name,
				    'device_id' => $device->id
				))
				->find();
			
			$item->iface_id = $device_iface->id;
			
			// try find iface in database
			$iface = $iface_model
				->where('mac', $item->mac_address)
				->find();
			
			if ($iface->id)
			{
				$item->id = $iface->id;
				$item->device_id = $iface->device_id;
				$item->device_name = $iface->device->name;
				$item->member_id = $iface->device->user->member_id;
				$item->member_name = $iface->device->user->member->name;
				
				$ip_address  = $device_model->get_service_ip_address($iface->device_id, FALSE);
				
				$item->ip_address_id = $ip_address ? $ip_address->id : NULL;
				$item->ip_address = $ip_address ? $ip_address->ip_address : NULL;
				$item->subnet_id = $ip_address ? $ip_address->subnet_id : NULL;
				$item->subnet_name = $ip_address ? $ip_address->subnet_name : NULL;
				
			}
			else
			{
				$item->id = NULL;
				$item->device_id = NULL;
				$item->device_name = NULL;
				$item->member_id = NULL;
				$item->member_name = NULL;
				$item->ip_address_id = NULL;
				$item->ip_address = NULL;
				$item->subnet_id = NULL;
				$item->subnet_name = NULL;
			}
			
			// evaluate item against filter form
			if ($filter_form->evaluate($item))
			{
				$items[$i]		= $item;
				$devices[$i]		= $item->device_id;
				$ip_addresses[$i]	= ip2long($item->ip_address);
			}
			else
			{
				unset ($items[$i]);
			}
		}
		
		array_multisort($ip_addresses, $devices, $items);
		
		$grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($items),
			'filter'				=> $filter_form
		));
		
		$grid->field('mac_address');
		
		$grid->callback_field('device_id')
			->label('Device name')
			->callback('device_field');
		
		$grid->callback_field('member_id')
			->label('Member name')
			->callback('member_field');
		
		$grid->field('signal')
			->class('center');
		
		$grid->link_field('ip_address_id')
			->link('ip_addresses/show', 'ip_address')
			->label('IP address')
			->class('popup_link');
		
		$grid->link_field('subnet_id')
			->link('subnets/show', 'subnet_name')
			->label('Subnet')
			->class('popup_link');
		
		$grid->callback_field('rate')
			->callback('rate_field')
			->label('Bitrate')
			->class('center');
		
		$grid->link_field('iface_id')
			->link('ifaces/show', 'iface_name')
			->label('Interface')
			->class('popup_link');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('ifaces/show')
			->class('popup_link');
		
		$grid->datasource($items);
		
		$title = __('Show wireless info of device').' '.$device->name;
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Show wireless info');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows current state (up/down) of ports from SNMP protocol
	 * 
	 * @author Michal Kliment
	 * @param type $device_id
	 */
	public function show_port_states($device_id = NULL)
	{
		// SNMP is not enabled
		if (!module::e('snmp'))
			Controller::error (RECORD);
		
		// bad parameter
		if (!$device_id)
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
			Controller::error(ACCESS);
		
		$iface_model = new Iface_Model();
		
		$service_ip_address = $device->get_service_ip_address();
		
		// wrong IP address
		if ($service_ip_address == "")
			Controller::error(RECORD);
		
		try
		{
			$snmp = Snmp_Factory::factoryForDevice($service_ip_address);
			
			// load port states from SNMP
			$states = $snmp->getPortStates();
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);
		}
		
		// device doesn't have any port
		if (!count($states))
		{
			Controller::error(RECORD);
		}
		
		$ports = array();
		foreach ($states as $port_nr => $state)
		{
			// try find port in database
			$port = $iface_model
				->where(array
				(
				    'number'	=> $port_nr,
				    'type'	=> Iface_Model::TYPE_PORT,
				    'device_id'	=> $device->id
				))
				->find();
			
			if ($port->id)
			{
				if ($port->link->medium == Link_Model::MEDIUM_SINGLE_FIBER
				|| $port->link->medium == Link_Model::MEDIUM_MULTI_FIBER)
				{
					$type = 'sfp';
				}
				else
					$type = 'tp';
				
				$ports[$port_nr] = array
				(
				    'id'	=> $port->id,
				    'name'	=> $port->name,
				    'state'	=> $state ? 'up' : 'down',
				    'type'	=> $type
				);
			}
		}
		
		$rows = 2;
		$cols = ceil(count($ports) / $rows);
		
		$title = __('Port states of device').' '.$device->name;
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Show port states');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('devices/show_port_states');
		$view->content->headline = $title;
		$view->content->ports = $ports;
		$view->content->rows = $rows;
		$view->content->cols = $cols;
		$view->render(TRUE);
	}
	
	/**
	 * Shows MAC table from device from SNMP protocol
	 * 
	 * @author Michal Kliment
	 * @param type $device_id
	 */
	public function show_mac_table($device_id = NULL)
	{
		// SNMP is not enabled
		if (!module::e('snmp'))
			Controller::error (RECORD);
		
		// bad parameter
		if (!$device_id)
			Controller::warning (PARAMETER);
		
		$device = new Device_Model($device_id);
		
		// record doesn't exist
		if (!$device->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
			Controller::error(ACCESS);
		
		// get IP address of device
		$service_ip_address = $device->get_service_ip_address();
		
		// IP address not found
		if ($service_ip_address == '')
			Controller::error(RECORD);
		
		$iface_model = new Iface_Model();
		$ip_address_model = new Ip_address_Model();

		try
		{
		 	$snmp = Snmp_Factory::factoryForDevice($service_ip_address);
		
			// load MAC table from SNMP
			$items = $snmp->getMacTable();
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);
		}

		$ports = array();
		foreach ($items as $item)
		{
			if ($item->port_nr)
				$ports[$item->port_nr] = $item->port_nr;

			elseif (property_exists($item, 'port_name'))
				$ports[$item->port_name] = $item->port_name;
		}

		ksort($ports);
		
		$filter_form = new Filter_form();
		
		$filter_form->add('mac_address')
			->label('MAC address')
			->callback('json/iface_mac');
		
		$filter_form->add('ip_address')
			->type('network_address');
		
		$filter_form->add('device_name')
			->callback('json/device_name');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('port')
			->type('select')
			->values($ports);
		
		$ports = $ip_addresses = array();
		foreach ($items as $i => $item)
		{
			$item->id = NULL;
			$item->ip_address_id = NULL;
			$item->ip_address = NULL;
			$item->device_id = NULL;
			$item->device_name = NULL;
			$item->member_id = NULL;
			$item->member_name = NULL;
			$item->iface_id = NULL;
			
			// try find iface in database
			$iface = $iface_model
				->where('mac', $item->mac_address)
				->find();
			
			if ($iface->id)
			{
				$item->id = $iface->id;
				
				$ip_address = $device->get_service_ip_address($iface->device_id, FALSE);
				
				if ($ip_address)
				{
					$item->ip_address_id = $ip_address->id;
					$item->ip_address = $ip_address->ip_address;
				}
				
				$item->device_id = $iface->device_id;
				$item->device_name = $iface->device->name;
				
				$item->member_id = $iface->device->user->member_id;
				$item->member_name = $iface->device->user->member->name;
			}
			
			if ($item->port_nr)
			{
				// try find iface of device in database
				$device_iface = $iface_model
					->where(array
					(
						'number'	=> $item->port_nr,
						'device_id'	=> $device->id
					))
					->find();

				$item->iface_id = $device_iface->id;
				$item->port = $item->port_nr;
			}
			elseif (test::object_has_attribute($item, 'port_name'))
			{
				// try find iface of device in database
				$device_iface = $iface_model
					->where(array
					(
						'name'	=> $item->port_name,
						'device_id'	=> $device->id
					))
					->find();

				$item->iface_id = $device_iface->id;
				$item->port = $item->port_name;
			}
			
			// evaluate item against filter form
			if ($filter_form->evaluate($item))
			{
				$items[$i] = $item;
				$ports[$i] = $item->port;
				$ip_addresses[$i] = ip2long($item->ip_address ?? '');
			}
			else
			{
				unset ($items[$i]);
			}
		}
		
		array_multisort($ports, $ip_addresses, $items);
		
		$grid = new Grid('devices', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($items),
			'filter'				=> $filter_form
		));
		
		$grid->field('mac_address')
			->label('MAC address');
		
		$grid->link_field('ip_address_id')
			->link('ip_addresses/show', 'ip_address')
			->label('IP address')
			->class('popup_link');
		
		$grid->link_field('device_id')
			->link('devices/show', 'device_name')
			->label('Device')
			->class('popup_link');
		
		$grid->link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member')
			->class('popup_link');
		
		$grid->link_field('iface_id')
			->link('ifaces/show', 'port')
			->label('Port')
			->class('popup_link');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('ifaces/show')
			->label('Show interface')
			->class('popup_link');
		
		$grid->datasource($items);
		
		$title = __('MAC table on device').' '.$device->name;
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $device->user->member->id,
						$device->user->member,
						$this->acl_check_view('Members_Controller', 'members', $device->user->member->id))
				->enable_translation()
				->link('users/show_by_member/' . $device->user->member_id, 'Users',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->disable_translation()
				->link('users/show/' . $device->user->id, 
						$device->user->name . ' ' . $device->user->surname . ' (' . $device->user->login . ')',
						$this->acl_check_view('Users_Controller', 'users', $device->user->member_id))
				->enable_translation()
				->link('devices/show_by_user/' . $device->user->id, 'Devices',
						$this->acl_check_view('Devices_Controller', 'devices', $device->user->member_id))
				->disable_translation()
				->link('devices/show/' . $device->id . '#device_' . $device_id . '_link',
						$device->name,
						$this->acl_check_edit('Devices_Controller', 'devices', $device->user->member_id))
				->enable_translation()
				->text('Show MAC table');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
}
