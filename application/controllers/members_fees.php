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
	protected $_members_fee_id = NULL;

	protected $_fee_id = NULL;
	
	protected $_member_id = NULL;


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
	public function show_all($limit_results = 40, $order_by = 'id',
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
		
		$grid->order_callback_field('fee_amount')
			->label('Fee')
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
			// convert to 2-dimensional array
			$arr_members_fees[$member_fee->fee_type_id][] = $member_fee;

			// this fee type is not yet in array
			if (!isset($arr_fee_types[$member_fee->fee_type_id]))
				$arr_fee_types[$member_fee->fee_type_id] = $member_fee->fee_type_name;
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

			// access control
			if ($this->acl_check_new('Members_Controller', 'fees', $member->id))
			{
				$members_fees_grids[$fee_type_id]->add_new_button(
						'members_fees/add/'.$member->id.'/'.$fee_type_id,
						__('Add new'),
						array('class' => 'popup_link')
				);
			}

			// set grid fields
			$members_fees_grids[$fee_type_id]->field('id')
					->label(__('Id'));
			
			$members_fees_grids[$fee_type_id]->callback_field('fee_fee')
					->label(__('Fee'))
					->callback('callback::money');
			
			$members_fees_grids[$fee_type_id]->callback_field('fee_name')
					->label(__('Name'))
					->callback('Members_fees_Controller::fee_name_field');
			
			$members_fees_grids[$fee_type_id]->field('activation_date');
			
			$members_fees_grids[$fee_type_id]->field('deactivation_date');
			
			$members_fees_grids[$fee_type_id]->callback_field('status')
					->class('center')
					->callback('Members_fees_Controller::status_field');
			
			$members_fees_grids[$fee_type_id]->callback_field('invoicing_period')
					->label(__('Invoicing period'))
					->callback('callback::invoicing_period_field');
			
			$members_fees_grids[$fee_type_id]->callback_field('invoicing_type')
					->label(__('Invoicing type'))
					->callback('callback::invoicing_type_field');

			$members_fees_grids[$fee_type_id]->callback_field('contract_id')
					->label('Contract')
					->callback('callback::contract_field');

			$actions = $members_fees_grids[$fee_type_id]->grouped_action_field();
			
			// access control
			if ($this->acl_check_view('Members_Controller', 'fees', $member->id))
			{
				$actions->add_conditional_action()
						->icon_action('show')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/show');
			}
			
			// access control
			if ($this->acl_check_edit('Members_Controller', 'fees', $member->id))
			{
				$actions->add_conditional_action()
						->icon_action('edit')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/edit')
						->class('popup_link');
			}

			// access control
			if ($this->acl_check_delete('Members_Controller', 'fees', $member->id))
			{
				$actions->add_conditional_action()
						->icon_action('delete')
						->condition('special_type_id_is_not_membership_interrupt')
						->url('members_fees/delete')
						->class('delete_link');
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
		$view->content->member = $member;
		$view->content->fee_types = $arr_fee_types;
		$view->content->members_fees_grids = $members_fees_grids;
		$view->content->default_fee = $default_fee;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detailt of members fee (tariff)
	 * 
	 * @author Michal Kliment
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
		
		$title = __('Show detail of tariff');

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
				->link('members_fees/show_by_member/' . $members_fee->member_id, 'Tariffs',
						$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
				->text($members_fee->fee->name . ' (' . $members_fee->fee->fee . ')');
		
		// print invocing months only for tariff with invoicing
		if ($members_fee->invoicing)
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

			$grid->callback_field('year')
				->callback('members_fee_invoice_item_field', $members_fee)
				->label('Invoice');

			$grid->datasource($invoicing_periods);
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('members_fees/show');
		$view->content->headline = $title;
		$view->content->members_fee = $members_fee;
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
		$contract_model = new Contract_Model();
		
		// member is set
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
			
			$members_fee_model = new Members_fee_Model();
			
			$members_fees = $members_fee_model
				->where('member_id', $member->id)
				->orderby('activation_date')
				->find_all();
			
			$activation_date = strtotime ($member->entrance_date);
			
			$deactivation_date = strtotime(Settings::get('fee_default_date_to'));
			
			$contracts = $contract_model
				->where('member_id', $member->id)
				->orderby('start_date')
				->find_all();
			
			foreach ($contracts as $contract)
			{
				$activation_date = strtotime ($contract->start_date);
				$deactivation_date = (!$contract->auto_switch_to_indefinite) ? strtotime ($contract->end_date) : strtotime(Settings::get('fee_default_date_to'));
			}
			
			foreach ($members_fees as $members_fee)
			{
				if ($members_fee->deactivation_date != Settings::get('fee_default_date_to'))
					$activation_date = strtotime (date::append_days($members_fee->deactivation_date, 1));
				else
					$activation_date = strtotime (date::create(1, date('m'), date('Y')));
			}
			
			if ($activation_date > $deactivation_date)
			{
				$deactivation_date = strtotime(Settings::get('fee_default_date_to'));
			}
			
			$title = __('Add new tariff to member') . ' ' . $member->name;
			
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
				->link('members_fees/show_by_member/'.$member->id, 'Tariffs',
					$this->acl_check_view(
						'Members_Controller', 'fees', $member->id
					)
				);
		}
		else
		{
			$members = array
			(
				NULL => '----- ' . __('Select member') . ' -----'
			) + ORM::factory('member')->select_list_grouped();
			
			$activation_date = $deactivation_date = strtotime(date::create(1, date('m'), date('Y')));
			
			$title = __('Add new tariff');
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('members_fees/show_all', 'Tariffs',
					$this->acl_check_view('Members_Controller', 'fees')
				);
		}
		
		$breadcrumbs->text('Add new');
		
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
		else
		{	
			$fee_types = array
			(
				NULL => '---- ' . __('Select type') . ' -----'
			) + ORM::factory('enum_type')->get_values(
				Enum_type_Model::FEE_TYPE_ID
			);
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
			
		$fees = array
		(
			NULL => '---- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list_without_membership_interrupt(
			$fee_type_id
		);

		$speed_classes = array
		(
			NULL => '---- ' .__('Select speed class') . ' -----'
		) + ORM::factory('speed_class')->select_list();

		$contracts = array
		(
			NULL => '----- ' . __('Select contract') . ' -----'
		);
		
		if ($member_id)
		{
			$contracts += $contract_model
					->where('member_id', $member_id)
					->select_list();
		}
		else
		{
			$contracts += $contract_model
					->select_list();
		}

		$form = new Forge();
		
		$form->group('Basic data');
		
		if (!$member_id)
		{
			$form->dropdown('member_id')
				->options($members)
				->label('Member')
				->rules('required');
		}
		
		if (!$fee_type_id)
		{
			$form->dropdown('fee_type')
				->options($fee_types);
		}

		$form->dropdown('fee_id')
			->style('width: 320px')
			->options($fees)
			->label('Fee')
			->rules('required')
			->callback(array($this, 'valid_fee'))
			->add_button('fees');

		$form->input('fee')
			->label('Amount')
			->rules('required|valid_numeric');

		$form->dropdown('speedclass_id')
			->style('width: 320px')
			->options($speed_classes)
			->label('Speed class')
			->add_button('speed_classes');

		$form->dropdown('contract_id')
			->label('Contract')
			->options($contracts);
		
		$form->date('activation_date')
			->label('Activation date')
			->rules('required')
			->value($activation_date);
		
		$form->date('deactivation_date')
			->label('Deactivation date')
			->rules('required')
			->value($deactivation_date);
		
		$form->textarea('comment');
		
		$invoicing_group = $form->group('Invoicing');
		
		$invoicing_group->checkbox('invoicing')
			->label('Invoicing');
		
		$invoicing_group->checkbox('invoicing_auto')
			->label('Automatic invoicing');
		
		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->callback(array($this, 'valid_invoicing'));
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->callback(array($this, 'valid_invoicing'));
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->label('Account assignment')
			->add_button('account_assignments');
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$invoicing_group->dropdown('order_id')
			->options($orders)
			->label('Order2')
			->add_button('orders');
		
		$invoicing_group->checkbox('invoicing_grouped')
			->label('Invoicing grouped')
			->help('members_fees_invoicing_grouped');
		
		$invoicing_group->checkbox('invoicing_with_date')
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$form->submit('Submit');

		if ($_POST && isset($_POST['fee_id']))
		{
			$fee = new Fee_Model($_POST['fee_id']);
			if ($fee->type_id == $internet_enum)
			{
				$form->inputs['speedclass_id']->rules('required');
			}
		}

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$members_fee = new Members_fee_Model();

			try
			{
				$members_fee->transaction_start();
				
				$members_fee->fee_id = $form_data['fee_id'];
				$members_fee->fee_amount = $form_data['fee'];
				$members_fee->speed_class_id = $form_data['speedclass_id'];
				$members_fee->contract_id = $form_data['contract_id'];
				
				if ($member_id)
					$members_fee->member_id = $member_id;
				else
					$members_fee->member_id = $form_data['member_id'];
				
				$members_fee->activation_date = date('Y-m-d', $form_data['activation_date']);
				$members_fee->deactivation_date = date('Y-m-d', $form_data['deactivation_date']);
				$members_fee->comment = $form_data['comment'];
				
				$members_fee->invoicing = $form_data['invoicing'];
				
				if ($members_fee->invoicing)
				{
					$members_fee->invoicing_auto = $form_data['invoicing_auto'];
					$members_fee->invoicing_period = $form_data['invoicing_period'];
					$members_fee->invoicing_type = $form_data['invoicing_type'];
					$members_fee->account_assignment_id = $form_data['account_assignment_id'];
					$members_fee->order_id = $form_data['order_id'];
					$members_fee->invoicing_grouped = (int) $form_data['invoicing_grouped'];
					$members_fee->invoicing_with_date = (int) $form_data['invoicing_with_date'];
				}
				
				$members_fee->save_throwable();
				
				$members_fee->transaction_commit();
				status::success('Member fee has been successfully added.');
				
				$this->redirect('show', $members_fee->id);
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				status::error('Error - Cannot add members fee.');
				
				$this->redirect('show_all');
			}
		}
		else
		{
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
			Controller::error(ACCESS);
		
		$this->_members_fee_id = $members_fee->id;
		
		$this->_member_id = $members_fee->member_id;

		$fee_type_id = $members_fee->fee->type_id;

		$fees = array
		(
			NULL => '---- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list_without_membership_interrupt(
			$fee_type_id
		);
		
		$speed_classes = array
		(
			NULL => '---- ' .__('Select speed class') . ' -----'
		) + ORM::factory('speed_class')->select_list();

		$contract_model = new Contract_Model();
		$contract_ids = array
		(
			NULL => '---- ' .__('Select contract') . ' -----'
		);
		if ($this->_member_id)
		{
			$members_contracts = $contract_model->where('member_id', $this->_member_id)->find_all();
			foreach ($members_contracts AS $mc)
			{
				$contract_ids[$mc->id] = $mc;
			}
		}
		
		$form = new Forge();
		
		$form->group('Basic data');

		$form->dropdown('fee_id')
			->options($fees)
			->selected($members_fee->fee->id)
			->label('Fee')
			->rules('required')
			->callback(array($this, 'valid_fee'))
			->add_button('fees');

		$form->input('fee')
			->label('Amount')
			->rules('required|valid_numeric')
			->value($members_fee->fee_amount);

		$form->dropdown('speedclass_id')
			->style('width: 320px')
			->options($speed_classes)
			->label('Speed class')
			->selected($members_fee->speed_class_id)
			->add_button('speed_classes');

		$form->dropdown('contract_id')
			->label('Contract')
			->options($contract_ids)
			->selected($members_fee->contract_id);

		$internet_enum = ORM::factory('enum_type')->get_type_id
		(
			'internet',
			ORM::factory('enum_type_name')->where('type_name', 'Fees types')->find_all()->current()->id
		);

		if ($fee_type_id == $internet_enum)
		{
			$form->inputs['speedclass_id']->rules('required');
		}
		
		$form->date('activation_date')
			->label('Activation date')
			->rules('required')
			->value(strtotime($members_fee->activation_date))
			->callback(array($this, 'valid_fee'));
		
		$form->date('deactivation_date')
			->label('Deactivation date')
			->rules('required')
			->value(strtotime($members_fee->deactivation_date))
			->callback(array($this, 'valid_fee'));
		
		$form->textarea('comment');
		
		$invoicing_group = $form->group('Invoicing');
		
		$invoicing_group->checkbox('invoicing')
			->label('Invoicing')
			->checked($members_fee->invoicing);
		
		$invoicing_group->checkbox('invoicing_auto')
			->label('Automatic invoicing')
			->checked($members_fee->invoicing_auto);
		
		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->selected($members_fee->invoicing_period)
			->callback(array($this, 'valid_invoicing'));
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->selected($members_fee->invoicing_type)
			->callback(array($this, 'valid_invoicing'));
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->add_button('account_assignments');
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$invoicing_group->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->add_button('orders');
		
		$invoicing_group->checkbox('invoicing_grouped')
			->checked($members_fee->invoicing_grouped)
			->label('Invoicing grouped')
			->help('members_fees_invoicing_grouped');
		
		$invoicing_group->checkbox('invoicing_with_date')
			->checked($members_fee->invoicing_with_date)
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$form->submit('Submit');

		if ($_POST && isset($_POST['fee_id']))
		{
			$fee = new Fee_Model($_POST['fee_id']);
			if ($fee->type_id == $internet_enum)
			{
				$form->inputs['speedclass_id']->rules('required');
			}
		}

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$members_fee->transaction_start();

				$members_fee->fee_id = $form_data['fee_id'];
				$members_fee->fee_amount = $form_data['fee'];
				
				$members_fee->activation_date = date('Y-m-d', $form_data['activation_date']);
				$members_fee->deactivation_date = date('Y-m-d', $form_data['deactivation_date']);
				$members_fee->comment = $form_data['comment'];
				
				$members_fee->invoicing = $form_data['invoicing'];

				$members_fee->speed_class_id = $form_data['speedclass_id'];
				$members_fee->contract_id = $form_data['contract_id'];
				
				if ($members_fee->invoicing)
				{
					$members_fee->invoicing_auto = $form_data['invoicing_auto'];
					$members_fee->invoicing_period = $form_data['invoicing_period'];
					$members_fee->invoicing_type = $form_data['invoicing_type'];
					$members_fee->account_assignment_id = $form_data['account_assignment_id'];
					$members_fee->order_id = $form_data['order_id'];
					$members_fee->invoicing_grouped = (int) $form_data['invoicing_grouped'];
					$members_fee->invoicing_with_date = (int) $form_data['invoicing_with_date'];
				}
				else
				{
					$members_fee->invoicing_auto = NULL;
					$members_fee->invoicing_period = NULL;
					$members_fee->invoicing_type = NULL;
					$members_fee->account_assignment_id = NULL;
					$members_fee->order_id = NULL;
					$members_fee->invoicing_grouped = NULL;
					$members_fee->invoicing_with_date = NULL;
				}
				
				$members_fee->save_throwable();
				
				$members_fee->transaction_commit();
				status::success('Members fee has been successfully updated.');
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				status::error('Error - Cannot update members fee.');
			}
			
			$this->redirect('show', $members_fee->id);
		}
		else
		{
			$title = __('Edit tariff of member'). ' ' . $members_fee->member->name;
			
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
					)->link('members_fees/show/' . $members_fee->id, $members_fee->fee->name . ' (' . $members_fee->fee->fee . ')',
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
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function delete ($members_fee_id = NULL)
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
		
		$member_id = $members_fee->member_id;
		
		try
		{
			$members_fee->transaction_start();
			
			// stores member to later redirect to list of his tariffs
			$member = new Member_Model($members_fee->member_id);
			
			// deletes members fee
			$members_fee->delete_throwable();
			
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

	 	$this->redirect('members_fees/show_by_member/'.$member_id);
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
		
		$filter_form->add('fee_amount')
			->label('Fee')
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
		
		$fee_id = $this->_fee_id ? $this->_fee_id : (int) $this->input->post('fee_id');
		
		$fee = new Fee_Model($fee_id);
		
		if ($fee->id)
		{
			$activation_time = strtotime($this->input->post('activation_date'));
			$deactivation_time = strtotime($this->input->post('deactivation_date'));
			
			if ($activation_time > $deactivation_time)
			{
				$input->add_error('required', __('Date of activation cannot be greater than date of deactivation.'));
			}
			
			$member_id = $this->_member_id ? $this->_member_id : $this->input->post('member_id');
			
			$members_fee_model = new Members_fee_Model();
			
			// find all members fees of members
			$members_fees = $members_fee_model
				->where('member_id', $member_id)
				->find_all();
			
			foreach ($members_fees as $members_fee)
			{
				// it is different type, let it be
				if ($members_fee->fee->type_id != $fee->type_id)
					continue;
				
				// dates don't collide
				if ($deactivation_time < strtotime($members_fee->activation_date) || 
					$activation_time > strtotime($members_fee->deactivation_date))
				{
					continue;
				}
				
				if ($members_fee->id == $this->_members_fee_id)
					continue;
				
				$input->add_error('required', __('This member has already set up this fee type for this interval.'));
			}
		}
		else
		{
			$input->add_error('required', __('Invalid fee.'));
		}
	}
	
	/**
	 * Callback function to validate invoicing's fields
	 * 
	 * @author Michal Kliment
	 * @param type $input
	 */
	public function valid_invoicing ($input = NULL)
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
	}
	
	/**
	 * Callback function to validate form field
	 * 
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_from ($input = NULL)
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
	}

	/**
	 * Callback function to validate to field
	 * 
	 * @author Michal Kliment
	 * @param $input
	 */
	public function valid_to ($input = NULL)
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
	}

	/**
	 * Callback function to render fee's name
	 *
	 * @author Michal Kliment
	 * @param $item
	 * @param $name
	 */
	protected static function fee_name_field($item, $name)
	{
		// translates only read-only fee names
		if ($item->readonly)
			echo __(''.$item->fee_name);
		else
			echo $item->fee_name;
	}

	/**
	 * Callback function to render images for status field
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 */
	protected static function status_field($item, $name)
	{
		// finds active fee for current date and this member and this fee type
		$activate_fee = ORM::factory('members_fee')->get_active_fee_by_member_type(
				$item->member_id, $item->fee_type_id
		);

		// tariff is active
		if ($activate_fee && $activate_fee->id == $item->id)
		{
			// show active image
			echo html::image(array
			(
				'src' => resource::state('active'),
				'alt' => __('Active'),
				'title' => __('Active')
			));
		}
		else
		{
			// show inactive image
			echo html::image(array
			(
				'src' => resource::state('inactive'),
				'alt' => __('Inactive'),
				'title' => __('Inactive')
			));
		}
	}
	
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
	public static function get_items_to_invoice(Members_fee_Model $members_fee, $year, $invoicing_period_number)
	{
		$items = array();
		
		$start_month = ($invoicing_period_number - 1) * $members_fee->invoicing_period + 1;
		$end_month = ($invoicing_period_number * $members_fee->invoicing_period);
		
		$start_offset = 0;
		$end_offset = 0;
		
		$start_date = date::create(1, $start_month, $year);
		$end_date = date::create(date::days_of_month($end_month, $year), $end_month, $year);
		
		$start_time = strtotime($start_date);
		$end_time = strtotime($end_date);
		
		$activation_time = strtotime($members_fee->activation_date);
		$deactivation_time = strtotime($members_fee->deactivation_date);
		
		if ($start_time < $deactivation_time && $end_time > $activation_time)
		{
			if ($start_time < $activation_time)
			{
				$start_date = $members_fee->activation_date;

				$pd = date_parse($start_date);

				$start_month = $pd['month'];
				$start_offset = $pd['day'] - 1;
			}

			if ($end_time > $deactivation_time)
			{
				$end_date = $members_fee->deactivation_date;

				$pd = date_parse($end_date);

				$end_month = $pd['month'];
				$end_offset = date::days_of_month($end_month, $year) - $pd['day'];
			}
			
			$months = $start_dates = $end_dates = array();

			for($month = $start_month; $month <= $end_month; $month++)
			{
				$months[$month] = date::days_of_month($month, $year);
				$start_dates[$month] = date::create(1, $month, $year);
				$end_dates[$month] = date::create($months[$month], $month, $year);
			}

			$months[$start_month] -= $start_offset;
			$months[$end_month] -= $end_offset;
			
			$start_dates[$start_month] = $start_date;
			$end_dates[$end_month] = $end_date;
			
			$amount = 0;
			foreach ($months as $month => $days)
			{
				$amount += round(
					$days / date::days_of_month($month, $year) * $members_fee->fee_amount, 2
				);
				
				if ($members_fee->invoicing_grouped)
					continue;
				
				$name = $members_fee->fee->name;
				
				if ($members_fee->invoicing_with_date)
					$name .= ' (' . $year . '/' . $month . ')';
				
				$items[] = array
				(
					'amount' => $amount,
					'start_date' => $start_dates[$month],
					'end_date' => $end_dates[$month],
					'name' => $name
				);

				$amount = 0;
			}
			
			if ($members_fee->invoicing_grouped)
			{
				$name = $members_fee->fee->name;
				
				if ($members_fee->invoicing_with_date)
				{
					$name .= ' (' . $year . '/' . $start_month;
					
					if ($start_month != $end_month)
						$name .= '-'. $end_month;
					
					$name .= ')';
				}
				
				$items[] = array
				(
					'amount' => $amount,
					'start_date' => $start_date,
					'end_date' => $end_date,
					'name' => $name
				);
			}
		}
		
		return $items;
	}
	
	/**
	 * Generates invoice and invoice items for given members fee, year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param type $members_fee_id
	 * @param type $year
	 * @param type $invoicing_period_number
	 */
	public function generate_invoice($members_fee_id = NULL, $year = NULL, $invoicing_period_number = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices', $members_fee->member_id))
			Controller::error (ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->date('date_inv')
			->label('Date of issue')
			->rules('required');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$invoice_items_count = Invoices_Controller::worker_generate_members_fee(
					$members_fee,
					$year,
					$invoicing_period_number,
					date('Y-m-d', $form_data['date_inv'])
				);

				status::success('Invoice with %s items has been successfully generated.', TRUE, array($invoice_items_count));
			}
			catch (Exception $e)
			{
				status::error('Error - Cannot generate invoice.', $e);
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
					)->link('members_fees/show/' . $members_fee->id, $members_fee->fee->name . ' (' . $members_fee->fee->fee . ')',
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
