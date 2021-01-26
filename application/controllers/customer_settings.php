<?php

use DeepCopy\Exception\PropertyException;

defined('SYSPATH') or die('No direct script access.');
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
class Customer_settings_Controller extends Controller
{
	/** Setting sections */
	const SECTION_DOCS = 'documents';
	const SECTION_FEES = 'fees';
	const SECTION_REQUESTS = 'requests';
	const SECTION_CUSTOMERS = 'accounts';

	/** All sections */
	protected $sections;

	/**
	 * Constructor, only test if networks is enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if (!$this->acl_check_view('Customer_settings_Controller', 'customer_settings'))
			Controller::error (ACCESS);

		$this->sections = array();
		
		if($this->acl_check_view('Customer_settings_Controller', 'documents'))
		{
			$this->sections[self::SECTION_DOCS] = __('Documents');
		}

		if($this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			$this->sections[self::SECTION_REQUESTS] = __("Requests");
		}

		if($this->acl_check_view('Customer_settings_Controller', 'fees'))
		{
			$this->sections[self::SECTION_FEES] = __('Services');
		}

		if($this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			$this->sections[self::SECTION_CUSTOMERS] = __('Accounts');
		}

		if(!count($this->sections))
		{
			$this->sections = NULL;
		}
	}
	
	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		
		if($this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			url::redirect('customer_settings/' . self::SECTION_REQUESTS);
		}

		elseif($this->acl_check_view('Customer_settings_Controller', 'fees'))
		{
			url::redirect('customer_settings/' . self::SECTION_FEES);
		}

		elseif($this->acl_check_view('Customer_settings_Controller', 'documents'))
		{
			url::redirect('customer_settings/' . self::SECTION_DOCS);
		}

		elseif($this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			url::redirect('customer_settings/' . self::SECTION_CUSTOMERS);
		}

		else
		{
			Controller::error(ACCESS);
		}
	}

	/**
	 * Accounts sections
	 * 
	 * @author Jakub Juracka
	 */
	public function accounts($limit_results = 40, 
		$order_by = 'id',
		$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer_model = new Customer_Model();

		$enabled_types = array
		(
			0 => __('Disabled'),
			1 => __('Enabled'),
		);

		// Filter
		$filter_form = new Filter_form('');
		
		$filter_form->add('id')
			->type("number");

		$filter_form->add('name');

		$filter_form->add('username');

		$filter_form->add('member_name')
			->label('Member')
			->callback('json/member_name');

		$filter_form->add('email');

		$filter_form->add('phone');

		$filter_form->add('enabled')
			->label("Allowed")
			->type('select')
			->values($enabled_types);

		$total_accounts = $customer_model->count_all_accounts($filter_form->as_sql());

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'name', 'enabled'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/accounts/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_accounts)
			$sql_offset = 0;

		$accounts = $customer_model->get_all_accounts($sql_offset, $limit_results, $order_by, $order_by_direction, $filter_form->as_sql());

		$grid = new Grid('customer_settings/accounts', __('Accounts'), array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 40,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_accounts) ? $total_accounts : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'   					=> $filter_form
			));

		if ($this->acl_check_new('Customer_settings_Controller', 'accounts'))
		{
			$grid->add_new_button('customer_settings/add_accounts', __('Add new accounts'));
		}

		$grid->field('id');

		$grid->field('name');

		$grid->callback_field('member_id')
			->label('Member')
			->callback('callback::member_field');

		$grid->field('email');

		$grid->field('phone');

		$grid->callback_field('enabled')
			->label('Allowed')
			->callback('callback::enabled_field');

		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
			->icon_action('show')
			->label('Show customer')
			->url('customer_settings/show_customer');

		if($this->acl_check_delete('Customer_settings_Controller', 'accounts'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->label('delete customer')
				->url('customer_settings/delete_account')
				->class('delete_link');
		}

		$grid->datasource($accounts);

		// LINKS
		$links = array();
		
		// VIEW
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('accounts');
		$view->content = new View('customer_settings/main');
		$view->content->content = $grid;
		$view->content->links = $links;
		$view->content->headline = __('Accounts');
		$view->content->current = self::SECTION_CUSTOMERS;

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}

	/**
	 * Adds new accounts
	 * 
	 * @param int $member_id
	 * 
	 * @author Jakub Juracka
	 */
	public function add_accounts($member_id = NULL)
	{
		// access control
		if(!$this->acl_check_new('Customer_settings_Controller', 'accounts') || 
			!$this->acl_check_view('Members_Controller', 'members'))
		{
			Controller::error(ACCESS);
		}

		$member = new Member_Model($member_id);

		if($member_id && !$member->id)
		{
			Controller::warning(PARAMETER);
		}

		$customer_model = new Customer_Model();
		$users_contact_model = new Users_contacts_Model();

		$form = new Forge();

		if(!$member->id)
		{
			$members = $customer_model->get_all_unassigned_members();

			$form->group('Members');

			$form->dropdown('members[]')
				->label('Choose members')
				->rules('required')
				->multiple('multiple')
				->size(10)
				->options($members);

			$form->submit('Add');

			// Breadcrumbs
			$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/accounts', __("customer section administration") . ": " . __('Accounts'))
			->text('Add new accounts');
		}
		else
		{
			$main_user = new User_Model($member->get_main_user());

			$email = $users_contact_model->get_verified_contact($main_user->id, Contact_Model::TYPE_EMAIL);
			$phone = $users_contact_model->get_verified_contact($main_user->id, Contact_Model::TYPE_PHONE);

			if(!$email || !$phone)
			{
				status::error('Missing approved email or phone number.');
				$this->redirect(Path::instance()->previous());
			}

			$form->group('Basic info');

			$form->input('username')
				->rules('required')
				->value($main_user->login);

			$form->input('name')
				->rules('required')	
				->value($main_user->name . ' ' . $main_user->surname);

			$form->input('email')
				->disabled('disabled')
				->value($email);

			$form->input('phone')
				->disabled('disabled')
				->value($phone);

			$form->submit('Add');

			// Breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('members/show/' . $member->id, $member->name)
				->text('Add new account');
		}

		if($form->validate())
		{
			$data = $form->as_array();

			try
			{
				$customer_model->transaction_start();

				if(!$member->id)
				{
					$members = $data['members'];

					if(!is_array($members) || !count($members))
					{
						throw new Exception('No members selected.');
					}
					
					foreach($members as $member_id)
					{
						$member = new Member_Model($member_id);
						// If customer exists, continue
						if(!$member->id || ($member->customers && count($member->customers)))
						{
							continue;
						}

						$main_user = new User_Model($member->get_main_user());

						// Check username
						$new_username = $main_user->login;
						$iterator = 1;
						$t = $new_username;

						while(True)
						{
							$exists = ORM::factory('customer')->where('username', $t)->find();

							if($exists->id)
							{
								$iterator++;
								$t = $new_username . "_$iterator";
							}
							else
							{
								break;
							}
						}

						$new_username = $t;

						$password = security::generate_password(8);

						$customer = new Customer_Model();

						$customer->member_id = $member->id;
						$customer->name = $main_user->name . ' ' . $main_user->surname;
						$customer->email = $users_contact_model->get_verified_contact($main_user->id, Contact_Model::TYPE_EMAIL);
						$customer->phone = $users_contact_model->get_verified_contact($main_user->id, Contact_Model::TYPE_PHONE);
						$customer->temp_password = sha1($password);
						$customer->password = NULL;
						$customer->username = $new_username;
						$customer->enabled = 1;

						$customer->save_throwable();

						// Send email with login info
						$message_model = new Message_Model();
						$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_ACCOUNT_CREATE);
						$email_text = $message->email_text;

						if(!$email_text || trim($email_text) == '')
						{
							throw new Exception('Email message is empty.');
						}

						$data = array
						(
							'username' => $customer->username,
							"password" => $password
						);

						foreach($data as $key => $val)
						{
							$email_text = str_replace("{{$key}}", $val, $email_text);
						}

						$email_queue = new Email_queue_Model();

						$email_queue->from = Settings::get('email_default_customer_email');
						$email_queue->to = $customer->email;
						$email_queue->subject = Settings::get("email_customer_subject_prefix") . " - " . __('New account');
						$email_queue->body = $email_text;
						$email_queue->state = Email_queue_Model::STATE_NEW;
						$email_queue->customer_id = $customer->id;

						$email_queue->save_throwable();
					}

					$customer_model->transaction_commit();

					status::success(__("Customer accounts were successfully added."));

					$this->redirect('customer_settings/accounts');
				}
				else
				{
					// Check, if username already exists
					$customer = ORM::factory('customer')->where('username', $data['username'])->find();

					if($customer->id)
					{
						$form->username->add_error('required', __('Login is already in use.'));
						throw new Exception('Login is already in use.');
					}

					if(!$data['username'] || !$email || !$phone)
					{
						throw new Exception('Missing info.');
					}

					$password = security::generate_password(8);

					$customer = new Customer_Model();

					$customer->member_id = $member->id;
					$customer->name = $data["name"];
					// generate one_time password
					$customer->temp_password = sha1($password);
					$customer->password = NULL;
					$customer->username = $data['username'];
					$customer->phone = $phone;
					$customer->email = $email;
					$customer->enabled = 1;

					$customer->save_throwable();

					// Send email with login info
					$message_model = new Message_Model();
					$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_ACCOUNT_CREATE);
					$email_text = $message->email_text;

					if(!$email_text || trim($email_text) == '')
					{
						throw new Exception('Email message is empty.');
					}

					$data = array
					(
						'username' => $customer->username,
						"password" => $password
					);

					foreach($data as $key => $val)
					{
						$email_text = str_replace("{{$key}}", $val, $email_text);
					}

					$email_queue = new Email_queue_Model();

					$email_queue->from = Settings::get('email_default_customer_email');
					$email_queue->to = $customer->email;
					$email_queue->subject = Settings::get("email_customer_subject_prefix") . " - " . __('New account');
					$email_queue->body = $email_text;
					$email_queue->state = Email_queue_Model::STATE_NEW;
					$email_queue->customer_id = $customer->id;

					$email_queue->save_throwable();

					$customer_model->transaction_commit();

					status::success('Customer account was successfully added.');
					$this->redirect('members/show/' . $member->id);
				}
			}
			catch(InvalidArgumentException $e)
			{
				status::error(__($e->getMessage()));
				$customer_model->transaction_rollback();
			}
			catch(Exception $e)
			{
				status::error(__('Problem occured while saving data.'), $e);
				$customer_model->transaction_rollback();
			}
		}

		$view = new View('main');
		$view->title = __('Add new accounts');
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = __('Add new accounts');
		$view->content->form = $form->html();

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}

	/**
	 * Deletes customer account
	 * 
	 * @param int $account_id
	 * 
	 * @author Jakub Juracka
	 */
	public function delete_account($account_id)
	{
		if(!$this->acl_check_delete('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($account_id);
		$customer_request_model = new Customer_request_Model();
		$customer_auth_model = new Customer_authentication_Model();

		if(!$customer->id)
		{
			Controller::warning(PARAMETER);
		}

		try
		{
			$customer->transaction_start();

			// Check, if customer has already some actions in customer section
			$auths = $customer_auth_model->where('customer_id', $customer->id)->find_all();
			$requests = $customer_request_model->where('customer_id', $customer->id)->find_all();

			if(count($auths))
			{
				throw new Exception(__('Customer has already done some actions in customer section.'));
			}

			if(count($requests))
			{
				throw new Exception(__('Customer has some requests.'));
			}

			$customer->delete_throwable();

			status::success('Account was deleted.');

			$customer->transaction_commit();
		}
		catch (Exception $e)
		{
			status::error(__('Cannot delete account.') . ' ' . $e->getMessage(), $e);
			$customer->transaction_rollback();
		}

		$this->redirect(Path::instance()->previous());
	}
		
	/**
	 * Documents sections
	 * 
	 * @author Jakub Juracka
	 */
	public function documents()
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'documents'))
		{
			Controller::error(ACCESS);
		}

		$file_model = new File_Model();
		$files = $file_model->get_all_files(File_category_Model::CUSTOMER_DOCS);

		$grid = new Grid('customer_settings/documents', __('Documents'), array
			(
				'use_selector' => false,
				'use_paginator' => false
			));

		if ($this->acl_check_new('Customer_settings_Controller', 'documents'))
		{
			$grid->add_new_button('files/add/' . File_category_Model::CUSTOMER_DOCS, __('Add new file'));
		}

		$grid->field('id');

		$grid->field('name');

		$grid->field('description');

		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
			->icon_action('download')
			->label('Download file')
			->url('files/download');

		if($this->acl_check_edit('Customer_settings_Controller', 'documents'))
		{
			$actions->add_action('id')
			->icon_action('edit')
			->label('Edit file')
			->url('files/edit');
		}
		if($this->acl_check_delete('Customer_settings_Controller', 'documents'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->label('delete file')
				->url('files/delete')
				->class('delete_link');
		}

		$grid->datasource($files);

		// LINKS
		$links = array();

		// VIEW
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('documents');
		$view->content = new View('customer_settings/main');
		$view->content->content = $grid;
		$view->content->links = $links;
		$view->content->headline = __('Documents');
		$view->content->current = self::SECTION_DOCS;

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}
		
	/**
	 * Feees sections
	 * 
	 * @author Jakub Juracka
	 */
	public function fees($limit_results = 40, 
		$order_by = 'last_edit_date',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		// check if logged user have access right to view all fees
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'name', 'assigned_fees', 'required_fees', 'active_since', 'active_until',
			'amount', 'benefit_amount', 'benefit_duration'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/fees/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		$customer_service_model = new Customer_service_Model();

		// Filter
		$filter_form = new Filter_form('');
		
		$filter_form->add('id')
			->type("number");

		$filter_form->add('name');

		$filter_form->add('description');

		$filter_form->add('active_since')
			->label('Valid since')
			->type('date');

		$filter_form->add('active_until')
			->label('Valid until')
			->type('date');

		$filter_form->add('amount')
			->label('Price')
			->type('number');

		$filter_form->add('benefit_amount')
			->label('Benefit price')
			->type('number');

		$filter_form->add('benefit_duration')
			->type('number');

		$total_services = $customer_service_model->count_all_services($filter_form->as_sql());

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_services)
			$sql_offset = 0;

		$services = $customer_service_model->get_all_services($sql_offset, $limit_results, $order_by, $order_by_direction, $filter_form->as_sql());

		$grid = new Grid('customer_settings/fees', __('Services'), array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 20,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_services) ? $total_services : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'   					=> $filter_form
			));

		if ($this->acl_check_new('Customer_settings_Controller', 'fees'))
		{
			$grid->add_new_button('customer_settings/add_service', __('Add new service'));
		}

		$grid->field('id');

		$grid->field('name');

		$grid->callback_field('description')
			->callback("callback::limited_text");

		$grid->callback_field('visibility')
			->callback('callback::visibility');

		$grid->callback_field('active_since')
			->label("Valid since")
			->callback("callback::date");

		$grid->callback_field('active_until')
			->label("Valid until")
			->callback("callback::date");

		$grid->callback_field('amount')
			->label('Price')
			->callback('callback::money', ["print_zero", 'round']);

		$grid->callback_field('benefit_amount')
			->label('Benefit price')
			->callback('callback::money', ["print_zero", 'round']);
		
		$grid->callback_field('benefit_duration')
			->callback("month_count");

		$actions = $grid->grouped_action_field();

		if($this->acl_check_view('Customer_settings_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->label('Edit file')
				->url('customer_settings/show_service');
		}
		if($this->acl_check_edit('Customer_settings_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('edit')
				->label('Edit service')
				->url('customer_settings/edit_service');
		}
		if($this->acl_check_delete('Customer_settings_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->label('Delete service')
				->url('customer_settings/delete_service')
				->class('delete_link');
		}

		$grid->datasource($services);

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('customer section');
		$view->content = new View('customer_settings/main');
		$view->content->content = $grid;
		$view->content->headline = __('All settings');
		$view->content->current = self::SECTION_FEES;

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}


	/**
	 * Toggle service visibility
	 * 
	 * @param int $service_id
	 * 
	 * @author Jakub Juracka
	 */
	public function toggle_service_visibility($service_id)
	{
		// access control
		if(!$this->acl_check_edit('Customer_settings_Controller', 'fees')) 
		{
			Controller::error(ACCESS);
		}

		$service = new Customer_service_Model($service_id);

		if(!$service->id)
		{
			Controller::error(PARAMETER);
		}

		try
		{
			$service->transaction_start();

			$service->visibility = $service->visibility ? 0 : 1;
			$service->save_throwable();

			$service->transaction_commit();
		}
		catch(Exception $e)
		{
			$service->transaction_rollback();
			status::error('Cannot change service visibility.', $e);
		}

		$this->redirect(Path::instance()->previous());
	}

	/**
	 * Adds new service
	 * 
	 * @author Jakub Juracka
	 */
	public function add_service()
	{
		// access control
		if(!$this->acl_check_new('Customer_settings_Controller', 'fees') || 
			!$this->acl_check_view('Fees_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		$customer_service_model = new Customer_service_Model();

		$fees = ORM::factory('fee')->select_list('id', 'CONCAT(name, " (", default_amount, " Kč)")');

		$invoicing_start_types = array_map("__", $customer_service_model->get_all_invoicing_start_types());

		$speed_class_model = new Speed_class_Model();

		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + $speed_class_model->select_list();

		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();

		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();

		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();

		$form = new Forge();

		$form->group('Basic information');

		$form->input('name')
			->rules('required');

		$form->textarea('description');

		$form->group('Fees');

		$form->dropdown('fees[]')
			->label('Assigned fees')
			->rules('required')
			->multiple('multiple')
			->size(10)
			->options($fees);

		$form->input('price')
			->label('price')
			->rules('required');

		$form->dropdown('cond_fees[]')
			->label('Conditional fees')
			->multiple('multiple')
			->size(10)
			->help("conditional_fee_service")
			->options($fees);

		$form->group("Benefit");

		$form->checkbox('benefit')
			->label('Set benefit');

		$form->input('benefit_duration')
			->help('benefits_duration')
			->rules('valid_numeric')
			->value(3);

		$form->input('benefit_price')
			->rules('valid_numeric');

		$form->group('Activation info');

		$form->input('active_since')
			->label('Valid since')
			->type('date')
			->rules('required')
			->help("service_active_since")
			->value(date('Y-m-d'));

		$form->input('active_until')
			->label('Valid until')
			->help("service_active_until")
			->type('date');

		$form->input('minimum_duration')
			->rules('valid_numeric|required')
			->help("service_minimum_duration")
			->value(-1);

		$form->input('maximum_duration')
			->rules('valid_numeric|required')
			->help("service_maximum_duration")
			->value(-1);

		$form->input('free_storno')
			->rules('valid_numeric')
			->help("service_free_storno");

		$form->dropdown('invoicing_start')
			->rules('required')
			->help('service_invoice_start')
			->options($invoicing_start_types);

		$form->dropdown('speed_class_id')
			->label('Speed class')
			->options($speed_classes)
			->add_button('speed_classes');

		$invoicing_group = $form->group('Invoicing');

		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->rules('required');

		$invoicing_group->input('due_days')
				->label('Due days')
				->rules('required')
				->value(Settings::get('automatic_invoicing_due_days'));

		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->rules('required');

		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->label('Account assignment')
			->add_button('account_assignments');

		$invoicing_group->dropdown('order_id')
			->options($orders)
			->label('Order2')
			->add_button('orders');

		$invoicing_group->checkbox('invoicing_grouped')
			->label('Grouping items')
			->help('members_fees_invoicing_grouped');

		$invoicing_group->checkbox('invoicing_with_date')
			->label('Invoicing with date')
			->checked(TRUE)
			->help('members_fees_invoicing_with_date');
		
		$invoicing_group->checkbox('invoicing_with_number')
			->label('Invoicing with number')
			->checked(TRUE)
			->help('members_fees_invoicing_with_number');

		$form->submit('Add');

		if($form->validate())
		{
			$data = $form->as_array();
			$service = new Customer_service_Model();

			$rel_fees = $data['fees'];
			$cond_fees = $data['cond_fees'];

			if(!is_array($rel_fees) || !count($rel_fees))
			{
				throw new Exception('No fees selected.');
			}

			if(!is_array($cond_fees))
			{
				$cond_fees = [];
			}

			try
			{
				// Add new service
				$service->transaction_start();

				// Check if name already exists
				$exists = ORM::factory('customer_service')->where('name', $data['name'])->find();

				if($exists->id)
				{
					throw new InvalidArgumentException('Service with given name already exists.');
				}

				$service->name = $data['name'];
				$service->description = $data['description'];
				$service->active_since = date('Y-m-d', strtotime($data['active_since']));
				$service->active_until = $data['active_until'] ?  date('Y-m-d', strtotime($data['active_until'])) : NULL;
				$service->minimum_duration = $data['minimum_duration'] && $data['minimum_duration'] != -1 ? $data['minimum_duration'] : NULL;
				$service->maximum_duration = $data['maximum_duration'] && $data['maximum_duration'] != -1 ? $data['maximum_duration'] : NULL;
				$service->free_storno = $data['free_storno'];
				$service->amount = $data['price'];
				$service->invoicing_start = $data['invoicing_start'];
				$service->default_order_id = $data['order_id'];
				$service->default_invoicing_type = $data['invoicing_type'];
				$service->default_invoicing_period = $data['invoicing_period'];
				$service->default_due_days = $data['due_days'];
				$service->default_account_assignment_id = $data['account_assignment_id'];
				$service->default_invoicing_with_date = $data['invoicing_with_date'];
				$service->default_invoicing_with_number = $data['invoicing_with_number'];
				$service->default_invoicing_grouped = $data['invoicing_grouped'];
				$service->default_speed_class_id = $data['speed_class_id'];
				
				if($data['benefit'])
				{
					$service->benefit_amount = $data['benefit_price'];
					$service->benefit_duration = $data['benefit_duration'];
				}

				if(is_numeric($service->benefit_amount) && $service->benefit_amount >= $service->amount)
				{
					throw new InvalidArgumentException('Benefit price must be lower then standard price.');
				}

				$service->save_throwable();

				// Add related fees
				foreach($rel_fees as $fee_id)
				{
					$fee = new Fee_Model($fee_id);

					if(!$fee->id)
					{
						throw new InvalidArgumentException('Invalid fee id.');
					}

					$serv_fee = new Customer_service_fee_Model();
					
					$serv_fee->customer_service_id = $service->id;
					$serv_fee->fee_id = $fee->id;
					$serv_fee->type = Customer_service_fee_Model::TYPE_STARNDARD;

					$serv_fee->save_throwable();
				}

				// Add conditional fees
				foreach($cond_fees as $fee_id)
				{
					$fee = new Fee_Model($fee_id);

					if(!$fee->id)
					{
						throw new InvalidArgumentException('Invalid fee id.');
					}

					$serv_fee = new Customer_service_fee_Model();
					
					$serv_fee->customer_service_id = $service->id;
					$serv_fee->fee_id = $fee->id;
					$serv_fee->type = Customer_service_fee_Model::TYPE_REQUIREMENT;

					$serv_fee->save_throwable();
				}

				$service->save_throwable();

				$service->transaction_commit();

				status::success(__("Customer service was successfully added."));

				$this->redirect('customer_settings/fees');
				// $service->transaction_rollback();
			}
			catch(InvalidArgumentException $e)
			{
				status::error(__($e->getMessage()));
				$service->transaction_rollback();
			}
			catch(Exception $e)
			{
				status::error(__('Problem occured while saving data.'), $e);
				$service->transaction_rollback();
			}
		}

		// Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/fees', __('Services'))
			->text('Add new service');


		$view = new View('main');
		$view->title = __('Add new customer service');
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = __('Add new customer service');
		$view->content->form = $form->html();

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}

	/**
	 * Deletes service
	 * 
	 * @param int $service_id
	 */
	public function delete_service($service_id)
	{
		// access control
		if(!$this->acl_check_delete('Customer_settings_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		$customer_service = new Customer_service_Model($service_id);

		if(!$customer_service->id)
		{
			Controller::error(PARAMETER);
		}

		try
		{
			// Try to delete
			$customer_service->transaction_start();

			$customer_service->delete_throwable();

			$customer_service->transaction_commit();
			
			status::success(__("Customer service was successfully deleted."));
		}
		catch(Exception $e)
		{
			$customer_service->transaction_rollback();
			status::error(__('Error occured while deleting record.'), $e);
		}

		$this->redirect('customer_settings/fees');
	}


	/**
	 * Edit service
	 * 
	 * @param int $service_id
	 * 
	 * @author Jakub Juracka
	 */
	public function edit_service($service_id = NULL)
	{
		// access control
		if(!$this->acl_check_edit('Customer_settings_Controller', 'fees') || 
			!$this->acl_check_view('Fees_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		$customer_service = new Customer_service_Model($service_id);

		if(!$customer_service->id)
		{
			Controller::error(PARAMETER);
		}

		$active_assigned_fees = array_keys(arr::from_objects($customer_service->get_active_fees(Customer_service_fee_Model::TYPE_STARNDARD)));
		$active_cond_fees = array_keys(arr::from_objects($customer_service->get_active_fees(Customer_service_fee_Model::TYPE_REQUIREMENT)));

		$fees = ORM::factory('fee')->select_list('id', 'CONCAT(name, " (", default_amount, " Kč)")');

		$invoicing_start_types = array_map("__", $customer_service->get_all_invoicing_start_types());

		$speed_class_model = new Speed_class_Model();

		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + $speed_class_model->select_list();

		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();

		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();

		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();

		$form = new Forge();

		$form->group('Basic information');

		$form->input('name')
			->value($customer_service->name)
			->rules('required');

		$form->textarea('description')
			->value($customer_service->description);

		$form->group('Fees');

		$form->dropdown('fees[]')
			->label('Assigned fees')
			->rules('required')
			->multiple('multiple')
			->size(10)
			->options($fees)
			->selected($active_assigned_fees);

		$form->input('price')
			->label('price')
			->rules('required')
			->value($customer_service->amount);

		$form->dropdown('cond_fees[]')
			->label('Conditional fees')
			->multiple('multiple')
			->size(10)
			->help("conditional_fee_service")
			// ->callback(array($this, 'conditional_fee'))
			->options($fees)
			->selected($active_cond_fees);

		$form->group("Benefit");

		$form->checkbox('benefit')
			->label('Set benefit')
			->checked($customer_service->benefit_amount ? 1 : 0);

		$form->input('benefit_duration')
			->help('benefits_duration')
			->rules('valid_numeric')
			->value($customer_service->benefit_duration);

		$form->input('benefit_price')
			->rules('valid_numeric')
			->value($customer_service->benefit_amount);

		$form->group('Activation info');

		$form->input('active_since')
			->label('Valid since')
			->type('date')
			->rules('required')
			->help("service_active_since")
			->value($customer_service->active_since ? date('Y-m-d', strtotime($customer_service->active_since)) : NULL);

		$form->input('active_until')
			->label('Valid until')
			->help("service_active_until")
			->type('date')
			->value($customer_service->active_until ? date('Y-m-d', strtotime($customer_service->active_until)) : NULL);

		$form->input('minimum_duration')
			->rules('valid_numeric|required')
			->help("service_minimum_duration")
			->value(!$customer_service->minimum_duration ? -1 : $customer_service->minimum_duration);

		$form->input('maximum_duration')
			->rules('valid_numeric|required')
			->help("service_maximum_duration")
			->value(!$customer_service->maximum_duration ? -1 : $customer_service->maximum_duration);

		$form->input('free_storno')
			->rules('valid_numeric')
			->help("service_free_storno")
			->value($customer_service->free_storno);

		$form->dropdown('invoicing_start')
			->rules('required')
			->help('service_invoice_start')
			->options($invoicing_start_types)
			->selected($customer_service->invoicing_start);

		$form->dropdown('speed_class_id')
			->label('Speed class')
			->options($speed_classes)
			->selected($customer_service->default_speed_class_id)
			->add_button('speed_classes');

		$invoicing_group = $form->group('Invoicing');

		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->selected($customer_service->default_invoicing_period)
			->rules('required');

		$invoicing_group->input('due_days')
			->label('Due days')
			->rules('required')
			->value($customer_service->default_due_days)
			->value(Settings::get('automatic_invoicing_due_days'));

		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->selected($customer_service->default_invoicing_type)
			->rules('required');

		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($customer_service->default_account_assignment_id)
			->label('Account assignment')
			->add_button('account_assignments');

		$invoicing_group->dropdown('order_id')
			->options($orders)
			->selected($customer_service->default_order_id)
			->label('Order2')
			->add_button('orders');

		$invoicing_group->checkbox('invoicing_grouped')
			->checked($customer_service->default_invoicing_grouped)
			->label('Grouping items')
			->help('members_fees_invoicing_grouped');

		$invoicing_group->checkbox('invoicing_with_date')
			->checked($customer_service->default_invoicing_with_date)
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$invoicing_group->checkbox('invoicing_with_number')
			->checked($customer_service->default_invoicing_with_number)
			->label('Invoicing with number')
			->help('members_fees_invoicing_with_number');

		$form->submit('Edit');

		if($form->validate())
		{
			$data = $form->as_array();

			$rel_fees = $data['fees'];
			$cond_fees = $data['cond_fees'];

			if(!is_array($rel_fees) || !count($rel_fees))
			{
				throw new Exception('No fees selected.');
			}

			if(!is_array($cond_fees))
			{
				$cond_fees = [];
			}

			try
			{
				// Add new service
				$customer_service->transaction_start();

				// Check if name already exists
				$exists = ORM::factory('customer_service')->where(array
					(
						'name' => $data['name'],
						'id !=' => $customer_service->id		
					))->find();

				if($exists->id)
				{
					throw new InvalidArgumentException('Service with given name already exists.');
				}

				$customer_service->name = $data['name'];
				$customer_service->description = $data['description'];
				$customer_service->active_since = date('Y-m-d', strtotime($data['active_since']));
				$customer_service->active_until = $data['active_until'] ?  date('Y-m-d', strtotime($data['active_until'])) : NULL;
				$customer_service->minimum_duration = $data['minimum_duration'] && $data['minimum_duration'] != -1 ? $data['minimum_duration'] : NULL;
				$customer_service->maximum_duration = $data['maximum_duration'] && $data['maximum_duration'] != -1 ? $data['maximum_duration'] : NULL;
				$customer_service->amount = $data['price'];
				$customer_service->invoicing_start = $data['invoicing_start'];
				$customer_service->free_storno = $data['free_storno'];
				$customer_service->invoicing_start = $data['invoicing_start'];
				$customer_service->default_order_id = $data['order_id'];
				$customer_service->default_invoicing_type = $data['invoicing_type'];
				$customer_service->default_invoicing_period = $data['invoicing_period'];
				$customer_service->default_due_days = $data['due_days'];
				$customer_service->default_account_assignment_id = $data['account_assignment_id'];
				$customer_service->default_invoicing_with_date = $data['invoicing_with_date'];
				$customer_service->default_invoicing_with_number = $data['invoicing_with_number'];
				$customer_service->default_invoicing_grouped = $data['invoicing_grouped'];
				$customer_service->default_speed_class_id = $data['speed_class_id'];
				
				if($data['benefit'])
				{
					$customer_service->benefit_amount = $data['benefit_price'];
					$customer_service->benefit_duration = $data['benefit_duration'];
				}
				else
				{
					$customer_service->benefit_amount = NULL;
					$customer_service->benefit_duration = NULL;
				}

				if(is_numeric($customer_service->benefit_amount) && $customer_service->benefit_amount >= $customer_service->amount)
				{
					throw new InvalidArgumentException('Benefit price must be lower then standard price.');
				}

				$customer_service->save_throwable();

				// Delete old related fees
				$fee_model = new Customer_service_fee_Model();
				$fee_model->delete_service_fees($customer_service->id);

				// Add related fees
				foreach($rel_fees as $fee_id)
				{
					$fee = new Fee_Model($fee_id);

					if(!$fee->id)
					{
						throw new InvalidArgumentException('Invalid fee id.');
					}

					$serv_fee = new Customer_service_fee_Model();
					
					$serv_fee->customer_service_id = $customer_service->id;
					$serv_fee->fee_id = $fee->id;
					$serv_fee->type = Customer_service_fee_Model::TYPE_STARNDARD;

					$serv_fee->save_throwable();
				}

				// Add conditional fees
				foreach($cond_fees as $fee_id)
				{
					$fee = new Fee_Model($fee_id);

					if(!$fee->id)
					{
						throw new InvalidArgumentException('Invalid fee id.');
					}

					$serv_fee = new Customer_service_fee_Model();
					
					$serv_fee->customer_service_id = $customer_service->id;
					$serv_fee->fee_id = $fee->id;
					$serv_fee->type = Customer_service_fee_Model::TYPE_REQUIREMENT;

					$serv_fee->save_throwable();
				}

				$customer_service->save_throwable();

				$customer_service->transaction_commit();

				status::success(__("Customer service was successfully edited."));
			}
			catch(InvalidArgumentException $e)
			{
				status::error(__($e->getMessage()));
				$customer_service->transaction_rollback();
			}
			catch(Exception $e)
			{
				status::error(__('Problem occured while saving data.'), $e);
				$customer_service->transaction_rollback();
			}

			$this->redirect(Path::instance()->previous());
		}

		// Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/fees', __('Services'))
			->link('customer_settings/show_service/' . $customer_service->id, __('Service') . ': '. $customer_service->name)
			->text('Edit service');

		$view = new View('main');
		$view->title = __('Edit customer service');
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = __('Edit customer service');
		$view->content->form = $form->html();

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}

		
	/**
	 * Shows all settings sections
	 * 
	 * @author Jakub Juracka
	 */
	public function requests($limit_results = 20, 
		$order_by = 'create_date',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		$request_model = new Customer_request_Model();

		$types = $request_model->get_all_types();

		$waiting_types = array
		(
			0 =>  __('Answer sent'),
			1 => __('Waiting for response'),
		);

		// Filter
		$filter_form = new Filter_form('');
		
		$filter_form->add('id')
			->type("number");

		$filter_form->add('name')
			->label('Customer name')
			->callback('json/member_name');

		$filter_form->add('member_name')
			->label('Member')
			->callback('json/member_name');

		$filter_form->add('enum_type_id')
			->label("Type")
			->type('select')
			->values($types);

		$filter_form->add('text')
			->label('Request text');
			
		$filter_form->add('state')
			->type('select')
			->values($request_model->get_all_states());

		$filter_form->add('waiting')
			->label('Comunication')
			->type('select')
			->values($waiting_types);

		$filter_form->add('last_edit_date')
			->label('Last edit')
			->type('date');

		$filter_form->add('create_date')
			->label('Create date')
			->type('date');

		$total_requests = $request_model->count_all($filter_form->as_sql());
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'customer_id', 'enum_type_id', 'state', 'waiting', 'last_edit_date', 'create_date'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/requests/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_requests)
			$sql_offset = 0;

		$all_requests = $request_model->get_all($sql_offset, $limit_results, $order_by, $order_by_direction, $filter_form->as_sql());

		// Grid
		$grid = new Grid('customer_settings/requests', __('Requests'), array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 20,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_requests) ? $total_requests : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'   					=> $filter_form
			));

		if ($this->acl_check_new('Customer_settings_Controller', 'requests'))
		{
			$grid->add_new_button('customer_settings/manage_request_types', __('Manage request types'));
		}

		$grid->field('id');

		$grid->callback_field('customer_id')
			->label('Customer name')
			->callback('callback::customer_name');

		$grid->callback_field('member_id')
			->label('Member')
			->callback('callback::member_field');

		$grid->callback_field('enum_type_id')
			->label('Type')
			->callback("callback::customer_request_type");

		$grid->callback_field('text')
			->label('Request text')
			->callback('callback::limited_text');

		$grid->callback_field('state')
			->callback('callback::customer_request_state');

		$grid->callback_field('waiting')
			->label('Comunication')
			->callback('callback::customer_request_waiting_type');

		$grid->callback_field('last_edit_date')
			->label("Last edit")
			->callback("callback::date");

		$grid->callback_field('create_date')
			->callback("callback::date");

		$actions = $grid->grouped_action_field();

		if($this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->label('Show request')
				->url('customer_settings/show_request');
		}

		$grid->datasource($all_requests);

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('customer section');
		$view->content = new View('customer_settings/main');
		$view->content->content = $grid;
		$view->content->headline = __('All settings');
		$view->content->current = self::SECTION_REQUESTS;

		if (!empty($message))
			$view->content->message = $message;

		$view->render(TRUE);
	}

	/**
	 * Manages request (enum) types
	 * 
	 * @author Jakub Juracka
	 * @param  integer $limit_results
	 * @param  string $order_by
	 * @param  string $order_by_direction
	 */
	public function manage_request_types()
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		// check if logged user have access right to view all translations
		if (!$this->acl_check_view('Enum_types_Controller', 'enum_types'))
			Controller::Error(ACCESS);

		$customer_req_model = new Customer_request_Model();

		$types = $customer_req_model->get_all_types();
		
		$req_types = array();

		foreach($types as $id => $t)
		{
			$req_types[] = (object) array
			(
				'id' => $id,
				'type' => $t
			);
		}

		$grid = new Grid('customer_settings/requests', NULL, array
		(
			'use_paginator'	=> 		false,
			'use_selector' => 		false
		));

		if ($this->acl_check_new('Customer_settings_Controller', 'requests') && $this->acl_check_new('Enum_types_Controller', 'enum_types'))
		{
			$grid->add_new_button('customer_settings/add_request_type', __('Add new request type'), array("class" => "popup_link"));
		}

		$grid->field('id');

		$grid->callback_field('type')
			->label('Request type');

		$actions = $grid->grouped_action_field();

		if($this->acl_check_edit('Customer_settings_Controller', 'requests') && 
			$this->acl_check_edit('Enum_types_Controller', 'enum_types'))
		{
			$actions->add_action('id')
				->icon_action('edit')
				->label('Edit request type')
				->url('customer_settings/edit_request_type')
				->class("popup_link");
		}

		if($this->acl_check_delete('Customer_settings_Controller', 'requests') && 
			$this->acl_check_delete('Enum_types_Controller', 'enum_types'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->label('Delete request type')
				->url('customer_settings/delete_request_type')
				->class("delete_link");
		}

		$grid->datasource($req_types);

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/requests', __('Requests'))
			->text('Manage request types');

		$view = new View('main');
		$view->title = __('Manage request types');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = __('Manage request types');
		$view->render(TRUE);
	}

	/**
	 * Adds new request (enum) types
	 * 
	 * @author Jakub Juracka
	 */
	public function add_request_type()
	{
		if(!$this->acl_check_new('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		if (!$this->acl_check_new('Enum_types_Controller', 'enum_types'))
			Controller::Error(ACCESS);

		$customer_req_model = new Customer_request_Model();

		$form = new Forge('customer_settings/add_request_type');

		$form->input('type')
			->label('Request type');

		$form->submit('Add');

		if($form->validate())
		{
			$data = $form->as_array();
			$enum_type = new Enum_type_Model();

			try
			{
				$enum_type->transaction_start();

				// Check if exists
				$exists = $enum_type->get_type_id($data['type'], Enum_type_Model::CUSTOMER_REQUEST_ID);

				if($exists)
				{
					throw new Exception('Request type already exists.');
				}

				$enum_type->type_id = Enum_type_Model::CUSTOMER_REQUEST_ID;
				$enum_type->value = $data['type'];

				$enum_type->save_throwable();

				$enum_type->transaction_commit();
				status::success('New request type was successfully added.');
			}
			catch(Exception $e)
			{
				$enum_type->transaction_rollback();
				status::error($e);
			}

			$this->redirect('customer_settings/manage_request_types');
		}

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/requests', __('Requests'))
			->link('customer_settings/manage_request_types', __('Manage request types'))
			->text('Add new request type');

		$view = new View('main');
		$view->title = __('Add new request type');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = __('Add new request type');
		$view->render(TRUE);
	}

	/**
	 * Edit request (enum) types
	 * 
	 * @author Jakub Juracka
	 * 
	 * @param int $type_id
	 */
	public function edit_request_type($type_id)
	{
		if(!$this->acl_check_edit('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		if (!$this->acl_check_edit('Enum_types_Controller', 'enum_types'))
			Controller::Error(ACCESS);

		$enum_type = new Enum_type_Model($type_id);

		if(!$enum_type->id || $enum_type->type_id !== Enum_type_Model::CUSTOMER_REQUEST_ID)
		{
			Controller::error(PARAMETER);
		}

		$form = new Forge('customer_settings/edit_request_type/' . $type_id);

		$form->input('type')
			->label('Request type')
			->value($enum_type->value);

		$form->submit('Edit');

		if($form->validate())
		{
			$data = $form->as_array();

			try
			{
				$enum_type->transaction_start();

				// Check if exists
				$exists = ORM::factory('enum_type')->where(array
					(
						'value' => $data['type'],
						'id !=' => $enum_type->id
					))
					->find();

				if($exists->id)
				{
					throw new Exception('Request type already exists.');
				}

				$enum_type->value = $data['type'];

				$enum_type->save_throwable();

				$enum_type->transaction_commit();
				status::success('Request type was successfully edited.');
			}
			catch(Exception $e)
			{
				$enum_type->transaction_rollback();
				status::error('Error occured while saving data.',$e);
			}

			$this->redirect('customer_settings/manage_request_types');
		}

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/requests', __('Requests'))
			->link('customer_settings/manage_request_types', __('Manage request types'))
			->text('Edit request type');

		$view = new View('main');
		$view->title = __('Edit request type');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = __('Edit request type');
		$view->render(TRUE);
	}

	/**
	 * Delete request (enum) types
	 * 
	 * @author Jakub Juracka
	 * 
	 * @param int $type_id
	 */
	public function delete_request_type($type_id)
	{
		if(!$this->acl_check_delete('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		if (!$this->acl_check_delete('Enum_types_Controller', 'enum_types'))
			Controller::Error(ACCESS);

		$enum_type = new Enum_type_Model($type_id);

		if(!$enum_type->id || $enum_type->type_id !== Enum_type_Model::CUSTOMER_REQUEST_ID)
		{
			Controller::error(PARAMETER);
		}

		try
		{
			$enum_type->transaction_start();

			$enum_type->delete_throwable();

			$enum_type->transaction_commit();
			status::success('Request type was successfully deleted.');
		}
		catch(Exception $e)
		{
			$enum_type->transaction_rollback();
			status::error('Error occured while deleting data.',$e);
		}

		$this->redirect('customer_settings/manage_request_types');
	}

	/**
	 * Shows request detail
	 * 
	 * @param int $request_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_request($request_id)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		$request = new Customer_request_Model($request_id);

		if(!$request->id)
		{
			Controller::error(PARAMETER);
		}

		// CREATE CHAT
		$chat = new Chat(__('History of comunication'), $request->get_chat_data(), array
			(
				'json_target' => url::base() . "cs/json/add_customer_request_comment/$request->id",
				'right' => 'r',
				'flip' => true,
				'active' => $request->state !== Customer_request_Model::STATE_RESOLVED
			));

		$chat->title('name');

		$chat->text('text');

		$chat->additional('create_date', 'callback::datetime');

		$links = [
			html::anchor(url::base() . 'customer_settings/change_request_state/' . $request->id, __('Change request state'), ['class' => 'popup_link'])
		];

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/requests', __('Requests'))
			->link(
				'members/show/' . $request->customer->member_id, 
				__('Member') . ' - ' . $request->customer->member->name)
			->link(
				'customer_settings/show_customer/' . $request->customer_id, 
				__('Customer') . ' - ' .$request->customer->name)
			->text('Show request');

		$view = new View('main');
		$view->title = __('Request detail');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customer_settings/show_request');
		$view->content->links = $links;
		$view->content->headline = __('Request detail');
		$view->content->request = $request;
		$view->content->chat = $chat->html();
		$view->render(TRUE);
	}

	/**
	 * Shows service detail
	 * 
	 * @param int $service_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_service($service_id)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		$service = new Customer_service_Model($service_id);

		if(!$service->id)
		{
			Controller::error(PARAMETER);
		}

		$cond_fees = ORM::factory('customer_service_fee')->where(
			array
			(
				'customer_service_id' => $service->id,
				'type' => Customer_service_fee_Model::TYPE_REQUIREMENT
			))
			->find_all();


		$fees = ORM::factory('customer_service_fee')->where(
			array
			(
				'customer_service_id' => $service->id,
				'type' => Customer_service_fee_Model::TYPE_STARNDARD
			))
			->find_all();

		$links = [
			html::anchor(url::base() . 'customer_settings/edit_service/' . $service->id, __('Edit service')),
			html::anchor(url::base() . 'customer_settings/toggle_service_visibility/' . $service->id, $service->visibility ? __('Hide service') : __('Make service visible')),
		];

		// Get all data to the grid
		$grid_data = $service->get_all_service_members_fees();

		$grid = new Grid('customer_settings/show_service', __('Orders'), array
			(
				'use_selector' => false,
				'use_paginator' => false
			));

		$grid->field('id');

		$grid->callback_field('id')
			->label("fee")
			->callback('callback::members_fee_service');

		$grid->callback_field('member_id')
			->label('Member')
			->callback('callback::member_field');

		$grid->callback_field('activation_date')
			->callback('callback::date');

		$grid->callback_field('deactivation_date')
			->callback('callback::date');

		$grid->datasource($grid_data);

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/fees', __('Services'))
			->text($service->name);

		$curr_acc_assignemnts = ORM::factory('account_assignment')->where('id', $service->default_account_assignment_id)->select_list();

		$view = new View('main');
		$view->title = __('Service detail');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customer_settings/show_service');
		$view->content->links = $links;
		$view->content->headline = __('Service detail');
		$view->content->service = $service;
		$view->content->account_assignment = $service->default_account_assignment_id ? $curr_acc_assignemnts[$service->default_account_assignment_id] : '';
		$view->content->cond_fees = $cond_fees;
		$view->content->fees = $fees;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Toggle access of customer to the customer service
	 * 
	 * @param int $customer_id
	 * 
	 * @author Jakub Juracka
	 */
	public function toggle_access($customer_id)
	{
		//access check
		if(!$this->acl_check_edit('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			Controller::error(PARAMETER);
		}

		try
		{
			$customer->transaction_start();

			$customer->enabled = $customer->enabled ? 0 : 1;
			$customer->save_throwable();

			$customer->transaction_commit();

			status::success("Customer access state was changed.");
		}
		catch (Exception $e)
		{
			status::error('Cannot change customer access state.', $e);
			$customer->transaction_rollback();
		}

		$this->redirect(Path::instance()->previous());
	}

	/**
	 * Customer account password reset
	 * 
	 * @param int $customer_id
	 * 
	 * @author Jakub Juracka
	 */
	public function reset_account_password($customer_id)
	{
		//access check
		if(!$this->acl_check_edit('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			Controller::error(PARAMETER);
		}

		$form = new Forge();

		$form->input('email')
			->label("Send to email")
			->value($customer->email)
			->rules('required|length[5,255]|valid_email')
			->help('send_account_info_to_email')
			->class('email');

		$form->submit('Send');

		if($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$customer->transaction_start();

				// Check if email is not assigned to another account
				if(!$customer->check_customer_email($form_data['email']))
				{
					throw new Exception('Given email is assigned to another account.');
				}

				// Fill email if missing
				if(!$customer->email)
				{
					$customer->email = $form_data['email'];
				}

				// Reset password and get new one_time password
				$customer->password = NULL;
				$new_pass = security::generate_password(8);
				$customer->temp_password = sha1($new_pass);

				$customer->save_throwable();

				// Get message content
				$message = ORM::factory('message')
						->where('type', Message_Model::CUSTOMER_RESET_PASSWORD_MESSAGE)
						->find();

				if(!$message->id)
				{
					throw new Exception('Email template doesn\'t exist.');
				}

				if(!$message->email_text || trim($message->email_text) == '')
				{
					throw new Exception('Email message is empty.');
				}

				$subject = Settings::get('email_customer_subject_prefix') . ' - ' . __('New password'); 

				$data = array
				(
					'username'  => $customer->username,
					'password'  => $new_pass
				);

				$email_queue = Message_Model::send_email($message, $form_data['email'], $data, FALSE, $subject);

				$email_queue->customer_id = $customer->id;
				$email_queue->save_throwable();

				$customer->transaction_commit();

				status::success("Access info was sent to the customer's email: %s.", True, array($form_data['email']));

				$this->redirect(Path::instance()->previous());
			}
			catch (Exception $e)
			{
				status::error('Cannot reset customer password.', $e);
				$customer->transaction_rollback();
			}
		}

		$title = __('Reset password');

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/accounts', __('Accounts'))
			->link(
				'members/show/' . $customer->member_id, 
				$customer->member->name)
			->link(
				'customer_settings/show_customer/' . $customer->id, 
				__('Customer') . ' - ' .$customer->name)
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Shows customer detail
	 * 
	 * @param int $customer_id
	 * 
	 * @author Jakub Juracka
	 */
	public function show_customer($customer_id, $limit_results = 20, 
		$order_by = 'last_edit_date',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			Controller::error(PARAMETER);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'enum_type_id', 'state', 'waiting', 'last_edit_date', 'create_date'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/show_customer/' . $customer->id . '/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		// Customer requests
		$customer_req_model = new Customer_request_Model();
		$total_requests = $customer_req_model->get_all_count_by_customer($customer->id);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_requests)
			$sql_offset = 0;

		$requests = $customer_req_model->get_all_by_customer($customer->id, $sql_offset, $limit_results, $order_by, $order_by_direction);

		// Grid
		$grid = new Grid('customer_settings/requests',"", array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 20,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_requests) ? $total_requests : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
			));

		$grid->field('id');

		$grid->callback_field('enum_type_id')
			->label('Type')
			->callback("callback::customer_request_type");

		$grid->callback_field('text')
			->label('Request text')
			->callback('callback::limited_text');

		$grid->callback_field('state')
			->callback('callback::customer_request_state');

		$grid->callback_field('waiting')
			->label('Comunication')
			->callback('callback::customer_request_waiting_type');

		$grid->callback_field('last_edit_date')
			->label("Last edit")
			->callback("callback::date");

		$grid->callback_field('create_date')
			->callback("callback::date");

		$actions = $grid->grouped_action_field();

		if($this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->label('Show request')
				->url('customer_settings/show_request');
		}

		$grid->datasource($requests);

		$links = [
			html::anchor(url::base() . 'customer_settings/toggle_access/' . $customer->id, $customer->enabled ? __('Disable account') : __('Enable account'), ['class' => 'popup_link']),
			html::anchor(url::base() . 'customer_settings/reset_account_password/' . $customer->id, __('Reset password'), ['class' => 'popup_link']),
			html::anchor(url::base() . 'customer_settings/show_account_logs/' . $customer->id, __('Show logs'), ['class' => 'popup_link']),
			html::anchor(url::base() . 'customer_settings/show_account_emails/' . $customer->id, __('Show e-mails'), ['class' => 'popup_link']),
		];

		$title = __("Customer") . " - " . $customer->name;

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/accounts', __('Accounts'))
			->link(
				'members/show/' . $customer->member_id, 
				$customer->member->name)
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customer_settings/show_customer');
		$view->content->links = $links;
		$view->content->headline = $title;
		$view->content->customer = $customer;
		$view->content->requests = $grid;
		$view->render(TRUE);
	}

	/**
	 * Show all account logs
	 * 
	 * @param int $customer_id
	 */
	public function show_account_logs($customer_id, $limit_results = 20, 
		$order_by = 'create_date',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			Controller::error(PARAMETER);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'context', 'state', 'expire_date', 'edit_date', 'create_date'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/show_account_logs/' . $customer->id . '/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		// Customer requests
		$total_requests = $customer->count_all_logs($customer->id);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_requests)
			$sql_offset = 0;

		$requests = $customer->get_all_logs($customer->id, $sql_offset, $limit_results, $order_by, $order_by_direction);

		// Grid
		$grid = new Grid('customer_settings/show_account_logs',"", array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 20,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_requests) ? $total_requests : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
			));

		$grid->field('id');

		$grid->callback_field('sms_message_id')
			->label('SMS ID')
			->callback("callback::sms_message_field");

		$grid->field('context');

		$grid->callback_field('phone');

		$grid->callback_field('state')
			->callback('callback::customer_authentication_state');

		$grid->callback_field('token');

		$grid->callback_field('expire_date')
			->label("Expire date")
			->callback("callback::datetime");

		$grid->callback_field('edit_date')
			->label("Last edit")
			->callback("callback::datetime");

		$grid->callback_field('create_date')
			->callback("callback::datetime");

		$grid->datasource($requests);

		$title = __("Logs");

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/accounts', __('Accounts'))
			->link(
				'members/show/' . $customer->member_id, 
				$customer->member->name)
			->link(
				'customer_settings/show_customer/' . $customer->id,
				__("Customer") . " - " . $customer->name)
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customer_settings/show_customer_logs');
		// $view->content->links = $links;
		$view->content->headline = $title;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Show all account emails
	 * 
	 * @param int $customer_id
	 */
	public function show_account_emails($customer_id, $limit_results = 20, 
		$order_by = 'send_time',
		$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		if(!$this->acl_check_view('Customer_settings_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			Controller::error(PARAMETER);
		}

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'to', 'subject', 'state', 'send_time', 'read_time'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// path to form
		$path = Config::get('lang') . '/customer_settings/show_account_emails/' . $customer->id . '/'
			. $limit_results . '/'
			. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
			. $page;

		// Customer requests
		$email_model = new Email_queue_Model();
		$total_requests = $email_model->count_all_customer_emails($customer->id);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_requests)
			$sql_offset = 0;

		$requests = $email_model->get_all_customer_emails($customer->id, $sql_offset, $limit_results, $order_by, $order_by_direction);

		// Grid
		$grid = new Grid('customer_settings/show_account_emails',"", array
			(
				'current'					=> $limit_results,
				'selector_increace'			=> 40,
				'selector_min' 				=> 20,
				'selector_max_multiplier'   => 25,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> isset($total_requests) ? $total_requests : 0,
				'items_per_page' 			=> $limit_results,
				'style'		  				=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
			));

		$grid->field('id');

		$grid->callback_field('to')
				->label('To')
				->callback('callback::email_to_field');
		
		$grid->callback_field('subject')
				->callback('callback::email_subject_field');
		
		$grid->callback_field('state')
				->callback('callback::email_state_field');
		
		$grid->field('send_time')
				->label(__('Time'));
		
		$grid->field('read_time')
				->label(__('Read time'));

		$actions = $grid->grouped_action_field();

		if($this->acl_check_view('Customer_settings_Controller', 'requests'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->label('Show request')
				->url('email/show/');
		}

		$grid->datasource($requests);

		$title = __("Customer") . " - " . $customer->name;

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/accounts', __('Accounts'))
			->link(
				'members/show/' . $customer->member_id, 
				$customer->member->name)
			->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('customer_settings/show_customer_logs');
		$view->content->headline = $title;
		$view->content->customer = $customer;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Set customer_request state
	 * 
	 * @param int $request_id
	 * 
	 * @author Jakub Juracka
	 */
	public function change_request_state($request_id)
	{
		if(!$this->acl_check_edit('Customer_settings_Controller', 'requests'))
		{
			Controller::error(ACCESS);
		}

		$request = new Customer_request_Model($request_id);

		if(!$request->id)
		{
			Controller::error(PARAMETER);
		}

		$states = $request->get_all_states();

		$form = new Forge('customer_settings/change_request_state/' . $request_id);

		$form->dropdown('state')
			->options($states)
			->selected($request->state);

		$form->submit('Edit');

		if($form->validate())
		{
			$data = $form->as_array();

			try
			{
				$request->transaction_start();

				$request->state = $data['state'];
				$request->save_throwable();

				// Send email with notification
				if($request->state == Customer_request_Model::STATE_RESOLVED)
				{
					$message_model = new Message_Model();
					$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_CLOSE_REQUEST);
					$email_text = $message->email_text;

					if(!$email_text || trim($email_text) == '')
					{
						throw new Exception('Email message is empty.');
					}

					$data = array
					(
						'number' => $request->id,
					);

					foreach($data as $key => $val)
					{
						$email_text = str_replace("{{$key}}", $val, $email_text);
					}

					$email_queue = new Email_queue_Model();

					$email_queue->from = Settings::get('email_default_customer_email');
					$email_queue->to = $request->customer->email;
					$email_queue->subject = Settings::get("email_customer_subject_prefix") . " - " . __('Request closed');
					$email_queue->body = $email_text;
					$email_queue->state = Email_queue_Model::STATE_NEW;
					$email_queue->customer_id = $request->customer->id;

					$email_queue->save_throwable();
				}

				$request->transaction_commit();
				status::success('Request state was successfully changed.');
			}
			catch(Exception $e)
			{
				$request->transaction_rollback();
				status::error('Error occured while saving data.',$e);
			}

			$this->redirect(Path::instance()->previous());
		}

		//Breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('customer_settings/requests', __('Requests'))
			->link('customer_settings/show_request/' . $request->id, __('Request detail'))
			->text('Edit request state');

		$view = new View('main');
		$view->title = __('Change request state');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = __('Change request state');
		$view->render(TRUE);
	}
}