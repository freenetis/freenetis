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
 * Customer authentication model
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $customer_id
 * @property integer $sms_message_id
 * @property string $context
 * @property string $phone
 * @property string $token
 * @property integer $state
 * @property string $code
 * @property string $edit_date
 * @property string $create_date
 * @property string $expire_date
 * 
 * @property Customer_Model $customer
 * @property Sms_message_Model $sms_message
 */
class Customer_authentication_Model extends ORM
{
	protected $has_one = array
	(
		'customer',
		'sms_message'
	);
	
	/**
	 * Authentication states
	 */
	const STATE_NEW = 0;
	const STATE_AUTHENTICATED = 1;
	const STATE_EXPIRED = 2;

	/**
	 * Enum states
	 */
	private static $enum_states = array
	(
		self::STATE_NEW => 'New',
		self::STATE_AUTHENTICATED => 'Authenticated',
		self::STATE_EXPIRED => 'Expired'
	);

	/**
	 * Returns all states
	 * 
	 * @return array
	 */
	public static function get_all_states()
	{
		return array_map('__', self::$enum_states);
	}

	/**
	 * Returns enum state
	 * 
	 * @param $state_id
	 * 
	 * @return string
	 */
	public function get_state($state_id = NULL)
	{
		if($state_id === NULL && $this->state)
		{
			$state_id = $this->state;
		}

		if($state_id === NULL || !array_key_exists($state_id, self::$enum_states))
		{
			return NULL;
		}

		return __(self::$enum_states[$state_id]);
	}

	/**
	 * Returns authentication detail by token
	 * 
	 * @param string $token
	 * 
	 * @return Customer_authentication_Model|null
	 */
	public function get_by_token($token)
	{
		$data = $this->where('token', $token)->find();
		return new Customer_authentication_Model($data->id);
	}

	/**
	 * Check, if token is validated
	 * 
	 * @param string $token
	 * 
	 * @return boolean
	 */
	public static function check_by_token($token)
	{
		if(!$token)
		{
			return false;
		}

		$model = new Customer_authentication_Model();
		$data = $model->where('token', $token)->find();
		return $data->state === self::STATE_AUTHENTICATED;
	}

}
