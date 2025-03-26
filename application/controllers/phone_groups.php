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
 * Controller performs actions over phone groups.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Phone_groups_Controller extends Controller
{
	/**
	 * Check if phone invoices are enabled
	 * 
	 * @author Jan Dubina
	 */
	public function __construct()
	{
		parent::__construct();
		
	    // phone invoices are not enabled, quit
	    if (!Settings::get('phone_invoices_enabled'))
			Controller::error(ACCESS);
	}
	
	/**
	 * Index redirects to phone groups show all
	 */
	public function index()
	{
		url::redirect('phone_groups/show_all');
	}
	
	/**
	 * Shows all phone groups table
	 * 
	 * @author Jan Dubina
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'id', $order_by_direction = 'ASC',
			$page_word = null, $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'member', 'name', 'type'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$filter_form = Phone_groups_Controller::create_filter_form();
		
		$phone_group_model = new Phone_group_Model();

		$total_phone_groups = $phone_group_model->count_all_phone_groups($filter_form->as_sql());
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_phone_groups)
			$sql_offset = 0;

		$phone_groups = $phone_group_model->get_all_phone_groups(
				$sql_offset, $limit_results, $order_by, 
				$order_by_direction, $filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/phone_groups/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		// create grid
		$grid = new Grid('invoices', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_phone_groups,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));

		// access control
		if ($this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
		{
			$grid->add_new_button('phone_groups/add', __('Add new phone group'));
		}
		
		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_callback_field('member_name')
				->callback('callback::member_field');
		
		$grid->order_callback_field('type')
				->callback('callback::phone_group_type_field');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('phone_groups/show');
		}

		// access control
		if ($this->acl_check_edit('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('phone_groups/edit');
		}

		// access control
		if ($this->acl_check_delete('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('phone_groups/delete')
					->class('delete_link');
		}
		
		$grid->datasource($phone_groups);

		$view = new View('main');
		$view->title = __('List of all phone groups');
		$view->breadcrumbs = __('Phone groups');
		$view->content = new View('show_all');
		$view->content->headline = __('List of all phone groups');
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows members phone groups
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_by_member($member_id = null)
	{
		if (!$member_id || !is_numeric($member_id))
			Controller::error (PARAMETER);
		
		$member = new Member_Model($member_id);
		
		if (!$member || !$member->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Phone_groups_Controller', 'phone_groups', $member->id))
			Controller::Error(ACCESS);
		
		$phone_group_model = new Phone_group_Model();
		$phone_groups = $phone_group_model->get_members_phone_groups($member->id);
		
		$total_phone_groups = $phone_groups->count();
		
		// create grid
		$grid = new Grid('invoices', '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false,
				'total_items'				=> $total_phone_groups,
		));

		// access control
		if ($this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
		{
			$grid->add_new_button('phone_groups/add/'.$member_id, __('Add new phone group'));
		}
		
		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_callback_field('type')
				->callback('callback::phone_group_type_field');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Phone_groups_Controller', 'phone_groups', $member->id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('phone_groups/show');
		}

		// access control
		if ($this->acl_check_edit('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('phone_groups/edit');
		}

		// access control
		if ($this->acl_check_delete('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('phone_groups/delete')
					->class('delete_link');
		}
		
		$grid->datasource($phone_groups);

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->link('members/show/' . $member->id,
						$member,
						$this->acl_check_view('Members_Controller','members', $member->id))
				->text('Phone groups');
		
		$view = new View('main');
		$view->title = __('Phone groups of member') . ' ' . $member->name;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('show_all');
		$view->content->headline = __('Phone groups of member') . ' ' . $member->name;
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows phone group
	 * 
	 * @author Jan Dubina
	 * @param integer $phone_group_id id of phone group to show
	 */
	public function show($phone_group_id = NULL)
	{
		// bad parameter
		if (!$phone_group_id)
			Controller::warning (PARAMETER);
		
		$phone_group = new Phone_group_Model($phone_group_id);

		// record doesn't exist
		if (!$phone_group->id)
			Controller::error (RECORD);

		// access control
		if (!$this->acl_check_view(
			'Phone_groups_Controller',
			'phone_groups',
			$phone_group->member_id
		))
		{
			Controller::error(ACCESS);
		}
		
		if ($phone_group->type == Phone_group_Model::TYPE_PRIVATE)
		{
			$members_fee_model = new Members_fee_Model();
			
			$members_fees = $members_fee_model->get_all_members_fees_by_phone_group_id(
				$phone_group->id
			);
			
			// create grid for members fees
			$members_fees_grid = new Grid('phone_group_numbers', NULL, array
			(
					'use_paginator'	=> false,
					'use_selector'	=> false
			));
			
			// access control
			if ($this->acl_check_new('Members_Controller', 'fees', $phone_group->member_id))
			{
				$members_fees_grid->add_new_button(
						'members_fees/add/'.$phone_group->member_id.'/85',
						__('Add new'),
						array('class' => 'popup_link')
				);
			}
			
			$members_fees_grid->field('id');
			
			$members_fees_grid->callback_field('amount')
					->label(__('Fee'))
					->callback('callback::money', 'print_zero');
			
			$members_fees_grid->callback_field('fee_name')
					->label(__('Name'))
					->callback('callback::fee_name_field');
			
			$members_fees_grid->field('activation_date');
			
			$members_fees_grid->field('deactivation_date');
			
			$members_fees_grid->callback_field('status')
					->class('center')
					->callback('callback::fee_status_field');
			
			$members_fees_grid->callback_field('invoicing')
					->label(__('Invoicing'))
					->callback('callback::enabled_field')
					->class('center');
			
			$members_fees_grid->callback_field('invoicing_period')
					->label(__('Invoicing period'))
					->callback('callback::invoicing_period_field');
			
			$members_fees_grid->callback_field('contract_id')
					->label('Contract')
					->callback('callback::contract_field');
			
			$actions = $members_fees_grid->grouped_action_field();
			
			// access control
			if ($this->acl_check_view('Members_Controller', 'fees', $phone_group->member_id))
			{
				$actions->add_conditional_action()
						->icon_action('show')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/show');
			}
			
			// access control
			if ($this->acl_check_edit('Members_Controller', 'fees', $phone_group->member_id))
			{
				$actions->add_conditional_action()
						->icon_action('edit')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/edit')
						->class('popup_link');
			}

			// access control
			if ($this->acl_check_delete('Members_Controller', 'fees', $phone_group->member_id))
			{
				$actions->add_conditional_action()
						->icon_action('delete')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/delete')
						->class('delete_link');
			}
			
			$members_fees_grid->datasource($members_fees);
		}
		
		$phone_group_model = new Phone_group_Model();
		
		$phone_numbers = $phone_group_model->get_numbers_in_group(
			$phone_group->id
		);

		// create grid for phone numbers
		$ngrid = new Grid('phone_group_numbers', NULL, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));


		$ngrid->order_field('id');
		
		$ngrid->field('number');
		
		$ngrid->field('name');
		
		$actions = $ngrid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Users_Controller', 'additional_contacts'))
		{
			$actions->add_action('user_id')
					->icon_action('show')
					->url('contacts/show_by_user');
		}

		// access control
		if ($this->acl_check_delete('Phone_groups_Controller', 'phone_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('phone_groups/delete_phone_number')
					->class('delete_link');
		}

		$ngrid->datasource($phone_numbers);

		// create grid for invoices
		$phone_invoice_user = new Phone_invoice_user_Model();
		
		/**
		 * @todo Add function to print all invoices of phone group
		 */
		$phone_invoices = array();

		$igrid = new Grid('phone_group_numbers', NULL, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));

		$igrid->order_field('id');
		
		$igrid->order_field('date_of_issuance')
				->label(__('Date of issue'));
		
		$igrid->order_field('billing_period_from');
		
		$igrid->order_field('billing_period_to');
		
		if ($phone_group->type == Phone_group_Model::TYPE_PRIVATE)
		{
			
			$igrid->order_callback_field('members_fee_id')
				->callback('phone_invoice_members_fee')
				->label('Tariff');
		}
		else
		{	
			$igrid->order_callback_field('price_company')
					->label(__('Company') . '&nbsp;' . help::hint('price_tax'))
					->callback('callback::money', 'no_transfer', 'print_zero');
		}
		
		$actions = $igrid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Phone_groups_Controller', 'phone_groups', 
									$phone_group->member_id))
		{
			$actions->add_action()
					->icon_action('show')
					->label('Show details')
					->url('phone_invoices/show_group_details2/' . $phone_group->id);
		}
		
		if ($this->acl_check_view('Phone_invoices_Controller', 'phone_invoices', $phone_group->member_id))
		{
			$actions->add_action('invoice_id')
					->icon_action('money')
					->label('Show invoice')
					->url('invoices/show');
		}
		
		if ($this->acl_check_new('Phone_invoices_Controller', 'phone_invoices', $phone_group->member_id))
		{
			$actions->add_conditional_action()
					->condition('is_not_invoiced')
					->icon_action('import')
					->label('Show invoice')
					->url('phone_groups/generate_invoice/'.$phone_group->id);
		}
		

		$igrid->datasource($phone_invoices);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('phone_groups/show_all', 'Phone groups',
						$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
				->text($phone_group);

		$view = new View('main');
		$view->title = __('Show phone group');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_groups/show');
		$view->content->headline = __('Show phone group');
		$view->content->phone_group = $phone_group;
		$view->content->member = $phone_group->member;
		$view->content->members_fees_grid = isset($members_fees_grid) ? $members_fees_grid : '';
		$view->content->ngrid = $ngrid;
		$view->content->igrid = $igrid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new phone group
	 * 
	 * @author Jan Dubina
	 */
	public function add($member_id = NULL, $type = NULL)
	{
		// member is set
		if ($member_id)
		{
			// bad parameter
			if (!is_numeric($member_id))
				Controller::warning (ACCESS);
			
			$member = new Member_Model($member_id);
			
			// record doesn't exist
			if (!$member->id)
				Controller::error (RECORD);
			
			// access rights
			if (!$this->acl_check_new('Phone_groups_Controller', 'phone_groups', $member->id))
				Controller::error(ACCESS);
			
			$name = $member->name;
		}
		else
		{
		
			// access rights
			if (!$this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
				Controller::error(ACCESS);

			//get members
			$member_model = new Member_Model();
			$members = $member_model->get_members_without_phone_group()->as_array();

			$arr_members = array
			(
				NULL => '----- '.__('Select member').' -----'
			);

			foreach ($members as $member)
				$arr_members[$member->id] = $member->name;
			
			$name = '';
		}
		
		//get phone group types
		$types = Phone_group_Model::get_types();
		
		// type is set
		if ($type)
		{
			// unknown type
			if (!array_key_exists($type, $types))
				Controller::error (RECORD);
		}
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		if (!$member_id)
		{
			$this->form->dropdown('member_id')
				->label('Member')
				->rules('required')
				->options($arr_members)
				->style('width:200px');
		}
		else
		{
			$this->form->hidden('member_id')
				->value($member_id);
		}

		$this->form->input('name')
				->rules('required|length[3,200]')
				->value($name);
		
		if (!$type)
		{
			$this->form->dropdown('type')
				->rules('required')
				->options($types)
				->style('width:200px');
		}
		else
		{
			$this->form->hidden('type')
				->value($type);
		}

		$this->form->submit('Add');
		

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new phone group
			$phone_group = new Phone_group_Model();
			
			try
			{
				$phone_group->transaction_start();
				
				$phone_group->name = $form_data['name'];
				$phone_group->member_id = $form_data['member_id'];
				$phone_group->type = $form_data['type'];
				
				$phone_group->save_throwable();
				
				$phone_group->transaction_commit();
				status::success('Phone group has been successfully added');
				
				$this->redirect('show', $phone_group->id);
			}
			catch (Exception $e)
			{
				$phone_group->transaction_rollback();
				status::error('Error - cannot add phone group.');
				
				$this->redirect('phone_groups/show_all');
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('phone_groups/show_all', 'Phone groups',
							$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
					->text('Add new phone group');

			$view = new View('main');
			$view->title = __('Add new phone group');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new phone group');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits phone group
	 * 
	 * @author Jan Dubina
	 * @param integer $phone_group_id	id of phone group to edit
	 */
	public function edit($phone_group_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Phone_groups_Controller', 'phone_groups'))
			Controller::Error(ACCESS);

		$phone_group = new Phone_group_Model($phone_group_id);

		if (!$phone_group_id || !$phone_group->id)
			url::redirect('phone_groups');

		//get types
		$types = Phone_group_Model::get_types();
		
		//get members
		$member_model = new Member_Model();
		$members = $member_model->get_members_without_phone_group()->as_array();
		
		$arr_members = array($phone_group->member_id => $phone_group->member->name);
		
		foreach ($members as $member)
			$arr_members[$member->id] = $member->name;
		
		asort($arr_members);
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->input('name')
				->rules('required|length[3,200]')
				->value($phone_group->name);
		
		$this->form->dropdown('member_id')
				->label('Member')
				->rules('required')
				->options($arr_members)
				->style('width:200px')
				->selected($phone_group->member_id);
		
		$this->form->dropdown('type')
				->rules('required')
				->options($types)
				->style('width:200px')
				->selected($phone_group->type);

		$this->form->submit('Edit');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			try
			{
				$phone_group->transaction_start();
				
				$phone_group->name = $form_data['name'];
				$phone_group->member_id = $form_data['member_id'];
				$phone_group->type = $form_data['type'];
				
				$phone_group->save_throwable();
				
				$phone_group->transaction_commit();
				status::success('Phone group has been successfully updated.');
			}
			catch (Exception $e)
			{
				$phone_group->transaction_rollback();
				status::error('Error - cannot update phone group.');
			}
			
			$this->redirect('show', $phone_group->id);
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('phone_groups/show_all', 'Phone groups',
						$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
				->link('phone_groups/show/' . $phone_group->id,
						$phone_group,
						$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
				->text('Edit phone group');

		$view = new View('main');
		$view->title = __('Edit phone group');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit phone group');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes phone group
	 * 
	 * @author Jan Dubina
	 * @param integer $phone_group_id	id of phone group to delete
	 */
	public function delete($phone_group_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Phone_groups_Controller', 'phone_groups'))
			Controller::Error(ACCESS);
		
		$phone_group = new Phone_group_Model($phone_group_id);

		if (!$phone_group_id || !$phone_group->id)
			url::redirect('phone_groups');

		if ($phone_group->delete())
			status::success('Phone group has been successfully deleted');
		else
			status::error('Error - cannot delete phone group');
		
		url::redirect('phone_groups/show_all');
	}
	
	/**
	 * Static function for creating filter form
	 * due to this filter is used in multiple controllers
	 * 
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{	
		// filter form
		$filter_form = new Filter_form('pg');
		
		$filter_form->add('name')
				->callback('json/phone_group_name');
		
		$filter_form->add('member_name')
				->callback('json/member_name');

		$filter_form->add('type')
				->type('select')
				->values(Phone_group_Model::get_types());
		
		return $filter_form;
	}
	
	/**
	 * Adds new number to phone group
	 * 
	 * @param integer $phone_group_id
	 * 
	 * @author Jan Dubina
	 */
	public function add_phone_number($phone_group_id)
	{
		// access rights
		if (!$this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
			Controller::Error(ACCESS);
		
		$phone_group = new Phone_group_Model($phone_group_id);
		
		if (!$phone_group_id || !$phone_group->id)
			Controller::error (PARAMETER);
		
		//get phone numbers
		$phone_group_model = new Phone_group_Model();
		$numbers = $phone_group_model->get_all_phone_numbers_without_group();

		//get default country
		$def_country = new Country_Model(Settings::get('default_country'));
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Phone number');
		
		$this->form->input('number_input')
				->rules('length[3,20]')
				->value($def_country->country_code)
				->callback(array($this, 'valid_phone_number'));

		$this->form->submit('Add');
		

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			$phone_group->transaction_start();

			try
			{
				if (!empty($form_data['number_select']))
				{
					$phone_group->add(new Contact_Model($form_data['number_select']));
				}
				else
				{
					$phone_number = phone::get_phone_number($form_data['number_input']);
					$phone_number_cc = phone::get_phone_number($form_data['number_input'], false);

					$contact_model = new Contact_Model();
					$contacts = $contact_model->find_contacts(Contact_Model::TYPE_PHONE,
																	$phone_number);

					$found = false;

					foreach ($contacts as $c)
					{
						$contact = new Contact_Model($c->id);
						$country_code = $contact->get_phone_prefix();

						if (empty($country_code))
							$country_code = $def_country->country_code;

						if ($country_code . $phone_number == $phone_number_cc)
						{
							$found = true;
							break;
						}
					}

					if (!$found)
					{
						$country_model = new Country_Model();
						$country = ORM::factory('country', $country_model->find_phone_country_id($phone_number_cc));

						$contact = new Contact_Model();
						$contact->type = Contact_Model::TYPE_PHONE;
						$contact->value = $phone_number;
						$contact->save_throwable();

						$contact->add($country);

						$contact->save_throwable();
					}

					$piu = new Phone_invoice_user_Model();
					$users = $piu->where(array
						(
							'contact_id' => null
						)
					)->find_all();

					foreach ($users as $u)
					{
						$u->contact_id = $contact->id;
						$u->save_throwable();
					}

					if (count($contact->phone_groups) != 0)
					{
						status::error('Phone number is already assigned to another phone group.');
						$this->redirect('phone_groups/show/' . $phone_group->id);
					}

					$phone_group->add($contact);
				}

				$phone_group->save_throwable();
				$phone_group->transaction_commit();

				status::success('Phone number has been successfully added');
			}
			catch (Exception $e)
			{
				$phone_group->transaction_rollback();
				status::error('Error - cannot add phone number.');
			}

			$this->redirect('phone_groups/show/' . $phone_group->id);
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('phone_groups/show_all', 'Phone groups',
							$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
					->link('phone_groups/show/' . $phone_group->id, 
							$phone_group->name . ' (' . $phone_group->id . ')',
							$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
					->text('Add new phone number to group');

			$view = new View('main');
			$view->title = __('Add new phone number to group');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new phone number to group');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Deletes phone number from group
	 * 
	 * @param integer $contact_id
	 * 
	 * @author Jan Dubina
	 */
	public function delete_phone_number($contact_id)
	{
		// access rights
		if (!$this->acl_check_delete('Phone_groups_Controller', 'phone_groups'))
			Controller::Error(ACCESS);
		
		$contact = new Contact_Model($contact_id);
		
		if (!$contact_id || !$contact->id)
			Controller::error (PARAMETER);
		
		if (count($contact->phone_groups) == 0)
			$this->redirect('phone_groups/show_all');
		
		$phone_group_id = $contact->phone_groups->current()->id;
		
		$phone_group = new Phone_group_Model($phone_group_id);
		if ($contact->count_all_relation() == 1)
		{ // delte whole contact
			$contact->delete();
		}
		else
		{ // delete just relation
			$phone_group->remove($contact);
			$contact->save();
		}

		status::success('Contact has been deleted');
//		$phone_group->remove($contact);
		
		if ($phone_group->save())
			status::success('Phone number has been successfully removed from group.');
		else
			status::error('Error - cannot remove phone number.');
			
		$this->redirect('phone_groups/show/' . $phone_group->id);
	}
	
	/**
	 * Generates invoice for given phone group and phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_group_id
	 * @param integer $phone_invoice_id
	 */
	public function generate_invoice($phone_group_id = NULL, $phone_invoice_id = NULL)
	{
		// bad parameters
		if (!$phone_group_id || !$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_group = new Phone_group_Model($phone_group_id);
		
		// record doesn't exist
		if (!$phone_group->id)
			Controller::error (RECORD);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices', $phone_group->member_id))
			Controller::error (ACCESS);
		
		$members_fee_model = new Members_fee_Model();
		
		$members_fee = $members_fee_model
			->where(array
			(
				'phone_group_id' => $phone_group->id,
				'activation_date <= ' => $phone_invoice->billing_period_from,
				'deactivation_date >= ' => $phone_invoice->billing_period_to
			))
			->find();
		
		// doesn't exist
		if (!$members_fee->id)
			Controller::error(RECORD);
		
		$date = date_parse($phone_invoice->billing_period_from);
		
		$invoicing_period_number = floor(
			($date['month'] - 1) / $members_fee->invoicing_period
		) + 1;
		
		$date_inv = date('Y-m-d');
		
		$date_due = date::append_days(
			$date_inv,
			Settings::get('invoice_due_days')
		);
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + ORM::factory('sequence')
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();
			
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$users = array
		(
			NULL => '----- ' . __('Select user') . ' -----'
		) + ORM::factory('user')->select_list_grouped();
		
		$interval_times = $members_fee->get_invoicing_period_interval_times(
			$date['year'],
			$invoicing_period_number
		);
		
		$note = "";
		
		if ($members_fee->contract->id &&
			$members_fee->contract->auto_switch_to_indefinite &&
			$members_fee->contract->is_ending_in_interval(
				$interval_times['start_time'],
				$interval_times['end_time']
			))
		{
			$note = text::object_format(
				$members_fee->contract->get_with_pretty_dates(),
				Settings::get('invoice_warning_contract_end_text')
			);
		}
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->dropdown('sequence_id')
			->options($sequences)
			->label('sequence')
			->class('combobox');
			
		$form->dropdown('bank_account_id')
			->options($bank_accounts)
			->label('Bank account')
			->class('combobox');
		
		$form->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->class('combobox');
		
		$form->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->class('combobox');
		
		$form->date('date_inv')
			->value(strtotime($date_inv))
			->label('Date of issue')
			->rules('required');
		
		$form->date('date_due')
			->value(strtotime($date_due))
			->label('Due date')
			->rules('required');
		
		$form->date('date_vat')
			->label('Date vat')
			->rules('required');
		
		$form->dropdown('user_id')
			->options($users)
			->selected(Settings::get('automatic_invoicing_issuer'))
			->rules('required')
			->label('Issued by')
			->class('combobox');
		
		$form->textarea('text')
			->value(Settings::get('invoice_text'))
			->rules('required')
			->style('width: 500px; height: 150px;');
		
		$form->textarea('note')
			->value($note)
			->style('width: 500px; height: 150px;');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$items = Members_fees_Controller::get_items_to_invoicing(
				$members_fee,
				$date['year'],
				$invoicing_period_number
			);
			
			if ($items !== FALSE)
			{			
				try
				{
					$invoice = Invoices_Controller::worker_generate_invoice(
						$members_fee->member,
						$items,
						$form_data['user_id'],
						date('Y-m-d', $form_data['date_inv']),
						date('Y-m-d', $form_data['date_due']),
						date('Y-m-d', $form_data['date_vat']),
						$form_data['text'],
						$form_data['note'],
						$form_data['sequence_id'],
						$form_data['bank_account_id'],
						$form_data['account_assignment_id'],
						$form_data['order_id']
					);

					status::success(
						'Invoice with number %s has been successfully generated To view it, click %s.',
						TRUE,
						array
						(
							$invoice->invoice_nr,
							html::anchor('invoices/show/'.$invoice->id, __('here'))
						)
					);
				}
				catch (Exception $e)
				{
					status::error('Error - Cannot generate invoice.', $e);
				}
			}
			else
			{
				status::warning('Cannot generate invoice: there are no items to invoicing.');
			}

			$this->redirect('phone_groups/show/'.$phone_group->id);
		}
		else
		{
			$title = __('Generate invoice for phone group');
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$members_fee->member->id,
							$members_fee->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$members_fee->member->id
							)
					)->enable_translation()
					->link('phone_groups/show_by_member/' . $members_fee->member->id, 'Phone groups',
							$this->acl_check_view(
									'Phone_groups_Controller', 'phone_groups',
									$members_fee->member->id
							)
					)
					->link('phone_groups/show/' . $phone_group->id, $phone_group,
							$this->acl_check_view(
									'Phone_groups_Controller', 'phone_groups',
									$members_fee->member->id
							)
					)
					->link('phone_invoices/show_group_details/' . $phone_invoice->id . '/' . $phone_group->id,
							$phone_invoice,
							$this->acl_check_view(
									'Phone_invoices_Controller', 'invoices',
									$members_fee->member->id
							)
					)->text('Generate invoice');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
		
		/*$form = new Forge();
		
		$form->group('Basic data');
		
		$form->date('date_inv')
			->label('Date of issue')
			->rules('required');
		
		$form->submit('Submit');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$invoice_items_count = Invoices_Controller::worker_generate_phone_group(
					$phone_group,
					$phone_invoice,
					date('Y-m-d', $form_data['date_inv'])
				);

				status::success('Invoice with %s items has been successfully generated.', TRUE, array($invoice_items_count));
			}
			catch (Exception $e)
			{
				status::error('Error - Cannot generate invoice.', $e);
			}

			$this->redirect('phone_groups/show/'.$phone_group->id);
		}
		else
		{
			$title = __('Generate invoice');

			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('phone_groups/show_all', 'Phone groups',
							$this->acl_check_view('Phone_groups_Controller', 'phone_groups'))
					->link('phone_groups/show/'.$phone_group->id,
							$phone_group->name . ' (' . $phone_group->id . ')',
							$this->acl_check_view('Phone_groups_Controller', 'phone_groups', $phone_group->member_id))
					->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}*/
	}
	
	public function filter()
	{
		// create filter form
		$filter_form = self::create_filter_form();
		
		if (!$filter_form->is_first_load())
		{
			$filter_sql = $filter_form->as_sql();
			
			$phone_group_model = new Phone_group_Model();
		
			// counts all phone groups
			$total_phone_groups = $phone_group_model->count_all_phone_groups($filter_sql);
			
			// returns all phone groups
			$phone_groups = $phone_group_model->get_all_phone_groups(
				0,
				$total_phone_groups,
				'name',
				'asc',
				$filter_sql
			);
			
			$data = array();
			
			// transform phone groups from objects to array
			$x = 0;
			foreach ($phone_groups as $phone_group)
			{
				$data[$x++] = array
				(
					'id' => $phone_group->id,
					'name' => $phone_group->name
				);
			}
			
			// print array with members in JSON
			die(json_encode($data));
		}
		else
		{
			$title = __('Filter phone groups');
			
			$view = new View('main');
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $filter_form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Checks if phone number is valid
	 * 
	 * @param $input
	 */
	public function valid_phone_number ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if ($this->input->post('number_select') == 0)
		{
			if ($input->value != '')
			{
				$phone_number = phone::get_phone_number($input->value);
				
				if (!valid::phone($phone_number))
				{
					$input->add_error('required', __('Bad phone format.'));
				}
			}
			else
			{
				$input->add_error('required', __('This information is required'));
			}
		}
	}
}
