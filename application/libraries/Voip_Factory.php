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

define("VOIP_CLASS_PATH", APPPATH . 'libraries/voip/');

require_once VOIP_CLASS_PATH . 'Abstract_Voip.php';

/**
 * Factory for Voip services.
 * 
 * @author Jan Dubina
 */
class Voip_Factory
{	
	/*
	 *  types
	 */
	const PREPAID = 1;
	const POSTPAID = 2;
	
	// state of driver (these are used in database table config)
	const DRIVER_INACTIVE = 1;
	const DRIVER_ACTIVE = 2;
	
	/**
	 * List of available drivers.
	 * Key contains name of driver.
	 *
	 * @var array
	 */
	public static $DRIVERS = array
	(
		Voip_sip_Model::NFX_NAME					=> array
		(
						'class'						=> 'Nfx_Voip',
						'types'						=> array(self::PREPAID, self::POSTPAID),
						'voicemail_deactivation'	=> true,
						'voicemail_pwd'				=> true,
						'db_sync'					=> true,
						'voice_fwd'					=> false,
						'account_limit'				=> true
		),
		Voip_sip_Model::IPEX_NAME					=> array
		(
						'class'						=> 'Ipex_Voip',
						'types'						=> array(self::POSTPAID),
						'voicemail_deactivation'	=> false,
						'voicemail_pwd'				=> false,
						'db_sync'					=> false,
						'voice_fwd'					=> true,
						'account_limit'				=> false
		)
	);
	
	/**
	 * Returns all drivers
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_drivers()
	{
		return self::$DRIVERS;
	}
	
	/**
	 * Returns all active drivers
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_active_drivers()
	{
		$available_drivers = self::get_drivers();
		
		$active_drivers = array();
		foreach ($available_drivers as $driver_name => $driver)
		{
			if (Settings::get('sms_driver_state' . strtolower($driver_name)) == self::DRIVER_ACTIVE)
				$active_drivers[$driver_name] = $driver;
		}
		
		return $active_drivers;
	}
	
	/**
	 * Checks if driver has prepaid type
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function is_prepaid($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['types']) ||
				!is_array(self::$DRIVERS[$driver]['types']))
			return false;
		
		return in_array(self::PREPAID, self::$DRIVERS[$driver]['types']);
	}
	
	/**
	 * Checks if driver has postpaid type
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function is_postpaid($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['types']) ||
				!is_array(self::$DRIVERS[$driver]['types']))
			return false;
		
		return in_array(self::POSTPAID, self::$DRIVERS[$driver]['types']);
	}
	
	/**
	 * Checks if voicemail can be deactivated
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function has_voicemail_deactivation($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['voicemail_deactivation']))
			return false;
		
		return self::$DRIVERS[$driver]['voicemail_deactivation'];
	}
	
	/**
	 * Checks if voicemail needs password
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function has_voicemail_password($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['voicemail_pwd']))
			return false;
		
		return self::$DRIVERS[$driver]['voicemail_pwd'];
	}
	
	/**
	 * Checks if provider synchronizes data from voip exchange with freenetis db
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function has_db_sync($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['db_sync']))
			return false;
		
		return self::$DRIVERS[$driver]['db_sync'];
	}

	/**
	 * Checks if provider supports voice forwarding
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function has_voice_forwarding($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['voice_fwd']))
			return false;
		
		return self::$DRIVERS[$driver]['voice_fwd'];
	}
	
	/**
	 * Checks if provider has account limit
	 * 
	 * @author Jan Dubina
	 * @param string $driver
	 * @return boolean
	 */
	public static function has_account_limit($driver)
	{
		if (!isset(self::$DRIVERS[$driver]['account_limit']))
			return false;
		
		return self::$DRIVERS[$driver]['voice_fwd'];
	}
	
	/**
	 * Returns driver types
	 * 
	 * @author Jan Dubina
	 * @param integer|string $driver
	 * @return array 
	 */
	public static function get_driver_types ($driver)
	{
		if (!isset(self::$DRIVERS[$driver]))
			return array();
		
		$types = self::$DRIVERS[$driver]['types'];
		$return_array = array();
		
		if (in_array(self::PREPAID, $types))
			$return_array[self::PREPAID] = __('prepaid');
		
		if (in_array(self::POSTPAID, $types))
			$return_array[self::POSTPAID] = __('postpaid');
		
		return $return_array;
	}
	
	/**
	 * Returns Voip type for given member and provider
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $driver
	 * @return integer|boolean	false on error otherwise self::PREPAID/self::POSTPAID
	 */
	public static function get_voip_type($member_id, $provider)
	{
		$member = new Member_Model($member_id);
		$provider = Voip_sip_Model::get_providers_name($provider);
		
		if (!isset(self::$DRIVERS[$provider]))
			return false;
		
		if (self::is_postpaid($provider) && !self::is_prepaid($provider))
			return self::POSTPAID;
		
		if (!self::is_postpaid($provider) && self::is_prepaid($provider))
			return self::PREPAID;
		
		$settings = Voip_Settings::factory($provider);
		$settings->load_data(Settings::get('voip_settings_' . strtolower($provider)));
		
		$members_fee_model = new Members_fee_Model();
		$members_fees = $members_fee_model->get_active_fee_by_member_type(
													$member->id, $settings->fee
				);
		
		if (count($members_fees) == 0)
			return self::PREPAID;
		else
			return self::POSTPAID;
	}
	
	/**
	 * Checks if member has any prepaid voip numbers
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @return boolean
	 */
	public static function has_prepaid_member($member_id)
	{
		$voip_sip_model = new Voip_sip_Model();
		$providers = $voip_sip_model->get_members_providers($member_id);

		foreach ($providers as $pid)
			if (self::get_voip_type(
							$member_id, 
							Voip_sip_Model::get_providers_name ($pid)
					) == self::PREPAID)
			{
				return true;
				break;
			}
			
		return false;
	}
	
	/**
	 * Creates Voip driver with the given name.
	 * 
	 * @param string $driver Driver name
	 * @return Abstract_Voip Creates driver
	 * @throws InvalidArgumentException On invalid driver name (unknown)
	 */
	public static function factory($driver)
	{
		if (array_key_exists($driver, self::$DRIVERS))
		{
			require_once VOIP_CLASS_PATH . self::$DRIVERS[$driver]['class'] . '.php';
			return new self::$DRIVERS[$driver]['class'];
		}
		
		// driver not exists
		$m = 'Driver ' . $driver . ' does not exists.';
		throw new InvalidArgumentException($m);
	}
}
