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

require_once APPPATH."libraries/dbase/Dbase_Table.php";
require_once APPPATH."libraries/dbase/Dbase_Column.php";

/**
 * Controller performs actions over invoices.
 *
 * @author Michal Kliment
 * @package Controller
 */
class Invoices_Controller extends Controller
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
	
	/**
	 * Index redirects to invoices show all
	 */
	public function index()
	{
		url::redirect('invoices/show_all');
	}

	/**
	 * Shows all invoices table
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'date_inv', $order_by_direction = 'DESC',
			$page_word = 'page', $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'partner', 'invoice_nr', 'invoice_type', 'note', 'date_inv', 
			'date_due', 'comments_count', 'price', 'price_vat', 'status', 'notification_count'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'date_inv';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';
	
		$filter_form = Invoices_Controller::create_filter_form();
		
		$invoice_model = new Invoice_Model();

		$total_invoices = $invoice_model->count_all_invoices($filter_form->as_sql());

		if (($sql_offset = ($page - 1) * $limit_results) > $total_invoices)
			$sql_offset = 0;

		$invoices = $invoice_model->get_all_invoices(
				$sql_offset, $limit_results, $order_by, 
				$order_by_direction, $filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/invoices/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		$query_data = $filter_form->as_query_data();
		
		$query_string = "?".http_build_query($query_data);
		
		// create grid
		$grid = new Grid('invoices', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 50,
				'selector_min'				=> 50,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_invoices,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form,
				'query_string'				=> $query_string
		));

		// access control
		if ($this->acl_check_new('Invoices_Controller', 'invoices'))
		{
			$grid->add_new_button('invoices/add', __('Add new invoice'));
			$grid->add_new_button('invoices/import', __('Import new invoice'));
		}
		
		if ($this->acl_check_view('Invoices_Controller', 'invoices'))
		{
			$grid->add_new_button('invoices/export_filter/' . $query_string, __('Export'));
		}
		
		if (Settings::get('email_enabled') &&
				$this->acl_check_edit('Invoices_Controller', 'invoices') &&
				$this->acl_check_new('Email_queues_Controller', 'email_queue'))
		{
			$grid->add_new_button('invoices/send_invoice/' . $query_string, 
									__('Send selected'));
		}

		if ($this->acl_check_new('Notifications_Controller', 'invoices'))
		{
			$grid->add_new_button('notifications/invoices'.$query_string,
										__('Activate not paid notification'));
		}
		
		if ($this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			$grid->add_new_button(
				'invoices/update_statuses',
				__('Update statuses'),
				array
				(
					'class' => 'popup_link'
				),
				help::hint('invoices_update_statuses')
			);
		}
		
		$grid->order_field('id');
		
		$grid->order_callback_field('partner_name')
				->label('Partner')
				->callback('callback::partner_field');
		
		$grid->order_field('invoice_nr')
				->label('Invoice number');
		
		$grid->order_callback_field('invoice_type')
				->label('Invoice type')
				->callback('callback::invoice_type_field');
		
		$grid->order_callback_field('text')
				->label('Text');
		
		$grid->order_field('date_inv')
				->label('Date of issue');
		
		$grid->order_field('date_due')
				->label('Due date');
		
		$grid->order_callback_field('comments_count')
				->label('items count')
				->callback('callback::comments_field');
		
		$grid->order_callback_field('price')
				->callback('callback::money');
		
		$grid->order_callback_field('price_vat')
				->label('price vat')
				->callback('callback::money', 'round');
		
		$grid->order_callback_field('status')
				->label('status')
				->callback('callback::invoice_status_field');

		$grid->order_field('notification_count')
				->label('Not paid notifications');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Invoices_Controller', 'invoices'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('invoices/show');
		}

		// access control
		if ($this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->condition('is_created')
						->url('invoices/edit');
		}

		// access control
		if ($this->acl_check_edit('Invoices_Controller', 'status'))
		{
			$actions->add_conditional_action()
				->icon_action('transfer')
				->label('Change invoice status')
				->url('invoices/change_status')
				->class('popup_link');
		}

		// access control
		if ($this->acl_check_delete('Invoices_Controller', 'invoices'))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->condition('is_created')
						->url('invoices/delete')
						->class('delete_link');
		}
		
		$grid->datasource($invoices);

		$view = new View('main');
		$view->title = __('List of all invoices');
		$view->breadcrumbs = __('Invoices');
		$view->content = new View('show_all');
		$view->content->headline = __('List of all invoices');
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Changes status of given invoice
	 * 
	 * @author David Raška
	 * @param integer $invoice_id
	 */
	public function change_status($invoice_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Invoices_Controller', 'status'))
			Controller::Error(ACCESS);

		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice_id || !$invoice->id)
			Controller::error (PARAMETER);

		$title = __('Change invoice status');

		$form = new Forge();

		$form->dropdown('status')
			->options(array
			(
				Invoice_Model::STATUS_CREATED => __('Created'),
				Invoice_Model::STATUS_SENT => __('Sent'),
				Invoice_Model::STATUS_PARTIALLY_PAID => __('Partially paid'),
				Invoice_Model::STATUS_PAID => __('Paid')
			))
			->selected($invoice->status);

		$form->submit('Change');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$invoice->transaction_start();

				$invoice->status = $form_data['status'];
				$invoice->save_throwable();

				$invoice->transaction_commit();
				status::success('Invoice status has been successfully changed');
			}
			catch (Exception $e)
			{
				status::error('Error - Cannot change invoice status');
				$invoice->transaction_rollback();
			}


			$this->redirect(Path::instance()->previous());
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('invoices/show_all', 'Invoices',
				$this->acl_check_view('Invoices_Controller', 'invoices'))
			->link('invoices/show/' . $invoice_id,
				__('Invoice') . ' (' . $invoice_id . ')',
				$this->acl_check_view('Invoices_Controller', 'invoices'))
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
	 * Shows members invoices
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_by_member(
			$member_id = null, $limit_results = 200, $order_by = 'date_inv', 
			$order_by_direction = 'DESC', $page_word = null, $page = 1)
	{
		$member = new Member_Model($member_id);

		if (!$member_id || !$member->id)
			Controller::error (PARAMETER);

		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $member->id))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'invoice_nr', 'note', 'date_inv', 'date_due',
			'comments_count', 'price', 'price_vat', 'status', 'notification_count'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'date_inv';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';
		
		if ($this->acl_check_view('Invoices_Controller', 'invoices'))
		{
			$total_invoices = ORM::factory ('invoice')
								->where ('member_id', $member->id)
								->count_all ();
		}
		else
		{
			$total_invoices = ORM::factory ('invoice')
								->where ('member_id', $member->id)
								->where ('status <>', Invoice_Model::STATUS_CREATED)
								->count_all ();
		}
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_invoices)
			$sql_offset = 0;
		
		$invoice_model = new Invoice_Model();
		
		if ($this->acl_check_view('Invoices_Controller', 'invoices'))
		{
			$invoices = $invoice_model->get_members_invoices($member->id, $sql_offset, 
																$limit_results, $order_by, 
																$order_by_direction
			);
		}
		else
		{
			$invoices = $invoice_model->get_members_sent_invoices($member->id, $sql_offset, 
																	$limit_results, $order_by, 
																	$order_by_direction
			);
		}

		// path to form
		$path = Config::get('lang') . '/invoices/show_by_member/' . $member->id . 
				'/' . $limit_results . '/' . $order_by . '/' . 
				$order_by_direction.'/'	. $page_word. '/' . $page;
		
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
				'total_items'				=> $total_invoices,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results
		));
		
		$grid->order_field('id');
		
		$grid->order_field('invoice_nr')
				->label('Invoice number');
		
		$grid->order_callback_field('note')
				->label('Description');
		
		$grid->order_field('date_inv')
				->label('Date of issue');
		
		$grid->order_field('date_due')
				->label('Due date');
		
		$grid->order_callback_field('comments_count')
				->label('items count')
				->callback('callback::comments_field');
		
		$grid->order_callback_field('price')
				->callback('callback::money');
		
		$grid->order_callback_field('price_vat')
				->label('price vat')
				->callback('callback::money', 'round');
		
		$grid->order_callback_field('status')
				->label('status')
				->callback('callback::invoice_status_field');

		$grid->order_field('notification_count')
				->label('Not paid notifications');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Invoices_Controller', 'invoices', $member->id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('invoices/show');
		}

		// access control
		if ($this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->condition('is_created')
						->url('invoices/edit');
		}

		// access control
		if ($this->acl_check_delete('Invoices_Controller', 'invoices'))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->condition('is_created')
						->url('invoices/delete')
						->class('delete_link');
		}
		
		$grid->datasource($invoices);

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->link('members/show/' . $member->id,
						$member,
						$this->acl_check_view('Members_Controller','members', $member->id))
				->text('Issued invoices');
		
		$view = new View('main');
		$view->title = __('Issued invoice list of member');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('show_all');
		$view->content->headline = __('Issued invoice list of member') . ' ' . $member->name;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows one invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_id	id of inoice to show
	 */
	public function show($invoice_id = NULL)
	{		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice_id || !$invoice->id)
			Controller::error (PARAMETER);

		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::Error(ACCESS);
		
		$partner = NULL;
		if ($invoice->member_id)
			$partner = $invoice->member;

		$invoice_item_model = new Invoice_item_Model();
		$invoice_items = $invoice_item_model->get_items_of_invoice($invoice_id);

		// create grid
		$grid = new Grid('invoice_items', NULL, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));


		$grid->order_field('id');
		
		$grid->order_field('name');

		$grid->order_field('code');
		
		$grid->order_callback_field('vat_rate_perc')
				->label('VAT rate')
				->callback('callback::percent');
		
		$grid->order_callback_field('price')
				->callback('callback::price');
		
		$grid->order_callback_field('vat_included')
				->label('VAT included')
				->callback('callback::boolean');
		
		$grid->order_field('quantity');
		
		$grid->order_callback_field('total_price')
				->callback('callback::price');
		
		$grid->order_callback_field('total_vat')
				->label('Total VAT')
				->callback('callback::price');
		
		$grid->order_callback_field('total_price_vat')
				->label('total price with vat')
				->callback('callback::price');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('invoice_items/show');
		}

		// access control
		if ($this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('invoice_items/edit');
		}

		// access control
		if ($this->acl_check_delete('Invoices_Controller', 'invoices'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('invoice_items/delete')
					->class('delete_link');
		}

		//set up links
		$links = array();
		
		$links[] = html::anchor('invoices/export_single/' . $invoice->id, __('Export'));
		
		if ($invoice->status == Invoice_Model::STATUS_CREATED &&
				$this->acl_check_edit('Invoices_Controller', 'invoices'))
		{
			$links[] = html::anchor('invoices/edit/' . $invoice->id, __('Edit'));
			
			$links[] = html::anchor('invoices/delete/' . $invoice->id, __('Delete'), array('class' => 'delete_link'));
		}
		
		if (Settings::get('email_enabled'))
		{
			if ($this->acl_check_new('Email_queues_Controller', 'email_queue'))
				$links[] = html::anchor('invoices/send_invoice/' . $invoice->id, __('Send'));
			
			$links[] = html::anchor(
				'invoices/show_emails/' . $invoice->id,
				__('Show e-mails'),
				array
				(
					'class' => 'popup_link'
				)
			);
		}
		
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			$links[] = html::anchor('transfers/show_by_invoice/' . $invoice->id,
									__('Show accounting'), 
									array(
											'title' => __('Show accounting'), 
											'class' => 'popup_link'
										)
					);
		}

		if ($this->acl_check_edit('Invoices_Controller', 'status'))
		{
			$links[] = html::anchor('invoices/change_status/'.$invoice->id,
									__('Change invoice status'),
									array
									(
										'title' => __('Change invoice status'),
										'class' => 'popup_link'
									)
			);
		}

		$links = implode(' | ', $links);
		
		$grid->datasource($invoice_items);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text($invoice);
		
		$total_price = $invoice->get_total_price();
		
		$total_vat = $invoice->get_total_vat();
		
		$total_price_vat = $invoice->get_total_price_vat();
		
		$rounded_price = Invoice_Model::get_rounded_price(
			$total_price_vat,
			$invoice->rounding_type
		);
		
		$rounding_amount = round ($rounded_price - $total_price_vat, 2);

		$view = new View('main');
		$view->title = __('Show invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('invoices/show');
		$view->content->headline = __('Show invoice');
		$view->content->invoice = $invoice;
		$view->content->partner = $partner;
		$view->content->links = $links;
		$view->content->grid = $grid;
		$view->content->prices = $invoice->get_vat_prices();
		$view->content->total_price = $total_price;
		$view->content->total_vat = $total_vat;
		$view->content->total_price_vat = $total_price_vat;
		$view->content->rounding_amount = $rounding_amount;
		$view->content->rounded_price = $rounded_price;
		$view->render(TRUE);
	}
	
	/**
	 * Shows all emails belong to given invoice
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_id
	 */
	public function show_emails($invoice_id = NULL)
	{
		// bad parameter
		if (!$invoice_id)
			Controller::warning (PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);
		
		// record doesn't exist
		if (!$invoice->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::error(ACCESS);
		
		$grid = new Grid(NULL, '', array());
		
		// database columns
		
		$grid->order_field('id')
				->label('ID');
		
		$grid->order_callback_field('from');
		
		$grid->order_callback_field('to')
				->label('To');
		
		$grid->order_callback_field('subject');
		
		$grid->order_callback_field('state')
				->callback('callback::email_state_field');
		
		$grid->order_field('access_time')
				->label(__('Time'));
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->url('email/show')
				->class('popup_link');
		
		if ($this->acl_check_new('Email_queues_Controller', 'email_queue'))
		{
			$actions->add_action()
					->icon_action('mail_send')
					->label('Send again')
					->url('email_queues/send');
		}
		
		$grid->datasource($invoice->email_queues);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/'.$invoice->id, $invoice,
						$this->acl_check_view(
							'Invoices_Controller', 'invoices', $invoice->member_id
					))
				->text('Show e-mails');
		
		$title = __('List of e-mails with invoice');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Function to import invoice
	 * 
	 * @author Michal Kliment, Jan Dubina
	 * @param integer $invoice_template_id	id of type of invoice template (type)
	 * @param integer $sequence_id	id of sequence
	 */
	public function import($invoice_template_id = null, $sequence_id = null)
	{
		// access rights
		if (!$this->acl_check_new('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text('Import new invoice');

		// invoice type is set up
		if ($invoice_template_id && $sequence_id)
		{
			$invoice_template = new Invoice_template_Model($invoice_template_id);
			$sequence = new Sequence_Model($sequence_id);

			// invoice template (type) doesn't exist
			if (!$invoice_template->id && !$sequence->id)
				Controller::error (PARAMETER);
			
			// file format is set up
			switch ($invoice_template->type) {
				case Invoice_template_Model::TYPE_EFORM:
					$type = 'htm,html,xml,xph';
					break;
				case Invoice_template_Model::TYPE_XML:
				case Invoice_template_Model::TYPE_ED_INV:
					$type = 'xml';
					break;
				case Invoice_template_Model::TYPE_ISDOC:
					$type = 'isdoc';
					break;
				case Invoice_template_Model::TYPE_DBASE:
					$type = 'dbf';
					break;
				default:
					status::error('Error - bad template');
					url::redirect('invoices/import/');
					break;
			}

			// file is uploaded
			if ($_FILES)
			{
				$form = new Validation($_FILES);
				
				$form->add_rules(
						'file', 'upload::valid', 'upload::type[' . $type . ']',
						'upload::size[1M]'
				);
				
				if ($form->validate())
				{
					// saving file
					$filename = upload::save('file');

					//if file format is xml or html
					if ($invoice_template->type != Invoice_template_Model::TYPE_DBASE)
					{
						$doc = new DOMDocument;

						// xml and isdoc file will be load directly
						if ($invoice_template->type == Invoice_template_Model::TYPE_EFORM)
						{
							// open html file
							$file = @fopen($filename, 'r');

							if (!$file) 
							{
								status::error('File not specified');
								url::redirect('invoices/import/' . $invoice_template->id);
							}

							$text = fread($file, filesize($filename));
						
							$ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);

							// parse xml from html
							if ($ext == 'html' || $ext == 'htm')
							{
								//htmls from pohoda are encoded in CP1250
								$text = iconv('CP1250', 'UTF-8', $text);
								
								// get only part from begin tag to end tag
								if(preg_match(
										'/(' . $invoice_template->begin_tag .
										'.+' . $invoice_template->end_tag .
										')/sim', $text, $match
								) === false)
								{
									throw new Exception('Failed to import file.');
								}

								$text = $match[1];
							}
							else
							{
								// charset must be utf-8
								if ($invoice_template->charset != 'utf-8')
									$text = iconv($invoice_template->charset, 'UTF-8', $text);
							}

							//get only part between root tags
							if(preg_match(
									'/(<eform.+<\/eform>)/sim',
									$text, $match
							) === false)
							{
								throw new Exception('Failed to import file.');
							}

							// load xml string
							$text = $match[1];

							$doc->loadXML($text);
							fclose($file);
						}
						else
							$doc->load($filename);
						
						$xpath = new DOMXPath($doc);
						
						//add namespaces
						$namespace = json_decode($invoice_template->namespace, true);

						if (count($namespace) != 0)
							foreach ($namespace as $key => $value)
								$xpath->registerNamespace($key, $value);

						//check if invoice belongs to association
						$association = new Member_Model(Member_Model::ASSOCIATION);
						$org_id = @$xpath->evaluate($invoice_template->org_id);

						if (!empty($org_id))
							if ($org_id != $association->organization_identifier)
							{
								unlink($filename);
								status::error('Error - invoice does not belong to this association');
								url::redirect('invoices/import/' . $invoice_template->id);
							}

						$member_model = new Member_Model();
						$country_model = new Country_Model();

						//loop through invoices
						foreach ($xpath->evaluate($invoice_template->invoices) as $xpath_invoice)
						{
							$invoice = new Invoice_Model();
							$invoice_type = @$xpath->evaluate($invoice_template->invoice_type, 
												$xpath_invoice);

							if ($invoice_type !== Invoice_Model::TYPE_ISSUED &&
									$invoice_type !== Invoice_Model::TYPE_RECEIVED &&
									$invoice_type !== false)
								if ($invoice_type == $invoice_template->invoice_type_issued)
									$invoice_type = Invoice_Model::TYPE_ISSUED;
								else
									$invoice_type = Invoice_Model::TYPE_RECEIVED;

							$supplier_id = null;
							$customer_id = null;
							$partner_id = null;

							// get partner by organization id
							$partner_org_id = @$xpath->evaluate($invoice_template->sup_organization_identifier, 
												$xpath_invoice);
							
							if (!empty($partner_org_id))
							{
								$partner = $member_model
										->where('organization_identifier', $partner_org_id)
										->find();
								
								if ($partner->id)
									$partner_id = $partner->id;
							}

							//get supplier and customer
							if ($invoice_type === false)
							{
								// get customer by organization id
								$customer_org_id = @$xpath->evaluate($invoice_template->cus_organization_identifier, 
													$xpath_invoice);
								if (!empty($customer_org_id))
								{
									$customer = $member_model
											->where('organization_identifier', $customer_org_id)
											->find();
									
									if ($customer->id)
										$customer_id = $customer->id;
								}

								$supplier_id = $partner_id;
								
								//check if invoice belongs to association
								if ($supplier_id != Member_Model::ASSOCIATION && 
										$customer_id != Member_Model::ASSOCIATION)
								{
									unlink($filename);
									status::error('Error - invoice does not belong to this association');
									url::redirect('invoices/import/' . $invoice_template->id);
								}

								$invoice_type = $supplier_id == Member_Model::ASSOCIATION ? 
													Invoice_Model::TYPE_ISSUED :
													Invoice_Model::TYPE_RECEIVED;
							}
							else 
							{
								if ($invoice_type == Invoice_Model::TYPE_ISSUED)
								{
									$supplier_id = Member_Model::ASSOCIATION;
									$customer_id = $partner_id;
								}
								else
								{
									$supplier_id = $partner_id;
									$customer_id = Member_Model::ASSOCIATION;
								}
							}
							
							$sequence = new Sequence_Model($sequence_id);
							
							$invoice_nr = $sequence->get_sequence_number();
			
							if(!$invoice_nr)
							{
								Controller::error('Error - unable to get a number from sequence');
								url::redirect('sequence/show/' . $sequence_id);
							}
							
							$invoice->invoice_nr = $invoice_nr;
							$invoice->sequence_id = $sequence_id;
							$invoice->invoice_type = $invoice_type;
							$invoice->date_inv = @$xpath->evaluate($invoice_template->date_inv, $xpath_invoice);
							$invoice->date_due = @$xpath->evaluate($invoice_template->date_due, $xpath_invoice);
							$invoice->date_vat = @$xpath->evaluate($invoice_template->date_vat, $xpath_invoice);
							$invoice->order_nr = @$xpath->evaluate($invoice_template->order_nr, $xpath_invoice);
							$invoice->note = @$xpath->evaluate($invoice_template->note, $xpath_invoice);
							$invoice->vat = @$xpath->evaluate($invoice_template->vat, $xpath_invoice);
							$invoice->issuer_id = Session::instance()->get('user_id');

							//check if there are vat rates for imported invoice
							if (!Vat_rates_Controller::check_vat_rates($invoice->date_vat))
							{
								unlink($filename);
								status::error(__('Error - missing VAT rates for invoice vat date') . 
												' (' . $invoice->date_vat . ').');
								url::redirect('invoices/import/');
							}
							
							//get payment method
							$payment_method = @$xpath->evaluate($invoice_template->payment_method, $xpath_invoice);
							
							if ($invoice_template->type == Invoice_template_Model::TYPE_ED_INV)
								$invoice->payment_method = Invoice_Model::PM_TRANSFER;
							elseif ($invoice_template->type == Invoice_template_Model::TYPE_EFORM ||
									$invoice_template->type == Invoice_template_Model::TYPE_XML)
							{
								switch ($payment_method) {
									case 'cash':
										$invoice->payment_method = Invoice_Model::PM_CASH;
										break;
									case 'creditcard':
										$invoice->payment_method = Invoice_Model::PM_CARD;
										break;
									case 'draft':
										$invoice->payment_method = Invoice_Model::PM_TRANSFER;
										break;
									case 'delivery':
										$invoice->payment_method = Invoice_Model::PM_COD;
										break;
									case 'cheque':
										$invoice->payment_method = Invoice_Model::PM_CHEQUE;
										break;
									case 'postal':
										$invoice->payment_method = Invoice_Model::PM_POSTAL_ORDER;
										break;
									default:
										$invoice->payment_method = Invoice_Model::PM_NOT_SPECIFIED;
										break;
								}
							}
							elseif ($invoice_template->type == Invoice_template_Model::TYPE_ISDOC)
							{
								switch ($payment_method) {
									case 10:
										$invoice->payment_method = Invoice_Model::PM_CASH;
										break;
									case 48:
										$invoice->payment_method = Invoice_Model::PM_CARD;
										break;
									case 42:
										$invoice->payment_method = Invoice_Model::PM_TRANSFER;
										break;
									case 50:
										$invoice->payment_method = Invoice_Model::PM_COD;
										break;
									case 20:
										$invoice->payment_method = Invoice_Model::PM_CHEQUE;
										break;
									default:
										$invoice->payment_method = Invoice_Model::PM_NOT_SPECIFIED;
										break;
								}
							}
							else
								$invoice->payment_method = Invoice_Model::PM_NOT_SPECIFIED;
							
							$var_sym = @$xpath->evaluate($invoice_template->var_sym, $xpath_invoice);
							if (!empty($var_sym))
								$invoice->var_sym = $var_sym;
							
							$con_sym = @$xpath->evaluate($invoice_template->con_sym, $xpath_invoice);
							if (!empty($con_sym))
								$invoice->con_sym = $con_sym;
								
							$spec_sym = @$xpath->evaluate($invoice_template->spec_sym, $xpath_invoice);
							if (!empty($spec_sym))
								$invoice->spec_sym = $spec_sym;
							
							$account_nr = @$xpath->evaluate($invoice_template->account_nr, $xpath_invoice);
							$invoice->account_nr = valid::bank_account($account_nr) ? $account_nr : null;

							$currency = @$xpath->evaluate($invoice_template->currency, $xpath_invoice);
							
							if (!empty($currency))
								$invoice->currency = $currency;
							else
								$invoice->currency = Settings::get ('currency');

							//get partners info
							if ($invoice_type == Invoice_Model::TYPE_ISSUED)
							{
								if (!empty($customer_id))
									$invoice->member_id = $customer_id;
								
								$invoice->partner_company = @$xpath->evaluate($invoice_template->cus_company, $xpath_invoice);
								$invoice->partner_name = @$xpath->evaluate($invoice_template->cus_name, $xpath_invoice);
								$invoice->partner_town = @$xpath->evaluate($invoice_template->cus_town, $xpath_invoice);
								$invoice->partner_zip_code = @$xpath->evaluate($invoice_template->cus_zip_code, $xpath_invoice);
								$invoice->partner_organization_identifier = @$xpath->evaluate($invoice_template->cus_organization_identifier, $xpath_invoice);
								$invoice->partner_vat_organization_identifier = @$xpath->evaluate($invoice_template->cus_vat_organization_identifier, $xpath_invoice);
								$invoice->partner_phone_number = @$xpath->evaluate($invoice_template->cus_phone_number, $xpath_invoice);
								$invoice->partner_email = @$xpath->evaluate($invoice_template->cus_email, $xpath_invoice);

								$street = @$xpath->evaluate($invoice_template->cus_street, $xpath_invoice);
								$street_number = @$xpath->evaluate($invoice_template->cus_street_number, $xpath_invoice);

								if (!empty($street) && empty($street_number))
								{
									$street_arr = address::street_split($street);
									$street = $street_arr['street'];
									$street_number = $street_arr['street_number'];
								}

								$invoice->partner_street = $street;
								$invoice->partner_street_number = $street_number;

								$country_name = @$xpath->evaluate($invoice_template->cus_country, $xpath_invoice);
								
								if (empty($country_name))
								{
									$invoice->partner_country_id = Settings::get('default_country');
								}
								else
								{
									$country = $country_model
											->where('country_name', $country_name)
											->find();

									if ($country->id)
										$invoice->partner_country_id = $country->id;
									else
										$invoice->partner_country_id = Settings::get('default_country');
								}
							}
							else 
							{
								if (!empty($supplier_id))
									$invoice->member_id = $supplier_id;
								
								$invoice->partner_company = @$xpath->evaluate($invoice_template->sup_company, $xpath_invoice);
								$invoice->partner_name = @$xpath->evaluate($invoice_template->sup_name, $xpath_invoice);
								$invoice->partner_town = @$xpath->evaluate($invoice_template->sup_town, $xpath_invoice);
								$invoice->partner_zip_code = @$xpath->evaluate($invoice_template->sup_zip_code, $xpath_invoice);
								$invoice->partner_organization_identifier = @$xpath->evaluate($invoice_template->sup_organization_identifier, $xpath_invoice);
								$invoice->partner_vat_organization_identifier = @$xpath->evaluate($invoice_template->sup_vat_organization_identifier, $xpath_invoice);
								$invoice->partner_phone_number = @$xpath->evaluate($invoice_template->sup_phone_number, $xpath_invoice);
								$invoice->partner_email = @$xpath->evaluate($invoice_template->sup_email, $xpath_invoice);

								$street = @$xpath->evaluate($invoice_template->sup_street, $xpath_invoice);
								$street_number = @$xpath->evaluate($invoice_template->sup_street_number, $xpath_invoice);

								if (!empty($street) && empty($street_number))
								{
									$street_arr = address::street_split($street);
									$street = $street_arr['street'];
									$street_number = $street_arr['street_number'];
								}

								$invoice->partner_street = $street;
								$invoice->partner_street_number = $street_number;

								$country_name = @$xpath->evaluate($invoice_template->sup_country, $xpath_invoice);
								
								if (empty($country_name))
								{
									$invoice->partner_country_id = Settings::get('default_country');
								}
								else
								{
									$country = $country_model
											->where('country_name', $country_name)
											->find();

									if ($country->id)
										$invoice->partner_country_id = $country->id;
									else
										$invoice->partner_country_id = Settings::get('default_country');
								}
							}
							
							//get association info
							if ($invoice_template->type == Invoice_template_Model::TYPE_EFORM ||
									$invoice_template->type == Invoice_template_Model::TYPE_ISDOC)
							{
								//eform and isdoc contain both suppliers and customers information
								if ($invoice_type == Invoice_Model::TYPE_ISSUED)
								{
									$company = @$xpath->evaluate($invoice_template->sup_company, $xpath_invoice);
									$invoice->assoc_name = $company ? $company :
															@$xpath->evaluate($invoice_template->sup_name, $xpath_invoice);

									$invoice->assoc_town = @$xpath->evaluate($invoice_template->sup_town, $xpath_invoice);
									$invoice->assoc_zip_code = @$xpath->evaluate($invoice_template->sup_zip_code, $xpath_invoice);
									$invoice->assoc_organization_identifier = @$xpath->evaluate($invoice_template->sup_organization_identifier, $xpath_invoice);
									$invoice->assoc_vat_organization_identifier = @$xpath->evaluate($invoice_template->sup_vat_organization_identifier, $xpath_invoice);
									$invoice->assoc_phone_number = @$xpath->evaluate($invoice_template->sup_phone_number, $xpath_invoice);
									$invoice->assoc_email = @$xpath->evaluate($invoice_template->sup_email, $xpath_invoice);

									$street = @$xpath->evaluate($invoice_template->sup_street, $xpath_invoice);
									$street_number = @$xpath->evaluate($invoice_template->sup_street_number, $xpath_invoice);

									if (!empty($street) && empty($street_number))
									{
										$street_arr = address::street_split($street);
										$street = $street_arr['street'];
										$street_number = $street_arr['street_number'];
									}

									$invoice->assoc_street = $street;
									$invoice->assoc_street_number = $street_number;

									$country_name = @$xpath->evaluate($invoice_template->sup_country, $xpath_invoice);
								
									if (empty($country_name))
									{
										$invoice->assoc_country_id = Settings::get('default_country');
									}
									else
									{
										$country = $country_model
												->where('country_name', $country_name)
												->find();

										if ($country->id)
											$invoice->assoc_country_id = $country->id;
										else
											$invoice->assoc_country_id = Settings::get('default_country');
									}
								}
								else
								{
									$company = @$xpath->evaluate($invoice_template->cus_company, $xpath_invoice);
									$invoice->assoc_name = $company ? $company :
															@$xpath->evaluate($invoice_template->cus_name, $xpath_invoice);

									$invoice->assoc_town = @$xpath->evaluate($invoice_template->cus_town, $xpath_invoice);
									$invoice->assoc_zip_code = @$xpath->evaluate($invoice_template->cus_zip_code, $xpath_invoice);
									$invoice->assoc_organization_identifier = @$xpath->evaluate($invoice_template->cus_organization_identifier, $xpath_invoice);
									$invoice->assoc_vat_organization_identifier = @$xpath->evaluate($invoice_template->cus_vat_organization_identifier, $xpath_invoice);
									$invoice->assoc_phone_number = @$xpath->evaluate($invoice_template->cus_phone_number, $xpath_invoice);
									$invoice->assoc_email = @$xpath->evaluate($invoice_template->cus_email, $xpath_invoice);

									$street = @$xpath->evaluate($invoice_template->cus_street, $xpath_invoice);
									$street_number = @$xpath->evaluate($invoice_template->cus_street_number, $xpath_invoice);

									if (!empty($street) && empty($street_number))
									{
										$street_arr = address::street_split($street);
										$street = $street_arr['street'];
										$street_number = $street_arr['street_number'];
									}

									$invoice->assoc_street = $street;
									$invoice->assoc_street_number = $street_number;

									$country_name = @$xpath->evaluate($invoice_template->cus_country, $xpath_invoice);
								
									if (empty($country_name))
									{
										$invoice->assoc_country_id = Settings::get('default_country');
									}
									else
									{
										$country = $country_model
												->where('country_name', $country_name)
												->find();

										if ($country->id)
											$invoice->assoc_country_id = $country->id;
										else
											$invoice->assoc_country_id = Settings::get('default_country');
									}
								}
							}
							else 
							{
								//get association info from db
								$invoice = self::add_association_info($invoice);
							}
							
							if (!$invoice->save())
								throw new Exception('Failed to save invoice.');
							
							$items = $xpath->evaluate($invoice_template->items, $xpath_invoice);

							$vat_rate_model = new Vat_rate_Model();
							$vat_rates = $vat_rate_model->get_active_vat_rates($invoice->date_vat)->as_array();
							
							//import invoice items
							if ($items->length != 0)
							{
								foreach ($items as $item)
								{
									$invoice_item = new Invoice_item_Model();
									$invoice_item->invoice_id = $invoice->id;
									$invoice_item->name = @$xpath->evaluate($invoice_template->item_name, $item);
									$invoice_item->code = @$xpath->evaluate($invoice_template->item_code, $item);
									$invoice_item->quantity = @$xpath->evaluate($invoice_template->item_quantity, $item);
									$invoice_item->price = @$xpath->evaluate($invoice_template->item_price, $item);
									$item_vat_rate = @$xpath->evaluate($invoice_template->item_vat, $item);
									
									if ($invoice_template->type == Invoice_template_Model::TYPE_ED_INV ||
											$invoice_template->type == Invoice_template_Model::TYPE_ISDOC)
									//returns vat rate in percents as number 
									{
										//eD system invoice has vat rate calculated from price and price with vat
										if ($invoice_template->type == Invoice_template_Model::TYPE_ED_INV)
											$item_vat_rate = round($item_vat_rate, 1);
										
										foreach ($vat_rates as $vat_rate)
										{
											if ($vat_rate->vat_rate_perc == $item_vat_rate)
											{
												$invoice_item->vat_rate_id = $vat_rate->id;
												break;
											}
										}

									}
									elseif ($invoice_template->type == Invoice_template_Model::TYPE_EFORM ||
											$invoice_template->type == Invoice_template_Model::TYPE_XML)
									//returns vat rate as string (none, low, high) 
									{
										$vat_rate_type = null;
										
										switch ($item_vat_rate) {
											case 'none':
												$vat_rate_type = Vat_rate_Model::ZERO_RATE;
												break;
											case 'low':
												$vat_rate_type = Vat_rate_Model::FIRST_REDUCED_RATE;
												break;
											default:
												$vat_rate_type = Vat_rate_Model::STANDARD_RATE;
												break;
										}
										
										foreach ($vat_rates as $vat_rate)
											if ($vat_rate->type == $vat_rate_type)
											{
												$invoice_item->vat_rate_id = $vat_rate->id;
												break;
											}
									}

									$invoice_item->save();
								}
							}
							else	
							{
								if ($invoice_template->type == Invoice_template_Model::TYPE_ISDOC)
								{
									$prices = $xpath->evaluate($invoice_template->prices, $xpath_invoice);
									
									if ($prices->length > 0)
									{
										$vat_rates_arr = array();

										foreach($vat_rates as $vat_rate)
											$vat_rates_arr[$vat_rate->id] = $vat_rate->vat_rate_perc;

										foreach ($prices as $xpath_price)
										{
											$price = @$xpath->evaluate($invoice_template->price, $xpath_price);
											$vat_rate_perc = @$xpath->evaluate($invoice_template->vat_rate_perc, $xpath_price);

											if (!empty($price) && !empty($vat_rate_perc))
											{
												$vat_rate_id = in_array($vat_rate_perc, $vat_rates_arr);

												if (!empty($vat_rate_id))
												{
													$invoice_item = new Invoice_item_Model();
													$invoice_item->invoice_id = $invoice->id;
													$invoice_item->price = $price;
													$invoice_item->quantity = 1;
													$invoice_item->vat_rate_id = $vat_rate_id;
													$invoice_item->save();
												}
											}
										}
									}
								}
								elseif ($invoice_template->type == Invoice_template_Model::TYPE_EFORM ||
										$invoice_template->type == Invoice_template_Model::TYPE_XML)
								{
									$price_none = @$xpath->evaluate($invoice_template->price_none, $xpath_invoice);
									$price_low = @$xpath->evaluate($invoice_template->price_low, $xpath_invoice);
									$price_high = @$xpath->evaluate($invoice_template->price_high, $xpath_invoice);
									
									$vat_rates_arr = array();
									
									foreach($vat_rates as $vat_rate)
										$vat_rates_arr[$vat_rate->type] = $vat_rate->id;
									
									if (!empty($price_none))
									{
										$invoice_item = new Invoice_item_Model();
										$invoice_item->invoice_id = $invoice->id;
										$invoice_item->price = $price_none;
										$invoice_item->quantity = 1;
										$invoice_item->vat_rate_id = $vat_rates_arr[Vat_rate_Model::ZERO_RATE];
										$invoice_item->save();
									}

									if (!empty($price_low))
									{
										$invoice_item = new Invoice_item_Model();
										$invoice_item->invoice_id = $invoice->id;
										$invoice_item->price = $price_low;
										$invoice_item->quantity = 1;
										$invoice_item->vat_rate_id = $vat_rates_arr[Vat_rate_Model::FIRST_REDUCED_RATE];
										$invoice_item->save();
									}

									if (!empty($price_high))
									{
										$invoice_item = new Invoice_item_Model();
										$invoice_item->invoice_id = $invoice->id;
										$invoice_item->price = $price_high;
										$invoice_item->quantity = 1;
										$invoice_item->vat_rate_id = $vat_rates_arr[Vat_rate_Model::STANDARD_RATE];
										$invoice_item->save();
									}
								}
							}
							
							//get rounding type
							$rounding_type = @$xpath->evaluate($invoice_template->rounding_type, $xpath_invoice);
							$rounding_amount = @$xpath->evaluate($invoice_template->rounding_amount, $xpath_invoice);
							
							if (!empty($rounding_type))
							{
								switch ($rounding_type) {
									case 'math2one':
										$invoice->rounding_type = Invoice_Model::RT_MATH2ONE;
										break;
									case 'math2half':
										$invoice->rounding_type = Invoice_Model::RT_MATH2HALF;
										break;
									case 'math2tenth':
										$invoice->rounding_type = Invoice_Model::RT_MATH2TENTH;
										break;
									case 'up2one':
										$invoice->rounding_type = Invoice_Model::RT_UP2ONE;
										break;
									case 'up2half':
										$invoice->rounding_type = Invoice_Model::RT_UP2HALF;
										break;
									case 'up2tenth':
										$invoice->rounding_type = Invoice_Model::RT_UP2TENTH;
										break;
									case 'down2one':
										$invoice->rounding_type = Invoice_Model::RT_DOWN2ONE;
										break;
									case 'down2half':
										$invoice->rounding_type = Invoice_Model::RT_DOWN2HALF;
										break;
									case 'down2tenth':
										$invoice->rounding_type = Invoice_Model::RT_DOWN2TENTH;
										break;	
									default:
										$invoice->rounding_type = Invoice_Model::RT_NONE;
										break;
								}
								
								$invoice->save();
							}
							elseif (!empty($rounding_amount))
							{
								//get total price
								$total_price = 0;

								foreach ($invoice->invoice_items as $item)
									$total_price += money::get_price_with_vat($item->price * $item->quantity, 
																				$item->vat_included, 
																				$item->vat_rate->vat_rate);
								
								$rt = self::get_rounding_type($total_price, $rounding_amount);
								
								if ($rt != Invoice_Model::RT_NONE)
								{
									$invoice->rounding_type = $rt;
									
									if (!$invoice->save())
										throw new Exception('Failed to save invoice.');
								}
							}
							
						} //for each invoice
					}
					else
					{
						//import dbase file
						$table = new Dbase_Table();
						$records = $table->read_table($filename);

						//get an array of field names
						$fields = Invoice_template_Model::$fields;
						
						$member_model = new Member_Model();
						$country_model = new Country_Model();
						
						foreach ($records as $record) 
						{
							$invoice = new Invoice_Model();
							
							//link partner to existing member
							if (array_key_exists($fields['organization_identifier'], $record))
								if ($record[$fields['organization_identifier']])
								{
									$partner = $member_model
											->where('organization_identifier', 
													$record[$fields['organization_identifier']])
											->find();
									
									if ($partner && $partner->id)
										$partner_id = $partner->id;
								}
							
							if (!empty($partner_id))
								$invoice->member_id = $partner_id;
							
							//get partner info
							$invoice->partner_company = array_key_exists($fields['company'], $record) ?
																	$record[$fields['company']] : null;
							$invoice->partner_name = array_key_exists($fields['name'], $record) ? 
																	$record[$fields['name']] : null;

							if (array_key_exists($fields['street'], $record))
							{
								$street = address::street_split($record[$fields['street']]);
								$invoice->partner_street = $street['street'];
								$invoice->partner_street_number = $street['street_number'];
							}

							$invoice->partner_town = array_key_exists($fields['town'], $record) ?
																		$record[$fields['town']] : null;
							$invoice->partner_zip_code = array_key_exists($fields['zip_code'], $record) ?
																			$record[$fields['zip_code']] : null;
							
							$country_name = array_key_exists($fields['country'], $record) ?
																$record[$fields['country']] : null;
								
							if (empty($country_name))
							{
								$invoice->partner_country_id = Settings::get('default_country');
							}
							else
							{
								$country = $country_model
										->where('country_name', $country_name)
										->find();

								if ($country->id)
									$invoice->partner_country_id = $country->id;
								else
									$invoice->partner_country_id = Settings::get('default_country');
							}
							
							$invoice->partner_organization_identifier = array_key_exists($fields['organization_identifier'], $record) ?
																					$record[$fields['organization_identifier']] : null;
							$invoice->partner_vat_organization_identifier = array_key_exists($fields['vat_organization_identifier'], $record) ?
																					$record[$fields['vat_organization_identifier']] : null;
							$invoice->partner_phone_number = array_key_exists($fields['phone'], $record) ?
																		$record[$fields['phone']] : null;
							$invoice->partner_email = array_key_exists($fields['email'], $record) ?
																$record[$fields['email']] : null;

							//get association info
							$association = new Member_Model(Member_Model::ASSOCIATION);
							$invoice->assoc_name = $association->name;
							$invoice->assoc_street = $association->address_point->street->street;
							$invoice->assoc_street_number = $association->address_point->street_number;
							$invoice->assoc_town = $association->address_point->town->town;
							$invoice->assoc_country_id = $association->address_point->country_id;
							$invoice->assoc_zip_code = $association->address_point->town->zip_code;
							$invoice->assoc_organization_identifier = $association->organization_identifier;
							$invoice->assoc_vat_organization_identifier = $association->vat_organization_identifier;

							$assoc_user = ORM::factory('user')->where(array
							(
								'member_id' => Member_Model::ASSOCIATION,
								'type' => User_Model::MAIN_USER
							))->find();

							foreach ($assoc_user->contacts as $contact)
							{
								if (empty($invoice->assoc_phone_number) && 
										$contact->type == Contact_Model::TYPE_PHONE)
									$invoice->assoc_phone_number = $contact->value;

								if (empty($invoice->assoc_email) && 
										$contact->type == Contact_Model::TYPE_EMAIL)
									$invoice->assoc_email = $contact->value;
							}
							
							//get payment method
							$payment_method = array_key_exists($fields['payment_method'], $record) ?
																$record[$fields['payment_method']] : null;
							
							switch ($payment_method) {
								case 'hotově':
									$invoice->payment_method = Invoice_Model::PM_CASH;
									break;
								case 'plat.kartou':
									$invoice->payment_method = Invoice_Model::PM_CARD;
									break;
								case 'příkazem':
									$invoice->payment_method = Invoice_Model::PM_TRANSFER;
									break;
								case 'dobírkou':
									$invoice->payment_method = Invoice_Model::PM_COD;
									break;
								case 'šekem':
									$invoice->payment_method = Invoice_Model::PM_CHEQUE;
									break;
								case 'složenkou':
									$invoice->payment_method = Invoice_Model::PM_POSTAL_ORDER;
									break;
								default:
									$invoice->payment_method = Invoice_Model::PM_NOT_SPECIFIED;
									break;
							}
							
							if (array_key_exists($fields['account_nr'], $record) &&
									array_key_exists($fields['bank_code'], $record))
							{
								$account_nr = $record[$fields['account_nr']] .
												'/' . $record[$fields['bank_code']];
								$invoice->account_nr = valid::bank_account($account_nr) ?
																			$account_nr : null;
							}
							
							$sequence = new Sequence_Model($sequence_id);
							
							$invoice->sequence_id = $sequence->id;
							$invoice->invoice_nr = $sequence->get_sequence_number();
							$invoice->invoice_type = $invoice_template->invoice_type;
							$invoice->order_nr = array_key_exists($fields['order_nr'], $record) ?
																	$record[$fields['order_nr']] : null;
							$invoice->var_sym = array_key_exists($fields['var_sym'], $record) ?
																	$record[$fields['var_sym']] : null;
							$invoice->con_sym = array_key_exists($fields['con_sym'], $record) ?
																	$record[$fields['con_sym']] : null;
							$invoice->spec_sym = array_key_exists($fields['spec_sym'], $record) ?
																	$record[$fields['spec_sym']] : null;
							$invoice->date_inv = array_key_exists($fields['date_inv'], $record) ?
																	$record[$fields['date_inv']] : null;
							$invoice->date_due = array_key_exists($fields['date_due'], $record) ?
																	$record[$fields['date_due']] : null;
							$invoice->date_vat = array_key_exists($fields['date_vat'], $record) ?
																	$record[$fields['date_vat']] : null;
							$invoice->vat = 1;
							$invoice->note = array_key_exists($fields['note'], $record) ?
																$record[$fields['note']] : null;

							if (array_key_exists($fields['currency'], $record) && 
									$record[$fields['currency']] != '')
								$invoice->currency = $record[$fields['currency']];
							else
								$invoice->currency = Settings::get('currency');
						
							//check if there are vat rates for imported invoice
							if (!Vat_rates_Controller::check_vat_rates($invoice->date_vat))
							{
								unlink($filename);
								status::error(__('Error - missing VAT rates for invoice vat date') . 
												' (' . $invoice->date_vat . ').');
								url::redirect('invoices/import/');
							}
							
							try 
							{
								$invoice->save_throwable();
								Sequences_Controller::increase_sequence_number($sequence_id);
							} 
							catch (Exception $e) {
								$origin_invoice_nr = @$xpath->evaluate($invoice_template->invoice_nr, $xpath_invoice);
								throw new Exception('Failed to import invoice number - ' . 
														$origin_invoice_nr . '. ' . 
														$e->getMessage());
							}
							
							//get prices
							$price_none = array_key_exists($fields['price_none'], $record) ?
																$record[$fields['price_none']] : 0;
							$price_low = array_key_exists($fields['price_low'], $record) ?
																$record[$fields['price_low']] : 0;
							$price_high = array_key_exists($fields['price_high'], $record) ?
																$record[$fields['price_high']] : 0;

							$vat_rate_model = new Vat_rate_Model();
							$vat_rates = $vat_rate_model->get_active_vat_rates($invoice->date_vat);

							foreach ($vat_rates as $vat_rate)
							{
								if (($vat_rate->type == Vat_rate_Model::ZERO_RATE) &&
									!empty($price_none)) 
								{
									$invoice_item = new Invoice_item_Model();
									$invoice_item->invoice_id = $invoice->id;
									$invoice_item->quantity = 1;
									$invoice_item->price = $price_none;
									$invoice_item->vat_rate_id = $vat_rate->id;
									$invoice_item->save();
								}
								elseif (($vat_rate->type == Vat_rate_Model::FIRST_REDUCED_RATE) &&
										!empty($price_low)) 
								{
									$invoice_item = new Invoice_item_Model();
									$invoice_item->invoice_id = $invoice->id;
									$invoice_item->quantity = 1;
									$invoice_item->price = $price_low;
									$invoice_item->vat_rate_id = $vat_rate->id;
									$invoice_item->save();
								}
								elseif (($vat_rate->type == Vat_rate_Model::STANDARD_RATE) &&
										!empty($price_high))
								{
									$invoice_item = new Invoice_item_Model();
									$invoice_item->invoice_id = $invoice->id;
									$invoice_item->quantity = 1;
									$invoice_item->price = $price_high;
									$invoice_item->vat_rate_id = $vat_rate->id;
									$invoice_item->save();
								}
							}
						}
					}

					unlink($filename);
					url::redirect('invoices/show/' . $invoice->id);

				}
				else
				{
					//validation error
					status::error('Error - bad file.');
					url::redirect('invoices/import/' . $invoice_template->id . 
									'/' . $sequence->id);
				}
			}

			$view = new View('main');
			$view->title = __('Import new invoice');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('invoices/import');
			$view->content->invoice_template_id = $invoice_template->id;
			$view->content->sequence_id = $sequence->id;
			$view->render(TRUE);
		}
		else
		{
			$invoice_template_model = new Invoice_template_Model();
			$invoice_templates = $invoice_template_model->get_invoice_templates_for_import();

			$types = array();

			foreach ($invoice_templates as $invoice_template)
				$types[$invoice_template->id] = __($invoice_template->name);
			
			$sequences_model = new Sequence_Model();
			$sequences_result = $sequences_model->get_active_sequences(Sequence_Model::TYPE_INVOICE);
			$sequences = array();
			
			foreach ($sequences_result as $seq)
				$sequences[$seq->id] = $seq->name;
			
			$form = new Forge('invoices/import');

			$form->group('Import settings');
			
			$form->dropdown('type')
					->options($types)->rules('required');

			$form->dropdown('sequence')
					->options($sequences)->rules('required');
			
			$form->submit('Next');

			if ($form->validate())
			{
				$form_data = $form->as_array();
				url::redirect('invoices/import/' . $form_data['type'] . 
								'/' . $form_data['sequence']);
			}

			$view = new View('main');
			$view->title = __('Import new invoice');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Import new invoice');
			$view->content->link_back = '';
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Updates statuses of invoices from given CSV format
	 * 
	 * @author Michal Kliment
	 * @throws Exception
	 */
	public function update_statuses()
	{
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('invoice_nr_column_name')
			->rules('required')
			->label('Name of column with invoice number');
		
		$form->input('total_price_column_name')
			->rules('required')
			->label('Name of column with total price');
		
		$form->input('debt_price_column_name')
			->rules('required')
			->label('Name of column with debt price');
		
		$form->textarea('text')
			->label('Text to parse')
			->rules('required');
		
		$form->submit('Submit');
		
		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);
			
			$invoice_model = new Invoice_Model();
			
			try
			{
				$data = explode("\n", $form_data['text']);

				$columns = explode(";", array_shift($data));

				$columns = array_map(
					"trim",
					$columns,
					array_fill(0, count($columns), '"')
				);

				$invoice_nr_column_id = arr::search(
					$form_data['invoice_nr_column_name'],
					$columns
				);

				$total_price_column_id = arr::search(
					$form_data['total_price_column_name'],
					$columns
				);

				$debt_price_column_id = arr::search(
					$form_data['debt_price_column_name'],
					$columns
				);
				
				if (!$invoice_nr_column_id)
					throw new Exception ('Invalid column name with invoice number');
				
				if (!$total_price_column_id)
					throw new Exception ('Invalid column name with total amount');
				
				if (!$debt_price_column_id)
					throw new Exception ('Invalid column name with debt amount');

				$invoices = array();
				foreach ($data as $line)
				{
					$values = explode(";", $line);

					$invoice_nr = (int) trim($values[$invoice_nr_column_id], '"');

					$total_price = (float) trim($values[$total_price_column_id], '"');

					$debt_price = (float) trim($values[$debt_price_column_id], '"');

					$invoices[$invoice_nr] = array
					(
						'total_price' => $total_price,
						'debt_price' => $debt_price
					);
				}
				
				$invoice_model->transaction_start();
				
				foreach ($invoices as $invoice_nr => $invoice_data)
				{
					$invoice = $invoice_model
						->where('invoice_nr', $invoice_nr)
						->find();
					
					if (!$invoice->id)
						continue;
					
					if ($invoice_data['debt_price'] == 0)
						$invoice->status = Invoice_Model::STATUS_PAID;
					elseif ($invoice_data['debt_price'] < $invoice_data['total_price'])
						$invoice->status = Invoice_Model::STATUS_PARTIALLY_PAID;
					else
						$invoice->status = Invoice_Model::STATUS_SENT;
					
					$invoice->save_throwable();
				}
				
				$invoice_model->transaction_commit();
				
				status::success('Statuses of invoices has been successfully updated.');
			}
			catch (Exception $e)
			{
				$invoice_model->transaction_rollback();
				status::error('Error - cannot update statuses of invoices.');
			}
			
			$this->redirect('show_all');
		}
		else
		{
			$title = __('Update statuses of invoices');
			
			$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices', $this->acl_check_view('Invoices_Controller', 'invoices'))
				->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline  = $title;
			$view->content->form  = $form;
			$view->render(TRUE);
		}
	}
	
/**
	 * Function to export invoice
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id  id of invoice
	 */
	public function export_single($invoice_id = NULL)
	{
		if (!$invoice_id)
			Controller::error (PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);
		
		if (!$invoice->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::Error(ACCESS);
		
		$invoice_template_model = new Invoice_template_Model();
		$invoice_templates = $invoice_template_model->get_invoice_templates_for_export();

		$types = array();

		foreach ($invoice_templates as $invoice_template)
			if (!($invoice_template->export_assoc_only && 
					!$this->acl_check_view('Invoices_Controller', 'invoices')))
				$types[$invoice_template->id] = __($invoice_template->name);
			
		$form = new Forge();

		$form->group('Select type');

		$form->dropdown('type')
				->options($types)->rules('required');

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$invoice_template = new Invoice_template_Model($form_data['type']);

			if (!$invoice_template)
			{
				status::error('Error - bad template');
				url::redirect('invoices/show_all/');
			}

			url::redirect('export/' . $invoice_template->export_method . '/' . $invoice_id);
		}
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/' . $invoice->id, 
						__('Invoice') . ' (' . $invoice->id . ')',
						$this->acl_check_view('Invoices_Controller', 'invoices', 
												$invoice->member_id))
				->text('Export invoice');
		
		$view = new View('main');
		$view->title = __('Export invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Export invoice');
		$view->content->link_back = '';
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	 * Function to export invoices
	 * 
	 * @author Jan Dubina
	 */
	public function export_filter()
	{
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		$invoice_template_model = new Invoice_template_Model();
		$invoice_templates = $invoice_template_model->get_invoice_templates_for_export_group();

		$types = array();

		foreach ($invoice_templates as $invoice_template)
			$types[$invoice_template->id] = __($invoice_template->name);

		$form = new Forge(url::base().url::current(TRUE));

		$form->group('Select type');

		$form->dropdown('type')
				->options($types)->rules('required');

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$invoice_template = new Invoice_template_Model($form_data['type']);

			if (!$invoice_template->id)
			{
				status::error('Error - bad template');
				url::redirect('invoices/show_all/');
			}
	
			url::redirect('export/' . $invoice_template->export_method . '//' .server::query_string());
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text('Export invoice');
		
		$view = new View('main');
		$view->title = __('Export invoices');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Export invoices');
		$view->content->link_back = '';
		$view->content->form = $form->html();
		$view->render(TRUE);	
	}
	
	/**
	 * Adds new invoice
	 * 
	 * @author Michal Kliment
	 */
	public function add()
	{
		// access rights
		if (!$this->acl_check_new('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);
		
		$types = array
		(
			NULL => '---- ' . __('Select type') . ' -----'
		) + Invoice_Model::types();

		// countries
		$arr_countries = ORM::factory('country')
			->where('enabled', 1)
			->select_list('id', 'country_name');
		
		//members
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		) + ORM::factory('member')->select_list('id', 'name');

		//get options for sequences dropdown
		$sequence_model = new Sequence_Model();
		$sequences = $sequence_model->get_active_sequences(Sequence_Model::TYPE_INVOICE);
		
		$arr_sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		);
		
		foreach ($sequences as $sequence)
		{
			$arr_sequences[$sequence->id] = $sequence->name . ' (' . 
											$sequence->prefix . ')';
		}
		
		//get options for account assignment dropdown
		$account_assignments = array
		(
			NULL => '----- ' . __('No accounting') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		// creates form
		
		$this->form = new Forge('invoices/add');

		$this->form->group('Basic information');
		
		$this->form->dropdown('invoice_type')
				->label('Invoice type')
				->style('width:200px')
				->options($types)
				->rules('required');
		
		$this->form->dropdown('sequence_id')
				->label('Sequence')
				->style('width:200px')
				->options($arr_sequences)
				->add_button('sequences', 'add', Sequence_Model::TYPE_INVOICE)
				->rules('required');
		
		$this->form->dropdown('account_assignment_id')
				->label('Account assignment')
				->style('width:200px')
				->options($account_assignments)
				->add_button('account_assignments');
		
		$this->form->dropdown('order_id')
				->label('Order2')
				->style('width:200px')
				->options($orders)
				->add_button('orders');

		$this->form->dropdown('payment_method')
				->label('Payment method')
				->style('width:200px')
				->options(Invoice_Model::payment_methods());
		
		$this->form->dropdown('rounding_type')
				->label('Rounding')
				->style('width:200px')
				->options(Invoice_Model::rounding_types())
				->selected(Settings::get('default_rounding'));
		
		$this->form->input('bank')
				->label('Bank account name');
		
		$this->form->input('swift')
				->label('SWIFT');
		
		$this->form->input('iban')
				->label('IBAN');
		
		$this->form->input('account_nr')
				->label('Account number')
				->rules('valid_bank_account')
				->callback(array($this, 'transfer_info_required'));
		
		$this->form->checkbox('var_sym_auto')
				->label('Automatically fill in variable symbol')
				->checked(true);
				
		$this->form->input('var_sym')
				->label('Variable symbol')
				->rules('length[1,9]|valid_digit')
				->callback(array($this, 'var_sym_required'));
		
		$this->form->input('spec_sym')
				->label('Specific symbol')
				->rules('valid_digit');
		
		$this->form->input('con_sym')
				->label('Constant symbol')
				->rules('length[1,4]|valid_digit');
		
		$this->form->date('date_inv')
				->label('Date of issue')
				->years(date('Y') - 5, date('Y'))
				->rules('required');
		
		$this->form->date('date_due')
				->label('Due date')
				->years(date('Y') - 5, date('Y') + 5)
				->rules('required')
				->value(strtotime(date('Y-m-d') . ' + ' . 
									Settings::get('invoice_due_days') . 
									' days'));
		
		$this->form->date('date_vat')
				->label('Date vat')
				->years(date('Y') - 5, date('Y') + 5)
				->callback(array($this, 'valid_vat_date'))
				->rules('required');
		
		$this->form->radio('vat')
				->label('VAT')
				->options(arr::bool())
				->default(1);
		
		$this->form->input('discount')
				->label(__('Discount') . ' (%%)')
				->rules('length[1,5]|valid_range|valid_numeric')
				->value(0);
		
		$this->form->input('order_nr')
				->label('Order number')
				->rules('length[1,40]|valid_digit');
		
		$this->form->input('currency')
				->rules('required|length[3,3]')
				->value(Settings::get('currency'));
		
		$this->form->input('text')
				->rules('length[3,240]');
		
		$this->form->textarea('note');
		
		$this->form->group('')
				->label(__('Contact information'));
		
		$this->form->dropdown('member_id')
				->label('Member')
				->options($arr_members)
				->style('width:200px');
		
		$this->form->input('partner_company')
				->label('Company')
				->rules('length[3,100]')
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_name')
				->label('Name')
				->rules('length[3,100]')
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_street')
				->label('Street')
				->rules('length[3,30]|required');
		
		$this->form->input('partner_street_number')
				->label('Street number')
				->rules('length[1,50]|required');
		
		$this->form->input('partner_town')
				->label('Town')
				->rules('length[3,50]|required');
		
		$this->form->input('partner_zip_code')
				->label('Zip code')
				->rules('length[3,10]|required');
		
		$this->form->dropdown('partner_country')
				->label('Country')
				->options($arr_countries)
				->style('width:200px')
				->rules('required');
		
		$this->form->input('organization_identifier')
				->rules('length[3,20]');
		
		$this->form->input('vat_organization_identifier')
				->rules('length[3,30]');
		
		$this->form->input('phone_number')
				->rules('valid_phone');
		
		$this->form->input('email');
		
		$this->form->submit('Add');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			// creates new Invoice
			$invoice = new Invoice_Model();

			try
			{
				$invoice->transaction_start();
				
				$sequence = new Sequence_Model($form_data['sequence_id']);
				
				if (!$sequence->id)
				{
					throw new Exception('Error - unable to find sequence');
				}
			
				$invoice_nr = $sequence->get_sequence_number();

				if(!$invoice_nr)
				{
					throw new Exception('Error - unable to get a number from sequence');
				}
				
				$invoice->sequence_id = $sequence->id;
				$invoice->invoice_type = $form_data['invoice_type'];
				$invoice->rounding_type = $form_data['rounding_type'];
				$invoice->invoice_nr = $invoice_nr;
				$invoice->payment_method = $form_data['payment_method'];
				$invoice->issuer_id = Session::instance()->get('user_id');
				$invoice->account_assignment_id = $form_data['account_assignment_id'];
				$invoice->order_id = $form_data['order_id'];

				if ($form_data['payment_method'] == Invoice_Model::PM_TRANSFER ||
					$form_data['payment_method'] == Invoice_Model::PM_POSTAL_ORDER)
				{
					$invoice->bank = $form_data['bank'];
					$invoice->swift = $form_data['swift'];
					$invoice->iban = $form_data['iban'];
					$invoice->account_nr = $form_data['account_nr'];
					$invoice->spec_sym = $form_data['spec_sym'];
					$invoice->con_sym = $form_data['con_sym'];
				}

				if ($form_data['var_sym_auto'] === '1')
					$invoice->var_sym = Sequence_Model::get_variable_symbol_from_number($invoice_nr);
				else
					$invoice->var_sym = $form_data['var_sym'];

				$invoice->date_inv = date("Y-m-d", $form_data['date_inv']);
				$invoice->date_due = date("Y-m-d", $form_data['date_due']);
				$invoice->date_vat = date("Y-m-d", $form_data['date_vat']);
				$invoice->vat = $form_data['vat'];
				$invoice->discount = $form_data['discount'] / 100;
				$invoice->currency = $form_data['currency'];
				$invoice->text = $form_data['text'];
				$invoice->note = $form_data['note'];

				if (!empty($form_data['order_nr']))
					$invoice->order_nr = $form_data['order_nr'];

				//partner info
				$invoice->partner_street = $form_data['partner_street'];
				$invoice->partner_street_number = $form_data['partner_street_number'];
				$invoice->partner_town = $form_data['partner_town'];
				$invoice->partner_zip_code = $form_data['partner_zip_code'];
				$invoice->partner_country_id = $form_data['partner_country'];

				if (!empty($form_data['member_id']))
					$invoice->member_id = $form_data['member_id'];

				if (!empty($form_data['partner_name']))
					$invoice->partner_name = $form_data['partner_name'];

				if (!empty($form_data['partner_company']))
					$invoice->partner_company = $form_data['partner_company'];

				if (!empty($form_data['organization_identifier']))
					$invoice->partner_organization_identifier = $form_data['organization_identifier'];

				if (!empty($form_data['vat_organization_identifier']))
					$invoice->partner_vat_organization_identifier = $form_data['vat_organization_identifier'];

				if (!empty($form_data['phone_number']))
					$invoice->partner_phone_number = $form_data['phone_number'];

				if (!empty($form_data['email']))
					$invoice->partner_email = $form_data['email'];

				//add association info
				$invoice = self::add_association_info($invoice);

				$invoice->save_throwable();
				
				$invoice->transaction_commit();
				
				status::success('Invoice has been successfully added.');
				
				$this->redirect('show', $invoice->id);
			}
			catch (Exception $e)
			{
				$invoice->transaction_rollback();
				
				status::error('Error - cannot add invoice.');
				$this->redirect('show_all');
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('invoices/show_all', 'Invoices',
							$this->acl_check_view('Invoices_Controller', 'invoices'))
					->text('Add new invoice');

			$view = new View('main');
			$view->title = __('Add new invoice');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new invoice');
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits invoice
	 * 
	 * @param integer $invoice_id	id of invoice to edit
	 */
	public function edit($invoice_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice_id || !$invoice->id)
			Controller::error (PARAMETER);
		
		//cannot edit paid/sent invoices
		if ($invoice->status != Invoice_Model::STATUS_CREATED)
			Controller::error (PARAMETER);
		
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		) + ORM::factory('member')->select_list('id', 'name');

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)
												->select_list('id', 'country_name');
		
		//get options for account assignment dropdown
		$account_assignments = array
		(
			NULL => __('No accounting')
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		//var sym
		if (Sequence_Model::get_variable_symbol_from_number($invoice->invoice_nr) == $invoice->var_sym)
			$var_sym_auto = true;
		else 
			$var_sym_auto = false;
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->dropdown('account_assignment_id')
				->label('Account assignment')
				->options($account_assignments)
				->style('width:200px')
				->selected($invoice->account_assignment_id)
				->add_button('account_assignments');
		
		$this->form->dropdown('order_id')
				->label('Order2')
				->style('width:200px')
				->selected($invoice->order_id)
				->options($orders)
				->add_button('orders');
		
		$this->form->dropdown('payment_method')
				->label('Payment method')
				->style('width:200px')
				->options(Invoice_Model::payment_methods())
				->selected($invoice->payment_method);
		
		$this->form->dropdown('rounding_type')
				->label('Rounding')
				->style('width:200px')
				->options(Invoice_Model::rounding_types())
				->selected($invoice->rounding_type);
		
		$this->form->input('bank')
				->label(__('Bank account name') . ':')
				->value($invoice->bank);
		
		$this->form->input('swift')
				->label(__('SWIFT') . ':')
				->value($invoice->swift);
		
		$this->form->input('iban')
				->label(__('IBAN') . ':')
				->value($invoice->iban);
		
		$this->form->input('account_nr')
				->label(__('Account number') . ':')
				->rules('valid_bank_account')
				->value($invoice->account_nr)
				->callback(array($this, 'transfer_info_required'));
		
		$this->form->checkbox('var_sym_auto')
				->label('automatically fill in variable symbol')
				->checked($var_sym_auto);
				
		$this->form->input('var_sym')
				->label('Variable symbol')
				->rules('length[1,9]|valid_digit')
				->callback(array($this, 'var_sym_required'))
				->value($invoice->var_sym);
		
		$this->form->input('spec_sym')
				->label(__('Specific symbol') . ':')
				->rules('valid_digit')
				->value($invoice->spec_sym);
		
		$this->form->input('con_sym')
				->label(__('Constant symbol') . ':')
				->rules('length[1,4]|valid_digit')
				->value($invoice->con_sym);
		
		$this->form->date('date_inv')
				->label(__('Date of issue') . ':')
				->years(date('Y') - 5, date('Y') + 5)
				->rules('required')
				->value(strtotime($invoice->date_inv));
		
		$this->form->date('date_due')
				->label(__('Due date') . ':')
				->years(date('Y') - 5, date('Y') + 5)
				->rules('required')
				->value(strtotime($invoice->date_due));
		
		$this->form->date('date_vat')
				->label(__('Date vat') . ':')
				->years(date('Y', strtotime($invoice->date_vat)),
						date('Y', strtotime($invoice->date_vat)))
				->months(1, 12)
				->days(1,31)
				->rules('required')
				->callback(array($this, 'valid_vat_date'))
				->value(strtotime($invoice->date_vat));
		
		$this->form->radio('vat')
				->label(__('VAT') . ':')
				->options(arr::bool())
				->default($invoice->vat);
		
		$this->form->input('discount')
				->label(__('Discount') . ' (%%)')
				->rules('length[1,5]|valid_range|valid_numeric')
				->value($invoice->discount * 100);
		
		$this->form->input('order_nr')
				->label(__('Order number') . ':')
				->rules('length[1,40]|valid_numeric')
				->value($invoice->order_nr);
		
		$this->form->input('currency')
				->label(__('Currency') . ':')
				->rules('required|length[3,3]')
				->value($invoice->currency);
		
		$this->form->input('text')
				->rules('length[3,240]')
				->value($invoice->text);
		
		$this->form->textarea('note')
				->value($invoice->note);

		$this->form->group('Contact information');
		
		$this->form->dropdown('member_id')
				->label(__('Member') . ':')
				->style('width:200px')
				->options($arr_members)
				->selected($invoice->member_id);
		
		$this->form->input('partner_company')
				->label('Company')
				->rules('length[3,100]')
				->value($invoice->partner_company)
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_name')
				->label('Name')
				->rules('length[3,100]')
				->value($invoice->partner_name)
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_street')
				->label('Street')
				->rules('length[3,30]|required')
				->value($invoice->partner_street);
		
		$this->form->input('partner_street_number')
				->label('Street number')
				->rules('length[1,50]|required')
				->value($invoice->partner_street_number);
		
		$this->form->input('partner_town')
				->label('Town')
				->rules('length[3,50]|required')
				->value($invoice->partner_town);
		
		$this->form->input('partner_zip_code')
				->label('Zip code')
				->rules('length[3,10]|required')
				->value($invoice->partner_zip_code);
		
		$this->form->dropdown('partner_country')
				->label('Country')
				->style('width:200px')
				->options($arr_countries)
				->rules('required')
				->selected($invoice->partner_country_id);
		
		$this->form->input('organization_identifier')
				->rules('length[3,20]')
				->value($invoice->partner_organization_identifier);
		
		$this->form->input('vat_organization_identifier')
				->rules('length[3,30]')
				->value($invoice->partner_vat_organization_identifier);
		
		$this->form->input('phone_number')
				->rules('valid_phone')
				->value($invoice->partner_phone_number);
		
		$this->form->input('email')
				->value($invoice->partner_email);
		
		$this->form->submit('Edit');

		// if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			try
			{
				$invoice->transaction_start();
				
				if (!empty($form_data['member_id']))
					$invoice->member_id = $form_data['member_id'];
				else
					$invoice->member_id = null;

				$invoice->rounding_type = $form_data['rounding_type'];
				$invoice->payment_method = $form_data['payment_method'];
				$invoice->issuer_id = Session::instance()->get('user_id');

				if ($form_data['payment_method'] == Invoice_Model::PM_TRANSFER ||
						$form_data['payment_method'] == Invoice_Model::PM_POSTAL_ORDER)
				{
					$invoice->bank = $form_data['bank'];
					$invoice->swift = $form_data['swift'];
					$invoice->iban = $form_data['iban'];
					$invoice->account_nr = $form_data['account_nr'];
					$invoice->spec_sym = $form_data['spec_sym'];
					$invoice->con_sym = $form_data['con_sym'];
				}
				if ($form_data['var_sym_auto'] === '1')
					$invoice->var_sym = Sequence_Model::get_variable_symbol_from_number($invoice->invoice_nr);
				else
					$invoice->var_sym = $form_data['var_sym'];

				$invoice->date_inv = date("Y-m-d", $form_data['date_inv']);
				$invoice->date_due = date("Y-m-d", $form_data['date_due']);
				$invoice->date_vat = date("Y-m-d", $form_data['date_vat']);
				$invoice->vat = $form_data['vat'];
				$invoice->currency = $form_data['currency'];
				$invoice->text = $form_data['text'];
				$invoice->note = $form_data['note'];
				$invoice->automatically_generated = 0;

				if (!empty($form_data['order_nr']))
					$invoice->order_nr = $form_data['order_nr'];
				else 		
					$invoice->order_nr = null;

				$invoice->partner_street = $form_data['partner_street'];
				$invoice->partner_street_number = $form_data['partner_street_number'];
				$invoice->partner_town = $form_data['partner_town'];
				$invoice->partner_zip_code = $form_data['partner_zip_code'];
				$invoice->partner_country_id = $form_data['partner_country'];

				if (!empty($form_data['member_id']))
					$invoice->member_id = $form_data['member_id'];
				else
					$invoice->member_id = null;

				if (!empty($form_data['partner_name']))
					$invoice->partner_name = $form_data['partner_name'];
				else
					$invoice->partner_company = null;

				if (!empty($form_data['partner_company']))
					$invoice->partner_company = $form_data['partner_company'];
				else
					$invoice->partner_company = null;

				if (!empty($form_data['organization_identifier']))
					$invoice->partner_organization_identifier = $form_data['organization_identifier'];
				else
					$invoice->partner_organization_identifier = null;

				if (!empty($form_data['vat_organization_identifier']))
					$invoice->partner_vat_organization_identifier = $form_data['vat_organization_identifier'];
				else
					$invoice->partner_vat_organization_identifier = null;

				if (!empty($form_data['phone_number']))
					$invoice->partner_phone_number = $form_data['phone_number'];
				else
					$invoice->partner_phone_number = null;

				if (!empty($form_data['email']))
					$invoice->partner_email = $form_data['email'];
				else
					$invoice->partner_email = null;

				$invoice->account_assignment_id = $form_data['account_assignment_id'];
				$invoice->order_id = $form_data['order_id'];

				$invoice->discount = $form_data['discount'] / 100;
				
				$invoice->save_throwable();
				
				foreach ($invoice->invoice_items as $invoice_item)
				{
					Transfer_Model::update_transfers_for_invoice_item($invoice_item);
				}
				
				Transfer_Model::update_rounding_transfer_for_invoice($invoice);
				
				$invoice->transaction_commit();
			} 
			catch (Exception $e) 
			{
				$invoice->transaction_rollback();
				status::error('Error - cant update invoice.', $e);
				url::redirect('invoices/show_all');
			}

			status::success('Invoice has been successfully updated.');
			
			url::redirect('invoices/show_all');
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/' . $invoice_id,
						__('Invoice') . ' (' . $invoice->id . ')',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text('Edit invoice');

		$view = new View('main');
		$view->title = __('Edit invoice');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit invoice');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes invoice
	 * 
	 * @param integer $invoice_id id of invoice to delete
	 */
	public function delete($invoice_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);
		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice_id || !$invoice->id)
			Controller::error (PARAMETER);

		//cannot delete paid/sent invoices
		if ($invoice->status != Invoice_Model::STATUS_CREATED)
			Controller::error (PARAMETER);
		
		try
		{
			$invoice->transaction_start();
					
			foreach ($invoice->invoice_items as $invoice_item)
			{
				Transfer_Model::delete_transfers_for_invoice_item($invoice_item);
				
				$invoice_item->delete_throwable();
				
				$invoice->remove($invoice_item);
			}
			
			$invoice->save_throwable();
			
			Transfer_Model::delete_rounding_transfer_for_invoice($invoice);
			
			$invoice->delete_throwable();
			
			$invoice->transaction_commit();
			
			// success
			status::success('Invoice has been successfully deleted.');
		} 
		catch (Exception $e)
		{
			$invoice->transaction_rollback();
			status::error('Error - cannot delete invoice.', $e);
		}
		
		url::redirect('invoices/show_all');
	}
	
	/**
	 * Worker method for generate invoice and invoice items for given members fee, year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param Members_fee_Model $members_fee
	 * @param type $year
	 * @param type $invoicing_period_number
	 * @return integer Number of generated invoice items
	 * @throws Exception
	 */
	public static function worker_generate_members_fee(Members_fee_Model $members_fee, $year, $invoicing_period_number, $date_inv)
	{
		$invoice_model = new Invoice_Model();
		
		try
		{
			// first find all items to invoicing in given invoicing period
			$items = Members_fees_Controller::get_items_to_invoice(
				$members_fee,
				$year,
				$invoicing_period_number
			);
			
			// find start and end month of invoicing period
			$start_month = ($invoicing_period_number - 1) * $members_fee->invoicing_period + 1;
			$end_month = ($invoicing_period_number * $members_fee->invoicing_period);
			
			// find start and end date of invoicing period
			$from_date = date::create(1, $start_month, $year);
			$to_date = date::create(date::days_of_month($end_month), $end_month, $year);
			
			// get autogen invoice
			$invoice = Invoices_Controller::get_autogen_invoice_for_member(
				$members_fee->member,
				$from_date,
				$to_date,
				$date_inv
			);
			
			$invoice_model->transaction_start();
			
			// account assignment  of invoice is not set
			if (!$invoice->account_assignment_id)
			{
				// use account assignment of member
				$invoice->account_assignment_id = $members_fee->account_assignment_id;
				
				$invoice->save_throwable();
			}
			
			$invoice_item = new Invoice_item_Model();
			
			foreach ($invoice->invoice_items as $invoice_item)
			{
				if ($invoice_item->members_fee_id == $members_fee->id)
				{
					$invoice_item->delete_throwable();
				}
			}

			$vat_rate_model = new Vat_rate_Model();

			foreach ($items as $item)
			{
				$invoice_item->clear();

				$invoice_item->invoice_id = $invoice->id;
				$invoice_item->members_fee_id = $members_fee->id;
				$invoice_item->account_assignment_id = $members_fee->account_assignment_id;
				$invoice_item->order_id = $members_fee->order_id;
				$invoice_item->start_date = $item['start_date'];
				$invoice_item->end_date = $item['end_date'];
				$invoice_item->name = $item['name'];
				$invoice_item->quantity = 1;
				$invoice_item->service = TRUE;
				$invoice_item->price = $item['amount'];
				$invoice_item->vat_included = 0;
				$invoice_item->vat_rate_id = $vat_rate_model->get_active_vat_rate_id(
					$date_inv,
					Vat_rate_Model::STANDARD_RATE
				);

				$invoice_item->save_throwable();

				Transfer_Model::update_transfers_for_invoice_item($invoice_item);
			}

			Transfer_Model::update_rounding_transfer_for_invoice($invoice);
			
			$invoice_model->transaction_commit();
			
			return count($items);
		}
		catch (Exception $e)
		{
			$invoice_model->transaction_rollback();
			throw $e;
		}
	}
	
	/**
	 * Worker method for generate invoice and invoice items for given phone group and phone invoice
	 * 
	 * @author Michal Kliment
	 * @param Phone_group_Model $phone_group
	 * @param Phone_invoice_Model $phone_invoice
	 * @param type $date_inv
	 * @return integer
	 * @throws Exception
	 */
	public static function worker_generate_phone_group(Phone_group_Model $phone_group, Phone_invoice_Model $phone_invoice, $date_inv)
	{
		$invoice_model = new Invoice_Model();
		
		try
		{
			$invoice_items_count = 0;
			
			$phone_invoice_user_model = new Phone_invoice_user_Model();

			$phone_invoice_users = $phone_invoice_user_model
				->join('phone_groups_contacts', 'phone_groups_contacts.contact_id', 'phone_invoice_users.contact_id')
				->join('invoice_items', 'invoice_items.phone_invoice_user_id', 'phone_invoice_users.id', 'LEFT')
				->where('phone_invoice_id', $phone_invoice->id)
				->where('phone_groups_contacts.phone_group_id', $phone_group->id)
				->where('invoice_items.id IS NULL')
				->find_all();

			if (count($phone_invoice_users))
			{
				// get autogen invoice
				$invoice = Invoices_Controller::get_autogen_invoice_for_member(
					$phone_group->member,
					$phone_invoice->billing_period_to,
					$date_inv,
					$date_inv
				);
				
				$invoice_model->transaction_start();
				
				// account assignment  of invoice is not set
				if (!$invoice->account_assignment_id)
				{
					// use account assignment of member
					$invoice->account_assignment_id = $phone_group->account_assignment_id;

					$invoice->save_throwable();
				}
				
				$invoice_model->transaction_start();
				
				$invoice_item = new Invoice_item_Model();
				
				$vat_rate_model = new Vat_rate_Model();
				
				$vat_rate_id = $vat_rate_model->get_active_vat_rate_id(
					$date_inv,
					Vat_rate_Model::STANDARD_RATE
				);
				
				$zero_vat_rate_id = $vat_rate_model->get_active_vat_rate_id(
					$date_inv,
					Vat_rate_Model::ZERO_RATE
				);
				
				foreach ($phone_invoice_users as $phone_invoice_user)
				{
					foreach ($invoice->invoice_items as $invoice_item)
					{
						if ($invoice_item->phone_invoice_user_id == $phone_invoice_user->id)
						{
							$invoice_item->delete_throwable();
						}
					}
					
					$invoice_item->clear();

					$invoice_item->invoice_id = $invoice->id;
					$invoice_item->phone_invoice_user_id = $phone_invoice_user->id;
					$invoice_item->account_assignment_id = $phone_group->account_assignment_id;
					$invoice_item->order_id = $phone_group->order_id;
					$invoice_item->name = $phone_invoice_user->contact->value . ' - ' . Settings::get('vpn_invoicing_telecommunication_services_text');
					$invoice_item->quantity = 1;
					$invoice_item->service = TRUE;
					$invoice_item->price = round($phone_invoice_user->services_price + $phone_invoice_user->fees_price, 2);
					$invoice_item->vat_included = 0;
					$invoice_item->vat_rate_id = $vat_rate_id;

					$invoice_item->save_throwable();
					
					$invoice_items_count++;

					Transfer_Model::update_transfers_for_invoice_item($invoice_item);
					
					if ($phone_invoice_user->services_no_tax_price > 0)
					{
						$invoice_item->clear();

						$invoice_item->invoice_id = $invoice->id;
						$invoice_item->phone_invoice_user_id = $phone_invoice_user->id;
						$invoice_item->account_assignment_id = $phone_group->account_assignment_id;
						$invoice_item->order_id = $phone_group->order_id;
						$invoice_item->name = $phone_invoice_user->contact->value . ' - ' . Settings::get('vpn_invoicing_thirdparty_services_text');
						$invoice_item->quantity = 1;
						$invoice_item->service = TRUE;
						$invoice_item->price = round($phone_invoice_user->services_no_tax_price, 2);
						$invoice_item->vat_included = 0;
						$invoice_item->vat_rate_id = $zero_vat_rate_id;

						$invoice_item->save_throwable();
						
						$invoice_items_count++;

						Transfer_Model::update_transfers_for_invoice_item($invoice_item);
					}
				}
				
				Transfer_Model::update_rounding_transfer_for_invoice($invoice);
			
				$invoice_model->transaction_commit();
			}
			
			return $invoice_items_count;
		}
		catch (Exception $e)
		{
			$invoice_model->transaction_rollback();
			throw $e;
		}
	}

	/**
	 * Static function for creating filter form
	 * due to this filter is used in multiple controllers
	 * 
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{	
		// filter form
		$filter_form = new Filter_form('iv');
		
		$filter_form->add('invoice_nr')
				->label('Invoice number')
				->callback('json/invoice_number');

		$filter_form->add('id')
				->type('number');

		$filter_form->add('invoice_type')
				->type('select')
				->values(Invoice_Model::types());
		
		$filter_form->add('automatically_generated')
				->type('select')
				->values(arr::bool());
		
		$filter_form->add('status')
				->type('select')
				->values(Invoice_Model::statuses());

		$filter_form->add('notification_count')
				->type('number')
				->label('Not paid notifications');
		
		$filter_form->add('payment_method')
				->type('select')
				->values(Invoice_Model::payment_methods());

		$filter_form->add('account_nr')
				->label('Account number')
				->callback('json/invoice_account_nr');

		$filter_form->add('var_sym')
				->label('Variable symbol')
				->type('number');
		
		$filter_form->add('con_sym')
				->label('Constant symbol')
				->type('number');
		
		$filter_form->add('date_inv')
				->label('Date of issue')
				->type('date');
		
		$filter_form->add('date_due')
				->label('Due date')
				->type('date');
		
		$filter_form->add('date_vat')
				->label('Date vat')
				->type('date');
		
		$filter_form->add('vat')
				->type('select')
				->values(arr::bool());
		
		$filter_form->add('order_nr')
				->label('Order number')
				->type('number');
		
		$filter_form->add('currency');
		
		$filter_form->add('price')
				->type('number');
		
		$filter_form->add('price_vat')
				->type('number');
		
		$filter_form->add('partner_company')
				->label('Company')
				->callback('json/invoice_company');
		
		$filter_form->add('partner_name')
				->label('Name')
				->callback('json/invoice_name');
		
		$filter_form->add('partner_street')
				->label('Street')
				->callback('json/invoice_street');
		
		$filter_form->add('partner_street_number')
				->label('Street number')
				->callback('json/invoice_street_number');
		
		$filter_form->add('partner_town')
				->label('Town')
				->callback('json/invoice_town');
		
		$filter_form->add('partner_zip_code')
				->label('Zip code')
				->callback('json/invoice_zip_code');
		
		$filter_form->add('partner_country_name')
				->label('Country')
				->callback('json/invoice_country');
		
		$filter_form->add('organization_identifier')
				->callback('json/invoice_organization_id');
		
		$filter_form->add('vat_organization_identifier')
				->callback('json/invoice_vat_organization_id');
		
		$filter_form->add('email')
				->callback('json/invoice_email');
		
		$filter_form->add('phone')
				->callback('json/invoice_phone_nr');
		
		$filter_form->add('note');
		
		return $filter_form;
	}
	
	/**
	 * Checks if var sym fields are filled when selected payment method is bank transfer.
	 * 
	 * @param $input
	 */
	public function var_sym_required ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (($this->input->post('payment_method') == Invoice_Model::PM_TRANSFER ||
				$this->input->post('payment_method') == Invoice_Model::PM_POSTAL_ORDER) && 
				$this->input->post('var_sym_auto') == false &&
				$input->value == '')
		{
			$input->add_error('required', __('This information is required.'));
		}
	}
	
	/**
	 * Checks if transfer info fields are filled when selected payment method is bank transfer.
	 * 
	 * @param $input
	 */
	public function transfer_info_required ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (($this->input->post('payment_method') == Invoice_Model::PM_TRANSFER ||
				$this->input->post('payment_method') == Invoice_Model::PM_POSTAL_ORDER) && 
				$input->value == '')
		{
			$input->add_error('required', __('This information is required.'));
		}
	}
	
	/**
	 * Checks if company or name field is filled.
	 * 
	 * @param $input
	 */
	public function company_or_name_required ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (($this->input->post('partner_company') == '') && 
			($this->input->post('partner_name') == ''))
		{
			$input->add_error('required', __('This information is required.'));
		}
	}
	
	/**
	 * Checks if there are three vat rate types for input date.
	 * 
	 * @param $input
	 */
	public function valid_vat_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (!Vat_rates_Controller::check_vat_rates(date('Y-m-d', $input->value))) 
			$input->add_error('required', __('Vat rates for this date do not exist.'));
	}
	
	/**
	 * Returns rounding type
	 * 
	 * @param double $price
	 * @param double $rounding_amount
	 * 
	 * @return integer|false
	 */
	public static function get_rounding_type($price, $rounding_amount)
	{
		if ($rounding_amount == 0)
			return Invoice_Model::RT_NONE;
		
		$str = strval($price);
		
		//rounding to one
		if(preg_match('/^[+-]?([1-9]\d*|0)(\.0+)?$/', $str) === 1)
		{
			if (!(abs($rounding_amount) < 1))
				return false;
			
			if (abs($rounding_amount) < 0.5)
				return Invoice_Model::RT_MATH2ONE;
			elseif ($rounding_amount > 0)
				return Invoice_Model::RT_UP2ONE;
			else
				return Invoice_Model::RT_DOWN2ONE;
		}
		//rounding to half
		elseif (preg_match('/^[+-]?([1-9]\d*|0)(\.50*)$/', $str) === 1)
		{
			if (!(abs($rounding_amount) < 0.5))
				return false;
			
			if (abs($rounding_amount) < 0.25)
				return Invoice_Model::RT_MATH2HALF;
			elseif ($rounding_amount > 0)
				return Invoice_Model::RT_UP2HALF;
			else
				return Invoice_Model::RT_DOWN2HALF;
		}
		//rounding to tenths
		elseif (preg_match('/^[+-]?([1-9]\d*|0)(\.[^05]0*)$/', $str) === 1)
		{
			if (!(abs($rounding_amount) < 0.1))
				return false;
			
			if (abs($rounding_amount) < 0.05)
				return Invoice_Model::RT_MATH2TENTH;
			elseif ($rounding_amount > 0)
				return Invoice_Model::RT_UP2TENTH;
			else
				return Invoice_Model::RT_DOWN2TENTH;
		}
		
		return false;
	}
	
	/**
	 * Returns automatically generated invoice for given member and current month
	 * or creates a new one.
	 * 
	 * @param integer $member_id
	 * 
	 * @return Invoice_Model
	 */
	public static function get_autogen_invoice_for_member(Member_Model $member, $from_date, $to_date, $date_inv)
	{	
		$invoice_model = new Invoice_Model();
		
		try
		{
			$invoice_model->transaction_start();

			$invoice = $invoice_model
				->join('invoice_items', 'invoice_items.invoice_id', 'invoices.id', 'LEFT')
				->where('member_id', $member->id)
				->where('automatically_generated', TRUE)
				->where('status', Invoice_Model::STATUS_CREATED)
				->where('start_date >=', $from_date)
				->where('end_date <=', $to_date)
				->find();

			if (!$invoice->id)
			{
				$invoice->clear();
				
				$invoice->text = Settings::get('invoice_text');

				$invoice->note = '';
				
				foreach ($member->contracts as $contract)
				{
					// only warning for contract with automatically switch to indefinite period
					if (!$contract->auto_switch_to_indefinite)
						continue;
					
					// warning about contract end
					if (strtotime($contract->end_date) >= strtotime($from_date) &&
						strtotime($contract->end_date) <= strtotime($to_date))
					{
						$contract_data = arr::to_object($contract->as_array());

						$contract_data->start_date = date::pretty($contract->start_date);
						$contract_data->end_date = date::pretty($contract->end_date);

						$invoice->note .= text::object_format(
							$contract_data,
							Settings::get('invoice_warning_contract_end_text')
						);
					}
				}

				$data = $member->get_data_to_invoice();

				if (!$data)
					throw new Exception ('Invalid member data');

				foreach ($data as $key => $value)
				{
					$invoice->$key = $value;
				}

				//get sequence number
				$sequence = new Sequence_Model(Settings::get('automatic_invoicing_sequence'));
				
				if (!$sequence->id)
					throw new Exception('Error - cannot find sequence');
				
				$invoice_nr = $sequence->get_sequence_number();

				if (!$invoice_nr)
					throw new Exception('Error - unable to get a number from sequence');

				//get bank account
				$bank_acc = new Bank_account_Model(Settings::get('default_bank_account'));

				//set invoice info
				$invoice->sequence_id = $sequence->id;
				$invoice->invoice_nr = $invoice_nr;
				$invoice->invoice_type = Invoice_Model::TYPE_ISSUED;
				$invoice->automatically_generated = TRUE;
				$invoice->status = Invoice_Model::STATUS_CREATED;
				$invoice->payment_method = Invoice_Model::PM_TRANSFER;
				$invoice->bank = $bank_acc->name;
				$invoice->swift = $bank_acc->SWIFT;
				$invoice->iban = $bank_acc->IBAN;
				$invoice->account_nr = $bank_acc->account_nr . '/' . $bank_acc->bank_nr;
				$invoice->var_sym = Sequence_Model::get_variable_symbol_from_number($invoice_nr);
				$invoice->rounding_type = Settings::get('default_rounding');

				$invoice->vat = TRUE;
				$invoice->currency = Settings::get('currency');
				$invoice->issuer_id = Settings::get('automatical_issuer');
			}

			$invoice->date_inv = $date_inv;
			
			$invoice->date_vat = $date_inv;

			$invoice->date_due = date::append_days(
				$date_inv,
				Settings::get('invoice_due_days')
			);

			$invoice->save_throwable();
			
			$invoice_model->transaction_commit();

			return $invoice;
		}
		catch (Exception $e)
		{
			$invoice_model->transaction_rollback();
			throw $e;
		}
	}
	
	/**
	 * Sends either a single invoice or all invoices from filtered selection
	 * 
	 * @param integer $invoice_id
	 */
	public function send_invoice($invoice_id = NULL)
	{
		$invoice_model = new Invoice_Model();

		$title = __('Send invoice');

		$ids = array();
		$current = 1;

		if ($invoice_id)
		{
			// bad parameter
			if (!is_numeric($invoice_id))
				Controller::warning (PARAMETER);

			$invoice = new Invoice_Model($invoice_id);

			// record doesn't exist
			if (!$invoice->id)
				Controller::error (RECORD);

			$filter = 'iv.id = ' . $invoice_id;

			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/'.$invoice->id, $invoice,
						$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id));

			$total = 1;
		}
		else
		{
			$filter_form = new Filter_form('iv');
			$filter_form->autoload();
			$filter = $filter_form->as_sql();

			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'));

			if ($_POST && array_key_exists('ids', $_POST) && is_array($_POST['ids']))
			{
				$invoice = new Invoice_Model(intval(array_shift($_POST['ids'])));

				$ids = $_POST['ids'];

				$total = $_POST['total'];

				$current = $total - count($ids) + 1;
			}
			else
			{
				try
				{
					$invoices = $invoice_model->get_all_invoices_export($filter);
				}
				catch (Exception $e)
				{
					Controller::error(PARAMETER);
				}

				if ($invoices->count() == 0)
				{
					$this->redirect('invoices/show_all');
				}

				$invoice = $invoices->current();
				$invoices->next();

				while($invoices->current() != NULL)
				{
					$ids[] = $invoices->current()->id;
					$invoices->next();
				}
				$ids[] = -1;

				$total = $invoices->count();
			}
		}

		$breadcrumbs->text('Send');

		$country = new Country_Model(Settings::get('default_country'));

		$data = array
		(
			'invoice_nr' => $invoice->invoice_nr,
			'groups' => array
			(
				'emails' => array
				(
					'name' => 'emails',
					'label' => __('E-mails'),
					'items' => array()
				)
			)
		);

		if (module::e('sms'))
		{
			$data['groups']['phones'] = array
			(
				'name' => 'phones',
				'label' => __('SMS'),
				'items' => array()
			);
		}
		
		$main_user_id = $invoice->member->get_main_user();
		
		$contact_model = new Contact_Model();
		
		$emails = array();
		
		$main_user_emails = $contact_model->find_all_users_contacts(
			$main_user_id,
			Contact_Model::TYPE_EMAIL
		);
		
		foreach ($main_user_emails as $main_user_email)
		{
			$emails[] = $main_user_email->value;
		}
		
		$partner_emails = explode(';', $invoice->partner_email);
		
		foreach ($partner_emails as $partner_email)
		{
			$emails[] = trim($partner_email);
		}
		
		$emails = array_unique($emails);

		foreach ($emails as $email)
		{
			$data['groups']['emails']['items'][] = array
			(
				'active' => 1,
				'value' => $email
			);
		}

		$data['groups']['emails']['items'][] = array
		(
			'active' => 0,
			'value' => ''
		);

		if (module::e('sms'))
		{
			$phones = array();
			
			$main_user_phones = $contact_model->find_all_users_contacts(
				$main_user_id,
				Contact_Model::TYPE_PHONE
			);
			
			foreach ($main_user_phones as $main_user_phone)
			{
				$phones[] = $main_user_phone->value;
			}
			
			$partner_phones = explode(';', $invoice->partner_phone_number);
			
			foreach ($partner_phones as $partner_phone)
			{
				$phones[] = $country->country_code . trim($partner_phone);
			}

			foreach ($phones as $phone)
			{
				$data['groups']['phones']['items'][] = array
				(
					'active' => 1,
					'value' => $phone
				);
			}

			$data['groups']['phones']['items'][] = array
			(
				'active' => 0,
				'value' => ''
			);
		}

		$inv_id = $invoice->id;

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('invoices/send');
		$view->content->headline = $title;
		$view->content->invoice_id = $inv_id;
		$view->content->invoice_data = $data;
		$view->content->ids = $ids;
		$view->content->total = $total;
		$view->content->current = $current;
		$html = $view->render();

		if ($_POST && array_key_exists('skip', $_POST)) // SKIP
		{
			if (empty($ids))
			{
				$this->redirect(Path::instance()->previous());
			}
		}
		elseif ($_POST && array_key_exists('data', $_POST) && is_array($_POST['data'])) // SUBMIT
		{
			$data = array();

			$invoice_id = $_POST['invoice_id'];
			$items = $_POST['data'];

			$data['emails'] = array();
			$data['phones'] = array();

			if (module::e('email') && array_key_exists('emails', $items))
			{
				foreach ($items['emails'] as $email)
				{
					if (!array_key_exists('active', $email) ||
						!array_key_exists('value', $email) ||
						!valid::email($email['value']))
					{
						continue;
					}

					$data['emails'][] = $email['value'];
				}
			}

			if (module::e('sms') && array_key_exists('phones', $items))
			{
				foreach ($items['phones'] as $phone)
				{
					if (!array_key_exists('active', $phone) ||
						!array_key_exists('value', $phone) ||
						!valid::phone($phone['value']))
					{
						continue;
					}

					$data['phones'][] = $phone['value'];
				}
			}

			try
			{
				$invoice_model->transaction_start();

				if (count($data['emails']))
				{
					$invoice = new Invoice_Model($invoice_id);

					$this->send($invoice, $data['emails'], $data['phones']);

					$invoice_model->transaction_commit();

					status::success('Invoice has been successfully sent.');
				}
				else
				{
					status::success(__('Error - cannot send invoice(s).').' - '.__('No e-mail address'), FALSE);
				}

				if (empty($ids))
				{
					$this->redirect(Path::instance()->previous());
				}
			}
			catch (Exception $e)
			{
				$invoice_model->transaction_rollback();
				status::error('Error - cannot send invoice(s).');

				$this->redirect('show_all');
			}
		}

		echo $html;
	}
	
	/**
	 * Inserts e-mail into queue with invoice in PDF format as attachment
	 * 
	 * @param Invoice_Model $invoice
	 */
	private function send($invoice, $emails = array(), $phones = array())
	{
		$message_model = new Message_Model();
		
		$invoice_notify_message = $message_model
			->where('type', Message_Model::INVOICE_NOTIFY_MESSAGE)
			->find();
		
		if (!$invoice_notify_message->id)
		{
			throw new Exception('Message for invoice notification not found.');
		}

		// create file attachment
		$file = new File_Model();
		$file_category_model = new File_category_Model();

		$data = Export_Controller::invoice_pdf_as_string($invoice);

		$file->name = __('Tax invoice no') . ' ' . $invoice->invoice_nr . '.pdf';
		$file->mime = upload::get_mime('pdf');
		$file->size = strlen($data);
		$file->hash = sha1($data, true);
		$file->data = $data;
		$file->created = date("Y-m-d H:i:s");
		$file->creator_id = $_SESSION['user_id'];
		$file->file_category_id = $file_category_model
									->get_email_attachments_category_id();
		$file->save_throwable();

		$subject = Settings::get('email_subject_prefix') . ' - ' .
							__('Tax invoice no') . ' ' . $invoice->invoice_nr;

		foreach ($emails as $email)
		{
			$email_queue = Message_Model::send_email(
				$invoice_notify_message,
				$email,
				$invoice->as_array(),
				FALSE,
				$subject,
				$file
			);
			
			$invoice->add($email_queue);
		}

		foreach ($phones as $phone)
		{
			Message_Model::send_sms_message(
				$invoice_notify_message,
				$phone,
				$invoice->as_array(),
				$_SESSION['user_id']
			);
		}

		// change invoice status
		$invoice->status = Invoice_Model::STATUS_SENT;
		$invoice->save_throwable();
	}
}
