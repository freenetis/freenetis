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
 * Manages all contracts in system
 * 
 * @author Michal Kliment
 * @package	Controller
 */
class Contracts_Controller extends Controller
{
	/**
	 * Index method, only redirects to method show_all
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Displays list of all contracts
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'id', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array
		(
			'id',
			'member_id',
			'number',
			'start_date',
			'end_date',
			'duration'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';
		
		$contract_model = new Contract_Model();
		
		$filter_form = self::create_filter_form();
		
		$total_contracts = $contract_model->count_all_contracts(
			$filter_form->as_sql()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_contracts)
			$sql_offset = 0;
		
		$contracts = $contract_model->get_all_contracts(
			$sql_offset, $limit_results, $order_by, 
			$order_by_direction, $filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/contracts/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		$grid = new Grid(NULL, '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_contracts,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Contracts_Controller', 'contract'))
		{	
			$grid->add_new_button('contracts/add', __('Add new contract'));
		}
		
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_callback_field('member_id')
			->label('Member')
			->callback('member_field');
		
		$grid->order_field('number');
		
		$grid->order_field('start_date');
		
		$grid->order_field('end_date');
		
		$grid->order_field('duration');
		
		$grid->order_callback_field('auto_switch_to_indefinite')
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'))
			->callback('boolean')
			->class('center');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Contracts_Controller', 'contract'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('contracts/show');
		}
		
		// access control
		if ($this->acl_check_edit('Contracts_Controller', 'contract'))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->url('contracts/edit');
		}

		// access control
		if ($this->acl_check_delete('Contracts_Controller', 'contract'))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->url('contracts/delete')
						->class('delete_link');
		}
		
		$grid->datasource($contracts);
		
		$title = __('List of all contracts');
		
		$view = new View('main');
		$view->breadcrumbs = __('Contracts');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of contract
	 * 
	 * @author Michal Kliment
	 * @param integer $contract_id
	 */
	public function show($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		$title = __('Detail of contract');
		
		$breadcrumbs = breadcrumbs::add()
				->link('contracts/show_all', 'Contracts',
					$this->acl_check_view('Contracts_Controller', 'contract'))
				->disable_translation()
				->text('ID '.$contract->id.' - '.$contract->number);
		
		$links = array();
		
		// access control
		if ($this->acl_check_edit('Contracts_Controller', 'contract'))
		{	
			$links[] = html::anchor('contracts/edit/'.$contract->id, __('Edit'));
		}

		// access control
		if ($this->acl_check_delete('Contracts_Controller', 'contract'))
		{
			$links[] = html::anchor('contracts/delete/'.$contract->id, __('Delete'),
			array
			(
				'class' => 'delete_link'
			));
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('contracts/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->contract = $contract;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new contract
	 * 
	 * @author Michal Kliment
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$members = array
		(
			NULL => '----- ' . __('Select member') . ' -----'
		) + ORM::factory('member')
			->select_list_grouped();
		
		$form->dropdown('member_id')
			->options($members)
			->label('Member')
			->rules('required');
		
		$form->input('number');
		
		$form->date('start_date')
			->label('Start date')
			->rules('required');
		
		$form->date('end_date')
			->label('End date')
			->rules('required');
		
		$form->input('duration')
			->value(0)
			->rules('valid_numeric')
			->class('increase_decrease_buttons');
		
		$form->checkbox('auto_switch_to_indefinite')
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'));
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$contract = new Contract_Model();
			
			try
			{
				$contract->transaction_start();
				
				$contract->member_id = $form_data['member_id'];
				$contract->number = $form_data['number'];
				$contract->start_date = date('Y-m-d', $form_data['start_date']);
				$contract->end_date = date('Y-m-d', $form_data['end_date']);
				$contract->duration = $form_data['duration'];
				$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
				
				$contract->save_throwable();
				
				$contract->transaction_commit();
				status::success('Contract has been successfully added.');
				
				$this->redirect('show', $contract->id);
			}
			catch (Exception $e)
			{
				$contract->transaction_rollback();
				status::error('Error - cannot add contract.');
				$this->redirect('show_all');
			}
		}
		else
		{
			$title = __('Add new contract');

			$breadcrumbs = breadcrumbs::add()
				->link('contracts/show_all', 'Contracts',
						$this->acl_check_view('Contracts_Controller', 'contract'))
				->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits given contract
	 * 
	 * @author Michal Kliment
	 * @param type $contract_id
	 */
	public function edit($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$members = array
		(
			NULL => '----- ' . __('Select member') . ' -----'
		) + ORM::factory('member')
			->select_list_grouped();
		
		$form->dropdown('member_id')
			->options($members)
			->selected($contract->member_id)
			->label('Member')
			->rules('required');
		
		$form->input('number')
			->value($contract->number);
		
		$form->date('start_date')
			->value(strtotime($contract->start_date))
			->label('Start date')
			->rules('required');
		
		$form->date('end_date')
			->value(strtotime($contract->end_date))
			->label('End date')
			->rules('required');
		
		$form->input('duration')
			->value($contract->duration)
			->rules('valid_numeric')
			->class('increase_decrease_buttons');
		
		$form->checkbox('auto_switch_to_indefinite')
			->checked($contract->auto_switch_to_indefinite)
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'));
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$contract->transaction_start();
				
				$contract->member_id = $form_data['member_id'];
				$contract->number = $form_data['number'];
				$contract->start_date = date('Y-m-d', $form_data['start_date']);
				$contract->end_date = date('Y-m-d', $form_data['end_date']);
				$contract->duration = $form_data['duration'];
				$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
				
				$contract->save_throwable();
				
				$contract->transaction_commit();
				status::success('Contract has been successfully updated.');
			}
			catch (Exception $e)
			{
				$contract->transaction_rollback();
				status::error('Error - cannot update contract.');
			}
			
			$this->redirect('show', $contract->id);
		}
		else
		{
			$title = __('Edit contract');

			$breadcrumbs = breadcrumbs::add()
				->link('contracts/show_all', 'Contracts',
					$this->acl_check_view('Contracts_Controller', 'contract'))
				->disable_translation()
				->link('contracts/show/'.$contract->id, 'ID '.$contract->id.' - '.$contract->number,
					$this->acl_check_view('Contracts_Controller', 'contract'))
				->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Deletes given contract
	 * 
	 * @author Michal Kliment
	 * @param integer $contract_id
	 */
	public function delete($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_delete('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		try
		{
			$contract->transaction_start();
			
			$contract->delete_throwable();
			
			$contract->transaction_commit();
			status::success('Contract has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$contract->transaction_rollback();
			status::error('Error - Cannot delete contract.');
		}
		
		$this->redirect('show_all');
	}
	
	/**
	 * Creates filter form for contracts
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('number')
			->callback('json/contract_number');
		
		$filter_form->add('start_date')
			->type('date');
		
		$filter_form->add('end_date')
			->type('date');
		
		$filter_form->add('duration')
			->type('number');
		
		$filter_form->add('auto_switch_to_indefinite')
			->type('select')
			->values(arr::bool())
			->label('Automatically switch to indefinite period');
		
		return $filter_form;
	}
}

