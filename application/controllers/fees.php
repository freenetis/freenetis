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
 * Controller handles fees in system.
 * Fee is payment, which can be single-shot (payed just once) or regular (payed
 * after some time interval periodicly).
 * 
 * @package	Controller
 */
class Fees_Controller extends Controller
{
	/**
	 * Constructor, only test if finance is enabled
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
	
	private $fee_id = NULL;

	/**
	 * Default function for Fees.
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		url::redirect(url_lang::base() . 'fees/show_all');
	}

	/**
	 * Shows all fees table.
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'from',
			$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		// check if logged user have access right to view all fees
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::error(ACCESS);

		// to-do - pagination
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		$allowed_order_type = array('id', 'type', 'name', 'default_amount', 'enabled');
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'type';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$filter_form = self::create_filter_form();

		$fee_model = new Fee_Model();
		
		$total_fees = $fee_model->count_all_fees($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_fees)
			$sql_offset = 0;
		
		$fees = $fee_model->get_all_fees(
			$sql_offset, $limit_results, $order_by, $order_by_direction,
			$filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/fees/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;

		// create grid
		$grid = new Grid('fees', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_fees,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));

		// add button for new translation
		// check if logged user have access right to add new translation
		if ($this->acl_check_new('Fees_Controller', 'fees'))
		{
			$grid->add_new_button('fees/add', __('Add new fee'));
		}

		// set grid fields
		$grid->order_field('id')
			->label('ID');

		$grid->order_callback_field('enabled')
			->callback('enabled_field', 'fees/toggle/')
			->class('center')
			->label('State');
		
		$grid->order_callback_field('name')
				->callback(array($this, 'name_field'));
		
		$grid->order_field('type');
		
		$grid->order_callback_field('default_amount')
				->callback('callback::money', 'print_zero');
		
		$grid->order_field('default_duration');
		
		$grid->field('speed_classes');
		
		$grid->field('cto_connection_types')
			->label('Connection types according to cto');
		
		$actions = $grid->grouped_action_field();
		
		// check if logged user have access right to show this enum types
		if ($this->acl_check_view('Fees_Controller', 'fees'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('fees/show');
		}

		// check if logged user have access right to edit this enum types
		if ($this->acl_check_edit('Fees_Controller', 'fees'))
		{
			$actions->add_conditional_action()
					->icon_action('edit')
					->condition('is_not_readonly')
					->url('fees/edit');
		}

		// check if logged user have access right to delete this enum_types
		if ($this->acl_check_delete('Fees_Controller', 'fees'))
		{
			$actions->add_conditional_action()
					->icon_action('delete')
					->condition('is_not_readonly')
					->url('fees/delete')
					->class('delete_link');
		}

		$grid->datasource($fees);

		// create view for this template
		$view = new View('main');
		$view->title = __('Fees');
		$view->breadcrumbs = __('Fees');
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('Fees');
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of fee
	 * 
	 * @author Michal Kliment
	 * @param integer $fee_id
	 */
	public function show($fee_id = NULL)
	{
		// bad parameter
		if (!$fee_id)
			Controller::warning (ACCESS);
		
		$fee = new Fee_Model($fee_id);
		
		// record doesn't exist
		if (!$fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::error (ACCESS);
		
		$members_fee_model = new Members_fee_Model();
		
		$members_fees = $members_fee_model->get_all_members_fees_by_fee_id(
			$fee->id
		);
		
		$grid = new Grid(NULL, '', array
		(
			'use_paginator' => FALSE,
			'use_selector' => FALSE
		));
		
		$grid->field('id')
			->label('ID');
		
		$grid->callback_field('state')
			->callback('enabled_field')
			->class('center');
		
		$grid->link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member');
		
		$grid->callback_field('amount')
			->label('Amount')
			->callback('money');
		
		$grid->callback_field('activation_date');
		
		$grid->callback_field('deactivation_date');
		
		$grid->link_field('speed_class_id')
			->link('speed_classes/show', 'speed_class_name')
			->label('Speed class');
		
		$grid->callback_field('invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->callback_field('invoicing_auto')
			->label('Automatic invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->callback_field('invoicing_period')
			->callback('invoicing_period_field');
			
		$grid->callback_field('invoicing_type')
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
		
		$speed_classes_grid = new Grid(NULL, '', array
		(
			'use_paginator' => FALSE,
			'use_selector' => FALSE
		));
		
		$speed_classes_grid->field('id')
			->label('ID');
		
		$speed_classes_grid->field('name');
		
		$speed_classes_grid->callback_field('ceil')
			->label('Maximal speed')
			->help(help::hint('qos_ceil'))
			->callback('callback::speed_class_ceil_field');
		
		$speed_classes_grid->callback_field('normal_speed')
			->label('Normal speed')
			->help(help::hint('qos_normal'))
			->callback('callback::speed_class_normal_speed_field');
		
		$speed_classes_grid->callback_field('rate')
			->label('Minimal speed')
			->help(help::hint('qos_rate'))
			->callback('callback::speed_class_rate_field');
		
		$speed_classes_grid->datasource($fee->speed_classes);
		
		$cto_connection_types_grid = new Grid(NULL, '', array
		(
			'use_paginator' => FALSE,
			'use_selector' => FALSE
		));
		
		$cto_connection_types_grid->field('id')
			->label('ID');
		
		$cto_connection_types_grid->field('name');
		
		$cto_connection_types_grid->callback_field('vhcn')
			->callback('boolean')
			->label('VHCN');
		
		$cto_connection_types_grid->callback_field('docsis')
			->callback('boolean')
			->label('DOCSIS');
		
		$cto_connection_types_grid->datasource($fee->cto_connection_types);
		
		if ($fee->type->read_only)
		{
			$fee_type = ORM::factory('translation')
				->get_translation($fee->type->value);
		}
		else
		{
			$fee_type = $fee->type->value;
		}
		
		$title = __('Show detail of fee');
		
		$breadcrumbs = breadcrumbs::add()
			->link('fees/show_all', 'Fees', $this->acl_check_view('Fees_Controller', 'fees'))
			->text($fee);
		
		$links = array();
		
		if ($this->acl_check_edit('Fees_Controller', 'fees'))
		{
			$links[] = html::anchor('fees/edit/'.$fee->id, __('Edit'));
		}
		
		if ($this->acl_check_delete('Fees_Controller', 'fees'))
		{
			$links[] = html::anchor('fees/delete/'.$fee->id, __('Delete'),
			array
			(
				'class' => 'delete_link'
			));
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->action_logs = action_logs::object_last_modif($fee, $fee_id);
		$view->title = $title;
		$view->content = new View('fees/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->fee = $fee;
		$view->content->fee_type = $fee_type;
		$view->content->grid = $grid;
		$view->content->speed_classes_grid = $speed_classes_grid;
		$view->content->cto_connection_types_grid = $cto_connection_types_grid;
		$view->render(TRUE);
	}

	/**
	 * Adds new fee
	 * 
	 * @author David Raška, Michal Kliment
	 */
	public function add($fee_type_id = NULL)
	{
		// access control
		if (!$this->acl_check_new('Fees_Controller', 'fees'))
			Controller::error(ACCESS);
		
		if ($fee_type_id)
		{
			// bad parameter
			 if (!is_numeric($fee_type_id))
				 Controller::warning (PARAMETER);
			
			$fee_type = new Enum_type_Model($fee_type_id);

			// bad parameter
			if (!$fee_type->id || $fee_type->type_id != Enum_type_Model::FEE_TYPE_ID)
				Controller::error(RECORD);
		}
		
		$types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('enum_type')
			->get_values(Enum_type_Model::FEE_TYPE_ID);
		
		$invoicing_periods = array
		(
			NULL => '----- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$invoicing_grouped_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		);
		//+ Members_fee_Model::get_invoicing_grouped_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();

		$form = new Forge();
		
		$form->group('Basic information');

		$form->checkbox('enabled')
			->label('Enabled')
			->checked(TRUE);
		
		$form->dropdown('type_id')
			->label('Type')
			->rules('required')
			->options($types)
			->selected($fee_type_id);
		
		$form->input('name')
			->label('Name')
			->rules('required');
		
		$form->input('default_amount')
			->rules('valid_numeric')
			->help('fees_default_amount');
		
		$form->input('default_duration')				
			->rules('valid_numeric')
			->class('increase_decrease_buttons')
			->help('fees_default_duration');
		
		$form->dropdown('speed_class_ids[]')
			->label('Speed classes')
			->options(ORM::factory('speed_class')->select_list())
			->multiple('multiple')
			->size(20);
			
		$form->dropdown('cto_connection_type_ids[]')
			->label('Connection types according to CTO')
			->options(ORM::factory('cto_connection_type')->select_list())
			->multiple('multiple')
			->size(20);
		
		$form->checkbox('default_invoicing')
			->label('Default invoicing')
			->help('fees_default_invoicing');
		
		$form->checkbox('default_invoicing_auto')
			->label('Default automatic invoicing')
			->help('fees_default_invoicing_auto');
		
		$form->dropdown('default_invoicing_period')
			->options($invoicing_periods)
			->help('fees_default_invoicing_period');
		
		$form->dropdown('default_invoicing_type')
			->options($invoicing_types)
			->callback(array($this, 'valid_invoicing_type'))
			->help('fees_default_invoicing_type');
		
		$form->dropdown('default_invoicing_grouped_type')
			->label('Default grouping items')
			->options($invoicing_grouped_types)
			->help('fees_default_invoicing_grouped_type');
		
		$form->checkbox('default_invoicing_with_date')
			->label('Default invoicing with date')
			->help('fees_default_invoicing_with_date');
		
		$form->dropdown('default_account_assignment_id')
			->label('Default account assignment')
			->options($account_assignments)
			->add_button('account_assignments')
			->help('fees_default_account_assignment');
		
		$form->dropdown('default_order_id')
			->label('Default order')
			->options($orders)
			->add_button('orders')
			->help('fees_default_order');
		
		$form->submit('Add');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$fee = new Fee_Model();
			
			try
			{
				$fee->transaction_start();
				
				$fee->enabled = $form_data["enabled"];
				$fee->type_id = $form_data["type_id"];
				$fee->name = $form_data["name"];
				$fee->default_amount = $form_data["default_amount"];
				$fee->default_duration = $form_data["default_duration"];				
				
				$fee->default_invoicing = $form_data["default_invoicing"];
				
				if ($fee->default_invoicing)
				{
					$fee->default_invoicing_auto = $form_data["default_invoicing_auto"];
					$fee->default_invoicing_period = $form_data["default_invoicing_period"];
					$fee->default_invoicing_type = $form_data["default_invoicing_type"];
					$fee->default_invoicing_grouped_type = $form_data["default_invoicing_grouped_type"];
					$fee->default_invoicing_with_date = $form_data["default_invoicing_with_date"];
					$fee->default_account_assignment_id = $form_data["default_account_assignment_id"];
					$fee->default_order_id = $form_data["default_order_id"];
				}
				
				if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))))
				{
					foreach ($form_data["speed_class_ids"] as $speed_class_id)
					{
						$speed_class = new Speed_class_Model($speed_class_id);
						$fee->add($speed_class);
					}
					
					foreach ($form_data["cto_connection_type_ids"] as $cto_connection_type_id)
					{
						$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);
						$fee->add($cto_connection_type);
					}
				}
				
				$fee->save_throwable();
				
				$fee->transaction_commit();
				
				status::success('Fee has been successfully added.');
				
				$this->redirect('fees/show/', $fee->id);
			}
			catch (Exception $e)
			{
				$fee->transaction_rollback();
				status::error('Error - cant add fee.');
				Log::add_exception($e);
				
				$this->redirect('fees/show_all');
			}
		}
		else
		{
			$headline = __('Add fee');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
					->link('fees/show_all', 'Fees',
							$this->acl_check_view('Fees_Controller', 'fees'))
					->text('Add');

			// view for adding translation
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits fee
	 * 
	 * @author David Raška, Michal Kliment
	 * @param integer $fee_id
	 */
	public function edit($fee_id = NULL)
	{
		if (!$fee_id)
			Controller::warning(PARAMETER);
		
		// access control
		if (!$this->acl_check_edit('Fees_Controller', 'fees'))
			Controller::error(ACCESS);

		$fee = new Fee_Model($fee_id);

		// item is read only
		if ($fee->readonly)
			Controller::error(READONLY);
		
		$types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('enum_type')
			->get_values(Enum_type_Model::FEE_TYPE_ID);
		
		$invoicing_periods = array
		(
			NULL => '----- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$invoicing_grouped_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		);
				//+ Members_fee_Model::get_invoicing_grouped_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();

		$form = new Forge();
		
		$form->group('Basic information');

		$form->checkbox('enabled')
			->label('Enabled')
			->checked($fee->enabled);
		
		$form->dropdown('type_id')
			->label('Type')
			->rules('required')
			->options($types)
			->selected($fee->type_id);
		
		$form->input('name')
			->label('Name')
			->rules('required')
			->value($fee->name);
		
		$form->input('default_amount')
			->rules('valid_numeric')
			->value($fee->default_amount)
			->help('fees_default_amount');
		
		$form->input('default_duration')				
			->rules('valid_numeric')
			->class('increase_decrease_buttons')
			->value($fee->default_duration)
			->help('fees_default_duration');
		
		$form->dropdown('speed_class_ids[]')
			->label('Speed classes')
			->options(ORM::factory('speed_class')->select_list())
			->selected($fee->speed_classes->select_list('id', 'id'))
			->multiple('multiple')
			->size(20);
			
		$form->dropdown('cto_connection_type_ids[]')
			->label('Connection types according to CTO')
			->options(ORM::factory('cto_connection_type')->select_list())
			->selected($fee->cto_connection_types->select_list('id', 'id'))
			->multiple('multiple')
			->size(20);
		
		$form->checkbox('default_invoicing')
			->checked($fee->default_invoicing)
			->label('Default invoicing')
			->help('fees_default_invoicing');
		
		$form->checkbox('default_invoicing_auto')
			->checked($fee->default_invoicing_auto)
			->label('Default automatic invoicing')
			->help('fees_default_invoicing_auto');
		
		$form->dropdown('default_invoicing_period')
			->options($invoicing_periods)
			->selected($fee->default_invoicing_period)
			->help('fees_default_invoicing_period');
		
		$form->dropdown('default_invoicing_type')
			->options($invoicing_types)
			->selected($fee->default_invoicing_type)
			->callback(array($this, 'valid_invoicing_type'))
			->help('fees_default_invoicing_type');
		
		$form->dropdown('default_invoicing_grouped_type')
			->label('Default grouping items')
			->options($invoicing_grouped_types)
			->selected($fee->default_invoicing_grouped_type)
			->help('fees_default_invoicing_grouped_type');
		
		$form->checkbox('default_invoicing_with_date')
			->checked($fee->default_invoicing_with_date)
			->label('Default invoicing with date')
			->help('fees_default_invoicing_with_date');
		
		$form->dropdown('default_account_assignment_id')
			->label('Default account assignment')
			->options($account_assignments)
			->selected($fee->default_account_assignment_id)
			->add_button('account_assignments')
			->help('fees_default_account_assignment');
		
		$form->dropdown('default_order_id')
			->label('Default order')
			->options($orders)
			->selected($fee->default_order_id)
			->add_button('orders')
			->help('fees_default_order');
		
		$form->submit('Edit');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$fee->transaction_start();
				
				$fee->enabled = $form_data["enabled"];
				$fee->type_id = $form_data["type_id"];
				$fee->name = $form_data["name"];
				$fee->default_amount = $form_data["default_amount"];
				$fee->default_duration = $form_data["default_duration"];				
				
				$fee->default_invoicing = $form_data["default_invoicing"];
				
				if ($fee->default_invoicing)
				{
					$fee->default_invoicing_auto = $form_data["default_invoicing_auto"];
					$fee->default_invoicing_period = $form_data["default_invoicing_period"];
					$fee->default_invoicing_type = $form_data["default_invoicing_type"];
					$fee->default_invoicing_grouped_type = $form_data["default_invoicing_grouped_type"];
					$fee->default_invoicing_with_date = $form_data["default_invoicing_with_date"];
					$fee->default_account_assignment_id = $form_data["default_account_assignment_id"];
					$fee->default_order_id = $form_data["default_order_id"];
				}
				else
				{
					$fee->default_invoicing_auto = NULL;
					$fee->default_invoicing_period = NULL;
					$fee->default_invoicing_type = NULL;
					$fee->default_invoicing_grouped_type = NULL;
					$fee->default_invoicing_with_date = NULL;
					$fee->default_account_assignment_id = NULL;
					$fee->default_order_id = NULL;
				}
				
				foreach ($fee->speed_classes as $speed_class)
					$fee->remove($speed_class);
					
				foreach ($fee->cto_connection_types as $cto_connection_type)
					$fee->remove($cto_connection_type);
				
				if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))))
				{
					foreach ($form_data["speed_class_ids"] as $speed_class_id)
					{
						$speed_class = new Speed_class_Model($speed_class_id);
						$fee->add($speed_class);
					}
					
					foreach ($form_data["cto_connection_type_ids"] as $cto_connection_type_id)
					{
						$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);
						$fee->add($cto_connection_type);
					}
				}
				
				$fee->save_throwable();
				
				$fee->transaction_commit();
				
				status::success('Fee has been successfully updated.');
			}
			catch (Exception $e)
			{
				$fee->transaction_rollback();
				status::error('Error - cant edit fee.');
				Log::add_exception($e);
			}
			
			$this->redirect('fees/show/', $fee->id);
		}
		else
		{
			$headline = __('Edit fee');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
					->link('fees/show_all', 'Fees',
							$this->acl_check_view('Fees_Controller', 'fees'))
					->link('fees/show/'.$fee->id, $fee,
							$this->acl_check_view('Fees_Controller', 'fees'))
					->text('Edit');

			// view for adding translation
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Deletes fee
	 * 
	 * @author Michal Kliment
	 * @param ineteger $fee_id
	 */
	public function delete($fee_id = NULL)
	{
		// wrong parameter
		if (!$fee_id || !is_numeric($fee_id))
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Fees_Controller', 'fees'))
			Controller::error(ACCESS);

		$fee = new Fee_Model($fee_id);

		// fee doesn't exist
		if (!$fee->id)
			Controller::error(RECORD);

		// item is read only
		if ($fee->readonly)
			Controller::error(READONLY);

		// fee is used on some tariffs
		if ($fee->members_fees->count())
		{
			status::warning('Fee is used in some tariffs');
			url::redirect(url_lang::base() . 'fees/show_all');
		}

		// success
		if ($fee->delete())
		{
			status::success('Fee has been successfully deleted');
		}

		url::redirect(url_lang::base() . 'fees/show_all');
	}

	/**
	 * Toggle state of fee
	 * 
	 * @author Michal Kliment
	 */
	public function toggle($fee_id = NULL)
	{
		// wrong parameter
		if (!$fee_id || !is_numeric($fee_id))
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Fees_Controller', 'fees'))
			Controller::error(ACCESS);

		$fee = new Fee_Model($fee_id);

		// fee doesn't exist
		if (!$fee->id)
			Controller::error(RECORD);

		// item is read only
		if ($fee->readonly)
			Controller::error(READONLY);

		try
		{
			$fee->transaction_start();

			$fee->enabled = !$fee->enabled;
			$fee->save_throwable();

			$fee->transaction_commit();
			status::success('Fee has been successfully updated');
		}
		catch(Exception $e)
		{
			$fee->transaction_rollback();
			status::error('Error - Cannot update fee');
		}

		$this->redirect(path::instance()->previous());
	}
	
	public function valid_cto_connection_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$type_id = (int) $this->input->post('type_id');
		
		$cto_connection_type = (int) $input->value;
		
		if (in_array($type_id, explode(';', Settings::get('fee_types_internet'))) && !$cto_connection_type)
		{
			$input->add_error('required', __('This field is required'));
		}
	}
	
	public function valid_invoicing_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('default_invoicing');
		
		$invoicing_type = (int) $input->value;
		
		if ($invoicing)
		{
			$fee_type_id = (int) $this->input->post('type_id');

			if ($fee_type_id == Settings::get('fee_type_vpn') && $invoicing_type == Members_fee_Model::TYPE_FORWARD)
			{
				$input->add_error('required', __('Forward invoicing is not possible with this fee type.'));
			}
		}
	}

	/**
	 * Callback function to show name of fee, in read-only fee show translated name
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string  $name
	 */
	protected static function name_field($item, $name)
	{
		// fee is read-only
		if ($item->readonly)
		// show trasnslated name
			echo __('' . $item->name);
		else
		// show name
			echo $item->name;
	}
	
	/**
	 * Returns filter form for fees
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	private static function create_filter_form()
	{
		$filter_form = new Filter_form('f');

		$filter_form->add('enabled')
			->type('select')
			->values(array
			(
				1 => __('Active'),
				0 => __('Inactive')
			))
			->label('State');
		
		$filter_form->add('type_id')
			->type('select')
			->values(ORM::factory('enum_type')
					->get_values(Enum_type_Model::FEE_TYPE_ID))
			->label('Type');
		
		$filter_form->add('name')
			->callback('json/fee_name');
		
		$filter_form->add('default_amount')
			->type('number');
		
		$filter_form->add('default_duration')
			->type('number');
		
		$filter_form->add('default_invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('default_invoicing_auto')
			->label('Default automatic invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('default_invoicing_period')
			->type('select')
			->values(Members_fee_Model::get_invoicing_periods());
		
		$filter_form->add('default_invoicing_type')
			->type('select')
			->values(Members_fee_Model::get_invoicing_types());
		
		/*$filter_form->add('default_invoicing_grouped_type')
			->label('Default grouping items')
			->type('select')
			->values(Members_fee_Model::get_invoicing_grouped_types());*/
		
		$filter_form->add('default_invoicing_with_date')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('default_account_assignment_id')
			->label('Default account assignment')
			->type('select')
			->values(ORM::factory('account_assignment')->select_list());
		
		$filter_form->add('default_order_id')
			->label('Default order')
			->type('select')
			->values(ORM::factory('order')->select_list());
		
		$filter_form->add('speed_class_id')
			->label('Speed class')
			->type('select')
			->values(ORM::factory('speed_class')->select_list());
		
		$filter_form->add('cto_connection_type_id')
			->label('Connection type according to CTO')
			->type('select')
			->values(ORM::factory('cto_connection_type')->select_list());
		
		return $filter_form;
	}

}
