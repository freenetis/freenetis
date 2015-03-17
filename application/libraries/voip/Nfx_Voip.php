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

require_once APPPATH."libraries/nusoap/nusoap.php";

/**
 * Voip driver for NFX webservice.
 * This class MUST not be initialized directly, use Voip_Factory!
 * 
 * @author Jan Dubina
 * @see Abstract_Voip
 */
class Nfx_Voip extends Abstract_Voip
{
	protected $uri;
	
	public function __construct() 
	{
		parent::__construct();
		
		$settings = Voip_Settings::factory(Voip_sip_Model::NFX_NAME);
		$settings->load_data(Settings::get('voip_settings_nfx'));

		$url = parse_url($settings->uri);

		$this->domain = $settings->domain;
		$this->uri = 'https://' . urlencode($settings->username) . ':' . 
						$settings->password . '@' . $url['host'] . $url['path'];
	}
	
	/**
	 * Returns all available phone numbers
	 *
	 * @param integer $accountid
	 * @return array|false
	 */
	public function get_available_numbers($accountid) 
	{
		$settings = Voip_Settings::factory(Voip_sip_Model::NFX_NAME);
		$settings->load_data(Settings::get('voip_settings_' . 
											strtolower(Voip_sip_Model::NFX_NAME)));
		
		$number_interval = $settings->number_interval;
		
		if (!empty($number_interval))
		{
			$ranges = explode('-', $number_interval);

			$exclude_numbers = explode(';', $settings->number_exclude);

			$existing_numbers = ORM::factory('voip_sip')
									->where('provider', Voip_sip_Model::NFX_TYPE)
									->select_list('name');

			$return_array = array();
			
			for ($i = $ranges[0]; $i <= $ranges[1]; $i++)
			{
				if (!in_array($i, $existing_numbers) && !in_array($i, $exclude_numbers))
					$return_array[$i] = $i;
			}
			
			return $return_array;
		}
		else
		{
			return array();
		}
	}
	
	/**
	 * Creates voip with given parameters
	 *
	 * @param integer $user_id
	 * @param string $number		phone number
	 * @param integer $type			prepaid/postpaid Voip_factory constant
	 * @param integer $fee_id
	 * @param string $from			date from
	 * @param string $to			date to
	 * $param integer $period		invoicing period
	 * 
	 * @return bool
	 */
	public function create_voip($user_id, $number, $type, $fee_id, $from, $to, $period)
	{	
		if (empty($user_id) || empty($number) || empty($type))
			return false;
		
		//get user
		$user = new User_Model($user_id);
		
		$voip_sip_model = new Voip_sip_Model();
		$providers = $voip_sip_model->get_members_providers($user->member_id);
		
		$exists = in_array(Voip_sip_Model::NFX_TYPE, $providers);
		
		if ($type == Voip_Factory::POSTPAID && !$exists &&
				(empty($fee_id) || empty($period) || empty($from) || empty($to)))
			return false;
		
		//create fee if type is postpaid
		if ($type == Voip_Factory::POSTPAID && !$exists)
		{
			$member_fee = new Members_fee_Model();

			$member_fee->fee_id = $fee_id;
			$member_fee->member_id = $user->member->id;
			$member_fee->invoicing_period = $period;
			$member_fee->invoicing_type = Members_fee_Model::TYPE_BACKWARD;
			$member_fee->activation_date = date('Y-m-d', $from);
			$member_fee->deactivation_date = date('Y-m-d', $to);
		}

		$username = text::cs_utf2ascii($user->name . ' ' . $user->surname);
		
		$voip_new = new Voip_sip_Model();
		$voip_new->name = $number;
		$voip_new->user_id = $user->id;
		$voip_new->callerid = $username . ' <' . $number . '>';
		$voip_new->mailbox = $number;
		$voip_new->secret = security::generate_password();
		$voip_new->username = $number;
		$voip_new->provider = Voip_sip_Model::NFX_TYPE;
		
		// get email
		$emails = $user->get_user_emails($user->id);
		$email = '';

		if ($emails && $emails->current())
		{
			$email = $emails->current()->email;
		}

		$voicemail = new Voip_voicemail_user_Model();
		$voicemail->customer_id = $number;
		$voicemail->mailbox = $number;
		$voicemail->password = security::generate_numeric_password(4);
		$voicemail->fullname = $username;
		$voicemail->email = $email;
		
		try
		{
			$voip_new->save_throwable();
			$voicemail->save_throwable();
			
			if ($type == Voip_Factory::POSTPAID && !$exists)
				$member_fee->save_throwable();
		}
		catch (Exception $e)
		{
			$this->error = __('Error - cannot add voip account.');
			return false;
		}
		
		return true;
	}
	
	/**
	 * Changes VoIP password for user
	 *
	 * @param string $number
	 * @param string $password
	 * 
	 * @return bool
	 */
	public function change_password($number, $password)
	{
		$voip = ORM::factory('voip_sip')->where('name', $number)
										->where('provider', Voip_sip_Model::NFX_TYPE)
										->find();

		if (!$voip->id)
			return false;
		
		$voip->secret = $password;
		
		return (bool)$voip->save();
	}
	
	/**
	 * Changes VoIP voicemail email and password for user
	 *
	 * @param string $number
	 * @param bool $active
	 * @param string $email
	 * @param string $password
	 * 
	 * @return bool
	 */
	public function edit_voicemail($number, $active, $email, $password)
	{
		$voip = ORM::factory('voip_sip')->where('name', $number)
										->where('provider', Voip_sip_Model::NFX_TYPE)
										->find();

		if (!$voip->id)
			return false;
		
		$voicemail = ORM::factory('voip_voicemail_user')
						->where('customer_id', $voip->mailbox)->find();
		
		if (!$voicemail->id)
			return false;
		
		$voicemail->active = $active;
		
		if (!empty($password))
			$voicemail->password = $password;
		
		if (!empty($email))
			$voicemail->email = $email;
		
		return (bool)$voicemail->save();
	}
	
	/**
	 * Changes voice forwarding for given number
	 *
	 * @param string $number
	 * @param integer $type_permanent
	 * @param integer $type_unreachable
	 * @param integer $type_busy
	 * @param string $num_permanent
	 * @param string $num_unreachable
	 * @param string $num_busy
	 * @param integer $delay
	 * 
	 * @return bool
	 */
	public function change_voice_forwarding($number, $type_permanent, 
												$type_unreachable, $type_busy, 
												$num_permanent, $num_unreachable, 
												$num_busy, $delay)
	{
		$this->error = __('This method is not supported by provider.');
		return false;
	}
	
	/**
	 * Recharge credit on given VoIP account
	 *
	 * @param integer $account_id
	 * @param double $amount
	 * 
	 * @return bool
	 */
	public function recharge_credit($account_id, $amount)
	{
		//automatic synchronization by asterisk manager
		return true;
	}
	
	/**
	 * Gets account
	 *
	 * @param integer $accountid
	 * @return mixed				false on error, data otherwise
	 */
	public function get_account($accountid) 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$method = 'get_account';
		$params = array('c-gensym3' => array('billingid' => $accountid));

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;

		$account = $result['data'];
		
		if (!empty($account['first_name']) && !empty($account['last_name']))
			$name = $account['first_name'] . ' ' . $account['last_name'];
		else
			$name = !empty($account['last_name']) ? $account['last_name'] :
													$account['first_name'];
		
		return array(
						'name' => $name,
						'street' => $account['street'],
						'town' => $account['city'],
						'zip_code' => $account['zip'],
						'email' => $account['email'],
						'phone' => $account['phone'],
						'organization_identifier' => $account['company_id'],
						'vat_organization_identifier' => $account['tax_id'],
						'note' => $account['descr'],
						'valid_from' => $account['valid_from'],
						'valid_to' => $account['valid_to'],
						'state' => $account['state'],
						'type' => $account['type'],
						'passwd' => $account['passwd'],
						'balance' => $account['ballance'],
						'limit' => $account['limit'],
						'currency' => $account['currency'],
		);
	}

	/**
	 * Gets calls from account in given date interval
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured			changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public function get_account_calls($accountid, $from, $to, $structured = false) 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;

		if ($to > date('Y-m-d'))
			$to = date('Y-m-d');
		
		$ts_from = strtotime($from);
		$ts_to = strtotime($to);

		$method = 'get_account_calls';
		$params = array('c-gensym3' => array(	
												'billingid' => $accountid, 
												'from' => $ts_from,
												'to' => $ts_to
											)
			);

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;
		
		$calls = $this->process_list_of_calls($result['data'], $structured);

		if ($structured)
		{
			$numbers = $this->get_account_numbers($accountid);

			foreach ($numbers as $number)
				if (!isset($calls[$number]))
					$calls[$number] = array();
		}
		
		return $calls;
	}

	/**
	 * Gets subscribers calls in given date interval
	 *
	 * @param integer $number
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public function get_subscriber_calls($number, $from, $to, $structured = false) 
	{
		$voip_sip = ORM::factory('voip_sip')->where('name', strval($number))->find();
		
		if (!$voip_sip->id)
			return false;
		
		$user = new User_Model($voip_sip->user_id);
		$billingid = $user->member_id;
		
		$number = '+' . $this->default_country_code . $number;
		
		$calls = $this->get_account_calls($billingid, $from, $to, true);
		$subcalls = $calls[$number];
		
		if ($structured)	
			return array($number => $subcalls);
		
		return $subcalls;
	}

	/**
	 * Gets partners calls in given date interval
	 *
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public function get_partner_calls($from, $to, $structured = false) 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		if ($to > date('Y-m-d'))
			$to = date('Y-m-d');
		
		$ts_from = strtotime($from);
		$ts_to = strtotime($to);
		
		$method = 'get_partner_calls';
		$params = array('c-gensym5' => array(	
												'from' => $ts_from,
												'to' => $ts_to
											)
			);

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;
		
		$calls = $this->process_list_of_calls($result['data'], $structured);
		
		return $calls;
	}
	
	/**
	 * Gets price of simulated one minute long call
	 *
	 * @param type $caller_number	Number to call from
	 * @param type $number			Number to call to
	 * @return mixed				Array with price and details on success
	 *								FALSE otherwise
	 */
	public function get_price_of_minute_call($caller_number, $number) 
	{
		$duration = 60;
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$method = 'simulate_call';
		$params = array('c-gensym5' => array(	
												'callee' => strval($number),
												'caller' => strval($caller_number),
												'length' => $duration
											)
			);

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);
		
		if (isset($result['data']) && isset($result['status']))
		{
			if ($this->has_error($result))
				return false;

			$data = $result['data'];

			if (!isset($data['calls']) || $data['descr'] != 'OK')
				return false;

			$return_array = array();

			foreach ($data['calls'] as $call) {
				$return_array[] = array(
										'time_spec' => 'PUSCP SN 0:00-24:00',
										'duration_min'	=> null,
										'duration_step' => null,
										'price' => round($call['rate_sum'], 2)
				);
			}

			return $return_array;
		}
		
		return array(
						array(
								'time_spec' => 'PUSCP SN 0:00-24:00',
								'duration_min'	=> null,
								'duration_step' => null,
								'price' => 0
						)
			);
	}

	/**
	 * Returns all numbers for given account
	 *
	 * @param integer $accountid
	 * @return mixed				false on error, data otherwise
	 */
	public function get_account_numbers($accountid)
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$method = 'get_account';
		$params = array('c-gensym3' => array('billingid' => $accountid));

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;
		
		$return_arr = array();

		foreach ($result['data']['subscribers'] as $number) {
			$return_arr[] = '+' . $number['cid'];
		}
		
		return $return_arr;
	}
	
	/**
	 * Gets account cost in given interval.
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @return mixed				false on error, data otherwise
	 */
	public function get_account_cost($accountid, $from, $to)
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$ts_from = strtotime($from);
		$ts_to = strtotime($to);
		
		$method = 'get_account_cost';
		$params = array('c-gensym3' => array(
												'billingid' => $accountid,
												'from' => $ts_from,
												'to' => $ts_to
											)
			);

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;
		
		$data = $result['data'];
		
		if (!isset($data['rate']))
			return false;
		
		$cost = 0;
		
		foreach ($data['rate'] as $rate)
			$cost += $rate['value'];
		
		return round($cost, 2);
	}
	
	/**
	 * Gets error from webservice
	 *
	 * @return string
	 */
	public function get_error() {
		return $this->error;
	}

	/**
	 * Tests connection to webservice
	 *
	 * @return bool
	 */
	public function test_conn() 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;

		$method = 'get_account';
		$params = array('c-gensym3' => array('billingid' => 1));

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		return isset($result['status']);
	}
	
	/**
	 * Gets details for given number
	 *
	 * @param string $number
	 * @return array|false
	 */
	public function get_number_detail($number)
	{
		$voip = ORM::factory('voip_sip')->where('name', $number)->find();
		
		if (!$voip->id)
			return false;

		//get settings
		$settings = Voip_Settings::factory(Voip_sip_Model::get_providers_name($voip->provider));
		$settings->load_data(Settings::get('voip_settings_nfx'));
		
		//get voip type
		$members_fee_model = new Members_fee_Model();
		$fees = $members_fee_model->get_active_fees_to_invoice_todo(array($settings->fee));
		
		if ($fees->count() != 0)
			$type = 'postpaid';
		else
			$type = 'prepaid';
		
		//get voicemail
		$voicemail = ORM::factory('voip_voicemail_user')->where('customer_id', $number)->find();
		
		if (!$voicemail->id)
			return false;
		
		//get data from webservice
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$method = 'get_account';
		$params = array('c-gensym3' => array('billingid' => $voip->user->member_id));

		$result = $client->call($method, $params, $this->domain, $this->domain . $method);

		if ($this->has_error($result))
			return false;
		
		$ndetails = null;
		$data = $result['data'];

		foreach ($data['subscribers'] as $sub)
		{
			if ($sub['cid'] == ($this->default_country_code . $number))
			{
				$ndetails = $sub;
				break;
			}
		}
		
		if (empty($ndetails))
			return false;
		
		return array (
						'number'			=> $number,
						'state'				=> 'active',
						'type'				=> $type,
						'protocol'			=> 'SIP',
						'valid_from'		=> $ndetails['valid_from'],
						'valid_to'			=> $ndetails['valid_to'],
						'password'			=> $voip->secret,
						'voicemail_status'	=> $voicemail->active,
						'voicemail_email'	=> $voicemail->email, 
						'voicemail_pwd'		=> $voicemail->password,
						'sip_server'		=> $settings->sip_server,
						'status'			=> ($voip->regseconds == 0 ? 'unknown' : 'ok'),
						'ip_address'		=> $voip->ipaddr,
						'port'				=> $voip->port,
						'reg_seconds'		=> $voip->regseconds,
						'limit'				=> $ndetails['limit'],
						'clip_data'			=> $voip->callerid
		);
	}
	
	/**
	 * Returns correctly set up nusoap_client object.
	 *
	 * @return nusoap_client
	 */
	private function get_soap_client() 
	{
		$client = new nusoap_client($this->uri);
		
		$err = $client->getError();
		
		if ($err) 
		{
			$this->error = $err;
			return false;
		}
		
		return $client;
	}
	
	/**
	 * Transforms input array to unified array.
	 *
	 * @param mixed $calls
	 * @param boolean $structured
	 * @return mixed
	 */
	private function process_list_of_calls($calls, $structured = false)
	{
		$return_array = array();

		if (!isset($calls['calls']))
			return $return_array;
		
		foreach ($calls['calls'] as $call)
		{
			if ($call['type'] == 'originating')
			{
				$number = $this->number_to_array($call['caller']);
				$account_number = $number['number'];
				$number = $this->number_to_array($call['callee']);
				$partner_number = $number['number'];
			}
			else
			{
				$number = $this->number_to_array($call['callee']);
				$account_number = $number['number'];
				$number = $this->number_to_array($call['caller']);
				$partner_number = $number['number'];
			}
			
			$duration = strtotime($call['end_date']) - strtotime($call['start_date']);
			
			if ($structured && !isset($return_array[$account_number]))
				$return_array[$account_number] = array();
			
			if ($call['type'] == 'originating')
				if ($duration == 0)
					$status = self::STATUS_NO_ANSWER;
				else 
					$status = self::STATUS_ANSWERED;
			else
				if ($duration == 0)
					$status = self::STATUS_NOT_ACCEPTED;
				else 
					$status = self::STATUS_ACCEPTED;
			
			if ($structured)
			{
				$c = new stdClass();
				$c->outgoing = $call['type'] == 'originating' ? 1 : 0;
				$c->partner_number = $partner_number;
				$c->datetime = $call['start_date'];
				$c->duration = $duration;
				$c->price = $call['rate_sum'];
				$c->status = $status;
				$c->realized = $duration != 0 ? 1 : 0;
				$c->desc = '';
				
				$return_array[$account_number][] = $c;
			}
			else 
			{
				$c = new stdClass();
				$c->outgoing = $call['type'] == 'originating' ? 1 : 0;
				$c->number = $account_number;
				$c->partner_number = $partner_number;
				$c->datetime = $call['start_date'];
				$c->duration = $duration;
				$c->price = $call['rate_sum'];
				$c->status = $status;
				$c->realized = $duration != 0 ? 1 : 0;
				$c->desc = '';
				
				$return_array[] = $c;
			}
		}

		return $return_array;
	}
	
	/**
	 * Converts string of a number to array.
	 *
	 * @param string $number
	 * @return mixed
	 */
	private function number_to_array($number)
	{
		$array = preg_split("/[\/@|\:]+/", $number);

		return array(
						'number' => '+' . $array[1],
						'domain' => $array[2]
		);
	}
	
	/**
	 * Formats phone number.
	 *
	 * @param string $number
	 * @return string
	 */
	private function format_number($number, $prefix = '+')
	{
		//remove prefix
		if (substr($number, 0, 2) === "00")
			return $prefix . substr($number, 2);
		
		if (substr($number, 0, 1) === "+")
			return $number;
		
		return $prefix . $this->default_country_code . $number;
	}
	
	/**
	 * Checks if there are any errors on webservice side.
	 *
	 * @param array $response
	 * @return boolean
	 */
	private function has_error($response)
	{
		if ($response['status'] == 1)
		{
			$this->error = null;
			return false;
		}
		
		$error_msg = '';
			
		foreach ($response['error'] as $error)
			$error_msg .= $error . ' ';

		$this->error = $error_msg;
		return true;
	}
	
	/**
	 * Checks the status of given phone number
	 *
	 * @param string $number
	 * @return bool
	 */
	public function is_number_active($number)
	{
		$voip = ORM::factory('voip_sip')->where('name', $number)->find();
		
		if (!$voip && !$voip->id)
			return false;
		
		return ($voip->regseconds == 0) ? false : true;
	}
	
	/**
	 * Change account limit
	 *
	 * @param string $accountid
	 * @param integer $limit
	 * @return bool
	 */
	public function change_account_limit($accountid, $limit)
	{
		$member = new Member_Model($accountid);
		
		if (!$member || !$member->id)
			return false;
		
		$member->voip_billing_limit = $limit;
		
		return $member->save();
	}
}
?>
