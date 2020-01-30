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

define("VOIP_SETTINGS_PATH", APPPATH . 'libraries/voip/');

/**
 * VoIP settings enables to store different types of settings in
 * config for various VoIP providers.
 * 
 * Types of VoIP providers are specified at Voip_sip_Model database entity.
 *
 * @author Jan Dubina
 * @see Voip_sip_Model
 */
abstract class Voip_Settings
{	
	/** input type constants **/
	const TYPE_INPUT = 1;
	const TYPE_DROPDOWN = 2;
	
	/** Settings data */
	private $data = array();
	
	/**
	 * Creates voip setting for provider with given type.
	 * If a new provider type will be added, it must be added also
	 * to this method.
	 * 
	 * @param integer $provider			provider type (from Voip_sip_Model)
	 * @return Voip_Settings			an instance of driver
	 * @throws InvalidArgumentException on unknown provider type
	 */
	public static function factory($provider)
	{		
		// require class and return it
		switch ($provider)
		{
			case Voip_sip_Model::NFX_NAME:
				require_once VOIP_SETTINGS_PATH . 'Nfx_Voip_Settings.php';
				return new Nfx_Voip_Settings();
			case Voip_sip_Model::IPEX_NAME:
				require_once VOIP_SETTINGS_PATH . 'Ipex_Voip_Settings.php';
				return new Ipex_Voip_Settings();
		}
		
		// invalid type
		throw new InvalidArgumentException('Unknown driver for provider type: ' . $provider);
	}
	
	
	/**
	 * Gets fields array (key is a name of field and value contains a another
	 * array with fields type, name, help, rules, etc.)
	 * 
	 * @return array
	 */
	public abstract function get_fields();
	
	/**
	 * Gets settings data in JSON format. This method is used for retrieving 
	 * new value in order to store it into a database table.
	 * 
	 * @return string
	 */
	public function get_data()
	{
		return json_encode($this->data);
	}
	
	/**
	 * Loads settings data from a given JSON string.
	 * 
	 * @param string $json
	 */
	public function load_data($json)
	{
		// init fields
		$fields = $this->get_fields();
		
		foreach ($fields as $field => $type)
		{
			$this->data[$field] = NULL;
		}
		
		// load values (only if not empty)
		if (!empty($json))
		{
			$data = json_decode($json, TRUE);
			debug::printr($json);
			debug::printr($data);
			die;
			if (!$data)
			{
				$m = 'Wrong data settings in the database: ' . $json;
				throw new InvalidArgumentException($m);
			}

			foreach ($data as $field => $value)
			{
				$this->$field = $value; // call setter
			}
		}
	}
	/**
	 * Checks if the field exists in the field data.
	 * 
	 * @param string $field		field name
	 * @return boolean
	 */
	public function __isset($field)
	{
		return array_key_exists($field, $this->get_fields());
	}

	/**
	 * Gets value from the field data.
	 * 
	 * @param string $field				field name
	 * @throws InvalidArgumentException on invalid field
	 */
	public function __get($field)
	{
		$fields = $this->get_fields();
		
		if (!array_key_exists($field, $fields))
		{
			throw new InvalidArgumentException('Field not found: ' . $field);
		}
		
		return $this->data[$field];
	}
	
	/**
	 * Sets value from the field data.
	 * 
	 * @param string $field
	 * @param string $data
	 * @throws InvalidArgumentException on invalid field
	 */
	public function __set($field, $data)
	{
		$fields = $this->get_fields();
		
		if (!array_key_exists($field, $fields))
		{
			throw new InvalidArgumentException('Field not found: ' . $field);
		}
		
		if (!empty($data))
		{
			$data = strval($data);
			
			$this->data[$field] = $data;
		}
		else
		{
			$this->data[$field] = NULL;
		}
	}
	
}
