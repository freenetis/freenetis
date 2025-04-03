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
 * Controller performs actions over subnets.
 * Subnet is small district or route with defined network address and mask.
 * 
 * @package Controller
 */
class Subnets_Controller extends Controller
{
	private $subnet_id = NULL;
	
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
	 * Redirects to show all
	 */
	public function index()
	{
		url::redirect('subnets/show_all');
	}

	/**
	 * Function shows all subnets.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param intereg $page
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'network_address',
			$order_by_direction = 'ASC', $page_word = null, $page = 1)
	{
		// access check
		if (!$this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}
		
		// check if subnets with DHCP server has set uped gateway
		$subnets = ORM::factory('subnet')->get_all_dhcp_subnets_without_gateway();
		
		if (count($subnets))
		{
			$subnet_links = array();
			foreach ($subnets as $s)
			{
				$subnet_links[] = html::anchor('subnets/show/' . $s->id, $s->name);
			}
			
			$m = 'These subnets have not configured gateway (%s), set them please.';
			status::mwarning($m, TRUE, implode(', ', $subnet_links));
		}
		
		
		$filter_form = new Filter_form('s');
		
		$filter_form->add('type')
			->type('select')
			->values(Subnet_Model::get_types());
		
		$filter_form->add('subnet_name')
			->callback('json/subnet_name');
		
		$filter_form->add('network_address')
			->type('network_address')
			->class(array
			(
				Filter_form::OPER_IS => 'ip_address',
				Filter_form::OPER_IS_NOT => 'ip_address',
				Filter_form::OPER_NETWORK_IS_IN => 'cidr',
				Filter_form::OPER_NETWORK_IS_NOT_IN => 'cidr',
			));
                
                $filter_form->add('netmask')
			->type('network_address');
		
		$filter_form->add('member_name')
			->label('Owner')
			->type('combo')
			->callback('json/member_name');
		
		$filter_form->add('redirect')
			->type('select')
			->label('Redirection')
			->values(arr::bool());
		
		$filter_form->add('dhcp')
			->type('select')
			->label('DHCP')
			->values(arr::bool());
		
		$filter_form->add('dns')
			->type('select')
			->label('DNS')
			->values(arr::bool());
		
		$filter_form->add('used')
			->type('number');

		$filter_form->add('speed_group_id')
			->type('select')
			->label('Speed group')
			->values(ORM::factory('speed_group')->tree_select_list());
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		// get count of records
		$subnet_model = new Subnet_Model();
		$total_subnets = $subnet_model->count_all_subnets($filter_form->as_sql());	
		
		// offset check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_subnets)
			$sql_offset = 0;
		
		// get records
		$query = $subnet_model->get_all_subnets(
				$sql_offset, (int) $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql()
		);

		// grid
		$grid = new Grid(url_lang::base().'devices', null, array(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang').'/subnets/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction ,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_subnets,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		)); 

		if ($this->acl_check_new('Subnets_Controller', 'subnet'))
		{
			$grid->add_new_button('subnets/add', __('Add new subnet'),
			array
			(
				'title' => __('Add new subnet')
			));
		}
		
		if ($this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			$grid->add_new_button('subnets/address_map/'.server::query_string(),
				__('Address map'),
				array
				(
					'title' => __('Address map'),
				),
				help::hint('address_map')
			);
		}
		
		$grid->order_field('id')
				->label(__('ID'));
				
		$grid->order_callback_field('type')
				->callback('subnet_type_field');
		
		$grid->order_field('subnet_name')
				->label('Subnet');
		
		$grid->order_callback_field('network_address')
				->label(__('Network address'))
				->callback('callback::network_address_field');
				
		$grid->order_field('prefix_length')
				->label('Prefix length')
				->class('center');

		if (Settings::get('qos_enabled'))
		{
			$grid->order_link_field('speed_group_id')
					->link('speed_groups/show', 'speed_group_name')
					->label('Speed group');

			$grid->order_link_field('regular_member_speed_class_id')
					->link('speed_classes/show', 'regular_member_speed_class_name')
					->label('Default speed class');

			if (Settings::get('self_registration'))
			{
				$grid->order_link_field('applicant_speed_class_id')
						->link('speed_classes/show', 'applicant_speed_class_name')
						->label('Default speed class for applicants');
			}
		}
		
		$grid->order_callback_field('member_id')
				->label(__('Owner').' '.help::hint('subnet_owner'))
				->callback('callback::member_field');
		
		// access control
		if ($this->acl_check_view('Subnets_Controller', 'redirect'))
		{
			$grid->order_field('redirect')
					->label(__('Redir'))
					->bool(arr::rbool())
					->class('center');
		}
		
		// access control
		if ($this->acl_check_view('Subnets_Controller', 'dhcp'))
		{
			$grid->order_callback_field('dhcp')
					->label(__('DHCP'))
					->callback('callback::boolean')
					->class('center')
					->help(help::hint('subnet_dhcp'));
		}
		
		// access control
		if ($this->acl_check_view('Subnets_Controller', 'dns'))
		{
			$grid->order_callback_field('dns')
					->label(__('DNS'))
					->callback('callback::boolean')
					->class('center')
					->help(help::hint('subnet_dns'));
		}
		
		$grid->order_callback_field('used')
				->label(__('Used'))
				->callback('callback::used_field')
				->class('center')
				->help(help::hint('subnet_used_ips'));
		
		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('subnets/show');
		}
		
		if ($this->acl_check_edit('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('subnets/edit')
					->class('popup_link');
		}
		
		if ($this->acl_check_delete('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('subnets/delete')
					->class('delete_link');
		}
		
		// load data
		$grid->datasource( $query ); 
		
		// view
		$view = new View('main');
		$view->breadcrumbs = __('Subnets');
		$view->title = $headline = __('Subnets list');
	 	$view->content = new View('show_all');
	   	$view->content->table = $grid;
        $view->content->headline = $headline;
        $view->render(TRUE);
	} // end of show all
	
	/**
	 * Function shows subnet.
	 * 
	 * @param integer $subnet_id
	 */
	public function show($subnet_id = NULL)
	{
		// param check
		if (!isset($subnet_id) || !is_numeric($subnet_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// access check
		if (!$this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}
		
		// load model
		$subnet = new Subnet_Model($subnet_id);
		
		// correct data?
		if (!$subnet->id)
		{
			Controller::error(RECORD);
		}
		
		// $subnet->network_address = network::str2bin("2a05:2100:87a0::");
		// $subnet->prefix_length = 64;
		$min_length = 32;
		
		$net = hexdec(substr(bin2hex($subnet->network_address), floor($subnet->prefix_length / 4)));
		$to = ($net + pow(2, $min_length - $subnet->prefix_length)) - 1;
		
		$empty = [(object) [
			'from' => $net,
			'to' => $to
		]];
		
		$used = [];
		$used_prefixes = [];
		
		$ip_addresses = ORM::factory('ip_address')->get_ip_addresses_of_subnet($subnet_id);
		
		foreach ($ip_addresses as $ip_address)
		{
			$host = hexdec(substr(bin2hex($ip_address->ip_address), floor($subnet->prefix_length / 4)));
			
			$last = $empty[count($empty) - 1];
			
			if($last->from < $host)
			{
				$last->to = $host - 1;
				
				$empty[] = (object) [
					'from' => $host + 1,
					'to' => $to
				];
				
				$used[] = (object) [
					'from' => $host,
					'to' => $host
				];
			}
			else
			{
				$last->from = $host + 1;
				// $last->prefixes[0]->net = $host + 1;
				
				if (!count($used))
				{
					$used[] = (object) [
						'from' => $host,
						'to' => $host
					];
				}
				else
					$used[count($used)-1]->to = $host;
				// debug::printr($used);
			}
		}
		
		foreach ($empty as $item)
		{
			$from = $item->from;
			
			while ($from <= $item->to)
			{
				for ($i=0; $i<=$min_length-$subnet->prefix_length; $i++)
				{					
					// debug::printr($from . " " . $item->to . " " . $net);
					// 
					$net = pow(2, $i);
					
					$cond = (fmod($from, $net) == 0) && ($from + $net <= ($item->to + 1));
					
					// debug::printr($from . " " .  $item->to . " " . $net . " " . (fmod($from, $net) == 0) . " " . ($from + $net <= $item->to));
					
					// if (!$cond)
					// 	break;
					// 
					if ($cond)
					{
						$length = $min_length - $i;
						$size = pow(2, $i);
					}
					else
					{
						// debug::printr($from . " " .  $item->to . " " . $net . " " . (fmod($from, $net) == 0) . " " . ($from + $net <= $item->to));
					}
					
				}
				
				debug::printr($from . " " . $length);
				
				$from += $size;
			}
		}
		
		// die();
		
		$total_available = pow(2, 32 - $subnet->prefix_length);
		
		// clouds of subnet
		$clouds = $subnet->get_clouds_of_subnet($subnet_id);
		
		$used = round(count($ip_addresses) / $total_available * 100, 1);

		// grid
		$grid = new Grid('subnets/show/'.$subnet_id, __('IP addresses'), array
		(
				'use_paginator' => false,
				'use_selector'	=> false
		));
		
		$grid->callback_field('ip_address')
				->label('IP address')
				->callback('ip_address_field', FALSE, FALSE, FALSE);
		
		$grid->callback_field('gateway')
				->help(help::hint('gateway'))
				->callback('boolean')
				->class('center');
		
		$grid->link_field('iface_id')
				->link('ifaces/show', 'mac', 'iface_name')
				->label('MAC');
		
		$grid->link_field('device_id')
				->link('devices/show', 'device_name')
				->label(__('Device'));
		
		$grid->field('device_type')
				->label(__('Type'));
		
		$grid->link_field('member_id')
				->link('members/show', 'member_name');

		$grid->link_field('speed_class_id')
				->link('speed_classes/show', 'speed_class_name')
				->label('Speed class');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->label('Show IP address')
				->url('ip_addresses/show')
				->class('popup_link');
		
		$actions->add_action()
				->icon_action('edit')
				->label('Edit IP address')
				->url('ip_addresses/edit')
				->class('popup_link');
		
		$actions->add_action()
				->icon_action('delete')
				->label('Delete IP address')
				->url('ip_addresses/delete')
				->class('delete_link');
		
		// load datasource
		$grid->datasource($ip_addresses);

		// bread crumbs
		$breadcrumbs[] = ($this->acl_check_view('Subnets_Controller','subnet')) ?
				html::anchor('subnets/show_all',__('Subnets')) : __('Subnets');
		$breadcrumbs[] = $subnet;
	
		// view
		$view = new View('main');
		$view->breadcrumbs = implode(' » ',$breadcrumbs);
		$view->title = $headline = __('Subnet').' '.$subnet->name;
		$view->content = new View('subnets/show');
		$view->content->subnet = $subnet;
		$view->content->clouds = $clouds;
		$view->content->grid = $grid;
		$view->content->headline = $headline;
		$view->content->total_available = $total_available;
		$view->content->total_used = count($ip_addresses);
		$view->content->used = $used;
		$view->render(TRUE);
	} // end of show

	/**
	 * Function adds subnet.
	 * 
	 * @param integer $cloud_id
	 */
	public function add($cloud_id = null, $speed_group_id = NULL) 
	{		
		// access check
		if (!$this->acl_check_new('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}
		
		// model
		$subnet_model = new Subnet_Model();

		$arr_members = arr::merge(
				array(NULL => '----- '.__('Select member').' -----'),
				arr::from_objects(ORM::factory('member')->get_all_members_to_dropdown())
		);

		$form = new Forge();
		
        $form->group('Basic data');
		
		$form->input('name')
				->label(__('Subnet name').':')
				->rules('required|length[3,250]');
		
        $form->input('network_address')
				->label(__('Network address').':')
				->rules('required|valid_ip_address')
				->callback(array($this, 'valid_netip'));
		
        $form->input('netmask')
				->label(__('Netmask').':')
				->rules('required|valid_ip_address');
		
        $form->input('OSPF_area_id')
				->label(__('OSPF area ID').':')
				->rules('valid_digit');
		
		// access control
        if ($this->acl_check_new('Subnets_Controller', 'redirect'))
		{
        	$form->dropdown('redirect')
					->label(__('Redirection enabled'))
					->options(arr::rbool())
					->selected(0);
		}
		
		// access control
        if ($this->acl_check_new('Subnets_Controller', 'dhcp'))
		{
			$form->dropdown('dhcp')
					->label('DHCP server')
					->help(help::hint('subnet_dhcp'))
					->options(arr::rbool());
		}
		
		// access control
        if ($this->acl_check_new('Subnets_Controller', 'dns'))
		{
			$form->dropdown('dns')
					->label('DNS server')
					->help(help::hint('subnet_dns'))
					->options(arr::rbool());
		}
		
		// access control
        if (Settings::get('qos_enabled') && $this->acl_check_new('Subnets_Controller', 'qos'))
		{
			$speed_groups = array
			(
				NULL => '---- ' . __('Select speed group') . ' -----'
			) + ORM::factory('speed_group')->tree_select_list();

			if (!$speed_group_id)
				$speed_group_id = Settings::get('default_speed_group');

			$form->dropdown('speed_group_id')
					->options($speed_groups)
					->selected($speed_group_id)
					->label('Speed group');

			$speed_classes = array
			(
				NULL => '---- ' . __('Select class') . ' -----'
			) + ORM::factory('speed_class')->select_list();

			$form->dropdown('regular_member_speed_class_id')
					->options($speed_classes)
					->selected(Settings::get('default_regular_member_speed_class'))
					->label('Default speed class');

			if (Settings::get('self_registration'))
			{
				$form->dropdown('applicant_speed_class_id')
					->options($speed_classes)
					->selected(Settings::get('default_applicant_speed_class'))
					->label('Default speed class for applicants');
			}
		}

		$form->dropdown('member_id')
				->label(__('Owner').' '.help::hint('subnet_owner'))
				->options($arr_members)
				->filter_button('members');

		// add cloud to subnet
		$cloud = new Cloud_Model();
		
		// add from cloud
		if ($cloud_id)
		{
			$cloud->find($cloud_id);
			
			if (!$cloud->id)
			{
				Controller::error(RECORD);
			}
			
			$form->dropdown('cloud')
					->label(__('Cloud'))
					->options(array($cloud_id => $cloud->name))
					->rules('required');
		}
		else
		{
			$first = array('0' => '----- '.__('Select area').' -----');
			$arr_clouds = $first + $cloud->select_list('id', 'name');
			
			$form->dropdown('cloud')
					->label(__('Cloud'))
					->options($arr_clouds);
		}

        $form->submit('Save');
		
		// validation
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				// model
				$subnet_model = new Subnet_Model();
				// transaction start
				$subnet_model->transaction_start();
				
				// add subnet
				$subnet_model->name = $form_data['name'];
				$subnet_model->network_address = $form_data['network_address'];
				$subnet_model->netmask = $form_data['netmask'];
				$subnet_model->OSPF_area_id = $form_data['OSPF_area_id'];
				
				$subnet_model->member_id = (int) $form_data['member_id'];
				
				// access control
				if ($this->acl_check_new('Subnets_Controller', 'dhcp'))
				{
					$subnet_model->dhcp = $form_data['dhcp'];
				}
				
				// access control
				if ($this->acl_check_new('Subnets_Controller', 'dns'))
				{
					$subnet_model->dns = $form_data['dns'];
				}
				
				// access control
				if (Settings::get('qos_enabled') && $this->acl_check_new('Subnets_Controller', 'qos'))
				{
					$subnet_model->speed_group_id = $form_data['speed_group_id'];
					$subnet_model->regular_member_speed_class_id = $form_data['regular_member_speed_class_id'];

					if (Settings::get('self_registration'))
					{
						$subnet_model->applicant_speed_class_id = $form_data['applicant_speed_class_id'];
					}
				}
				
				if ($subnet_model->dhcp)
				{
					$subnet_model->dhcp_expired = 1;
				}

				// access control
				if ($this->acl_check_new('Subnets_Controller', 'redirect'))
				{
					$subnet_model->redirect = $form_data['redirect'];
				}

				// save
				$subnet_model->save_throwable();
				
				$cloud = (int) $form_data['cloud'];
				
				// cloud		
				if ($cloud)
				{
					$cloud_model = new Cloud_Model($cloud);

					if ($cloud_model->id)
					{
						$cloud_model->add($subnet_model);
						$cloud_model->save_throwable();
					}
				}
				
				// commit transaction
				$subnet_model->transaction_commit();
				
				// correct add
				status::success('Subnet has been successfully saved.');
				// update anabled
				Allowed_subnets_Controller::update_enabled(
					$subnet_model->member_id, array($subnet_model->id)
				);
				
				$this->redirect('show', $subnet_model->id);
			}
			catch (Exception $e)
			{
				// roolback
				$subnet_model->transaction_rollback();
				Log::add_exception($e);
				// correct add
				status::error('Error - cannot save subnet.');
				$this->redirect('show_all');
			}
		}
		else
		{
			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
					->link('subnets/show_all', 'Subnets',
							$this->acl_check_view('Subnets_Controller','subnet'))
					->text('Add new');

			// view
			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline = __('Add new subnet');
			$view->subnet = isset($subnet_model) && $subnet_model->id ? $subnet_model : NULL;
			$view->content = new View('form');
			$view->content->form = $form->html();
			$view->content->headline = $headline;
			$view->render(TRUE);
		}
	} // end of add

	/**
	 * Function edits subnet.
	 * 
	 * @param integer $subnet_id
	 */
	public function edit($subnet_id = NULL) 
	{	
		// param check
		if (!$subnet_id || !is_numeric($subnet_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// access check
		if (!$this->acl_check_edit('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}
		
		// model
		$subnet_model = new Subnet_Model($subnet_id);
		
		// record exists?
		if (!$subnet_model->id)
		{
			Controller::error(RECORD);
		}
		
		$this->subnet_id = $subnet_model->id;
		
		$types = array
		(
			NULL => '----- ' .__('Select type') . ' -----'
		) + Subnet_Model::get_types();

		$arr_members = arr::merge(
				array(NULL => '----- '.__('Select member').' -----'),
				arr::from_objects(ORM::factory('member')->get_all_members_to_dropdown())
		);

		// form
		$form = new Forge('subnets/edit/'.$subnet_id);
		
        $form->group('Basic data');
		
		$form->input('name')
				->label(__('Subnet name').':')
				->rules('required|length[3,250]')
				->value($subnet_model->name);
				
		$form->dropdown('type')
				->options($types)
				->selected($subnet_model->type)
				->rules('required');
		
        $form->input('network_address')
				->label(__('Network address').':')
				->rules('required|valid_ip_address')
				->callback(array($this, 'valid_network_address'))
				->value(network::bin2str($subnet_model->network_address));
		
        $form->input('prefix_length')
				->label(__('Prefix length').':')
				->rules('required')
				->callback(array($this, 'valid_prefix_length'))
				->value($subnet_model->prefix_length);
		
        $form->input('OSPF_area_id')
				->label(__('OSPF area ID').':')
				->rules('valid_digit')
				->value($subnet_model->OSPF_area_id);
		
		// access control
        if ($this->acl_check_edit('Subnets_Controller', 'redirect'))
		{
        	$form->dropdown('redirect')
					->label(__('Redirection enabled'))
					->options(arr::rbool())
					->selected($subnet_model->redirect);
		}
		
		// access control
		if ($this->acl_check_edit('Subnets_Controller', 'dhcp'))
		{
			$form->dropdown('dhcp')
					->label('DHCP server')
					->help(help::hint('subnet_dhcp'))
					->options(arr::rbool())
					->selected($subnet_model->dhcp);
		}
		
		// access control
		if ($this->acl_check_edit('Subnets_Controller', 'dns'))
		{
			$form->dropdown('dns')
					->label('DNS server')
					->help(help::hint('subnet_dns'))
					->options(arr::rbool())
					->selected($subnet_model->dns);
		}
		
		// access control
		if ($this->acl_check_edit('Subnets_Controller', 'qos'))
		{
			$speed_groups = array
			(
				NULL => '---- ' . __('Select speed group') . ' -----'
			) + ORM::factory('speed_group')->tree_select_list();

			$form->dropdown('speed_group_id')
					->options($speed_groups)
					->selected($subnet_model->speed_group_id)
					->label('Speed group');

			$speed_classes = array
			(
				NULL => '---- ' . __('Select class') . ' -----'
			) + ORM::factory('speed_class')->select_list();

			$form->dropdown('regular_member_speed_class_id')
					->options($speed_classes)
					->selected($subnet_model->regular_member_speed_class_id)
					->label('Default speed class');

			if (Settings::get('self_registration'))
			{
				$form->dropdown('applicant_speed_class_id')
					->options($speed_classes)
					->selected($subnet_model->applicant_speed_class_id)
					->label('Default speed class for applicants');
			}
		}

		$form->dropdown('member_id')
				->label(__('Owner').' '.help::hint('subnet_owner'))
				->options($arr_members)
				->selected($subnet_model->member->id)
				->filter_button('members');
		
        $form->submit('Update');

		// validate form
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			$ip_address_model = new Ip_address_Model();
			
			try
			{
				$subnet_model->transaction_start();
				
				$old_member_id = $subnet_model->member_id;
				
				$subnet_model->name = $form_data['name'];
				$subnet_model->network_address = network::str2bin($form_data['network_address']);
				$subnet_model->prefix_length = $form_data['prefix_length'];
				$subnet_model->OSPF_area_id = $form_data['OSPF_area_id'];
				$subnet_model->dhcp_expired = 1;
				
				$subnet_model->member_id = $form_data["member_id"];
				
				// access control
				if ($this->acl_check_edit('Subnets_Controller', 'redirect'))
				{
					$subnet_model->redirect = $form_data['redirect'];
				}
				
				// access control
				if ($this->acl_check_edit('Subnets_Controller', 'dhcp'))
				{
					$subnet_model->dhcp = $form_data['dhcp'];
				}
				
				// access control
				if ($this->acl_check_edit('Subnets_Controller', 'dns'))
				{
					$subnet_model->dns = $form_data['dns'];
				}
				
				// access control
				if ($this->acl_check_edit('Subnets_Controller', 'qos'))
				{
					$subnet_model->speed_group_id = $form_data['speed_group_id'];
					$subnet_model->regular_member_speed_class_id = $form_data['regular_member_speed_class_id'];
					
					if (Settings::get('self_registration'))
					{
						$subnet_model->applicant_speed_class_id = $form_data['applicant_speed_class_id'];
					}
				}

				$subnet_model->save_throwable();
				
				Allowed_subnets_Controller::update_enabled(
					$subnet_model->member_id, array($subnet_model->id)
				);
				
				Allowed_subnets_Controller::update_enabled(
					$old_member_id, NULL, NULL, array($subnet_model->id)
				);
				
				$subnet_model->transaction_commit();
				
				status::success('Subnet has been successfully updated.');
			}
			catch (Exception $e)
			{
				$subnet_model->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - subnet has not been successfully updated.');
			}
			
			$this->redirect('subnets/show/' . $subnet_id);
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
					->link('subnets/show_all', 'Subnets',
							$this->acl_check_view('Subnets_Controller','subnet'))
					->disable_translation()
					->link('subnets/show/'.$subnet_model->id, $subnet_model,
							$this->acl_check_view('Subnets_Controller','subnet'))
					->enable_translation()
					->text('Edit');

			// view
			$view = new View('main');
			$view->title = $headline = __('Edit subnet').' - '. $subnet_model->name;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->form = $form->html();
			$view->content->headline = $headline;
			$view->render(TRUE);
		}
	}

	/**
	 * Function deletes subnet. Subnet is deleted with all of its ip addresses
	 * 
	 * @author Michal Kliment
	 * @param integer $subnet_id id of subnet to delete
	 */
	public function delete($subnet_id = NULL)
	{
		// param check
		if (!$subnet_id || !is_numeric($subnet_id))
		{
			Controller::warning(PARAMETER);
		}

		// access check
		if (!$this->acl_check_delete('Subnets_Controller', 'subnet'))
		{
				Controller::error(ACCESS);
		}

		// model
		$subnet_model = new Subnet_Model($subnet_id);

		// exists
		if (!$subnet_model->id)
		{
			Controller::error(RECORD);
		}

		// find ip addresses of subnet, in this relation 1:n ORM works
		$ips = $subnet_model->ip_addresses;

		$ip_address_model = new Ip_address_Model();
		
		if ($ip_address_model->count_all_ip_addresses_without_member_by_subnet(
				$subnet_model->id
			))
		{
			status::warning('Subnet still has at least one ip address.');
		}
		else
		{
			if ($subnet_model->subnets_owner->id)
			{
				$ip_address_model->delete_ip_addresses_by_subnet_member(
						$subnet_model->id, $subnet_model->subnets_owner->member_id
				);
				$subnet_model->subnets_owner->delete();
			}

			foreach ($subnet_model->allowed_subnets as $allowed_subnet)
			{
				$member_id = $allowed_subnet->member_id;
				$allowed_subnet->delete();
				Allowed_subnets_Controller::update_enabled($member_id);
			}

			if ($subnet_model->delete())
			{
				status::success('Subnet has been successfully deleted.');
			}
			else
			{
				status::error('Error - cant delete subnet.');
			}
		}

		$this->redirect('subnets/show_all');
	}

	/**
	 * Function to draw address map
	 * 
	 * @author Michal Kliment
	 */
	public function address_map()
	{
		// access control
		if (!$this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}
		
		$filter_form = new Filter_form('s');
		$filter_form->autoload();

		$subnet_model = new Subnet_Model();
		$total_subnets = $subnet_model->count_all_subnets();
		$subnets = $subnet_model->get_all_subnets(
				0, $total_subnets, 'cidr', 'ASC', $filter_form->as_sql()
		);

		// containts subnets itself
		$arr_subnets = array();
		
		// contains lengths of subnets
		$arr_subnet_lengths = array();
		
		// contains ranges of subnets (for not print empty lines)
		$arr_subnet_ranges = array();
		
		// contains colors for subnets
		$background_colors = array();

		foreach ($subnets as $subnet)
		{
			/* @var $nas array Newtworks Address Segments */
			$nas = explode('.', $subnet->network_address);
			/* @var $ns array Newtwors Segments */
			$ns = explode('.', $subnet->netmask);

			$arr_subnets[$nas[0]][$nas[1]][$nas[2]][$nas[3]] = $subnet;
			
			$arr_subnet_lengths[$nas[0]][$nas[1]][$nas[2]][$nas[3]] =
				(256 - $ns[0]) * (256 - $ns[1]) * (256 - $ns[2]) * (256 - $ns[3]);
			
			$background_colors[$nas[0]][$nas[1]][$nas[2]][$nas[3]] =
				special::RGB(rand(50, 150), $nas[2], $nas[3]);
		}
		
		// address ranges from settings is used
		if (Settings::get('address_ranges') != '')
		{
			$ranges = explode(",", Settings::get('address_ranges'));
			
			foreach ($ranges as $range_address)
			{
				// address contains / => it's in CIDR format
				if (strpos($range_address, '/') !== FALSE)
				{
					// split address and mask
					list ($range_address, $range_mask) = explode('/', $range_address);
				}
				// address is without / => it's single address
				else
					$range_mask = 32;

				$range_start = $range_address;
				$range_end = long2ip(ip2long($range_address) + (~ip2long(network::cidr2netmask($range_mask)) & 0xffffffff));

				// range start segments
				$rss = explode(".", $range_start);
				
				// range end segments
				$res = explode(".", $range_end);
				
				$arr_subnet_ranges[$rss[0]][$rss[1]]['start'] = $rss[2];
				
				$arr_subnet_ranges[$res[0]][$res[1]]['end'] = $res[2];
				
				$arr_subnet_ranges[$res[0]][$res[1]]['address'] = $range_address.'/'.$range_mask;
			}
		}
		
		// view
		$view = new View('subnets/address_map');
		$view->subnets = $arr_subnets;
		$view->lengths = $arr_subnet_lengths;
		$view->ranges = $arr_subnet_ranges;
		$view->background_colors = $background_colors;
		$view->render(TRUE);
	}
	

	/**
	 * Callback function validates ip address.
	 * 
	 * @param object $input
	 */
	public function valid_network_address($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$network_address = network::str2bin($input->value);
		
		// check if network address is valid
		if ($network_address === FALSE)
		{
			$input->add_error('required', __('Invalid network address'));
			return false;
		}
		
		$type = (int) $this->input->post('type');
		
		// check if network address matches subnet type
		if (
			($type == Subnet_Model::TYPE_IPV4 && !valid::ipv4_address($input->value)) ||
			($type == Subnet_Model::TYPE_IPV6 && !valid::ipv6_address($input->value))
		)
		{
			$input->add_error('required', __('Invalid network address'));
			return false;
		}
		
		$prefix_length = (int) $this->input->post('prefix_length');
		
		// validate network address
		$result = ORM::factory('subnet')->validate_network_address(
			$this->subnet_id,
			$input->value,
			$prefix_length
		);
		
		// check if network address is valid
		if (!$result->valid)
		{
			$input->add_error('required', __('Invalid network address'));
			return false;
		}
		
		// check if network address is unique
		if (!$result->uniq)
		{
			$input->add_error('required', __(
				'Network address collides with another subnet.'
			));
		}
		
		if (!ORM::factory('ip_address')->validate_ip_addresses_of_subnet(
			$this->subnet_id,
			$input->value,
			$prefix_length
		))
		{
			$input->add_error('required', __(
				'There is at least one ip address of subnet which not belong to subnet range'
			));
		}
		
		return;

		// default network adress ranges are set
		if (($ranges = Settings::get('address_ranges')) != '')
		{
			// transform string to array
			$ranges = explode(',', $ranges);

			$matches = 0;
			foreach ($ranges as $range_address)
			{
				// address contains / => it's in CIDR format
				if (strpos($range_address, '/') !== FALSE)
				// split address and mask
					list ($range_address, $range_mask) = explode('/', $range_address);
				// address is without / => it's single address
				else
					$range_mask = 32;

				$range_start = ip2long($range_address);
				$range_end = $range_start + (~ip2long(network::cidr2netmask($range_mask)) & 0xffffffff) + 1;

				// match
				if ($net_start >= $range_start && $net_end <= $range_end)
					$matches++;
			}

			// no matches - error!
			if (!$matches)
			{
				$input->add_error('required', __(
					'Network address does not match any address ranges.'
				));
			}
		}		
	}
	
	public function valid_prefix_length($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
	}
	
}
