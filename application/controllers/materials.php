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
 * Controllers manages materials
 * 
 * PHP8.1-tested
 * 
 * @author Michal Kliment, Ondřej Fibich
 * @package Controller
 */
class Materials_Controller extends Controller
{

	/** @var integer $_material_id	Material ID for callbacks */
	protected $_material_id = false;

	/**
	 * Only checks whether works are enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{
	    parent::__construct();

	    // works are not enabled
	    if (!Settings::get('material_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Redirects to list of all materials
	 */
	public function index()
	{
		url::redirect('materials/show_all');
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
	public function show_all(
		$limit_results = 20, $order_by = 'id', $order_by_direction = 'DESC',
		$page_word = null, $page = 1)
	{
		// acccess control
		if (!$this->acl_check_view('Materials_Controller', 'material'))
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
			->label('Item');
		
		$filter_form->add('ean')
			->label('EAN');
		
		$filter_form->add('serial_number')
			->label('Serial number');
		
		$filter_form->add('part_number')
			->label('P/N');
		
		$filter_form->add('default_units')
			->type('select')
			->values(Material_Model::get_units())
			->label('Default units');
		
		$filter_form->add('is_default')
			->label('Default item')
			->type('select')
			->values(arr::bool());
		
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
		$grid = new Grid('materials/show_all', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/materials/show_all/'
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

		if ($this->acl_check_new('Materials_Controller', 'material'))
		{
			$grid->add_new_button(
				'materials/add',
				__('Add new record'),
				array('class' => 'popup_link')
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
			->label('Default units');
		
		$grid->order_callback_field('count')
			->class('center')
			->label('Total in reports')
			->callback('callback::number_times');
		
		$grid->order_callback_field('is_default')
			->class('center')
			->label('Default item')
			->callback('callback::boolean');
		
		$actions = $grid->grouped_action_field();

		$actions->add_conditional_action('id')
			->icon_action('show')
			->url('materials/show');
		
		if ($this->acl_check_edit('Materials_Controller', 'material'))
		{
			$actions->add_conditional_action('id')
				->icon_action('edit')
				->url('materials/edit');
		}
		
		if ($this->acl_check_delete('Materials_Controller', 'material'))
		{
			$actions->add_conditional_action('id')
				->icon_action('delete')
				->url('materials/delete')
				->class('delete_link');
		}

		$grid->datasource($materials);
		
		$title = __('Material');

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $title;
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('List of all materials');
		$view->render(TRUE);
	}

	/**
	 * Show detail of material
	 * 
	 * @author Michal Kliment
	 * @param int $material_id
	 */
	public function show($material_id = null)
	{		
		if (!$this->acl_check_edit('Materials_Controller', 'material'))
			Controller::error(ACCESS);

		$material = new Material_Model($material_id);

		// record does not exist
		if(!$material->id)
		{
			Controller::error(RECORD);
		}

		$links = array();

		if ($this->acl_check_edit('Materials_Controller', 'material'))
		{
			$links[] = html::anchor(
				'materials/edit/' . $material->id,
				__('Edit material')
			);
		}
		
		if ($this->acl_check_delete('Materials_Controller', 'material'))
		{
 			$links[] = html::anchor(
				'materials/delete/' . $material->id,
				__('Delete material'),
				array('class' => 'delete_link')
			);
		}

		$breadcrumbs = breadcrumbs::add()
			->link('materials/show_all', 'Material')
			->text($material);

		$title = __('Detail of material') . ' ' . $material->name;
		
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('materials/show');
		$view->content->headline = $title;
		$view->content->material = $material;
		$view->content->links = $links;
		$view->render(TRUE);
	}

	/**
	 * Adds new material record
	 *
	 * @author Jakub Juračka
	 * 
	 */
	public function add()
	{		
		if (!$this->acl_check_new('Materials_Controller', 'material'))
			Controller::error(ACCESS);

		$units = array
		(
			NULL => '----- ' . __('Select unit') . ' -----'
		) + Material_Model::get_units();

		$form = new Forge();

		$form->group('Basic information');

		$form->input('name')
			->rules('required')
			->callback(array($this, 'valid_name'));

		$form->dropdown('units')
			->label('Default units')
			->options($units)
			->rules('required');

		$form->input('ean')
			->label('Default EAN');

		$form->input('serial_number')
			->label('Default serial number');

		$form->input('part_number')
			->label('Default part number');

		$form->input('unit_price')
			->label('Default unit price');

		$form->checkbox('is_default')
			->label('Default item');
		
		$form->submit('Save');
		
		if ($form->validate())
		{
			$material = new Material_Model();

			try
			{
				$material->transaction_start();

				$form_data = $form->as_array();
				
				$material->name = $form_data['name'];
				$material->default_units = $form_data['units'];
				$material->ean = $form_data['ean'];
				$material->serial_number = $form_data['serial_number'];
				$material->part_number = $form_data['part_number'];
				$material->default_unit_price = $form_data['unit_price'];
				$material->is_default = $form_data['is_default'] ? 1 : 0;

				$material->save_throwable();

				$material->transaction_commit();
				status::success(__('Item was successfully added.'));
				
				$this->redirect('materials/show', $material->id);
			}
			catch (Exception $e)
			{
				$material->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new material item', $e);

				$this->redirect('materials/show_all');
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link('materials/show_all', 'Material')
				->text('Add new');
			
			$view = new View('main');
			$view->title = __('Add new material');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new material');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits material record
	 * 
	 * @param int $material_id
	 *
	 * @author Jakub Juračka
	 * 
	 */
	public function edit($material_id = null)
	{		
		if (!$this->acl_check_edit('Materials_Controller', 'material'))
			Controller::error(ACCESS);

		$material = new Material_Model($material_id);

		// record does not exist
		if(!$material->id)
		{
			Controller::error(RECORD);
		}

		// for callback
		$this->_material_id = $material->id;

		$units = array
		(
			NULL => '----- ' . __('Select unit') . ' -----'
		) + Material_Model::get_units();

		$form = new Forge();

		$form->group('Basic information');

		$form->input('name')
			->value($material->name)
			->rules('required')
			->callback(array($this, 'valid_name'));

		$form->dropdown('units')
			->label('Default units')
			->selected($material->default_units)
			->options($units)
			->rules('required');

		$form->input('ean')
			->value($material->ean)
			->label('Default EAN');

		$form->checkbox('update_all_ean')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);

		$form->input('serial_number')
			->value($material->serial_number)
			->label('Default serial number');

		$form->checkbox('update_all_serial_numbers')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);

		$form->input('part_number')
			->value($material->part_number)
			->label('Default part number');

		$form->checkbox('update_all_part_numbers')
			->label('Update items')
			->help('update_work_report_items')
			->value(1);

		$form->input('unit_price')
			->value($material->default_unit_price)
			->label('Default unit price');

		$form->checkbox('is_default')
			->label(__('Default item'))
			->checked($material->is_default ? 1 : 0);
		
		$form->submit('Edit');

		
		if ($form->validate())
		{
			try
			{
				$form_data = $form->as_array();

				$material->transaction_start();

				$material->name = $form_data['name'];
				$material->default_units = $form_data['units'];
				$material->ean = $form_data['ean'];
				$material->serial_number = $form_data['serial_number'];
				$material->part_number = $form_data['part_number'];
				$material->default_unit_price = $form_data['unit_price'];
				$material->is_default = $form_data['is_default'] ? 1 : 0;

				$material->save_throwable();

				if($form_data['update_all_ean'] || $form_data['update_all_serial_numbers'] || $form_data['update_all_part_numbers'])
				{
					$rows = ORM::factory('job_report_material')->where('material_id', $material->id)->find_all();

					foreach($rows as $row)
					{
						$row->ean = $form_data['update_all_ean'] ? $material->ean : $row->ean;
						$row->serial_number = $form_data['update_all_serial_numbers'] ? $material->serial_number : $row->serial_number;
						$row->part_number = $form_data['update_all_part_numbers'] ? $material->part_number : $row->part_number;
						$row->save_throwable();
					}
				}

				$material->transaction_commit();
				status::success(__('Record was successfully edited.'));

				$this->redirect('materials/show', $material->id);
			}
			catch (Exception $e)
			{
				$material->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant edit material item', $e);
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link('materials/show_all', 'Material')
				->link('materials/show/' . $material->id, $material)
				->text('Edit');
			
			$view = new View('main');
			$view->title = __('Edit material');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Edit material') . ' ' . $material->name;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Removes material record
	 * 
	 * @param int $material_id
	 *
	 * @author Jakub Juračka
	 */
	public function delete($material_id = null)
	{		
		if (!$this->acl_check_delete('Materials_Controller', 'material'))
			Controller::error(ACCESS);

		$material = new Material_Model($material_id);

		// record does not exist
		if(!$material->id)
		{
			Controller::error(RECORD);
		}

		try
		{
			$material->transaction_start();

			if(count($material->job_report_materials))
			{
				throw new Exception(__('Material has assigned some work reports.'));
			}

			$material->delete_throwable();
			$material->transaction_commit();

			status::success('Record was successfully deleted.');
		}
		catch (Exception $e)
		{
			$material->transaction_rollback();
			Log::add_exception($e);
			status::error('Cannot delete material item', $e);
		}
		
		$this->redirect('show_all');
	}

	/**
	 * Validates material name.
	 * 
	 * @param object $input
	 */
	public function valid_name($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

        $value = text::trim($input->value);

		// Check, if material item already exits
		$exists = ORM::factory('material')->where('name', $value)->find();

		if ($exists->id && $this->_material_id != $exists->id)
		{
			$input->add_error('required', __('Material already exists.'));
		}
	}
}
