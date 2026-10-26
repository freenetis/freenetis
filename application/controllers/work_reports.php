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
 * Controllers manages user's work reports and it's (dis)approval directed by
 * approval types and templates.
 * 
 * Work reports contains work in specified date interval.
 * 
 * Each work report has to be approved by other pre-defined users by their votes.
 * 
 * PHP8.1-tested
 * 
 * @author Michal Kliment, Ondřej Fibich
 * @package Controller
 */
class Work_reports_Controller extends Controller
{
	/**
	 * Only checks whether works are enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{
	    parent::__construct();

	    // works are not enabled
	    if (!Settings::get('works_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Redirects to pending
	 */
	public function index()
	{
		url::redirect('work_reports/show_all');
	}

	/**
	 * Shows all material
	 *
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all_material(
		$limit_results = 20, $order_by = 'id', $order_by_direction = 'DESC',
		$page_word = null, $page = 1)
	{
		// acccess control
		if (!$this->acl_check_view('Work_reports_Controller', 'material'))
		{
			Controller::error(ACCESS);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$filter_form = new Filter_form('');
		
		$filter_form->add('name')
			->label("Item");
		
		$filter_form->add('ean')
			->label("EAN");
		
		$filter_form->add('serial_number')
			->label("Serial number");
		
		$filter_form->add('part_number')
			->label("P/N");
		
		$filter_form->add('default_units')
			->label("units");
		
		$filter_form->add('is_default')
			->label("Default item")
			->type('select')
			->values([0 => __("No"), 1 => __("Yes")]);
		
		$material_model = new Material_Model();
		
		$total_materials = $material_model->count_all_materials(
			$filter_form->as_sql()
		);

		if (($sql_offset = ($page - 1) * $limit_results) > $total_materials)
			$sql_offset = 0;

		$materials = $material_model->get_all_materials(
				$sql_offset, (int)$limit_results, $order_by, $order_by_direction,
				$filter_form->as_sql()
		);


		// create grid
		$grid = new Grid('work_reports/show_all', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/work_reports/show_all_material/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_materials) ? $total_materials : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'filter'					=> $filter_form,
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));

		if ($this->acl_check_new('Work_reports_Controller', 'work_report'))
		{
			$grid->add_new_button(
				'work_reports/add_material',
				__('Add new record'),
				array("class" => "popup_link")
			);
		}

		$grid->order_field('id')
			->class('center')
			->label('ID');
		
		$grid->order_field('name')
			->class('center')
			->label('Item');
		
		$grid->order_field('ean')
			->class('center')
			->label('Default EAN');
		
		$grid->order_field('serial_number')
			->class('center')
			->label('Default serial number');
		
		$grid->order_field('part_number')
			->class('center')
			->label('Default part number');
		
		$grid->order_callback_field('default_units')
			->class('center')
			->label("Default units");
		
		$grid->order_callback_field('count')
			->class('center')
			->label("Total in reports")
			->callback('callback::number_times');
		
		$grid->order_callback_field('is_default')
			->class('center')
			->label("Default item")
			->callback('callback::boolean');
		
		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('edit')
					->url('work_reports/edit_material');
		}
		
		if ($this->acl_check_delete('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('delete')
					// ->condition('is_item_new')
					->url('work_reports/delete_material')
					->class('delete_link');
		}

		$grid->datasource($materials);
		
		$title = __('Material inventory');

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = breadcrumbs::add()->text($title);
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('List of all materials');
		$view->render(TRUE);
	}

	/**
	 * Shows all work reports
	 *
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 20, $order_by = 'id', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// acccess control
		if (!$this->acl_check_view('Work_reports_Controller', 'work_report'))
		{
			Controller::error(ACCESS);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$filter_form = new Filter_form('wr');
		
		$filter_form->add('state')
				->label("Vote state")
				->type('select')
				->values(Vote_Model::get_states());
		
		$filter_form->add('report_state')
				->type('select')
				->values(Job_report_Model::get_all_states());
		
		$filter_form->add('description');
		
		$filter_form->add('uname')
				->label('Worker')
				->callback('json/user_fullname');
		
		$filter_form->add('suggest_amount')
				->type('number')
				->label('Suggest amount');

		$filter_form->add('is_ticket_type')
				->label('Type')
				->type('select')
				->values(array
				(
					1 => __('Ticket work report') ,
					0 => __('Other'),
				));
		
		$filter_form->add('hours')
				->type('number');
		
		$filter_form->add('km')
				->type('number');
		
		$filter_form->add('date_from')
				->type('date');
		
		$filter_form->add('date_to')
				->type('date');
		
		$filter_form->add('payment_type')
				->type('select')
				->values(Job_report_Model::get_payment_types());

		$work_report_model = new Job_report_Model();
		
		// hide grid on its first load (#442)
		$hide_grid = Settings::get('grid_hide_on_first_load') && $filter_form->is_first_load();
		
		if (!$hide_grid)
		{
			try
			{
				$total_work_reports = $work_report_model->count_all_work_reports(
					$filter_form->as_sql()
				);

				if (($sql_offset = ($page - 1) * $limit_results) > $total_work_reports)
					$sql_offset = 0;

				$work_reports = $work_report_model->get_all_work_reports(
						$sql_offset, (int)$limit_results, $order_by, $order_by_direction,
						$filter_form->as_sql(), $this->user_id
				);

			}
			catch (Exception $e)
			{
				if ($filter_form->is_loaded_from_saved_query())
				{
					status::error('Invalid saved query', $e);
					// disable default query (loop protection)
					if ($filter_form->is_loaded_from_default_saved_query())
					{
						ORM::factory('filter_query')->remove_default($filter_form->get_base_url());
					}
					$this->redirect(url_lang::current());
				}
				throw $e;
			}
		}

		// create grid
		$grid = new Grid('work_reports/show_all', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/work_reports/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_work_reports) ? $total_work_reports : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'filter'					=> $filter_form,
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));

		if ($this->acl_check_new('Work_reports_Controller', 'work_report'))
		{
			$grid->add_new_button(
				'work_reports/add',
				__('Add new work report')
			);

			$grid->add_new_button(
				'work_reports/show_all_material',
				__('Show all materials')
			);
		}

		$grid->order_field('id')
					->label('ID');

		$grid->order_link_field('user_id')
				->link('users/show', 'uname')
				->label('Author');

		$grid->order_callback_field('type')
			->callback('callback::work_report_type');

		$grid->callback_field('workers')
			->callback('callback::list_field');
		
		$grid->order_callback_field('description')
				->callback('callback::limited_text');
		
		$grid->order_callback_field('km')
				->callback('callback::round');
		
		$grid->order_callback_field('suggest_amount')
				->callback('callback::money');
		
		$grid->order_callback_field('approval_state')
				->label(__('State'))
				->help(help::hint('approval_state'))
				->callback('callback::vote_state_field');
		
		$grid->order_callback_field('your_votes')
			->callback('callback::votes_of_voter')
			->class('center');

		$grid->callback_field('materials')
			->label("material")
			->callback('callback::list_field');

		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('work_reports/show');
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('edit')
					->condition('is_item_new')
					->url('work_reports/edit')
					->class(html::frontend_class('popup_link'));
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('transfer')
					->label('Change state')
					->condition('has_report_state')
					->class('popup_link')
					->url('work_reports/change_report_state');
		}
		
		if ($this->acl_check_delete('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('delete')
					->condition('is_work_report_editable')
					->url('work_reports/delete')
					->class('delete_link');
		}

		if (!$hide_grid)
			$grid->datasource($work_reports);
		
		$title = __('Work reports');

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = breadcrumbs::add()->text($title);
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('List of all work reports');
		$view->render(TRUE);
	}


	/**
	 * Shows all tickets' work reports
	 *
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all_ticket_reports(
			$limit_results = 20, $order_by = 'id', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// acccess control
		if (!$this->acl_check_view('Work_reports_Controller', 'work_report'))
		{
			Controller::error(ACCESS);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$filter_form = new Filter_form('wr');
		
		$filter_form->add('id')
				->label("ID")
				->type('number');
		
		$filter_form->add('report_state')
				->type('select')
				->values(Job_report_Model::get_all_states());
		
		$filter_form->add('description');
		
		$filter_form->add('uname')
				->label('Worker')
				->callback('json/user_fullname');
		
		$filter_form->add('suggest_amount')
				->type('number')
				->label('Suggest amount');

		$filter_form->add('hours')
				->type('number');
		
		$filter_form->add('km')
				->type('number');
		
		$filter_form->add('date_from')
				->type('date');
		
		$filter_form->add('date_to')
				->type('date');
		
		$filter_form->add('payment_type')
				->type('select')
				->values(Job_report_Model::get_payment_types());

		$work_report_model = new Job_report_Model();
		
		// hide grid on its first load (#442)
		$hide_grid = Settings::get('grid_hide_on_first_load') && $filter_form->is_first_load();
		
		if (!$hide_grid)
		{
			try
			{
				// Add required condition
				$filter = $filter_form->as_sql() . " AND (wr.is_ticket_type = 1)";
				$filter = preg_replace('/^\s+AND/', "", $filter);

				$total_work_reports = $work_report_model->count_all_work_reports(
					$filter
				);

				if (($sql_offset = ($page - 1) * $limit_results) > $total_work_reports)
					$sql_offset = 0;

				$work_reports = $work_report_model->get_all_work_reports(
						$sql_offset, (int)$limit_results, $order_by, $order_by_direction,
						$filter, $this->user_id
				);

			}
			catch (Exception $e)
			{
				if ($filter_form->is_loaded_from_saved_query())
				{
					status::error('Invalid saved query', $e);
					// disable default query (loop protection)
					if ($filter_form->is_loaded_from_default_saved_query())
					{
						ORM::factory('filter_query')->remove_default($filter_form->get_base_url());
					}
					$this->redirect(url_lang::current());
				}
				throw $e;
			}
		}

		// create grid
		$grid = new Grid('work_reports/show_all_ticket_reports', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/work_reports/show_all_ticket_reports/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_work_reports) ? $total_work_reports : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'filter'					=> $filter_form,
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));

		if ($this->acl_check_new('Work_reports_Controller', 'work_report'))
		{
			$grid->add_new_button(
				'work_reports/show_all_material',
				__('Show all materials')
			);
		}

		$grid->order_field('id')
					->label('ID');

		$grid->order_link_field('user_id')
				->link('users/show', 'uname')
				->label('Author');

		$grid->callback_field('workers')
			->callback('callback::list_field');
		
		$grid->order_callback_field('description')
				->callback('callback::limited_text');
		
		$grid->order_callback_field('km')
				->callback('callback::round');
		
		$grid->order_callback_field('suggest_amount')
				->callback('callback::money');
		
		$grid->order_callback_field('approval_state')
				->label(__('State'))
				->help(help::hint('approval_state'))
				->callback('callback::vote_state_field');
		
		$grid->callback_field('materials')
			->label("material")
			->callback('callback::list_field');

		$actions = $grid->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('work_reports/show');
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('edit')
					->condition('is_item_new')
					->url('work_reports/edit')
					->class(html::frontend_class('popup_link'));
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('transfer')
					->label('Change state')
					->condition('has_report_state')
					->class('popup_link')
					->url('work_reports/change_report_state');
		}
		
		if ($this->acl_check_delete('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('delete')
					->condition('is_work_report_editable')
					->url('work_reports/delete')
					->class('delete_link');
		}

		if (!$hide_grid)
			$grid->datasource($work_reports);
		
		$title = __('Work reports');

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = breadcrumbs::add()->text($title);
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('List of all ticket work reports');
		$view->render(TRUE);
	}

	/**
	 * Changes work report state
	 * 
	 * @param int $work_report_id
	 */
	public function change_report_state($work_report_id = NULL)
	{
		// acccess control
		if (!$this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			Controller::error(ACCESS);
		}

		$wr = new Job_report_Model($work_report_id);

		if(!$wr->id || $wr->state === NULL)
		{
			Controller::error(RECORD);
		}

		//Get ticket states
		$states = array
		(
			0 => '--- ' . __('Choose state') . ' ---'
		) + array_map('__', Job_report_model::get_all_states());

		// Make form
		$form = new Forge('work_reports/change_report_state/' . $wr->id);

		$form->set_attr('class', 'form nopopup');

		$form->dropdown('state')
				->label('State')
				->options($states)
				->selected($wr->state)
				->rules('required')
				// states have a meaningful chronological order - the new
				// frontend alphabetically sorts dropdown options by default,
				// this class opts this one out of that
				->class('no_sort');

		$form->submit('Change');

		if($form->validate())
		{
			$data = $form->as_array();

			try
			{
				if(!Job_report_Model::check_state($data['state']))
				{
					throw new Exception("Invalid state.");
				}

				$wr->state = $data['state'];
				$wr->save_throwable();

				status::success("State was successfully changed.");
			}
			catch(Exception $e)
			{
				status::error('Cannot change report state.', $e);
			}

			$this->redirect(Path::instance()->previous());
		}

		$view = new View('main');
		$view->title = __("Change work report state");
		$view->content = new View('form');
		$view->content->headline = __("Change work report state");
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Shows works reports by user
	 *
	 * @author Ondřej Fibich
	 * @param integer $user_id 
	 */
	public function show_by_user($user_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$user = new User_Model($user_id);
		$work_report = new Job_report_Model();
		
		if (!$user || !$user->id)
		{
			Controller::error(RECORD);
		}
		
		if (!$this->acl_check_view('Work_reports_Controller', 'work_report', $user->member_id))
		{
			Controller::error(ACCESS);
		}
		
		// stats init
		$pending_stats = $approved_stats = $rejected_stats = $concept_stats = array
		(
			'hours'				=> 0.0,
			'kms'				=> 0,
			'suggest_amount'	=> 0.0,
		);
		
		/* Concepts */
		
		$concepts = $work_report->get_concepts_work_reports_of_user($user->id);
		$concept_stats['total'] = count($concepts);
		
		foreach ($concepts as $concept)
		{
			$concept_stats['hours'] += $concept->hours;
			$concept_stats['kms'] += $concept->km;
			$concept_stats['suggest_amount'] += $concept->suggest_amount;
		}
		
		$concept_stats['hours'] = round($concept_stats['hours'], 2);
		$concept_stats['kms'] = round($concept_stats['kms'], 2);
		
		$grid_concepts = new Grid('work_reports/show_by_user' . $user->id, '', array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false,
				'total_items'	=> count($concepts)
		));

		if ($this->acl_check_new('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$grid_concepts->add_new_button(
					'work_reports/add/' . $user->id,
					__('Add new work report')
			);
		}

		$grid_concepts->field('id')
				->label('ID');
		
		$grid_concepts->link_field('user_id')
				->link('users/show', 'uname')
				->label('Worker');
		
		$grid_concepts->callback_field('description')
				->callback('callback::limited_text');
		
		$grid_concepts->callback_field('type')
				->callback('callback::work_report_type');
		
		$grid_concepts->callback_field('hours')
				->callback('callback::round');
		
		$grid_concepts->callback_field('km')
				->callback('callback::round');
		
		$grid_concepts->callback_field('suggest_amount')
				->callback('callback::money');
		
		$actions = $grid_concepts->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('show')
					->url('users/show_work_report');
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('edit')
					->url('work_reports/edit')
					->class(html::frontend_class('popup_link'));
		}

		if ($this->acl_check_delete('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('delete')
					->url('work_reports/delete')
					->class('delete_link');
		}

		$grid_concepts->datasource($concepts);

		/* Pending */
		
		$pendings = $work_report->get_pending_work_reports_of_user($user->id);
		
		foreach ($pendings as $pend)
		{
			$pending_stats['hours'] += $pend->hours;
			$pending_stats['kms'] += $pend->km;
			$pending_stats['suggest_amount'] += $pend->suggest_amount;
		}
		
		$pending_stats['hours'] = round($pending_stats['hours'], 2);
		$pending_stats['kms'] = round($pending_stats['kms'], 2);
		$pending_stats['total'] = count($pendings);
		
		$grid_pending = new Grid('work_reports/show_by_user' . $user->id, '', array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false,
				'total_items'	=> count($pendings)
		));

		$grid_pending->field('id')
				->label('ID');
		
		$grid_pending->link_field('user_id')
				->link('users/show', 'uname')
				->label('Worker');
		
		$grid_pending->callback_field('description')
				->callback('callback::limited_text');
		
		$grid_pending->callback_field('type')
				->callback('callback::work_report_type');
		
		$grid_pending->callback_field('hours')
				->callback('callback::round');
		
		$grid_pending->callback_field('km')
				->callback('callback::round');
		
		$grid_pending->callback_field('suggest_amount')
				->callback('callback::money');
		
		$actions = $grid_pending->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('show')
					->url('users/show_work_report');
		}
		
		if ($this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('edit')
					->condition('is_item_new')
					->url('work_reports/edit')
					->class(html::frontend_class('popup_link'));
		}
		
		if ($this->acl_check_delete('Work_reports_Controller', 'work_report'))
		{
			$actions->add_conditional_action('id')
					->icon_action('delete')
					->condition('is_work_report_editable')
					->url('work_reports/delete')
					->class('delete_link');
		}

		$grid_pending->datasource($pendings);
		
		
		/* Approved */
		
		$approved = $work_report->get_approved_work_reports_of_user($user->id);

		foreach ($approved as $approve)
		{
			$approved_stats['hours'] += floatval($approve->hours);
			$approved_stats['kms'] += floatval($approve->km);
			$approved_stats['suggest_amount'] += floatval($approve->rating);
		}
		
		$approved_stats['hours'] = round($approved_stats['hours']);
		$approved_stats['kms'] = round($approved_stats['kms']);
		$approved_stats['total'] = count($approved);
		
		$grid_approved = new Grid('work_reports/show_by_user' . $user->id, '', array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false,
				'total_items'	=> count($approved)
		));

		$grid_approved->field('id')
				->label('ID');
		
		$grid_approved->link_field('user_id')
				->link('users/show', 'uname')
				->label('Worker');
		
		$grid_approved->callback_field('description')
				->callback('callback::limited_text');
		
		$grid_approved->callback_field('type')
				->callback('callback::work_report_type');
		
		$grid_approved->callback_field('hours')
				->callback('callback::round');
		
		$grid_approved->callback_field('km')
				->callback('callback::round');
		
		$grid_approved->callback_field('suggest_amount')
				->callback('callback::money');
		
		$grid_approved->callback_field('rating')
				->callback('callback::work_report_rating');
		
		$actions = $grid_approved->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('show')
					->url('work_reports/show');
		}

		$grid_approved->datasource($approved);
		
		/* Rejected */
		
		$rejected = $work_report->get_rejected_work_reports_of_user($user->id);
		
		foreach ($rejected as $reject)
		{
			$rejected_stats['hours'] += $reject->hours;
			$rejected_stats['kms'] += $reject->km;
			$rejected_stats['suggest_amount'] += $reject->suggest_amount;
		}
		
		$rejected_stats['hours'] = round($rejected_stats['hours'], 2);
		$rejected_stats['kms'] = round($rejected_stats['kms'], 2);
		$rejected_stats['total'] = count($rejected);
		
		$grid_rejected = new Grid('work_reports/show_by_user' . $user->id, '', array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false,
				'total_items'	=> count($rejected)
		));

		$grid_rejected->field('id')
				->label('ID');
		
		$grid_rejected->link_field('user_id')
				->link('users/show', 'uname')
				->label('Worker');
		
		$grid_rejected->callback_field('description')
				->callback('callback::limited_text');
		
		$grid_rejected->callback_field('type')
				->callback('callback::work_report_type');
		
		$grid_rejected->callback_field('hours')
				->callback('callback::round');
		
		$grid_rejected->callback_field('km')
				->callback('callback::round');
		
		$grid_rejected->callback_field('suggest_amount')
				->callback('callback::money');
		
		$actions = $grid_rejected->grouped_action_field();
		
		if ($this->acl_check_view('Work_reports_Controller', 'work_report', $user->member_id))
		{
			$actions->add_action()
					->icon_action('show')
					->url('work_reports/show');
		}

		$grid_rejected->datasource($rejected);
		
		/* view */
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$user->member->id,
						$user->member,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$user->member->id
						)
				)->enable_translation()
				->link('users/show_by_member/' . $user->member_id,
						'Users',
						$this->acl_check_view(
								'Users_Controller', 'users',
								$user->member_id
						)
				)->disable_translation()
				->link('users/show/'.$user->id,
						$user->name . ' ' . $user->surname .
						' (' . $user->login . ')',
						$this->acl_check_view(
								'Users_Controller','users',
								$user->member_id
						)
				)->enable_translation()
				->text('Work reports');
		
		$headline = __('List of work reports of user');
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('work_reports/show_by_user');
		$view->content->headline = $headline;
		$view->content->headline_hint = help::hint('work_report_description');
		$view->content->user = $user;
		$view->content->show_concepts = ($user->id == $this->user_id);
		$view->content->tables = array();
		$view->content->labels = array();

		if ($user->id == $this->user_id)
		{
			$view->content->tables['concepts'] = $grid_concepts;
			$view->content->labels['concepts'] = __('Your concepts of work reports');
		}

		$view->content->tables['pending']  = $grid_pending;
		$view->content->tables['approved'] = $grid_approved;
		$view->content->tables['rejected'] = $grid_rejected;
		$view->content->labels['pending']  = __('Pending work reports');
		$view->content->labels['approved'] = __('Approved work reports');
		$view->content->labels['rejected'] = __('Rejected work reports');
		$view->content->stats_concepts = $concept_stats;
		$view->content->stats_approved = $approved_stats;
		$view->content->stats_rejected = $rejected_stats;
		$view->content->stats_pending = $pending_stats;
		$view->render(TRUE);
	}

	/**
	 * Shows work report
	 *
	 * @param integer $work_report_id 
	 */
	public function show($work_report_id = NULL)
	{
		if (!$work_report_id || !is_numeric($work_report_id))
		{
			Controller::warning(PARAMETER);
		}

		$work_report_model = new Job_report_Model($work_report_id);
		$work_report = $work_report_model->get_work_report();

		// Checks, if report has assigned ticket
		$is_ticket_report = $work_report_model->ticket_id;

		if (!$work_report_model || !$work_report_model->id)
		{
			Controller::error(RECORD);
		}
		
		$member_id = $work_report_model->user->member_id;

		if(!$this->acl_check_view('Work_reports_Controller', 'work_report', $member_id))
		{
			Controller::error(ACCESS);
		}
		
		// concept can be viewed only by owner
		if (!$this->acl_check_view('Work_reports_Controller', 'work_report', $member_id) || (
				$work_report->concept &&
				$this->user_id != $work_report_model->user_id &&
				$this->user_id != $work_report_model->added_by_id
			))
		{
			Controller::error(ACCESS);
		}

		// Cannot access detail of ticket report, if ticket_system is disabled
		if($work_report->ticket_id && !Settings::get('ticket_system_enabled') )
		{
			status::error('Ticket system is not enabled.');
			Controller::error(ACCESS);
		}

		// Cannot access detail of ticket report, if not allowed ticket system access
		if($work_report->ticket_id && !$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			status::error('Cannot access ticket system data.');
			Controller::error(ACCESS);
		}

		$works = ORM::factory('job')->get_all_works_by_job_report_id($work_report->id);
		$materials = ORM::factory('job_report_material')->get_all_materials_by_job_report_id($work_report->id);

		$works_sums = array
		(
			'km' => 0,
			'h' => 0,
			'price' => 0
		);

		$material_sum = ["price" => 0];

		foreach($works as $w)
		{
			$works_sums['km'] += $w->km;
			$works_sums['h'] += $w->hours;
			$works_sums['price'] += $w->suggest_amount;
		}

		foreach($materials as $m)
		{
			$material_sum["price"] += $m->price * $m->quantity;
		}
		
		$vote_model = new Vote_Model();

		$items_to_vote = $vote_model->get_all_items_user_can_vote(
			$this->user_id
		);

		$can_vote = FALSE;
		
		$works_to_vote = array();
		
		if (array_key_exists(Vote_Model::WORK, $items_to_vote))
		{
			$works_to_vote = $items_to_vote[Vote_Model::WORK];
			
			foreach ($works as $work)
			{
				if (in_array($work->id, $works_to_vote))
						$can_vote = TRUE;
			}
		}

		// create grid
		$works_grid = new Grid('work_reports/show/' . $work_report->id, '', array
		(
			'use_paginator'	=> false,
			'use_selector'	=> false,
			'total_items'	=> count($works),
			'id'			=> 'work_reports__show_grid'
		));
		
		if (!Request::accepts_json())
		{
			$works_grid->add_new_button(
				url::base().url::current(),
				'Show whole descriptions',
				array
				(
					'id' => 'work_report__show_descr'
				)
			);
		}
		
		if ($work_report->state >= 2)
		{
			$works_grid->callback_field('approved')
					->label('')
					->callback('callback::work_approved');
		}

		$works_grid->field('date');

		if($work_report->ticket_id)
		{
			$works_grid->field('uname')
				->label('Worker');
		}

		
		$works_grid->callback_field('description')
				->callback('callback::limited_text');
		
		$works_grid->callback_field('hours')
				->callback('callback::round');
		
		$works_grid->callback_field('km')
				->callback('callback::round');
		
		$works_grid->callback_field('suggest_amount')
				->callback('callback::money');

		if (!$work_report_model->concept)
		{
			$works_grid->callback_field('approval_state')
					->label(__('State'))
					->help(help::hint('approval_state'))
					->callback('callback::vote_state_field');

			$works_grid->callback_field('comments_count')
					->label(__('Comments'))
					->callback('callback::comments_field');
		}

		if (!$work_report_model->concept && $can_vote)
		{
			$works_grid->form_field('vote')
					->type('dropdown')
					->rules('required')
					->options(array
					(
						NULL => '----- '.__('Select vote').' -----'
					))->callback(
						'Votes_Controller::vote_form_field',
						$works_to_vote,
						Vote_Model::WORK
					);
			
			$works_grid->form_field('comment')
					->type('textarea')
					->callback(
						'Votes_Controller::comment_form_field',
						$works_to_vote,
						Vote_Model::WORK
					);
		}

		$works_action = $works_grid->grouped_action_field();

		// access control
		if ($this->acl_check_view('Works_Controller', 'work', $member_id))
		{
			$works_action->add_action()
					->icon_action('show')
					->url('works/show');
		}

		// access control
		if ($this->acl_check_delete('Works_Controller', 'work', $member_id))
		{
			$works_action->add_action()
					->icon_action('delete')
					->url('works/delete')
					->class('delete_link');
		}

		$works_grid->datasource($works);

		if($work_report_model->ticket_id)
		{
			// create grid
			$material_grid = new Grid('work_reports/show/' . $work_report->id, '', array
			(
				'use_paginator'	=> false,
				'use_selector'	=> false,
			));

			$material_grid->field('material_name')
				->label('name')
				->callback("callback::material_field");

			$material_grid->callback_field('comment')
				->callback('callback::limited_text');

			$material_grid->callback_field('quantity')
				->label('Quantity')
				->class('center')
				->callback("callback::material_quantity", "units");

			$material_grid->callback_field('price')
				->label('Unit price')
				->class('center')
				->callback("callback::price_vat_field");

			$material_grid->callback_field('total_price')
				->label('Total')
				->class('center')
				->callback("callback::price_vat_field");

			$material_grid->callback_field('ean')
				->callback('callback::barcode')
				->class('center');

			$material_grid->callback_field('serial_number')
				->callback('callback::barcode')
				->class('center');

			$material_grid->callback_field('part_number')
				->callback('callback::barcode')
				->class('center');
			
			$material_grid->field('author')
				->label('Added by')
				->class('center');
			
			$material_grid->field('editor')
				->label('Last edit by')
				->class('center');
			
			$material_grid->callback_field('create_date')
				->callback('callback::datetime');

			$material_grid->datasource($materials);
		}
		else
		{
			$material_grid = null;
		}

		$links = array();
		
		// breadcrumbs and links back
		$breadcrumbs = breadcrumbs::add();
		
		if (url_lang::current(1) == 'users')
		{
			// breadcrumbs navigation
			$breadcrumbs->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$work_report_model->user->member->id,
							$work_report_model->user->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$work_report_model->user->member->id
							)
					)->enable_translation()
					->link('users/show_by_member/' . $work_report_model->user->member_id,
							'Users',
							$this->acl_check_view(
									'Users_Controller', 'users',
									$work_report_model->user->member_id
							)
					)->disable_translation()
					->link('users/show/'.$work_report_model->user->id,
							$work_report_model->user->name . ' ' . $work_report_model->user->surname .
							' (' . $work_report_model->user->login . ')',
							$this->acl_check_view(
									'Users_Controller','users',
									$work_report_model->user->member_id
							)
					)->enable_translation()
					->link('work_reports/show_by_user/'.$work_report_model->user->id, 'Work reports',
							$this->acl_check_view(
									'Work_reports_Controller', 'work_report',
									$work_report_model->user->member_id
							)
					);
		}
		else if($is_ticket_report)
		{	
			$ticket = $work_report_model->ticket;
			$breadcrumbs->link('ticket_system/show_all', 'Tickets',
				$this->acl_check_view('Ticket_system_Controller', 'ticket'));

			$breadcrumbs->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
				->link('ticket_system/show/' . $ticket->id,
					__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)),
					$this->acl_check_view('Ticket_system_Controller', 'ticket'));
		}
		else
		{
			$breadcrumbs->link('work_reports', 'Work reports',
				$this->acl_check_view('Work_reports_Controller','work_report'));
		}
		
		$breadcrumbs->text(__("Work report detail"));

		if ($work_report->state == Vote_Model::STATE_NEW &&
			$this->acl_check_edit(
				'Work_reports_Controller', 'work_report', $work_report->member_id
			))
		{
			$edit_uri = $is_ticket_report
					? 'work_reports/edit_ticket_work_report/'.$work_report->id
					: 'work_reports/edit/'.$work_report->id;

			$links[] = html::anchor(
					$edit_uri,
					__('Edit'), html::with_frontend_class(array(), 'popup_link')
			);
		}

		// concept can be viewed only by owner
		if (!$work_report_model->ticket_id && !(!$this->acl_check_view('Work_reports_Controller', 'work_report', $member_id) || (
				$work_report->concept &&
				$this->user_id != $work_report_model->user_id &&
				$this->user_id != $work_report_model->added_by_id
			)))
		{
			$links[] = html::anchor(
					'work_reports/export/'.$work_report->id,
					__('Export').' '.help::hint('work_report_export')
			);
		}

		if ((($work_report->state == Vote_Model::STATE_NEW && !$work_report->report_state) ||
				$work_report->report_state == Job_report_Model::STATE_NEW) &&
			$this->acl_check_delete(
				'Work_reports_Controller', 'work_report', $work_report->member_id
			))
		{
			$links[] = html::anchor(
					'work_reports/delete/'.$work_report->id,
					__('Delete'), array('class' => 'delete_link')
			);
		}

		if($work_report->report_state && $this->acl_check_edit(
			'Work_reports_Controller', 'work_report', $work_report->member_id
		))
		{
			$links[] = html::anchor(
				'work_reports/change_report_state/'.$work_report->id,
				__("Change work report state"), array('class' => 'popup_link')
			);
		}
		
		// post votes
		if (isset($_POST) && count($_POST))
		{
			try
			{
				$vote_model = new Vote_Model();
				
				$vote_model->transaction_start();

				// check if not already paid off
				$work_report_model->reload(); // need to reload in transaction
				if ($work_report_model->transfer_id)
				{
					throw new Exception('This work report is already paied off,'
							. ' you cannot vote anymore');
				}
				
				$work_ids	= $_POST['ids'];
				$votes		= $_POST['vote'];
				$comments	= $_POST['comment'];
				
				$approval_template_item_model = new Approval_template_item_Model();

				// re-get all works in transaction
				$works = ORM::factory('job')
						->get_all_works_by_job_report_id($work_report->id);
				$all_works = array();
				foreach ($works as $work)
				{
					$all_works[$work->id] = $work;
				}

				// finding aro group of logged user
				$aro_group = $approval_template_item_model
					->get_aro_group_by_approval_template_id_and_user_id(
						$work_report->approval_template_id,
						$this->user_id,
						$work_report->suggest_amount
				);
				
				$amount = 0;
				
				$states = array
				(
					Vote_Model::STATE_NEW		=> array(),
					Vote_Model::STATE_OPEN		=> array(),
					Vote_Model::STATE_REJECTED	=> array(),
					Vote_Model::STATE_APPROVED	=> array()
				);
				
				$new_votes_count = 0;
				
				// voting user
				$user = new User_Model($this->user_id);
				
				$work_model = new Job_Model();
				
				foreach ($all_works as $work_id => $work)
				{
					// voted and can vote?
					if (in_array($work->id, $works_to_vote) &&
							in_array($work->id, $work_ids))
					{
						$work = new Job_Model($work->id);

						// delete old vote
						$vote_model->remove_vote(
							$this->user_id,
							Vote_Model::WORK,
							$work->id
						);

						$vote		= $votes[$work->id];
						$comment	= $comments[$work->id];

						// new vote is not empty
						if ($vote != '')
						{
							// cannot agree/disagree own work
							if ($vote != Vote_Model::ABSTAIN &&
									$work->user_id == $this->user_id)
							{
								throw new Exception('Cannot agree/disagree own work.');
							}

							// add new vote
							Vote_Model::insert(
								$this->user_id,
								Vote_Model::WORK,
								$work->id,
								$vote,
								$comment,
								$aro_group->id
							);

							$new_votes_count++;
						}
					
						// set up state of work
						$work->state = Vote_Model::get_state($work);
					
						$work->save_throwable();
					}
					
					// work is approved
					if ($work->state == Vote_Model::STATE_APPROVED)
						$amount += $work->suggest_amount;
					
					$states[$work->state][] = $work->id;
				}
				
				// any vote has been added
				if ($new_votes_count)
				{
					// send message about adding vote to all watchers		
					$subject	= mail_message::format('work_report_vote_add_subject');
					$body		= mail_message::format('work_report_vote_add', array
					(
						$user->name.' '.$user->surname,
						$work_report_model->user->name.' '.$work_report_model->user->surname,
						url_lang::frontend_site('work_reports/show/'.$work_report_model->id)
					));

					Mail_message_Model::send_system_message_to_item_watchers(
						$subject,
						$body,
						Watcher_Model::WORK_REPORT,
						$work_report_model->id
					);
				}
				
				// no pending works in report
				if (!count($states[Vote_Model::STATE_NEW]) &&
					!count($states[Vote_Model::STATE_OPEN]))
				{
					// at least one work from report has been approved
					if (count($states[Vote_Model::STATE_APPROVED]))
					{
						// send money
						if (Settings::get('finance_enabled') &&
								$work_report_model->payment_type == Job_report_Model::PAYMENT_BY_CREDIT)
						{
							$transfer_id = Transfer_Model::insert_transfer_for_work_approve(
									$work_report_model->user->member_id, $amount
							);
							
							$work_report_model->transfer_id = $transfer_id;
							$work_report_model->save_throwable();
							
							foreach ($states[Vote_Model::STATE_APPROVED] as $approved_work_id)
							{
								$approved_work = new Job_Model($approved_work_id);
								$approved_work->transfer_id = $transfer_id;
								$approved_work->save_throwable();
							}
							
							// reload messages of worker
							ORM::factory('member')->reactivate_messages($member_id);
						}
						
						$subject = mail_message::format('work_report_approve_subject');
						$body = mail_message::format('work_report_approve', array
						(
							$work_report_model->user->name.' '.$work_report_model->user->surname,
							url_lang::frontend_site('work_reports/show/'.$work_report_model->id)
						));
					}
					// all works from report has been rejected
					else
					{
						$subject = mail_message::format('work_report_reject_subject');
						$body = mail_message::format('work_report_reject', array
						(
							$work_report_model->user->name.' '.$work_report_model->user->surname,
							url_lang::frontend_site('work_reports/show/'.$work_report_model->id)
						));
					}
					
					// send message to all watchers
					Mail_message_Model::send_system_message_to_item_watchers(
						$subject,
						$body,
						Watcher_Model::WORK_REPORT,
						$work_report_model->id
					);
				}
				
				$vote_model->transaction_commit();
				status::success('Votes to work reports has been successfully updated.');
			}
			catch (Exception $e)
			{
				$vote_model->transaction_rollback();
				status::error('Error - Cannot update votes to work reports.', $e);
				Log::add_exception($e);
			}
			
			// redirect
			$this->redirect_json_aware(url::base(TRUE).url::current(TRUE));
		}

		$view = new View('main');
		$view->title = __('Show work report');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('work_reports/show');
		$view->content->work_report = $work_report;
		$view->content->is_ticket_report = $is_ticket_report;
		$view->content->ticket = $work_report_model->ticket;
		// $view->content->workers_grid = $workers_grid;
		$view->content->works_sums = $works_sums;
		$view->content->material_sum = $material_sum;
		$view->content->material_grid = $material_grid;
		$view->content->work_report_model = $work_report_model;
		$view->content->transfer = $work_report_model->transfer;
		$view->content->links = $links;
		$view->content->state_text = Vote_Model::get_state_name($work_report->state);
		$view->content->works_grid = $works_grid;
		$view->render(TRUE);
	}

	/**
	 * Adds new work report
	 *
	 * @author Ondřej Fibich
	 * @param integer $user_id 
	 */
	public function add($user_id = NULL)
	{		
		if ($user_id)
		{
			if (!is_numeric($user_id))
				Controller::warning(PARAMETER);
			
			$user = new User_Model($user_id);
			
			if (!$user->id)
				Controller::error(RECORD);
			
			if (!$this->acl_check_new('Work_reports_Controller', 'work_report', $user->member_id))
				Controller::error(ACCESS);
			
			$selected = $user->id;
			$arr_users[$user->id] = $user->get_full_name() . ' - ' . $user->login;
			$selected_user_label = $arr_users[$user->id];
			
			$member_id = $user->member_id;
		}
		else
		{
			if (!$this->acl_check_new('Work_reports_Controller', 'work_report'))
				Controller::error(ACCESS);
			
			$selected = $this->session->get('user_id');
			
			$concat = "CONCAT(
					COALESCE(surname, ''), ' ',
					COALESCE(name, ''), ' - ',
					COALESCE(login, '')
			)";
			
			// The PHP view needs the whole list to build its dropdown, but the
			// frontend renderer searches through json/work_report_user_options
			// instead - serializing every user into the response made the form
			// slow to open. Only the preselected one travels in that case.
			if (Request::$accept_type == 'application/json')
			{
				$arr_users = array();
				$user_search_url = 'json/work_report_user_options';
				
				$labels = ORM::factory('user')
						->where('id', $selected)
						->select_list('id', $concat);
				
				$selected_user_label = isset($labels[$selected])
						? $labels[$selected]
						: '';
			}
			else
			{
				$arr_users = ORM::factory('user')
						->select_list('id', $concat);
			}
			
			$member_id = NULL;
		}
		
		// approval templates
		$arr_approval_templates = array();

		if ($this->acl_check_edit('Work_reports_Controller', 'approval_template', $member_id))
		{			
			$arr_approval_templates = ORM::factory('approval_template')->select_list();
		}
		
		// posted?
		if ($_POST && count($_POST))
		{
			try
			{
				$form_data = $_POST;
				
				// transaction
				
				$work_report = new Job_report_Model();
				$work_report->transaction_start();
				// check
				
				if (!isset($form_data['user_id']) ||
					!isset($form_data['description']) ||
					!isset($form_data['payment_type']) ||
					!isset($form_data['price_per_hour']) ||
					!isset($form_data['price_per_km']))
				{
					throw new Exception('Invalid post');
				}
				
				// approval template
				if ($this->acl_check_edit('Work_reports_Controller', 'approval_template', $member_id))
				{
					$at_id = intval($form_data['approval_template_id']);
				}
				else
				{
					$at_id = $this->settings->get('default_work_approval_template');
				}
				
				// save report
				
				$work_report->user_id = $form_data['user_id'];
				$work_report->added_by_id = $this->user_id;
				$work_report->approval_template_id = $at_id;
				$work_report->description = $form_data['description'];
				$work_report->price_per_hour = $form_data['price_per_hour'];
				$work_report->concept = TRUE;
				$work_report->state = NULL;
				$work_report->payment_type = intval($form_data['payment_type']);
				
				if (isset($form_data['type']) &&
					preg_match('/^[0-9]{4}-[0-9]{1,2}$/', $form_data['type']))
				{
					$work_report->type = $form_data['type'];
				}
				
				$work_report->price_per_km = is_numeric($form_data['price_per_km']) ?
						$form_data['price_per_km'] : 0;
				
				$work_report->save_throwable();
				
				$work_report_suggest_amount = 0;
				
				// add works
				
				if (isset($form_data['work_description']) &&
					is_array($form_data['work_description']))
				{
					foreach ($form_data['work_description'] as $i => $description)
					{					
						$hours = $form_data['work_hours'][$i];
						$km = $form_data['work_km'][$i];

						if (empty($description) ||
							empty($hours) ||
							empty($form_data['work_date']))
						{
							continue;
						}

						$suggest_amount = $work_report->price_per_hour * $hours;
						if (!empty($km))
						{
							$suggest_amount += $work_report->price_per_km * $km;
						}
						
						$work_report_suggest_amount += $suggest_amount;

						$date = explode('-', $form_data['work_date'][$i]);

						$work = new Job_Model();
						$work->state = Vote_Model::STATE_NEW;
						$work->job_report_id = $work_report->id;
						$work->user_id = $form_data['user_id'];
						$work->added_by_id = $this->user_id;
						$work->approval_template_id = $at_id;
						$work->description = $description;
						$work->suggest_amount = $suggest_amount;
						$work->date = date::create($date[2], $date[1], $date[0]);
						$work->create_date = date('Y-m-d H:i:s');
						$work->hours = $hours;
						$work->km = $km;
						$work->save_throwable();
					}
				}
				
				// finds all aro ids assigned to vote about this work
				$approval_template_item_model = new Approval_template_item_Model();
				$aro_ids = arr::from_objects(
					$approval_template_item_model->get_aro_ids_by_approval_template_id(
					$work_report->approval_template_id, $work_report_suggest_amount
				), 'id');
				
				$watchers = array_unique(
					array($work_report->user_id, $this->user_id)
					+ $aro_ids
				);

				$watcher_model = new Watcher_Model();

				// add default watchers
				$watcher_model->add_watchers_to_object(
					$watchers,
					Watcher_Model::WORK_REPORT,
					$work_report->id
				);
				
				// end adding
				
				$work_report->transaction_commit();
				status::success('Work report has been successfully added');
				
				if ($user_id)
					$this->redirect('users/show_work_report/', $work_report->id);
				else
					$this->redirect('work_reports/show/', $work_report->id);
			}
			catch (Exception $e)
			{
				$work_report->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new work report.', $e);
			}
		}
		
		$breadcrumbs = breadcrumbs::add();
		
		if ($user_id)
		{
			// breadcrumbs navigation
			$breadcrumbs->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$user->member->id,
							$user->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$user->member->id
							)
					)->enable_translation()
					->link('users/show_by_member/' . $user->member_id,
							'Users',
							$this->acl_check_view(
									'Users_Controller', 'users',
									$user->member_id
							)
					)->disable_translation()
					->link('users/show/'.$user->id,
							$user->name . ' ' . $user->surname .
							' (' . $user->login . ')',
							$this->acl_check_view(
									'Users_Controller','users',
									$user->member_id
							)
					)->enable_translation()
					->link('work_reports/show_by_user/'.$user->id, 'Work reports',
							$this->acl_check_view(
									'Work_reports_Controller', 'work_report',
									$user->member_id
							)
					);
		}
		else
		{
			$breadcrumbs->link('work_reports', 'Work reports',
				$this->acl_check_view('Work_reports_Controller','work_report'));
		}
		
		$breadcrumbs->text('Add new');

		$can_edit_approval_template = $this->acl_check_edit(
				'Work_reports_Controller', 'approval_template', $member_id
		);
		$can_view_approval_template = $this->acl_check_view(
				'Work_reports_Controller', 'approval_template', $member_id
		);
		$default_approval_template = $this->settings->get('default_work_approval_template');

		$view = new View('main');
		$view->title = __('Add new work report');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('work_reports/add');
		$view->content->arr_users = $arr_users;
		$view->content->selected_user = $selected;
		$view->content->arr_approval_templates = $arr_approval_templates;
		$view->content->member_id = $member_id;
		// Everything below is read only by the frontend renderer - the legacy
		// view computes the same values inline. The marker picks the renderer.
		$view->content->form_renderer = 'work_report_add';
		$view->content->payment_types = Job_report_Model::get_payment_types();
		$view->content->can_edit_approval_template = $can_edit_approval_template;
		$view->content->can_view_approval_template = $can_view_approval_template;
		$view->content->default_approval_template = $default_approval_template;
		$view->content->default_approval_template_name = $can_view_approval_template
				? ORM::factory('approval_template', $default_approval_template)->name
				: NULL;
		$view->content->currency = $this->settings->get('currency');
		$view->content->user_id = $user_id;
		// Empty when the worker is fixed to one user - the frontend then keeps
		// the plain one-option picker rather than offering a search.
		$view->content->user_search_url = isset($user_search_url)
				? $user_search_url
				: NULL;
		$view->content->selected_user_label = isset($selected_user_label)
				? $selected_user_label
				: '';
		// The month/year pickers of a monthly report. Sent rather than derived
		// so both frontends offer the same range and the same month names.
		$view->content->report_years = date::years(date('Y') - 1, date('Y'));
		$view->content->report_months = array_map('__', date::$months);
		$view->content->selected_year = date('Y');
		$view->content->selected_month = date('n');
		$view->render(TRUE);
	}

	/**
	 * Adds new material record
	 *
	 * @author Jakub Juračka
	 * 
	 */
	public function add_material()
	{		
		if (!$this->acl_check_new('Work_reports_Controller', 'material'))
			Controller::error(ACCESS);

		$material_model = new Material_Model();

		$all_units = $material_model->get_all_units();

		$form = new Forge('work_reports/add_material');

		$group_basic = $form->group('')->label(__('Basic information'));

		$group_basic->input('name')
			->rules('required');

		$group_basic->dropdown('units')
			->label('Default units')
			->options($all_units);

		$group_basic->input('ean')
			->label('Default EAN');

		$group_basic->input('serial_number')
			->label('Default serial number');

		$group_basic->input('part_number')
			->label('Default part number');


		$group_basic->input('unit_price')
			->label('Default unit price');


		$group_basic->checkbox('is_default')
			->label(__('Default item'))
			->checked(0);
		
		$form->submit('Save');


		
		if ($form->validate())
		{
			try
			{
				$material_model->transaction_start();

				$form_data = $form->as_array();

				// Check, if material item already exits
				$exists = ORM::factory('material')->where('name', $form_data['name'])->find();

				if(!$exists->id)
				{
					$material = new Material_Model();

					$material->name = $form_data['name'];
					$material->default_units = $form_data['units'];
					$material->ean = $form_data['ean'];
					$material->serial_number = $form_data['serial_number'];
					$material->part_number = $form_data['part_number'];
					$material->default_unit_price = self::number_or_null($form_data['unit_price']);
					$material->is_default = $form_data['is_default'] ? 1 : 0;

					$material->save_throwable();

					$material_model->transaction_commit();
					status::success(__('Item was successfully added.'));

					$this->redirect('work_reports/show_all_material');
				}
				else
				{
					$group_basic->name->add_error('required', __('Item already exists.'));
				}
			}
			catch (Exception $e)
			{
				$material_model->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new material item', $e);
			}
		}
		
		$breadcrumbs = breadcrumbs::add()
			->link('work_reports/show_all_material', 'Material inventory')
			->text(__("Add new item"));
		
		$view = new View('main');
		$view->title = __('Add new material');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Add new material');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Edits material record
	 * 
	 * @param int $material_id
	 *
	 * @author Jakub Juračka
	 * 
	 */
	public function edit_material($material_id = null)
	{		
		if (!$this->acl_check_edit('Work_reports_Controller', 'material'))
			Controller::error(ACCESS);

		$material_model = new Material_Model($material_id);

		if(!$material_model)
		{
			Controller::error(RECORD);
		}

		$all_units = $material_model->get_all_units();

		$form = new Forge('work_reports/edit_material/' . $material_model->id);

		$group_basic = $form->group('')->label(__('Basic information'));

		$group_basic->input('name')
			->value($material_model->name)
			->rules('required');

		$group_basic->dropdown('units')
			->label('Default units')
			->selected($material_model->default_units)
			->options($all_units);

		$group_basic->input('ean')
			->value($material_model->ean)
			->label('Default EAN');

		$group_basic->checkbox('update_all_ean')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);

		$group_basic->input('serial_number')
			->value($material_model->serial_number)
			->label('Default serial number');

		$group_basic->checkbox('update_all_serial_numbers')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);

		$group_basic->input('part_number')
			->value($material_model->part_number)
			->label('Default part number');

		$group_basic->checkbox('update_all_part_numbers')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);


		$group_basic->input('unit_price')
			->value($material_model->default_unit_price)
			->label('Default unit price');


		$group_basic->checkbox('is_default')
			->label(__('Default item'))
			->checked($material_model->is_default ? 1 : 0);
		
		$form->submit('Edit');

		
		if ($form->validate())
		{
			try
			{
				$form_data = $form->as_array();

				// Check, if material item already exits
				$exists = ORM::factory('material')->where(array
				(
					'name' => $form_data['name'],
					'id !=' => $material_model->id
				))->find();

				if(!$exists->id)
				{
					$material_model->transaction_start();

					$material_model->name = $form_data['name'];
					$material_model->default_units = $form_data['units'];
					$material_model->ean = $form_data['ean'];
					$material_model->serial_number = $form_data['serial_number'];
					$material_model->part_number = $form_data['part_number'];
					$material_model->default_unit_price = self::number_or_null($form_data['unit_price']);
					$material_model->is_default = $form_data['is_default'] ? 1 : 0;

					$material_model->save_throwable();

					if($form_data['update_all_ean'] || $form_data['update_all_serial_numbers'] || $form_data['update_all_part_numbers'])
					{
						$rows = ORM::factory('job_report_material')->where('material_id', $material_model->id)->find_all();

						foreach($rows as $row)
						{
							$row->ean = $form_data['update_all_ean'] ? $material_model->ean : $row->ean;
							$row->serial_number = $form_data['update_all_serial_numbers'] ? $material_model->serial_number : $row->serial_number;
							$row->part_number = $form_data['update_all_part_numbers'] ? $material_model->part_number : $row->part_number;
							$row->save_throwable();
						}
					}

					$material_model->transaction_commit();
					status::success(__('Record was successfully edited.'));

					$this->redirect('work_reports/show_all_material');
				}
				else
				{
					$group_basic->name->add_error('required', __('Item already exists.'));
				}
			}
			catch (Exception $e)
			{
				$material_model->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant edit material item', $e);
			}
		}
		
		$breadcrumbs = breadcrumbs::add()
			->link('work_reports/show_all_material', 'Material inventory')
			->link('work_reports/show_material/' . $material_model->id, $material_model->name)
			->text(__("Edit record"));
		
		$view = new View('main');
		$view->title = __('Edit record');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit record') . ' - ' . $material_model->name;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Removes material record
	 * 
	 * @param int $material_id
	 *
	 * @author Jakub Juračka
	 */
	public function delete_material($material_id = null)
	{		
		if (!$this->acl_check_delete('Work_reports_Controller', 'material'))
			Controller::error(ACCESS);

		$material_model = new Material_Model($material_id);

		if(!$material_model)
		{
			Controller::error(RECORD);
		}

		if(count($material_model->job_report_materials))
		{
			status::error('Cannot delete material - material has assigned some work reports.');
			$this->redirect('show_all_material');
		}

		try
		{
			$material_model->transaction_start();
			$material_model->delete_throwable();
			$material_model->transaction_commit();

			status::success('Record was successfully deleted.');
		}
		catch (Exception $e)
		{
			$material_model->transaction_rollback();
			Log::add_exception($e);
			status::error('Cannot delete material item', $e);
		}
		
		$this->redirect('show_all_material');
	}

	/**
	 * Converts empty form value to NULL, strict SQL mode rejects '' in numeric columns
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	private static function number_or_null($value)
	{
		return (is_null($value) || text::trim($value) === '') ? NULL : $value;
	}

	/**
	 * Adds new ticket work report
	 *
	 * @author Jakub Juračka
	 * @param integer $user_id 
	 */
	public function add_ticket_work_report($ticket_id = NULL)
	{		
		if (!$this->acl_check_new('Work_reports_Controller', 'work_report') || 
			!$this->acl_check_new('Ticket_system_Controller', 'ticket') || 
			!$this->acl_check_new('Works_Controller', 'work') || 
			!$this->acl_check_new('Work_reports_Controller', 'material'))
				Controller::error(ACCESS);

		if(!Settings::get("ticket_system_enabled"))
		{
			status::error("Ticket system is not enabled.");
			Controller::error(ACCESS);
		}


		$ticket = new Ticket_Model($ticket_id);

		if(!$ticket->id)
		{
			Controller::error(RECORD);
		}

		// Check if already exists
		$exists = ORM::factory('job_report')->where('ticket_id', $ticket->id)->find();

		if($exists->id)
		{
			// Add info message and redirect to EDIT
			status::warning('Work report for given ticket already exists.');
			$this->dialog_redirect_json_aware('work_reports/show/' . $exists->id);
		}

		$works = ORM::factory('job')
			->where('ticket_id', $ticket->id)
			->find_all();

		$user_model = new User_Model();
		$technicians = $user_model->select_list_to_ticket();

		$material_model = new Material_Model();
		$default_material = $material_model->where('is_default', 1)->find_all();

		// Form for handling with submited values (not rendered)
		$form = new Forge();

		$form->input('comment');

		$form->dropdown('existing_workers[]')
			->options($technicians);

		$form->input('existing_work_ids[]');

		$form->input('existing_worker_hours[]');

		$form->input('existing_worker_kilometres[]');

		$form->input('existing_worker_amounts[]');

		$form->input('existing_worker_comments[]');

		$form->input('existing_worker_dates[]');

		$form->dropdown('workers[]')
			->options($technicians);

		$form->input('worker_hours[]');

		$form->input('worker_kilometres[]');

		$form->input('worker_amounts[]');

		$form->input('worker_comments[]');

		$form->input('worker_dates[]');

		$form->input('material_name[]');

		$form->input('material_amount[]');

		$form->input('material_price[]');

		$form->input('material_comment[]');

		$form->input('material_units[]');

		$form->input('material_ean[]');

		$form->input('material_sn[]');

		$form->input('material_pn[]');

		if($form->validate())
		{
			try
			{
				$form_data = $form->as_array();
				$post_values = $form_data;

				$ticket->transaction_start();

				// Add new job report
				$report = new Job_report_Model();

				$report->user_id = $this->session->get('user_id');
				$report->ticket_id = $ticket->id;
				$report->added_by_id = $this->session->get('user_id');
				$report->description = $form_data['comment'];
				$report->state = Job_report_Model::STATE_NEW;
				$report->price_per_hour = 0;
				$report->price_per_km = 0;

				$report->save_throwable();

				if(isset($form_data['existing_work_ids']) && is_array($form_data['existing_work_ids']))
				{
					// Update all already assigned works
					foreach($form_data['existing_work_ids'] as $order => $worker_id)
					{
						$work_id = $form_data['existing_work_ids'][$order];
						$work = new Job_Model($work_id);

						if(!$work->id)
						{
							continue;
						}

						// Compute hours
						$h = $form_data['existing_worker_hours'][$order];
						
						if(!$h)
						{
							$hours = $work->hours;
						}
						else
						{
							$h = explode(':', $h);
							$hours = intval($h[0]) + (intval($h[1]))/60;
						}

						$work->job_report_id = $report->id;
						$work->km = self::number_or_null($form_data['existing_worker_kilometres'][$order]);
						$work->hours = $hours;
						$work->description = $form_data['existing_worker_comments'][$order];
						if ($form_data['existing_worker_dates'][$order])
						{
							$work->date = $form_data['existing_worker_dates'][$order];
						}
						$work->ticket_id = $ticket->id;
						$work->suggest_amount = self::number_or_null($form_data['existing_worker_amounts'][$order]);

						$work->save_throwable();
					}
				}

				if(isset($form_data['workers']) && is_array($form_data['workers']))
				{
					$total_workers = count($form_data['workers']);
					for($i = 0; $i < $total_workers; $i++)
					{
						$user = new User_Model($form_data['workers'][$i]);

						if(!$user->id || !$form_data['worker_hours'][$i])
						{
							continue;
						}

						// Compute hours
						$h = $form_data['worker_hours'][$i];

						if(!$h)
						{
							$hours = 0;
						}
						else
						{
							$h = explode(':', $h);
							$hours = intval($h[0]) + (intval($h[1]))/60;
						}

						$work = new Job_Model();

						$work->job_report_id = $report->id;
						$work->ticket_id = $ticket_id;
						$work->user_id = $user->id;
						$work->description = $form_data['worker_comments'][$i];
						$work->hours = $hours;
						$work->km = self::number_or_null($form_data['worker_kilometres'][$i]);
						$work->state = Vote_Model::STATE_NEW;
						$work->create_date = date('Y-m-d H:i:s');
						$work->date = $form_data['worker_dates'][$i] ? $form_data['worker_dates'][$i] : date('Y-m-d');
						$work->suggest_amount = self::number_or_null($form_data['worker_amounts'][$i]);

						$work->save_throwable();
					}
				}

				$total_material = count($form_data['material_name']);
				
				// Add material info
				for($i = 0; $i < $total_material; $i++)
				{
					if(!$form_data['material_name'][$i] || !$form_data['material_amount'][$i])
					{
						continue;
					}

					$material = ORM::factory('material')->where('name', $form_data['material_name'][$i])->find();

					// If not exists, add new material info
					if(!$material->id)
					{
						$material = new Material_Model();
						$material->name = $form_data['material_name'][$i];
						$material->default_units = $form_data['material_units'][$i];
						$material->ean = $form_data['material_ean'][$i];
						$material->part_number = $form_data['material_pn'][$i];
						$material->serial_number = NULL;
						$material->default_unit_price = NULL;
						$material->is_default = NULL;
						$material->default_unit_price = self::number_or_null($form_data['material_price'][$i]);

						$material->save_throwable();
					}

					$record = new Job_report_material_Model();

					$record->material_id = $material->id;
					$record->job_report_id = $report->id;
					$record->added_by_id = $this->session->get('user_id');
					$record->last_edit_by_id = $this->session->get('user_id');
					$record->comment = $form_data['material_comment'][$i];
					$record->quantity = self::number_or_null($form_data['material_amount'][$i]);
					$record->units = $form_data['material_units'][$i];
					$record->ean = $form_data['material_ean'][$i];
					$record->serial_number = $form_data['material_sn'][$i];
					$record->part_number = $form_data['material_pn'][$i];
					$record->unit_price = self::number_or_null($form_data['material_price'][$i]);

					$record->save_throwable();
				}

				$ticket->transaction_commit();
				status::success(__('Ticket work report was successfully added.'));

				$this->redirect('work_reports/show/' . $report->id);
			}
			catch(Exception $e)
			{
				$ticket->transaction_rollback();
				status::error('Cannot add ticket work report.', $e);
			}
		}

		$breadcrumbs = breadcrumbs::add();

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
				->link('ticket_system/show/' . $ticket->id,
						__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)),
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Add work report'));

		$view = new View('main');
		$view->title = __('Add new ticket work report');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('work_reports/add_ticket_report');
		$view->content->form_renderer = 'ticket_work_report_add';
		$view->content->ticket = $ticket;
		$view->content->works = $works->as_array();
		$view->content->post_values = isset($post_values) ? $post_values : array();
		$view->content->technicians = $technicians;
		$view->content->default_material = $default_material->as_array();
		$view->content->current_user = $this->session->get('user_id');
		$view->content->member_id = 1;
		$view->render(TRUE);
	}

	/**
	 * Edits ticket work report
	 *
	 * @author Jakub Juračka
	 * @param integer $work_report_id 
	 */
	public function edit_ticket_work_report($work_report_id = NULL)
	{		
		if (!$this->acl_check_edit('Work_reports_Controller', 'work_report') || 
			!$this->acl_check_edit('Ticket_system_Controller', 'ticket') ||
			!$this->acl_check_edit('Works_Controller', 'work') ||
			!$this->acl_check_edit('Work_reports_Controller', 'material'))
				Controller::error(ACCESS);

		$report = new Job_report_Model($work_report_id);

		if(!$report->id || !$report->ticket_id)
		{
			Controller::error(RECORD);
		}

		if($report->state !== Job_report_Model::STATE_NEW)
		{
			status::error('Cannot edit closed work report.');
			$p = Path::instance()->previous();
			$this->dialog_redirect_json_aware($p ? $p : 'work_reports/show/' . $report->id);
		}

		// Cannot access detail of ticket report, if ticket_system is disabled
		if(!Settings::get('ticket_system_enabled') )
		{
			status::error('Ticket system is not enabled.');
			Controller::error(ACCESS);
		}

		$redirect = Path::instance()->previous();

		$works = ORM::factory('job')
			->where('ticket_id', $report->ticket_id)
			->find_all();

		$user_model = new User_Model();
		$technicians = $user_model->select_list_to_ticket();

		$default_material = $report->get_assigned_default_material();
		$default_material = $default_material ? $default_material->result_array() : array();

		// Form for handling with submited values (not rendered)
		$form = new Forge();

		$form->input('comment');

		$form->dropdown('existing_workers[]');

		$form->input('existing_work_ids[]');

		$form->input('existing_worker_hours[]');

		$form->input('existing_worker_kilometres[]');

		$form->input('existing_worker_amounts[]');

		$form->input('existing_worker_comments[]');

		$form->input('existing_worker_dates[]');

		$form->dropdown('workers[]');

		$form->input('worker_hours[]');

		$form->input('worker_kilometres[]');

		$form->input('worker_amounts[]');

		$form->input('worker_comments[]');

		$form->input('worker_dates[]');

		$form->input('material_name[]');

		$form->input('material_amount[]');

		$form->input('material_price[]');

		$form->input('material_comment[]');

		$form->input('material_units[]');

		$form->input('material_ean[]');

		$form->input('material_sn[]');

		$form->input('material_pn[]');

		if($form->validate())
		{
			try
			{
				$form_data = $form->as_array();
				$post_values = $form_data;

				$report->transaction_start();

				// Update report
				$report->description = $form_data['comment'];
				$report->save_throwable();

				if(isset($form_data['existing_work_ids']) && is_array($form_data['existing_work_ids']))
				{
					// Update all already assigned works
					foreach($form_data['existing_work_ids'] as $order => $worker_id)
					{
						$work_id = $form_data['existing_work_ids'][$order];
						$work = new Job_Model($work_id);

						if(!$work->id)
						{
							continue;
						}

						// Compute hours
						$h = $form_data['existing_worker_hours'][$order];
						
						if(!$h)
						{
							$hours = $work->hours;
						}
						else
						{
							$h = explode(':', $h);
							$hours = intval($h[0]) + (intval($h[1]))/60;
						}

						if(!$hours)
						{
							continue;
						}

						$work->job_report_id = $report->id;
						$work->km = self::number_or_null($form_data['existing_worker_kilometres'][$order]);
						$work->hours = $hours;
						$work->description = $form_data['existing_worker_comments'][$order];
						if ($form_data['existing_worker_dates'][$order])
						{
							$work->date = $form_data['existing_worker_dates'][$order];
						}
						$work->ticket_id = $report->ticket_id;
						$work->suggest_amount = self::number_or_null($form_data['existing_worker_amounts'][$order]);

						$work->save_throwable();
					}
				}

				if(isset($form_data['workers']) && is_array($form_data['workers']))
				{
					$total_workers = count($form_data['workers']);
					for($i = 0; $i < $total_workers; $i++)
					{
						$user = new User_Model($form_data['workers'][$i]);

						if(!$user->id || !$form_data['worker_hours'][$i])
						{
							continue;
						}

						// Compute hours
						$h = $form_data['worker_hours'][$i];

						if(!$h)
						{
							$hours = 0;
						}
						else
						{
							$h = explode(':', $h);
							$hours = intval($h[0]) + (intval($h[1]))/60;
						}

						$work = new Job_Model();

						$work->job_report_id = $report->id;
						$work->ticket_id = $report->ticket_id;
						$work->user_id = $user->id;
						$work->description = $form_data['worker_comments'][$i];
						$work->hours = $hours;
						$work->km = self::number_or_null($form_data['worker_kilometres'][$i]);
						$work->state = Vote_Model::STATE_NEW;
						$work->create_date = date('Y-m-d H:i:s');
						$work->date = $form_data['worker_dates'][$i] ? $form_data['worker_dates'][$i] : date('Y-m-d');
						$work->suggest_amount = self::number_or_null($form_data['worker_amounts'][$i]);

						$work->save_throwable();
					}
				}

				$total_material = count($form_data['material_name']);

				$updated = [];
				$proccessed = [];

				// Add new material info
				for($i = 0; $i < $total_material; $i++)
				{
					if(!$form_data['material_name'][$i] || !$form_data['material_amount'][$i])
					{
						continue;
					}

					$material = ORM::factory('material')->where('name', $form_data['material_name'][$i])->find();

					// If not exists, add new material info
					if(!$material->id)
					{
						$material = new Material_Model();
						$material->name = $form_data['material_name'][$i];
						$material->default_units = $form_data['material_units'][$i];
						$material->ean = $form_data['material_ean'][$i];
						$material->part_number = $form_data['material_pn'][$i];
						$material->serial_number = NULL;
						$material->default_unit_price = NULL;
						$material->is_default = NULL;
						$material->default_unit_price = self::number_or_null($form_data['material_price'][$i]);

						$material->save_throwable();
					}

					// Check if already exists
					$exists = NULL;
					$dupl = false;

					foreach($report->job_report_materials as $m)
					{
						if($m->material_id == $material->id)
						{
							$exists = $m;
							if(in_array($m->id, $updated))
							{
								$dupl = true;
							}
							else
							{
								$updated[] = $m->id;
							}
							break;
						}
					}

					$record = new Job_report_material_Model($exists ? $exists->id : NULL);

					$record->material_id = $material->id;
					$record->job_report_id = $report->id;
					$record->added_by_id = $record->id ? $record->added_by_id : $this->session->get('user_id');
					$record->last_edit_by_id = $this->session->get('user_id');
					$record->comment = $dupl && $record->comment ? $record->comment . ';' . $form_data['material_comment'][$i] : $form_data['material_comment'][$i];
					$record->quantity = $dupl && $record->quantity ? (intval($record->quantity) + intval($form_data['material_amount'][$i])) : $form_data['material_amount'][$i];
					$record->units = $form_data['material_units'][$i];
					$record->ean = $form_data['material_ean'][$i];
					$record->serial_number = $form_data['material_sn'][$i];
					$record->part_number = $form_data['material_pn'][$i];
					$record->unit_price = self::number_or_null($form_data['material_price'][$i]);

					$record->save_throwable();

					$proccessed[] = $record->id;
				}

				// Delete all not-updated material items
				$report->reload();

				foreach($report->job_report_materials as $m)
				{
					if(!in_array($m->id, $proccessed))
					{
						$m->delete_throwable();
					}
				}

				$report->transaction_commit();
				status::success(__('Ticket work report was successfully edited.'));

				if($redirect)
				{
					$this->redirect($redirect);
				}
				else
				{
					$this->redirect('work_reports/show/' . $report->id);
				}
			}
			catch(Exception $e)
			{
				$report->transaction_rollback();
				status::error('Cannot edit ticket work report.', $e);
			}
		}

		$breadcrumbs = breadcrumbs::add();
		$ticket = $report->ticket;

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
				->link('ticket_system/show/' . $ticket->id,
						__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)),
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('work_reports/show/' . $report->id, __('Work report detail'), 
						$this->acl_check_view('Work_reports_Controller', 'work_report'))
				->text(__('Edit'));

		$technicians_list = array();

		foreach ($technicians as $technician_id => $technician_name)
		{
			$technicians_list[] = array(
				'id' => $technician_id,
				'name' => $technician_name,
			);
		}

		$additional_material = array();

		foreach ($report->job_report_materials as $m)
		{
			if ($m->material->is_default)
			{
				continue;
			}

			$additional_material[] = array(
				'id' => $m->id,
				'name' => $m->material->name,
				'comment' => $m->comment,
				'quantity' => $m->quantity,
				'units' => $m->units,
				'unit_price' => $m->unit_price,
				'ean' => $m->ean,
				'serial_number' => $m->serial_number,
				'part_number' => $m->part_number,
			);
		}

		$view = new View('main');
		$view->title = __('Edit ticket work report');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('work_reports/edit_ticket_report');
		$view->content->form_renderer = 'ticket_work_report_edit';
		$view->content->ticket = $report->ticket;
		$view->content->report = $report;
		$view->content->works = $works->as_array();
		$view->content->technicians = $technicians;
		$view->content->technicians_list = $technicians_list;
		$view->content->default_material = $default_material;
		$view->content->additional_material = $additional_material;
		$view->content->material_units = array_values(Material_Model::get_all_units());
		$view->content->current_user = $this->session->get('user_id');
		$view->render(TRUE);
	}

	/**
	 * Edits work report
	 *
	 * @author Ondřej Fibich
	 * @param integer $work_report_id 
	 */
	public function edit($work_report_id = NULL)
	{ 
		if (!$work_report_id || !is_numeric($work_report_id))
		{
			Controller::warning(PARAMETER);
		}

		$work_report = new Job_report_Model($work_report_id);

		if (!$work_report || !$work_report->id)
		{
			Controller::error(RECORD);
		}

		if($work_report->ticket_id)
		{
			if (!Request::accepts_json())
			{
				$this->redirect('work_reports/edit_ticket_work_report/' . $work_report->id);
			}

			$this->edit_ticket_work_report($work_report_id);
			return;
		}

		// work report is locked
		if ($work_report->get_state() > 0)
		{
			status::warning('It is not possible edit locked work report.');
			$this->redirect_json_aware('work_reports/show/'.$work_report->id);
		}
		
		// concept can be edited only by owner
		if (!$this->acl_check_edit(
				'Work_reports_Controller', 'work_report', $work_report->user->member_id
			) || (
				$work_report->concept &&
				$this->user_id != $work_report->user_id &&
				$this->user_id != $work_report->added_by_id
			))
		{
			Controller::error(ACCESS);
		}
		
		// test if path is from user profile
		$is_from_user = (Path::instance()->uri(TRUE)->previous(0, 1) == 'users'
			|| Path::instance()->uri(TRUE)->previous(1, 1) == 'show_by_user');

		// grouped works
		if (empty($work_report->type))
		{
			$works = $work_report->jobs;
		}
		// monthly report
		else
		{
			$works = $work_report->get_works_of_monthly_workreport();
		}
		
		
		// approval templates
		$arr_approval_templates = array();

		if ($this->acl_check_view('Work_reports_Controller', 'approval_template', $work_report->user->member_id))
		{			
			$arr_approval_templates = ORM::factory('approval_template')->select_list();
		}

		// posted
		if ($_POST && count($_POST))
		{
			$form_data = $_POST;
			$issaved  = TRUE;
			$count = 0;
			
			if (!isset($form_data['price_per_hour']) ||
				!isset($form_data['price_per_km']) ||
				!isset($form_data['payment_type']) ||
				!isset($form_data['description']))
			{
				throw new Exception('Invalid post');
			}
			
			// prices
			
			$price_per_hour = doubleval($form_data['price_per_hour']);
			
			if (empty($form_data['price_per_km'])) 
			{
				$price_per_km = 0;
			}
			else
			{
				$price_per_km = doubleval($form_data['price_per_km']);
			}
			
			// db work
			
			try
			{
				$work_report->transaction_start();
				
				//// save report
				
				$old_approval_template_id = $work_report->approval_template_id;
				
				if ($this->acl_check_view('Work_reports_Controller', 'approval_template', $work_report->user->member_id))
				{
					$work_report->approval_template_id = intval($form_data['approval_template_id']);
				}
				
				$work_report->description = $form_data['description'];
				$work_report->price_per_hour = $price_per_hour;
				$work_report->price_per_km = $price_per_km;
				$work_report->payment_type = intval($form_data['payment_type']);
				$work_report->save_throwable();
				
				// update state of approval template
				Approval_template_Model::update_state(
					$work_report->approval_template_id
				);
				
				//// delete works
				
				// delete all works in report
				if (!isset($form_data['work_id']) ||
					!is_array($form_data['work_id']) ||
					!count($form_data['work_id']))
				{
					$work_report->delete_works();
				}
				// delete all deleted, preserved existings
				else
				{
					$preserved_ids = array_values($form_data['work_id']);
					$work_report->delete_works($preserved_ids);
				}
				
				$work_report_suggest_amount = 0;
				
				//// add/update works
				
				if (isset($form_data['work_description']))
				{
					foreach ($form_data['work_description'] as $i => $description)
					{
						$date = $form_data['work_date'][$i];
						$hours = doubleval($form_data['work_hours'][$i]);
						$km = intval($form_data['work_km'][$i]);
						$work_id = isset($form_data['work_id'][$i]) ? $form_data['work_id'][$i] : FALSE;
						
						// valid?
						if (!preg_match('/^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$/', $date) ||
							($hours <= 0) || ($hours > 24))
						{
							// skip to next
							continue;
						}
						
						// load for edit
						if ($work_id)
						{
							$work = new Job_Model($work_id);
						}
						else
						{
							$work = new Job_Model();
							$work->added_by_id = $this->user_id;
						}
						
						$suggest_amount = $work_report->price_per_hour * $hours;
						$suggest_amount += $work_report->price_per_km * $km;
						
						$work_report_suggest_amount += $suggest_amount;

						$date = explode('-', $date);

						// edit/add
						$work->job_report_id = $work_report->id;
						$work->user_id = $work_report->user_id;
						$work->approval_template_id = $work_report->approval_template_id;
						$work->description = $description;
						$work->suggest_amount = $suggest_amount;
						$work->date = date::create($date[2], $date[1], $date[0]);
						$work->create_date = date('Y-m-d H:i:s');
						$work->hours = $hours;
						$work->km = $km;
						$work->save_throwable();
					}
				}
				
				// approval template has been changed
				if ($work_report->approval_template_id != $old_approval_template_id)
				{
					// update state of old approval template
					Approval_template_Model::update_state(
						$old_approval_template_id
					);
					
					$watcher_model = new Watcher_Model();
					
					// remove old watchers
					$watcher_model->delete_watchers_by_object(
						Watcher_Model::WORK_REPORT,
						$work_report->id
					);
					
					// finds all aro ids assigned to vote about this work report
					$approval_template_item_model = new Approval_template_item_Model();
					$aro_ids = arr::from_objects(
						$approval_template_item_model->get_aro_ids_by_approval_template_id(
						$work_report->approval_template_id, $work_report_suggest_amount
					), 'id');
					
					$watchers = array_unique(
						array($work_report->user_id, $this->user_id)
						+ $aro_ids
					);

					// add new watchers
					$watcher_model->add_watchers_to_object(
						$watchers,
						Watcher_Model::WORK_REPORT,
						$work_report->id
					);
				}
				
				//// sent information
				
				if (!$work_report->concept)
				{	
					$subject = mail_message::format('work_report_update_subject');
					$body = mail_message::format('work_report_update', array
					(
						$work_report->user->name . ' ' . $work_report->user->surname,
						url_lang::frontend_site('work_reports/show/'.$work_report->id)
					));
					
					// send message about work report update to all watchers
					Mail_message_Model::send_system_message_to_item_watchers(
						$subject,
						$body,
						Vote_Model::WORK_REPORT,
						$work_report->id
					);
				}
				
				//// finish
				
				$work_report->transaction_commit();
				status::success('Work report has been successfully updated');
			}
			catch (Exception $e)
			{
				$work_report->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant edit work report.', $e);
			}
			
			if ($is_from_user)
				$this->redirect('users/show_work_report/', $work_report->id);
			else
				$this->redirect('work_reports/show/', $work_report->id);
		}
		
		// breadcrumbs and links back
		$breadcrumbs = breadcrumbs::add();
		
		if ($is_from_user)
		{
			// breadcrumbs navigation
			$breadcrumbs->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$work_report->user->member->id,
							$work_report->user->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$work_report->user->member->id
							)
					)->enable_translation()
					->link('users/show_by_member/' . $work_report->user->member_id,
							'Users',
							$this->acl_check_view(
									'Users_Controller', 'users',
									$work_report->user->member_id
							)
					)->disable_translation()
					->link('users/show/'.$work_report->user->id,
							$work_report->user->name . ' ' . $work_report->user->surname .
							' (' . $work_report->user->login . ')',
							$this->acl_check_view(
									'Users_Controller','users',
									$work_report->user->member_id
							)
					)->enable_translation()
					->link('work_reports/show_by_user/'.$work_report->user->id, 'Work reports',
							$this->acl_check_view(
									'Work_reports_Controller', 'work_report',
									$work_report->user->member_id
							)
					)
					->link('users/show_work_report/'.$work_report->id, 'ID '.$work_report->id,
							$this->acl_check_view(
									'Work_reports_Controller', 'work_report',
									$work_report->user->member_id
							)
					);
		}
		else
		{
			$breadcrumbs->link('work_reports', 'Work reports',
				$this->acl_check_view('Work_reports_Controller','work_report'))
			->link('work_reports/show/'.$work_report->id, 'ID '.$work_report->id,
						$this->acl_check_view(
								'Work_reports_Controller', 'work_report',
								$work_report->user->member_id
						)
				);
		}
		
		$breadcrumbs->text('Edit');

		// $works is either an ORM_Iterator (grouped works - jsonSerialize()
		// would not know how to encode it, it doesn't implement
		// JsonSerializable) or a plain but non-sequentially-keyed array
		// (monthly report, keyed by day of month with NULL gaps) - normalize
		// both to a plain, 0-indexed array of (Job_Model|NULL) so it encodes
		// as a proper JSON array either way
		$works = ($works instanceof ORM_Iterator)
				? $works->as_array()
				: array_values($works);

		$view = new View('main');
		$view->title = __('Edit work report');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('work_reports/edit');
		$view->content->form_renderer = 'work_report_edit';
		$view->content->work_report = $work_report;
		$view->content->month = intval(substr($work_report->type ?? "", 5, 6));
		$view->content->year = intval(substr($work_report->type ?? "", 0, 4));
		$view->content->works = $works;
		$view->content->arr_approval_templates = $arr_approval_templates;
		$view->content->arr_payment_types = Job_report_Model::get_payment_types();
		$view->render(TRUE);
	}

	/**
	 * Deletes work report and it's works.
	 * Unlock approval template if it is possible.
	 *
	 * @param integer $work_report_id 
	 */
	public function delete($work_report_id = NULL)
	{
		if (!$work_report_id || !is_numeric($work_report_id))
		{
			Controller::warning(PARAMETER);
		}

		$work_report_model = new Job_report_Model($work_report_id);
		$work_report = $work_report_model->get_work_report($work_report_id);

		$ticket_id = $work_report_model->ticket_id;

		if (!$work_report || !$work_report->id)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_delete('Work_reports_Controller', 'work_report', $work_report->member_id))
		{
			Controller::error(ACCESS);
		}

		// work is locked?
		if ($work_report->state > 0)
		{
			status::warning('It is not possible delete locked work report.');
			$this->redirect_plain_for_legacy('work_reports/show/' . $work_report->id);
		}
		
		// test if path is from user profile
		$is_from_user = (Path::instance()->uri(TRUE)->previous(0, 1) == 'users'
			|| Path::instance()->uri(TRUE)->previous(1, 1) == 'show_by_user');
		
		try
		{
			$work_report_model->transaction_start();
			
			$approval_template_id = $work_report->approval_template_id;
			
			$work_report_user_id = $work_report_model->user_id;

			// sent information about delete
			if (!$work_report->concept)
			{
				$subject = mail_message::format('work_report_delete_subject');
				$body = mail_message::format('work_report_delete', array
				(
					$work_report_model->user->name.' '.$work_report_model->user->surname,
					$work_report_model->description,
					url_lang::frontend_site('work_reports/show/'.$work_report_model->id)
				));

				// send message about work report delete to all watchers
				Mail_message_Model::send_system_message_to_item_watchers(
					$subject,
					$body,
					Vote_Model::WORK_REPORT,
					$work_report_model->id
				);
			}

			// Delete all assigned material
			foreach($work_report_model->job_report_materials as $material)
			{
				$material->delete_throwable();
			}
			
			$watcher_model = new Watcher_Model();
			
			// remove all watchers
			$watcher_model->delete_watchers_by_object(
				Watcher_Model::WORK_REPORT, $work_report_model->id
			);

			// delete report (works and materials are deleted by forein key)
			$work_report_model->delete_throwable();

			// set up state of approval template
			Approval_template_Model::update_state($approval_template_id);
			
			$work_report_model->transaction_commit();
			status::success('Work report has been successfully deleted');
		}
		catch (Exception $e)
		{
			$work_report_model->transaction_rollback();
			status::error('Cannot delete work report.', $e);
			Log::add_exception($e);
		}
		
		if ($is_from_user)
			$this->redirect('work_reports/show_by_user/'.$work_report_user_id);
		else if($ticket_id)
			$this->redirect('ticket_system/show/' . $ticket_id);
		else
			$this->redirect('work_reports/show_all');
	}
	
	/**
	 * Generates XML file with work report for Microsoft Excel 2007 and newer
	 * 
	 * @param integer $work_report_id
	 */
	public function export($work_report_id = NULL)
	{
		if (!$work_report_id || !is_numeric($work_report_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$work_report_model = new Job_report_Model($work_report_id);
		$work_report = $work_report_model->get_work_report();
		
		if (!$work_report_model->id || !$work_report)
		{
			Controller::error(RECORD);
		}
		
		$member_id = $work_report_model->user->member_id;
		
		// concept can be viewed only by owner
		if (!$this->acl_check_view('Work_reports_Controller', 'work_report', $member_id) || (
				$work_report->concept &&
				$this->user_id != $work_report_model->user_id &&
				$this->user_id != $work_report_model->added_by_id
			))
		{
			Controller::error(ACCESS);
		}
		
		// load works
		$works = ORM::factory('job')->get_all_works_by_job_report_id($work_report->id);
		
		$xml = new ExcelWriterXML(url::title($work_report_model->user->get_full_name().'_'.$work_report->id).'.xml');
		
		// set document prosperites
		$xml->docAuthor($work_report_model->user->get_full_name());
		$xml->docCompany(Settings::get('title'));
		
		$sheet_name = '';
		if (empty($work_report->type))
		{
			$sheet_name = __('Grouped works');
		}
		else
		{
			$sheet_name = __('Work report per month').' '.__('for', '', 1).' '.__(date::$months[intval(substr($work_report->type, 5, 6))]);
		}
		
		// create new sheet
		$sheet = $xml->addSheet($sheet_name);
		$xml->docTitle($sheet_name);
		
		// prepare styles
		$header = $xml->addStyle('header');
		$header->fontBold();
		
		$description = $xml->addStyle('description');
		$description->fontBold();
		$description->fontSize(14);
		
		
		$date = $xml->addStyle('date');
		$date->numberFormat('yyyy-mm-dd');
		
		$number = $xml->addStyle('number');
		$number->numberFormat('0.00');
		
		$sum_number = $xml->addStyle('sum_number');
		$sum_number->numberFormat('0.00');
		$sum_number->fontBold();
		
		$sheet->columnWidth(1, 55);
		$sheet->columnWidth(2, 700);
		$sheet->columnWidth(5, 100);
		
		$sheet->cellMerge(1, 1, 4, 0);
		$sheet->writeString(1, 1, $work_report->description, 'description');
		
		$i = 2; // first row of data in xml
		
		// create header
		$sheet->writeString($i, 1, __('Date'), 'header');
		$sheet->writeString($i, 2, __('Description'), 'header');
		$sheet->writeString($i, 3, __('Hours'), 'header');
		$sheet->writeString($i, 4, __('Km'), 'header');
		$sheet->writeString($i, 5, __('Suggest amount'), 'header');
		
		$i++;
		
		// fill document
		foreach ($works as $work)
		{
			$sheet->writeDateTime($i, 1, $work->date.'T00:00:00.000', 'date');
			$sheet->writeString($i, 2, $work->description);
			$sheet->writeNumber($i, 3, $work->hours, 'number');
			$sheet->writeNumber($i, 4, $work->km, 'number');
			$sheet->writeNumber($i, 5, $work->suggest_amount, 'number');
			$i++;
		}
		
		// append total sum of hours, kms and suggest amount
		$sheet->writeNumber($i+1, 3, $work_report->hours, 'sum_number');
		$sheet->writeNumber($i+1, 4, $work_report->km, 'sum_number');
		$sheet->writeNumber($i+1, 5, $work_report->suggest_amount, 'sum_number');
		
		$xml->sendHeaders();
		$xml->writeData();

	}
	
	/**
	 * Un-concept report by owner
	 *
	 * @param integer $work_report_id 
	 */
	public function concept_change($work_report_id = NULL)
	{
		if (!$work_report_id || !is_numeric($work_report_id))
		{
			Controller::warning(PARAMETER);
		}

		$work_report = new Job_report_Model($work_report_id);

		if (!$work_report || !$work_report->id)
		{
			Controller::error(RECORD);
		}
		
		try
		{
			// is actual user owner of concept?
			if ($this->user_id != $work_report->user_id &&
				$this->user_id != $work_report->added_by_id)
			{
				Controller::error(ACCESS);
			}

			// work report is locked?
			if ($work_report->get_state() > 0 || !$work_report->concept)
			{
				status::warning('It is not possible edit locked work report.');
				url::redirect( 'work_reports/show/' . $work_report->id);
			}

			// has any work?
			if (!$work_report->jobs->count())
			{
				status::warning('Work report has to have at least one work.');
				url::redirect( 'work_reports/show/' . $work_report->id);
			}
			
			// test if path is from user profile
			$is_from_user = (Path::instance()->uri(TRUE)->previous(0, 1) == 'users'
			|| Path::instance()->uri(TRUE)->previous(1, 1) == 'show_by_user');
		
			$work_report->transaction_start();
			
			$work_report->concept = FALSE;
			
			$work_report->save_throwable();
			
			$subject = mail_message::format('work_report_add_subject');
			$body = mail_message::format('work_report_add', array
			(
				$work_report->user->name . ' ' . $work_report->user->surname,
				url_lang::frontend_site('work_reports/show/'.$work_report->id)
			));

			// send message about work report adding to all watchers
			Mail_message_Model::send_system_message_to_item_watchers(
				$subject,
				$body,
				Vote_Model::WORK_REPORT,
				$work_report->id
			);
			
			$work_report->transaction_commit();
			status::success('Concept of report has been sended for approval.');
		}
		catch (Exception $e)
		{
			$work_report->transaction_rollback();
			status::error('Error - Cannot send concept of report for approval.', $e);
			Log::add_exception($e);
		}
		
		if ($is_from_user)
			$this->redirect('users/show_work_report/', $work_report->id);
		else
			$this->redirect('work_reports/show/', $work_report->id);
	}

}
