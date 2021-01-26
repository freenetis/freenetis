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
 * Controller performs customers actions.
 *  
 * @package Controller
 */
class Customers_Controller extends Controller
{
	/**
	 * SECTIONS
	 */
	const S_OVERVIEW = 'overview';
	const S_MY_SERVICES = 'services';
	const S_BILLING = "billing";
	const S_DOCS = "documents";
	const S_REQUEST = "requests";
	const S_SETTINGS = "settings";

	/** Holds customer_id */
	protected $customer_id;
	/** Holds member_id */
	protected $member_id;
	/** Holds info, if customer has validated account */
	protected $validated;

	/**
	 * Constructor, only test if networks is enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if(!$this->session->get('customer_id') || !$this->session->get('member_id'))
		{
			$this->redirect('login/customer');
		}

		$this->customer_id = $this->session->get('customer_id');
		$this->member_id = $this->session->get('member_id');
		$this->validated = $this->session->get('customer_validated');

		// Check customer access
		$customer = new Customer_Model($this->customer_id);

		if(!$customer->id || !$customer->enabled)
		{
			status::error('Please, log in again.');
			$this->redirect('login/logout');
		}

		// Check if customer has validated account
		if(!$this->validated && !$this->session->get('validation_in_progress'))
		{
			$this->session->set('validation_in_progress', 1);
			$this->redirect('customers/verify_account');
		}
	}
	
	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		url::redirect('customers/overview');
	}
		
	/**
	 * Overview function
	 * 
	 * @author Jakub Juracka
	 */
	public function overview()
	{
		$customer = new Customer_Model($this->customer_id);
		$member = new Member_Model($customer->member_id);

		if (!$member->id || !$customer->id)
			Controller::error (PARAMETER);

		$inv_model = new Invoice_Model();
		$fee_model = new Members_fee_Model();

		$last_invoices = $inv_model->get_all_invoices(0, 4, 'id', 'DESC', 'member_id = ' . $member->id);

		$inv_grid = new Grid('members', null, array
			(
				'use_selector'				=> FALSE,
				'use_paginator'				=> FALSE,
			), FALSE, TRUE);

		$inv_grid->field('id')
			->label('Invoice number');

		$inv_grid->callback_field('date_inv')
			->label('Date of issue')
			->callback('callback::date');

		$inv_grid->callback_field('date_due')
			->label('Due date')
			->callback('callback::date');

		$inv_grid->callback_field('price')
			->label('price out of tax')
			->callback('callback::money');

		$inv_grid->callback_field('price_vat')
			->label('price vat')
			->callback('callback::money', 'round');

		$inv_grid->callback_field('debt')
			->label('State')
			->callback('callback::invoice_state_price');

		$actions = $inv_grid->grouped_action_field();	

		$actions->add_action('id')
			->icon_action('invoice_show')
			->label('Show invoice')
			->url('customers/show_invoice');

		// $actions->add_conditional_action('id')
		// 	->condition('is_paid')
		// 	->icon_action('payment')
		// 	->label('Pay online')
		// 	->url('customers/pay_invoice');

		// load data
		$inv_grid->datasource($last_invoices);

		// Get active services
		$fee_data = $fee_model->get_all_active_service_fees_by_member($this->member_id);

		$fees = new Grid('overview', null, array
		(
			'use_selector'				=> FALSE,
			'use_paginator'				=> FALSE,
		), FALSE, TRUE);

		$fees->callback_field('name')
			->label('Service name')
			->callback('callback::uc_first');

		$fees->callback_field('activation_date')
			->callback('callback::date');

		$fees->callback_field('invoicing_period')
			->callback('callback::invoicing_period_field');

		// Cena bez DPH
		$fees->callback_field('amount')
			->label("price out of tax")
			->callback('callback::money', ["print_zero", 'round']);

		$fees->datasource($fee_data);

		$title = __('Overview');

		$view = new View('main_customers');
		$view->title = $title;
		$view->feedback = self::make_feedback();
		$view->active = self::S_OVERVIEW;
		$view->content = new View('customers/overview');
		$view->content->invoices = $inv_grid;
		$view->content->def_password = $customer->temp_password !== NULL;
		$view->content->fees = $fees;
		$view->render(TRUE);
	}

	/**
	 * Shows detail of service
	 * 
	 * @param int $service_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_service($service_id)
	{
		$service = new Customer_service_Model($service_id);

		if(!$service->id)
		{
			Controller::warning(PARAMETER);
		}

		if($service->is_active_for_customer($this->customer_id) || !$service->has_customer_cond_fees($this->customer_id))
		{
			Controller::error(ACCESS);
		}

		$invoicing_periods = array
			(
				NULL => '---- ' . __('Select period') . ' -----'
			) + Members_fee_Model::get_invoicing_periods(); 

		$breadcrumbs = breadcrumbs::add()
			->link('customers/my_services', __('Services'))
			->text($service->name);

		$title = $service->name;

		$view = new View('main_customers');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->active = self::S_MY_SERVICES;
		$view->content = new View('customers/show_service');
		$view->content->service = $service;
		$view->content->invoicing_periods = $invoicing_periods; 
		$view->render(TRUE);
	}


	/**
	 * Customer services
	 * 
	 * @author Jakub Juracka
	 */
	public function my_services()
	{
		$fee_model = new Members_fee_Model();
		$service_model = new Customer_service_Model();

		$offers = $service_model->get_customer_avail_services($this->customer_id);

		$fee_data = $fee_model->get_all_active_service_fees_by_member($this->member_id);

		$fees = new Grid('overview', null, array
		(
			'use_selector'				=> FALSE,
			'use_paginator'				=> FALSE,
		), FALSE, TRUE);

		$fees->callback_field('name')
			->label('Service name')
			->callback('callback::uc_first');

		$fees->callback_field('activation_date')
			->callback('callback::date');

		$fees->callback_field('invoicing_period')
			->callback('callback::invoicing_period_field');

		$fees->callback_field('free_storno')
			->callback('callback::free_storno_field');

		// Cena bez DPH
		$fees->callback_field('amount')
			->label("price out of tax")
			->callback('callback::money', ["print_zero", 'round']);

		$fees->datasource($fee_data);

		$title = __('Services');

		$view = new View('main_customers');
		$view->title = $title;
		$view->feedback = self::make_feedback();
		$view->active = self::S_MY_SERVICES;
		$view->content = new View('customers/services');
		$view->content->fees = $fees;
		$view->content->offers = $offers;
		$view->render(TRUE);
	}

	/**
	 * Creates default feedback window for customer section
	 */
	public static function make_feedback()
	{
		return customer_feedback::add()
			->action("customers/add_request")
			->method("POST")
			->title(__('Need some help') . "?")
			->dropdown('Request type', 'type', Customer_request_Model::get_all_types())
			->textarea('Request text', 'text', __('Please specify your request') . '...')
			->submit('Send');
	}

	/**
	 * Shows service detail
	 * 
	 * @param int $service_id
	 */
	public function order_service($service_id)
	{
		$service = new Customer_service_Model($service_id);
		$customer = new Customer_Model($this->customer_id);
		$token = isset($_POST['token']) ? $_POST['token'] : NULL;

		if(!$service->id || !$customer->id)
		{
			status::error('Invalid request.');
			$this->redirect('customers/my_services');
		}

		try
		{
			$service->transaction_start();

			// First, check token
			if(!Customer_authentication_Model::check_by_token($token))
			{
				throw new Exception('Request was not authenticated.');
			}

			// Check, if customer has already activated this service
			if($service->is_active_for_customer($this->customer_id))
			{
				throw new Exception('Service is already active.');
			}

			// Checks, if service is self-activable by current customer and has all cond fees
			if(!$service->is_self_activable_by_customer($this->customer_id) || !$service->has_customer_cond_fees($this->customer_id))
			{
				throw new Exception(__('Service cannot be activated.') . " " . __("Please contact our customer support."));
			}

			// Get service fees
			$fees = ORM::factory('customer_service_fee')
				->where(array
					(
						'customer_service_id' => $service->id,
						'type'	=> Customer_service_fee_Model::TYPE_STARNDARD
					))
				->find_all();

			if(!count($fees))
			{
				throw new Exception('Invalid request.');
			}

			// Find proper contract
			$contract_model = new Contract_Model();
			$contract = $contract_model->get_active_contract_by_member($customer->member_id);

			if(!$contract->id)
			{
				throw new Exception('Cannot find active contract.');
			}

			// Add amendment
			$amendment = new Contract_Model();
			$amendment->member_id = $this->member_id;
			$amendment->contract_id = $contract->id;
			$amendment->type = Contract_Model::TYPE_AMENDMENT_FEE_ACTIVATION;
			$amendment->signed = 1;
			$amendment->duration = 0;
			$amendment->data = json_encode($service->as_array());
			$amendment->comment = __("Service") . ' - ' . $service->name;

			if($service->invoicing_start == Customer_service_Model::S_TYPE_IMMEDIATELY)
			{
				$amendment->start_date = date('Y-m-d');
			}
			else
			{
				$amendment->start_date = date('Y-m', strtotime('+1 month')) . '-01';
			}

			if($service->maximum_duration && $service->maximum_duration > 0)	
			{
				$amendment->end_date = date('Y-m-d', strtotime("+$service->maximum_duration months", strtotime($amendment->start_date)));
				$amendment->auto_switch_to_indefinite = 0;
			}
			else
			{
				$amendment->end_date = "2033-12-31";
				$amendment->auto_switch_to_indefinite = 1;
			}

			$amendment->save_throwable();

			// Add service detail
			$mf_customer_service = new Members_fee_customer_service_Model();
			$mf_customer_service->customer_service_id = $service->id;
			$mf_customer_service->name = $service->name;
			$mf_customer_service->save_throwable();

			foreach($fees as $f)
			{
				$fee = new Fee_Model($f->fee_id);
				$member_fee = new Members_fee_Model();

				$member_fee->fee_id = $fee->id;
				$member_fee->member_id = $customer->member_id;
				$member_fee->service_id = $mf_customer_service->id;
				$member_fee->contract_id = $amendment->id;
				$member_fee->account_assignment_id = $service->default_account_assignment_id;
				$member_fee->order_id = $service->default_order_id;
				$member_fee->speed_class_id = $fee->default_speed_class_id;
				$member_fee->phone_group_id = NULL;
				$member_fee->activation_date = $amendment->start_date;
				$member_fee->deactivation_date = $amendment->end_date;

				// free storno
				if($service->free_storno && $service->free_storno > 0)
				{
					$member_fee->free_storno_date = date('Y-m-d', strtotime("+$service->free_storno months", strtotime($member_fee->activation_date)));
				}

				if(!$service->benefit_amount && $service->benefit_amount > 0 && $service->benefit_duration && $service->benefit_duration > 0)
				{
					$member_fee->benefit_amount = $service->benefit_amount;
					$member_fee->benefit_date_end = date('Y-m-d', strtotime("+$service->benefit_duration months", strtotime($member_fee->activation_date)));
				}

				if($service->minimum_duration && $service->minimum_duration > 0)
				{
					$member_fee->commitment_end_date = date('Y-m-d', strtotime("+$service->minimum_duration months", strtotime($member_fee->activation_date)));
				}

				$member_fee->amount = $service->amount;
				$member_fee->priority = 1;
				$member_fee->invoicing = 1;	
				$member_fee->invoicing_auto = 1;
				$member_fee->invoicing_period = $service->default_invoicing_period;
				$member_fee->invoicing_type = $service->default_invoicing_type;
				$member_fee->invoicing_with_date = $service->default_invoicing_with_date;
				$member_fee->invoicing_with_number = $service->default_invoicing_with_number;
				$member_fee->minimal_invoice_amount = 10; 
				$member_fee->minimal_fulfilment_amount = NULL;
				$member_fee->due_days = $service->default_due_days;

				$member_fee->save_throwable();
			}

			$service->transaction_commit();
			status::success('Service was successfully activated.');
		}
		catch(Exception $e)
		{
			print_r($e);
			die();
			status::error('Cannot activate service.', $e);
			$service->transaction_rollback();
			$this->redirect('customers/show_service/' . $service->id);
		}

		$this->redirect('customers/my_services');
	}

	/**
	 * Customer billing
	 * 
	 */
	public function billing(
			$limit_results = 10, $order_by = 'order_number',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1
	)
	{
		$inv_model = new Invoice_Model();

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'invoice_nr', 'date_inv', 'date_due', 'price', 'price_vat', 'debt'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'invoice_nr';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		$filter_sql = 'member_id = ' . $this->member_id;

		$total_invoices = $inv_model->count_all_invoices($filter_sql);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_invoices)
		{
			$sql_offset = 0;
		}

		$last_invoices = $inv_model->get_all_invoices($sql_offset, $limit_results, $order_by, $order_by_direction, $filter_sql);

		// path to form
		$path = Config::get('lang') . '/customers/billing/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;

		$inv_grid = new Grid('customers', null, array
			(
				'current'					=> $limit_results,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_invoices) ? $total_invoices : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'use_selector'				=> true,
			), FALSE, TRUE);

			$inv_grid->order_field('invoice_nr')
			->label('Invoice number');

		$inv_grid->order_callback_field('date_inv')
			->label('Date of issue')
			->callback('callback::date');

		$inv_grid->order_callback_field('date_due')
			->label('Due date')
			->callback('callback::date');

		$inv_grid->order_callback_field('price')
			->callback('callback::money');

		$inv_grid->order_callback_field('price_vat')
			->label('price vat')
			->callback('callback::money', 'round');

		$inv_grid->order_callback_field('debt')
			->label('State')
			->callback('callback::invoice_state_price');

		$actions = $inv_grid->grouped_action_field();	

		$actions->add_action('id')
			->icon_action('invoice_show')
			->label('Show invoice')
			->url('customers/show_invoice');

		// $actions->add_conditional_action('id')
		// 	->condition('is_paid')
		// 	->icon_action('payment')
		// 	->label('Pay online')
		// 	->url('customers/pay_invoice');

		// load data
		$inv_grid->datasource($last_invoices);

		$title = __('Billing');

		$view = new View('main_customers');
		$view->title = $title;
		$view->feedback = self::make_feedback();
		$view->active = self::S_BILLING;
		$view->content = new View('customers/billing');
		$view->content->invoices = $inv_grid;
		$view->render(TRUE);
	}

	/**
	 * Customer services
	 * 
	 * 
	 */
	public function requests($limit_results = 10, $order_by = 'create_date',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		$request_model = new Customer_request_Model();

		// parameters control
		$allowed_order_type = array
		(
			'id',"state", "enum_type_id", "create_date", "last_edit_date" 
		);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		$total_requests = $request_model->get_all_count_by_customer($this->customer_id);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_requests)
		{
			$sql_offset = 0;
		}

		$requests = $request_model->get_all_by_customer($this->customer_id, $sql_offset, $limit_results, $order_by, $order_by_direction);

		// path to form
		$path = Config::get('lang') . '/customers/requests/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;

		$grid = new Grid('customers', null, array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 20,
				'selector_min' 				=> 10,
				'selector_max_multiplier'   => 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_requests) ? $total_requests : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
			), False, TRUE);

		$grid->order_field('id')
			->label("Number");

		$grid->order_callback_field('enum_type_id')
			->label('Type')
			->callback("callback::customer_request_type");

		$grid->callback_field('text')
			->label('Request text')
			->callback('callback::limited_text');

		$grid->order_callback_field('state')
			->callback('callback::customer_request_state');

		$grid->order_callback_field('last_edit_date')
			->label("Last edit")
			->callback("callback::datetime");

		$grid->order_callback_field('create_date')
			->callback("callback::date");

		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
			->icon_action('show')
			->label('Show')
			->url('customers/show_request');

		$actions->add_conditional_action('id')
			->condition('is_not_customer_request_closed')
			->icon_action('activate')
			->label('Close request')
			->url('customers/close_request');

		$grid->datasource($requests);

		$title = __('Requests');

		$links = array
		(
			html::anchor('customers/add_request', __('Create new request'))
		);

		$view = new View('main_customers');
		$view->title = $title;
		$view->feedback = self::make_feedback();
		$view->active = self::S_REQUEST;
		$view->content = new View('customers/requests');
		$view->content->links = $links;
		$view->content->requests = $grid;
		$view->render(TRUE);
	}



	/**
	 * Adds new request
	 * 
	 */
	public function add_request()
	{
		$req_model = new Customer_request_Model();
		$customer = new Customer_Model($this->customer_id);

		$types = $req_model->get_all_types();

		$form = new Forge('');

		$form->group('Request detail');

		$form->dropdown('type')
			->options($types)
			->rules('required')
			->label('Request type');

		$form->textarea('text')
			->label("Request text")
			->style('width:600px')
			->rules('required');

		$form->submit('Send');

		if($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$req_model->transaction_start();

				$request = new Customer_request_Model();
				$request->customer_id = $this->customer_id;
				$request->enum_type_id = $form_data['type'];
				$request->text = $form_data['text'];
				$request->state = Customer_request_Model::STATE_NEW;

				$request->save_throwable();

				// Send email with confirmation
				$message_model = new Message_Model();
				$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_NEW_REQUEST);
				$email_text = $message->email_text;

				$data = array
				(
					'number' => $request->id,
					'type'	=> $request->get_request_type(),
					'text'	=> $request->text
				);

				foreach($data as $key => $val)
				{
					$email_text = str_replace("{{$key}}", $val, $email_text);
				}

				$email_queue = new Email_queue_Model();

				$email_queue->from = Settings::get('email_default_customer_email');
				$email_queue->to = $customer->email;
				$email_queue->subject = Settings::get("email_customer_subject_prefix") . " - " . __('New request created');
				$email_queue->body = $email_text;
				$email_queue->state = Email_queue_Model::STATE_NEW;
				$email_queue->customer_id = $customer->id;

				$email_queue->save_throwable();

				$req_model->transaction_commit();
				status::success(__('Request was successfully saved.') . " " . __('You will be informed about progress by email.'));
				$this->redirect('customers/show_request/' . $request->id);
			}
			catch(Exception $e)
			{
				$req_model->transaction_rollback();
				status::error('Cannot save request detail.');
				$this->redirect(Path::instance()->previous());
			}
		}

		$title = __('Add new request');

		$breadcrumbs = breadcrumbs::add()
			->link('customers/requests', 'Requests')
			->text($title);

		$view = new View('main_customers');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->active = self::S_REQUEST;
		$view->content = new View('form');
		$view->content->customer = true;
		$view->content->headline = '';
		$view->content->form = $form->html();
		// $view->content = new View('customers/requests');
		// $view->content->links = $links;
		// $view->content->requests = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows request detail
	 * 
	 * @param int $request_id
	 */
	public function show_request($request_id)
	{
		$request = new Customer_request_Model($request_id);

		if(!$request->id)
		{
			status::warning(PARAMETER);
			$this->redirect('customers/requests');
		}

		if($request->customer_id !== $this->customer_id)
		{
			status::error(ACCESS);
			$this->redirect('customers/requests');
		}

		// CREATE CHAT
		$chat = new Chat(NULL, $request->get_chat_data(), array
			(
				'json_target' => url::base() . "cs/json/add_customer_request_comment/$request->id",
				'right' => 'r',
				'active' => $request->state !== Customer_request_Model::STATE_RESOLVED
				// "flip" => false
			));

		$chat->title('name');

		$chat->text('text');

		$chat->additional('create_date', 'callback::datetime');

		$breadcrumbs = breadcrumbs::add()
			->link('customers/requests', __('Requests'))
			->text(__("Request n.") . " " . $request->id);

		$links = [];

		if($request->state !== $request::STATE_RESOLVED)
		{
			$links = array
			(
				html::anchor('customers/close_request/' . $request->id, __('Close request'))
			);
		}

		$title = __('Request n.') . " $request->id";

		$view = new View('main_customers');
		$view->title = $title;
		$view->active = self::S_REQUEST;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customers/show_request');
		$view->content->links = $links;
		$view->content->request = $request;
		$view->content->chat = $chat;
		$view->render(TRUE);
	}

	/**
	 * Closes request
	 * 
	 * @param int $request_id
	 * 
	 * @author Jakub Juracka
	 */
	public function close_request($request_id)
	{
		$request = new Customer_request_Model($request_id);
		$customer = new Customer_Model($this->customer_id);

		if(!$request->id || $request->customer_id !== $this->customer_id)
		{
			Controller::error(ACCESS);
		}

		if($request->state !== Customer_request_Model::STATE_RESOLVED)
		{
			try
			{
				$request->state = Customer_request_Model::STATE_RESOLVED;
				$request->save_throwable();
			}
			catch(Exception $e)
			{
				status::error('Cannot close request. Try again later.');
				$this->redirect(Path::instance()->previous());
			}
		}

		status::success('Request has been successfully closed.');
		$this->redirect(Path::instance()->previous());
	}

	/**
	 * Customer services
	 * 
	 */
	public function docs()
	{
		// Get documents
		$file_model = new File_Model();
		$files = $file_model->get_all_files(File_category_Model::CUSTOMER_DOCS);

		$grid = new Grid('customer_settings/documents','', array
			(
				'use_selector' => false,
				'use_paginator' => false
			), False, True);

		$grid->field('description');

		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
			->icon_action('download')
			->label('Download file')
			->url('files/download');

		$grid->datasource($files);

		// breadcrumbs
		// $breadcrumbs = breadcrumbs::add()
		// 	->link('customers/overview', __('Overview'))
		// 	->text('Documents');

		$title = __('Documents');

		$view = new View('main_customers');
		$view->title = $title;
		$view->feedback = self::make_feedback();
		// $view->breadcrumbs = $breadcrumbs;
		$view->active = self::S_DOCS;
		$view->content = new View('customers/docs');
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Validates user contact information
	 */
	public function verify_account()
	{
		$customer = new Customer_Model($this->customer_id);

		if($customer->validated)
		{
			$this->redirect('customers/overview');
		}

		if($_POST)
		{
			$auth_model = new Customer_authentication_Model();
			$form_data = $_POST;

			$token = isset($form_data['token']) ? $form_data['token'] : NULL;
			$auth = $auth_model->get_by_token($token);

			if(!$auth || !$auth->id || $auth->state !== Customer_authentication_Model::STATE_AUTHENTICATED)
			{
				throw new Exception('Request is not authenticated.');
			}

			try
			{
				$customer->email = $form_data['email'];
				$customer->phone = $form_data['phone'];
				$customer->validated = 1;

				$customer->save_throwable();
				$this->session->set('customer_validated', 1);
				$this->session->set('validation_in_progress', 0);

				status::success('Account has been successfully verified.');

				$this->redirect('overview');
			}
			catch(Exception $e)
			{
				status::error('Cannot save customer info.');
			}
		}

		$emails = explode(';', $customer->email);
		$phones = explode(';', $customer->phone);

		$valid_emails = [];
		$valid_phones = [];

		// Check emails
		foreach($emails as $e)
		{
			if(trim($e) == '')
			{
				continue;
			}
			$valid_emails[] = $e;
		}

		// Check phones
		foreach($phones as $p)
		{
			if(trim($p) == '')
			{
				continue;
			}
			$valid_phones[] = $p;
		}

		$title = __('Verify account');

		$view = new View('customers/verify_account');
		$view->title = $title;
		$view->emails = $valid_emails;
		$view->phones = $valid_phones;
		$view->customer = $customer;
		$view->render(TRUE);
	}


	/**
	 * Customer services
	 * 
	 */
	public function settings()
	{
		$customer_account = new Customer_Model($this->customer_id);

		$password_form = new Forge();

		$password_form->group('Change password');

		$password_form->input('username')
			->value($customer_account->username)
			->rules('required|length[5,25]');

		$password_form->input('password')
			->rules('required|length[6,20]')
			->type('password');

		$password_form->input('password_confirm')
			->label('Confirm password')
			->rules('required|length[6,20]')
			->type('password');

		$password_form->submit('Change');

		if($password_form->validate())
		{
			$form_data = $password_form->as_array();
			$username = $form_data['username'];
			$password = $form_data['password'];
			$password_confirm = $form_data['password_confirm'];

			// Check if username already exists
			$exists = ORM::factory('customer')->where(array
				(
					'username' => $username,
					'id !=' => $customer_account->id
				))
				->find();

			if($password !== $password_confirm)
			{
				$password_form->password_confirm->add_error('required', __('Passwords doesnt match.'));
			}
			else if($exists && $exists->id)
			{
				$password_form->username->add_error('required', __('Username already exists.'));
			}
			else
			{
				try
				{
					$customer_account->transaction_start();

					$customer_account->username = $username;
					$customer_account->password = sha1($password);
					$customer_account->temp_password = NULL;

					$customer_account->save_throwable();

					status::success('Password has been successfully changed.');
					
					$customer_account->transaction_commit();

					$this->redirect('customers/settings');
				}
				catch(Exception $e)
				{
					$customer_account->transaction_rollback();
				}
			}
		}

		$title = __('My services');

		$view = new View('main_customers');
		$view->title = $title;
		$view->active = self::S_SETTINGS;
		$view->content = new View('customers/settings');
		$view->content->password_form = $password_form->html();
		$view->render(TRUE);
	}

	/**
	 * Invoice detail function
	 * 
	 * @param int $invoice_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_invoice($invoice_id = NULL)
	{
		$invoice = new Invoice_Model($invoice_id);

		if(!$invoice->id)
		{
			status::error('Invalid invoice id.');
			$this->redirect('customers/billing');
		}

		// Check, if current user owns wanted invoice
		if($invoice->member_id !== $this->member_id)
		{
			status::error(ACCESS);
			$this->redirect('customers/billing');
		}

		$invoice_item_model = new Invoice_item_Model();
		$invoice_message_model = new Invoices_message_Model();
				
		$invoice_items = $invoice_item_model->get_items_of_invoice(
			$invoice_id
		);
    	
		$invoice_messages = $invoice_message_model->get_list_by_invoice_id($invoice_id);

		// create grid
		$grid = new Grid('invoice_items', NULL, array
		(
			'use_paginator'				=> FALSE,
			'use_selector'				=> FALSE,
		), NULL, TRUE);

		$grid->field('name');

		$grid->callback_field('vat_rate_perc')
				->label('VAT rate')
				->callback('callback::percent');

		$grid->callback_field('price')
				->callback('callback::price');

		$grid->callback_field('vat_included')
				->label('VAT included')
				->callback('callback::boolean');

		$grid->field('quantity');

		$grid->callback_field('total_price')
				->callback('callback::price');

		$grid->callback_field('total_vat')
				->label('Total VAT')
				->callback('callback::price');

		$grid->callback_field('total_price_vat')
				->label('total price with vat')
				->callback('callback::price');


                // create notifications grid
		$notifications_grid = new Grid('invoices_messages', NULL, array
		(
			'use_paginator'	=> false,
			'use_selector'	=> false
		));


		$notifications_grid->field('id')
				->label('ID');

		$notifications_grid->field('name')
				->label("Sent by user");

		$notifications_grid->callback_field('type')
				->callback('message_field');

		$notifications_grid->field('emails');

		$notifications_grid->field('phones');

		$notifications_grid->field('date');

		$notifications_grid->datasource($invoice_messages);

		//set up links
		$links = array();

		$links[] = html::anchor(
			'export/invoice_pdf/' . $invoice->id,
			__('Download') . " [PDF]",
			array('target' => '__blank')
		);

		// if($invoice->debt && $invoice->debt > 10)
		// {
		// 	$links[] = html::anchor(
		// 		'customers/pay_invoice/' . $invoice->id,
		// 		__('Pay online'),
		// 		array ('class' => 'popup_link')
		// 	);
		// }
		

		$grid->datasource($invoice_items);


		$total_price = $invoice->get_total_price();

		$total_vat = $invoice->get_total_vat();

		$total_price_vat = $invoice->get_total_price_vat();

		$rounded_price = Invoice_Model::get_rounded_price(
			$total_price_vat,
			$invoice->rounding_type
		);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('customers/billing', __('Billing'))
				->text($invoice);

		$rounding_amount = round ($rounded_price - $total_price_vat, 2);

		$view = new View('main_customers');
		$view->title = __('Invoice') ." ". __('n') . " $invoice->invoice_nr";
		$view->active = self::S_BILLING;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('customers/show_invoice');
		$view->content->headline = __('Show invoice');
		$view->content->invoice = $invoice;
		$view->content->links = $links;
		$view->content->grid = $grid;
		$view->content->notifications_grid = $notifications_grid;
		$view->content->prices = $invoice->get_vat_prices();
		$view->content->total_price = $total_price;
		$view->content->total_vat = $total_vat;
		$view->content->total_price_vat = $total_price_vat;
		$view->content->rounding_amount = $rounding_amount;
		$view->content->rounded_price = $rounded_price;
		$view->render(TRUE);
	}
}