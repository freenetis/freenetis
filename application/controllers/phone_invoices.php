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
 * Controller performs actions over phone invoices.
 * 
 * @package Controller
 * @author Michal Kliment
 */
class Phone_invoices_Controller extends Controller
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
	 * Index method, only redirects to list of all phone invoices
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Shows list of all phone invoices
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_all(
		$limit_results = 20,
		$order_by = 'billing_period_from',
		$order_by_direction = 'DESC',
		$page_word = null,
		$page = 1
	)
	{
		// access control
		if (!$this->acl_check_view(
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			Controller::error (ACCESS);
		}
		
		// parameters control
		$allowed_order_type = array
		(
			'id',
			'date_of_issuance',
			'billing_period_from',
			'billing_period_to',
			'variable_symbol',
			'specific_symbol',
			'price',
			'vat',
			'price_vat',
			'type'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
		{
			$order_by = 'id';
		}
		
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		$filter_form = new Filter_form();
		
		$filter_form->add('id')
			->type('number');
		
		$filter_form->add('date_of_issuance')
			->type('date')
			->label(__('Date of issue'));
		
		$filter_form->add('billing_period_from')
			->type('date');
		
		$filter_form->add('billing_period_to')
			->type('date');
		
		$filter_form->add('variable_symbol');
		
		$filter_form->add('specific_symbol');
		
		$filter_form->add('price')
			->type('number')
			->label('price out of tax');
		
		$filter_form->add('vat')
			->type('number');
		
		$filter_form->add('price_vat')
			->type('number');

		
		$filter_form->add('type')
			->type('select')
			->values(Phone_invoice_Model::get_invoice_types());
				
		
		$filter_sql = $filter_form->as_sql();
		
		$phone_invoice_model = new Phone_invoice_Model();
		
		$total_invoices = $phone_invoice_model
			->count_all_phone_invoices($filter_sql);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_invoices)
		{
			$sql_offset = 0;
		}
		
		$phone_invoices = $phone_invoice_model->get_all_phone_invoices(
			$sql_offset,
			$limit_results,
			$order_by,
			$order_by_direction,
			$filter_sql
		);
		
		$grid = new Grid('phone_invoices/show_all', '', array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang')
				. '/phone_invoices/show_all/'
				. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_invoices,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Phone_invoices_Controller', 'phone_invoices'))
		{
			$grid->add_new_button(
				'phone_invoices/import',
				__('Import new invoice')
			);
		}
		
		// access control
		if ($this->acl_check_new('Phone_invoices_Controller', 'phone_notes'))
		{
			$grid->add_new_button(
				'phone_invoices/import_credit_debit_note',
				__('Import new credit/debit note')
			);
		}
		
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_callback_field('type')
			->callback('phone_invoice_type');
		
		$grid->order_field('date_of_issuance')
			->label(__('Date of issue'));
		
		$grid->order_field('billing_period_from');
		
		$grid->order_field('billing_period_to');
		
		$grid->order_field('variable_symbol');
		
		$grid->order_field('specific_symbol');
		
		$grid->order_callback_field('price')
			->label('price out of tax')
			->callback('money');
		
		$grid->order_callback_field('vat')
			->label('Tax')
			->callback('money');
		
		$grid->order_callback_field('price_vat')
			->label('price vat')
			->callback('money');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view(
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			$actions->add_action()
				->url('phone_invoices/show')
				->icon_action('show');
		}
		
		// access control
		if ($this->acl_check_delete(
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			$actions->add_conditional_action()
				->condition('is_not_locked')
				->url('phone_invoices/delete')
				->icon_action('delete')
				->class('delete_link');
		}
		
		$grid->datasource($phone_invoices);
		
		$title = __('List of all phone invoices');
		
		$view = new View('main');
		$view->breadcrumbs = __('Phone invoices');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 */
	public function show($phone_invoice_id = NULL, 
	$order_by = 'id',
	$order_by_direction = 'ASC')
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
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			Controller::error (ACCESS);
		}
		
		$vat_rate_prices = $phone_invoice->get_vat_rate_prices();
		
		$total_prices = $phone_invoice->get_total_prices();
		
		$phone_invoice_user_model = new Phone_invoice_user_Model();
		
		$allowed_order_by = array
		(
			'id',
			'price',
			'vat',
			'price_vat',
			'invoicing_period'
		);
		
		if (!in_array($order_by, $allowed_order_by))
		{
			$order_by = 'id';
		}
		
		$phone_groups = $phone_invoice_user_model
			->get_all_phone_groups_of_phone_invoice(
				$phone_invoice->id,
				Phone_group_Model::TYPE_PRIVATE,
				$order_by,
				$order_by_direction
			);
	
		$phone_groups_grid = new Grid(NULL, '', array
		(
			'use_paginator'				=> FALSE,
			'current'					=> count($phone_groups),
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang')
				. "/phone_invoices/show/"
				. $phone_invoice->id . "/"
				. $order_by . "/"
				. $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> count($phone_groups),
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'variables'					=> $phone_invoice->id . '/',
			'url_array_ofset'			=> 1
		));
		
		// phone invoice is locked and there are some items to invoicing
		if ($this->acl_check_new('Invoices_Controller', 'invoices') &&
			$phone_invoice->locked &&
			count(self::get_items_to_invoicing($phone_invoice)))
		{
			// add button to generate invoices
			$phone_groups_grid->add_new_button(
				'phone_invoices/generate_invoices/'.$phone_invoice->id,
				__('Generate invoices'),
				array ('class' => 'popup_link')
			);
		}
		
		$phone_groups_grid->order_field('id')
			->label('ID');

		$phone_groups_grid->link_field('id')
			->link('phone_groups/show', 'name')
			->label('Name');

		$phone_groups_grid->order_callback_field('price')
			->label('price out of tax')
			->callback('money');

		$phone_groups_grid->order_callback_field('vat')
			->label('Tax')
			->callback('money');

		$phone_groups_grid->order_callback_field('price_vat')
			->label('price vat')
			->callback('money');

		$phone_groups_grid->order_callback_field('invoicing_period')
			->callback('invoicing_period_field');
		
		$invoicing_actions = $phone_groups_grid->grouped_action_field()
			->label('Invoicing');
		
		$invoicing_actions->add_action('invoice_id')
			->icon_action('show')
			->url('invoices/show')
			->label('Show invoice');
		
		if ($this->acl_check_new('Invoices_Controller', 'invoices') &&
			$phone_invoice->locked)
		{
			$invoicing_actions->add_conditional_action()
				->condition('has_members_fee_and_is_not_invoiced')
				->icon_action('import')
				->url('phone_invoices/generate_invoice/'.$phone_invoice->id)
				->label('Generate invoice')
				->class('popup_link');
		}
		
		$phone_groups_grid->datasource($phone_groups);
		
		$links = array();
		
		// phone invoice is not locked
		if (!$phone_invoice->locked)
		{
			// is lockable?
			if ($this->acl_check_edit('Phone_invoices_Controller', 'lock') &&
				$phone_invoice->is_lockable())
			{
				$links[] = html::anchor(
					'phone_invoices/lock/'.$phone_invoice->id,
					__('Lock')
				);
			}
			
			if ($this->acl_check_delete(
				'Phone_invoices_Controller',
				'phone_invoices'
			))
			{
				$links[] = html::anchor(
					'phone_invoices/delete/'.$phone_invoice->id,
					__('Delete'),
					array('class' => 'delete_link')
				);
			}
		}
		// phone invoice is locked and is unlockable
		elseif ($this->acl_check_edit('Phone_invoices_Controller', 'lock') &&
			$phone_invoice->is_unlockable())
		{
			$links[] = html::anchor(
				'phone_invoices/unlock/'.$phone_invoice->id,
				__('Unlock')
			);
		}
		
		// access control
		if ($this->acl_check_view(
			'Phone_invoice_users_Controller',
			'phone_invoice_users'
		))
		{
			$links[] = html::anchor(
				'phone_invoice_users/show_by_phone_invoice/'
					. $phone_invoice->id,
				__('Detailed list of all numbers')
			);
		}
		
		// access control
		if ($this->acl_check_edit(
			'Phone_invoice_users_Controller',
			'phone_invoice_users'
		))
		{
			$unassigned_phone_invoice_user = $phone_invoice
				->get_unassigned_phone_invoice_user();
			
			if ($unassigned_phone_invoice_user->id)
			{
				$links[] = html::anchor(
					'phone_invoice_users/show/'
						. $unassigned_phone_invoice_user->id,
					__('Unassigned pays') . ' (' . count(
						$unassigned_phone_invoice_user->phone_invoice_user_items
					) . ')'
				);
			}
		}
		
		$title = __('Detail of phone invoice');
		
		$breadcrumbs = breadcrumbs::add()
			->link(
				'phone_invoices/show_all',
				'Phone invoices',
				$this->acl_check_view(
					'Phone_invoices_Controller',
					'phone_invoices'
				)
			)
			->text($phone_invoice);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('phone_invoices/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->phone_invoice = $phone_invoice;
		$view->content->vat_rate_prices = $vat_rate_prices;
		$view->content->total_prices = $total_prices;
		$view->content->phone_groups_grid = count($phone_groups) ? $phone_groups_grid : '';
		$view->render(TRUE);
	}
	
	/**
	 * Deletes phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 */
	public function delete($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// read only
		if ($phone_invoice->locked)
			Controller::error (READONLY);
		
		// access control
		if (!$this->acl_check_delete(
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			Controller::error (ACCESS);
		}
		
		try
		{
			$phone_invoice->transaction_start();
			
			$phone_invoice->delete_throwable();
			
			$phone_invoice->transaction_commit();
			status::success('Phone invoice has been successfully deleted.');
			
			$this->redirect('show_all');
		}
		catch (Exception $e)
		{
			$phone_invoice->transaction_rollback();
			status::error('Error - Cannot delete phone invoice.', $e);
			
			$this->redirect('show', $phone_invoice->id);
		}
	}
	
	/**
	 * Imports new phone invoice
	 * 
	 * @author Michal Kliment
	 * @throws Exception
	 */
	public function import()
	{
		// access control
		if (!$this->acl_check_new(
			'Phone_invoices_Controller',
			'phone_invoices'
		))
		{
			Controller::error (ACCESS);
		}
		
		$types = Parser_Phone_Invoice::get_parser_input_types();
		
		$files = Parser_Phone_Invoice::get_parser_upload_files();
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$drivers = array
		(
			NULL => '----- ' . __('Select driver') . ' -----'
		) + Parser_Phone_Invoice::get_parsers_for_dropdown();
		
		$form->dropdown('driver')
			->options($drivers)
			->rules('required');
		
		$form->textarea('text')
			->callback(array($this, 'valid_import_parser_text'))
			->style('width: 500px; height: 300px;');
		
		for ($i = 1; $i <= max($files); $i++)
		{
			$form->upload('file_'.$i)
				->label(__('File').' '.$i)
				->callback(array($this, 'valid_import_parser_file'));
		}
		
		$form->checkbox('integrity_test_enabled')
			->checked(TRUE)
			->label('Enable integrity test')
			->help('phone_invoices_integrity_test');
		
		$form->submit('Submit');
		
		if ($form->validate())
		{	
			$form_data = $form->as_array();
			
			$phone_invoice = new Phone_invoice_Model();
			
			try
			{
				$phone_invoice->transaction_start();
				
				$country_model = new Country_Model();
				$contact_model = new Contact_Model();

				$type = $types[$form_data['driver']];

				switch ($type)
				{
					case Parser_Phone_Invoice::TYPE_TEXTAREA:
						$data = $form_data['text'];
						break;

					case Parser_Phone_Invoice::TYPE_UPLOAD:
						$data = '';
						for ($i = 1; $i <= max($files); $i++)
						{
							if ($form_data['file_'.$i])
							{
								$data .= file_get_contents($form_data['file_'.$i]);
								
								@unlink($form_data['file_'.$i]);
							}
						}
						break;
					default:
						throw new Exception('Unknown input type: '.$type);
						break;
				}

				$parser = Parser_Phone_Invoice::factory($form_data['driver']);

				$data = $parser->parse($data, $form_data['integrity_test_enabled']);

				$phone_invoice->date_of_issuance = $data->date_of_issuance->format('Y-m-d');
				$phone_invoice->billing_period_from = $data->billing_period_from->format('Y-m-d');
				$phone_invoice->billing_period_to = $data->billing_period_to->format('Y-m-d');
				$phone_invoice->variable_symbol = $data->variable_symbol;
				$phone_invoice->specific_symbol = $data->specific_symbol;
				$phone_invoice->type = Phone_invoice_Model::TYPE_VODAFONE;
				
				if (!$phone_invoice->is_unique())
				{
					throw new Exception(__('Invoice is already in database'));
				}

				$phone_invoice->save_throwable();
				
				$v = array();

				foreach ($data->bill_numbers as $services)
				{
					// try find country from phone number
					$country_id = $country_model->find_phone_country_id(
						$services->number
					);

					$country = $country_model
						->where('id', $country_id)
						->find();

					// country found
					if ($country->id)
					{	
						// remove country code from phone number
						$phone_number = substr(
							$services->number,
							strlen($country->country_code)
						);
					}
					else
					{
						// use whole phone number
						$phone_number = $services->number;
					}

					// try find phone number in contacts
					$contact_id = $contact_model->find_contact_id(
						Contact_Model::TYPE_PHONE,
						$phone_number,
						$country->id
					);

					$contact = new Contact_Model($contact_id);

					// phone number is not in contacts and is not empty
					if (!$contact->id && $phone_number != "")
					{
						// create new
						$contact->clear();
						$contact->type = Contact_Model::TYPE_PHONE;
						$contact->value = $phone_number;
						$contact->save_throwable();

						// add country to contact
						if ($country->id)
						{
							$contact->add($country);
							$contact->save_throwable();
						}
					}

					$phone_group = $contact->phone_groups->current();

					$phone_invoice_user = new Phone_invoice_user_Model();

					$phone_invoice_user->phone_invoice_id = $phone_invoice->id;
					$phone_invoice_user->contact_id = $contact->id ? $contact->id : NULL;
					$phone_invoice_user->phone_group_id = $phone_group ? $phone_group->id : NULL;

					$phone_invoice_user->save_throwable();
					
					// calls
					foreach ($services->calls as $call)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$call->price,
							$call->price_tax,
							$call->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_CALL;
						$phone_invoice_user_item->datetime = $call->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $call->description;
						$phone_invoice_user_item->price = $call->price;
						$phone_invoice_user_item->length = $call->length;
						$phone_invoice_user_item->number = $call->number;
						$phone_invoice_user_item->period = $call->period;
						
						$phone_invoice_user_item->save_throwable();
					}

					// VPN calls
					foreach ($services->vpn_calls as $vpn_call)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$vpn_call->price,
							$vpn_call->price_tax,
							$vpn_call->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_VPN_CALL;
						$phone_invoice_user_item->datetime = $vpn_call->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $vpn_call->description;
						$phone_invoice_user_item->price = $vpn_call->price;
						$phone_invoice_user_item->length = $vpn_call->length;
						$phone_invoice_user_item->number = $vpn_call->number;
						$phone_invoice_user_item->period = $vpn_call->period;
						
						$phone_invoice_user_item->save_throwable();
					}

					// fixed calls
					foreach ($services->fixed_calls as $fixed_call)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$fixed_call->price,
							$fixed_call->price_tax,
							$fixed_call->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_FIXED_CALL;
						$phone_invoice_user_item->datetime = $fixed_call->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $fixed_call->description;
						$phone_invoice_user_item->price = $fixed_call->price;
						$phone_invoice_user_item->length = $fixed_call->length;
						$phone_invoice_user_item->number = $fixed_call->number;
						$phone_invoice_user_item->period = $fixed_call->period;
						
						$phone_invoice_user_item->save_throwable();
					}

					// connections
					foreach ($services->internet as $internet)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$internet->price,
							$internet->price_tax,
							$internet->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_CONNECTION;
						$phone_invoice_user_item->datetime = $internet->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $internet->description;
						$phone_invoice_user_item->price = $internet->price;
						$phone_invoice_user_item->period = $internet->period;
						$phone_invoice_user_item->transfered = $internet->transfered;
						$phone_invoice_user_item->apn = $internet->apn;
						
						$phone_invoice_user_item->save_throwable();
					}

					// SMS
					foreach ($services->smss as $sms)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$sms->price,
							$sms->price_tax,
							$sms->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_SMS_MESSAGE;
						$phone_invoice_user_item->datetime = $sms->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $sms->description;
						$phone_invoice_user_item->price = $sms->price;
						$phone_invoice_user_item->period = $sms->period;
						$phone_invoice_user_item->number = $sms->number;
						
						$phone_invoice_user_item->save_throwable();
					}

					// MMS
					foreach ($services->mmss as $mms)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$mms->price,
							$mms->price_tax,
							$mms->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_MMS_MESSAGE;
						$phone_invoice_user_item->datetime = $mms->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $mms->description;
						$phone_invoice_user_item->price = $mms->price;
						$phone_invoice_user_item->period = $mms->period;
						$phone_invoice_user_item->number = $mms->number;
						
						$phone_invoice_user_item->save_throwable();
					}

					// pays
					foreach ($services->pays as $pay)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$pay->price,
							$pay->price_tax,
							$pay->date_time
						);
						
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_PAY;
						$phone_invoice_user_item->datetime = $pay->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $pay->description;
						$phone_invoice_user_item->price = $pay->price;
						$phone_invoice_user_item->period = $pay->period;
						$phone_invoice_user_item->number = $pay->number;
						
						$phone_invoice_user_item->save_throwable();
					}

					// third party pays
					foreach ($services->thirdparty_pays as $thirdparty_pay)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$thirdparty_pay->price,
							$thirdparty_pay->price_tax,
							$thirdparty_pay->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_THIRDPARTY_PAY;
						$phone_invoice_user_item->datetime = $thirdparty_pay->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $thirdparty_pay->description;
						$phone_invoice_user_item->price = $thirdparty_pay->price;
						$phone_invoice_user_item->period = $thirdparty_pay->period;
						$phone_invoice_user_item->number = $thirdparty_pay->number;
						
						$phone_invoice_user_item->save_throwable();
					}

					// roaming calls
					foreach ($services->roaming_calls as $roaming_call)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$roaming_call->price,
							$roaming_call->price_tax,
							$roaming_call->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_ROAMING_CALL;
						$phone_invoice_user_item->datetime = $roaming_call->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $roaming_call->description;
						$phone_invoice_user_item->price = $roaming_call->price;
						$phone_invoice_user_item->length = $roaming_call->length;
						$phone_invoice_user_item->period = $roaming_call->period;
						$phone_invoice_user_item->number = $roaming_call->number;
						$phone_invoice_user_item->roaming_zone = $roaming_call->roaming_zone;
						
						$phone_invoice_user_item->save_throwable();
					}

					// roaming fixed calls
					foreach ($services->roaming_fixed_calls as $roaming_fixed_call)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$roaming_fixed_call->price,
							$roaming_fixed_call->price_tax,
							$roaming_fixed_call->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_ROAMING_FIXED_CALL;
						$phone_invoice_user_item->datetime = $roaming_fixed_call->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $roaming_fixed_call->description;
						$phone_invoice_user_item->price = $roaming_fixed_call->price;
						$phone_invoice_user_item->length = $roaming_fixed_call->length;
						$phone_invoice_user_item->period = $roaming_fixed_call->period;
						$phone_invoice_user_item->number = $roaming_fixed_call->number;
						$phone_invoice_user_item->roaming_zone = $roaming_fixed_call->roaming_zone;
						
						$phone_invoice_user_item->save_throwable();
					}

					// roaming SMS
					foreach ($services->roaming_smss as $roaming_sms)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$roaming_sms->price,
							$roaming_sms->price_tax,
							$roaming_sms->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_ROAMING_SMS_MESSAGE;
						$phone_invoice_user_item->datetime = $roaming_sms->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $roaming_sms->description;
						$phone_invoice_user_item->price = $roaming_sms->price;
						$phone_invoice_user_item->period = $roaming_sms->period;
						$phone_invoice_user_item->number = $roaming_sms->number;
						$phone_invoice_user_item->roaming_zone = $roaming_sms->roaming_zone;
						
						$phone_invoice_user_item->save_throwable();
					}

					// roaming MMS
					foreach ($services->roaming_mmss as $roaming_mms)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$roaming_mms->price,
							$roaming_mms->price_tax,
							$roaming_mms->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_ROAMING_MMS_MESSAGE;
						$phone_invoice_user_item->datetime = $roaming_mms->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $roaming_mms->description;
						$phone_invoice_user_item->price = $roaming_mms->price;
						$phone_invoice_user_item->period = $roaming_mms->period;
						$phone_invoice_user_item->number = $roaming_mms->number;
						$phone_invoice_user_item->roaming_zone = $roaming_mms->roaming_zone;
						
						$phone_invoice_user_item->save_throwable();
					}

					// roaming connections
					foreach ($services->roaming_internet as $roaming_internet)
					{
						$phone_invoice_user_item = new Phone_invoice_user_item_Model();

						$phone_invoice_user_item->phone_invoice_user_id = $phone_invoice_user->id;
						
						$phone_invoice_user_item->vat_rate_id = self::get_vate_rate_id(
							$roaming_internet->price,
							$roaming_internet->price_tax,
							$roaming_internet->date_time
						);

						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_ROAMING_CONNECTION;
						$phone_invoice_user_item->datetime = $roaming_internet->date_time->format('Y-m-d h:i:s');
						$phone_invoice_user_item->description = $roaming_internet->description;
						$phone_invoice_user_item->price = $roaming_internet->price;
						$phone_invoice_user_item->period = $roaming_internet->period;
						$phone_invoice_user_item->number = $roaming_internet->number;
						$phone_invoice_user_item->roaming_zone = $roaming_internet->roaming_zone;
						$phone_invoice_user_item->transfered = $roaming_internet->transfered;
						$phone_invoice_user_item->apn = $roaming_internet->apn;
						
						$phone_invoice_user_item->save_throwable();
					}
					
				}
				
				$phone_invoice->transaction_commit();
				status::success('Phone invoice has been successfully imported.');
				
				$this->redirect('show', $phone_invoice->id);
			}
			catch (Exception $e)
			{
				$phone_invoice->transaction_rollback();
				status::error('Error - Cannot import phone invoice.', $e);
				Log::add_exception($e);
				
				$this->redirect('show_all');
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link(
					'phone_invoices/show_all',
					'Phone invoices',
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_invoices'
					)
				)
				->text('Import');

			$title = __('Import new phone invoice');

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
	 * Imports new phone credit/debit note to phone invoice
	 * 
	 * @author Michal Kliment
	 * @throws Exception
	 */
	public function import_credit_debit_note()
	{
		// access control
		if (!$this->acl_check_new('Phone_invoices_Controller', 'phone_notes'))
			Controller::error (ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->textarea('text')
			->rules('required')
			->label('Text to parse')
			->style('width: 500px; height: 300px;');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$phone_invoice_model = new Phone_invoice_Model();
			
			try
			{
				$phone_invoice_model->transaction_start();
				
				$delimeter = '|';

				$bs_delimeter = '\\' . $delimeter;

				$pattern = '/^Bankovní spojení \/' . $bs_delimeter
					. 'číslo účtu Kód banky' . $bs_delimeter
					. 'Daňový doklad číslo \/' . $bs_delimeter
					. 'variabilní symbol Specifický symbol' . $bs_delimeter
					. 'Datum' . $bs_delimeter
					. 'vystavení' . $bs_delimeter
					. 'www\.\w+\.\w+ (?P<bank_account>\d+) (?P<bank_code>\d+) '
						. '(?P<variable_symbol>\d+) (?P<specific_symbol>\d+) '
						. '(?P<date_inv>\d{2}\.\d{2}\.\d{4})' . $bs_delimeter
					. 'Zákaznické číslo: (?P<customer_number>\d+) '
						. 'Číslo smlouvy: (?P<contract_number>\d+) '
						. 'Faktura číslo: (?P<number>\d+)' . $bs_delimeter
					. '.*Popis K faktuře číslo '
						. 'Sazba DPH Základ DPH v Kč' . $bs_delimeter
					. 'Údaje o platbě Údaje .*' . $bs_delimeter
					. 'Dodavatel: Odběratel: Příjemce:' . $bs_delimeter
					. '((?P<recipient_name>[\w \.\-]+)'  . $bs_delimeter . ')?'
					. '(?P<recipient>[\w \.\-]+)' . $bs_delimeter
					. '(?P<recipient_street>[\w \-\.\/]+) '
						. '(?P<recipient_street_number>[\d\/]+)' . $bs_delimeter
					. '(?P<recipient_zip_code>[\d]+) '
						. '(?P<recipient_town>[\w\- ]+)' . $bs_delimeter
					. '(?P<customer>[\w \.\-]+)' . $bs_delimeter
					. '(?P<customer_street>[\w \-\.\/]+) '
						. '(?P<customer_street_number>[\d\/]+)' . $bs_delimeter
					. '(?P<customer_zip_code>[\d]+) '
						. '(?P<customer_town>[\w\- ]+)' . $bs_delimeter
					. '(?P<customer_country>[\w ]+)' . $bs_delimeter
					. 'IČO?: ?(?P<customer_org_id>[\d]*)' . $bs_delimeter
					. 'DIČ: ?(?P<customer_vat_org_id>CZ[\d]+)' . $bs_delimeter
					. '(([\[\(]\d+[\]\)] )?'
						. '(?P<customer_name>[\w \.\-]+)' . $bs_delimeter . ')?'
					. '(?P<contractor>[\w \.\-]+)' . $bs_delimeter
					. '(?P<contractor_street>[\w \-\.\/]+) '
						. '(?P<contractor_street_number>[\d\/]+)' . $bs_delimeter
					. '(?P<contractor_zip_code>[\d ]+) '
						. '(?P<contractor_town>[\w ]+)' . $bs_delimeter
					. '(?P<contractor_country>[\w ]+)' . $bs_delimeter
					. 'IČO?: ?(?P<contractor_org_id>[\d]*)' . $bs_delimeter
					. 'DIČ: ?(?P<contractor_vat_org_id>CZ[\d]+)' . $bs_delimeter
					. 'Opravný daňový doklad' . $bs_delimeter
					. 'Číslo bankovního účtu' . $bs_delimeter
					. 'Kód banky' . $bs_delimeter
					. 'Variabilní symbol' . $bs_delimeter
					. 'Specifický symbol' . $bs_delimeter
					. '\d+' . $bs_delimeter
					. '\d+' . $bs_delimeter
					. '\d+' . $bs_delimeter
					. '\d+' . $bs_delimeter
					. 'Datum vystavení \d{2}\.\d{2}\.\d{4}' . $bs_delimeter
					. 'Způsob úhrady (?P<payment_method>[\w ]+)' . $bs_delimeter
					. 'Datum splatnosti '
						. '(?P<date_due>\d{2}\.\d{2}\.\d{4})' . $bs_delimeter
					. '.* Vám:'. $bs_delimeter
					. '(?P<items>.*'. $bs_delimeter . ')'
					. 'Celkový přehled Kč' . $bs_delimeter
					. '(Celkem základ DPH \d+% '
						. '(?P<vat_base>[\d\-,]+)' . $bs_delimeter . ')?'
					. '(Celkem DPH \d+% (?P<vat>[\d\-,]+)' . $bs_delimeter . ')?'
					. '(?P<price_vat>[\d\-,]+)' . $bs_delimeter
					. '(?P<price_no_vat>[\d\-,]+)' . $bs_delimeter
					. 'Celkem vyúčtováno '
						. '(?P<price_total>[\d\-,]+) Kč' . $bs_delimeter
					. 'Položky nepodléhající DPH' . $bs_delimeter
					. 'CELKEM \(s DPH\)/u';
				
				$items_pattern = '/(?P<name>[\w ,\-]+) '
					. '(?P<invoice_number>[\d]+) '
					. '((?P<vat_rate>[\d]+)%)?\-? '
					. '(?P<price>[\d\-,]+)' . $bs_delimeter . '/u';

				$text = str_replace("\n", $delimeter, $form_data['text']);

				// regexp test
				if (!preg_match($pattern, $text, $data) ||
					!preg_match_all($items_pattern, $data['items'], $items))
				{
					throw new Exception('Invalid input data');
				}
				
				$vat_rate_model = new Vat_rate_Model();
				
				foreach ($items['name'] as $i => $name)
				{
					// try find phone invoice by variable and specific symbols
					$phone_invoice = $phone_invoice_model
						->where(array
						(
							'variable_symbol' => $items['invoice_number'][$i],
							'specific_symbol' => $data['specific_symbol']
						))
						->find();
					
					// phone invoice doesn't exist
					if (!$phone_invoice->id)
					{
						throw new Exception (
							__('Cannot find phone invoice with variable symbol %s and specific symbol %s.',
								array
								(
									$items['invoice_number'][$i],
									$data['specific_symbol']
								)
							)
						);
					}
					
					// cannot modify locked phone invoice
					if ($phone_invoice->locked)
					{
						throw new Exception(__('Cannot modify locked phone invoice.'));
					}
					
					$unassigned_phone_invoice_user = $phone_invoice
						->get_unassigned_phone_invoice_user();

					// user for unassigned items doesn't exist
					if (!$unassigned_phone_invoice_user->id)
					{
						$unassigned_phone_invoice_user->clear();
						$unassigned_phone_invoice_user->phone_invoice_id = $phone_invoice->id;
						$unassigned_phone_invoice_user->save_throwable();
					}
					
					// try find vat rate by given percent
					$vat_rate = $vat_rate_model
						->where(array
						(
							'vat_rate_perc' => (double) $items['vat_rate'][$i],
							'valid_from <=' => $phone_invoice->billing_period_from,
							'valid_to >=' => $phone_invoice->billing_period_to,
						))
						->find();
					
					$phone_invoice_user_item = new Phone_invoice_user_item_Model();
					$phone_invoice_user_item->phone_invoice_user_id = $unassigned_phone_invoice_user->id;
					$phone_invoice_user_item->vat_rate_id = $vat_rate->id;
					$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_PAY;
					$phone_invoice_user_item->datetime = $phone_invoice->billing_period_to;
					$phone_invoice_user_item->description = $name;
					$phone_invoice_user_item->price = (double) $items['price'][$i];
					
					if ($vat_rate->id && $vat_rate->type == Vat_rate_Model::ZERO_RATE)
					{
						$phone_invoice_user_item->type = Phone_invoice_user_item_Model::TYPE_THIRDPARTY_PAY;
					}
					
					$phone_invoice_user_item->save_throwable();
					status::success('Phone credit/debit note has been successfully imported.');
				}
				
				$phone_invoice_model->transaction_commit();
			}
			catch (Exception $e)
			{
				$phone_invoice_model->transaction_rollback();
				status::error('Error - Cannot import phone credit/debit note.', $e);
			}
			
			$this->redirect('show_all');
		}
		else
		{
			$title = __('Import new phone credit/debit note');
			
			$breadcrumbs = breadcrumbs::add()
				->link(
					'phone_invoices/show_all',
					'Phone invoices',
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_invoices'
					)
				)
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
	 * Locks phone invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 */
	public function lock($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// read only
		if (!$phone_invoice->is_lockable())
			Controller::error (READONLY);
		
		// access control
		if (!$this->acl_check_edit('Phone_invoices_Controller', 'lock'))
			Controller::error (ACCESS);
		
		try
		{
			$phone_invoice->transaction_start();
			$phone_invoice->locked = 1;
			$phone_invoice->save_throwable();
			
			foreach ($phone_invoice->phone_invoice_users as $phone_invoice_user)
			{
				$phone_invoice_user->locked = 1;
				$phone_invoice_user->save_throwable();
			}
			
			$phone_invoice->transaction_commit();
			status::success('Phone invoice has been successfully locked.');
		}
		catch (Exception $e)
		{
			$phone_invoice->transaction_rollback();
			status::error('Error - Cannot lock phone invoice.', $e);
		}
		
		$this->redirect('show', $phone_invoice->id);
	}
	
	/**
	 * Unlocks phone invoice to enable change
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 */
	public function unlock($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// read only
		if (!$phone_invoice->is_unlockable())
			Controller::error (READONLY);
		
		// access control
		if (!$this->acl_check_edit('Phone_invoices_Controller', 'lock'))
			Controller::error (ACCESS);
		
		try
		{
			$phone_invoice->transaction_start();
			$phone_invoice->locked = 0;
			$phone_invoice->save_throwable();
			
			foreach ($phone_invoice->phone_invoice_users as $phone_invoice_user)
			{	
				$phone_invoice_user->locked = 0;
				$phone_invoice_user->save_throwable();
			}
			
			$phone_invoice->transaction_commit();
			status::success('Phone invoice has been successfully unlocked.');
		}
		catch (Exception $e)
		{
			$phone_invoice->transaction_rollback();
			status::error('Error - Cannot unlock phone invoice.', $e);
		}
		
		$this->redirect('show', $phone_invoice->id);
	}
	
	/**
	 * Generates invoice for given phone invoice and given phone group
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_id
	 * @param integer $phone_group_id
	 */
	public function generate_invoice(
		$phone_invoice_id = NULL,
		$phone_group_id = NULL
	)
	{
		// bad parameter
		if (!$phone_invoice_id || !$phone_group_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		$phone_group = new Phone_group_Model($phone_group_id);
		
		// record doesn't exist
		if (!$phone_invoice->id || !$phone_invoice->locked || !$phone_group->id)
			Controller::error (RECORD);
		
		$members_fee = ORM::factory('members_fee')
			->where(array
			(
				'invoicing' => TRUE,
				'phone_group_id' => $phone_group->id,
				'activation_date <= ' => $phone_invoice->billing_period_from,
				'deactivation_date >= ' => $phone_invoice->billing_period_to
			))
			->find();
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new(
			'Invoices_Controller',
			'invoices',
			$members_fee->member_id
		))
		{
			Controller::error (ACCESS);
		}
		
		$billing_period_to = new DateTime($phone_invoice->billing_period_to);
		
		$year = $billing_period_to->format('Y');
		$invoicing_period_number = floor(
			(
				$billing_period_to->format('n') - 1
			) / $members_fee->invoicing_period
		) + 1;
		
		$date_inv = date('Y-m-d');
		
		$date_due = date::append_days(
			$date_inv,
			$members_fee->due_days
		);
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + ORM::factory('sequence')
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();
			
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$users = array
		(
			NULL => '----- ' . __('Select user') . ' -----'
		) + ORM::factory('user')->select_list_grouped();
		
		$interval_times = $members_fee->get_invoicing_period_interval_times(
			$year,
			$invoicing_period_number
		);
		
		$note = "";
		
		if ($members_fee->contract->id &&
			$members_fee->contract->auto_switch_to_indefinite &&
			$members_fee->contract->is_ending_in_interval(
				$interval_times['start_time'],
				$interval_times['end_time']
			))
		{
			$note = text::object_format(
				$members_fee->contract->get_with_pretty_dates(),
				Settings::get('invoice_warning_contract_end_text')
			);
		}
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->dropdown('sequence_id')
			->options($sequences)
			->label('sequence')
			->class('combobox');
			
		$form->dropdown('bank_account_id')
			->options($bank_accounts)
			->label('Bank account')
			->class('combobox');
		
		$form->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->class('combobox');
		
		$form->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->class('combobox');
		
		$form->date('date_inv')
			->value(strtotime($date_inv))
			->label('Date of issue')
			->rules('required');
		
		$form->date('date_due')
			->value(strtotime($date_due))
			->label('Due date')
			->rules('required');
		
		$form->date('date_vat')
			->value(strtotime($phone_invoice->billing_period_to))
			->label('Date vat')
			->rules('required');
		
		$form->dropdown('user_id')
			->options($users)
			->selected(Settings::get('automatic_invoicing_issuer'))
			->rules('required')
			->label('Issued by')
			->class('combobox');
		
		$form->textarea('text')
			->value(Settings::get('invoice_text'))
			->rules('required')
			->style('width: 500px; height: 150px;');
		
		$form->textarea('note')
			->style('width: 500px; height: 150px;');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$items = Members_fees_Controller::get_items_to_invoicing(
				$members_fee,
				$year,
				$invoicing_period_number
			);
			
			if ($items !== FALSE)
			{			
				try
				{
					$invoice = Invoices_Controller::worker_generate_invoice(						
						$members_fee->member,
						$items,
						$form_data['user_id'],
						date('Y-m-d', $form_data['date_inv']),
						date('Y-m-d', $form_data['date_due']),
						date('Y-m-d', $form_data['date_vat']),
						$form_data['text'],
						$form_data['note'],
						$form_data['sequence_id'],
						$form_data['bank_account_id'],
						$form_data['account_assignment_id'],
						$form_data['order_id']
					);

					status::success(
						'Invoice with number %s has been successfully generated To view it, click %s.',
						TRUE,
						array
						(
							$invoice->invoice_nr,
							html::anchor('invoices/show/'.$invoice->id, __('here'))
						)
					);
				}
				catch (Exception $e)
				{
					status::error('Error - Cannot generate invoice.', $e);
				}
			}
			else
			{
				status::warning('Cannot generate invoice: there are no items to invoicing.');
			}

			$this->redirect(
				'phone_invoices/show/'
					. $phone_invoice->id . '/' . $phone_group->id
			);
		}
		else
		{
			$title = __('Generate invoice');
			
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
				->link(
					'phone_invoices/show_group/'
						. $phone_invoice->id . '/' . $phone_group->id,
					$phone_group,
					$this->acl_check_view(
						'Phone_invoices_Controller',
						'phone_groups',
						$phone_group->member_id
					)
				)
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
	 * Generates invoices for given phone invoice
	 * 
	 * @author Michal Kliment
	 * @param type $phone_invoice_id
	 */
	public function generate_invoices($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id || !$phone_invoice->locked)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices'))
			Controller::error (ACCESS);
		
		$date_inv = date('Y-m-d');
		
		$date_due = date::append_days(
			$date_inv,
			Settings::get('invoice_due_days')
		);
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + ORM::factory('sequence')
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();
			
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$users = array
		(
			NULL => '----- ' . __('Select user') . ' -----'
		) + ORM::factory('user')->select_list_grouped();
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->dropdown('sequence_id')
			->options($sequences)
			->label('sequence')
			->class('combobox');
			
		$form->dropdown('bank_account_id')
			->options($bank_accounts)
			->label('Bank account')
			->class('combobox');
		
		$form->dropdown('account_assignment_id')
			->options($account_assignments)
			->label('Account assignment')
			->class('combobox');
		
		$form->dropdown('order_id')
			->options($orders)
			->label('Order2')
			->class('combobox');
		
		$form->date('date_inv')
			->value(strtotime($date_inv))
			->label('Date of issue')
			->rules('required');
		
		$form->date('date_due')
			->value(strtotime($date_due))
			->label('Due date')
			->rules('required');
		
		$form->date('date_vat')
			->label('Date vat')
			->rules('required');
		
		$form->dropdown('user_id')
			->options($users)
			->selected(Settings::get('automatic_invoicing_issuer'))
			->rules('required')
			->label('Issued by')
			->class('combobox');
		
		$form->textarea('text')
			->value(Settings::get('invoice_text'))
			->rules('required')
			->style('width: 500px; height: 150px;');
		
		$form->textarea('note')
			->style('width: 500px; height: 150px;');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$generated_invoices_count = 0;
			
			$items_to_invoicing = self::get_items_to_invoicing($phone_invoice);
			
			foreach ($items_to_invoicing as $member_id => $items)
			{
				$member = new Member_Model($member_id);
				
				try
				{
					Invoices_Controller::worker_generate_invoice(
						$member,
						$items,
						$form_data['user_id'],
						date('Y-m-d', $form_data['date_inv']),
						date('Y-m-d', $form_data['date_due']),
						date('Y-m-d', $form_data['date_vat']),
						$form_data['text'],
						$form_data['note'],
						$form_data['sequence_id'],
						$form_data['bank_account_id'],
						$form_data['account_assignment_id'],
						$form_data['order_id']
					);
					 
					$generated_invoices_count++;
				}
				catch (Exception $e)
				{
				}
			}
			
			if ($generated_invoices_count)
			{
				status::success (
					'There are %s successfully generated invoices.', 
					TRUE,
					$generated_invoices_count
				);
			}
			else
			{
				status::warning('There are no items to invoicing');
			}
			
			$this->redirect('show', $phone_invoice->id);
		}
		else
		{
			$title = __('Generate invoices');
			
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
	 * Returns all items to invoicing from phone invoice grouped by members
	 * 
	 * @author Michal Kliment
	 * @param Phone_invoice_Model $phone_invoice
	 * @return array
	 */
	public static function get_items_to_invoicing (Phone_invoice_Model $phone_invoice)
	{
		$data = array();
		
		// phone invoice is not locked
		if (!$phone_invoice->locked)
			return $data;
		
		$billing_period_to = new DateTime($phone_invoice->billing_period_to);
		
		$year = $billing_period_to->format('Y');
		
		$phone_invoice_user_model = new Phone_invoice_user_Model();
		
		$phone_groups = $phone_invoice_user_model
			->get_all_phone_groups_of_phone_invoice(
				$phone_invoice->id,
				Phone_group_Model::TYPE_PRIVATE
			);
		
		foreach ($phone_groups as $phone_group)
		{	
			$members_fee = new Members_fee_Model(
				$phone_group->members_fee_id
			);
			
			if (!$members_fee->id)
				continue;
			
			$invoicing_period_number = floor(
				(
					$billing_period_to->format('n') - 1
				) / $members_fee->invoicing_period
			) + 1;

			$items = Members_fees_Controller::get_items_to_invoicing(
				$members_fee,
				$year,
				$invoicing_period_number
			);

			if ($items === FALSE)
				continue;

			if (array_key_exists($members_fee->member_id, $data))
			{
				$data[$members_fee->member_id] = array_merge(
					$data[$members_fee->member_id],
					$items
				);
			}
			else
			{
				$data[$members_fee->member_id] = $items;
			}
		}
		
		return $data;
	}
	
	/**
	 * Callback function to validate input text for import parser
	 * 
	 * @author Michal Kliment
	 * @param type $input
	 */
	public function valid_import_parser_text($input)
	{
		$driver = $this->input->post('driver');
		
		$types = Parser_Phone_Invoice::get_parser_input_types();
		
		if (array_key_exists($driver, $types) &&
			$types[$driver] == Parser_Phone_Invoice::TYPE_TEXTAREA)
		{
			if ($input->value == "")
			{
				$input->add_error(
					'required',
					__('This field is required.')
				);
			}
		}
	}
	
	/**
	 * Callback function to validate input file for import parser
	 * 
	 * @author Michal Kliment
	 * @param type $input
	 */
	public function valid_import_parser_file($input)
	{
		$driver = $this->input->post('driver');
		
		$types = Parser_Phone_Invoice::get_parser_input_types();
		
		if (array_key_exists($driver, $types) &&
			$types[$driver] == Parser_Phone_Invoice::TYPE_UPLOAD)
		{
			$files = Parser_Phone_Invoice::get_parser_upload_files();
			
			if (array_key_exists($driver, $files))
			{
				$files_count = (int) $files[$driver];
				
				$file_nr = (int) str_replace('file_', '', $input->name);
				
				if ($file_nr <= $files_count && $input->value == "")
				{
					$input->add_error(
						'required',
						__('This field is required.')
					);
				}
			}
		}
	}
	
	/**
	 * Private function to return vat rate ID by given prices and date
	 * 
	 * @author Michal Kliment
	 * @staticvar array $vat_rates
	 * @param double $price
	 * @param double $price_vat
	 * @param DateTime $date
	 * @return integer
	 */
	private static function get_vate_rate_id($price, $price_vat, DateTime $date)
	{
		static $vat_rates = NULL;
		
		$time = $date->getTimestamp();
		
		if (!$vat_rates)
		{
			$vat_rates = array();
			
			$rates = ORM::factory('vat_rate')
				->orderby('vat_rate_perc', 'desc')
				->find_all();
			
			foreach ($rates as $vat_rate)
			{
				$vat_rates[$vat_rate->id] = array
				(
					'from' => strtotime($vat_rate->valid_from . ' 00:00:00'),
					'to' => strtotime($vat_rate->valid_to . ' 23:59:59'),
					'rate' => (1 + $vat_rate->vat_rate)
				);
			}
		}
		
		foreach ($vat_rates as $vat_rate_id => $vat_rate)
		{
			if ($time < $vat_rate['from'] || $time > $vat_rate['to'])
				continue;
			
			if (abs(($price * $vat_rate['rate']) - $price_vat) <= 0.01)
				return $vat_rate_id;
		}
		
		return NULL;
	}
	
	/**
	 * Function for import calls and for create invoice of calls from 
	 * VoIPEX rest API
	 * 
	 * @return type
	 * @author Filip Miskarik, Michal Kliment
	 */
	public static function import_voipex($date)
	{
		$count = 0;

		$phone_invoice = new Phone_invoice_Model();
		
		try
		{
			$contact_model = new Contact_Model();
			$country = new Country_Model(Settings::get('default_country'));
			
			// find first and last day of month of given date
			$date_from = date('Y-m-01', strtotime($date));;
			$date_to = date('Y-m-t', strtotime($date));
			
			// duplicity test
			if(
				$phone_invoice->check_exists_invoice(
					$date_from,
					$date_to,
					Phone_invoice_Model::TYPE_VOIPEX
				)
			)
			{
				return 0;
			}
			
			$phone_invoice->transaction_start();
			
			$api = new API_request(Settings::get(
				'voipex_api_remote_server_address') . "/v1/token"
			);
			
			$data = $api->send_request(
				"",
				API_request::METHOD_POST,
				FALSE,
				array
				(
					"username" => Settings::get(
						'voipex_api_remote_server_login'
					),
					"password" => Settings::get(
						'voipex_api_remote_server_password'
					)
				)
			);
			
			$customers_api = new API_request(
				Settings::get('voipex_api_remote_server_address')
				. "/v1/customers "
			);
			$customers_api->set_authorization_header($data->accessToken);
			$customers_data = $customers_api->send_request();
			
			$customers = array();
			$phone_groups = array();
			
			foreach ($customers_data as $customer)
			{
				if (!array_key_exists($customer->externId, $phone_groups))
				{
					$phone_groups[$customer->externId] = array();
				}
				
				$customers[$customer->id] = $customer->externId;
			}
			
			$calls_api = new API_request(
				Settings::get('voipex_api_remote_server_address')
				. "/v1/calls?"
				. http_build_query(array
				(
					'dateFrom'			=> $date_from,
					'dateTo'			=> $date_to,
					'typHistory'		=> 7,
					'showCustomerId'	=> 'true',
					'showFlags'			=> 'true',
					'showVAT'			=> 'true',
					'showUnit'			=> 'true',
				))
			);
			
			$calls_api->set_authorization_header($data->accessToken);
			$calls_data = $calls_api->send_request();
			
			$calls = array();
			foreach($calls_data as $call)
			{
				$number = explode(" ", $call->cislo_int)[0];
				
				if (
					array_key_exists($call->zakaznik, $customers) &&
					array_key_exists($customers[$call->zakaznik], $phone_groups) &&
					!in_array(
						$number, $phone_groups[$customers[$call->zakaznik]]
					)
				)
				{
					$phone_groups[$customers[$call->zakaznik]][] = $number;
				}
				
				if (!array_key_exists($number, $calls))
					$calls[$number] = array();
				
				$calls[$number][] = $call;
			}
			
			$phone_invoice->billing_period_from = $date_from;
			$phone_invoice->billing_period_to = $date_to;
			$phone_invoice->date_of_issuance = date('Y-m-d');
			$phone_invoice->type = Phone_invoice_Model::TYPE_VOIPEX;
			$phone_invoice->locked = TRUE;
			$phone_invoice->save_throwable();
			
			foreach ($phone_groups as $phone_group_id => $numbers)
			{
				$phone_group = new Phone_group_Model($phone_group_id);
				
				// delete all number from phone group
				if ($phone_group->id)
				{
					foreach ($phone_group->contacts as $contact)
					{
						$phone_group->remove($contact);
					}
				}
				
				foreach ($numbers as $number)
				{
					$contact_id = $contact_model->find_contact_id(
						Contact_Model::TYPE_PHONE,
						$number,
						$country->id
					);
				
					$contact = new Contact_Model($contact_id);
					
					if (!$contact->id)
					{
						// create new
						$contact->clear();
						$contact->type = Contact_Model::TYPE_PHONE;
						$contact->value = $number;
						$contact->save_throwable();
					
						$contact->add($country);
						$contact->save_throwable();
					}

					$count++;
					
					$phone_invoice_user = new Phone_invoice_user_Model();
					$phone_invoice_user->phone_invoice_id = $phone_invoice->id;
					$phone_invoice_user->contact_id = $contact->id;
					$phone_invoice_user->locked = TRUE;
					
					// add number to phone group
					if ($phone_group->id)
					{
						$phone_group->add($contact);
						$phone_invoice_user->phone_group_id = $phone_group->id;
					}
					
					$phone_invoice_user->save_throwable();
					
					foreach ($calls[$number] as $call)
					{
						$item = new Phone_invoice_user_item_Model();
						$item->phone_invoice_user_id = $phone_invoice_user->id;
						$item->vat_rate_id = Vat_rate_Model::STANDARD_RATE;
						$item->type = Phone_invoice_user_item_Model::TYPE_CALL;
						$item->number = $call->cislo_ext;
						$item->datetime = $call->datetime;
						$item->description = $call->destinace;
						$item->price = $call->cena;
						$item->length = $call->delka;
						$item->save_throwable();
					}
				}
				
				if ($phone_group->id)
					$phone_group->save_throwable();
			}
			
			$phone_invoice->transaction_commit();
			
			return $count;
		}
		catch (Exception $e)
		{
			$phone_invoice->transaction_rollback();
		
			return 0;
		}
	}
}
