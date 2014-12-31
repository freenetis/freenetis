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
 * Controller performs actions over vat rates.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Vat_rates_Controller extends Controller
{
	/**
	 * Index redirects to vat rates show all
	 */
	public function index()
	{
		$this->redirect('show_all');
	}

	/**
	 * Shows vat rate
	 * 
	 * @author Jan Dubina
	 * @param integer $vat_rate_id	id of sequence to show
	 */
	public function show($vat_rate_id = NULL)
	{
		// access rights
		if (!$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
			Controller::Error(ACCESS);
		
		if (!$vat_rate_id || !is_numeric($vat_rate_id))
			Controller::error (PARAMETER);
		
		$vat_rate = new Vat_rate_Model($vat_rate_id);

		if (!$vat_rate || !$vat_rate->id)
			Controller::error (RECORD);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vat_rates/show_all', 'VAT rates',
						$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
				->text($vat_rate->name . ' (' . $vat_rate->id . ')');

		$view = new View('main');
		$view->title = __('Show VAT rate');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('vat_rates/show');
		$view->content->headline = __('Show VAT rate');
		$view->content->vat_rate = $vat_rate;
		$view->render(TRUE);
	}

	/**
	 * Shows all vat rates table
	 * 
	 * @author Jan Dubina
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'active', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'name', 'valit_from', 'valid_to', 'type', 'active', 'vat_perc'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'active';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$vat_rate_model = new Vat_rate_Model();

		$total_vat_rates = $vat_rate_model->count_all();
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_vat_rates)
			$sql_offset = 0;

		$vat_rates = $vat_rate_model->get_all_vat_rates(
				$sql_offset, $limit_results, $order_by, 
				$order_by_direction
		);
		
		// path to form
		$path = Config::get('lang') . '/vat_rates/show_all/' . $limit_results . '/'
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
				'total_items'				=> $total_vat_rates,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
		));

		// access control
		if ($this->acl_check_new('Vat_rates_Controller', 'vat_rates'))
		{
			$grid->add_new_button('vat_rates/add', __('Add new VAT rate'));
		}
		
		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_field('valid_from');
		
		$grid->order_field('valid_to');
		
		$grid->order_callback_field('type')
				->callback('callback::vat_rate_type_field');
		
		$grid->order_callback_field('vat_rate_perc')
				->label('VAT rate')
				->callback('callback::percent');
		
		$grid->order_callback_field('active')
				->callback('callback::boolean');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('vat_rates/show');
		}

		// access control
		if ($this->acl_check_edit('Vat_rates_Controller', 'vat_rates'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('vat_rates/edit');
		}

		// access control
		if ($this->acl_check_delete('Vat_rates_Controller', 'vat_rates'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('vat_rates/delete')
					->class('delete_link');
		}
		
		$grid->datasource($vat_rates);

		$view = new View('main');
		$view->title = __('List of all VAT rates');
		$view->breadcrumbs = __('VAT rates');
		$view->content = new View('show_all');
		$view->content->headline = __('List of all VAT rates');
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new vat rate
	 * 
	 * @author Jan Dubina
	 */
	public function add()
	{
		// access rights
		if (!$this->acl_check_new('Vat_rates_Controller', 'vat_rates'))
			Controller::Error(ACCESS);

		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->input('name')
				->rules('required|length[3,100]');
		
		$this->form->date('valid_from')
				->label('Valid from')
				->years(date('Y') - 20, date('Y') + 20)
				->rules('required');
		
		$this->form->date('valid_to')
				->label('Valid to')
				->years(date('Y') - 20, date('Y') + 20)
				->rules('required')
				->callback(array($this, 'valid_date_interval'));
		
		$this->form->dropdown('type')
				->rules('required')
				->options(Vat_rate_Model::get_vat_rate_types());
		
		$this->form->input('vat_rate_perc')
				->label('VAT rate')
				->rules('valid_numeric|length[1,5]|valid_range');

		$this->form->submit('Add');
		

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new invoice item
			$vat_rate = new Vat_rate_Model();
			
			$vat_rate->name = $form_data['name'];
			$vat_rate->valid_from = date("Y-m-d", $form_data['valid_from']);
			$vat_rate->valid_to = date("Y-m-d", $form_data['valid_to']);
			$vat_rate->type = $form_data['type'];
			$vat_rate->vat_rate_perc = $form_data['vat_rate_perc'];
			$vat_rate->vat_rate = $form_data['vat_rate_perc'] / 100;
			
			// success
			if ($vat_rate->save())
				status::success('VAT rate has been successfully added.');
			else
				status::error ('Error - cannot add VAT rate.');
			
			$this->redirect('vat_rates/show_all');
		} else {
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('vat_rates/show_all', 'VAT rates',
							$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
					->text('Add new VAT rate');

			$view = new View('main');
			$view->title = __('Add new VAT rate');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new VAT rate');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits vat rate
	 * 
	 * @author Jan Dubina
	 * @param integer $vat_rate_id	id of vat rate to edit
	 */
	public function edit($vat_rate_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Vat_rates_Controller', 'vat_rates'))
			Controller::Error(ACCESS);

		if (!$vat_rate_id || !is_numeric($vat_rate_id))
			Controller::error (PARAMETER);
		
		$vat_rate = new Vat_rate_Model($vat_rate_id);

		if (!$vat_rate || !$vat_rate->id)
			Controller::error (RECORD);

		// creates form
		$this->form = new Forge();

		$this->form->input('name')
				->rules('required|length[3,100]')
				->value($vat_rate->name);
		
		$this->form->date('valid_from')
				->label('Valid from')
				->years(date('Y') - 20, date('Y') + 20)
				->rules('required')
				->value(strtotime($vat_rate->valid_from));
		
		$this->form->date('valid_to')
				->label('Valid to')
				->years(date('Y') - 20, date('Y') + 20)
				->rules('required')
				->callback(array($this, 'valid_date_interval'))
				->value(strtotime($vat_rate->valid_to));
		
		$this->form->dropdown('type')
				->rules('required')
				->options(Vat_rate_Model::get_vat_rate_types())
				->selected($vat_rate->id);
		
		$this->form->input('vat_rate_perc')
				->label('VAT rate')
				->rules('valid_numeric|length[1,5]|valid_range')
				->value($vat_rate->vat_rate_perc);

		$this->form->submit('Edit');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			$vat_rate->name = $form_data['name'];
			$vat_rate->valid_from = date("Y-m-d", $form_data['valid_from']);
			$vat_rate->valid_to = date("Y-m-d", $form_data['valid_to']);
			$vat_rate->type = $form_data['type'];
			$vat_rate->vat_rate_perc = $form_data['vat_rate_perc'];
			$vat_rate->vat_rate = $form_data['vat_rate_perc'] / 100;

			// succes
			if ($vat_rate->save())
				status::success('VAT rate has been successfully updated.');
			else
				status::error ('Error - cannot update VAT rate.');
			
			$this->redirect('show/' . $vat_rate->id);
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vat_rates/show_all', 'VAT rates',
						$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
				->link('vat_rates/show/' . $vat_rate->id,
						$vat_rate->name . ' (' . $vat_rate->id . ')',
						$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
				->text('Edit VAT rate');

		$view = new View('main');
		$view->title = __('Edit VAT rate');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit VAT rate');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes vat rate
	 * 
	 * @author Jan Dubina
	 * @param integer $vat_rate_id	id of vat rate to delete
	 */
	public function delete($vat_rate_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Vat_rates_Controller', 'vat_rates'))
			Controller::Error(ACCESS);
		
		if (!$vat_rate_id || !is_numeric($vat_rate_id))
			Controller::error (PARAMETER);
		
		$vat_rate = new Vat_rate_Model($vat_rate_id);

		if (!$vat_rate || !$vat_rate->id)
			Controller::error (RECORD);

		$count = ORM::factory('invoice_item')->where('vat_rate_id', $vat_rate->id)
												->count_all();
		$count += ORM::factory('voucher_item')->where('vat_rate_id', $vat_rate->id)
												->count_all();
		
		$count += ORM::factory('phone_invoice')->where('vat_rate_id', $vat_rate->id)
												->count_all();

		if ($count != 0)
		{
			status::error (__('Error - cannot delete VAT rate') . ' - ' .
							__('at least one invoice or voucher item uses this VAT rate.'));
			$this->redirect('show_all');
		}
		
		// success
		if ($vat_rate->delete())
			status::success('VAT rate has been successfully deleted.');
		else
			status::error ('Error - cannot delete VAT rate.');
		
		$this->redirect('show_all');
	}
	
	/**
	 * Checks if date range is valid.
	 * 
	 * @param $input
	 */
	public function valid_date_interval ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$from = $this->input->post('valid_from');
		$to = $this->input->post('valid_to');

		if (strtotime($from) > strtotime($to))
		{
			$input->add_error('required', __(
					'Date from must be smaller then date to'
			));
		}
		
		$type = $this->input->post('type');
		$vat_rates = ORM::factory('vat_rate')->where('type', $type)
												->where('valid_from <=', $to)
												->where('valid_to >=', $from)
												->find_all();
		
		if ($vat_rates->count() > 0)
			$input->add_error('required', __(
					'There is already a vat rate with same type in this interval.'
			));
	}
	
	/**
	 * Checks if there are three vat rate types for given date.
	 * 
	 * @param $date
	 * @return boolean
	 */
	public static function check_vat_rates ($date = NULL)
	{
		$vat_rate_model = new Vat_rate_Model();
		$vat_rates = $vat_rate_model->get_active_vat_rates($date);
		
		$vat_cats = array();
		
		foreach ($vat_rates as $vat_rate)
			$vat_cats[] = $vat_rate->type;
		
		array_unique($vat_cats);
		
		if (!in_array(Vat_rate_Model::ZERO_RATE, $vat_cats) ||
				!in_array(Vat_rate_Model::REDUCED_RATE, $vat_cats) ||
				!in_array(Vat_rate_Model::STANDARD_RATE, $vat_cats))
			return false;

		return true;
	}
}
