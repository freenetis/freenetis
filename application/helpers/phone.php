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
 * Phone helper class.
 * 
 * @author  Jan Dubina
 * @package Helper
 */
class phone
{
	/**
	 * Returns phone number without leading +/0 and any non-digits.
	 * Optionally also removes country code.
	 * 
	 * @param string $phone_number
	 * @return string
	 */
	public static function get_phone_number($phone_number, $remove_country_code = true)
	{
		$phone_number = preg_replace("/[^0-9]/","", $phone_number);
		
		if (strpos($phone_number, '00') === 0)
			$phone_number = substr ($phone_number, 2);
		elseif (strpos($phone_number, '0') === 0)
			$phone_number = substr ($phone_number, 1);
		
		if ($remove_country_code)
		{
			$country_model = new Country_Model();
			$country_code = $country_model->find_phone_country_code($phone_number);
			
			if ($country_code != 0)
				$phone_number = substr ($phone_number, strlen ($country_code));
		}
		
		return $phone_number;
	}
}
