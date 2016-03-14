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
 * Controller performs actions over items of users from phone invoices.
 * 
 * @package Controller
 * @author Michal Kliment
 */
class Phone_invoice_user_items_Controller extends Controller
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
	 * Shows list of all items of given phone invoice user
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_user_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_by_phone_invoice_user (
		$phone_invoice_user_id = NULL,
		$limit_results = 50,
		$order_by = 'datetime',
		$order_by_direction = 'ASC',
		$page_word = 'page',
		$page = 1)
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
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) && !$this->acl_check_view(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user->phone_group->member_id
		))
		{
			Controller::error (ACCESS);
		}
		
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
		
		$grid = new Grid(NULL, '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang')
				. "/phone_invoice_user_items/show_by_phone_invoice_user/"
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
				'phone_invoice_users/show/' . $phone_invoice_user->id,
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
			->text('List of items');
		
		if ($phone_invoice_user->contact_id)
		{
			$title = __('List of all items of phone number');
		}
		else
		{
			$title = __('List of all unassigned items');
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of item of phone invoice user
	 * 
	 * @author Michal Kliment
	 * @param type $phone_invoice_user_item_id
	 */
	public function show($phone_invoice_user_item_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_user_item_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice_user_item = new Phone_invoice_user_item_Model(
			$phone_invoice_user_item_id
		);
		
		// record doesn't exist
		if (!$phone_invoice_user_item->id)
			Controller::error (RECORD);
		
		// get owner of phone number
		$user = $phone_invoice_user_item
			->phone_invoice_user->contact->users->current();
		
		$member_id = $user ? $user->member_id : NULL;
		
		// access control
		if (!$this->acl_check_view(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) && !$this->acl_check_view(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user_item->phone_invoice_user->phone_group->member_id
		))
		{
			Controller::error (ACCESS);
		}
		
		$title = __('Detail of item of phone number');
		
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
					. $phone_invoice_user_item
						->phone_invoice_user->phone_invoice_id,
				$phone_invoice_user_item->phone_invoice_user->phone_invoice,
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			)
			->link(
				'phone_invoice_users/show_by_phone_invoice/'
					. $phone_invoice_user_item
						->phone_invoice_user->phone_invoice_id,
				'List of numbers',
				$this->acl_check_view(
					'Phone_invoice_users_Controller',
					'phone_invoice_users'
				)
			)
			->link(
				'phone_invoice_users/show/'
					. $phone_invoice_user_item->phone_invoice_user_id,
				$phone_invoice_user_item->phone_invoice_user,
				$this->acl_check_view(
					'Phone_invoice_users_Controller',
					'phone_invoice_users',
					$member_id
				) || $this->acl_check_view(
					'Phone_invoice_users_Controller',
					'phone_invoice_users',
					$phone_invoice_user_item
						->phone_invoice_user->phone_group->member_id
				)
			)
			->link(
				'phone_invoice_user_items/show_by_phone_invoice_user/'
					. $phone_invoice_user_item->phone_invoice_user_id,
					'List of items',
				$this->acl_check_view(
					'Phone_invoice_user_items_Controller',
					'phone_invoice_user_items',
					$member_id
				) || $this->acl_check_view(
					'Phone_invoice_user_items_Controller',
					'phone_invoice_user_items',
					$phone_invoice_user_item
						->phone_invoice_user->phone_group->member_id
				)
			)->text($phone_invoice_user_item);
		
		$links = array();
		
		// access control
		if ($this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) || $this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user_item->phone_invoice_user->phone_group->member_id
		))
		{
			$links[] = html::anchor(
				'phone_invoice_user_items/edit/' . $phone_invoice_user_item->id,
				__('Edit')
			);
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('phone_invoice_user_items/show');
		$view->content->headline = $title;
		$view->content->phone_invoice_user_item = $phone_invoice_user_item;
		$view->content->currency = __(Settings::get('currency'));
		$view->content->links = $links;
		$view->render(TRUE);
	}
	
	/**
	 * Edits item of phone invoice user
	 * 
	 * @author Michal Kliment
	 * @param type $phone_invoice_user_item_id
	 */
	public function edit($phone_invoice_user_item_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_user_item_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice_user_item = new Phone_invoice_user_item_Model(
			$phone_invoice_user_item_id
		);
		
		// record doesn't exist
		if (!$phone_invoice_user_item->id)
			Controller::error (RECORD);
		
		// read only
		if (!$phone_invoice_user_item->is_editable())
			Controller::error (READONLY);
		
		// get owner of phone number
		$user = $phone_invoice_user_item
			->phone_invoice_user->contact->users->current();
		
		$member_id = $user ? $user->member_id : NULL;
		
		// access control
		if (!$this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$member_id
		) && !$this->acl_check_edit(
			'Phone_invoice_user_items_Controller',
			'phone_invoice_user_items',
			$phone_invoice_user_item->phone_invoice_user->phone_group->member_id
		))
		{
			Controller::error (ACCESS);
		}
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$phone_invoice_users = array
		(
			NULL => '----- ' . __('Select number from phone invoice') . ' -----'
		) + ORM::factory('phone_invoice_user')
				->select_phone_invoice_list(
					$phone_invoice_user_item
						->phone_invoice_user->phone_invoice_id
				);
		
		$form->dropdown('phone_invoice_user_id')
			->options($phone_invoice_users)
			->selected($phone_invoice_user_item->phone_invoice_user_id)
			->rules('required')
			->label('Number from phone invoice')
			->filter_button(
				'phone_invoice_users',
				'filter',
				$phone_invoice_user_item->phone_invoice_user->phone_invoice_id
			);
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$phone_invoice_user_item->transaction_start();
				
				$phone_invoice_user_item
					->phone_invoice_user_id = $form_data["phone_invoice_user_id"];
				
				$phone_invoice_user_item->save_throwable();
				
				$phone_invoice_user_item->transaction_commit();
				status::success('Item of phone number has been successfully updated.');
			}
			catch (Exception $e)
			{
				$phone_invoice_user_item->transaction_rollback();
				status::error('Error - Cannot update item of phone number.', $e);
			}
			
			$this->redirect('show', $phone_invoice_user_item->id);
		}
		else
		{
			$title = __('Edit item of phone number');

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
						. $phone_invoice_user_item
							->phone_invoice_user->phone_invoice_id,
					$phone_invoice_user_item->phone_invoice_user->phone_invoice,
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_invoices'
					)
				)
				->link(
					'phone_invoice_users/show_by_phone_invoice/'
						. $phone_invoice_user_item
							->phone_invoice_user->phone_invoice_id,
					'List of numbers',
					$this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users'
					)
				)
				->link(
					'phone_invoice_users/show/'
						. $phone_invoice_user_item->phone_invoice_user_id,
					$phone_invoice_user_item->phone_invoice_user,
					$this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users',
						$member_id
					) || $this->acl_check_view(
						'Phone_invoice_users_Controller',
						'phone_invoice_users',
						$phone_invoice_user_item
							->phone_invoice_user->phone_group->member_id
					)
				)
				->link(
					'phone_invoice_user_items/show_by_phone_invoice_user/'
						. $phone_invoice_user_item->phone_invoice_user_id,
						'List of items',
					$this->acl_check_view(
						'Phone_invoice_user_items_Controller',
						'phone_invoice_user_items',
						$member_id
					) || $this->acl_check_view(
						'Phone_invoice_user_items_Controller',
						'phone_invoice_user_items',
						$phone_invoice_user_item
							->phone_invoice_user->phone_group->member_id
					)
				)->link(
					'phone_invoice_user_items/show/' . $phone_invoice_user_item->id,
					$phone_invoice_user_item,
					$this->acl_check_view(
						'Phone_invoice_user_items_Controller',
						'phone_invoice_user_items',
						$member_id
					) || $this->acl_check_view(
						'Phone_invoice_user_items_Controller',
						'phone_invoice_user_items',
						$phone_invoice_user_item
							->phone_invoice_user->phone_group->member_id
					)
				)
				->text('Edit');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
}

