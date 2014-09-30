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
 * Voip driver for Ipex webservice.
 * This class MUST not be initialized directly, use Voip_Factory!
 * 
 * @author Jan Dubina
 * @see Abstract_Voip
 */
class Ipex_Voip extends Abstract_Voip
{
	public function __construct() 
	{
		parent::__construct();
		
		$settings = Voip_Settings::factory(Voip_sip_Model::IPEX_NAME);
		$settings->load_data(Settings::get('voip_settings_ipex'));
		
		$this->domain = $settings->domain;
		$this->username = $settings->username;
		$this->password = $settings->password;
	}
	
	/**
	 * Returns all available phone numbers
	 *
	 * @param integer $accountid
	 * @return array|false
	 */
	public function get_available_numbers($accountid) 
	{
		//get existing numbers from database
		$existing_numbers = ORM::factory('voip_sip')
								->where('provider', Voip_sip_Model::IPEX_TYPE)
								->select_list('name');

		//get numbers from voip exchange
		$voip_numbers = $this->get_account_numbers($accountid);
		
		if (!$voip_numbers)
			return false;

		foreach ($voip_numbers as &$number)
		{
			$number = phone::get_phone_number($number);
		}
		
		$return_array = array();

		foreach (array_diff($voip_numbers, $existing_numbers) as $n)
			$return_array[$n] = $n;

		return $return_array;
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
		if ($type != Voip_Factory::POSTPAID)
			return false;
		
		//get user
		$user = new User_Model($user_id);
		
		$voip_sip_model = new Voip_sip_Model();
		$providers = $voip_sip_model->get_members_providers($user->member_id);
		
		$exists = in_array(Voip_sip_Model::IPEX_TYPE, $providers);
		
		if ($exists)
			if (Voip_Factory::get_voip_type($user->member_id, Voip_sip_Model::IPEX_TYPE) != $type)
				return false;
		
		if (empty($user_id) || empty($number) || !$exists && (empty($fee_id) || 
				empty($period) || empty($from) || empty($to)))
			return false;
		
		if (!$exists)
		{
			//create fee
			$member_fee = new Members_fee_Model();

			$member_fee->fee_id = $fee_id;
			$member_fee->member_id = $user->member_id;
			$member_fee->invoicing_period = $period;
			$member_fee->invoicing_type = Members_fee_Model::TYPE_BACKWARD;
			$member_fee->activation_date = date('Y-m-d', $from);
			$member_fee->deactivation_date = date('Y-m-d', $to);
		}

		$voip_new = new Voip_sip_Model();
		$voip_new->name = $number;
		$voip_new->user_id = $user_id;
		$voip_new->username = $number;
		$voip_new->provider = Voip_sip_Model::IPEX_TYPE;
		
		if ($exists)
			return (bool)$voip_new->save ();
		else
		{
			try
			{
				$member_fee->save_throwable();
				$voip_new->save_throwable();
			}
			catch (Exception $e)
			{
				$this->error = __('Error - cannot add voip account.');
				return false;
			}

			return true;
		}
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
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$filter = array('cislo' => $number, 'heslo' => $password);
		
		try {
			$response = $client->VoipexCisloUlozTechParametry($filter);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		return true;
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
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$filter = array('cislo' => $number, 'voiceEmail' => $email);
		
		try {
			$response = $client->VoipexCisloUlozTechParametry($filter);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		return true;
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
	public function change_voice_forwarding($number = null, $type_permanent = null, 
						$type_unreachable = null, $type_busy = null, 
						$num_permanent = null, $num_unreachable = null, 
						$num_busy = null, $delay = null)
	{
		
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$settings = new stdClass();
		
		//permanent forwarding
		if (!empty($type_permanent))
		{
			if ($type_permanent == Voip_sip_Model::FWD_OFF)
				$settings->typPermanent = 'off';
			elseif ($type_permanent == Voip_sip_Model::FWD_VOICEMAIL)
				$settings->typPermanent = 'voicemail';
			elseif ($type_permanent == Voip_sip_Model::FWD_PHONE_NUMBER &&
						!empty($num_permanent))
			{
				$settings->typPermanent = 'phonenumber';
				$settings->numPermanent = $num_permanent;
			}
		}
		
		//forwarding if the phone number is unreachable for given time (set delaySeconds)
		if (!empty($type_unreachable))
		{
			if ($type_unreachable == Voip_sip_Model::FWD_OFF)
				$settings->typUnreachable = 'off';
			elseif ($type_unreachable == Voip_sip_Model::FWD_VOICEMAIL)
				$settings->typUnreachable = 'voicemail';
			elseif ($type_unreachable == Voip_sip_Model::FWD_PHONE_NUMBER &&
					!empty($num_unreachable))
			{
				$settings->typUnreachable = 'phonenumber';
				$settings->numUnreachable = $num_unreachable;
			}
		}
		
		//set delay
		if (!is_null($delay) && is_numeric($delay))
			$settings->delaySeconds = $delay;
		
		//forwarding if the phone number is busy
		if (!empty($type_busy))
		{
			if ($type_busy == Voip_sip_Model::FWD_OFF)
				$settings->typBusy = 'off';
			elseif ($type_busy == Voip_sip_Model::FWD_VOICEMAIL)
				$settings->typBusy = 'voicemail';
			elseif ($type_busy == Voip_sip_Model::FWD_PHONE_NUMBER &&
					!empty($num_busy))
			{
				$settings->typBusy = 'phonenumber';
				$settings->numBusy = $num_busy;
			}
		}
		
		try {
			$response = $client->VoipexCisloUlozTechParametry(
												array(
													'cislo' => $number, 
													'voiceForwardExt' => $settings)
					);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		return true;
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
		$this->error = __('This method is not supported by provider.');
		return false;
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
		
		$filter = array('externiId' => $accountid);
		
		try {
			$response = $client->VoipexZakazniciList($filter, null, null, 1);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		if (!isset($response['zakaznici'][0]))
			return array();
		
		$account = arr::from_object ($response['zakaznici'][0]);
		
		if (strpos($account['kontakt'], '@') === false)
		{
			$phone = $account['kontakt'];
			$email = null;
		}
		else
		{
			$phone = null;
			$email = $account['kontakt'];
		}
		
		return array(
						'name' => $account['firma'],
						'street' => $account['ulice'],
						'town' => $account['mesto'],
						'zip_code' => $account['psc'],
						'email' =>  $email,
						'phone' => $phone,
						'organization_identifier' => $account['ico'],
						'vat_organization_identifier' => null,
						'note' => $account['poznamka'],
						'type' => $account['typPlaceni']
		);
	}

	/**
	 * Gets calls from account in given date interval
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public function get_account_calls($accountid, $from, $to, $structured = false) 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$filter = array('zakaznikExterniId' => $accountid);
		
		try {
			$response = $client->VoipexVypisHovoru($filter, $from, $to, 14);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$calls = $this->process_list_of_calls($response['vypis'], $structured);
		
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
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$filter = array('cislo' => $number);
		
		try {
			$response = $client->VoipexVypisHovoru($filter, $from, $to, 14);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$return_arr = $this->process_list_of_calls($response['vypis'], $structured);
		
		if ($structured && empty($return_arr))	
			return array ('+' . $this->default_country_code . $number => array());
		
		return $return_arr;
	}

	/**
	 * Gets partners calls in given date interval
	 *
	 * @param string $from
	 * @param string $to
	 * @return mixed				false on error, data otherwise
	 */
	public function get_partner_calls($from, $to, $structured = false) 
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		try {
			$response = $client->VoipexVypisHovoru(array(), $from, $to, 14);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$calls = $this->process_list_of_calls($response['vypis'], $structured);
		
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
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		try {
			$response = $client->VoipexCisloDetail($caller_number);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;

		$price_list_id = $response['cislo']->cenikId;

		try {
			$response = $client->VoipexOcenitHovor($number, $price_list_id);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$prices = $response['ceny'];
		$return_arr = array();
		
		foreach ($prices as $price)
		{
			$return_arr[] = array(
									'time_spec'		=> $price->timespec,
									'duration_min'	=> $price->delka_min,
									'duration_step' => $price->delka_krok,
									'price'			=> $price->cena / 100
			);
		}
		
		return $return_arr;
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
		
		$filter = array('zakaznikExterniId' => $accountid);
		
		try {
			$response = $client->VoipexCislaList($filter);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$array = array();
		
		foreach ($response['cisla'] as $number) 
		{
			$n = $number->cislo;
			
			if (strpos($n, '+') === false)
				$n = '+' . $this->default_country_code . $n;
			
			$array[] = $n;
		}
		
		return $array;
	}
	
	/**
	 * Gets account cost in given interval.
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @return mixed				false on error, double otherwise
	 */
	public function get_account_cost($accountid, $from, $to)
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		$filter = array('zakaznikExterniId' => $accountid);
		
		try {
			$response = $client->VoipexVypisHovoru($filter, $from, $to, 4);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		if (empty($response['vypis']))
			return 0;
		
		$lines = explode("\n", $response['vypis']);
		$price = 0;

		foreach ($lines as $line)
		{
			$tmp = str_getcsv($line, ';');
			$price += $tmp[9];
		}

		return $price/100;
	}
	
	/**
	 * Gets details for given number
	 *
	 * @param string $number
	 * @return array|false
	 */
	public function get_number_detail($number)
	{
		$client = $this->get_soap_client();
		
		if (!$client)
			return false;
		
		try {
			$response = $client->VoipexCisloDetail($number);
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;
		
		$details = $response['cislo'];
		
		return array (
						'number'			=> $details->cislo,
						'state'				=> ($details->stav == 'Aktivni' ? 'active' : 'inactive'),
						'type'				=> $details->typPlaceni,
						'protocol'			=> $details->protokol,
						'valid_from'		=> $details->zrizeno,
						'password'			=> $details->heslo,
						'voicemail_status'	=> (empty($details->voiceEmail) ? 0 : 1),
						'voicemail_email'	=> $details->voiceEmail, 
						'codec'				=> $details->kodek,
						'sip_server'		=> $details->ustrednaHostname,
						'status'			=> $details->diagnostika->status,
						'ping'				=> (isset($details->diagnostika->ping) ? 
											$details->diagnostika->ping : 0),
						'voice_fwd'			=> $details->voiceForward,
						'voice_fwd_ext'		=> array(
											'type_permanent' => $this->get_fwd_type($details->voiceForwardExt->typPermanent),				
											'num_permanent'	=> ($details->voiceForwardExt->typPermanent == 'phonenumber' ?
																$details->voiceForwardExt->numPermanent : null),
											'type_unreachable' => $this->get_fwd_type($details->voiceForwardExt->typUnreachable),				
											'num_unreachable'	=> ($details->voiceForwardExt->typUnreachable == 'phonenumber' ?
																$details->voiceForwardExt->numUnreachable : null),
											'type_busy' => $this->get_fwd_type($details->voiceForwardExt->typBusy),				
											'num_busy'	=> ($details->voiceForwardExt->typBusy == 'phonenumber' ?
																$details->voiceForwardExt->numBusy : null),
											'delay'			=> $details->voiceForwardExt->delaySeconds,
						),
						'limit_int'			=> $details->limitZahranici
		);
	}
	
	/**
	 * Gets error from webservice
	 *
	 * @return string
	 */
	public function get_error() 
	{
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
		
		try {
			$response = $client->VoipexUstrednyList();
		} 
		catch (Exception $e) {
			$this->error = $e->getMessage();
			return false;
		}
		
		if ($this->has_error($response))
			return false;

		return true;
	}
	
	/**
	 * Returns correctly set up SoapClient object.
	 *
	 * @return SoapClient
	 */
	private function get_soap_client() 
	{
		try
		{
			$client = new SoapClient($this->domain, array(
															'encoding' => 'UTF-8',
															'login' => $this->username,
															'password' => $this->password,
			));
		}
		catch (Exception $e)
		{
			$this->error = $e->getMessage();
			$client = false;
		}

		return $client;
	}
	
	/**
	 * Checks if response has any errors.
	 *
	 * @return bool
	 */
	private function has_error($response) 
	{
		if ($response['result'] == 0)
		{
			$this->error = null;
			return false;
		}
		
		$this->error = $response['result_text'];
		return true;
	}
	
	/**
	 * Transforms list of calls from csv to array.
	 *
	 * @param string $csv
	 * @param boolean $structured
	 * @return mixed
	 */
	private function process_list_of_calls($csv, $structured = false)
	{
		if (empty($csv))
			return array();
		
		$lines = explode("\n", $csv);
		$calls = array();

		foreach ($lines as $line)
			$calls[] = str_getcsv($line, ';');

		$return_array = array();

		foreach ($calls as $call)
		{
			if (!empty($call[1]) && $call[1] != 'aktivace')
			{
				$number = '+' . $this->default_country_code . $call[0];
				
				$partner_number = $call[1];
				
				if ($partner_number != 'Anonymní' && strpos($partner_number, '+') !== 0)
					$partner_number = '+' . $this->default_country_code . $partner_number;
				
				if ($structured)
				{
					if (!isset($return_array[$number]))
						$return_array[$number] = array();

					$c = new stdClass();
					$c->outgoing = $call[4] == 'Y' ? 1 : 0;
					$c->partner_number = $partner_number;
					$c->datetime = $call[3];
					$c->duration = $call[8];
					$c->price = $call[9] / 100;
					$c->status = $this->translate_status($call[6]);
					$c->realized = $call[5] == 'Y' ? 1 : 0;
					$c->desc = $call[2];
					
					$return_array[$number][] = $c;
				}
				else
				{
					$c = new stdClass();
					$c->outgoing = $call[4] == 'Y' ? 1 : 0;
					$c->number = $number;
					$c->partner_number = $partner_number;
					$c->datetime = $call[3];
					$c->duration = $call[8];
					$c->price = $call[9] / 100;
					$c->status = $this->translate_status($call[6]);
					$c->realized = $call[5] == 'Y' ? 1 : 0;
					$c->desc = $call[2];
					
					$return_array[] = $c;
				}
			}
		}

		return $return_array;
	}
	
	/**
	 * Translates received status to english.
	 *
	 * @param string $csv
	 * @return mixed
	 */
	private function translate_status($status)
	{
		switch ($status) {
			case 'Přijato';
				return self::STATUS_ACCEPTED;
			case 'Zmeškáno';
				return self::STATUS_MISSED;
			case 'Nepřijato';
				return self::STATUS_NOT_ACCEPTED;
			case 'Bez odpovědi';
				return self::STATUS_NO_ANSWER;
			case 'Obsazeno';
				return self::STATUS_OCCUPIED;
			case 'Zodpovězeno';
				return self::STATUS_ANSWERED;
			case 'SMS placena nedoručená';
				return self::STATUS_SMS_NOT_DELIVERED;
			case 'Čekám na potvrzení spojení';
				return self::STATUS_CONNECTION_CONFIRMATION;
			case 'SMS příchozí zdarma';
				return self::STATUS_RECEIVED_SMS;
			default:
				return self::STATUS_UNKNOWN;
		}
	}
	
	/**
	 * Translates voice forwarding type to constant (see Voip_sip_Model).
	 *
	 * @param string $type
	 * @return mixed
	 */
	private function get_fwd_type($type)
	{
		switch ($type) {
			case 'off';
				return Voip_sip_Model::FWD_OFF;
			case 'voicemail';
				return Voip_sip_Model::FWD_VOICEMAIL;
			case 'phonenumber';
				return Voip_sip_Model::FWD_PHONE_NUMBER;
			default:
				return '';
		}
	}
	
	/**
	 * Checks the status of given phone number
	 *
	 * @param string $number
	 * @return bool
	 */
	public function is_number_active($number)
	{
		$ndetails = $this->get_number_detail($number);
		
		if ($ndetails === false || $ndetails['status'] !== 'ok')
			return false;
		
		return true;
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
		$this->error = __('This method is not supported by provider.');
		return false;
	}
}
?>
