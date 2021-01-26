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
 * Members fees controller defines members fees (groups fees and members).
 *
 * @author  Kliment Michal
 * @package Controller
 */
class Members_fees_Controller extends Controller
{
	protected $_members_fee = NULL;

	protected $_member_id = NULL;

	const GROUPING_BY_TYPE = 1;
	const GROUPING_BY_SERVICE = 2;


	/**
	 * Constructor, only test if finance is enabled
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Index method, only redirects to list of all tariffs
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Shows list of all tariffs
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_all($limit_results = 40, $order_by = 'contract_id',
			$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees'))
			Controller::error(ACCESS);
		
		$filter_form = self::create_filter_form();
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		$members_fee_Model = new Members_fee_Model();
		
		$total_members_fees = $members_fee_Model->count_all_fees($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_members_fees)
			$sql_offset = 0;
		
		$members_fees = $members_fee_Model->get_all_fees(
			$sql_offset, $limit_results, $order_by, $order_by_direction,
			$filter_form->as_sql()
		);
		
		$grid = new Grid(NULL, '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min' 				=> 40,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang') . '/members_fees/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_members_fees) ? $total_members_fees : 0,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Members_Controller', 'fees'))
		{
			$grid->add_new_button('members_fees/add', 'Add new tariff');
		}
		
		$grid->order_field('id')
			->label('ID')
			->class('center');
		
		$grid->order_callback_field('state')
			->callback('enabled_field')
			->class('center');
		
		$grid->link_field('member_id')
			->url('members/show')
			->data_name('member_name')
			->label('Member');

		$grid->callback_field('contract_id')
			->callback('callback::contract_field')
			->url('contracts/show')
			->label('Contract');
		
		$grid->order_callback_field('type')
			->callback('type_field');
		
		$grid->order_callback_field('amount')
			->callback('money');
		
		$grid->order_callback_field('name');
		
		$grid->order_callback_field('activation_date');
		
		$grid->order_callback_field('deactivation_date');
		
		$grid->order_callback_field('invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->order_callback_field('invoicing_auto')
			->label('Automatic invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->order_callback_field('invoicing_period')
			->callback('invoicing_period_field');
			
		$grid->order_callback_field('invoicing_type')
			->callback('invoicing_type_field');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->url('members_fees/show')
				->label('Show');
		}
		
		// access control
		if ($this->acl_check_edit('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('edit')
				->url('members_fees/edit')
				->label('Edit');
		}
		
		// access control
		if ($this->acl_check_delete('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->url('members_fees/delete')
				->label('Delete')
				->class('delete_link');
		}
		
		$grid->datasource($members_fees);
		
		$title = __('List of all tariffs');
		
		$view = new View('main');
		$view->breadcrumbs = __('Tariffs');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Function to show tariffs of member
	 * For each fee type shows independent grid
	 * 
	 * @author Michal Kliment
	 * @param number $member_id	if of member to show his tariff
	 */
	public function show_by_member ($member_id = NULL)
	{
		// wrong parameter?
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member does't exist?
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees', $member->id))
			Controller::error(ACCESS);

		$group_by = self::GROUPING_BY_SERVICE;

		if($_POST && isset($_POST['grouping_type']))
		{
			$group_by = $_POST['grouping_type'];
		}

		$members_fee_model = new Members_fee_Model();

		// array for storing ids and names of fee type
		$arr_fee_types = array();

		// 2-dimensional array of member's fees
		$arr_members_fees = array();

		// array of grids, each for each fee type
		$members_fees_grids = array();

		/**
		 * Finds all fees belongs to member and stores it in 2-dimensional array
		 * First index is fee type, second fee
		 * It's for later rendering of grids
		 */
		$members_fees = $members_fee_model->get_all_fees_by_member_id($member->id);

		foreach ($members_fees as $member_fee)
		{
			if($group_by == self::GROUPING_BY_TYPE)
			{
				// convert to 2-dimensional array
				$arr_members_fees[$member_fee->fee_type_id][] = $member_fee;

				// this fee type is not yet in array
				if (!isset($arr_fee_types[$member_fee->fee_type_id]))
					$arr_fee_types[$member_fee->fee_type_id] = $member_fee->fee_type_name;
			}
			else
			{
				// convert to 2-dimensional array
				$arr_members_fees[$member_fee->service_id][] = $member_fee;

				// this fee type is not yet in array
				if (!isset($arr_fee_types[$member_fee->service_id]))
					$arr_fee_types[$member_fee->service_id] = $member_fee->customer_service_name;
			}
		}

		// progressively generates all grids for all fee types
		foreach ($arr_members_fees as $fee_type_id => $member_fee)
		{
			// create grid
			$members_fees_grids[$fee_type_id] = new Grid(
					url::base(TRUE).url::current(), '', array
			(
				'use_paginator' => false,
				'use_selector' => false,
				'total_items' =>  count($member_fee)
			));

			if($group_by == self::GROUPING_BY_TYPE)
			{
				// access control
				if ($this->acl_check_new('Members_Controller', 'fees', $member->id))
				{
					$members_fees_grids[$fee_type_id]->add_new_button(
							'members_fees/add/'.$member->id.'/'.$fee_type_id,
							__('Add new'),
							array('class' => 'popup_link')
					);
				}
			}
			else if($group_by == self::GROUPING_BY_SERVICE && $member_fee[0]->customer_service_id)
			{
				// access control
				if($this->acl_check_view('Customer_settings_Controller', 'fees') &&
					$this->acl_check_view('Fees_Controller', 'fees'))
				{
		
					$members_fees_grids[$fee_type_id]->add_new_button(
							'members_fees/show/'.$member_fee[0]->id.'/'.$fee_type_id,
							__('Detail of service')
					);
				}
				// access control
				if($this->acl_check_edit('Customer_settings_Controller', 'fees') &&
					$this->acl_check_edit('Fees_Controller', 'fees'))
				{
		
					$members_fees_grids[$fee_type_id]->add_new_button(
							'members_fees/edit/'.$member_fee[0]->id,
							__('Edit service')
					);
				}
				// access control
				if($this->acl_check_delete('Customer_settings_Controller', 'fees') &&
					$this->acl_check_delete('Fees_Controller', 'fees'))
				{
		
					$members_fees_grids[$fee_type_id]->add_new_button(
							'members_fees/delete/'.$member_fee[0]->id,
							__('Delete service'),
							array('class' => 'delete_link')
					);
				}
			}

			// set grid fields
			$members_fees_grids[$fee_type_id]->field('id')
					->label(__('ID'));

			$members_fees_grids[$fee_type_id]->callback_field('name')
					->callback('callback::fee_name_field');
			
			$members_fees_grids[$fee_type_id]->callback_field('amount')
					->callback('callback::money', 'print_zero');

			if($group_by == self::GROUPING_BY_SERVICE && $member_fee[0]->customer_service_id)
			{
				$members_fees_grids[$fee_type_id]->callback_field('benefit_amount')
					->label('Benefit price')
					->callback('callback::money', 'print_zero');

				$members_fees_grids[$fee_type_id]->callback_field('benefit_date_end')
					->label('Benefit end')
					->callback('callback::date');
			}
			
			if($group_by == self::GROUPING_BY_TYPE)
			{
				$members_fees_grids[$fee_type_id]->callback_field('customer_service_name')
					->label('Service');
			}
			
			$members_fees_grids[$fee_type_id]->callback_field('activation_date')
				->callback('callback::date');
			
			$members_fees_grids[$fee_type_id]->callback_field('deactivation_date')
				->callback('callback::date');

			if($group_by == self::GROUPING_BY_SERVICE && $member_fee[0]->customer_service_id)
			{
				$members_fees_grids[$fee_type_id]->callback_field('free_storno_date')
					->label('Free storno date')
					->callback('callback::date');

				$members_fees_grids[$fee_type_id]->callback_field('commitment_end_date')
					->label('Commitment end')
					->callback('callback::date');
			}
			
			$members_fees_grids[$fee_type_id]->callback_field('status')
					->class('center')
					->callback('callback::fee_status_field');

			if($group_by == self::GROUPING_BY_TYPE || !$member_fee[0]->customer_service_id)
			{
			
				$members_fees_grids[$fee_type_id]->callback_field('invoicing')
						->label(__('Invoicing'))
						->callback('callback::enabled_field')
						->class('center');
				
				$members_fees_grids[$fee_type_id]->callback_field('invoicing_auto')
						->label(__('Automatic invoicing'))
						->callback('callback::enabled_field')
						->class('center');
				
				$members_fees_grids[$fee_type_id]->callback_field('invoicing_period')
						->label(__('Invoicing period'))
						->callback('callback::invoicing_period_field')
						->class('center');
				
				$members_fees_grids[$fee_type_id]->field('due_days');
			}
			
			$members_fees_grids[$fee_type_id]->callback_field('invoicing_type')
					->label(__('Invoicing type'))
					->callback('callback::invoicing_type_field')
					->class('center');
			
			if ($fee_type_id == Settings::get('fee_type_internet'))
			{
				$members_fees_grids[$fee_type_id]->link_field('speed_class_id')
					->link('speed_classes/show', 'speed_class')
					->label(__('Speed class'));
			}
			
			if (
				in_array(
					$fee_type_id,
					array
					(
						Settings::get('fee_type_vpn'),
						Settings::get('fee_type_voip')
					)
				)
			)
			{
				$members_fees_grids[$fee_type_id]->link_field('phone_group_id')
					->link('phone_groups/show', 'phone_group')
					->label(__('Phone group'));
			}

			$members_fees_grids[$fee_type_id]->callback_field('contract_id')
					->label('Contract')
					->callback('callback::contract_field');

			if(!$member_fee[0]->customer_service_id || $group_by == self::GROUPING_BY_TYPE)
			{

				$actions = $members_fees_grids[$fee_type_id]->grouped_action_field();
				
				// access control
				if ($this->acl_check_view('Members_Controller', 'fees', $member->id))
				{
					$actions->add_conditional_action()
							->icon_action('show')
							->condition('special_type_id_is_not_membership_interrupt_and_is_not_part_of_service')
							->url('members_fees/show');
				}
				
				// access control
				if ($this->acl_check_edit('Members_Controller', 'fees', $member->id))
				{
					$actions->add_conditional_action()
							->icon_action('edit')
							->condition('special_type_id_is_not_membership_interrupt_and_is_not_part_of_service')
							->url('members_fees/edit')
							->class('popup_link');
				}

				// access control
				if ($this->acl_check_delete('Members_Controller', 'fees', $member->id))
				{
					$actions->add_conditional_action()
							->icon_action('delete')
							->condition('special_type_id_is_not_membership_interrupt_and_is_not_part_of_service')
							->url('members_fees/delete')
							->class('delete_link');
				}

			}

			// set data source for this grid
			$members_fees_grids[$fee_type_id]->datasource($member_fee);
		}

		$links = array();

		// access control
		if ($this->acl_check_new('Members_Controller', 'fees', $member->id))
		{
			$links[] = html::anchor(
					'members_fees/add/'.$member->id, __('Add new tariff'),
					array('class' => 'popup_link')
			);
		}
		if ($this->acl_check_new('Customer_settings_Controller', 'fees', $member->id))
		{
			$links[] = html::anchor(
					'members_fees/add_service/'.$member->id, __('Add new service'),
					array('class' => 'popup_link')
			);
		}

		// finds default fee
		$fee_model = new Fee_Model();
		
		$default_fee = $fee_model->get_default_fee_by_date_type(
				date('Y-m-d'), 'regular member fee'
		);
		
		// default fee is set
		if ($default_fee && $default_fee->fee)
		{
			$default_fee = $default_fee->fee;
		}
		// default fee is not set
		else
		{
			$default_fee = NULL;
		}
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								'Members_Controller', 'members', $member->id
						)
				)
				->enable_translation()
				->text('Tariffs');

		$view = new View('main');
		$view->title = __('List of tariffs of member'). ' '.$member->name;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('members/fees_show_by_member');
		$view->content->links = $links;
		$view->content->active_grouping = $group_by;
		$view->content->member = $member;
		$view->content->fee_types = $arr_fee_types;
		$view->content->members_fees_grids = $members_fees_grids;
		$view->content->default_fee = $default_fee;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of members fee (tariff)
	 * 
	 * @author Michal Kliment, Jakub Juracka
	 * @param type $members_fee_id
	 */
	public function show($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
			Controller::error (ACCESS);
		
		$title = $members_fee->service_id ? __('Show detail of service') : __('Show detail of tariff');

		$fees = NULL;

		if($members_fee->service_id)
		{
			$fees = $members_fee->get_all_service_fees_by_member($members_fee->service_id, $members_fee->member_id);
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$members_fee->member_id,
						$members_fee->member,
						$this->acl_check_view(
								'Members_Controller', 'members', $members_fee->member_id
						)
				)
				->enable_translation()
				->link('members_fees/show_by_member/' . $members_fee->member_id, $members_fee->service_id ? 'Services' : 'Tariffs',
						$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
				->text($members_fee->service_id ? $members_fee->service->name : $members_fee->fee->name);

		// print invocing months only for tariff with invoicing
		if ($members_fee->invoicing && ($members_fee->activation_date != '0000-00-00'))
		{
			$invoicing_periods = $members_fee->get_all_invoicing_periods();

			$grid = new Grid(NULL, '', array
			(
				'use_paginator' => FALSE
			));

			$grid->field('year');

			$grid->field('number')
				->class('center');

			$grid->field('from');

			$grid->field('to');
			
			$grid->callback_field('number')
				->label('Invoice')
				->callback('members_fee_invoice_field');

			$grid->datasource($invoicing_periods);
		}

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('members_fees/show');
		$view->content->headline = $title;
		$view->content->is_service = $members_fee->service_id ? TRUE : FALSE;
		$view->content->service = $members_fee->service->customer_service;
		$view->content->service_name = $members_fee->service->name;
		$view->content->members_fee = $members_fee;
		$view->content->service_fees = $fees;
		$view->content->grid = isset($grid) ? $grid : NULL;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new members fee (tariff)
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id
	 * @param integer $fee_type_id
	 */
	public function add($member_id = NULL, $fee_type_id = NULL, $phone_group_id = NULL)
	{
		if ($member_id)
		{
			// bad parameter
			if (!is_numeric($member_id))
				Controller::warning (PARAMETER);
			
			$member = new Member_Model($member_id);
			
			// member doesn't exist
			if (!$member->id)
				Controller::error (RECORD);
			
			$this->_member_id = $member->id;
			
			// access control
			if  (!$this->acl_check_new('Members_Controller', 'fees', $member->id))
				Controller::error (ACCESS);
			
			if ($fee_type_id)
			{
				// bad parameter
				if (!is_numeric($fee_type_id))
					Controller::warning (PARAMETER);

				$fee_type = new Enum_type_Model($fee_type_id);

				// record doesn't exist
				if (!$fee_type->id || $fee_type->type_id != Enum_type_Model::FEE_TYPE_ID)
					Controller::error (RECORD);
			}
			
			if ($phone_group_id)
			{
				// bad parameter
				if (!is_numeric($phone_group_id))
					Controller::warning (PARAMETER);

				$phone_group = new Phone_group_Model($phone_group_id);

				// phone group doesn't exist or doesn't belong to given member
				if (!$phone_group->id || $phone_group->member_id != $member_id)
					Controller::error (RECORD);
			}
			
			$fee_types = array
			(
				NULL => '----- ' . __('Select type') . ' -----'
			) + ORM::factory('enum_type')->get_values(Enum_type_Model::FEE_TYPE_ID);
			
			$fees = array
			(
				NULL => '----- ' . __('Select fee') . ' -----'
			) + ORM::factory('fee')->select_list_without_membership_interrupt();
			
			$speed_class_model = new Speed_class_Model();
			
			$members_default_class = $speed_class_model->get_members_default_class();
			
			$members_default_class_id = $members_default_class ? $members_default_class->id : NULL;
			
			$speed_classes = array
			(
				NULL => '----- ' . __('Select speed class') . ' -----'
			) + $speed_class_model->select_list();
			
			$phone_groups = array
			(
				NULL => '----- ' . __('Select phone group') . ' -----'
			) + ORM::factory('phone_group')->select_member_list($member->id);
			
			$contracts = array
			(
				NULL => '---- ' . __('Select contract') . ' -----',
			) + ORM::factory('contract')->select_type_member_list(NULL, $member_id);
			
			$invoicing_periods = array
			(
				NULL => '---- ' . __('Select period') . ' -----'
			) + Members_fee_Model::get_invoicing_periods();
			
			$invoicing_types = array
			(
				NULL => '----- ' . __('Select type') . ' -----'
			) + Members_fee_Model::get_invoicing_types();
			
			$account_assignments = array
			(
				NULL => '----- ' . __('Select account assignment') . ' -----'
			) + ORM::factory('account_assignment')->select_list();

			$orders = array
			(
				NULL => '----- ' . __('Select order') . ' -----'
			) + ORM::factory('order')->select_list();
			
			$form = new Forge();

			$form->group('Basic data');

			$form->dropdown('fee_type_id')
				->label('Fee type')
				->options($fee_types)
				->selected($fee_type_id);

			$form->dropdown('fee_id')
				->options($fees)
				->label('Fee')
				->rules('required')
				->add_button('fees');

			$form->input('amount')
				->rules('valid_numeric');
			
			$form->input('minimal_invoice_amount')
				->rules('valid_numeric')
				->value(Settings::get('automatic_invoicing_minimum_price'));
			
			$form->input('minimal_fulfilment_amount')
				->rules('valid_numeric');

			$form->date('activation_date')
				->label('Activation date')
				->value(0)
				->rules('required')
				->callback(array($this, 'valid_activation_date'));

			$form->date('deactivation_date')
				->label('Deactivation date')
				->value(0)
				->rules('required')
				->callback(array($this, 'valid_deactivation_date'));

			$form->dropdown('speed_class_id')
				->label('Speed class')
				->options($speed_classes)
				->selected($members_default_class_id)
				->callback(array($this, 'valid_speed_class'))
				->add_button('speed_classes');

			$form->dropdown('phone_group_id')
				->label('Phone group')
				->options($phone_groups)
				->selected($phone_group_id)
				->callback(array($this, 'valid_phone_group'))
				->add_button('phone_groups', 'add', $member_id);

			$form->dropdown('contract_id')
				->label('Contract')
				->options($contracts)
				->add_button('contracts', 'add', "0/" . $member_id);

			$form->checkbox('auto_amendment')
				->label('Create autoamendment');
			
			$form->textarea('comment');

			$invoicing_group = $form->group('Invoicing');

			$invoicing_group->checkbox('invoicing')
				->label('Invoicing');

			$invoicing_group->checkbox('invoicing_auto')
				->label('Automatic invoicing');

			$invoicing_group->dropdown('invoicing_period')
				->options($invoicing_periods)
				->callback(array($this, 'valid_invoicing_period'));

			$invoicing_group->input('due_days')
					->label('Due days')
					->value(Settings::get('automatic_invoicing_due_days'))
					->callback(array($this, 'valid_due_days'));

			$invoicing_group->dropdown('invoicing_type')
				->options($invoicing_types)
				->callback(array($this, 'valid_invoicing_type'));

			$invoicing_group->dropdown('account_assignment_id')
				->options($account_assignments)
				->label('Account assignment')
				->add_button('account_assignments');

			$invoicing_group->dropdown('order_id')
				->options($orders)
				->label('Order2')
				->add_button('orders');

			$invoicing_group->checkbox('invoicing_grouped')
				->label('Grouping items')
				->help('members_fees_invoicing_grouped');

			$invoicing_group->checkbox('invoicing_with_date')
				->label('Invoicing with date')
				->checked(TRUE)
				->help('members_fees_invoicing_with_date');
			
			$invoicing_group->checkbox('invoicing_with_number')
				->label('Invoicing with number')
				->checked(TRUE)
				->help('members_fees_invoicing_with_number');

			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();
				
				$members_fee = new Members_fee_Model();
				
				$has_phone_group = in_array(
					$form_data["fee_type_id"],
					array
					(
						Settings::get('fee_type_vpn'),
						Settings::get('fee_type_voip')
					)
				);
			
				try
				{
					$members_fee->transaction_start();

					$contract_id = $form_data['contract_id'];

					// Make new auto amendment
					if($form_data['auto_amendment'])
					{
						$mf_data = $form_data;
						$fee = new Fee_Model($form_data['fee_id']);

						$mf_data['activation_date'] = date("Y-m-d", $form_data["activation_date"]);
						$mf_data['deactivation_date'] = date("Y-m-d", $form_data["deactivation_date"]);

						$contract = new Contract_Model();
						$contract->member_id = $member_id;
						$contract->contract_id = $contract_id;
						$contract->type = Contract_Model::TYPE_AMENDMENT_FEE_ACTIVATION;
						$contract->comment = __("Fee") . ' - ' . $fee->name;
						$contract->signed = NULL;
						$contract->start_date = date("Y-m-d", $form_data["activation_date"]);
						$contract->end_date = date("Y-m-d", $form_data["deactivation_date"]);
						$contract->duration = 0;
						$contract->auto_switch_to_indefinite = 1;
						$contract->data = json_encode($mf_data);

						$contract->save_throwable();

						$contract_id = $contract->id;
					}

					$members_fee->member_id = $member_id;
					$members_fee->fee_id = $form_data["fee_id"];
					$members_fee->contract_id = $contract_id;
					$members_fee->activation_date = date("Y-m-d", $form_data["activation_date"]);
					$members_fee->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
					$members_fee->amount = $form_data["amount"];
					$members_fee->comment = $form_data["comment"];
					$members_fee->minimal_invoice_amount = $form_data["minimal_invoice_amount"];
					$members_fee->minimal_fulfilment_amount = $form_data["minimal_fulfilment_amount"];

					if ($form_data["fee_type_id"] == Settings::get('fee_type_internet'))
					{
						$members_fee->speed_class_id = $form_data["speed_class_id"];
					}

					if ($has_phone_group)
					{
						$members_fee->phone_group_id = $form_data["phone_group_id"];
					}

					$members_fee->invoicing = $form_data["invoicing"];

					if ($members_fee->invoicing)
					{
						$members_fee->invoicing_auto = $form_data["invoicing_auto"];
						$members_fee->invoicing_period = $form_data["invoicing_period"];
						$members_fee->invoicing_type = $form_data["invoicing_type"];
						$members_fee->invoicing_grouped = (int) $form_data["invoicing_grouped"];
						$members_fee->invoicing_with_date = (int) $form_data["invoicing_with_date"];
						$members_fee->account_assignment_id = $form_data["account_assignment_id"];
						$members_fee->order_id = $form_data["order_id"];
						$members_fee->due_days = $form_data["due_days"];
						
						if ($has_phone_group)
						{
							$members_fee->invoicing_with_number = (int) $form_data["invoicing_with_number"];
						}
					}

					$members_fee->save_throwable();

					$members_fee->transaction_commit();

					status::success('Members fee has been successfully added.');
					
					if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
						$this->redirect('phone_groups/show', $members_fee->phone_group_id);
					else
						$this->redirect('show', $members_fee->id);
				}
				catch (Exception $e)
				{
					$members_fee->transaction_rollback();
					status::success('Error - Cannot add members fee.');
					
					$this->redirect('show_all');
				}
			}
			else
			{
				$title = __('Add new tariff to member'). ' ' . $member->name;
			
				// breadcrumbs
				$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$member->id,
							$member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$member->id
							)
					)->text('Add');

				$view = new View('main');
				$view->breadcrumbs = $breadcrumbs;
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}
		}
		else
		{
			$members = array
			(
				NULL => '----- ' . __('Select member') . ' -----'
			) + ORM::factory('member')->select_list_grouped();
			
			$form = new Forge();
			
			$form->group('Basic data');
			
			$form->dropdown('member_id')
				->label('Member')
				->options($members)
				->rules('required');
			
			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();
				
				url::redirect("members_fees/add/" . $form_data["member_id"] . "/" . $fee_type_id . "/" .$phone_group_id);
			}
			else
			{
				$title = __('Add new tariff');
			
				$view = new View('main');
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}	
		}
	}
	
	/**
	 * Adds new members fee (tariff)
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id
	 */
	public function add_service($member_id = NULL)
	{
		if ($member_id)
		{
			// bad parameter
			if (!is_numeric($member_id))
				Controller::warning (PARAMETER);
			
			$member = new Member_Model($member_id);
			
			// member doesn't exist
			if (!$member->id)
				Controller::error (RECORD);
			
			$this->_member_id = $member->id;
			
			// access control
			if  (!$this->acl_check_new('Members_Controller', 'fees', $member->id))
				Controller::error (ACCESS);
			
			$customer_services = array
			(
				NULL => '----- ' . __('Select service') . ' -----'
			) + ORM::factory('customer_service')->select_list();
			
			$contracts = array
			(
				NULL => '---- ' . __('Select contract') . ' -----'
			) + ORM::factory('contract')->select_type_member_list(NULL, $member_id);
			
			$invoicing_periods = array
			(
				NULL => '---- ' . __('Select period') . ' -----'
			) + Members_fee_Model::get_invoicing_periods();
			
			$invoicing_types = array
			(
				NULL => '----- ' . __('Select type') . ' -----'
			) + Members_fee_Model::get_invoicing_types();
			
			$account_assignments = array
			(
				NULL => '----- ' . __('Select account assignment') . ' -----'
			) + ORM::factory('account_assignment')->select_list();

			$orders = array
			(
				NULL => '----- ' . __('Select order') . ' -----'
			) + ORM::factory('order')->select_list();
			
			$form = new Forge();

			$form->group('Basic data');

			$form->dropdown('customer_service_id')
				->options($customer_services)
				->label('Service')
				->rules('required');

			$form->input('amount')
				->rules('valid_numeric|required');
			
			$form->input('minimal_invoice_amount')
				->rules('valid_numeric')
				->value(Settings::get('automatic_invoicing_minimum_price'));
			
			$form->input('minimal_fulfilment_amount')
				->rules('valid_numeric');

			$form->input('benefit_amount')
				->label("Benefit price")
				->rules('valid_numeric')
				->callback(array($this, 'valid_benefit_price'));

			$form->date('benefit_date_end')
				->label('Benefit end')
				->value(0)
				->callback(array($this, 'valid_benefit_date'));

			$form->date('activation_date')
				->label('Activation date')
				->value(strtotime("now"))
				->rules('required')
				->callback(array($this, 'valid_activation_date'));

			$form->date('deactivation_date')
				->label('Deactivation date')
				->value(0)
				->rules('required')
				->callback(array($this, 'valid_deactivation_date'));

			$form->dropdown('contract_id')
				->label('Contract')
				->options($contracts)
				->add_button('contracts', 'add', "0/" . $member_id);

			$form->checkbox('auto_amendment')
				->label('Create autoamendment');
			
			$form->textarea('comment');

			$invoicing_group = $form->group('Invoicing');

			$invoicing_group->checkbox('invoicing')
				->label('Invoicing');

			$invoicing_group->checkbox('invoicing_auto')
				->label('Automatic invoicing');

			$invoicing_group->dropdown('invoicing_period')
				->options($invoicing_periods)
				->callback(array($this, 'valid_invoicing_period'));

			$invoicing_group->input('due_days')
					->label('Due days')
					->value(Settings::get('automatic_invoicing_due_days'))
					->callback(array($this, 'valid_due_days'));

			$invoicing_group->dropdown('invoicing_type')
				->options($invoicing_types)
				->callback(array($this, 'valid_invoicing_type'));

			$invoicing_group->dropdown('account_assignment_id')
				->options($account_assignments)
				->label('Account assignment')
				->add_button('account_assignments');

			$invoicing_group->dropdown('order_id')
				->options($orders)
				->label('Order2')
				->add_button('orders');

			$invoicing_group->checkbox('invoicing_grouped')
				->label('Grouping items')
				->help('members_fees_invoicing_grouped');

			$invoicing_group->checkbox('invoicing_with_date')
				->label('Invoicing with date')
				->checked(TRUE)
				->help('members_fees_invoicing_with_date');
			
			$invoicing_group->checkbox('invoicing_with_number')
				->label('Invoicing with number')
				->checked(TRUE)
				->help('members_fees_invoicing_with_number');

			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();

				$customer_service = new Customer_service_Model($form_data['customer_service_id']);

				try
				{
					$customer_service->transaction_start();

					$mf_customer_service = new Members_fee_customer_service_Model();
					$mf_customer_service->customer_service_id = $customer_service->id;
					$mf_customer_service->name = $customer_service->name;
					$mf_customer_service->save_throwable();

					$contract_id = $form_data['contract_id'];

					// Make new auto amendment
					if($form_data['auto_amendment'])
					{
						$mf_data = $form_data;

						$mf_data['activation_date'] = date("Y-m-d", $form_data["activation_date"]);
						$mf_data['deactivation_date'] = date("Y-m-d", $form_data["deactivation_date"]);

						$contract = new Contract_Model();
						$contract->comment = __("Service") . ' - ' . $customer_service->name;
						$contract->member_id = $member_id;
						$contract->contract_id = $contract_id;
						$contract->type = Contract_Model::TYPE_AMENDMENT_FEE_ACTIVATION;
						$contract->signed = NULL;
						$contract->start_date = date("Y-m-d", $form_data["activation_date"]);
						$contract->end_date = date("Y-m-d", $form_data["deactivation_date"]);
						$contract->duration = 0;
						$contract->auto_switch_to_indefinite = 1;
						$contract->data = json_encode($mf_data);

						$contract->save_throwable();

						$contract_id = $contract->id;
					}

					$fees = ORM::factory('customer_service_fee')->where('customer_service_id', $customer_service->id)->find_all();

					foreach($fees as $f)
					{
						$members_fee = new Members_fee_Model();

						$members_fee->member_id = $member_id;
						$members_fee->fee_id = $f->fee_id;
						$members_fee->contract_id = $contract_id;
						$members_fee->activation_date = date("Y-m-d", $form_data["activation_date"]);
						$members_fee->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
						$members_fee->amount = $form_data["amount"];
						$members_fee->service_id = $mf_customer_service->id;

						if(is_numeric($form_data['benefit_amount']) 
							&& $form_data['benefit_date_end'] > $form_data["activation_date"] 
							&& $form_data['benefit_date_end'] <= $form_data["deactivation_date"] )
						{
							$members_fee->benefit_amount = $form_data['benefit_amount']; 
							$members_fee->benefit_date_end = date("Y-m-d", $form_data['benefit_date_end']); 
						}
						else
						{
							$members_fee->benefit_amount = NULL; 
							$members_fee->benefit_date_end = NULL; 
						}

						$members_fee->comment = $form_data["comment"];
						$members_fee->minimal_invoice_amount = $form_data["minimal_invoice_amount"];
						$members_fee->minimal_fulfilment_amount = $form_data["minimal_fulfilment_amount"];

						$members_fee->invoicing = $form_data["invoicing"];

						if ($members_fee->invoicing)
						{
							$members_fee->invoicing_auto = $form_data["invoicing_auto"];
							$members_fee->invoicing_period = $form_data["invoicing_period"];
							$members_fee->invoicing_type = $form_data["invoicing_type"];
							$members_fee->invoicing_grouped = (int) $form_data["invoicing_grouped"];
							$members_fee->invoicing_with_date = (int) $form_data["invoicing_with_date"];
							$members_fee->account_assignment_id = $form_data["account_assignment_id"];
							$members_fee->order_id = $form_data["order_id"];
							$members_fee->due_days = $form_data["due_days"];
						}

						$members_fee->save_throwable();
					}

					$customer_service->transaction_commit();

					status::success('Members fee has been successfully added.');
					
					$this->redirect('show', $members_fee->id);
				}
				catch (Exception $e)
				{
					$customer_service->transaction_rollback();
					status::success('Error - Cannot add members fee.', $e);
					$this->redirect('show_all');
				}
			}
			else
			{
				$title = __('Add new service to member'). ' ' . $member->name;
			
				// breadcrumbs
				$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$member->id,
							$member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $member->id, 'Services',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$member->id
							)
					)->text('Add');

				$view = new View('main');
				$view->breadcrumbs = $breadcrumbs;
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}
		}
		else
		{
			$members = array
			(
				NULL => '----- ' . __('Select member') . ' -----'
			) + ORM::factory('member')->select_list_grouped();
			
			$form = new Forge();
			
			$form->group('Basic data');
			
			$form->dropdown('member_id')
				->label('Member')
				->options($members)
				->rules('required');
			
			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();
				
				url::redirect("members_fees/add/" . $form_data["member_id"] . "/" . $fee_type_id . "/" .$phone_group_id);
			}
			else
			{
				$title = __('Add new tariff');
			
				$view = new View('main');
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}	
		}
	}
	
	/**
	 * Edits given members fee (tariff)
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function edit($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id || $members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_edit('Members_Controller', 'fees', $members_fee->member->id))
			Controller::error (ACCESS);

		$is_service = $members_fee->service_id ? TRUE : FALSE;
		
		$this->_member_id = $members_fee->member_id;
		
		$fee_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('enum_type')->get_values(Enum_type_Model::FEE_TYPE_ID);
		
		$fees = array
		(
			NULL => '----- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list_without_membership_interrupt();
		
		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + ORM::factory('speed_class')->select_list();
		
		$phone_groups = array
		(
			NULL => '----- ' . __('Select phone group') . ' -----'
		) + ORM::factory('phone_group')
				->select_member_list($members_fee->member_id);
		
		$contracts = array
		(
			NULL => '---- ' . __('Select contract') . ' -----'
		) + ORM::factory('contract')
				->select_type_member_list(NULL, $members_fee->member_id);
		
		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$form = new Forge();
		
		$this->_members_fee = $members_fee;
		$customer_service = $members_fee->service_id ? $members_fee->service->customer_service : NULL;
		
		$form->group('Basic data');
		
		if(!$is_service)
		{
			$form->dropdown('fee_type_id')
				->label('Fee type')
				->options($fee_types)
				->selected($members_fee->fee->type_id);

			$form->dropdown('fee_id')
				->options($fees)
				->selected($members_fee->fee_id)
				->label('Fee')
				->rules('required')
				->add_button('fees');
		}
		else
		{
			$form->input('name')
				->value($members_fee->service->name);
		}
		
		$form->input('amount')
			->rules('valid_numeric')
			->value($members_fee->amount);
		
		$form->input('minimal_invoice_amount')
			->rules('valid_numeric')
			->value($members_fee->minimal_invoice_amount);
			
		$form->input('minimal_fulfilment_amount')
			->rules('valid_numeric')
			->value($members_fee->minimal_fulfilment_amount);
			
		$form->input('benefit_amount')
			->label('Benefit price')
			->rules('valid_numeric')
			->value($members_fee->benefit_amount)
			->callback(array($this, 'valid_benefit_price'));
		
		$form->date('benefit_date_end')
			->label('Benefit end')
			->value(strtotime($members_fee->benefit_date_end))
			->callback(array($this, 'valid_benefit_date'));
		
		$form->date('activation_date')
			->label('Activation date')
			->rules('required')
			->value(strtotime($members_fee->activation_date))
			->callback(array($this, 'valid_activation_date'));
		
		$form->date('deactivation_date')
			->label('Deactivation date')
			->rules('required')
			->value(strtotime($members_fee->deactivation_date))
			->callback(array($this, 'valid_deactivation_date'));

		$form->dropdown('speed_class_id')
			->label('Speed class')
			->options($speed_classes)
			->selected($members_fee->speed_class_id)
			->callback(array($this, 'valid_speed_class'))
			->add_button('speed_classes');
		
		if(!$is_service)
		{	
			$form->dropdown('phone_group_id')
				->label('Phone group')
				->options($phone_groups)
				->selected($members_fee->phone_group_id)
				->callback(array($this, 'valid_phone_group'))
				->add_button('phone_groups', 'add', $members_fee->member_id);
		}
		
		$form->dropdown('contract_id')
			->label('Contracts')
			->options($contracts)
			->selected($members_fee->contract_id)
			->add_button('contracts', 'add', "0/" . $members_fee->member_id);
		
		$form->textarea('comment')
			->value($members_fee->comment);
		
		$invoicing_group = $form->group('Invoicing');
		
		$invoicing_group->checkbox('invoicing')
			->label('Invoicing')
			->checked($members_fee->invoicing);
		
		$invoicing_group->checkbox('invoicing_auto')
			->label('Automatic invoicing')
			->checked($members_fee->invoicing_auto);
		
		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->selected($members_fee->invoicing_period)
			->callback(array($this, 'valid_invoicing_period'));
		
		$invoicing_group->input('due_days')
				->label('Due days')
				->value($members_fee->due_days)
				->callback(array($this, 'valid_due_days'));
		
		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->selected($members_fee->invoicing_type)
			->callback(array($this, 'valid_invoicing_type'));
		
		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->add_button('account_assignments');
		
		$invoicing_group->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->add_button('orders');
		
		$invoicing_group->checkbox('invoicing_grouped')
			->label('Grouping items')
			->checked($members_fee->invoicing_grouped)
			->help('members_fees_invoicing_grouped');
		
		$invoicing_group->checkbox('invoicing_with_date')
			->checked($members_fee->invoicing_with_date)
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$invoicing_group->checkbox('invoicing_with_number')
				->label('Invoicing with number')
				->checked($members_fee->invoicing_with_number)
				->help('members_fees_invoicing_with_number');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$has_phone_group = !$is_service && in_array(
				$form_data["fee_type_id"],
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			);
			
			try
			{
				$members_fee->transaction_start();

				$editing_fees = !$is_service ?
					[$members_fee] : 
					$members_fee->where(array
					(
						'service_id' 	=> $members_fee->service_id,
						'member_id' 	=> $members_fee->member_id
					))
					->find_all();

				if($is_service)
				{
					$members_fee->service->name = $form_data['name'];
					$members_fee->service->save_throwable();
				}

				if($members_fee->contract->type == Contract_Model::TYPE_AMENDMENT)
				{
					$mf_data = $form_data;
					$mf_data['activation_date'] = date("Y-m-d", $form_data["activation_date"]);
					$mf_data['deactivation_date'] = date("Y-m-d", $form_data["deactivation_date"]);

					$contract = $members_fee->contract;
					$contract->signed = NULL;
					$contract->start_date = date("Y-m-d", $form_data["activation_date"]);
					$contract->end_date = date("Y-m-d", $form_data["deactivation_date"]);
					$contract->data = json_encode($mf_data);

					$contract->save_throwable();
				}

				foreach($editing_fees as $mf)
				{
					$mf->fee_id = $is_service ? $mf->fee_id : $form_data["fee_id"];
					$mf->contract_id = $form_data["contract_id"];
					$mf->activation_date = date("Y-m-d", $form_data["activation_date"]);
					$mf->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
					$mf->amount = $form_data["amount"];
					if(is_numeric($form_data['benefit_amount']) 
						&& $form_data['benefit_date_end'] > $form_data["activation_date"] 
						&& $form_data['benefit_date_end'] <= $form_data["deactivation_date"] )
					{
						$mf->benefit_amount = $form_data['benefit_amount'];
						$mf->benefit_date_end = date("Y-m-d", $form_data['benefit_date_end']);
					}
					else
					{
						$mf->benefit_amount = NULL;
						$mf->benefit_date_end = NULL;
					}
					
					$mf->comment = $form_data["comment"];
					$mf->minimal_invoice_amount = $form_data["minimal_invoice_amount"];
					$mf->minimal_fulfilment_amount = $form_data["minimal_fulfilment_amount"];

					if ($is_service || $form_data["fee_type_id"] == Settings::get('fee_type_internet'))
					{
						$mf->speed_class_id = $form_data["speed_class_id"];
					}
					else
					{
						$mf->speed_class_id = NULL;
					}

					if ($has_phone_group && !$is_service)
					{
						$mf->phone_group_id = $form_data["phone_group_id"];
					}
					else
					{
						$mf->phone_group_id = NULL;
					}

					$mf->invoicing = $form_data["invoicing"];

					if ($mf->invoicing)
					{
						$mf->invoicing_auto = $form_data["invoicing_auto"];
						$mf->invoicing_period = $form_data["invoicing_period"];
						$mf->invoicing_type = $form_data["invoicing_type"];
						$mf->invoicing_grouped = $form_data["invoicing_grouped"];
						$mf->invoicing_with_date = $form_data["invoicing_with_date"];
						$mf->account_assignment_id = $form_data["account_assignment_id"];
						$mf->order_id = $form_data["order_id"];
						$mf->due_days = $form_data["due_days"];
						
						if ($has_phone_group)
						{
							$mf->invoicing_with_number = (int) $form_data["invoicing_with_number"];
						}
						else
						{
							$mf->invoicing_with_number = NULL;
						}
					}
					else
					{
						$mf->invoicing_auto = 0;
						$mf->invoicing_period = NULL;
						$mf->invoicing_type = NULL;
						$mf->invoicing_grouped = NULL;
						$mf->invoicing_with_date = NULL;
						$mf->account_assignment_id = NULL;
						$mf->order_id = NULL;
						$mf->invoicing_with_number = NULL;
					}
					
					$mf->save_throwable();
				}
				
				$members_fee->transaction_commit();
				
				status::success('Members fee has been successfully updated.');
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				status::success('Error - Cannot update members fee.');
			}
			
			if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
				$this->redirect('phone_groups/show', $members_fee->phone_group_id);
			else
				$this->redirect('show', $members_fee->id);
		}
		else
		{
			$title = ($is_service ? __('Edit service of member') : __('Edit tariff of member')). ' ' . $members_fee->member->name;
			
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
					->link('members_fees/show_by_member/' . $members_fee->member->id, $is_service ? 'Services' : 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->link('members_fees/show/' . $members_fee->id, $is_service ? $customer_service->name : $members_fee,
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->text('Edit');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

	/**
	 * Function to delete tariffs
	 * 
	 * @author Michal Kliment, Jakub Juracka
	 * @param integer $members_fee_id
	 */
	public function delete($members_fee_id = NULL)
	{
		// wrong parameter?
		if (!$members_fee_id || !is_numeric($members_fee_id))
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);

		// members fee doesnt'exist
		if (!$members_fee->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_delete('Members_Controller', 'fees', $members_fee->member->id))
			Controller::error(ACCESS);

		// read-only tariff cannot be edited
		if ($members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
		{
			status::warning('Read-only tariff cannot be deleted.');
			url::redirect('members_fees/show_by_member/'.$members_fee->member_id);
		}

		// If fee was already invoiced, cannot be deleted
		if($members_fee->was_invoiced())
		{
			status::error('Cannot delete tariff which was already invoiced.');
			url::redirect('members_fees/show_by_member/'.$members_fee->member_id);
		}
		
		$member_id = $members_fee->member_id;
		$phone_group_id = $members_fee->phone_group_id;
		
		try
		{
			$members_fee->transaction_start();
			
			// stores member to later redirect to list of his tariffs
			$member = new Member_Model($members_fee->member_id);
			
			// deletes members fee
			$fees = $members_fee->service_id ? 
				ORM::factory('members_fee')->where(array
				(
					'service_id' => $members_fee->service_id,
					'member_id'	=> $members_fee->member_id
				))->find_all() :
				[$members_fee];

			foreach($fees as $f)
			{
				$f->delete_throwable();
			}
			
			Accounts_Controller::recalculate_member_fees(
				$member->get_credit_account()->id
			);	

			ORM::factory ('member')
				->reactivate_messages($member->id);
			
			$members_fee->transaction_commit();
			status::success('Tariff has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$members_fee->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot delete tariff.', $e);
		}

		if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
			$this->redirect('phone_groups/show', $phone_group_id);
		else
			$this->redirect('show_by_member', $member_id);
	}
	
	/**
	 * Creates form for filter
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('state')
			->type('select')
			->values(array
			(
				1	=> __('Active'),
				0	=> __('Inactive')
			));
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('type')
			->type('select')
			->values(
				ORM::factory('enum_type')
					->get_values(Enum_type_Model::FEE_TYPE_ID)
			);
		
		$filter_form->add('amount')
			->label('Amount')
			->type('number');
		
		$filter_form->add('name');
		
		$filter_form->add('activation_date')
			->type('date');
		
		$filter_form->add('deactivation_date')
			->type('date');
		
		$filter_form->add('invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('invoicing_auto')
			->label('Automatic invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('invoicing_period')
			->type('select')
			->values(Members_fee_Model::get_invoicing_periods());
		
		$filter_form->add('invoicing_type')
			->type('select')
			->values(Members_fee_Model::get_invoicing_types());
		
		$filter_form->add('order_id')
			->label('Order2')
			->type('select')
			->values(ORM::factory('order')->select_list());
		
		return $filter_form;
	}

	/* ----------- CALLBACK FUNCTIONS --------------------------------------- */
	
	public function valid_fee ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee = new Fee_Model((int) $input->value);
		
		if ($fee->id)
		{
			$fee_type_id = (int) $this->input->post('fee_type_id');
			
			if ($fee->type_id != $fee_type_id)
			{
				$input->add_error('required', __('Type of selected fee does not match selected fee type.'));
			}
			
			$activation_time = $this->input->post('activation_date');
			$deactivation_time = $this->input->post('deactivation_date');

			$members_fee_model = new Members_fee_Model();
			
			$where = array
			(
				'member_id' => $this->_member_id,
				'fees.type_id' => $fee_type_id,
				'activation_date <= ' => $deactivation_time,
				'deactivation_date >= ' => $activation_time
			);
			
			if ($this->_members_fee)
			{
				$where["members_fees.id <> "] = $this->_members_fee->id;
			}

			$members_fees = $members_fee_model
				->join('fees', 'members_fees.fee_id', 'fees.id')
				->where($where)
				->find_all();

			if(count($members_fees))
			{
				$input->add_error('required', __('This member has already set up this fee type for this interval.'));
			}
		}
	}
	
	public function valid_activation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$deactivation_time = strtotime($this->input->post('deactivation_date'));
		
		if ($input->value > $deactivation_time)
		{
			$input->add_error('required', __('Date of activation cannot be greater than date of deactivation.'));
		}
	}
	
	public function valid_benefit_price($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if(!$input->value)
		{
			return;
		}
		
		$price = $this->input->post('amount');
		
		if ($input->value >= $price)
		{
			$input->add_error('required', __('Benefit price must be lower than standard price.'));
		}
	}
	
	public function valid_benefit_date($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if(!$input->value)
		{
			return;
		}
		
		$benefit_price = $this->input->post('benefit_amount');
		$deactivation_time = strtotime($this->input->post('deactivation_date'));
		$activation_time = strtotime($this->input->post('activation_date'));
		
		if ($input->value > $deactivation_time || $input->value < $activation_time)
		{
			$input->add_error('required', __('Date of benefit end must be between date of activation and date of deactivation.'));
		}

		if(!$benefit_price)
		{
			$input->add_error('required', __('Missing benefit price.'));
		}
	}
	
	public function valid_deactivation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$activation_time = strtotime($this->input->post('activation_date'));
		
		if ($input->value < $activation_time)
		{
			$input->add_error('required', __('Date of deactivation cannot be smaller than date of activation.'));
		}
	}
	
	public function valid_speed_class ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$speed_class_id = (int) $input->value;
		
		$fee_type_id = (int) $this->input->post('fee_type_id');
		
		if ($fee_type_id == Settings::get('fee_type_internet') && !$speed_class_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_phone_group ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$phone_group_id = (int) $input->value;
		
		$fee_type_id = (int) $this->input->post('fee_type_id');
		
		if (
			in_array(
				$fee_type_id,
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			) && !$phone_group_id
		)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_invoicing_period ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_period = (int) $input->value;
		
		if ($invoicing && !$invoicing_period)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_due_days ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$due_days = (int) $input->value;
		
		if ($invoicing && !$due_days)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_invoicing_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_type = (int) $input->value;
		
		if ($invoicing)
		{
			if (!$invoicing_type)
			{
				$input->add_error('required', __('This field is required.'));
			}

			$fee_type_id = (int) $this->input->post('fee_type_id');

			if (
				in_array(
					$fee_type_id,
					array
					(
						Settings::get('fee_type_vpn'),
						Settings::get('fee_type_voip')
					)
				) && $invoicing_type == Members_fee_Model::TYPE_FORWARD
			)
			{
				$input->add_error('required', __('Forward invoicing is not possible with this fee type.'));
			}
		}
	}
	
	public function valid_invoicing_grouped_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_grouped_type = (int) $input->value;
		
		if ($invoicing && !$invoicing_grouped_type)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	/**
	 * Callback function to validate invoicing's fields
	 * 
	 * @author Michal Kliment
	 * @param type $input
	 */
	/*public function valid_invoicing ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$value = (int) $input->value;
		
		if ($invoicing && !$value)
		{
			$input->add_error('required', __('This field is required'));
		}
	}*/
	
	/**
	 * Callback function to validate form field
	 * 
	 * @author Michal Kliment
	 * @param object $input
	 */
	/*public function valid_from ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$from = date('Y-m-d', trim($input->value));
		$to = trim($this->input->post('to'));

		// members_fee_id is set only if is callback call from edit function
		$members_fee_id = ($this->input->post('members_fee_id')) ? 
				$this->input->post('members_fee_id') : NULL;
		
		$fee = new Fee_Model($this->input->post('fee_id'));

		// to is empthy? uses fee's end date
		if ($to == '')
			$to = $fee->to;

		// date must be in interval of fee
		if ($fee->from > $from || $fee->to < $to || $fee->to < $from)
		{
			$input->add_error('required', __('Date must be in interval of fee.'));
		}

		$member = new Member_Model($this->input->post('member_id'));

		// member entranced after tariff activation date
		if ($member->entrance_date > $from || $member->entrance_date > $to)
		{
			$input->add_error('required', __('Date must be in interval of membership.'));
		}

		// member is former member
		if ($member->leaving_date != '0000-00-00')
		{
			// member ended his membership before tariff activation date
			if ($member->leaving_date < $from || $member->leaving_date < $to)
			{
				$input->add_error('required', __('Date must be in interval of membership.'));
			}
		}

		$members_fees = ORM::factory('members_fee')->exists(
				$member->id, $fee->type_id, $from, $to, $members_fee_id
		);

		// another fee of this type is already set up for this interval
		if (count($members_fees))
		{
			$input->add_error('required', __(
					'This member has already set up this fee type for this interval.'
			));
		}
	}*/

	/**
	 * Callback function to validate to field
	 * 
	 * @author Michal Kliment
	 * @param $input
	 */
	/*public function valid_to ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		// value is empthy? uses fee's end date
		if (empty($value))
		{
			$fee = new Fee_Model($this->input->post('fee_id'));
			$value = $fee->to;
		}
		else
		{
			$value = date('Y-m-d', trim($input->value));
		}

		// to cannot be smaller then from
		if ($this->input->post('from') > $value)
		{
			$input->add_error('required', __('Date from must be smaller then date to.'));
		}

		// test of interval of dates
		$interval = date::interval($value, $this->input->post('from'));

		// minimal duration is one month
		if (!$interval['m'] && !$interval['y'])
		{
			$input->add_error('required', __('Minimal duration is one month.'));
		}
	}*/
	
	/**
	 * Callback function to validate invoicing type
	 * 
	 * @author Jan Dubina
	 * @param object $input
	 */
	public function valid_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$provider_fees = array();
		
		foreach (Voip_sip_Model::get_providers() as $provider)
		{
			$settings = Voip_Settings::factory($provider);
			$settings->load_data(Settings::get('voip_settings_' . strtolower($provider)));
			
			if (!empty($settings->fee))
				$provider_fees[] = $settings->fee;
		}
		
		if (in_array($this->input->post('fee_id'), $provider_fees) &&
				$input->value == Members_fee_Model::TYPE_FORWARD)
			$input->add_error('required', __('Forward invoicing is not possible with VoIP tariffs.'));
	}
	
	/**
	 * Returns array of items to invoicing in given year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param Members_fee_Model $members_fee
	 * @param integer $year
	 * @param integer $invoicing_period_number
	 * @return string
	 */
	public static function get_items_to_invoicing(
		Members_fee_Model $members_fee,
		$year,
		$invoicing_period_number
	)
	{
		if (!$members_fee->invoicing)
			return FALSE;
			
		static $fees = array();
		static $standard_vat_rates = array();
		
		$items = array();
		
		$invoice_item_model = new Invoice_item_Model();
		$phone_invoice_user_model = new Phone_invoice_user_Model();
		$vat_rate_model = new Vat_rate_Model();
		
		if (!array_key_exists($members_fee->fee_id, $fees))
		{
			$fees[$members_fee->fee_id] = array
			(
				'name' => $members_fee->service_id ? $members_fee->service->customer_service->name : $members_fee->fee->name,
				'type_id' => $members_fee->fee->type_id
			);
		}

		$fee_name = $fees[$members_fee->fee_id]['name'];
		$fee_type_id = $fees[$members_fee->fee_id]['type_id'];
		
		$invoicing_period_months = $members_fee->get_invoicing_period_months(
			$year,
			$invoicing_period_number
		);

		$item_members_fees = $members_fee->service_id ? 
			 array_keys($members_fee->where(array
				 (
					'service_id' => $members_fee->service_id,
					"member_id"	 => $members_fee->member_id
				 ))
				->select_list('id', 'member_id')) : 
			array($members_fee->id);

		$data = array
		(
			Invoice_item_Model::TYPE_MEMBERS_FEE => array(),
			Invoice_item_Model::TYPE_PHONE_INVOICE => array(),
			Invoice_item_Model::TYPE_MINIMAL_FULFILMENT => array()
		);
		
		foreach ($invoicing_period_months as $month => $month_data)
		{
			foreach ($data as $type => $type_data)
			{
				if (!array_key_exists(Vat_rate_Model::STANDARD_RATE, $data[$type]))
					$data[$type][Vat_rate_Model::STANDARD_RATE] = array();
		
				if (!array_key_exists(Vat_rate_Model::ZERO_RATE, $data[$type]))
					$data[$type][Vat_rate_Model::ZERO_RATE] = array();
			}
			
			if (!array_key_exists($month_data['start_date'], $standard_vat_rates))
			{
				$standard_vat_rates[$month_data['start_date']] = $vat_rate_model->get_active_vat_rate_id(
					Vat_rate_Model::STANDARD_RATE,
					$month_data['start_date']
				);
			}
		
			$standard_vat_rate_id = $standard_vat_rates[$month_data['start_date']];

			// Use standard or benefit price?
			if($members_fee->benefit_amount && 
				(strtotime($members_fee->benefit_date_end) >= strtotime($members_fee->activation_date)) &&
				(strtotime($members_fee->benefit_date_end) >= strtotime($month_data['start_date'])))
			{
				// If benefit, check if benefit price ENDs current month
				if(strtotime($members_fee->benefit_date_end) <= strtotime($month_data['end_date']))
				{
					$benefit_days_count = strtotime($members_fee->benefit_date_end) - strtotime($month_data['start_date']);
					// Transofrm to days
					$benefit_days_count = round($benefit_days_count / 3600 / 24) + 1;
					$basic_days_count = $month_data['days_count'] - $benefit_days_count;
				}
				else
				{
					$benefit_days_count = $month_data['days_count'];
					$basic_days_count = 0;
				}

				$price = round(
					($benefit_days_count /
					date::days_of_month($month, $year)) *
					$members_fee->benefit_amount, 2
				);

				$price += round(
					($basic_days_count /
					date::days_of_month($month, $year)) *
					$members_fee->amount, 2
				);
			}
			else
			{
				$price = round(
					($month_data['days_count'] /
					date::days_of_month($month, $year)) *
					$members_fee->amount, 2
				);
			}

			$invoiced_price = (float) $invoice_item_model->get_invoiced_price(
				$members_fee->id,
				$members_fee->member_id,
				$month_data["start_date"],
				$month_data["end_date"]
			);

			$price -= $invoiced_price;
			
			if ($price)
			{
				if ($invoiced_price)
					$name = Settings::get('invoicing_compensation_text') . ' - ' . $fee_name;
				else
					$name = $fee_name;
		
				if (!array_key_exists($name, $data[Invoice_item_Model::TYPE_MEMBERS_FEE][Vat_rate_Model::STANDARD_RATE]))
					$data[Invoice_item_Model::TYPE_MEMBERS_FEE][Vat_rate_Model::STANDARD_RATE][$name] = array();
		
				$data[Invoice_item_Model::TYPE_MEMBERS_FEE][Vat_rate_Model::STANDARD_RATE][$name][] = arr::to_object(array
				(
					'account_assignment_id' => $members_fee->account_assignment_id,
					'order_id' => $members_fee->order_id,
					'fee_type_id' => NULL,
					'type' => Invoice_item_Model::TYPE_MEMBERS_FEE,
					'start_date' => $month_data['start_date'],
					'end_date' => $month_data['end_date'],
					'name' => $name,
					'quantity' => 1,
					'service' => TRUE,
					'price' => $price,
					'vat_rate_id' => $standard_vat_rate_id,
					'months' => array($month),
					'phone_invoice_users' => array(),
					'members_fees' => $item_members_fees
				), 'stdClass', FALSE);
			}
		
			if ($members_fee->phone_group_id)
			{
				$price = 0;
				
				$phone_invoice_users = $phone_invoice_user_model->get_items_to_invoicing(
					$members_fee->id,
					$month_data['start_date'],
					$month_data['end_date']
				);
				
				if (!count($phone_invoice_users))
					return FALSE;

				foreach ($phone_invoice_users as $phone_invoice_user)
				{
					if ($members_fee->fee->type == Settings::get('fee_type_vpn'))
					{
						if ($phone_invoice_user->vat_rate_type != Vat_rate_Model::ZERO_RATE)
							$name = Settings::get('vpn_invoicing_telecommunication_services_text');
						else
							$name = Settings::get('vpn_invoicing_thirdparty_services_text');
					}
					elseif ($members_fee->fee->type == Settings::get('fee_type_voip'))
					{
						$name = Settings::get('voip_invoicing_text');
					}
		
					if ($members_fee->invoicing_with_number)
						$name .= ' ' .$phone_invoice_user->number;

					if (!array_key_exists($name, $data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type]))
						$data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type][$name] = array();
		
					$data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type][$name][] = arr::to_object(array
					(
						'account_assignment_id' => $members_fee->account_assignment_id,
						'order_id' => $members_fee->order_id,
						'fee_type_id' => $fee_type_id,
						'type' => Invoice_item_Model::TYPE_PHONE_INVOICE,
						'start_date' => $month_data['start_date'],
						'end_date' => $month_data['end_date'],
						'name' => $name,
						'quantity' => 1,
						'service' => TRUE,
						'price' => $phone_invoice_user->price,
						'vat_rate_id' => $phone_invoice_user->vat_rate_id,
						'months' => array($month),
						'phone_invoice_users' => array($phone_invoice_user->id)
					), 'stdClass', FALSE);
		
					$price += $phone_invoice_user->price;
				}
		
				$minimal_fulfilment_debt = ($members_fee->minimal_fulfilment_amount - $price);
				
				if ($minimal_fulfilment_debt > 0)
				{
					$name = Settings::get('invoice_minimal_fulfilment_debt_text');
					
					$data[Invoice_item_Model::TYPE_MINIMAL_FULFILMENT][Vat_rate_Model::STANDARD_RATE][$name][] = arr::to_object(array
					(
						'account_assignment_id' => $members_fee->account_assignment_id,
						'order_id' => $members_fee->order_id,
						'fee_type_id' => $fee_type_id,
						'type' => Invoice_item_Model::TYPE_MINIMAL_FULFILMENT,
						'start_date' => $month_data['start_date'],
						'end_date' => $month_data['end_date'],
						'name' => $name,
						'quantity' => 1,
						'service' => TRUE,
						'price' => $minimal_fulfilment_debt,
						'vat_rate_id' => $standard_vat_rate_id,
						'months' => array($month),
						'phone_invoice_users' => array()
					), 'stdClass', FALSE);
				}
			}
		}
		
		$total_price = 0;
		
		// transform to 1-dimensional array
		foreach ($data as $type => $data)
		{
			foreach ($data as $vat_rate => $data)
			{
				foreach ($data as $name => $data)
				{
					if ($members_fee->invoicing_grouped)
					{
						while (count($data))
						{
							$item = array_shift($data);
		
							foreach ($data as $i => $another_item)
							{
								if ($item->end_date == $another_item->end_date ||
									date::append_days($item->end_date, 1) == $another_item->start_date)
								{
									$item->end_date = $another_item->end_date;
									$item->price += $another_item->price;
		
									$item->months = array_unique(
										array_merge(
											$item->months,
											$another_item->months
										)
									);
		
									$item->phone_invoice_users = array_unique(
										array_merge(
											$item->phone_invoice_users,
											$another_item->phone_invoice_users
										)
									);
		
									unset($data[$i]);
								}
							}
		
							$total_price += $item->price;
		
							$items[] = $item;
						}
					}
					else
					{
						foreach ($data as $item)
						{
							$total_price += $item->price;
		
							$items[] = $item;
						}
					}
				}
			}
		}
		
		if ($total_price <= $members_fee->minimal_invoice_amount)
			return FALSE;
		
		foreach ($items as $i => $item)
		{
			// append year and month(s) to name
			if ($members_fee->invoicing_with_date)
			{
				$item->name .= " (" .$year . "/" . min($item->months);
		
				if (count($item->months) > 1)
					$item->name .= "-" . max($item->months);
		
				$item->name .= ")";
			}
		
			unset ($item->months);
		
			$items[$i] = $item;
		}

		return $items;
	}
	
	/**
	 * Generates invoice and invoice items for given members fee, year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param int $members_fee_id
	 * @param int $year
	 * @param int $invoicing_period_number
	 */
	public function generate_invoice($members_fee_id = NULL, $year = NULL, $invoicing_period_number = NULL)
	{
		// bad parameters
		if (!$members_fee_id || !$year || !$invoicing_period_number)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices', $members_fee->member_id))
			Controller::error (ACCESS);
		
		$date_inv = date('Y-m-d');

		$date_due = date::append_days(
			$date_inv,
			$members_fee->due_days
		);
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + ORM::factory('sequence')->select_list();
		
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
			$year,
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
			->selected(Settings::get('automatic_invoicing_sequence'))
			->rules('required')
			->label('sequence')
			->add_button('sequences', 'add', Sequence_Model::TYPE_INVOICE);
		
		$form->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment');
		
		$form->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2');
		
		$form->date('date_inv')
			->value(strtotime($date_inv))
			->label('Date of issue')
			->rules('required');
		
		$form->date('date_due')
			->value(strtotime($date_due))
			->label('Due date')
			->rules('required');
		
		$form->date('date_vat')
			->value(
				strtotime(
					$members_fee->get_vat_date(
						$year,
						$invoicing_period_number
					)
				)
			)
			->label('Date vat')
			->rules('required');
		
		$form->dropdown('user_id')
			->options($users)
			->selected(Settings::get('automatic_invoicing_issuer'))
			->rules('required')
			->label('Issued by');
		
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

			// $month = $invoicing_period_number * $members_fee->invoicing_period;

			// if(!$month || $month > 12)
			// {
			// 	status::error('Invalid month.');
			// 	$this->redirect(Path::instance()->previous());
			// }

			// // Get fees for invoicing for given year
			// $members_fees = $members_fee->get_fees_for_invoicing($members_fee->fee->type_id, $members_fee->invoicing_type, $members_fee->member->id, $year);
			$items = [];

			// foreach($members_fees as $mf)
			// {
				// Check, if fee should be invoiced in given month
				// if($mf->invoicing_period != Members_fee_Model::INVOICING_PERIOD_MONTHLY &&
				// 	($month) % $mf->invoicing_period !== 0)
				// {
				// 	continue;
				// }

				$t_items = self::get_items_to_invoicing(
					$members_fee,
					$year,
					$invoicing_period_number
					// $month / $mf->invoicing_period
				);

				if($t_items === FALSE)
				{
					// continue;
					$items = [];
				}
				else
				{
					$items += $t_items;
				}
			// }

			if (!empty($items))
			{			
				try
				{
					$invoice = Invoices_Controller::worker_generate_invoice(
						$members_fee->member,
						$items,
						$form_data['sequence_id'],
						$form_data['user_id'],
						date('Y-m-d', $form_data['date_inv']),
						date('Y-m-d', $form_data['date_due']),
						date('Y-m-d', $form_data['date_vat']),
						$form_data['text'],
						$form_data['note'],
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

			$this->redirect('members_fees/show/'.$members_fee_id);
		}
		else
		{
			$title = __('Generate invoice for tariff');
			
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
					->link('members_fees/show_by_member/' . $members_fee->member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->link('members_fees/show/' . $members_fee->id, $members_fee,
							$this->acl_check_view(
									'Members_Controller', 'fees',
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
	}
}
