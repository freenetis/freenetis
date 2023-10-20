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
 * PHP8.1-tested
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
			Controller::error (READ_ONLY);
		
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
