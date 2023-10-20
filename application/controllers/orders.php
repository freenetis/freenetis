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
 * Manages all orders in system
 * 
 * PHP8.1-tested
 * 
 * @author Michal Kliment
 * @package	Controller
 */
class Orders_Controller extends Controller
{
	/**
	 * Constructor, only test if finance is enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
	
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
	 * Show list of all orders
	 * 
	 * @author Michal Kliment
	 * @param type $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param type $page_word
	 * @param type $page
	 */
	public function show_all($limit_results = 50, $order_by = 'id',
			$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Orders_Controller', 'order'))
			Controller::error (ACCESS);
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array ('id', 'name', 'state');
		
		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$filter_form = self::create_filter_form();
		
		$order_model = new Order_Model();
		
		$total_orders = $order_model->count_all_orders($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_orders)
			$sql_offset = 0;
		
		$orders = $order_model->get_all_orders(
			$sql_offset,
			$limit_results,
			$order_by,
			$order_by_direction,
			$filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/orders/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;
		
		$grid = new Grid(NULL, '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min' 				=> 40,
			'selector_max_multiplier'   => 25,
			'base_url'					=> $path,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_orders) ? $total_orders : 0,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Orders_Controller', 'order'))
		{
			$grid->add_new_button('orders/add', 'Add new order');
		}
		
		$grid->order_field('id')
			->label('ID')
			->class('center');
		
		$grid->order_field('name');
		
		$grid->order_callback_field('state')
			->callback('order_state_field');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('orders/show');
		
		// access control
		if ($this->acl_check_edit('Orders_Controller', 'order'))
		{
			$actions->add_action()
				->icon_action('edit')
				->url('orders/edit');
		}
		
		// access control
		if ($this->acl_check_delete('Orders_Controller', 'order'))
		{
			$actions->add_action()
				->icon_action('delete')
				->url('orders/delete')
				->class('delete_link');
		}
		
		$grid->datasource($orders);
		
		$title = __('List of all orders');
		
		$view = new View('main');
		$view->breadcrumbs = __('Orders');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Show detail of order
	 * 
	 * @author Michal Kliment
	 * @param type $order_id ID of order to show
	 */
	public function show($order_id = NULL)
	{
		// access control
		if (!$this->acl_check_view('Orders_Controller', 'order'))
			Controller::error (ACCESS);
		
		$order = new Order_Model($order_id);
		
		// record doesn't exist
		if (!$order->id)
			Controller::error(RECORD);
		
		$title = __('Detail of order');
		
		$breadcrumbs = breadcrumbs::add()
				->link('orders/show_all', 'Orders', $this->acl_check_view(
					'Orders_Controller', 'order'
				))
				->disable_translation()
				->text('ID '.$order->id.' - '.$order->name);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('orders/show');
		$view->content->headline = $title;
		$view->content->order = $order;
		$view->render(TRUE);
	}
	
	/**
	 * Add new order
	 * 
	 * @author Michal Kliment
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Orders_Controller', 'order'))
			Controller::error (ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('name')
			->rules('required');
		
		$states = array
		(
			NULL => '----- ' . __('select state') . ' -----'
		) + Order_Model::get_states();
		
		$form->dropdown('state')
			->options($states)
			->rules('required');
		
		$form->textarea('comment');
		
		$form->group('External IDs');
		
		foreach (External_id_Model::get_types(External_id_Model::GROUP_FINANCE) as $external_id_type => $external_id_type_label)
		{
			$form->input('external_ids['.$external_id_type.']')
				->label($external_id_type_label);
		}
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$order = new Order_Model();
			
			try
			{			
				$order->transaction_start();
				
				$order->name = $form_data['name'];
				$order->state = $form_data['state'];
				$order->comment = $form_data['comment'];
				$order->save_throwable();

				foreach ((array) $_POST['external_ids'] as $external_id_type => $external_id_value)
				{
					$external_id_value = text::trim($external_id_value);

					if ($external_id_value == "")
						continue;
					
					$external_id = External_id_Model::insert(
						$external_id_type,
						$external_id_value
					);

					$order->add($external_id);

					$order->save_throwable();
				}
				
				$order->transaction_commit();
				status::success('Order has been successfully added');
				
				$this->redirect('show', $order->id);
			}
			catch (Exception $e)
			{
				$order->transaction_rollback();
				status::error('Error - Cannot add order');
				
				$this->redirect('show_all');
			}
		}
		else
		{
			$title = __('Add new order');
			
			$breadcrumbs = breadcrumbs::add()
				->link('orders/show_all', 'Orders', $this->acl_check_view('Orders_Controller', 'order'))
				->text($title);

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
	 * Edit order
	 * 
	 * @author Michal Kliment
	 * @param type $order_id ID of order to edit
	 */
	public function edit($order_id = NULL)
	{
		// bad paramater
		if (!$order_id)
			Controller::warning (PARAMETER);
		
		$order = new Order_Model($order_id);
		
		// record doesn't exist
		if (!$order->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Orders_Controller', 'order'))
			Controller::error (ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('name')
			->rules('required')
			->value($order->name);
		
		$states = array
		(
			NULL => '----- ' . __('select state') . ' -----'
		) + Order_Model::get_states();
		
		$form->dropdown('state')
			->options($states)
			->rules('required')
			->selected($order->state);
		
		$form->textarea('comment')
			->value($order->comment);
		
		$form->group('External ID');
		
		$external_ids = array();
		foreach ($order->external_ids as $external_id)
		{
			$external_ids[$external_id->type] = $external_id->value;
		}
		
		foreach (External_id_Model::get_types(External_id_Model::GROUP_FINANCE) as $external_id_type => $external_id_type_label)
		{
			$value = (array_key_exists($external_id_type, $external_ids)) ? $external_ids[$external_id_type] : '';
			
			$form->input('external_ids['.$external_id_type.']')
				->label($external_id_type_label)
				->value($value);
		}
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$order->transaction_start();
				
				$order->name = $form_data['name'];
				$order->state = $form_data['state'];
				$order->comment = $form_data['comment'];
				$order->save_throwable();
				
				// first delete old external IDs
				foreach ($order->external_ids as $external_id)
				{
					$order->remove($external_id);
					
					$external_id->delete_throwable();
				}
				
				$order->save_throwable();
				
				foreach ((array) $_POST['external_ids'] as $external_id_type => $external_id_value)
				{
					$external_id_value = text::trim($external_id_value);

					if ($external_id_value == "")
						continue;
					
					$external_id = External_id_Model::insert(
						$external_id_type,
						$external_id_value
					);

					$order->add($external_id);

					$order->save_throwable();
				}
				
				$order->transaction_commit();
				status::success('Order has been successfully updated');
			} 
			catch (Exception $e)
			{
				$order->transaction_rollback();
				status::error('Error - Cannot update order');
			}
		
			$this->redirect('show', $order->id);
		}
		
		$title = __('Edit order');
		
		$breadcrumbs = breadcrumbs::add()
				->link('orders/show_all', 'Orders', $this->acl_check_view(
					'Orders_Controller', 'order'
				))
				->disable_translation()
				->link('orders/show/'.$order->id,
					'ID '.$order->id.' - '.$order->name,
					$this->acl_check_view('Orders_Controller', 'order'))
				->enable_translation()
				->text($title);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Delete order
	 * 
	 * @author Michal Kliment
	 * @param type $order_id ID of order to delete
	 */
	public function delete($order_id = NULL)
	{
		// bad paramater
		if (!$order_id)
			Controller::warning (PARAMETER);
		
		$order = new Order_Model($order_id);
		
		// record doesn't exist
		if (!$order->id)
			Controller::error(RECORD);
		
		try
		{
			$order->transaction_start();
			
			foreach ($order->external_ids as $external_id)
			{
				$order->remove($external_id);
				
				$external_id->delete_throwable();
			}
			
			$order->save_throwable();
			
			$order->delete_throwable();
			
			$order->transaction_commit();
			status::success('Order has been successfully deleted');
		}
		catch (Exception $e)
		{
			$order->transaction_rollback();
			status::error('Error - Cannot delete order');
		}
		
		$this->redirect('show_all');
	}
	
	/**
	 * Generate filter form for order
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('name');
		
		$filter_form->add('state')
			->type('select')
			->values(Order_Model::get_states());
		
		$filter_form->add('comment');
		
		return $filter_form;
	}
}

