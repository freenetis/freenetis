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
 * Controller handles fee groups in system.
 * Fee is payment, which can be single-shot (payed just once) or regular (payed
 * after some time interval periodicly).
 * 
 * @package	Controller
 */
class Fee_groups_Controller extends Controller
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
	
	private $fee_group_id = NULL;

	/**
	 * Default function for Fee_groups.
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		url::redirect(url_lang::base() . 'fee_groups/show_all');
	}

	/**
	 * Shows all fee groups table.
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
		// check if logged user have access right to view all fee groups
		if (!$this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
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

		$fee_group_model = new Fee_group_Model();
		
		$total_fee_groups = $fee_group_model->count_all_fee_groups($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_fee_groups)
			$sql_offset = 0;
		
		$fee_groups = $fee_group_model->get_all_fee_groups(
			$sql_offset, $limit_results, $order_by, $order_by_direction,
			$filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/fee_groups/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;

		// create grid
		$grid = new Grid('fee groups', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_fee_groups,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));

		// add button for new translation
		// check if logged user have access right to add new translation
		if ($this->acl_check_new('Fee_groups_Controller', 'fee_groups'))
		{
			$grid->add_new_button('fee_groups/add', __('Add new fee group'));
		}

		// set grid fields
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_field('name');
		
		$grid->order_link_field('cto_connection_type_id')
			->link('cto_connection_types/show', 'cto_connection_type_name')
			->label('Connection types according to cto');
		
		$actions = $grid->grouped_action_field();
		
		// check if logged user have access right to show this enum types
		if ($this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action()
				->icon_action('show')
				->url('fee_groups/show');
		}

		// check if logged user have access right to edit this enum types
		if ($this->acl_check_edit('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action()
				->icon_action('edit')
				->url('fee_groups/edit');
		}

		// check if logged user have access right to delete this enum_types
		if ($this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action()
				->icon_action('delete')
				->url('fee_groups/delete')
				->class('delete_link');
		}

		$grid->datasource($fee_groups);
		
		$title = __('Fee groups');

		// create view for this template
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $title;
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $title;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of fee group
	 * 
	 * @author Michal Kliment
	 * @param integer $fee_group_id
	 */
	public function show($fee_group_id = NULL, $limit_results = 200, $order_by = 'town', $order_by_direction = 'ASC', $page_word = null, $page = 1)
	{
		// bad parameter
		if (!$fee_group_id)
			Controller::warning (ACCESS);
		
		$fee_group = new Fee_group_Model($fee_group_id);
		
		// record doesn't exist
		if (!$fee_group->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
			Controller::error (ACCESS);
			
		$fees = $fee_group->get_all_fees();
		
		$fees_grid = new Grid(NULL, '', array
		(
			'use_paginator' => FALSE,
			'use_selector' => FALSE
		));
		
		// set grid fields
		$fees_grid->field('id')
			->label('ID');

		$fees_grid->callback_field('enabled')
			->callback('enabled_field', 'fees/toggle/')
			->class('center')
			->label('State');
		
		$fees_grid->callback_field('name')
			->callback(array('Fees_Controller', 'name_field'));
		
		$fees_grid->field('type');
		
		$fees_grid->callback_field('default_amount')
			->callback('callback::money', 'print_zero');
		
		$fees_grid->link_field('speed_class_id')
			->link('speed_classes/show', 'speed_class_name')
			->label('Speed class');
		
		$actions = $fees_grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->url('fees/show')
				->label('Show fee');
		}
		
		// access control
		if ($this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->url('fee_groups/remove_fee/'.$fee_group_id)
				->label('Remove fee from this fee group')
				->class('delete_link');
		}
		
		$fees_grid->datasource($fees);
		
		$filter_form = Address_points_Controller::create_filter_form();

		$total_address_points = $fee_group->address_points->count($filter_form);
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_address_points)
			$sql_offset = 0;

		$address_points = $fee_group->get_all_address_points(
			$order_by, $order_by_direction,
			$sql_offset, (int) $limit_results,
			$filter_form
		);

		// it creates grid to view all address points
		$address_points_grid = new Grid('address_points', '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 10,
			'base_url'					=> Config::get('lang').'/fee_groups/show/'.
											$fee_group_id.'/'.$limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_address_points,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $fee_group_id.'/',
			'url_array_ofset'			=> 1,
			'filter'					=> $filter_form
		));

		$address_points_grid->order_field('id')
			->label('ID');

		$address_points_grid->order_field('adm_code')
			->label('ADM code');

		$address_points_grid->order_field('name');

		$address_points_grid->order_field('country_name')
			->label('Country');

		$address_points_grid->order_field('street');

		$address_points_grid->order_field('street_number');

		$address_points_grid->order_field('town');

		$address_points_grid->order_field('quarter');

		$address_points_grid->order_field('zip_code');

		$address_points_grid->order_callback_field('gps')
			->callback('callback::gps_field');

		$actions = $address_points_grid->grouped_action_field();

		if ($this->acl_check_view('Address_points_Controller', 'address_point'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->url('address_points/show');
		}

		if ($this->acl_check_edit('Address_points_Controller', 'address_point'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('address_points/edit');
		}

		if ($this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('fees_groups/remove_address_points/')
					->class('delete_link');
		}

		$address_points_grid->datasource($address_points);
		
		$title = __('Show detail of fee group');
		
		$breadcrumbs = breadcrumbs::add()
			->link(
				'fee_groups/show_all',
				'Fee groups',
				$this->acl_check_view('Fee_groups_Controller', 'fee_groups')
			)
			->text($fee_group);
		
		$links = array();
		
		if ($this->acl_check_edit('Fee_groups_Controller', 'fee_groups'))
		{
			$links[] = html::anchor('fee_groups/edit/'.$fee_group->id, __('Edit'));
		}
		
		if ($this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
		{
			$links[] = html::anchor('fee_groups/delete/'.$fee_group->id, __('Delete'),
			array
			(
				'class' => 'delete_link'
			));
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->action_logs = action_logs::object_last_modif($fee_group, $fee_group_id);
		$view->title = $title;
		$view->content = new View('fee_groups/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->fee_group = $fee_group;
		$view->content->fees_grid = $fees_grid;
		$view->content->address_points_grid = $address_points_grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds fee group
	 * 
	 * @author Michal Kliment
	 * @param integer $fee_group_id
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Fee_groups_Controller', 'fee_groups'))
			Controller::error(ACCESS);
		
		$cto_connection_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('cto_connection_type')
			->where('enabled', TRUE)
			->select_list('id', 'short_name');
		
		$internet_fees = ORM::factory('fee')->select_list_enabled(
			'name',
			TRUE,
			explode(';', Settings::get('fee_types_internet'))
		);
		
		$address_points = ORM::factory('address_point')
			->select_list_with_adm();

		$form = new Forge();
		
		$form->group('Basic information');
		
		$form->input('name')
			->label('Name')
			->rules('required')
			->style('width: 500px');
			
		$form->dropdown('cto_connection_type_id')
			->label('Connection type according to CTO')
			->class('combobox')
			->options($cto_connection_types)
			->rules('required');
		
		$form->dropdown('fees[]')
			->label('Fees')
			->options($internet_fees)
			->multiple('multiple')
			->size(30)
			->callback(array($this, 'valid_fees'));
			
		$form->dropdown('address_points[]')
			->label('Address points')
			->options($address_points)
			->multiple('multiple')
			->size(30);
		
		$form->submit('Add');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$fee_group = new Fee_group_Model();
			
			try
			{
				$fee_group->transaction_start();
				
				$fee_group->name = $form_data["name"];
				$fee_group->cto_connection_type_id = $form_data["cto_connection_type_id"];
				$fee_group->save_throwable();
				
				if ($form_data["address_points"])
				{
					foreach ($form_data["address_points"] as $address_point_id)
					{
						$address_point = new Address_point_Model($address_point_id);
						$address_point->fee_group_id = $fee_group->id;
						$address_point->save_throwable();
					}
				}
				
				if ($form_data["fees"])
				{
					foreach ($form_data["fees"] as $fee_id)
					{
						$fee = new Fee_Model($fee_id);
						$fee_group->add($fee);
					}
				}
				
				$fee_group->save_throwable();
				
				$fee_group->transaction_commit();
				
				status::success('Fee group has been successfully added.');
			}
			catch (Exception $e)
			{
				$fee_group->transaction_rollback();
				status::error('Error - cant add fee group.');
				Log::add_exception($e);
			}
			
			$this->redirect('fee_groups/show/', $fee_group->id);
		}
		else
		{
			$headline = __('Add fee group');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
				->link('fee_groups/show_all', 'Fee groups',
						$this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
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
	 * Edits fee group
	 * 
	 * @author Michal Kliment
	 * @param integer $fee_group_id
	 */
	public function edit($fee_group_id = NULL)
	{
		if (!$fee_group_id)
			Controller::warning(PARAMETER);
		
		// access control
		if (!$this->acl_check_edit('Fee_groups_Controller', 'fee_groups'))
			Controller::error(ACCESS);

		$fee_group = new Fee_group_Model($fee_group_id);
		
		$cto_connection_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('cto_connection_type')
			->where('enabled', TRUE)
			->select_list('id', 'short_name');
		
		$internet_fees = ORM::factory('fee')->select_list_enabled(
			'name',
			TRUE,
			explode(';', Settings::get('fee_types_internet'))
		);
		
		$address_points = ORM::factory('address_point')
			->select_list_with_adm();
			
		$fee_group_address_points = $fee_group->address_points->select_list('id', 'id');

		$form = new Forge();
		
		$form->group('Basic information');
		
		$form->input('name')
			->label('Name')
			->rules('required')
			->value($fee_group->name)
			->style('width: 500px');
			
		$form->dropdown('cto_connection_type_id')
			->label('Connection type according to CTO')
			->class('combobox')
			->options($cto_connection_types)
			->selected($fee_group->cto_connection_type_id)
			->rules('required');
		
		$form->dropdown('fees[]')
			->label('Fees')
			->options($internet_fees)
			->selected($fee_group->fees->select_list('id', 'id'))
			->multiple('multiple')
			->size(30)
			->callback(array($this, 'valid_fees'));
			
		$form->dropdown('address_points[]')
			->label('Address points')
			->options($address_points)
			->selected($fee_group_address_points)
			->multiple('multiple')
			->size(30);
		
		$form->submit('Edit');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$fee_group->transaction_start();
				
				$fee_group->name = $form_data["name"];
				$fee_group->cto_connection_type_id = $form_data["cto_connection_type_id"];
				
				foreach ($fee_group->fees as $fee)
					$fee_group->remove($fee);
					
				$remove = array_diff(
					$fee_group_address_points,
					$form_data["address_points"] ? $form_data["address_points"] : array()
				);

				$add = array_diff(
					$form_data["address_points"] ? $form_data["address_points"] : array(),
					$fee_group_address_points
				);
				
				$total = array_merge(array_values($remove), array_values($add));
				
				foreach ($total as $address_point_id)
				{
					$address_point = new Address_point_Model($address_point_id);
					$address_point->fee_group_id = in_array($address_point_id, $add) ? $fee_group->id : NULL;
					$address_point->save_throwable();
				}
				
				if ($form_data["fees"])
				{
					foreach ($form_data["fees"] as $fee_id)
					{
						$fee = new Fee_Model($fee_id);
						$fee_group->add($fee);
					}
				}
				
				$fee_group->save_throwable();
				
				$fee_group->transaction_commit();
				
				status::success('Fee group has been successfully updated.');
			}
			catch (Exception $e)
			{
				$fee_group->transaction_rollback();
				status::error('Error - cant edit fee group.');
				Log::add_exception($e);
			}
			
			$this->redirect('fee_groups/show/', $fee_group->id);
		}
		else
		{
			$headline = __('Edit fee group');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
					->link('fee_groups/show_all', 'Fee_groups',
							$this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
					->link('fee_groups/show/'.$fee_group->id, $fee_group,
							$this->acl_check_view('Fee_groups_Controller', 'fee_groups'))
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
	 * @param ineteger $fee_group_id
	 */
	public function delete($fee_group_id = NULL)
	{
		// wrong parameter
		if (!$fee_group_id || !is_numeric($fee_group_id))
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
			Controller::error(ACCESS);

		$fee = new Fee_Model($fee_group_id);

		// fee doesn't exist
		if (!$fee_group->id)
			Controller::error(RECORD);

		// item is read only
		if ($fee_group->readonly)
			Controller::error(READONLY);

		// fee is used on some tariffs
		if ($fee_group->members_fee_groups->count())
		{
			status::warning('Fee is used in some tariffs');
			url::redirect(url_lang::base() . 'fee_groups/show_all');
		}

		// success
		if ($fee_group->delete())
		{
			status::success('Fee has been successfully deleted');
		}

		url::redirect(url_lang::base() . 'fee_groups/show_all');
	}
	
	/**
	* Removes fee from a fee group.
	* 
	* @author Michal Kliment 
	* @param integer $fee_group_id ID of fee group to remove fee from
	* @param integer $fee_id ID of fee to remove
	*/
	public function remove_fee($fee_group_id = NULL, $fee_id = NULL)
	{
		// wrong parameter
		if (!$fee_group_id || !$fee_id)
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Fee_groups_Controller', 'fee_groups'))
			Controller::error(ACCESS);

		$fee_group = new Fee_group_Model($fee_group_id);

		// fee group doesn't exist
		if (!$fee_group->id)
			Controller::error(RECORD);
		
		$fee = new Fee_Model($fee_id);
		
		// fee group doesn't exist
		if (!$fee->id)
			Controller::error(RECORD);
			
		try
		{
			$fee_group->transaction_start();
			
			$fee_group->remove($fee);
			$fee_group->save_throwable();
			
			$fee_group->transaction_commit();
			
			status::success('Fee has been successfully removed from this group');
		}
		catch (Exception $e)
		{
			$fee_group->transaction_rollback();
			status::error('Error - cannot remove fee from this group.');
			Log::add_exception($e);
		}

		url::redirect(url_lang::base() . 'fee_groups/show/' . $fee_group_id);
	}
	
	/**
	* Validates that all selected fees have the same connection type as the fee group.
	* Called as a form validation callback.
	*
	* @author Michal Kliment
	* @param object $input The form input object containing the fees to validate
	*/
	public function valid_fees ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fees = (array) $this->input->post('fees');
		$cto_connection_type_id = (int) $this->input->post('cto_connection_type_id');
		
		foreach ($fees as $fee_id)
		{
			$fee = new Fee_Model($fee_id);
			
			if ($fee->cto_connection_type_id != $cto_connection_type_id)
			{
				$input->add_error('required', __('All fees have to have same connection type as fee group.'));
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
	 * Returns filter form for fee groups
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	private static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('name')
			->callback('json/fee_group_name');
			
		$filter_form->add('cto_connection_type_id')
			->type('select')
			->values(
				ORM::factory('cto_connection_type')
					->where('enabled', TRUE)
					->select_list('id', 'short_name')
				)
			->label('Connection type according to CTO');
		
		return $filter_form;
	}

}
