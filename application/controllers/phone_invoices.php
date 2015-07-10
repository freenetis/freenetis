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
 * Phone_invoices_Controller managing phone invoices.
 *
 * @author Ondřej Fibich
 * @package Controller
 */
class Phone_invoices_Controller extends Controller
{
	/**
	 * Only check whether are phone invoices enabled
	 * 
	 * @author Ondrej Fibich
	 */
	public function __construct()
	{
		parent::__construct();
		
	    // phone invoices are not enabled, quit
	    if (!Settings::get('phone_invoices_enabled'))
			Controller::error(ACCESS);
	}
	
	/**
	 * Index of controller
	 * Redirects to show_all
	 */
	public function index()
	{
		url::redirect('phone_invoices/show_all');
	}

	/**
	 * Imports invoice and save it to the database.
	 * Tries to figured out which services was private and which was not.
	 */
	public function import()
	{
		if (!$this->acl_check_new('Phone_invoices_Controller', 'invoices'))
		{
			Controller::error(ACCESS);
		}

		$form = new Forge(url::base(TRUE) . url::current(true));
		
		$form->dropdown('parser')
				->label('Parser:')
				->options(Parser_Phone_Invoice::get_parsers_for_dropdown())
				->rules('required');
		
		$form->textarea('parse')
				->label('Text to parse');
		
		// directory is writable
		if (is_writable('upload'))
		{
			$form->upload('file1')
					->label('Phone invoice file')
					->rules('allow[xml,csv]')
					->new_name('phone_invoice_file_1')
					->class('invoicefiles');
			
			$form->upload('file2')
					->label('Detailed listing file')
					->rules('allow[csv]')
					->new_name('phone_invoice_file_2')
					->class('invoicefiles');
			
			$form->upload('file3')
					->label('Phone invoice details file')
					->rules('allow[csv]')
					->new_name('phone_invoice_file_3')
					->class('invoicefiles');
		}
		
		$form->checkbox('test_number_count_enabled')
				->checked(TRUE)
				->value('1')
				->label('Enable integrity test (all numbers in invoice has ' .
						'to be in extended statement)');
		
		$form->submit('Parse')->id('phone_invoices_sumit');

		if ($form->validate())
		{
			$types = Parser_Phone_Invoice::get_parser_input_types();
			$files = Parser_Phone_Invoice::get_parser_upload_files();
			
			if ($types[$form->parser->value] == Parser_Phone_Invoice::TYPE_UPLOAD &&
				$files[$form->parser->value] >= 1 &&
				!($form->file1->value))
			{
				$form->file1->add_error('requied', __('This information is required'));
			}
			else if ($types[$form->parser->value] == Parser_Phone_Invoice::TYPE_UPLOAD &&
				$files[$form->parser->value] >= 2 &&
				!($form->file2->value))
			{
				$form->file2->add_error('requied', __('This information is required'));
			}
			else if ($types[$form->parser->value] == Parser_Phone_Invoice::TYPE_UPLOAD &&
				$files[$form->parser->value] >= 3 &&
				!($form->file3->value))
			{
				$form->file3->add_error('requied', __('This information is required'));
			}
			else if ($types[$form->parser->value] == Parser_Phone_Invoice::TYPE_TEXTAREA &&
				!($form->parse->value))
			{
				$form->parse->add_error('requied', __('This information is required'));
			}
			else
			{
				$vat_rate_model = new Vat_rate_Model();
				$vat_rate_id = $vat_rate_model->get_active_vat_rate_id(NULL, Vat_rate_Model::STANDARD_RATE);
				
				if (empty($vat_rate_id))
				{
					throw new Exception('Error - missing vat rates for invoice vat date.');
				}
				
				try
				{
					$phone_invoice = new Phone_invoice_Model();
					$phone_invoice->transaction_start();

					$integrity_test = ($form->test_number_count_enabled->value == '1');

					$parser = Parser_Phone_Invoice::factory($form->parser->value);

					if ($types[$form->parser->value] == Parser_Phone_Invoice::TYPE_UPLOAD)
					{
						$file_data = file_get_contents($form->file1->value);
						unlink($form->file1->value);
						
						if ($files[$form->parser->value] >= 3)
						{
							$file_data .= file_get_contents($form->file3->value);
							unlink($form->file3->value);
						}
						if ($files[$form->parser->value] >= 2)
						{
							$file_data .= file_get_contents($form->file2->value);
							unlink($form->file2->value);
						}
						
						$data = $parser->parse($file_data, $integrity_test);
					}
					else
					{
						$data = $parser->parse($form->parse->value, $integrity_test);
					}
					
					

					// Free up memory
					$file_data = NULL;

					$phone_invoice->set_logger(FALSE);
					$phone_invoice->date_of_issuance = $data->date_of_issuance->format('Y-m-d');
					$phone_invoice->billing_period_from = $data->billing_period_from->format('Y-m-d');
					$phone_invoice->billing_period_to = $data->billing_period_to->format('Y-m-d');
					$phone_invoice->variable_symbol = $data->variable_symbol;
					$phone_invoice->specific_symbol = $data->specific_symbol;
					$phone_invoice->total_price = $data->total_price;
					$phone_invoice->tax = $data->dph;
					$phone_invoice->vat_rate_id = $vat_rate_id;
					
					// search if invoice is already in database
					if (!$phone_invoice->is_unique())
					{
						throw new Exception(__('Invoice is already in database'));
					}

					self::_set_invoice_data($data, $phone_invoice);

					//lock invoice if has only private phone groups
					if (!$phone_invoice->has_unassigned_numbers() &&
							!$phone_invoice->has_company_group())
					{
						$phone_invoice->locked = 1;
						$phone_invoice->save_throwable();
					}
					
					// redirect to edit
					$phone_invoice->transaction_commit();
					url::redirect('/phone_invoices/show/' . $phone_invoice->id . '/');
				}
				catch (Exception $e)
				{
					$phone_invoice->transaction_rollback();
					
					Log::add_exception($e);

					status::error(nl2br($e->getMessage()), $e, FALSE);
				}
			}
			
			if (file_exists($form->file1->value))
			{
				unlink($form->file1->value);
			}
			if (file_exists($form->file2->value))
			{
				unlink($form->file2->value);
			}
			if (file_exists($form->file3->value))
			{
				unlink($form->file3->value);
			}
		}
		
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->text('Import invoice');

		$view = new View('main');
		$view->title = __('Import invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/import');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	* Adds credit note to phone invoice
	*/
	public function add_credit_note()
	{
		if (!$this->acl_check_new('Phone_invoices_Controller', 'invoices'))
		{
			Controller::error(ACCESS);
		}
		
		$form = new Forge(url::base(TRUE) . url::current(true));
		
		$form->textarea('parse')
				->rules('required')
				->label('Text to parse');
		
		$form->submit('Parse')->id('phone_invoices_sumit');
		
		if ($form->validate())
		{
			$form_array = $form->as_array();
			$item_pattern = '/(.*) (\d+) (\d{2}%|-) ([-0-9,.]+)/';
			$date_pattern = '/\d{2}\.\d{2}\.\d{4}/';
			$item_result = preg_match_all($item_pattern, $form_array['parse'], $matches);
			$date_result = preg_match($date_pattern, $form_array['parse'], $date);
			
			$pay_service = array();
			$thirdparty_pay = array();
			
			if ($item_result > 0 && $date_result > 0)
			{
				try
				{
					for ($i = 0; $i < $item_result; $i++)
					{
						if ($matches[3][$i] == '-')
						{
							$thirdparty_pay[] = array
							(
								'description'	=> $matches[1][$i],
								'cost'			=> (float)(str_replace(',', '.', $matches[4][$i]))
							);
						}
						else
						{
							$pay_service[] = array
							(
								'description'	=> $matches[1][$i],
								'cost'			=> (float)(str_replace(',', '.', $matches[4][$i]))
							);
						}
					}

					$pim = new Phone_invoice_Model();
					$phone_invoice = $pim->where('variable_symbol', $matches[2][0])->find_all();

					if ($phone_invoice->count() == 0)
					{
						status::error('Cannot add credit note - No invoice with corresponding variable symbol found.');
						url::redirect('/phone_invoices/show_all');
					}

					$phone_invoice = $pim->where(array
					(
						'billing_period_from >' => $phone_invoice->current()->billing_period_from,
						'specific_symbol' => $phone_invoice->current()->specific_symbol,
						'locked' => 0
					))->find_all();

					if ($phone_invoice->count() == 0)
					{
						status::error('Cannot add credit note - No unlocked invoice with corresponding specific symbol found.');
						url::redirect('/phone_invoices/show_all');
					}

					$phone_invoice = $phone_invoice->current();
					$phone_invoice_id = $phone_invoice->id;

					$phone_invoice->transaction_start();
					
					$piu = new Phone_invoice_user_Model();
					$unknown_number = $piu->where(array('phone_invoice_id' => $phone_invoice_id))->where(array('phone_number' => ''))->find_all();
					
					$user_id = 0;
					if (count($unknown_number) > 0)
					{
						$user_id = $unknown_number->current()->id;
						$piu = $unknown_number->current();
					}
					else
					{
						$piu->phone_invoice_id = $phone_invoice_id;
						$piu->phone_number = '';
						$piu->save_throwable();
						$user_id = $piu->id;
					}

					$total = 0;
					$tax = 0;
					
					for ($i = 0; $i < count($thirdparty_pay); $i++)
					{
						$model = new Phone_thirdparty_pay_Model();
						$model->set_logger(FALSE);
						$model->phone_invoice_user_id = $user_id;
						$model->datetime = DateTime::createFromFormat('d.m.Y', $date[0])->format('Y-m-d H:i:s');
						$model->description = $thirdparty_pay[$i]['description'];
						$model->price = $thirdparty_pay[$i]['cost'];
						$model->private = '1';
						$model->number = '';
						$model->save_throwable();
						$total += $thirdparty_pay[$i]['cost'];
						$tax += $thirdparty_pay[$i]['cost'];
					}
				
					for ($i = 0; $i < count($pay_service); $i++)
					{
						$model = new Phone_pay_Model();
						$model->set_logger(FALSE);
						$model->phone_invoice_user_id = $user_id;
						$model->datetime = DateTime::createFromFormat('d.m.Y', $date[0])->format('Y-m-d H:i:s');
						$model->description = $pay_service[$i]['description'];
						$model->price = $pay_service[$i]['cost'];
						$model->private = '1';
						$model->number = '';
						$model->save_throwable();
						$total += $pay_service[$i]['cost'];
						$tax += $pay_service[$i]['cost'] * $phone_invoice->vat_rate->vat_rate;
					}

					$phone_invoice->total_price += $total;
					$phone_invoice->tax += $tax;
					$phone_invoice->save_throwable();

					$piu->fees_price += $total;
					$piu->fees_tax += $tax;
					$piu->save_throwable();

					$phone_invoice->transaction_commit();
					status::success('Credit note has been successfully added');
					url::redirect('/phone_invoices/show/' . $phone_invoice->id . '/');
				}
				catch (Exception $e)
				{
					$phone_invoice->transaction_rollback();
					Log::add_exception($e);
					status::error('Error - Cannot add credit note', $e);
				}
			}
			else
			{
				status::error('Error - Cannot read credit note - unknown format');
			}
		}
		
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->text('Add credit note to phone invoice');
		
		$view = new View('main');
		$view->title = __('Add credit note to phone invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/add_credit_note');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Shows all invoices.
	 * Enable delete invoice.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 20, $order_by = 'billing_period_from',
			$order_by_direction = 'DESC', $page_word = null, $page = 1)
	{
		if (!$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
		{
			Controller::error(ACCESS);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		// parameters control
		$allowed_order_type = array
		(
			'id', 'date_of_issuance', 'billing_period_from', 'billing_period_to',
			'variable_symbol', 'specific_symbol', 'price', 'locked', 
			'comments_count'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
		{
			$order_by = 'id';
		}
		
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		$phone_invoice_model = new Phone_invoice_Model();

		$total_invoices = $phone_invoice_model->count_all();

		if (($sql_offset = ($page - 1) * $limit_results) > $total_invoices)
		{
			$sql_offset = 0;
		}

		$invoices = $phone_invoice_model->get_all_phone_invoices(
				$sql_offset, $limit_results,
				$order_by, $order_by_direction
		);

		$grid = new Grid('phone_invoices/show_all', '', array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 20,
			'selector_min'				=> 20,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang').'/phone_invoices/show_all/'.
											$limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_invoices,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));

		$grid->order_field('id')
				->label(__('ID'));
		
		$grid->order_field('date_of_issuance')
				->label(__('Date of issue'));
		
		$grid->order_field('billing_period_from');
		
		$grid->order_field('billing_period_to');
		
		$grid->order_field('variable_symbol');
		
		$grid->order_field('specific_symbol');
		
		$grid->order_callback_field('comments_count')
				->label(__('Phone groups'))
				->callback('callback::comments_field');
		
		$grid->order_callback_field('price')
				->label(__('Price vat'))
				->callback('callback::money');

		$actions = $grid->grouped_action_field();
		
		$actions->add_conditional_action()
				->icon_action('show')
				->condition('is_locked')
				->url('phone_invoices/show');
		
		$actions->add_conditional_action()
				->icon_action('edit')
				->condition('is_not_locked')
				->url('phone_invoices/show');
		
		$actions->add_conditional_action()
				->icon_action('delete')
				->condition('is_not_locked')
				->url('phone_invoices/delete')
				->class('delete_link');

		$grid->datasource($invoices);
		
		$breadcrumbs = breadcrumbs::add()
				->text('Phone invoices');

		$view = new View('main');
		$view->title = __('Show all invoices');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/main');
		$view->content->content = new View('show_all');
		$view->content->content->headline = __('Show all invoices');
		$view->content->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Displays detail of invoice and list of phone numbers on invoice
	 * Enable assign user to each detail
	 * @param integer $phone_invoice_id
	 */
	public function show($phone_invoice_id = NULL)
	{
		if (!$this->acl_check_view('Phone_invoices_Controller', 'details'))
		{
			Controller::error(ACCESS);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice_id || !$phone_invoice->id)
		{
			url::redirect('phone_invoices');
		}

		$phone_inv_user = new Phone_invoice_user_Model();

		$grid = new Grid('phone_invoices/show', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));

		//check if there are any unassigned numbers
		$unassigned = $phone_invoice->has_unassigned_numbers();
		
		$query = $phone_inv_user->get_all_invoice_groups($phone_invoice->id);
		
		$grid->callback_field('phone_group_name')
				->label(__('Phone group'))
				->callback('callback::phone_group_field');
		
		$grid->callback_field('member_name')
				->label(__('Member'))
				->callback('callback::member_field');
		
		$grid->callback_field('type')
				->label(__('Type'))
				->callback('callback::phone_group_type_field');
		
		$grid->callback_field('services_cost')
				->label(__('Services') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money', 'print_zero');
		
		$grid->callback_field('fees_cost')
				->label(__('Fees') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money', 'print_zero');
		
		$grid->callback_field('price_private')
				->label(__('Private') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money');
		
		$grid->callback_field('price_company')
				->label(__('Company') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money');
		
		$actions = $grid->grouped_action_field();
		 
		$actions->add_action()
				->icon_action('show')
				->url('phone_invoices/show_group_details/' . $phone_invoice->id)
				->label('Show details');

		$actions->add_action()
			->icon_action('import')
			->url('phone_invoices/export/' . $phone_invoice->id)
			->label('Export');
		
		$grid->datasource($query);
		
		$dropdown_array = array
		(
			NULL => '----- '.__('Select phone number').' -----'
		);

		$query = $phone_inv_user->get_all_invoices_group($phone_invoice->id);


		for ($i = 0; $i < $query->count(); $i++)
		{
			if (!isset($dropdown_array[$query->current()->user_name]))
			{
				$dropdown_array[$query->current()->user_name] = array();
			}

			if ($query->current()->user_name != NULL)
			{
				$dropdown_array[$query->current()->user_name] += array
				(
					$query->current()->phone_number => $query->current()->phone_number
				);
			}
			else
			{
				$dropdown_array += array
				(
					$query->current()->phone_number => $query->current()->phone_number
				);
			}
			$query->next();
		}
		
		ksort($dropdown_array);
		
		
		$unassigned_pays_grid = new Grid('phone_invoices/show_details', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false,
			'form_submit_value' => __('Update pays')
		));
		
		$unassigned_pays_grid->field('id')
				->label(__('ID'));
		
		$unassigned_pays_grid->callback_field('price')
				->label('Price out of tax')
				->callback('callback::money', 'print_zero');
		
		$unassigned_pays_grid->field('description');

		$unassigned_pays_grid->form_field('id')
				->label(__('Assign phone number'))
				->type('dropdown')
				->options($dropdown_array);
		
		$unassigned_thirdparty_pays_grid = new Grid('phone_invoices/show_details', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false,
			'form_submit_value' => __('Update third party pays')
		));
		
		$unassigned_thirdparty_pays_grid->field('id')
				->label(__('ID'));
		
		$unassigned_thirdparty_pays_grid->callback_field('price')
				->callback('callback::money', 'print_zero');
		
		$unassigned_thirdparty_pays_grid->field('description');

		$unassigned_thirdparty_pays_grid->form_field('id')
				->label(__('Assign phone number'))
				->type('dropdown')
				->options($dropdown_array);
		
		$pay = new Phone_pay_Model();
		$tpay = new Phone_thirdparty_pay_Model();
		$piu_model = new Phone_invoice_user_Model();
		$unassigned_pays = $piu_model->where(array('phone_invoice_id' => $phone_invoice_id))->where(array('phone_number' => ''))->find_all();
		$pays = array();
		$thirdparty_pays = array();
		
		if ($unassigned_pays->count() > 0)
		{
			$pays = $pay->get_pays_from($unassigned_pays->current()->id);
			$thirdparty_pays = $tpay->get_thirdparty_pays_from($unassigned_pays->current()->id);
			$unassigned_pays_grid->datasource($pays);
			$unassigned_thirdparty_pays_grid->datasource($thirdparty_pays);
		}
		
		if (isset ($_POST) && count ($_POST) > 1)
		{
			$keys = array_keys($_POST['id']);
			$piu_to_delete = NULL;
			$piu_model = new Phone_invoice_user_Model();
			$piu_model->transaction_start();

			try
			{
				$normal_pays = $_POST['submit'] == __('Update pays');
				
				for ($i = 0; $i < count($_POST['id']); $i++)
				{
					if ($_POST['id'][$keys[$i]] !== "")
					{
						$piu = $piu_model->where(array('phone_number' => $_POST['id'][$keys[$i]]))->where(array('phone_invoice_id' => $phone_invoice_id))->find_all();

						$tax = 0;

						if ($normal_pays)
						{
							$pay_model = new Phone_pay_Model($keys[$i]);

							$tax = $pay_model->price * $piu->current()->phone_invoice->vat_rate->vat_rate;
						}
						else
						{
							$pay_model = new Phone_thirdparty_pay_Model($keys[$i]);

							$tax = $pay_model->price;
						}

						// Add price to selected phone group
						$upi = new Phone_invoice_user_Model($piu->current()->id);
						$upi->fees_price += $pay_model->price;
						$upi->fees_tax += $tax;
						$upi->save_throwable();

						// Remove price from "empty phone number" phone invoice
						$upi = new Phone_invoice_user_Model($pay_model->phone_invoice_user_id);
						$upi->fees_price -= $pay_model->price;
						$upi->fees_tax -= $tax;
						$upi->save_throwable();

						$piu_to_delete = $pay_model->phone_invoice_user_id;
						$pay_model->phone_invoice_user_id = $piu->current()->id;
						$pay_model->save_throwable();
					}
				}
			
				// delete unused phone invoice user
				$pay_model = new Phone_pay_Model();
				$thirdparty_pay_model = new Phone_thirdparty_pay_Model();
			
				if ($piu_to_delete !== NULL && 
					$pay_model->where(array('phone_invoice_user_id' => $piu_to_delete))->count_all() == 0 &&
					$thirdparty_pay_model->where(array('phone_invoice_user_id' => $piu_to_delete))->count_all() == 0)
				{
					$piu_model->delete_throwable($piu_to_delete);
				}
				
				$piu_model->transaction_commit();
				status::success('Phone number has been assigned');

				url::redirect('phone_invoices/show/' . $phone_invoice_id);
			}
			catch (Exception $e)
			{
				$piu_model->transaction_rollback();
				
				Log::add_exception($e);

				status::error('Cannot assign phone number', $e, FALSE);
			}
		}
		
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->text(__('Phone invoice') . ' (' . $phone_invoice->id . ')');

		$view = new View('main');
		$view->title = __('Detail of invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/show');
		$view->content->phone_invoice = $phone_invoice;
		$view->content->unassigned = $unassigned;
		$view->content->grid = $grid;
		
		$view->content->unassigned_pays_grid = $unassigned_pays_grid;
		$view->content->unassigned_thirdparty_pays_grid = $unassigned_thirdparty_pays_grid;
		$view->content->unassigned_pays_count = count($pays);
		$view->content->unassigned_thirdparty_pays_count = count($thirdparty_pays);
		
		$view->render(TRUE);
	}

	/**
	 * Deletes invoice
	 * 
	 * @param integer $phone_invoice_id
	 */
	public function delete($phone_invoice_id = 0)
	{
		if (!$this->acl_check_delete('Phone_invoices_Controller', 'invoices'))
		{
			Controller::error(ACCESS);
		}

		if (intval($phone_invoice_id) <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice->id)
		{
			Controller::error(RECORD);
		}

		$phone_invoice->delete();
		
		status::success('Phone invoice has been deleted');
		url::redirect('phone_invoices');
	}

	/**
	 * (Un)Lock invoice for editing
	 * 
	 * @param integer $phone_invoice_id
	 */
	public function lock_set($phone_invoice_id = 0)
	{
		if (!$this->acl_check_new('Phone_invoices_Controller', 'lock'))
		{
			Controller::error(ACCESS);
		}

		if (intval($phone_invoice_id) <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice->id)
		{
			Controller::error(RECORD);
		}
		
		if ($phone_invoice->is_paid_company() &&
				$phone_invoice->is_paid_private())
		{
			Controller::error(ACCESS);
		}

		//check for unassigned numbers
		if ($phone_invoice->has_unassigned_numbers())
		{
			status::error('Assign unknown numbers to phone groups before locking the invoice.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
		
		//cannot unlock invoice with only private phone groups
		/*if (!$phone_invoice->has_company_group() &&
				$phone_invoice->locked == 1)
		{
			status::error('Cannot unlock invoice with private phone groups only.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}*/
		
		$phone_invoice->locked = !$phone_invoice->locked;
		$phone_invoice->save();
		
		status::success(
				__('Phone invoice has been') . ' ' .
				__('' . (!$phone_invoice->locked ? 'un' : '') . 'locked'),
				FALSE
		);
		
		url::redirect('phone_invoices/show/' . $phone_invoice_id);
	}

	/**
	 * Sends warning to company users which numbers are on invoice.
	 * @see Mail_messages_Model
	 * @param integer $phone_invoice_id
	 */
	public function post_mail_warning($phone_invoice_id = 0)
	{
		if (!$this->acl_check_new('Phone_invoices_Controller', 'mail_warning'))
		{
			Controller::error(ACCESS);
		}

		if (intval($phone_invoice_id) <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice->id)
		{
			Controller::error(RECORD);
		}

		$mail_messsage_model = new Mail_message_Model();
		
		try
		{
			$mail_messsage_model->transaction_start();

			foreach ($phone_invoice->phone_invoice_users as $phone_invoice_user)
			{
				$phone_group = $phone_invoice_user->contact->phone_groups->current();
				
				if (empty($phone_group) || 
						$phone_group->type == Phone_group_Model::TYPE_PRIVATE)
				{
					continue;
				}
				
				$user = $phone_invoice_user->contact->users->current();

				Mail_message_Model::create(
						$this->user_id, $user->id, 
						mail_message::format(
							'phone_invoice_warning_subject', array
							(
								$phone_invoice_user->phone_number,
								$phone_invoice->billing_period_from,
								$phone_invoice->billing_period_to
							)
						), mail_message::format(
							'phone_invoice_warning', array
							(
								$phone_invoice_user->phone_number,
								url_lang::base() . 'phone_invoices/show_user_details/' .
								$phone_invoice_user->id
							)
						), 1
				);
			}
			
			$mail_messsage_model->transaction_commit();
			status::success('Users has been warned about invoice.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
		catch (Exception $e)
		{
			$mail_messsage_model->transaction_rollback();
			log::add_exception($e);
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
	}

	/**
	 * Discount private services price from users credit in company phone groups
	 * 
	 * @param integer $phone_invoice_id
	 */
	public function pay($phone_invoice_id = 0)
	{
		if (!Settings::get('finance_enabled') || 
				!$this->acl_check_new('Phone_invoices_Controller', 'pay'))
		{
			Controller::error(ACCESS);
		}

		if (intval($phone_invoice_id) <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice->id)
		{
			Controller::error(RECORD);
		}
		
		// is not locked?
		if (!$phone_invoice->locked)
		{
			status::warning('Invoice has to be locked for this operation.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
		
		// already payed?
		if ($phone_invoice->is_paid_company())
		{
			status::warning('Private services already discounted.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
		
		// accounts
		$account_model = new Account_Model();

		$operating_id = $account_model->where(array(
			'account_attribute_id'	=> Account_attribute_Model::OPERATING
		))->find()->id;

		try
		{
			$phone_invoice->transaction_start();
			
			// for each number in invoice
			foreach ($phone_invoice->phone_invoice_users as $piu)
			{
				//is in company phone group?
				if ($piu->contact->phone_groups->current()->type == 
						Phone_group_Model::TYPE_PRIVATE)
					continue;
				
				//private price = 0
				$price = $piu->get_private_price();
				
				if ($price == 0)
					continue;
				
				// account
				$credit_id = $account_model->where(array
				(
					'member_id'				=> $piu->contact->users->current()->member_id,
					'account_attribute_id'	=> Account_attribute_Model::CREDIT
				))->find()->id;

				// add transfer
				$transfer_id = Transfer_Model::insert_transfer(
					$credit_id, $operating_id, null, null,
					$this->session->get('user_id'),
					null, date('Y-m-d'), date('Y-m-d H:i:s'),
					__('Phone invoice') . ' ' . $phone_invoice->id,
					$price
				);

				// add to user
				$piu->transfer_id = $transfer_id;
				$piu->save_throwable();
			}
			
			// commit
			$phone_invoice->transaction_commit();
			
			status::success(
					'Prices of private services has been discounted ' .
					'from phone keepers credit accounts.'
			);
		}
		catch (Kohana_Database_Exception $e)
		{
			$phone_invoice->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - cannot discount private services', $e);
		}
		
		url::redirect('phone_invoices/show/' . $phone_invoice_id);
	}
	
	/**
	 * Generates invoices for given phone invoice
	 * 
	 * @author Michal Kliment, Jan Dubina
	 * @param integer $phone_invoice_id
	 */
	public function generate_invoices($phone_invoice_id = NULL)
	{
		// bad parameter
		if (!$phone_invoice_id)
			Controller::warning (PARAMETER);
		
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);
		
		// record doesn't exist
		if (!$phone_invoice->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices'))
			Controller::error (ACCESS);
		
		$date_inv = date('Y-m-d');
			
		/*try
		{
			$vat_rate_model = new Vat_rate_Model();
		
			$vat_rate_id = $vat_rate_model->get_active_vat_rate_id(
				$date_inv,
				Vat_rate_Model::STANDARD_RATE
			);
			
			$phone_invoice_user_model = new Phone_invoice_user_Model();
		
			$phone_groups = $phone_invoice_user_model->get_all_invoice_groups(
				$phone_invoice->id
			);
			
			foreach ($phone_groups as $phone_group)
			{
				if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
					continue;

				$phone_group_users = $phone_invoice_user_model->get_all_invoice_group_users(
					$phone_invoice->id,
					$phone_group->id
				);

				$invoice = NULL;

				foreach ($phone_group_users as $phone_group_user)
				{
					if ($phone_group_user->total_price == 0)
						continue;

					$no_tax_price = round($phone_group_user->services_no_tax_price, 2);

					$price = round($phone_group_user->total_price, 2) - $no_tax_price;

					if (!$invoice)
					{
						$member = new Member_Model($phone_group->member_id);

						// get autogen invoice
						$invoice = Invoices_Controller::get_autogen_invoice_for_member(
							$member,
							$phone_invoice->billing_period_from,
							$phone_invoice->billing_period_to,
							$date_inv
						);
					}
				}
			}
		}
		catch (Exception $e)
		{
			
		}*/
	}

	/**
	 * Creates invoice for all private phone groups in phone invoice
	 * 
	 * @param integer $phone_invoice_id
	 */
	public function invoice($phone_invoice_id = 0)
	{
		if (!Settings::get('finance_enabled') || 
				!Settings::get('vpn_invoicing_enabled') ||
				!$this->acl_check_new('Phone_invoices_Controller', 'invoice'))
		{
			Controller::error(ACCESS);
		}

		if (intval($phone_invoice_id) <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice->id)
		{
			Controller::error(RECORD);
		}
		
		// already payed?
		if ($phone_invoice->is_paid_private())
		{
			status::warning('Private phone groups already invoiced.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}

		//check for unassigned numbers
		if ($phone_invoice->has_unassigned_numbers())
		{
			status::error('Assign unknown numbers to phone groups before invoicing.');
			url::redirect('phone_invoices/show/' . $phone_invoice_id);
		}
		
		$phone_invoice_user_model = new Phone_invoice_user_Model();
		$groups = $phone_invoice_user_model->get_all_invoice_groups($phone_invoice->id);
		
		//get vat rate id for zero rate
		$vat_rate_model = new Vat_rate_Model();
		$zero_vat_rate_id = $vat_rate_model->get_active_vat_rate_id($phone_invoice->billing_period_to, 
																	Vat_rate_Model::ZERO_RATE);	
		
		// for each group in invoice
		foreach ($groups as $group)
		{
			$phone_group = new Phone_group_Model($group->phone_group_id);

			//is in company phone group?
			if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				continue;
			
			//get price for pays
			$price_pays = 0;

			foreach ($phone_invoice->phone_invoice_users as $piu)
			{
				if ($piu->contact->phone_groups->current()->id == $phone_group->id)
				{
					//is phone group already invoiced?
					if (!empty($piu->invoice_id))
						continue 2;

					foreach ($piu->phone_pays as $pay)
					{
						$price_pays += $pay->price;
					}
				}
			}
			
			//if theres nothing to invoice
			if ($group->price_private == 0 && $price_pays == 0)
				continue;

			$services_item = null;
			
			if ($group->price_private != 0)
			{
				//create invoice item - services
				$services_item = new Invoice_item_Model();
				$services_item->name = __('Mobile telecommunication services charge') . 
										' (' . 
										__(date('F', strtotime($phone_invoice->billing_period_from))) . 
										')';
				$services_item->account_id = Settings::get('bookkeeping_account_vpn');
				$services_item->quantity = 1;
				$services_item->service = 1;
				$services_item->price = $group->price_private - $price_pays;
				$services_item->vat_included = 1;
				$services_item->vat_rate_id = $phone_invoice->vat_rate_id;
			}

			$pays_item = null;
			
			if ($price_pays != 0)
			{
				//create invoice item 
				$pays_item = new Invoice_item_Model();
				$pays_item->name = __('Third party mobile telecommunication services') . 
									' (' . 
									__(date('F', strtotime($phone_invoice->billing_period_from))) . 
									')';
				$pays_item->account_id = Settings::get('bookkeeping_account_vpn');
				$pays_item->quantity = 1;
				$pays_item->service = 1;
				$pays_item->price = $price_pays;
				$pays_item->vat_included = 1;
				$pays_item->vat_rate_id = $zero_vat_rate_id;
			}

			try
			{
				$phone_invoice->transaction_start();
				
				//get invoice model
				$invoice = Invoices_Controller::get_autogen_invoice_for_member_todo($phone_group->member_id);
				$invoice->account_id = Settings::get('bookkeeping_account_vpn');
				$invoice->save_throwable();

				//add invoice_id to phone invoice users
				foreach ($phone_invoice->phone_invoice_users as $piu)
				{
					if ($piu->contact->phone_groups->current()->id == $phone_group->id)
					{
						$piu->invoice_id = $invoice->id;
						$piu->save_throwable();
					}
				}
					
				if (!empty($services_item))
				{
					//set invoice_id in invoice item
					$services_item->invoice_id = $invoice->id;
					$services_item->save_throwable();
					
					//create transfers for services invoice item
					Transfers_Controller::create_transfers_for_invoice_item($services_item->id);
				}

				if (!empty($pays_item))
				{
					//set invoice_id in pays item
					$pays_item->invoice_id = $invoice->id;
					$pays_item->save_throwable();

					//create transfers for pays invoice item
					Transfers_Controller::create_transfers_for_invoice_item($pays_item->id);
				}
				
				Transfers_Controller::update_rounding_transfer_for_invoice($invoice->id);

				// commit
				$phone_invoice->transaction_commit();
			}
			catch (Kohana_Database_Exception $e)
			{
				$phone_invoice->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cannot invoice private phone groups', $e);
				url::redirect('phone_invoices/show/' . $phone_invoice_id);
			}
		}

		status::success('Private phone groups have been successfully invoiced.');
		url::redirect('phone_invoices/show/' . $phone_invoice_id);
	}
	
	/**
	 * Displays detail of invoice for phone group
	 * 
	 * @param integer $phone_invoice_id
	 * @param integer $phone_invoice_user_id
	 */
	public function show_group_details($phone_invoice_id = NULL, $phone_group_id = NULL)
	{
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice_id || !$phone_invoice->id)
		{
			Controller::error(PARAMETER);
		}
		
		$phone_group = new Phone_group_Model($phone_group_id);

		if (!$phone_group_id || !$phone_group->id)
		{
			Controller::error(PARAMETER);
		}
		
		if (!$this->acl_check_view('Phone_groups_Controller', 'phone_groups', 
									$phone_group->member_id) ||
			!$this->acl_check_view('Phone_invoices_Controller', 'user_invoices', 
									$phone_group->member_id))
		{
			Controller::error(ACCESS);
		}
		
		$grid = new Grid('phone_invoices/show_group_details', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));

		$phone_inv_user_model = new Phone_invoice_user_Model();
		$query = $phone_inv_user_model->get_all_invoice_group_users($phone_invoice->id, 
																	$phone_group->id);

		//calculate total price for group
		$services = 0;
		$services_vat = 0;
		$fees = 0; 
		$fees_vat = 0;
		
		foreach ($query as $number)
		{
			$services += $number->services_price;
			$services_vat += $number->services_price_tax;
			$fees += $number->fees_price; 
			$fees_vat += $number->fees_price_tax;
		}
		
		$invoice_id = $number->invoice_id;
		
		if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			$grid->callback_field('filled')
					->label('')
					->callback('callback::phone_invoice_user_state');
		}
		
		$grid->callback_field('user_name')
				->label('User')
				->callback('callback::user_field');
		
		$grid->field('phone_number')
				->label(__('Phone number'));

		$grid->callback_field('total_price_no_vat')
			->label(__('Items not subject to VAT'))
			->callback('callback::money', 'print_zero', 'no_transfer');

		$grid->callback_field('total_price')
				->label(__('Items subject to VAT') . '&nbsp;' . help::hint('price_without_tax'))
				->callback('callback::money', 'print_zero', 'no_transfer');
		
		$grid->callback_field('total_vat')
				->label(__('Total vat'))
				->callback('callback::money', 'print_zero', 'no_transfer');

		$grid->callback_field('total_price_vat')
				->label(__('Total price with vat') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money', 'print_zero', 'no_transfer');
		
		if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			$grid->callback_field('price_private')
				->label(__('Private') . '&nbsp;' . help::hint('price_tax'))
				->callback('callback::money', 'print_zero', 'no_transfer');
			
			$grid->callback_field('price_company')
					->label(__('Company') . '&nbsp;' . help::hint('price_tax'))
					->callback('callback::money', 'print_zero', 'no_transfer');
		}
		
		$actions = $grid->grouped_action_field();
		
		if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			$actions->add_conditional_action()
				->icon_action('show')
				->condition('is_locked_or_filled')
				->url('phone_invoices/show_user_details')
				->label('Show details');
		
			$actions->add_conditional_action()
				->icon_action('edit')
				->condition('is_not_locked_and_not_filled')
				->url('phone_invoices/show_user_details')
				->label('Edit');
			
			$actions->add_action('transfer_id')
				->icon_action('money')
				->url('transfers/show')
				->label('Show transfer');
		}
		else
		{
			$actions->add_action()
				->icon_action('show')
				->url('phone_invoices/show_user_details')
				->label('Show details');
		}

		$actions->add_action()
			->icon_action('import')
			->label('Export')
			->url('phone_invoices/export_user_details');
		
		$grid->datasource($query);
		
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show/' . $phone_invoice->id, 
						__('Phone invoice') . ' (' . $phone_invoice->id . ')',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->text($phone_group->name);

		$view = new View('main');
		$view->title = __('Detail of invoice for phone group') . ' ' . $phone_group->name;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/show_group_details');
		$view->content->phone_invoice = $phone_invoice;
		$view->content->phone_group = $phone_group;
		$view->content->services = $services;
		$view->content->services_vat = $services_vat;
		$view->content->fees = $fees;
		$view->content->fees_vat = $fees_vat;
		$view->content->invoice_id = $invoice_id;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Exports detail of invoice for phone group
	 *
	 * @param integer $phone_invoice_id
	 * @param integer $phone_invoice_group_id
	 */
	public function export($phone_invoice_id = NULL, $phone_group_id = NULL)
	{
		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice_id || !$phone_invoice->id)
		{
			Controller::error(PARAMETER);
		}

		$phone_group = new Phone_group_Model($phone_group_id);

		if (!$phone_group_id || !$phone_group->id)
		{
			Controller::error(PARAMETER);
		}

		if (!$this->acl_check_view('Phone_groups_Controller', 'phone_groups',
				$phone_group->member_id) ||
			!$this->acl_check_view('Phone_invoices_Controller', 'user_invoices',
				$phone_group->member_id))
		{
			Controller::error(ACCESS);
		}

		$form = new Forge();

		$form->group('Select type');

		$form->dropdown('type')
			->options(array
			(
				'html' => __("HTML invoice"),
				'pdf'   => __("PDF invoice")
			))->rules('required');

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$this->redirect('export/phone_invoice_group_'.$form_data['type'].'/'.$phone_invoice_id.'/'.$phone_group_id);
		}

		$title = __("Export");

		$breadcrumbs = breadcrumbs::add()
			->link('phone_invoices/show_all', 'Phone invoices',
				$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
			->link('phone_invoices/show/' . $phone_invoice->id,
				__('Phone invoice') . ' (' . $phone_invoice->id . ')',
				$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
			->disable_translation()
			->link('phone_invoices/show_group_details/'.$phone_invoice->id.'/'.$phone_group->id,
				$phone_group->name)
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Exports details of user in phone group
	 *
	 * @param integer $phone_invoice_user_id
	 */
	public function export_user_details($phone_invoice_user_id = NULL)
	{
		if (!$phone_invoice_user_id || !is_numeric($phone_invoice_user_id))
		{
			Controller::warning(PARAMETER);
		}

		$phone_inv_user = new Phone_invoice_user_Model($phone_invoice_user_id);

		if (!$phone_inv_user->id)
		{
			Controller::error(RECORD);
		}

		//check if the contact is assigned to phone group
		if (isset($phone_inv_user->contact->phone_groups->current()->id))
		{
			$phone_group = $phone_inv_user->contact->phone_groups->current();

			$user = $phone_inv_user->contact->users->current();
		}
		else
			Controller::error (PARAMETER);

		if (!$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
		{
			Controller::error(ACCESS);
		}

		$phone_inv_user = new Phone_invoice_user_Model($phone_invoice_user_id);
		$phone_invoice = $phone_inv_user->phone_invoice;

		$form = new Forge();

		$form->group('Select type');

		$form->dropdown('type')
			->options(array
			(
				'html' => __("HTML invoice"),
				'pdf'   => __("PDF invoice")
			))->rules('required');

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$this->redirect('export/phone_invoice_user_'.$form_data['type'].'/'.$phone_invoice_user_id);
		}

		$title = __("Export");

		$breadcrumbs = breadcrumbs::add()
			->link('phone_invoices/show_all', 'Phone invoices',
				$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
			->link('phone_invoices/show/' . $phone_invoice->id,
				__('Phone invoice') . ' (' . $phone_invoice->id . ')',
				$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
			->link('phone_invoices/show_group_details/' . $phone_invoice->id .
				'/' . $phone_group->id,
				$phone_group->name,
				$this->acl_check_view('Phone_invoices_Controller',
					'user_invoices', $phone_group->member_id))
			->link('phone_invoices/show_user_details/'.$phone_invoice_user_id,
				$phone_inv_user->phone_number . ' (' . $user->name .
				' ' . $user->surname . ')',
				$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	 * Displays detail of invoice for phone group. 
	 * Has switched parameters so it can be used in grid actions.
	 * 
	 * @param integer $phone_invoice_user_id
	 * @param integer $phone_invoice_id
	 */
	public function show_group_details2($phone_group_id = NULL, $phone_invoice_id = NULL)
	{
		$this->show_group_details($phone_invoice_id, $phone_group_id);
	}
	
	/**
	 * Displays unknown phone numbers for invoice 
	 * 
	 * @param integer $phone_invoice_id
	 */
	public function show_unknown_group($phone_invoice_id = NULL)
	{
		if (!$this->acl_check_view('Phone_invoices_Controller', 'details'))
		{
			Controller::error(ACCESS);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_id);

		if (!$phone_invoice_id || !$phone_invoice->id)
		{
			Controller::error(PARAMETER);
		}
		
		$grid = new Grid('phone_invoices/show_unknown_details', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));

		$phone_inv_user = new Phone_invoice_user_Model();
		$query = $phone_inv_user->get_all_invoices_unknown_group($phone_invoice->id);

		//calculate total price for group
		$total_price = 0;
		$total_price_vat = 0;
		
		foreach ($query as $number)
		{
			$total_price += $number->price;
			$total_price_vat += $number->price_vat;
		}
		
		$grid->field('phone_number')
				->label(__('Phone number'));
		
		$grid->callback_field('user_name')
				->label('User')
				->callback('callback::user_field');
		
		$grid->callback_field('price')
				->label(__('Price'))
				->callback('callback::money', 'print_zero');
		
		$grid->callback_field('price_vat')
				->label(__('Price VAT'))
				->callback('callback::money', 'print_zero');
		
		$actions = $grid->grouped_action_field();
		 
		$actions->add_conditional_action()
				->condition('number_can_be_assigned')
				->icon_action('user_add')
				->url('phone_invoices/assign_user_or_group')
				->label('Assign user or group');
		
		$grid->datasource($query);
		
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show', 
						__('Phone invoice') . ' (' . $phone_invoice->id . ')',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->disable_translation()
				->text(__('Unassigned phone numbers'));

		$view = new View('main');
		$view->title = __('Unassigned phone numbers');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/show_unknown_group');
		$view->content->phone_invoice = $phone_invoice;
		$view->content->total_price = $total_price;
		$view->content->total_price_vat = $total_price_vat;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Assigns users contact to phone group.
	 * Creates new contact model and adds it to user if needed.
	 * 
	 * @param integer $phone_invoice_user_id
	 * @param string $detail_of
	 */
	public function assign_user_or_group($phone_invoice_user_id)
	{
		if (!$this->acl_check_new('Phone_invoices_Controller', 'invoices') ||
				!$this->acl_check_new('Users_Controller', 'additional_contacts') || 
				!$this->acl_check_new('Phone_groups_Controller', 'phone_groups'))
		{
			Controller::error(ACCESS);
		}
		
		$phone_invoice_user = new Phone_invoice_user_Model($phone_invoice_user_id);
		
		if (!$phone_invoice_user_id || !$phone_invoice_user->id)
		{
			Controller::error(PARAMETER);
		}

		if (empty($phone_invoice_user->phone_number))
		{
			Controller::error(ACCESS);
		}

		$phone_invoice = new Phone_invoice_Model($phone_invoice_user->phone_invoice_id);
		
		//get contact model
		if (!empty($phone_invoice_user->contact_id))
		{
			$contact =  $phone_invoice_user->contact;
		}
		else 
		{
			$contact_model = new Contact_Model();
			$contact_id = $contact_model->find_contact_id(Contact_Model::TYPE_PHONE,
															phone::get_phone_number($phone_invoice_user->phone_number, false));
			
			if ($contact_id)
			{
				$contact = new Contact_Model($contact_id);
				$country = $contact->countries->current();
				
				// check country code
				if (phone::get_phone_number($phone_invoice_user->phone_number) !=
						$country->country_code . $contact->value)
					$contact = null;
			}
			else
				$contact = null;
		}
		
		//get user model
		$user = null;
		
		if (!empty($contact) && count($contact->users) != 0)
			$user = $contact->users->current();
		
		//if contact already exists and is assigned to phone group
		if (!empty($contact) && !empty($user) && count($contact->phone_groups) == 1)
		{
			$phone_invoice_user->contact_id = $contact->id;
			
			if ($phone_invoice_user->save())
			{
				// success
				status::success('Phone number has been successfully assigned to phone group.');
				$this->redirect('phone_invoices/show/' . $phone_invoice_user->phone_invoice_id);
			}
			
			status::error('Error - cannot assign phone number to group.');
			$this->redirect('phone_invoices/show/' . $phone_invoice_user->phone_invoice_id);
		}
		
		//get dropdown options
		if (empty($user))
			$users = ORM::factory('user')->select_list('id', 'CONCAT(name, \' \', surname)');
		
		$phone_groups = ORM::factory('phone_group')->select_list('id', 'name');
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		if (empty($user))
		{
			$this->form->dropdown('user_id')
					->label('User')
					->rules('required')
					->options($users)
					->style('width:200px');
		}
		
		$this->form->dropdown('phone_group_id')
				->label('Phone group')
				->rules('required')
				->options($phone_groups)
				->style('width:200px');

		$this->form->submit('Add');
		

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// get phone group
			$phone_group = new Phone_group_Model($form_data['phone_group_id']);
			
			try
			{
				$phone_group->transaction_start();
				
				if (empty($contact))
				{
					$phone_number = phone::get_phone_number($phone_invoice_user->phone_number, 
																false);
					$country_model = new Country_Model();
					$country_id = $country_model->find_phone_country_id($phone_number);
					$country = new Country_Model($country_id);
					$phone_number = substr($phone_number, strlen($country->country_code));
					
					$contact = new Contact_Model();
					$contact->type = Contact_Model::TYPE_PHONE;
					$contact->value = $phone_number;
					$contact->add($country);
					$contact->save_throwable();
					
					$phone_invoice_user->contact_id = $contact->id;
					$phone_invoice_user->save_throwable();
				}
				
				if (empty($user))
				{
					$user = new User_Model($form_data['user_id']);
					$user->add($contact);
					$user->save_throwable();
				}
				
				$phone_group->add($contact);
				$phone_group->save_throwable();
				
				$phone_group->transaction_commit();
			}
			catch (Exception $e)
			{
				$phone_group->transaction_rollback();
				status::error('Error - cannot assign phone number to group.');
				$this->redirect('phone_invoices/show/' . $phone_invoice_user->phone_invoice_id);
			}
			
			// success
			status::success('Phone number has been successfully assigned to phone group.');
			$this->redirect('phone_invoices/show/' . $phone_invoice_user->phone_invoice_id);
		} 
		else 
		{
			$users_name_string = empty($user) ? '' : 
							' (' . $user->name . ' ' . $user->surname . ')';
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show/' . $phone_invoice->id, 
						__('Phone invoice') . ' (' . $phone_invoice->id . ')',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->disable_translation()
				->link('phone_invoices/show_unknown_group/' . $phone_invoice->id, 
						__('Unassigned phone numbers'),
						$this->acl_check_view('Phone_invoices_Controller', 'details'))
				->text(__('Assign phone number'));

			$view = new View('main');
			$view->title = __('Assign phone number') . ' ' . 
							$phone_invoice_user->phone_number;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Assign phone number') . ' ' . 
										$phone_invoice_user->phone_number . 
										$users_name_string;
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Show details of phone number on invoice.
	 * Show sum of price of each service.
	 * Show payment which has to be done by user.
	 * Show detail extract of services, enable to set or unset private services
	 * @param integer $phone_invoice_user_id
	 * @param string $detail_of
	 */
	public function show_user_details($phone_invoice_user_id = 0, $detail_of = 'calls')
	{
		$detail_of_arrgs = array
		(
			'calls', 'fixed_calls', 'pays', 'connections', 'thirdparty_pays', 'vpn_calls',
			'sms_messages', 'roaming_sms_messages'
		);

		$detail_of_arrgs_intelligent_search = array
		(
			'calls', 'fixed_calls', 'sms_messages', 'roaming_sms_messages'
		);

		if (!$phone_invoice_user_id || !is_numeric($phone_invoice_user_id))
		{
			Controller::warning(PARAMETER);
		}

		if (array_search($detail_of, $detail_of_arrgs) === false)
		{
			url::redirect(
					'phone_invoices/show_details/' .
					$phone_invoice_user_id . '/calls'
			);
		}

		$phone_inv_user = new Phone_invoice_user_Model($phone_invoice_user_id);

		if (!$phone_inv_user->id)
		{
			Controller::error(RECORD);
		}

		//check if the contact is assigned to phone group
		if (isset($phone_inv_user->contact->phone_groups->current()->id))
		{
			$phone_group = $phone_inv_user->contact->phone_groups->current();
			
			$user = $phone_inv_user->contact->users->current();
		}
		else
			Controller::error (PARAMETER);

		if (!$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
		{
			Controller::error(ACCESS);
		}
		
		// save locking by user
		if ($_POST && array_key_exists('phone_user_invoice_lock', $_POST) &&
				$phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			$phone_inv_user->locked = ($_POST['phone_user_invoice_lock'] ==  'lock') ? 1 : 0;
			$phone_inv_user->save();
			unset($_POST['phone_user_invoice_lock']);
		}

		$phone_invoice = $phone_inv_user->phone_invoice;
		$user = $phone_inv_user->contact->users->current();

		$grid = new Grid('phone_invoices/show_details', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));
		
		$grid->field('id')
				->label(__('ID'));
		
		$grid->field('datetime')
				->label(__('Date'));

		$heading = null;
		
		$edit_enabled = ($phone_group->type == Phone_group_Model::TYPE_COMPANY && ((
			$this->acl_check_edit('Phone_invoices_Controller', 'dumps') &&
			!$phone_invoice->is_paid_company()
		) || (
			$phone_invoice->locked == 0 &&
			$phone_inv_user->locked == 0 &&
			$this->acl_check_edit(
					'Phone_invoices_Controller', 'dumps', $member_id
			)
		)));

		switch ($detail_of)
		{
			case 'calls':
				$call = new Phone_call_Model();

				$grid->callback_field('number')->label(__('Called number'))
						->callback('callback::phone_number_field');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$call->set_calls_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->field('length');
				
				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('period')
						->callback('callback::phone_period_field');
				
				$grid->field('description');

				$grid->datasource($call->get_calls_from($phone_inv_user->id));

				$heading = __('Calls');
				break;
			case 'fixed_calls':
				$call = new Phone_fixed_call_Model();

				$grid->callback_field('number')
						->label(__('Called number'))
						->callback('callback::phone_number_field');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$call->set_fixed_calls_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->field('length');
				
				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('period')
						->callback('callback::phone_period_field');
				
				$grid->field('destiny')
						->label('Destination');

				$grid->datasource($call->get_fixed_calls_from($phone_inv_user->id));

				$heading = __('Fixed calls');
				break;
			case 'vpn_calls':
				$call = new Phone_vpn_call_Model();

				$grid->callback_field('number')
						->label('Called number')
						->callback('callback::phone_number_field');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$call->set_vpn_calls_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->field('length');
				
				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('period')
						->callback('callback::phone_period_field');
				
				$grid->field('group');

				$grid->datasource($call->get_vpn_calls_from($phone_inv_user->id));

				$heading = __('VPN calls');
				break;
			case 'sms_messages':
				$sms = new Phone_sms_message_Model();

				$grid->callback_field('number')
						->callback('callback::phone_number_field');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$sms->set_sms_mesages_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
								
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('period')
						->callback('callback::phone_period_field');
				
				$grid->field('description');

				$grid->datasource($sms->get_sms_mesages_from($phone_inv_user->id));

				$heading = __('SMS messages');
				break;
			case 'roaming_sms_messages':
				$sms = new Phone_roaming_sms_message_Model();

				$grid->callback_field('number')
					->callback('callback::phone_number_field');

				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
								
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				$grid->field('roaming_zone');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$sms->set_roaming_sms_messages_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false);
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->datasource($sms->get_roaming_sms_messages_from($phone_inv_user->id));

				$heading = __('Roaming SMS messages');
				break;
			case 'pays':
				$pay = new Phone_pay_Model();

				$grid->callback_field('number')
						->callback('callback::phone_number_field');
				
				$grid->callback_field('price')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');

				$grid->field('description');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$pay->set_pays_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->datasource($pay->get_pays_from($phone_inv_user->id));

				$heading = __('Pays');
				break;
			case 'thirdparty_pays':
				$pay = new Phone_thirdparty_pay_Model();
				
				$grid->callback_field('number')
						->callback('callback::phone_number_field');

				$grid->callback_field('price')
						->callback('callback::money');
				
				$grid->field('description');

				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$pay->set_thirdparty_pays_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')
							->order(false)
							->callback('callback::phone_private_checkbox');
				}
				else
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->datasource($pay->get_thirdparty_pays_from($phone_inv_user->id));

				$heading = __('Third party pays');
				break;
			case 'connections':
				$conn = new Phone_connection_Model();

				$grid->field('transfered');
				
				$grid->callback_field('period')
						->callback('callback::phone_period_field');
				
				$grid->field('apn')
						->label('APN');
				
				$grid->callback_field('price')
						->callback('callback::money', 'print_zero');
				
				$grid->callback_field('price_vat')
						->label('Price VAT')
						->callback('callback::money', 'print_zero');
				
				if ($edit_enabled)
				{
					if ($_POST && count($_POST))
					{
						$conn->set_connections_private($phone_inv_user->id, @$_POST['private']);
					}

					$grid->form_field('private')
							->type('checkbox')->order(false);
				}
				elseif ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
				{
					$grid->callback_field('private')
							->callback('callback::phone_invoice_private_field_locked');
				}

				$grid->datasource($conn->get_connections_from($phone_inv_user->id));

				$heading = __('Connections');
				break;
		}

		$prices = $phone_inv_user->get_prices();
		
		if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			$price_private = $prices->phone_calls_private +
				$prices->phone_fixed_calls_private +
				$prices->phone_vpn_calls_private +
				$prices->phone_connections_private +
				$prices->phone_sms_messages_private +
				$prices->phone_roaming_sms_messages_private +
				$prices->phone_pays_private +
				$prices->phone_thirdparty_pays_private;
			
			$price_company = $prices->phone_calls_company +
					$prices->phone_fixed_calls_company +
					$prices->phone_vpn_calls_company +
					$prices->phone_connections_company +
					$prices->phone_sms_messages_company +
					$prices->phone_roaming_sms_messages_company +
					$prices->phone_pays_company +
					$prices->phone_thirdparty_pays_company +
					$phone_inv_user->fees_price;
			
			$price = $phone_inv_user->services_price + 
						$phone_inv_user->fees_price - $price_company;
			$price_vat = $prices->phone_thirdparty_pays_private +
							($prices->phone_pays_private +
							$prices->phone_calls_private +
							$prices->phone_fixed_calls_private +
							$prices->phone_vpn_calls_private +
							$prices->phone_connections_private +
							$prices->phone_sms_messages_private +
							$prices->phone_roaming_sms_messages_private) * 
							($phone_invoice->vat_rate->vat_rate + 1);
		}
		else
		{
			$price = $phone_inv_user->services_price + $phone_inv_user->fees_price;
			$price_no_vat = $prices->phone_thirdparty_pays_private;
			$price_vat = $phone_inv_user->services_price + $phone_inv_user->fees_price + 
						$phone_inv_user->services_tax + $phone_inv_user->fees_tax +
						$prices->phone_thirdparty_pays_private;
			$price_company = 0;
			$price_private = $price;
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show/' . $phone_invoice->id, 
						__('Phone invoice') . ' (' . $phone_invoice->id . ')',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show_group_details/' . $phone_invoice->id .
						'/' . $phone_group->id, 
						$phone_group->name,
						$this->acl_check_view('Phone_invoices_Controller', 
											'user_invoices', $phone_group->member_id))
				->text($phone_inv_user->phone_number . ' (' . $user->name . 
						' ' . $user->surname . ')');

		// view
		$view = new View('main');
		$view->title = __('Detail of invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/show_details');
		$view->content->edit_enabled = $edit_enabled;
		$view->content->phone_invoice = $phone_invoice;
		$view->content->phone_invoice_user = $phone_inv_user;
		$view->content->phone_invoice_user_lock_enabled = 
				$user->id == $_SESSION['user_id'];
		$view->content->grid = $grid;
		$view->content->heading = $heading;
		$view->content->price = $price;
		$view->content->price_vat = $price_vat;
		$view->content->price_no_vat = $price_no_vat;
		$view->content->prices = $prices;
		$view->content->price_company = $price_company;
		$view->content->price_private = $price_private;
		$view->content->user = $user;
		$view->content->phone_group = $phone_group;
		$view->content->detail_of = $detail_of;
		$view->content->intelligent_select_on = array_search(
						$detail_of, $detail_of_arrgs_intelligent_search
				) !== false;
		$view->render(TRUE);
	}

	/**
	 * Show history between user and number.
	 * Shows SMS, Calls, Fixed calls
	 * 
	 * @param integer $user_id
	 * @param string $number
	 * @param integer $phone_invoice_user_id
	 */
	public function show_history(
			$user_id = NULL, $number = NULL, $phone_invoice_user_id = NULL)
	{
		if (!is_numeric($user_id) || empty($number) || !is_numeric($phone_invoice_user_id))
		{
			Controller::warning(PARAMETER);
		}

		$user = new User_Model($user_id);
		$phone_invoice_user = new Phone_invoice_user_Model($phone_invoice_user_id);

		if (!$user->id || !$phone_invoice_user->id)
		{
			Controller::error(RECORD);
		}
		
		$phone_invoice = $phone_invoice_user->phone_invoice;
		$phone_group = $phone_invoice_user->contact->phone_groups->current();

		if (!$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
		{
			Controller::error(ACCESS);
		}

		// models for quering data
		$calls_model = new Phone_call_Model();
		$fixed_calls_model = new Phone_fixed_call_Model();
		$sms_model = new Phone_sms_message_Model();

		// call grid
		$grid_calls = new Grid('phone_invoices/show_history', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));
		
		$grid_calls->field('datetime')
				->label('Date');
		
		$grid_calls->field('number')
				->label('Called number');
		
		$grid_calls->field('length');
		
		$grid_calls->callback_field('price')
				->callback('callback::money');
		
		$grid_calls->callback_field('period')
				->callback('callback::phone_period_field');
		
		$grid_calls->callback_field('private')
				->callback('callback::phone_invoice_private_field_locked');
		
		$grid_calls->datasource($calls_model->get_history($user_id, $number));

		// fixed calls grid
		$grid_fixed_calls = new Grid('phone_invoices/show_history', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));
		
		$grid_fixed_calls->field('datetime')
				->label('Date');
		
		$grid_fixed_calls->field('number')
				->label('Called number');
		
		$grid_fixed_calls->field('length');
		
		$grid_fixed_calls->callback_field('price')
				->callback('callback::money');
		
		$grid_fixed_calls->callback_field('period')
				->callback('callback::phone_period_field');
		
		$grid_fixed_calls->field('destiny')
				->label('Destination');
		
		$grid_fixed_calls->callback_field('private')
				->callback('callback::phone_invoice_private_field_locked');
		
		$grid_fixed_calls->datasource($fixed_calls_model->get_history($user_id, $number));

		// sms messages grid
		$grid_sms_messages = new Grid(url_lang::base() . 'phone_invoices/show_history', NULL, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));
		
		$grid_sms_messages->field('datetime')
				->label('Date');
		
		$grid_sms_messages->field('number')
				->label('Called number');
		
		$grid_sms_messages->callback_field('price')
				->callback('callback::money');
		
		$grid_sms_messages->callback_field('period')
				->callback('callback::phone_period_field');
		
		$grid_sms_messages->field('description');
		
		$grid_sms_messages->callback_field('private')
				->callback('callback::phone_invoice_private_field_locked');
		
		$grid_sms_messages->datasource($sms_model->get_history($user_id, $number));
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('phone_invoices/show_all', 'Phone invoices',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show/' . $phone_invoice->id, 
						__('Phone invoice') . ' (' . $phone_invoice->id . ')',
						$this->acl_check_view('Phone_invoices_Controller', 'invoices'))
				->link('phone_invoices/show_group_details/' . $phone_invoice->id .
						'/' . $phone_group->id, $phone_group->name,
						$this->acl_check_view('Phone_invoices_Controller', 
											'user_invoices', $phone_group->member_id))
				->link('phone_invoices/show_user_details/' . $phone_invoice_user->id, 
						$user->name . ' ' . $user->surname,
						$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
				->text(__('History') . ' (' . $number . ')');

		// view
		$view = new View('main');
		$view->title = __('History of phone services between user and phone');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('phone_invoices/show_history');
		$view->content->number = $number;
		$view->content->user = $user;
		$view->content->grid_calls = $grid_calls;
		$view->content->grid_fixed_calls = $grid_fixed_calls;
		$view->content->grid_sms_messages = $grid_sms_messages;
		$view->content->phone_invoice_user_id = $phone_invoice_user->id;

		$view->render(TRUE);
	}

	/**
	 * Displays users  company phone invoices
	 * @param integer $user_id
	 */
	public function show_by_user($user_id = 0)
	{
		if (!is_numeric($user_id) || $user_id <= 0)
		{
			Controller::warning(PARAMETER);
		}

		$user = new User_Model($user_id);

		if (!$user->id)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_view('Phone_invoices_Controller', 'user_invoices', $user->member_id))
		{
			Controller::error(ACCESS);
		}
		
		$phone_inv_user_model = new Phone_invoice_user_Model();
		$company_inv = $phone_inv_user_model->get_company_phone_invoices_of_user($user_id);
		$private_inv = $phone_inv_user_model->get_private_phone_invoices_of_user($user_id);

		if ($company_inv->count() != 0)
		{
			$cgrid = new Grid(url::base(TRUE) . url::current(true), null, array
			(
				'use_paginator' => false,
				'use_selector' => false
			));

			$cgrid->callback_field('state')
					->label('')
					->callback('callback::phone_invoice_user_state');

			$cgrid->field('number');

			$cgrid->field('billing_period_from');

			$cgrid->field('billing_period_to');

			$cgrid->callback_field('price_private')
					->label(__('Private'))
					->callback('callback::money', 'no_transfer', 'print_zero');

			$cgrid->callback_field('price_company')
					->label(__('Company'))
					->callback('callback::money', 'no_transfer', 'print_zero');

			if (Settings::get('finance_enabled'))
			{
				$cgrid->callback_field('price_private')
						->label('Transfer')
						->callback('callback::money');
			}

			$action = $cgrid->grouped_action_field();

			if ($this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
			{
				$action->add_conditional_action()
						->icon_action('show')
						->condition('is_locked_or_filled')
						->url('phone_invoices/show_user_details');
			}

			if ($this->acl_check_edit('Phone_invoices_Controller', 'dumps', $user->member_id))
			{
				$action->add_conditional_action()
						->icon_action('edit')
						->condition('is_not_locked_and_not_filled')
						->url('phone_invoices/show_user_details');
			}

			$cgrid->datasource($company_inv);
		}
		else 
		{
			$cgrid = null;
		}

		if ($private_inv->count() != 0)
		{
			$pgrid = new Grid(url::base(TRUE) . url::current(true), null, array
			(
				'use_paginator' => false,
				'use_selector' => false
			));

			$pgrid->field('number');

			$pgrid->field('billing_period_from');

			$pgrid->field('billing_period_to');

			$pgrid->callback_field('price_private')
					->label(__('Price VAT'))
					->callback('callback::money', 'print_zero');

			$action = $pgrid->grouped_action_field();


			$action->add_action()
					->icon_action('show')
					->label('Show details')
					->url('phone_invoices/show_user_details');

			if (Settings::get('finance_enabled'))
			{
				$action->add_action('invoice_id')
						->icon_action('money')
						->label('Show invoice')
						->url('invoices/show');
			}

			$pgrid->datasource($private_inv);
		}
		else 
		{
			$pgrid = null;
		}
		
		$view = new View('main');
		$view->title = __('Phone invoices of user');
		$view->content = new View('phone_invoices/show_by_user');
		$view->content->user = $user;
		$view->content->cgrid = $cgrid;
		$view->content->pgrid = $pgrid;
		$view->render(TRUE);
	}
	
	/**
	 * Ajax intelligent handler.
	 * Output: - 0  if there is any error
	 * 	       - list of ids on success (id,id,id,)
	 * @param integer $phone_invoice_user_id
	 * @param string $detail_of
	 */
	public function intelligent_select_ajax(
			$phone_invoice_user_id = NULL, $detail_of = NULL)
	{

		$detail_of_arrgs = array
		(
			'calls', 'fixed_calls', 'pays', 'connections', 'pays', 'vpn_calls',
			'sms_messages', 'roaming_sms_messages'
		);

		if (!$phone_invoice_user_id || !is_numeric($phone_invoice_user_id))
		{
			echo '0';
			return;
		}

		if (array_search($detail_of, $detail_of_arrgs) === false)
		{
			echo '0';
			return;
		}

		$phone_inv_user_model = new Phone_invoice_user_Model($phone_invoice_user_id);

		if (!$phone_inv_user_model->id)
		{
			echo '0';
			return;
		}

		$member_id = $phone_inv_user_model->contact->phone_groups->current()->member_id;
		$user_id = $phone_inv_user_model->contact->users->current()->id;

		if (!$this->acl_check_view('Phone_invoices_Controller', 'dumps') &&
			!$this->acl_check_view('Phone_invoices_Controller', 'dumps', $member_id))
		{
			echo '0';
			return;
		}

		$result = NULL;

		switch ($detail_of)
		{
			case 'calls':
				$model = new Phone_call_Model();
				$result = $model->get_private_property_by_history(
						$user_id, $phone_invoice_user_id
				);
				break;
			case 'fixed_calls':
				$model = new Phone_fixed_call_Model();
				$result = $model->get_private_property_by_history(
						$user_id, $phone_invoice_user_id
				);
				break;
			case 'sms_messages':
				$model = new Phone_sms_message_Model();
				$result = $model->get_private_property_by_history(
						$user_id, $phone_invoice_user_id
				);
				break;
			case 'roaming_sms_messages':
				$model = new Phone_roaming_sms_message_Model();
				$result = $model->get_private_property_by_history(
						$user_id, $phone_invoice_user_id
				);
				break;
			default:
				echo '0';
				return;
		}

		foreach ($result as $r)
		{
			if ($r->private == '1')
			{
				echo $r->id . ',';
			}
		}
	}

	/**
	 * Ajax set handler
	 * Output: - 0 on any error
	 * 	       - 1 on success
	 * @param integer $phone_invoice_user_id
	 * @param string $detail_of
	 */
	public function user_details_set_private_ajax($phone_invoice_user_id = 0, $detail_of = 'calls')
	{
		$detail_of_arrgs = array(
			'calls', 'fixed_calls', 'pays', 'connections', 'pays', 'vpn_calls',
			'sms_messages', 'roaming_sms_messages'
		);

		if (!$phone_invoice_user_id || !is_numeric($phone_invoice_user_id))
		{
			echo '0';
			return;
		}

		if (array_search($detail_of, $detail_of_arrgs) === false)
		{
			echo '0';
			return;
		}

		$phone_inv_user_model = new Phone_invoice_user_Model($phone_invoice_user_id);

		if (!$phone_inv_user_model->id)
		{
			echo '0';
			return;
		}

		$user = $phone_inv_user_model->contact->users->current();

		if (!$this->acl_check_view('Phone_invoices_Controller', 'dumps') &&
			!$this->acl_check_view('Phone_invoices_Controller', 'dumps', $user->member_id))
		{
			echo '0';
			return;
		}

		switch ($detail_of)
		{
			case 'calls':
				$model = new Phone_call_Model();
				$model->set_calls_private(
						$phone_inv_user_model->id, @$_POST['private']
				);
				echo '1';
				break;
			case 'fixed_calls':
				$model = new Phone_fixed_call_Model();
				$model->set_fixed_calls_private(
						$phone_inv_user_model->id, @$_POST['private']
				);
				echo '1';
				break;
			case 'vpn_calls':
				$model = new Phone_vpn_call_Model();
				$model->set_vpn_calls_private(
						$phone_inv_user_model->id, @$_POST['private']
				);
				echo '1';
				break;
			case 'sms_messages':
				$model = new Phone_sms_message_Model();
				$model->set_sms_mesages_private(
						$phone_inv_user_model->id, @$_POST['private']
				);
				echo '1';
				break;
			case 'roaming_sms_messages':
				$model = new Phone_roaming_sms_message_Model();
				$model->set_roaming_sms_messages_private(
						$phone_inv_user_model->id, @$_POST['private']
				);
				echo '1';
				break;
			default:
				echo '0';
		}
	}

	/**
	 * Add data from object Bill_Data to database
	 * @param Bill_Data           $data Data
	 * @param Phone_invoice_Model $phone_invoice
	 */
	private function _set_invoice_data(
			Bill_Data &$data, Phone_invoice_Model &$phone_invoice)
	{
		$phone_invoice->save_throwable();

		/* @var $services Services */
		foreach ($data->bill_numbers as $services)
		{
			$phone_number = phone::get_phone_number($services->number);
			$contact_id = self::contact_number_cache($phone_number);
			$is_private = true;
			
			if (empty($contact_id))
			{
				$contact_id = NULL;
			}
			else
			{
				$contact = new Contact_Model($contact_id);

				if (($contact->countries->current()->country_code . $contact->value ==
						$services->number) && (count($contact->users) != 0))
				{
					$phone_group = $contact->phone_groups->current();

					if (!empty($phone_group))
						if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
							$is_private = false;
				}
				else
					$contact_id = NULL;
			}
			
			$phone_inv_user = new Phone_invoice_user_Model();
			$phone_inv_user->set_logger(FALSE);
			$phone_inv_user->contact_id = $contact_id;
			$phone_inv_user->phone_invoice_id = $phone_invoice->id;
			$phone_inv_user->phone_number = $services->number;
			$phone_inv_user->services_price = $services->services_cost;
			$phone_inv_user->services_tax = $services->services_cost_tax - 
											$services->services_cost;
			$phone_inv_user->services_no_tax_price = $services->services_no_tax_cost;
			$phone_inv_user->fees_price = $services->fees_cost;
			$phone_inv_user->fees_tax = $services->fees_cost_tax - 
											$services->fees_cost;
			
			if ($is_private)
				$phone_inv_user->locked = 1;
			
			$phone_inv_user->save_throwable();
			
			$user_id = isset($phone_inv_user->contact->users->current()->id) ?
						$phone_inv_user->contact->users->current()->id : null;
			
			
			/* @var $item Call_Service */
			foreach ($services->calls as $item)
			{
				$model = new Phone_call_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->length = $item->length;
				$model->number = $item->number;
				$model->period = $item->period;
				$model->description = $item->description;

				$ppcontact_id = empty($user_id) ? 0 :
						Private_phone_contacts_Controller::private_contacts_cache(
								$user_id, $item->number
						);

				$model->private = ($ppcontact_id <= 0) ? '0' : '1';

				$model->save_throwable();
			}

			/* @var $item Fixed_Call_Service */
			foreach ($services->fixed_calls as $item)
			{
				$model = new Phone_fixed_call_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->length = $item->length;
				$model->number = $item->number;
				$model->period = $item->period;
				$model->destiny = $item->destiny;

				$ppcontact_id = empty($user_id) ? 0 :
						Private_phone_contacts_Controller::private_contacts_cache(
								$user_id, $item->number
						);

				$model->private = (($ppcontact_id <= 0) &&
						(self::contact_number_cache($model->number) != 0)) ? '0' : '1';

				$model->save_throwable();
			}

			/* @var $item Vpn_Call_Service */
			foreach ($services->vpn_calls as $item)
			{
				$model = new Phone_vpn_call_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->length = $item->length;
				$model->number = $item->number;
				$model->period = $item->period;
				$model->group = $item->group;
				// VPN calls are payed by org if its not in private numbers

				$ppcontact_id = empty($user_id) ? 0 :
						Private_phone_contacts_Controller::private_contacts_cache(
								$user_id, $item->number
						);

				$model->private = ($ppcontact_id <= 0) ? '0' : '1';

				$model->save_throwable();
			}

			/* @var $item Sms_Service */
			foreach ($services->smss as $item)
			{
				$model = new Phone_sms_message_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->number = $item->number;
				$model->period = $item->period;
				$model->description = $item->description;

				$ppcontact_id = empty($user_id) ? 0 :
						Private_phone_contacts_Controller::private_contacts_cache(
								$user_id, $item->number
						);

				$model->private = ($ppcontact_id <= 0) ? '0' : '1';

				$model->save_throwable();
			}

			/* @var $item RoamingSms_Service */
			foreach ($services->roaming_smss as $item)
			{
				$model = new Phone_roaming_sms_message_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->number = $item->number;
				$model->roaming_zone = $item->roaming_zone;
				$model->private = '1';
				$model->save_throwable();
			}

			/* @var $item Internet_Service */
			foreach ($services->internet as $item)
			{
				$model = new Phone_connection_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->period = $item->period;
				$model->apn = $item->apn;
				$model->transfered = $item->transfered;
				$model->private = '1';
				$model->save_throwable();
			}

			/* @var $item Pay_Service */
			foreach ($services->pays as $item)
			{
				$model = new Phone_pay_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->number = $item->number;
				$model->description = $item->description;
				$model->private = '1';

				$model->save_throwable();
			}
			
			/* @var $item Thirdparty_pay_Service */
			foreach ($services->thirdparty_pays as $item)
			{
				$model = new Phone_thirdparty_pay_Model();
				$model->set_logger(FALSE);
				$model->phone_invoice_user_id = $phone_inv_user->id;
				$model->datetime = $item->date_time->format('Y-m-d H:i:s');
				$model->price = $item->price;
				$model->number = $item->number;
				$model->description = $item->description;
				$model->private = '1';

				$model->save_throwable();
			}
		}
	}

	/**
	 * Cache for connection between contact and number
	 * @param string $number  Phone number to find
	 * @return integer  contact ID or zero
	 */
	public static function contact_number_cache($number)
	{
		static $contact_number_cache = array();
		static $model = null;

		if ($model == null)
		{
			$model = new Contact_Model();
		}

		if (!array_key_exists($number, $contact_number_cache))
		{
			$contact_number_cache[$number] = $model->find_contact_id(Contact_Model::TYPE_PHONE,
																		$number);
		}
		return $contact_number_cache[$number];
	}
}
