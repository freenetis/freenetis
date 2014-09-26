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
 * Abstract Voip library. This class contains all function that are available
 * for each webservice.
 * 
 * A driver may be created using Voip_Factory. 
 * 
 * @author Jan Dubina
 */
abstract class Abstract_Voip
{
	//variables
	protected $domain;
	protected $username;
	protected $password;
	protected $error;
	protected $default_country_code;
	
	//constants for call statuses
	const STATUS_ACCEPTED = 'accepted';
	const STATUS_MISSED = 'missed';
	const STATUS_NOT_ACCEPTED = 'not accepted';
	const STATUS_NO_ANSWER = 'no answer';
	const STATUS_OCCUPIED = 'occupied';
	const STATUS_ANSWERED = 'answered';
	const STATUS_SMS_NOT_DELIVERED = 'sms paid - not delivered';
	const STATUS_CONNECTION_CONFIRMATION = 'waiting for connection confirmation';
	const STATUS_RECEIVED_SMS = 'sms free of charge - received';
	const STATUS_UNKNOWN = 'unknown status';
	
	
	public function __construct() 
	{
		$default_country = new Country_Model(Settings::get('default_country'));
		$this->default_country_code = $default_country->country_code;
	}
	
	/**
	 * Returns all available phone numbers
	 *
	 * @param integer $accountid
	 * @return array
	 */
	public abstract function get_available_numbers($accountid);
	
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
	public abstract function create_voip($user_id, $number,	$type, $fee_id, 
											$from, $to,	$period);
	
	/**
	 * Changes VoIP password for user
	 *
	 * @param string $number
	 * @param string $password
	 * 
	 * @return bool
	 */
	public abstract function change_password($number, $password);
	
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
	public abstract function edit_voicemail($number, $active, $email, $password);
	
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
	public abstract function change_voice_forwarding($number, $type_permanent, 
												$type_unreachable, $type_busy, 
												$num_permanent, $num_unreachable, 
												$num_busy, $delay);
	
	/**
	 * Recharge credit on given VoIP account
	 *
	 * @param integer $account_id
	 * @param double $amount
	 * 
	 * @return bool
	 */
	public abstract function recharge_credit($account_id, $amount);
	
	/**
	 * Tests connection to webservice
	 *
	 * @return bool
	 */
	public abstract function test_conn();

	/**
	 * Gets account
	 *
	 * @param integer $accountid
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_account($accountid);

	/**
	 * Gets calls from acount in given date interval
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_account_calls($accountid, $from, $to, $structured = false);


	/**
	 * Gets subscribers calls in given date interval
	 *
	 * @param integer $number
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_subscriber_calls($number, $from, $to, $structured = false);

	/**
	 * Gets partners calls in given date interval
	 *
	 * @param string $from
	 * @param string $to
	 * @param boolean $structured	changes formating of returned array
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_partner_calls($from, $to, $structured = false);
	
	/**
	 * Gets price of simulated one minute long call
	 *
	 * @param type $caller_number	Number to call from
	 * @param type $number			Number to call to
	 * @return mixed				Array with price and details on success
	 *								FALSE otherwise
	 */
	public abstract function get_price_of_minute_call($caller_number, $number);
	
	/**
	 * Gets account cost in given interval.
	 *
	 * @param integer $accountid
	 * @param string $from
	 * @param string $to
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_account_cost($accountid, $from, $to);
	
	/**
	 * Gets all numbers for given account
	 *
	 * @param integer $accountid
	 * @return mixed				false on error, data otherwise
	 */
	public abstract function get_account_numbers($accountid);
	
	/**
	 * Gets error from webservice
	 *
	 * @return string
	 */
	public abstract function get_error();
	
	/**
	 * Gets details for given number
	 *
	 * @param string $number
	 * @return array|false
	 */
	public abstract function get_number_detail($number);
	
	/**
	 * Checks the status of given phone number
	 *
	 * @param string $number
	 * @return bool
	 */
	public abstract function is_number_active($number);
	
	/**
	 * Change account limit
	 *
	 * @param string $accountid
	 * @param integer $limit
	 * @return bool
	 */
	public abstract function change_account_limit($accountid, $limit);
}
