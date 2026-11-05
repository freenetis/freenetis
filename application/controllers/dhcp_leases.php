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
 * Controller performs DHCP leases actions.
 *  
 * @package Controller
 */
class Dhcp_leases_Controller extends Controller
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
		url::redirect('dhcp_leases/show_all');
	}
		
	/**
	 * Function shows all DHCP leases.
	 * 
	 * @param integer $limit_results leases per page
	 * @param string $order_by sorting column
	 * @param string $order_by_direction sorting direction
	 */
	public function show_all(
		$limit_results = 50,
		$order_by = 'member_id',
		$order_by_direction = 'ASC',
		$page_word = null,
		$page = 1
	)
	{
		// access control
		if (!$this->acl_check_view('Dhcp_leases_Controller', 'dhcp_leases'))
			Controller::error(ACCESS);
		
		$filter_form = new Filter_form('dl');

		$filter_form->add('ip_address')
			->type('network_address')
			->label('IP address')
			->callback('json/ip_addresses');

		$filter_form->add('subnet_name')
			->callback('json/subnet_name');

		$filter_form->add('mac_address')
			->label('MAC address')
			->class('mac')
			->callback('json/iface_mac');

		$filter_form->add('start')
			->type('date');

		$filter_form->add('end')
			->type('date');

		$filter_form->add('count')
		    ->type('number')
			->label('Requests count');

		$filter_form->add('member_name')
			->callback('json/member_name');

		$filter_form->add('device_name')
			->callback('json/device_name');

		$filter_form->add('hostname')
			->callback('json/dhcp_lease_hostnames');

		$dhcp_servers = ORM::factory('dhcp_lease')
			->dhcp_servers_select_list();

		if (count($dhcp_servers))
		{
			$filter_form->add('dhcp_server_id')
				->type('select')
				->label('DHCP server')
				->values($dhcp_servers);
		}
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		$filter_sql = $filter_form->as_sql();
		
		$dhcp_lease_model = new Dhcp_lease_Model;
		$total_dhcp_leases = $dhcp_lease_model->count_all_dhcp_leases($filter_sql);
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_dhcp_leases)
			$sql_offset = 0;	
		
		// query
		$dhcp_leases = $dhcp_lease_model->get_all_dhcp_leases(
			$sql_offset,
			$limit_results,
			$order_by,
			$order_by_direction,
			$filter_sql
		);
		
		// headline
		$headline = __('DHCP leases list');
		
		// grid of DHCP leases
		$grid = new Grid('dhcp_leases', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/dhcp_leases/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_dhcp_leases,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

		$grid->order_field('id')
			->label('ID')
			->class('center');

		$grid->order_field('ip_address')
			->label('IP address');

		$grid->order_link_field('subnet_id')
			->link('subnets/show', 'subnet_name')
			->label('Subnet');

		$grid->order_field('mac_address')
			->label('MAC address');

		$grid->order_field('start');

		$grid->order_field('end');

		$grid->order_field('count')
			->label('Requests count')
			->class('center');

		$grid->order_link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member');

		$grid->order_link_field('device_id')
			->link('devices/show', 'device_name')
			->label('Device');

		$actions = $grid->grouped_action_field();
		
		$actions->add_action('id')
			->icon_action('show')
			->url('dhcp_leases/show')
			->class('popup_link');
			
		$grid->datasource($dhcp_leases);
		
		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = breadcrumbs::add()->text( __('DHCP leases'));
		$view->content = new View('show_all');
		$view->content->headline = $headline;
		$view->content->table = $grid;
		$view->render(TRUE);
	} // end of show_all function
	
	/**
	 * Function shows DHCP lease.
	 * 
	 * @param integer $dhcp_lease_id
	 */
	public function show($dhcp_lease_id = null)
	{
		// bad parameter
		if (!$dhcp_lease_id)
			Controller::warning(PARAMETER);

		$dhcp_lease = new Dhcp_lease_Model($dhcp_lease_id);

		// record doesn't exist
		if (!$dhcp_lease->id)
			Controller::error(RECORD);

		$member = $dhcp_lease->get_member();
		$member_id = $member ? $member->id : NULL;
		
		// access control
		if (!$this->acl_check_view('Dhcp_leases_Controller', 'dhcp_leases', $member_id))
			Controller::error(ACCESS);

		$subnet = $dhcp_lease->get_subnet();
		$device = $dhcp_lease->get_device();
		
		$title = __('Detail of DHCP lease');

		$breadcrumbs = breadcrumbs::add()
			->link('dhcp_leases/show_all', 'DHCP leases')
			->text('Lease');

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('dhcp_leases/show');
		$view->content->headline = $title;
		$view->content->dhcp_lease = $dhcp_lease;
		$view->content->subnet = $subnet;
		$view->content->member = $member;
		$view->content->device = $device;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'rows' => array
					(
						array('label' => __('ID'), 'value' => $dhcp_lease->id),
						array(
							'label' => __('IP address'),
							'value' => $dhcp_lease->ip_address
						),
						array(
							'label'		=> __('Subnet'),
							'value'		=> $subnet
									? html::anchor('subnets/show/' . $subnet->id, $subnet->name)
									: NULL,
							'condition'	=> (bool) $subnet
						),
						array(
							'label' => __('MAC address'),
							'value' => $dhcp_lease->mac_address
						),
						array('label' => __('Start'), 'value' => $dhcp_lease->start),
						array('label' => __('End'), 'value' => $dhcp_lease->end),
						array(
							'label' => __('Requests count'),
							'value' => $dhcp_lease->count
						),
						array(
							'label'		=> __('Member'),
							'value'		=> $member
									? html::anchor('members/show/' . $member->id, $member->name)
									: NULL,
							'condition'	=> (bool) $member
						),
						array(
							'label'		=> __('Device'),
							'value'		=> $device
									? html::anchor('devices/show/' . $device->id, $device->name)
									: NULL,
							'condition'	=> (bool) $device
						),
						array(
							'label'		=> __('Hostname'),
							'value'		=> $dhcp_lease->hostname,
							'condition'	=> $dhcp_lease->hostname != ''
						),
						array(
							'label' => __('DHCP server'),
							'value' => html::anchor(
									'devices/show/' . $dhcp_lease->device_id,
									$dhcp_lease->device->name
							)
						),
					)
				)
			)
		);
		$view->render(TRUE);
	} // end of show
}
