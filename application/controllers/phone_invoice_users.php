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
 * Controller performs actions over users from phone invoices.
 * 
 * @package Controller
 * @author Michal Kliment
 */
class Phone_invoice_users_Controller extends Controller
{
	/**
	 * Only check whether are phone invoices enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{
		parent::__construct();
		
	    // phone invoices are not enabled, quit
	    if (!Settings::get('phone_invoices_enabled'))
			Controller::error(ACCESS);
	}
	
	/**
	 * Shows list of all users from given phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_by_phone_invoice (
		$phone_invoice_id = NULL,
		$limit_results = 50,
		$order_by = 'phone_number',
		$order_by_direction = 'ASC',
		$page_word = 'page',
		$page = 1
	)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view(
			'Phone_invoice_users_Controller',
			'phone_invoice_users'
		))
		{
			Controller::error (ACCESS);
		}
		
		$filter_form = self::create_filter_form();
		
		$filter_sql = $filter_form->as_sql();
		
		$phone_invoice_user_model = new Phone_invoice_user_Model();
		
		$total_phone_invoice_users = $phone_invoice_user_model
			->count_all_phone_invoice_users_by_phone_invoice(
				$phone_invoice->id,
				$filter_sql
			);
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_phone_invoice_users)
			$sql_offset = 0;
		
		$phone_invoice_users = $phone_invoice_user_model
			->get_all_phone_invoice_users_by_phone_invoice(
				$phone_invoice->id,
				$sql_offset,
				$limit_results,
				$order_by,
				$order_by_direction,
				$filter_sql
			);
		
		$grid = new Grid(NULL, '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang')
				. "/phone_invoice_users/show_by_phone_invoice/"
				. $phone_invoice->id . "/"
				. $limit_results . "/"
				. $order_by . "/"
				. $order_by_direction . "/"
				. $page_word. "/"
				. $page,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_phone_invoice_users,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $phone_invoice->id . '/',
			'url_array_ofset'			=> 1,
			'filter'					=> $filter_form
		));
		
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_callback_field('type')
			->callback('phone_group_type_field');
		
		$grid->order_callback_field('phone_group_name')
			->callback('phone_group_field')
			->label('Phone group');
		
		$grid->order_field('phone_number');
		
		$grid->order_callback_field('price')
			->label('price out of tax')
			->callback('money');
		
		$grid->order_callback_field('vat')
			->label('vat')
			->callback('money');
		
		$grid->order_callback_field('price_vat')
			->label('price vat')
			->callback('money');
		
		$grid->order_callback_field('user_name')
			->callback('user_field')
			->label('User');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view(
			'Phone_invoice_users_Controller',
			'phone_invoice_users'
		))
		{
			$actions->add_action()
				->icon_action('show')
				->url('phone_invoice_users/show');
		}
		
		// access control
		if ($this->acl_check_edit(
			'Phone_invoice_users_Controller',
			'phone_invoice_users'
		))
		{
			$actions->add_conditional_action()
				->condition('is_not_locked')
				->icon_action('edit')
				->url('phone_invoice_users/edit');
		}
		
		$grid->datasource($phone_invoice_users);
		
		$title = __('Detailed list of all numbers');
		
		$breadcrumbs = breadcrumbs::add()
			->link(
				'phone_invoices/show_all',
				'Phone invoices',
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			)
			->link(
				'phone_invoices/show/' . $phone_invoice->id,
				$phone_invoice,
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			)
			->text('List of numbers');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of user from phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_user_id
	 */
	public function show (
		$phone_invoice_user_id = NULL,
		$limit_results = 50,
		$order_by = 'datetime',
		$order_by_direction = 'ASC',
		$page_word = 'page',
		$page = 1
	)
	{
		// bad parameter
		if (!$phone_invoice_user_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice_user = new Phone_invoice_user_Model(
			$phone_invoice_user_id
		);
		
		// record doesn't exist
		if (!$phone_invoice_user->id)
			Controller::error (RECORD);
		
		// get owner of phone number
		$user = $phone_invoice_user->contact->users->current();
		$member_id = $user ? $user->member_id : NULL;
		
		// access control
		if (!$this->acl_check_view(
				'Phone_invoice_users_Controller',
				'phone_invoice_users',
				$member_id
			) && !$this->acl_check_view(
				'Phone_invoice_users_Controller',
				'phone_invoice_users',
				$phone_invoice_user->phone_group->member_id
			))
		{
			Controller::error (ACCESS);
		}
		
		$private_total_prices = $phone_invoice_user->get_total_prices(TRUE);
		
		$private_sums = $phone_invoice_user->get_items_sums(TRUE);
		
		$company_total_prices = $phone_invoice_user->get_total_prices(FALSE);
		
		$company_sums = $phone_invoice_user->get_items_sums(FALSE);
		
		$filter_form = new Filter_form();
		
		$filter_form->add('type')
			->type('select')
			->values(Phone_invoice_user_item_Model::get_types());
		
		$filter_form->add('number')
			->label('Counterparty number')
			->callback(
				'json/phone_invoice_user_item/'.$phone_invoice_user_id.'/number'
			);
		
		$filter_form->add('price')
			->type('number')
			->label('Price out of tax');
		
		$filter_form->add('vat')
			->type('number')
			->label('Vat');
		
		$filter_form->add('price_vat')
			->type('number')
			->label('Price vat');
		
		$filter_form->add('vat_rate_id')
			->type('select')
			->values(ORM::factory('vat_rate')->select_list())
			->label('Vat rate');
		
		$filter_form->add('datetime')
			->type('date')
			->label('Date and time');
		
		$filter_form->add('description')
			->callback(
				'json/phone_invoice_user_item/'
					. $phone_invoice_user_id . '/description'
			);
		
		$filter_form->add('length');
		
		$filter_form->add('transfered')
			->type('number');
		
		$filter_form->add('period')
			->callback(
				'json/phone_invoice_user_item/'.$phone_invoice_user_id.'/period'
			);
		
		$filter_form->add('apn')
			->callback(
				'json/phone_invoice_user_item/'.$phone_invoice_user_id.'/apn'
			);
		
		$filter_form->add('roaming_zone')
			->callback(
				'json/phone_invoice_user_item/'
					. $phone_invoice_user_id . '/roaming_zone'
			);
		
		$filter_sql = $filter_form->as_sql();
		
		$phone_invoice_user_item_model = new Phone_invoice_user_item_Model();
		
		$total_phone_invoice_user_items = $phone_invoice_user_item_model
			->count_all_phone_invoice_user_items_by_phone_invoice_user(
				$phone_invoice_user->id,
				$filter_sql
		);
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_phone_invoice_user_items)
			$sql_offset = 0;
		
		$phone_invoice_user_items = $phone_invoice_user_item_model
			->get_all_phone_invoice_user_items_by_phone_invoice_user(
				$phone_invoice_user->id,
				$sql_offset,
				$limit_results,
				$order_by,
				$order_by_direction,
				$filter_sql
		);
		
		$grid = new Grid(NULL, __('Detailed list of all items'), array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang')
				. "/phone_invoice_users/show/"
				. $phone_invoice_user->id . "/"
				. $limit_results . "/"
				. $order_by . "/"
				. $order_by_direction . "/"
				. $page_word. "/"
				. $page,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_phone_invoice_user_items,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $phone_invoice_user->id . '/',
			'url_array_ofset'			=> 1,
			'filter'					=> $filter_form
		));
		
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_callback_field('type')
			->callback('phone_invoice_user_item_type');
		
		$grid->order_field('description');
		
		$grid->order_field('number')
			->label('Counterparty number');
		
		$grid->order_field('price')
			->label('Price out of tax')
			->callback('money');
		
		$grid->order_field('vat')
			->label('Vat')
			->callback('money');
		
		$grid->order_field('price_vat')
			->label('Price vat')
			->callback('money');
		
		$grid->order_field('datetime')
			->label('Date and time');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) || $this->acl_check_view(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user->phone_group->member_id
		))
		{
			$actions->add_action()
				->icon_action('show')
				->url('phone_invoice_user_items/show');
		}
		
		// access control
		if ($this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) || $this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user->phone_group->member_id
		))
		{
			$actions->add_conditional_action()
				->condition('is_not_locked')
				->icon_action('edit')
				->url('phone_invoice_user_items/edit');
		}
		
		$grid->datasource($phone_invoice_user_items);
		
		$breadcrumbs = breadcrumbs::add()
			->link(
				'phone_invoices/show_all',
				'Phone invoices',
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			)
			->link(
				'phone_invoices/show/' . $phone_invoice_user->phone_invoice_id,
				$phone_invoice_user->phone_invoice,
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			);
		
		$breadcrumbs
			->link(
				'phone_invoice_users/show_by_phone_invoice/'
					. $phone_invoice_user->phone_invoice_id,
				'List of numbers',
				$this->acl_check_view(
					'Phone_invoice_users_Controller',
					'phone_invoice_users'
				)
			)
			->text($phone_invoice_user);
		
		if ($phone_invoice_user->contact_id)
		{
			$title = __('Detail of number from phone invoice');
		}
		else
		{
			$title = __('Unassigned pays from phone invoice');
		}
		
		$links = array();
		
		// is editable?
		if (($this->acl_check_edit(
			'Phone_invoice_users_Controller',
			'phone_invoice_users',
			$member_id
		) || $this->acl_check_edit(
			'Phone_invoice_users_Controller',
			'phone_invoice_users',
			$phone_invoice_user->phone_group->member_id
		)) && $phone_invoice_user->is_editable())
		{
			$links[] = html::anchor(
				'phone_invoice_users/edit/' . $phone_invoice_user_id,
				__('Edit')
			);
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('phone_invoice_users/show');
		$view->content->headline = $title;
		$view->content->phone_invoice_user = $phone_invoice_user;
		$view->content->private_total_prices = $private_total_prices;
		$view->content->private_total_sum = arr::sum($private_total_prices);
		$view->content->private_sums = $private_sums;
		$view->content->company_total_prices = $company_total_prices;
		$view->content->company_total_sum = arr::sum($company_total_prices);
		$view->content->company_sums = $company_sums;
		$view->content->currency = __(Settings::get('currency'));
		$view->content->links = $links;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Edits user from phone invoice
	 * 
	 * @author Michal Kliment
	 * @param type $phone_invoice_user_id
	 */
	public function edit($phone_invoice_user_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_user_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice_user = new Phone_invoice_user_Model(
			$phone_invoice_user_id
		);
		
		// record doesn't exist
		if (!$phone_invoice_user->id)
			Controller::error (RECORD);
		
		// get owner of phone number
		$user = $phone_invoice_user->contact->users->current();
		$member_id = $user ? $user->member_id : NULL;
		
		// access control
		if (!$this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) && !$this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user->phone_group->member_id
		))
		{
			Controller::error (ACCESS);
		}
		
		// read only
		if (!$phone_invoice_user->is_editable())
			Controller::error (READ_ONLY);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$phone_groups = array
		(
			NULL => '----- ' . __('Select phone group') . ' -----'
		) + ORM::factory('phone_group')->select_member_list();
		
		$form->dropdown('phone_group_id')
			->options($phone_groups)
			->selected($phone_invoice_user->phone_group_id)	
			->rules('required')
			->label('Phone group')
			->filter_button('phone_groups');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			
		}
		else
		{
			$title = __('Edit number from phone invoice');

			$breadcrumbs = breadcrumbs::add()
				->link(
					'phone_invoices/show_all',
					'Phone invoices',
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_invoices'
					)
				)
				->link(
					'phone_invoices/show/'
						. $phone_invoice_user->phone_invoice_id,
					$phone_invoice_user->phone_invoice,
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_invoices'
					)
				)
				->link(
					'phone_invoice_users/show_by_phone_invoice/'
						. $phone_invoice_user->phone_invoice_id,
					'List of numbers',
					$this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users'
					)
				)
				->link(
					'phone_invoice_users/show/'.$phone_invoice_user_id,
					$phone_invoice_user,
					$this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users',
						$member_id
					) || $this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users',
						$phone_invoice_user->phone_group->member_id
					)
				)
				->text('Edit');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	public function lock($phone_invoice_user_id = NULL)
	{
	}
	
	public function unlock($phone_invoice_user_id = NULL)
	{
	}
	
	public function filter($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Phone_invoice_users_Controller', 'phone_invoice_users'))
			Controller::error (ACCESS);
		
		$filter_form = self::create_filter_form();
		
		if (!$filter_form->is_first_load())
		{
			$filter_sql = $filter_form->as_sql();
			
			$phone_invoice_users = ORM::factory('phone_invoice_user')
				->get_all_phone_invoice_users_by_phone_invoice(
					$phone_invoice_id,
					NULL,
					NULL,
					'phone_number',
					'asc',
					$filter_sql
			);
			
			$data = array();
			
			foreach ($phone_invoice_users as $phone_invoice_user)
			{
				if ($phone_invoice_user->phone_number)
				{
					$str = $phone_invoice_user->phone_number;

					if ($phone_invoice_user->user_name)
						$str .= ' (' . $phone_invoice_user->user_name . ')';
				}
				else
					$str = __('Unassigned pays');
				
				$data[] = array
				(
					'id' => $phone_invoice_user->id,
					'name' => $str
				);
			}
			
			die(json_encode($data));
		}
		else
		{
			$title = __('Filter numbers from phone invoice');
			
			$view = new View('main');
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $filter_form;
			$view->render(TRUE);
		}
	}
	
	public static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('type')
			->type('select')
			->values(Phone_group_Model::get_types());
		
		$filter_form->add('phone_group_name')
			->callback('json/phone_group_name')
			->label('Phone group');
		
		$filter_form->add('phone_number');
		
		$filter_form->add('price')
			->type('number')
			->label('Price out of tax');
		
		$filter_form->add('vat')
			->type('number')
			->label('Vat');
		
		$filter_form->add('price_vat')
			->type('number')
			->label('Price vat');
		
		$filter_form->add('user_name')
			->callback('json/user_fullname')
			->label('User');
		
		return $filter_form;
	}
}
