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
 * Controller contains methods which are accessed by AJAX and returned as 
 * JSON document. 
 * 
 * @author	Michal Kliment
 * @package Controller
 */
class Json_Controller extends Controller
{
	
	/**
	 * Send headers for JSON
	 * 
	 * @author Ondřej Fibich
	 */
	public static function send_json_headers()
	{
		@header('Cache-Control: no-cache, must-revalidate');
		@header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		@header('Content-type: application/json');
	}
	
	/**
	 * 	Send headers for each function
	 */
	public function __construct()
	{
		parent::__construct();
		//self::send_json_headers();
	}
	
	/**
	 * @see MY_Controller#is_preprocesor_enabled()
	 */
	protected function is_preprocesor_enabled()
	{
		return FALSE;
	}

	/**
	 * Returns user request validation info
	 */
	public function authentication_start()
	{
		$customer_id = $this->session->get('customer_id');

		$answer = array
		(
			'status' => 1,
			'data' => array('phone' => null)
		);

		$customer = new Customer_Model($customer_id);
		if(!$customer->id)
		{
			$answer['status'] = 0;			
		}
		else
		{
			if($customer->validated && $customer->phone && strlen($customer->phone > 7))
			{
				$answer['data'] = array
				(
					'phone' => $customer->phone
				);
			}
		}

		echo json_encode($answer);
	}

	/**
	 * Request autentication send sms
	 */
	public function authentication_send_sms()
	{
		$customer_id = $this->session->get('customer_id');
		$phone = isset($_POST['phone']) ? $_POST['phone'] : NULL;
		$context = isset($_POST['context']) ? $_POST['context'] : NULL;

		$answer = array
		(
			'status' => 1,
			'data' => array('token' => null)
		);

		$customer = new Customer_Model($customer_id);
		if(!$customer->id || !$phone || !$context)
		{
			$answer['status'] = 0;			
		}
		else
		{
			try
			{
				$customer->transaction_start();

				$auth = new Customer_authentication_Model();
				$message_model = new Message_Model();
				$sms = new Sms_message_Model();

				$datetime = date('Y-m-d H:i:s');
				$code = security::generate_numeric_password(6);
				$token = sha1($customer->id . '/' . $datetime);

				$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_AUTH_MESSAGE);

				$message_text = str_replace('{code}', $code, $message->sms_text);

				// Make SMS record
				$sms->sender_id = 1;
				$sms->receiver_id = $customer->member->get_main_user();
				$sms->user_id = $customer->member->get_main_user();
				$sms->stamp = $datetime;
				$sms->send_date = $datetime;
				$sms->delivered_date = NULL;
				$sms->text = $message_text;
				$sms->sender_number = NULL;
				$sms->receiver_number = $phone;
				$sms->driver = Sms::SMSOPERATOR;
				$sms->type = Sms_message_Model::SENT_AUTH;
				$sms->state = Sms_message_Model::SENT_OK;

				$sms->save_throwable();

				// TRY TO SEND SMS
				try
				{
					$driver = Sms::factory($sms->driver);
					if (!$driver)
						throw new Exception('Invalid driver');
					
					// set hostname
					$driver->set_hostname(
						Settings::get('sms_hostname' . $sms->driver)
					);

					// set user
					$driver->set_user(
						Settings::get('sms_user' . $sms->driver)
					);

					// set password
					$driver->set_password(
						Settings::get('sms_password' . $sms->driver)
					);

					// set password
					$driver->set_phone_number(
						Settings::get('sms_phone_number' . $sms->driver)
					);

					// set test mode
					$driver->set_unicode(
						(Settings::get('sms_unicode' . $sms->driver) == 1)
					);

					// set test mode
					$driver->set_test(
						(Settings::get('sms_test_mode' . $sms->driver) == 1)
					);

					$driver->send($sms->id, $sms->receiver_number, $sms->text);
				}
				catch(Exception $e)
				{
					$customer->transaction_rollback();
					$sms->state = Sms_message_Model::SENT_FAILED;
					$sms->error_message = $e->getMessage();
					$sms->save_throwable();
				}

				if($sms->state !== Sms_message_Model::SENT_OK)
				{
					throw new Exception('Cannot send SMS message.');
				}

				// If SMS sent, then save auth detail

				$now = new DateTime('now');
				$now->modify('+5 minutes');
				$expire = $now->format('Y-m-d H:i:s');

				$auth->customer_id = $customer->id;
				$auth->context = $context;
				$auth->phone = $phone;
				$auth->code = $code;
				$auth->token = $token;
				$auth->expire_date = $expire;
				$auth->sms_message_id = $sms->id;

				$auth->save();

				$answer['data'] = array
				(
					'token' => $token,
					'expire_date' => $expire
				);

				$customer->transaction_commit();
			}
			catch(Exception $e)
			{
				$customer->transaction_rollback();
				$answer['status'] = 0;
			}
		}

		echo json_encode($answer);
	}

	/**
	 * Request autentication send sms
	 */
	public function authentication_validate()
	{
		$customer_id = $this->session->get('customer_id');
		$token = isset($_POST['token']) ? $_POST['token'] : NULL;
		$code = isset($_POST['code']) ? $_POST['code'] : NULL;

		$answer = array
		(
			'status' => 1,
		);

		$customer = new Customer_Model($customer_id);
		if(!$customer->id || !$token || !$code)
		{
			$answer['status'] = 0;			
		}
		else
		{
			$auth_model = new Customer_authentication_Model();
			$auth = $auth_model->get_by_token($token);
			$now = strtotime('now');
			$expire = strtotime($auth->expire_date);

			if($auth->customer_id != $customer->id ||
				$auth->code !== $code)
			{
				$answer['status'] = 0;
			}
			else if($expire < ($now + 20))
			{
				 $auth->state = $auth::STATE_EXPIRED;
				 $auth->save_throwable();
				 $answer['status'] = $auth::STATE_EXPIRED;
			}
			else
			{
				$auth->state = $auth::STATE_AUTHENTICATED;
				$auth->save_throwable();

				$answer['status'] = $auth::STATE_AUTHENTICATED;;
			}
		}

		echo json_encode($answer);
	}

	/**
	 * Adds comment to the customer request
	 * 
	 * @param int $request_id
	 */
	public function add_customer_request_comment($request_id = NULl)
	{
		$text = isset($_POST['text']) ? $_POST['text'] : NULL;
		$request = new Customer_request_Model($request_id);

		$result = [];

		$user_id = $this->session->get('user_id');
		$customer_id = $this->session->get('customer_id');

		$user = new User_Model($user_id);
		$customer = new Customer_Model($customer_id);
		
		if(!$text || trim($text) == '' || !$request->id || (!$user->id && !$customer->id))
		{
			$result['state'] = false;
		}
		else
		{
			if($customer_id)
			{
				$user_id = NULL;
			}

			$result['state'] = true;

			try
			{
				$request->transaction_start();

				$comment = new Customer_request_comment_Model();
				
				$comment->text = $text;
				$comment->customer_request_id = $request->id;
				$comment->user_id = $user_id;
				
				$comment->save_throwable();

				$comment->reload();

				// Change request state
				if($request->state == Customer_request_Model::STATE_NEW && $user->id)
				{
					$request->state = Customer_request_Model::STATE_PROCESSING;
					$request->save_throwable();
				}

				if($user_id)
				{
					// Send email with confirmation
					$message_model = new Message_Model();
					$message = $message_model->get_message_by_type(Message_Model::CUSTOMER_EDIT_REQUEST);
					$email_text = $message->email_text;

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
					$email_queue->subject = Settings::get("email_customer_subject_prefix") . " - " . __('Request updated');
					$email_queue->body = $email_text;
					$email_queue->state = Email_queue_Model::STATE_NEW;
					$email_queue->customer_id = $request->customer->id;

					$email_queue->save_throwable();
				}

				if($customer_id)
				{
					$result['username'] = $customer->name;
				}
				else
				{
					$result['username'] = $comment->user->name . ' ' . $comment->user->surname;
				}
				
				$result['datetime'] = date::pretty($comment->create_date).' '.date::pretty_time($comment->create_date);

				$request->transaction_commit();
			}
			catch (Exception $e)
			{
				$result['state'] = false;
				$request->transaction_rollback();
			}
		}

		echo json_encode($result);
	}
	
	/**
	 * Function to return accounts belong to account type. Returned array has
	 * name of account as key and its ID as a value due to JSON eval order bug.
	 * 
	 * @author Michal Kliment
	 * @param number $origin_account_id
	 */
	public function get_accounts_by_type($origin_account_id = NULL)
	{
		// access control
		$origin_account = new Account_Model($origin_account_id);
		
		if ($origin_account->id == 0)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_new('Accounts_Controller', 'transfers', $origin_account->member_id))
		{
			Controller::error(ACCESS);
		}

		$id = $this->input->get('id');
		
		$accounts = $origin_account->get_some_doubleentry_account_names_grouped(
				$origin_account_id, $id
		);
		
		$arr_accounts = array();

		foreach ($accounts as $i => $account)
		{	// hack fliping because of JSON order browser bug
			$arr_accounts[$i] = array_flip($account);
		}

		echo json_encode($arr_accounts);
	}
	
	/**
	 * Returns double-booking accounts suitable for issued/received invoices.
	 * 
	 * @author Jan Dubina
	 * @param number $invoice_type
	 */
	public function get_accounts_by_invoice_type($invoice_type = 0)
	{
		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'accounts'))
			Controller::error(ACCESS);

		$accounts_model = new Account_Model();
		
		if ($invoice_type == Invoice_Model::TYPE_ISSUED)
			$accounts = $accounts_model->get_accounts_for_profits();
		else
			$accounts = $accounts_model->get_accounts_for_expenses();
		
		$arr_accounts = array();
		foreach ($accounts as $account)
		{	// convert the object into array (used for HTML select list)
			$name = $account->id . ' - ' . $account->name;
			$arr_accounts[] = array('id' => $account->id,
									'name' => $name
			);
		}

		echo json_encode($arr_accounts);
	}
	
	/**
	 * Returns double-booking accounts suitable for invoice.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function get_accounts_for_invoice($invoice_id)
	{
		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'accounts'))
			Controller::error(ACCESS);

		$invoice = new Invoice_Model($invoice_id);
		
		if (!$invoice_id || !$invoice->id)
			Controller::error (RECORD);
		
		$accounts_model = new Account_Model();
		
		if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED)
			$accounts = $accounts_model->get_accounts_for_profits();
		else
			$accounts = $accounts_model->get_accounts_for_expenses();
		
		$arr_accounts = array();
		foreach ($accounts as $account)
		{	// convert the object into array (used for HTML select list)
			$name = $account->id . ' - ' . $account->name;
			$arr_accounts[] = array('id' => $account->id,
									'name' => $name
			);
		}

		echo json_encode($arr_accounts);
	}
	
	/**
	 * Returns double-booking accounts suitable for voucher type.
	 * 
	 * @author Jan Dubina
	 * @param number $voucher_type
	 */
	public function get_accounts_by_voucher_type($voucher_type = 0)
	{
		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'accounts'))
			Controller::error(ACCESS);

		$accounts_model = new Account_Model();
		
		if ($voucher_type == Voucher_Model::TYPE_RECEIPT)
			$accounts = $accounts_model->get_accounts_for_profits();
		else
			$accounts = $accounts_model->get_accounts_for_expenses();
		
		$arr_accounts = array();
		foreach ($accounts as $account)
		{	// convert the object into array (used for HTML select list)
			$name = $account->id . ' - ' . $account->name;
			$arr_accounts[] = array('id' => $account->id,
									'name' => $name
			);
		}

		echo json_encode($arr_accounts);
	}
	
	/**
	 * Returns double-booking accounts suitable for voucher.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function get_accounts_for_voucher($voucher_id)
	{
		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'accounts'))
			Controller::error(ACCESS);

		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id || !$voucher->id)
			Controller::error (RECORD);
		
		$accounts_model = new Account_Model();
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
			$accounts = $accounts_model->get_accounts_for_profits();
		else
			$accounts = $accounts_model->get_accounts_for_expenses();
		
		$arr_accounts = array();
		foreach ($accounts as $account)
		{	// convert the object into array (used for HTML select list)
			$name = $account->id . ' - ' . $account->name;
			$arr_accounts[] = array('id' => $account->id,
									'name' => $name
			);
		}

		echo json_encode($arr_accounts);
	}
	
	/**
	 * Returns vat rates valid for given invoice date.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function get_vat_rates_for_invoice($invoice_id)
	{
		// access control
		if (!$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
			Controller::error(ACCESS);
		
		$invoice = new Invoice_Model($invoice_id);
		
		if (!$invoice_id || !$invoice->id)
			Controller::error (RECORD);
		
		$vat_rate_model = new Vat_rate_Model();
		$vat_rates = $vat_rate_model->get_active_vat_rates($invoice->date_inv);

		$arr_vat_rates = array();
		
		foreach ($vat_rates as $vat_rate)
		{	// convert the object into array (used for HTML select list)
			$name = $vat_rate->name . ' - ' . $vat_rate->vat_rate_perc . '%';
			$arr_vat_rates[] = array('id' => $vat_rate->id,
									'name' => $name
			);
		}

		echo json_encode($arr_vat_rates);
	}
	
	/**
	 * Returns vat rates valid for given voucher date.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function get_vat_rates_for_voucher($voucher_id)
	{
		// access control
		if (!$this->acl_check_view('Vat_rates_Controller', 'vat_rates'))
			Controller::error(ACCESS);
		
		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id || !$voucher->id)
			Controller::error (RECORD);
		
		$vat_rate_model = new Vat_rate_Model();
		$vat_rates = $vat_rate_model->get_active_vat_rates($voucher->date_paid);

		$arr_vat_rates = array();
		
		foreach ($vat_rates as $vat_rate)
		{	// convert the object into array (used for HTML select list)
			$name = $vat_rate->name . ' - ' . $vat_rate->vat_rate_perc . '%';
			$arr_vat_rates[] = array('id' => $vat_rate->id,
									'name' => $name
			);
		}

		echo json_encode($arr_vat_rates);
	}
	
	/**
	 * Returns bank account number and variable symbol.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function get_members_banking_info($member_id)
	{
		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'bank_accounts') ||
				!$this->acl_check_view('Variable_Symbols_Controller', 'variable_symbols'))
			Controller::error(ACCESS);
		
		$member = new Member_Model($member_id);
		
		if (!$member_id || !$member->id)
			Controller::error (RECORD);
		
		$bank_account_no = null;
		
		if ($member->bank_accounts->count())
			$bank_account_no = $member->bank_accounts->current()->account_nr . '/' . 
								$member->bank_accounts->current()->bank_nr;
		
		$var_sym = null;
		
		if ($member->accounts->count() &&
			$member->accounts->current()->variable_symbols->count())
			$var_sym = $member->accounts->current()->variable_symbols->current()->variable_symbol;
		
		echo json_encode(array(
								'account_nr' => $bank_account_no,
								'var_sym' => $var_sym
		));
	}	
	
	/**
	 * Returns address from address server
	 *
	 * @author David Raška
	 */
	public function get_address()
	{
		if (Address_points_Controller::is_address_point_server_active())
		{
			$curl = new Curl_HTTP_Client();
			$result = $curl->fetch_url(Settings::get('address_point_url').server::query_string());

			if ($curl->get_http_response_code() == 200 && $result !== FALSE)
			
			if ($result !== FALSE)
			{
				echo $result;
			}
			else
			{
				json_encode(array());
			}
		}
		else
		{
			json_encode(array());
		}
	}
	
	/**
	 * Returns contract details in json format
	 * 
	 * @author Michal Kliment
	 */
	public function get_contract_by_id()
	{
		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract'))
			Controller::error (ACCESS);
		
		$contract = new Contract_Model((int) $this->input->get('id'));
		
		die(json_encode($contract->as_array()));
	}
	
	/**
	 * Returns fee details in json format
	 *
	 * @author David Raška
	 */
	public function get_fee_by_id()
	{
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::Error(ACCESS);

		$fee = new Fee_Model((int) $this->input->get('id'));
		
		die(json_encode($fee->as_array()));
	}
	
	/**
	 * Returns customer service details in json format
	 *
	 * @author David Raška
	 */
	public function get_customer_service_by_id()
	{
		// access control
		if (!$this->acl_check_view('Customer_settings_Controller', 'fees'))
			Controller::Error(ACCESS);

		$fee = new Customer_service_Model((int) $this->input->get('id'));
		
		die(json_encode($fee->as_array()));
	}
	
	/**
	 * Returns activation date for new members fee
	 * 
	 * @author Michal Kliment
	 */
	public function get_members_fee_activation_date_by_member_and_fee_type()
	{
		$activation_date = "";
		
		$member = new Member_Model((int) $this->input->get('member_id'));
		$fee_type = new Enum_type_Model((int) $this->input->get('fee_type_id'));
		
		if ($member->id)
		{
			$activation_date = $member->entrance_date;
			
			if ($fee_type->id && $fee_type->type_id == Enum_type_Model::FEE_TYPE_ID)
			{	
				$members_fee_model = new Members_fee_Model();

				$maximal_deactivation_date = $members_fee_model->get_maximal_deactivation_date_by_member_and_fee_type(
					$member->id,
					$fee_type->id
				);

				if ($maximal_deactivation_date && $maximal_deactivation_date != Settings::get('fee_default_date_to'))
				{
					$activation_date = date("Y-m-d", strtotime($maximal_deactivation_date) + 86400);
				}
			}
		}
		
		die(json_encode($activation_date));
	}

	/**
	 * Returns contracts of given member
	 *
	 * @author David Raška
	 */
	public function get_contracts_by_member()
	{
		$member_id = (int) $this->input->get('member_id');

		$cm = new Contract_Model();
		$contracts = $cm->where('member_id', $member_id)->find_all();

		$array = array();

		foreach ($contracts AS $c)
		{
			$array[$c->id] = (string) $c;
		}

		echo json_encode($array);
	}

	/**
	 * Returns start and end date for contract by given duration
	 * 
	 * @author Michal Kliment
	 */
	public function get_contract_dates_by_duration()
	{
		$start_date = $this->input->get('start_date');
		
		if (!valid::date_string($start_date))
			$start_date = date('Y-m-d');
		
		$duration = (int) $this->input->get('duration');
		
		if ($duration)
		{
			$date = DateTime::createFromFormat('Y-m-d', $start_date);
			$date->modify("+ $duration months");
			$date->modify("- 1 days");
			
			$end_date = $date->format('Y-m-d');
		}
		else
		{
			$end_date = Settings::get('fee_default_date_to');
		}
		
		echo json_encode(array
		(
			'start_date'	=> $start_date,
			'end_date'		=> $end_date
		));
	}
	
	/**
	 * Returns start and end duration for contract by given start and end dates
	 * 
	 * @author Michal Kliment
	 */
	public function get_contract_duration_by_dates()
	{
		$start_date = $this->input->get('start_date');
		
		$end_date = $this->input->get('end_date');
		
		if (valid::date_string($start_date) && valid::date_string($end_date))
		{
			$duration = date::duration($start_date, $end_date);
		}
		else
		{
			$duration = 0;
		}
		
		echo json_encode(array
		(
			'duration'	=> $duration
		));
	}

	/**
	 * Returns all fees belongs to fee type in json format
	 *
	 * @author Michal Kliment
	 */
	public function get_fees_by_type()
	{
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::Error(ACCESS);
		
		$type = (int) $this->input->get('type');
		
		$fee_model = new Fee_Model();
		
		$fees = $fee_model->select_list_without_membership_interrupt($type);
		
		$data = array();
		
		foreach ($fees as $fee_id => $fee)
		{
			$data[] = array
			(
				'id'	=> $fee_id,
				'name'	=> (string) $fee
			);
		};
		
		echo json_encode($data);
	}

	/**
	 * Returns all fees with given fee amount
	 *
	 * @author David Raska
	 */
	public function get_fees_by_fee()
	{
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::Error(ACCESS);

		$fee = $this->input->get('fee');
		$type = (int) $this->input->get('type');

		$fee_model = new Fee_Model();

		$where = array();

		if ($type)
		{
			$where['type_id'] = $type;
		}

		if ($fee !== "")
		{
			$where['fee'] = (int) $fee;
		}

		$fees = $fee_model
			->where($where)
			->orderby('name')
			->find_all();

		$data = array();

		foreach ($fees as $fee)
		{
			$data[] = array
			(
				'id' => $fee->id,
				'name' => $fee->name . " - ". $fee->fee." "
					. Settings::get('currency')." ("
					. str_replace('-','/', $fee->from)." - "
					. str_replace('-','/', $fee->to).")"
			);
		}

		echo json_encode($data);
	}

	/**
	 *  Callback AJAX function to filter's whisper for member name
	 *
	 * @author Michal Kliment
	 */
	public function member_name()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->like('name', $term)
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($members));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for member's order number
	 * 
	 * @author Michal Kliment
	 */
	public function member_order_number()
	{
		$term = $this->input->get('term');
		
		$member_model = new Member_Model();
		
		$members = $member_model->like('order_number', $term)
				->groupby('order_number')
				->orderby('order_number')
				->find_all()
				->select_list('id', 'order_number');
		
		echo json_encode(array_values($members));
	}

	/**
	 * Callback AJAX funxtion to obtain MAC address from given IP and subnet.
	 * 
	 * @author Ondřej Fibich
	 */
	public function obtain_mac_address()
	{
		$subnet_id = $this->input->get('subnet_id');
		$ip_address = $this->input->get('ip_address');
		
		$ip_address_model = new Ip_address_Model();
		
		// find gateway of subnet
		$gateway = $ip_address_model->get_gateway_of_subnet($subnet_id);

		if ($gateway && $gateway->id && valid::ip($ip_address))
		{
			$mac_address = '';
			
			// first try CGI scripts
			if (module::e('cgi'))
			{
				$vars = arr::to_object(array
				(
					'GATEWAY_IP_ADDRESS'	=> $gateway->ip_address,
					'IP_ADDRESS'			=> $ip_address
				));
				
				$url = text::object_format($vars, Settings::get('cgi_arp_url'));
				
				$mac_address = trim(@file_get_contents($url));
			}
			
			// now try SNMP
			if (!valid::mac_address($mac_address) && module::e('snmp'))
			{
				try
				{
					$snmp = Snmp_Factory::factoryForDevice($gateway->ip_address);

					// try find MAC address in DHCP
					$mac_address = $snmp->getDHCPMacAddressOf($ip_address);
				}
				// MAC table is not in DHCP
				catch (DHCPMacAddressException $e)
				{
					try
					{
						// try find MAC address in ARP table
						$mac_address = $snmp->getARPMacAddressOf($ip_address);
					}
					catch(Exception $e)
					{
						Log::add_exception($e);
					}
				}
				catch (Exception $e)
				{
					Log::add_exception($e);
				}
			}
				
			if (valid::mac_address($mac_address))
			{
				die(json_encode(array
				(
					'state' => 1,
					'mac' => $mac_address
				)));
			}
			else
			{
				die(json_encode(array
				(
					'state' => 0,
					'message' => __('MAC not found')
				)));
			}
		}
		else
		{
			die(json_encode(array
			(
				'state' => 0,
				'message' => __('Invalid input data')
			)));
		}
	}
	
	/**
	 * Callback AJAX function to filter's whisper for domain names
	 *
	 * @author David Raska
	 */
	public function dns_zone()
	{
		$term = $this->input->get('term');

		$dns_model = new Dns_zone_Model();

		$zones = $dns_model->like('zone', $term)
				->groupby('zone')
				->orderby('zone')
				->find_all()
				->select_list('id', 'zone');

		echo json_encode(array_values($zones));
	}

	/**
	 * Callback AJAX function to filter's whisper for primary DNS server
	 *
	 * @author David Raska
	 */
	public function primary_dns_server()
	{
		$term = $this->input->get('term');

		$ip_model = new Ip_address_Model();

		$ips = $ip_model->like('ip_address', $term)
				->where('dns', '1')
				->orderby('ip_address')
				->find_all()
				->select_list('id', 'ip_address');

		echo json_encode(array_values($ips));
	}

	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Michal Kliment
	 */
	public function organization_identifier()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->where('organization_identifier !=', '')
				->like('organization_identifier', $term)
				->groupby('organization_identifier')
				->orderby('organization_identifier')
				->find_all()
				->select_list('id', 'organization_identifier');

		echo json_encode(array_values($members));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for VAT organization identifier
	 *
	 * @author Michal Kliment
	 */
	public function vat_organization_identifier()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->where('vat_organization_identifier !=', '')
				->like('vat_organization_identifier', $term)
				->groupby('vat_organization_identifier')
				->orderby('vat_organization_identifier')
				->find_all()
				->select_list('id', 'vat_organization_identifier');

		echo json_encode(array_values($members));
	}

	/**
	 * Callback AJAX function to filter's whisper for variable symbol
	 *
	 * @author Michal Kliment
	 */
	public function variable_symbol()
	{
		$term = $this->input->get('term');
		
		$symbol_model = new Symbol_Model();
		
		$variable_symbols = $symbol_model->like('symbol', $term)
				->where('type', Symbol_Model::TYPE_VARIABLE)
				->orderby('symbol')
				->find_all()
				->select_list('id', 'symbol');

		echo json_encode(array_values($variable_symbols));
	}

	/**
	 * Callback AJAX function to filter's whisper for town name
	 *
	 * @author Michal Kliment
	 */
	public function town_name()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('town', $term)
				->orderby('town')
				->groupby('town')
				->find_all()
				->select_list('id', 'town');

		echo json_encode(array_values($towns));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for quarter name
	 *
	 * @author Michal Kliment
	 */
	public function quarter_name()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('quarter', $term)
				->orderby('quarter')
				->groupby('quarter')
				->find_all()
				->select_list('id', 'quarter');

		echo json_encode(array_values($towns));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for ZIP code
	 *
	 * @author Michal Kliment
	 */
	public function zip_code()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('zip_code', $term)
				->orderby('zip_code')
				->groupby('zip_code')
				->find_all()
				->select_list('id', 'zip_code');

		echo json_encode(array_values($towns));
	}

	/**
	 * Callback AJAX function to filter's whisper for street name
	 *
	 * @author Michal Kliment
	 */
	public function street_name()
	{
		$term = $this->input->get('term');

		$street_model = new Street_Model();

		$streets = $street_model->like('street', $term)
				->orderby('street')
				->find_all()
				->select_list('id', 'street');

		echo json_encode(array_values($streets));
	}

	/**
	 * Callback AJAX function to filter's whisper for user name
	 *
	 * @author Michal Kliment
	 */
	public function user_name()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($users));
	}

	/**
	 * Callback AJAX function to filter's whisper for user surname
	 *
	 * @author Michal Kliment
	 */
	public function user_surname()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('surname', $term)
				->groupby('surname')
				->orderby('surname')
				->find_all()
				->select_list('id', 'surname');

		echo json_encode(array_values($users));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for user fullname
	 * 
	 * @author Michal Kliment
	 */
	public function user_fullname()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->get_usernames($term);

		$arr_users = array();
		foreach ($users as $user)
			$arr_users[] = $user->username;

		echo json_encode($arr_users);
	}

	/**
	 * Callback AJAX function to filter's whisper for user login
	 *
	 * @author Michal Kliment
	 */
	public function user_login()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('login', $term)
				->groupby('login')
				->orderby('login')
				->find_all()
				->select_list('id', 'login');

		echo json_encode(array_values($users));
	}

	/**
	 * Callback AJAX function to filter's whisper for user e-mail
	 *
	 * @author Michal Kliment
	 */
	public function user_email()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_EMAIL)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user phone
	 *
	 * @author Michal Kliment
	 */
	public function user_phone()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_PHONE)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user ICQ
	 *
	 * @author Michal Kliment
	 */
	public function user_icq()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_ICQ)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user jabber
	 *
	 * @author Michal Kliment
	 */
	public function user_jabber()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_JABBER)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for contract's number
	 * 
	 * @author Michal Kliment
	 */
	public function contract_number()
	{
		$term = $this->input->get('term');
		
		$contract_model = new Contract_Model();
		
		$contracts = $contract_model->like('number', $term)
				->groupby('number')
				->orderby('number')
				->find_all()
				->select_list('id', 'number');
		
		echo json_encode(array_values($contracts));
	}
	
	/**
	 * Performs action of mac_address_check jQuery form validator.
	 * Checks whether the MAC is unique on subnet.
	 *
	 * @author Ondrej Fibich 
	 */
	public function mac_address_check()
	{
		$mac = trim($this->input->get('mac'));
		$subnet = new Subnet_Model($this->input->get('subnet_id'));
		$ip_address_id = $this->input->get('ip_address_id');
		
		if (!$subnet || !$subnet->id)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Subnet not exists.')
			)));
		}
		
		if ($subnet->is_mac_unique_in_subnet($mac, $ip_address_id))
		{
			die(json_encode(array('state' => true)));
		}
		else
		{
			$link = html::anchor(
					'/subnets/show/' . $subnet->id,
					__('subnet', NULL, 1), 'target="_blank"'
			);
			
			$m = 'MAC address of this interface is already in the '
				. 'selected %s assigned to another interface';
			
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __($m, $link)
			)));
		}
	}
	
	/**
	 * Performs action of ip_address_check jQuery form validator.
	 *
	 * @author Ondrej Fibich 
	 */
	public function ip_address_check()
	{
		$edit_id = intval($this->input->get('ip_address_id'));
		$subnet_id = intval($this->input->get('subnet_id'));
		$ip_str = trim($this->input->get('ip_address'));
		
		if (!$subnet_id && !$ip_str)
		{
			die(json_encode(array('state' => true)));
		}
		
		$ip_model = new Ip_address_Model();
		$subnet_model = new Subnet_Model($subnet_id);
		
		if (!$subnet_model || !$subnet_model->id)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Subnet not exists.')
			)));
		}
		
		$subnet = $subnet_model->get_net_and_mask_of_subnet();
		
		// checks mask
		if (!valid::ip_check_subnet(ip2long($ip_str), $subnet->net + 0, ip2long($subnet->netmask)))
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('IP address does not match the subnet/mask.')
			)));
		}
		
		// checks if exists this ip in database		
		$ips = $ip_model->where(array
		(
			'ip_address'	=> $ip_str,
			'member_id'		=> NULL
		))->find_all();

		foreach ($ips as $ip)
		{
			// only for edit: check if ip_address is not still same 
			if ($edit_id && ($edit_id == $ip->id))
			{
				continue;
			}
			
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('IP address already exists.')
			)));
		}
		
		echo json_encode(array('state' => true));
	}

	/**
	 * Callback AJAX function to filter's whisper for iface MAC address
	 * 
	 * @author Michal Kliment
	 */
	public function iface_mac()
	{
		$term = $this->input->get('term');

		$iface_model = new Iface_Model();

		$ifaces = $iface_model->like('mac', $term)
				->groupby('mac')
				->orderby('mac')
				->find_all()
				->select_list('id', 'mac');

		echo json_encode(array_values($ifaces));
	}

	/**
	 * Callback AJAX function to filter's whisper for link name
	 * 
	 * @author Michal Kliment
	 */
	public function link_name()
	{
		$term = $this->input->get('term');

		$link_model = new Link_Model();

		$links = $link_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($links));
	}

	/**
	 * Callback AJAX function to filter's whisper for device name
	 * 
	 * @author Michal Kliment
	 */
	public function device_name()
	{
		$term = $this->input->get('term');

		$device_model = new device_Model();

		$devices = $device_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for subnet name
	 * 
	 * @author Michal Kliment
	 */
	public function subnet_name()
	{
		$term = $this->input->get('term');

		$subnet_model = new subnet_Model();

		$subnets = $subnet_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($subnets));
	}

	/**
	 * Callback AJAX function to filter's whisper for device login
	 * 
	 * @author Michal Kliment
	 */
	public function device_login()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('login', $term)
				->groupby('login')
				->orderby('login')
				->find_all()
				->select_list('id', 'login');

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for device password
	 * 
	 * @author Michal Kliment
	 */
	public function device_password()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('password', $term)
				->groupby('password')
				->orderby('password')
				->find_all()
				->select_list('id', 'password');

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for device trade name
	 * 
	 * @author Michal Kliment
	 */
	public function device_trade_name()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('trade_name', $term)
				->groupby('trade_name')
				->orderby('trade_name')
				->find_all()
				->select_list('id', 'trade_name');

		echo json_encode(array_values($devices));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for country name
	 * 
	 * @author Michal Kliment
	 */
	public function country_name()
	{
		$term = $this->input->get('term');

		$country_model = new Country_Model();

		$countries = $country_model->like('country_name', $term)
				->groupby('country_name')
				->orderby('country_name')
				->find_all()
				->select_list('id', 'country_name');

		echo json_encode(array_values($countries));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for GPS
	 * 
	 * @author Michal Kliment
	 */
	public function gps()
	{
		$term = $this->input->get('term');

		$address_point_model = new Address_point_Model();

		$agps = $address_point_model->get_all_gps($term);

		$arr_gps = array();
		foreach ($agps as $gps)
			$arr_gps[] = $gps->gps;

		echo json_encode($arr_gps);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for address point name
	 * 
	 * @author Michal Kliment
	 */
	public function address_point_name()
	{
		$term = $this->input->get('term');

		$address_point_model = new Address_point_Model();

		$address_points = $address_point_model->like('name',$term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($address_points));
	}
	
	public function bank_account_name()
	{
		$term = $this->input->get('term');

		$bam = new Bank_account_Model();

		$bank_accounts = $bam->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($bank_accounts));
	}
	
	/**
	 * Callback AJAX function to return link by iface id
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_link_by_iface()
	{
		$iface = new Iface_Model($this->input->get('iface_id'));
		
		if ($iface->id && $iface->link_id)
		{
			$arr = $iface->link->as_array();
			$arr['bitrate'] = network::bytes2str($arr['bitrate'], 'M');
			die(json_encode($arr));
		}
		else
		{
			die(json_encode(null));
		}
	}
	
	/**
	 * Callback AJAX function to return iface and device that are connected
	 * to given iface.
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_iface_and_device_connected_to_iface()
	{
		$iface = new Iface_Model($this->input->get('iface_id'));
		$parent_iface = new Iface_Model($this->input->get('parent_iface_id'));
		
		if ($iface->id)
		{
			$connected_iface = $iface->get_iface_connected_to_iface();
			
			if ($connected_iface && (!$parent_iface->id || $parent_iface->id != $connected_iface->id))
			{
				die(json_encode(array
				(
					'iface'		=> $connected_iface->as_array(),
					'device'	=> $connected_iface->device->as_array()
				)));
			}
		}
		
		die(json_encode(null));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for SSID
	 * 
	 * @author Michal Kliment
	 */
	public function ssid()
	{
		$term = $this->input->get('term');

		$link_model = new Link_Model();

		$ssids = $link_model->like('wireless_ssid',$term)
			->orderby('wireless_ssid')
			->find_all()
			->select_list('id', 'wireless_ssid');

		echo json_encode(array_values($ssids));
	}
	
	/**
	 * Callback AJAX function for getting if device name
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_device_name()
	{
		$device_id = $this->input->get('device_id');

		$device_model = new Device_Model($device_id);

		if ($device_model && $device_model->id && !empty($device_model->name))
		{
			die(json_encode(array
			(
				'name' => $device_model->name
			)));
		}

		die(json_encode(array
		(
			'name' => $device_id
		)));
	}
	
	/**
	 * Callback AJAX function to get value of device template
	 * 
	 * @author Ondřej Fibich 
	 */
	public function get_device_template_value()
	{
		$device_template_id = $this->input->get('device_template_id');
		$device_template = new Device_template_Model($device_template_id);
		
		if ($device_template && $device_template->id)
		{
			echo $device_template->values;
		}
		else
		{
			echo json_encode(array());
		}
	}
	
	/**
	 * AJAX function for loading device template active links
	 * 
	 * @author David Raška
	 */
	public function get_device_template_active_links()
	{
		$template_id = $this->input->get('template');
		$device_active_link_model = new Device_active_link_Model();
		
		$templates = $device_active_link_model->get_device_active_links(
				$template_id,
				Device_active_link_Model::TYPE_TEMPLATE
		)->result_array();
		
		if ($templates)
		{
			echo json_encode($templates);
		}
		else
		{
			echo json_encode(array());
		}
	}
	
	/**
	 * Callback AJAX function to get only device templates of choosen type of 
	 * device to dropdown
	 * 
	 * @author Ondřej Fibich 
	 */
	public function get_device_templates_by_type()
	{
		$type = $this->input->get('type');
		$device_template = new Device_template_Model();
		
		$types = $device_template->where('enum_type_id', $type)->orderby('name')->find_all();
		$arr_types = array();
		
		foreach ($types as $type)
		{
			$arr_types[] = array
			(
				'id'		=> $type->id,
				'name'		=> $type->name,
				'isDefault'	=> $type->default
			);
		}
		
		echo json_encode($arr_types);
	}
	
	/**
	 * Callback AJAX function to get only streets of choosen town to dropdown
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_streets_by_town()
	{
		// H@ck: key is swaped with value because of sorting asociative array
		// by street name in JavaScript coause by auto sorting in jQuery AJAX fnc.
		$streets = ORM::factory('street')
				->where('town_id', $this->input->get('town_id'))
				->select_list('street', 'id', 'street');
		
		echo json_encode($streets);
	}
	
	/**
	 * Gets suggestion for connecting one type of interface on location given by
	 * member address point or by given GPS.
	 * 
	 * @author Ondřej Fibich
	 * @see Devices_Controller#add 
	 */
	public function get_suggestion_for_connecting_to()
	{
		// filter
		$filter = new Filter_form();
		$filter->autoload();
		
		// vars
		$user_id = $this->input->get('user_id');
		$gpsx = $this->input->get('gpsx');
		$gpsy = $this->input->get('gpsy');
		$wmode = $this->input->get('wmode');
		$gps = array();
		
		if ($user_id)
		{
			if ($gpsx && $gpsy)
			{
				$gps = array('x' => $gpsx, 'y' => $gpsy);
			}
			
			$im = new Iface_Model();
			
			echo json_encode(array
			(
				Iface_Model::TYPE_WIRELESS	=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_WIRELESS, $gps, $filter->as_sql(), $wmode
				),
				Iface_Model::TYPE_ETHERNET	=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_ETHERNET, $gps, $filter->as_sql()
				),
				Iface_Model::TYPE_PORT		=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_PORT, $gps, $filter->as_sql()
				)
			));
		}
		else
		{
			echo json_encode(array());
		}
	}
	
	/**
	 * Returns members in JSON format for invoice form
	 * 
	 * @author Jan Dubina 
	 */
	public function get_member($member_id)
	{
		// access control
		if (!$this->acl_check_view('Members_Controller', 'members'))
			Controller::error(ACCESS);
		
		$member = new Member_Model($member_id);

		$user = ORM::factory('user')->where(array
		(
			'member_id' => $member->id,
			'type' => User_Model::MAIN_USER
		))->find();
		
		$phone = null;
		$email = null;
		
		foreach ($user->contacts as $contact)
		{
			if (empty($phone) && $contact->type == Contact_Model::TYPE_PHONE)
				$phone = $contact->value;

			if (empty($email) && $contact->type == Contact_Model::TYPE_EMAIL)
				$email = $contact->value;
		}

		$return_array = array();
		$return_array['id'] = $member->id;
		$return_array['name'] = $member->name;
		$return_array['partner_street'] = $member->address_point->street->street;
		$return_array['partner_street_number'] = $member->address_point->street_number;
		$return_array['partner_town'] = $member->address_point->town->town;
		$return_array['partner_zip_code'] = $member->address_point->town->zip_code;
		$return_array['partner_country'] = $member->address_point->country_id;
		$return_array['organization_identifier'] = $member->organization_identifier;
		$return_array['vat_organization_identifier'] = $member->vat_organization_identifier;
		$return_array['phone_number'] = $phone;
		$return_array['email'] = $email;
		
		echo json_encode($return_array);
	}
	
	/**
	 * Returns all members in JSON format
	 * 
	 * @author Michal Kliment 
	 */
	public function get_members()
	{
		$arr_members = array();
		
		$members = ORM::factory('member')
				->get_all_members_to_dropdown();
		
		foreach ($members as $member)
			$arr_members[] = arr::from_object($member);
		
		echo json_encode($arr_members);
	}
	
	/**
	 * Returns all devices of member in JSON format
	 * 
	 * @author Michal Kliment
	 */
	public function get_devices()
	{
		$member_id = (int) $this->input->get('data');
		
		$arr_devices = array();		
		$devices = ORM::factory('device')
				->get_all_devices_by_member($member_id);
		
		foreach ($devices as $device)
			$arr_devices[] = arr::from_object($device);
		
		echo json_encode($arr_devices);
	}
	
	/**
	 * Returns filtered devices in JSON format
	 * 
	 * @author Ondřej Fibich
	 * @see Device_Controller#add
	 * @see Filter_form
	 */
	public function get_filtered_devices()
	{
		// filter
		$filter = new Filter_form();
        $filter->autoload();
		
		// data
		$dm = new Device_Model();
		$devices = $dm->select_list_filtered_device_with_user($filter->as_sql());
		
		$out_devices = array();
		foreach ($devices AS $user_name => $device)
		{
			$out_devices[] = array('user_name' => $user_name, 'devices' => $device);
		}
		// output
		echo json_encode($out_devices);
	}
	
	/**
	 * Returns all ifaces in in JSON format
	 * 
	 * @author Michal Kliment, Ondrej Fibich
	 */
	public function get_ifaces()
	{
		$device_id = (int) $this->input->get('data');
		$itype = $this->input->get('itype');
		$wmode = $this->input->get('wmode');
		$ifaces = array();
		$arr_ifaces = array();
		$concat = 'CONCAT(IFNULL(mac, \'- \'),\': \',IFNULL(name,\'\'))';
		
		if ($device_id && is_numeric($itype))
		{
			$itypes = Iface_Model::get_can_connect_to($itype);
			
			if (count($itypes))
			{
				if (is_numeric($wmode) && ($itype == Iface_Model::TYPE_WIRELESS))
				{
					// select oposite mode
					if ($wmode == Iface_Model::WIRELESS_MODE_AP)
					{
						$wmode = Iface_Model::WIRELESS_MODE_CLIENT;
					}
					else
					{
						$wmode = Iface_Model::WIRELESS_MODE_AP;
					}
					
					$ifaces = ORM::factory('iface')
						->where('device_id', $device_id)
						->where('wireless_mode', $wmode)
						->in('type', $itypes)
						->select_list('id', $concat);
				}
				else
				{
					$ifaces = ORM::factory('iface')
						->where('device_id', $device_id)
						->in('type', $itypes)
						->select_list('id', $concat);
				}
			}
		}
		
		foreach ($ifaces as $id => $name)
		{
			$arr_ifaces[] = array
			(
				'id' => $id,
				'name' => $name
			);
		}
		
		echo json_encode($arr_ifaces);
	}
	
	/**
	 * Function return address of given user
	 * 
	 * @author David Raska
	 */
	public function get_user_address()
	{
		$user_id = (int) $this->input->get('user_id');
		
		if ($user_id)
		{
			$um = new User_Model($user_id);
			
			$result = array();
			
			if (Address_points_Controller::is_address_point_server_active())
			{
				$result = array(
					'country_id' => $um->member->address_point->country_id,
					'town' => $um->member->address_point->town->town,
					'quarter' => $um->member->address_point->town->quarter,
					'street' => $um->member->address_point->street->street,
					'street_number' => $um->member->address_point->street_number,
					'zip' => $um->member->address_point->town->zip_code,
				);
			}
			else
			{
				$result = array(
					'country_id' => $um->member->address_point->country_id,
					'town_id' => $um->member->address_point->town_id,
					'street_id' => $um->member->address_point->street_id,
					'street_number' => $um->member->address_point->street_number,
				);
			}

			echo json_encode($result);
		}
	}
	
	/**
	 * Calculated additional of applicant
	 * 
	 * @author Ondřej Fibich
	 * @see Members_Controller#approve_applicant
	 */
	public function calculate_additional_payment_of_applicant()
	{
		$entrance_date = $this->input->get('entrance_date');
		$connected_from = $this->input->get('connected_from');
		$data = array('amount' => 0);
		
		if (preg_match('/^\d{4}\-\d{1,2}\-\d{1,2}$/', $entrance_date) !== FALSE &&
			preg_match('/^\d{4}\-\d{1,2}\-\d{1,2}$/', $connected_from) !== FALSE &&
			$entrance_date != '0000-00-00' &&
			$connected_from != '0000-00-00')
		{
			$mf = new Members_fee_Model();
			$data['amount'] = $mf->calculate_additional_payment_of_applicant($connected_from, $entrance_date);
		}
		
		echo json_encode($data);
	}
	
	/**
	 * Prints all free IP addresses similar to given IP address
	 * 
	 * @author Michal Kliment
	 */
	public function get_free_ip_addresses()
	{
		$ip_address = $this->input->get('term');
		
		$ip_address_model = new Ip_address_Model();
		
		try
		{
			$ip_addresses = $ip_address_model->get_free_ip_addresses($ip_address);
		}
		catch (Exception $e)
		{
			$ip_addresses = array();
		}
		
		echo json_encode($ip_addresses);
	}

	/**
	 * Callback AJAX function to filter's whisper for name
	 *
	 * @author Jan Dubina
	 */
	public function invoice_name()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_names($term);
		
		$names = array();
		foreach ($invoices as $invoice)
			$names[] = $invoice->partner_name;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street
	 *
	 * @author Jan Dubina
	 */
	public function invoice_street()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_streets($term);
		
		$streets = array();
		foreach ($invoices as $invoice)
			$streets[] = $invoice->partner_street;
		
		echo json_encode($streets);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for town
	 *
	 * @author Jan Dubina
	 */
	public function invoice_town()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_towns($term);
		
		$towns = array();
		foreach ($invoices as $invoice)
			$towns[] = $invoice->partner_town;
		
		echo json_encode($towns);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for zip code
	 *
	 * @author Jan Dubina
	 */
	public function invoice_zip_code()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_zip_codes($term);
		
		$zip_codes = array();
		foreach ($invoices as $invoice)
			$zip_codes[] = $invoice->partner_zip_code;
		
		echo json_encode($zip_codes);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street name
	 *
	 * @author Jan Dubina
	 */
	public function invoice_street_number()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_street_numbers($term);
		
		$street_numbers = array();
		foreach ($invoices as $invoice)
			$street_numbers[] = $invoice->partner_street_number;
		
		echo json_encode($street_numbers);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for company
	 *
	 * @author Jan Dubina
	 */
	public function invoice_company()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_companies($term);
		
		$companies = array();
		foreach ($invoices as $invoice)
			$companies[] = $invoice->partner_company;
		
		echo json_encode($companies);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for country
	 *
	 * @author Jan Dubina
	 */
	public function invoice_country()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_countries($term);
		
		$countries = array();
		foreach ($invoices as $invoice)
			$countries[] = $invoice->partner_country_name;
		
		echo json_encode($countries);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function invoice_organization_id()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_organization_ids($term);
		
		$organization_ids = array();
		foreach ($invoices as $invoice)
			$organization_ids[] = $invoice->organization_identifier;
		
		echo json_encode($organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function invoice_vat_organization_id()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_vat_organization_ids($term);
		
		$vat_organization_ids = array();
		foreach ($invoices as $invoice)
			$vat_organization_ids[] = $invoice->vat_organization_identifier;
		
		echo json_encode($vat_organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for account number
	 *
	 * @author Jan Dubina
	 */
	public function invoice_account_nr()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_account_nrs($term);
		
		$account_nrs = array();
		foreach ($invoices as $invoice)
			$account_nrs[] = $invoice->account_nr;
		
		echo json_encode($account_nrs);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for phone number
	 *
	 * @author Jan Dubina
	 */
	public function invoice_phone_nr()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_phone_numbers($term);
		
		$phone_nrs = array();
		foreach ($invoices as $invoice)
			$phone_nrs[] = $invoice->phone_number;
		
		echo json_encode($phone_nrs);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for email
	 *
	 * @author Jan Dubina
	 */
	public function invoice_email()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_emails($term);
		
		$emails = array();
		foreach ($invoices as $invoice)
			$emails[] = $invoice->email;
		
		echo json_encode($emails);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for invoice numbers
	 *
	 * @author Jan Dubina
	 */
	public function invoice_number()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_invoice_nrs($term);
		
		$numbers = array();
		foreach ($invoices as $invoice)
			$numbers[] = $invoice->invoice_nr;
		
		echo json_encode($numbers);
	}
	
	/**
	 * Callback AJAX funxtion to get device and iface to which is device connected.
	 * 
	 * @author Michal Kliment
	 */
	public function get_connected_to_device_and_iface()
	{
		$subnet_id = $this->input->get('subnet_id');
		$mac_address = $this->input->get('mac_address');
		
		$port_nr = 0;
		
		$ip_address_model = new Ip_address_Model();
		
		// find gateway of subnet
		$gateway_ip_address = $ip_address_model
			->where(array
			(
				'subnet_id' => $subnet_id,
				'gateway' => 1
			))->find();
		
		// IP is on VLAN iface  => take physical (parent) interface
		if ($gateway_ip_address->iface->type == Iface_Model::TYPE_VLAN)
			$iface = $gateway_ip_address->iface->ifaces_relationships->current()->parent_iface;
		// IP is on normal iface
		else
			$iface = $gateway_ip_address->iface;
		
		$device = $iface->device;
		
		$x = 100;
		
		while (true)
		{
			$x--;
			
			// unending loop protection
			if ($x == 0)
				break;
			
			// device is not connected to any device or is not connected to any association device
			if ($iface->get_iface_connected_to_iface() === NULL ||
				$iface->get_iface_connected_to_iface()->device->user->member_id != Member_Model::ASSOCIATION)
			{
				// we end
				break;
			}
			
			// take device to which is our device connected
			$device = $iface->get_iface_connected_to_iface()->device;
			
			// find IP address of device
			$ip_address = $ip_address_model
				->get_ip_addresses_of_device($device->id)->current();
			
			# only for switch
			if ($device->has_ports() && $ip_address)
			{
				if (module::e('snmp'))
				{
					try
					{
						$snmp = Snmp_Factory::factoryForDevice($ip_address->ip_address);

						// try find port number
						$port_nr = $snmp->getPortNumberOf($mac_address);
					}
					catch (Exception $e)
					{
						die(json_encode(array
						(
							'state' => 0,
							'message' => $e->getMessage()
						)));
					}
				}
				else
				{
					die(json_encode(array
					(
						'state' => 0,
						'message' => __('SNMP not enabled')
					)));
				}

				// and try find port in database
				$iface = ORM::factory('iface')
					->where(array
					(
						'type'		=> Iface_Model::TYPE_PORT,
						'device_id'	=> $device->id,
						'number'	=> $port_nr
					))
					->find();
			}
			else
			{
				$found = FALSE;
				
				// for each ifaces of device
				foreach ($device->ifaces as $device_iface)
				{
					// take first iface with unending loop detection
					if ($device_iface->get_iface_connected_to_iface()
						&& $device_iface->get_iface_connected_to_iface()->id != $iface->id)
					{
						$iface = $device_iface;
						
						$found = TRUE;
						
						break;
					}
				}
				
				// this device has not any iface to which we can connect
				if (!$found)
				{
					die(json_encode(array
					(
						'state' => 0,
						'message' => __('Error - cannot find device')
					)));
				}
			}
		}
		
		// we know port number which is not im db
		if ($device->id && $port_nr && $iface->device_id != $device->id)
		{	
			// try create it
			try
			{
				$iface->transaction_start();
				
				$iface->clear();
				$iface->type = Iface_Model::TYPE_PORT;
				$iface->device_id = $device->id;
				$iface->number = $port_nr;
				$iface->name = __('Port').' '.$port_nr;
				$iface->save_throwable();
				
				$iface->transaction_commit();
			}
			catch (Exception $e)
			{
				$iface->transaction_rollback();
			}
		}
		
		// success, return device and iface
		if ($device->id && $iface->id)
		{
			die(json_encode(array
			(
				'state' => 1,
				'device_id' => $device->id,
				'iface_id' => $iface->id
			)));
		}
		// fail
		else
		{
			die(json_encode(array
			(
				'state' => 0,
				'message' => __('Error - cannot find device')
			)));
		}
	}
	
	/**
	 * Sends request to ARES API
	 * 
	 * @author Michal Kliment
	 * @param type $type
	 * @param type $params
	 * @return type
	 */
	private function send_ares_request($type, $params)
	{
		switch ($type)
		{
			case 'standard':
			
				$url = 'http://wwwinfo.mfcr.cz/cgi-bin/ares/darv_std.cgi?obchodni_firma=' .
					urlencode(text::cs_utf2ascii($params['name']));
				
				if (isset($params['town']))
					$url .= '&nazev_obce=' . urlencode($params['town']);
				
				$url .= '&diakritika=false&max_pocet=1&czk=utf';
				
				break;
			
			case 'basic':
				
				$url = 'http://wwwinfo.mfcr.cz/cgi-bin/ares/darv_bas.cgi?ico=' .
					$params['organization_identifier'];
				
				break;
			
			default:
				return array
				(
					'state' => 0,
					'Unknown ARES request type'
				);
		}
		
		$file = @file_get_contents($url);
			
		if ($file)
		{
			$xml = @simplexml_load_string($file);

			if ($xml)
			{
				$ns = $xml->getDocNamespaces();

				$data = $xml->children($ns['are']);

				// return data
				return array
				(
					'state' => 1,
					'ns'	=> $ns,
					'data'	=> $data
				);
			}
			else
			{
				// bad output data
				return array
				(
					'state' => 0,
					'text'	=> __('Invalid output data')
				);
			}
		}
		else
		{
			// some problem with ARES
			return array
			(
				'state' => 0,
				'text'	=> __('ARES is probably down')
			);
		}
	}
	
	/**
	 * Performs action of zone_name_check.
	 *
	 * @author David Raška
	 */
	public function zone_name_check()
	{
		$zone = $this->input->get('zone');
		$zone_id = $this->input->get('zone_id');
		
		if (!$zone)
		{
			die(json_encode(array('state' => true)));
		}
		
		$dns_zone_model = new Dns_zone_Model();
		
		if ($zone_id)
		{
			$count = $dns_zone_model->where(array('zone' => $zone, 'id <>' => $zone_id))->count_all();
		}
		else
		{
			$count = $dns_zone_model->where(array('zone' => $zone))->count_all();
		}
		
		if ($count > 0)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Zone already exists.')
			)));
		}
		
		echo json_encode(array('state' => true));
	}
	
	/**
	 * Loads data about member from ARES
	 * 
	 * @author Michal Kliment
	 */
	public function load_member_data_from_ares()
	{
		$result = array
		(
			'state' => 0,
			'text'	=> __('Invalid input data')
		);
		
		$organization_identifier = $this->input->get('organization_identifier');
		
		// organization identifier is set
		if ($organization_identifier != '')
		{	
			// find data by organization identifier
			$result = $this->send_ares_request('basic', array
			(
				'organization_identifier' => $organization_identifier
			));

			// no error in request
			if ($result['state'])
			{
				$el = $result['data']->children($result['ns']['D'])->VBAS;

				// record was found
				if (strval($el->ICO) == $organization_identifier)
				{
					$result['name'] = strval($el->OF);

					// found record is person
					if ($el->PF->KPF == 101)
					{
						// split name in firstname and surname
						$names = explode(" ", $result['name']);

						$result['firstname'] = array_shift($names);
						$result['lastname'] = array_pop($names);
					}

					$result['organization_identifier'] = strval($el->ICO);
					$result['vat_organization_identifier'] = strval($el->DIC);
					
					// address
					$result['zip_code'] = strval($el->AA->PSC);
					$result['town'] = strval($el->AA->N);
					$result['quarter'] = strval($el->AA->NCO);
					$result['street'] = strval($el->AA->NU);
					$result['street_number'] = strval($el->AA->CD);
					$result['other_street_number'] = strval($el->AA->CA);
				}
				else
				{
					// record not found
					$result['state'] = 0;
					$result['text'] = __('Item not found');
				}
			}
		}
		else
		{
			$name = $this->input->get('name');
			$town = new Town_Model((int) $this->input->get('town_id'));
		
			// name is set
			if ($name != '')
			{
				// town is set
				if ($town && $town->id)
				{
					// try find by name and town
					$result = $this->send_ares_request('standard', array
					(
						'name' => $name,
						'town' => $town->town
					));

					// no error in request
					if ($result['state'])
					{
						// record was found
						if (strval($result['data']->Odpoved->Pocet_zaznamu))
						{
							$el = $result['data']->Odpoved->Zaznam;

							$result['name'] = strval($el->Obchodni_firma);

							// found record is person
							if ($el->Pravni_forma->children($result['ns']['dtt'])->Kod_PF == 101)
							{
								// split name in firstname and surname
								$names = explode(" ", $result['name']);

								$result['firstname'] = array_shift($names);
								$result['lastname'] = array_pop($names);
							}

							$result['organization_identifier'] = strval($el->ICO);
							$result['vat_organization_identifier'] = strval($el->DIC);

							// address
							$result['zip_code'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->PSC);
							$result['town'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_obce);
							$result['quarter'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_casti_obce);
							$result['street'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_ulice);
							$result['street_number'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Cislo_domovni);
							$result['other_street_number'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Cislo_do_adresy);
						}
						else
						{
							// record not found
							$result['state'] = 0;
							$result['text'] = __('Item not found');
						}
					}
				}
				
				// record not found by name and town, try only by name
				if (!$result['state'])
				{
					$result = $this->send_ares_request('standard', array
					(
						'name' => $name
					));

					if ($result['state'])
					{
						// record was found
						if (strval($result['data']->Odpoved->Pocet_zaznamu) > 0)
						{
							$el = $result['data']->Odpoved->Zaznam;

							$result['name'] = strval($el->Obchodni_firma);

							// found record is person
							if ($el->Pravni_forma->children($result['ns']['dtt'])->Kod_PF == 101)
							{
								// split name in firstname and surname
								$names = explode(" ", $result['name']);

								$result['firstname'] = array_shift($names);
								$result['lastname'] = array_pop($names);
							}

							$result['organization_identifier'] = strval($el->ICO);
							$result['vat_organization_identifier'] = strval($el->DIC);

							// address
							$result['zip_code'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->PSC);
							$result['town'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_obce);				
							$result['quarter'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_casti_obce);
							$result['street'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Nazev_ulice);
							$result['street_number'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Cislo_domovni);
							$result['other_street_number'] = strval($el->Identifikace->Adresa_ARES->children($result['ns']['dtt'])->Cislo_do_adresy);
						}
						else
						{
							// record not found
							$result['state'] = 0;
							$result['text'] = __('Item not found');
						}
					}
				}
			}
		}
		
		// record was found
		if ($result['state'])
		{
			$town_model = new Town_Model();
			$street_model = new Street_Model();
			
			if ($result['quarter'] == $result['town'] || $result['quarter'] == '')
				$result['quarter'] = NULL;
			
			// if street is empty, use town as street
			if ($result['street'] == '')
			{
				$result['street'] = ($result['quarter'] !== NULL) ? $result['quarter'] : $result['town'];
			}
			
			// try find town in db
			$town = $town_model->where(array
			(
				'town'		=> $result['town'],
				'zip_code'	=> $result['zip_code'],
				'quarter'	=> $result['quarter']
			))->find();
			
			// not exist, create it
			if (!$town->id && $result['town'] != '')
			{
				try
				{
					$town->transaction_start();
					$town->clear();
					$town->town = $result['town'];
					$town->zip_code = $result['zip_code'];
					$town->quarter = $result['quarter'];
					$town->save_throwable();
					$town->transaction_commit();
				}
				catch (Exception $e)
				{
					$town->transaction_rollback();
				}
				
			}
			
			$result['town_id'] = $town->id;
			
			// try find street in db
			$street = $street_model->where(array
			(
				'town_id'	=> $result['town_id'],
				'street'	=> $result['street']
			))->find();
			
			// not exist, create it
			if (!$street->id && $result['street'] != '')
			{
				try
				{
					$street->transaction_start();
					$street->clear();
					$street->town_id = $result['town_id'];
					$street->street = $result['street'];
					$street->save_throwable();
					$street->transaction_commit();
				}
				catch (Exception $e)
				{
					$street->transaction_rollback();
				}
				
			}
			
			$result['street_id'] = $street->id;
			
			if ($result['street_number'] == '' && $result['other_street_number'] != '')
				$result['street_number'] = $result['other_street_number'];
			
			// unset useless variables
			unset($result['quarter']);
			unset($result['ns']);
			unset($result['data']);
		}
		
		die(json_encode($result));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for name
	 *
	 * @author Jan Dubina
	 */
	public function voucher_name()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_names($term);
		
		$names = array();
		foreach ($vouchers as $voucher)
			$names[] = $voucher->partner_name;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street
	 *
	 * @author Jan Dubina
	 */
	public function voucher_street()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_streets($term);
		
		$streets = array();
		foreach ($vouchers as $voucher)
			$streets[] = $voucher->partner_street;
		
		echo json_encode($streets);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for town
	 *
	 * @author Jan Dubina
	 */
	public function voucher_town()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_towns($term);
		
		$towns = array();
		foreach ($vouchers as $voucher)
			$towns[] = $voucher->partner_town;
		
		echo json_encode($towns);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for zip code
	 *
	 * @author Jan Dubina
	 */
	public function voucher_zip_code()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_zip_codes($term);
		
		$zip_codes = array();
		foreach ($vouchers as $voucher)
			$zip_codes[] = $voucher->partner_zip_code;
		
		echo json_encode($zip_codes);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street name
	 *
	 * @author Jan Dubina
	 */
	public function voucher_street_number()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_street_numbers($term);
		
		$street_numbers = array();
		foreach ($vouchers as $voucher)
			$street_numbers[] = $voucher->partner_street_number;
		
		echo json_encode($street_numbers);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for company
	 *
	 * @author Jan Dubina
	 */
	public function voucher_company()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_companies($term);
		
		$companies = array();
		foreach ($vouchers as $voucher)
			$companies[] = $voucher->partner_company;
		
		echo json_encode($companies);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for country
	 *
	 * @author Jan Dubina
	 */
	public function voucher_country()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_countries($term);
		
		$countries = array();
		foreach ($vouchers as $voucher)
			$countries[] = $voucher->partner_country_name;
		
		echo json_encode($countries);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function voucher_organization_id()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_organization_ids($term);
		
		$organization_ids = array();
		foreach ($vouchers as $voucher)
			$organization_ids[] = $voucher->organization_identifier;
		
		echo json_encode($organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function voucher_vat_organization_id()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_vat_organization_ids($term);
		
		$vat_organization_ids = array();
		foreach ($vouchers as $voucher)
			$vat_organization_ids[] = $voucher->vat_organization_identifier;
		
		echo json_encode($vat_organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for voucher numbers
	 *
	 * @author Jan Dubina
	 */
	public function voucher_number()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_voucher_numbers($term);
		
		$voucher_nrs = array();
		foreach ($vouchers as $voucher)
			$voucher_nrs[] = $voucher->voucher_nr;
		
		echo json_encode($voucher_nrs);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for issuers
	 *
	 * @author Jan Dubina
	 */
	public function voucher_issuer()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_issuers($term);
		
		$issuers = array();
		foreach ($vouchers as $voucher)
			$issuers[] = $voucher->issuer;
		
		echo json_encode($issuers);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for texts
	 *
	 * @author Jan Dubina
	 */
	public function voucher_text()
	{
		$term = $this->input->get('term');
		
		$voucher_model = new Voucher_Model();
		$vouchers = $voucher_model->get_all_texts($term);
		
		$texts = array();
		foreach ($vouchers as $voucher)
			$texts[] = $voucher->text;
		
		echo json_encode($texts);
	}
	
	/**
	 * Returns rounding types in JSON format for invoice form
	 *
	 * @author Jan Dubina
	 */
	public function get_rounding_types($payment_method)
	{
		if ($payment_method == Invoice_Model::PM_NOT_SPECIFIED ||
			$payment_method == Invoice_Model::PM_CARD ||
			$payment_method == Invoice_Model::PM_TRANSFER)
			$types = Invoice_Model::rounding_types();
		else
			$types = Invoice_Model::rounding_types_cash();
		
		echo json_encode($types);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for phone group names
	 *
	 * @author Jan Dubina
	 */
	public function phone_group_name()
	{
		$term = $this->input->get('term');
		
		$phone_group_model = new Phone_group_Model();
		$phone_group_names = $phone_group_model->get_all_names($term);
		
		$names = array();
		foreach ($phone_group_names as $phone_group_name)
			$names[] = $phone_group_name->name;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for phone group member names
	 *
	 * @author Jan Dubina
	 */
	public function phone_group_member_name()
	{
		$term = $this->input->get('term');
		
		$phone_group_model = new Phone_group_Model();
		$member_names = $phone_group_model->get_all_member_names($term);
		
		$names = array();
		foreach ($member_names as $member_name)
			$names[] = $member_name->name;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for voip phone numbers
	 *
	 * @author Jan Dubina
	 */
	public function voip_phone_numbers()
	{
		$term = $this->input->get('term');
		
		$voip_model = new Voip_sip_Model();
		$voip_numbers = $voip_model->get_all_phone_numbers($term);

		$numbers = array();
		foreach ($voip_numbers as $voip_number)
			$numbers[] = $voip_number->name;
		
		echo json_encode($numbers);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for voip user names
	 *
	 * @author Jan Dubina
	 */
	public function voip_user_names()
	{
		$term = $this->input->get('term');
		
		$voip_model = new Voip_sip_Model();
		$user_names = $voip_model->get_all_users($term);
		
		$names = array();
		foreach ($user_names as $user_name)
			$names[] = $user_name->name;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for voip member names
	 *
	 * @author Jan Dubina
	 */
	public function voip_member_names()
	{
		$term = $this->input->get('term');
		
		$voip_model = new Voip_sip_Model();
		$member_names = $voip_model->get_all_members($term);
		
		$names = array();
		foreach ($member_names as $member_name)
			$names[] = $member_name->name;
		
		echo json_encode($names);
	}
	
	/**
	 * Returns list of VoIP providers
	 *
	 * @author Jan Dubina
	 */
	public function get_voip_providers()
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		echo json_encode(Voip_sip_Model::get_providers());
	}
	
	/**
	 * Prints phone numbers available for given provider and member as JSON
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $provider
	 */
	public function get_voip_available_numbers($member_id, $provider)
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);

		try
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($provider));
		}
		catch (InvalidArgumentException $e)
		{
			return;
		}

		$numbers = $factory->get_available_numbers($member_id);
		
		if ($numbers === false)
			$numbers = array();
		
		echo json_encode($numbers);
	}
	
	/**
	 * Prints providers types as JSON
	 * 
	 * @author Jan Dubina
	 * @param integer $provider
	 */
	public function get_voip_providers_types($provider)
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		echo json_encode(Voip_Factory::get_driver_types(
								Voip_sip_Model::get_providers_name($provider)
				));
	}
	
	/**
	 * Prints providers fees as JSON
	 * 
	 * @author Jan Dubina
	 * @param integer $provider
	 */
	public function get_voip_providers_fees($provider)
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		$provider_name = Voip_sip_Model::get_providers_name($provider);
		
		$settings = Voip_Settings::factory($provider_name);
		$settings->load_data(Settings::get('voip_settings_' . strtolower($provider_name)));
		
		$fee_type_id = $settings->fee;
		
		$fee_model = new Fee_Model();
		$fees = $fee_model->get_all_fees_by_fee_type_id($fee_type_id);
		
		$return_arr = array();
		
		foreach ($fees as $fee)
			$return_arr[$fee->id] = $fee->name . ' (' . $fee->fee . ' ' . 
										Settings::get ('currency') . ')';
		
		echo json_encode($return_arr);
	}
	
	/**
	 * Prints existing voip numbers info for member as JSON
	 * 
	 * @author Jan Dubina
	 * @param integer $provider
	 */
	public function get_voip_members_existing_numbers_info($member_id, $provider)
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		$voip_sip_model = new Voip_sip_Model();
		$providers = $voip_sip_model->get_members_providers($member_id);
		
		$existing = in_array($provider, $providers);
		$type = null;
		
		if ($existing)
		{
			$type = Voip_Factory::get_voip_type($member_id, $provider);
		}
		
		echo json_encode(array(
								'exists'	=> $existing,
								'type'		=> $type
		));
	}
	
	/**
	 * Returns all fee types except VoIP fees
	 *
	 * @author Jan Dubina
	 */
	public function get_fee_types_wo_voip()
	{
		// access control
		if (!$this->acl_check_view('Enum_types_Controller', 'enum_types'))
			Controller::Error(ACCESS);

		//get all fee types
		$enum_model = new Enum_type_Model();
		$fee_types = $enum_model->get_values(Enum_type_Model::FEE_TYPE_ID);

		//get voip settings for providers and remove voip fees
		foreach (Voip_sip_Model::get_providers() as $p)
		{
			$provider = Voip_sip_Model::get_providers_name($p);
			
			$settings = Voip_Settings::factory($provider);
			
			try
			{
				$settings->load_data(Settings::get('voip_settings_' . strtolower($provider)));
			}
			catch (InvalidArgumentException $e)
			{
				continue;
			}
			
			if (array_key_exists($settings->fee, $fee_types))
				unset($fee_types[$settings->fee]);
		}
		
		echo json_encode($fee_types);
	}
	
	/**
	 * Returns invoicing dates (from and to) for current date and given
	 * invoicing type and period (months)
	 *
	 * @author Jan Dubina
	 * 
	 * @param integer $type 
	 * @param integer $period
	 */
	public function get_invoicing_period($type, $period)
	{
		$dates = date::invoicing_interval_dates($type, $period);
		
		echo json_encode($dates);
	}
	
	/**
	 * Returns files in given file category
	 *
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function get_files_in_category($file_category_id)
	{
		$file_category = new File_category_Model($file_category_id);
		$files = $file_category->get_files_in_category()->as_array();
		
		if (!$this->acl_check_view('Files_Controller', 'files'))
		{
			foreach ($files as $key => $file)
				if (!Files_Controller::file_acl_check_view($file->id))
					unset ($key);
		}
		
		$return_arr = array();
		
		foreach ($files as $file)
			$return_arr[$file->id] = $file->name;
		
		natcasesort($return_arr);
		
		echo json_encode($return_arr);
	}
	
	/**
	 * Callback function for account attribute ID autocomplete
	 * 
	 * @author Michal Kliment
	 */
	public function account_attribute_id()
	{
		$term = $this->input->get('term');

		$account_attribute_model = new Account_attribute_Model();

		$account_attributes = $account_attribute_model->like('id', $term)
				->orderby('id')
				->find_all();
		
		$account_attribute_ids = array();
		
		foreach ($account_attributes as $account_attribute)
		{
			$account_attribute_ids[] = "$account_attribute->id";
		}
		
		echo json_encode($account_attribute_ids);
	}
	
	/**
	 * Returns account attribute data by given ID
	 * 
	 * @author Michal Kliment
	 */
	public function get_account_attribute_by_id()
	{
		$account_attribute_id = (int) $this->input->get('id');
		
		$account_attribute = new Account_attribute_Model($account_attribute_id);
		
		echo json_encode($account_attribute->as_array());
	}
	
	/**
	 * Returns SMS states
	 * 
	 * @author Michal Kliment
	 */
	public function get_sms_states()
	{
		$type = (int) $this->input->get('type');
		
		$states = Sms_message_Model::get_states($type);
		
		$result = array();
		foreach ($states as $id => $name)
		{
			$result[] = array
			(
				'id'	=> $id,
				'name'	=> $name
			);
		}
		
		die(json_encode($result));
	}
	
	/**
	 * Callback function for phone number autocomplete
	 * 
	 * @author Michal Kliment
	 */
	public function phone_number()
	{
		$term = $this->input->get('term');
		
		$contact_model = new Contact_Model();
		
		$contacts = $contact_model
			->where('type', Contact_Model::TYPE_PHONE)
			->like('value', $term)
			->find_all();
		
		$phone_numbers = array();
		foreach ($contacts as $contact)
		{
			$phone_numbers[] = $contact->countries->current()->country_code . $contact->value;
		}
		
		die(json_encode($phone_numbers));
	}
	
	/**
	 * Callback function to print available logins from given name and surname
	 * 
	 * @author Michal Kliment
	 */
	public function get_available_logins()
	{	
		$name = url::title($this->input->get('name'), "");
		$surname = url::title($this->input->get('surname'), "");
		
		$data = array();
		
		for ($i = 0; $i <= max(strlen($name), strlen($surname)); $i++)
		{
			if ($surname != "")
				$data[] = substr($name, 0, $i) . $surname;
			
			if ($name != "")
				$data[] = substr($surname, 0, $i) . $name;
		}
		
		die(json_encode(array_values(array_unique($data))));
	}
	
	/**
	 * Returns sequence number to given sequence ID
	 * 
	 * @author Michal Kliment
	 */
	public function get_sequence_number()
	{
		$data = array();
		
		$sequence_id = (int) $this->input->get('sequence_id');
		
		if ($sequence_id)
		{
			$sequence = new Sequence_Model($sequence_id);

			if ($sequence->id)
			{
				$data[] = $sequence->get_sequence_number();
			}
		}
		
		die(json_encode($data));
	}
	
	/**
	 * Callback function to prints fee names
	 * 
	 * @author Michal Kliment
	 */
	public function fee_name()
	{
		$term = $this->input->get('term');
		
		$fee_names = array();
		
		$fee_model = new Fee_Model();
		
		$fees = $fee_model->like('name', $term)
			->groupby('name')
			->orderby('name')
			->find_all();
		
		foreach ($fees as $fee)
		{
			$fee_names[] = $fee->name;
		}
		
		die(json_encode($fee_names));
	}
	
	/**
	 * Returns main user of owner of phone group
	 * 
	 * @author Michal Kliment
	 */
	public function get_main_user_by_phone_group_id()
	{
		$phone_group_id = (int) $this->input->get('phone_group_id');
		
		$phone_group = new Phone_group_Model($phone_group_id);
	
		$user_id = NULL;
		
		if ($phone_group->id)
		{
			$user_id = $phone_group->member->get_main_user();
		}
		
		$user = new User_Model($user_id);
		
		die(json_encode($user->as_array()));
	}
	
	/**
	 * Returns phone group by user of owner
	 * 
	 * @author Michal Kliment
	 */
	public function get_phone_group_by_user_id()
	{
		$user_id = (int) $this->input->get('user_id');
		
		$user = new User_Model($user_id);
	
		$phone_group_id = NULL;
		
		if ($user->id)
		{
			$phone_group = $user->member->phone_groups->current();
			
			if ($phone_group)
				$phone_group_id = $phone_group->id;
		}
		
		$phone_group = new Phone_group_Model($phone_group_id);
		
		die(json_encode($phone_group->as_array()));
	}
	
	/**
	 * Callback function to prints phone invoice user item by given phone invoice user and column
	 * 
	 * @author Michal Kliment
	 * @param integer $phone_invoice_user_id
	 * @param string $column
	 */
	public function phone_invoice_user_item($phone_invoice_user_id, $column)
	{
		$items = array();
		
		$columns = array
		(
			'number',
			'period',
			'apn',
			'roaming_zone',
			'description'
		);
		
		if (in_array($column, $columns))
		{
			$term = $this->input->get('term');

			$phone_invoice_user_item_model = new Phone_invoice_user_item_Model();

			$phone_invoice_user_items = $phone_invoice_user_item_model
				->where('phone_invoice_user_id', $phone_invoice_user_id)
				->like($column, $term)
				->find_all();
			
			foreach ($phone_invoice_user_items as $phone_invoice_user_item)
			{
				$items[] = $phone_invoice_user_item->$column;
			}
		}
		
		die(json_encode(array_values(array_unique($items))));
	}
}